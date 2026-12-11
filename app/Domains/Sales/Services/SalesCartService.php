<?php

declare(strict_types=1);

namespace App\Domains\Sales\Services;

use App\Domains\Cooperatives\Contracts\CooperativeStatusReader;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Domains\Products\DTOs\CheckoutProductData;
use App\Domains\Sales\Contracts\SalesCartManager;
use App\Domains\Sales\Exceptions\SalesCartVersionConflict;
use App\Domains\Sales\Models\SalesCart;
use App\Domains\Sales\Models\SalesCartItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SalesCartService implements SalesCartManager
{
    private const MAX_QUANTITY_MILLI = 100000;

    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly CooperativeStatusReader $cooperatives,
    ) {}

    public function createGuestCart(): array
    {
        $token = Str::random(64);
        $cart = SalesCart::query()->create([
            'guest_token_hash' => hash('sha256', $token),
            'version' => 1,
            'last_activity_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        return ['cart' => $cart, 'guest_token' => $token];
    }

    public function createDirectCheckoutCart(string $customerId): array
    {
        $created = $this->createGuestCart();
        $created['cart']->forceFill([
            'direct_checkout_customer_id' => $customerId,
        ])->save();

        return $created;
    }

    public function getOrCreateCustomerCart(string $customerId): SalesCart
    {
        try {
            return DB::transaction(function () use ($customerId): SalesCart {
                $cart = SalesCart::query()
                    ->where('customer_id', $customerId)
                    ->lockForUpdate()
                    ->first();

                if ($cart !== null) {
                    return $cart;
                }

                return SalesCart::query()->create([
                    'customer_id' => $customerId,
                    'version' => 1,
                    'last_activity_at' => now(),
                    'expires_at' => null,
                ]);
            });
        } catch (QueryException $exception) {
            // The unique customer_id constraint resolves simultaneous first-cart creation.
            $cart = SalesCart::query()->where('customer_id', $customerId)->first();
            if ($cart !== null) {
                return $cart;
            }

            throw $exception;
        }
    }

    public function findGuestCart(string $guestToken): ?SalesCart
    {
        if ($guestToken === '') {
            return null;
        }

        return SalesCart::query()
            ->where('guest_token_hash', hash('sha256', $guestToken))
            ->whereNull('merged_into_cart_id')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with('activeItems')
            ->first();
    }

    public function refresh(string $cartId): SalesCart
    {
        return DB::transaction(function () use ($cartId): SalesCart {
            $cart = $this->lockCart($cartId);
            $changed = false;

            foreach ($cart->activeItems()->lockForUpdate()->get() as $item) {
                $changed = $this->refreshItem($item) || $changed;
            }

            if ($changed) {
                $this->touch($cart);
            }

            return $cart->fresh()->load('activeItems');
        });
    }

    public function refreshDirectCheckoutCart(string $cartId, string $customerId): SalesCart
    {
        return DB::transaction(function () use ($cartId, $customerId): SalesCart {
            $cart = $this->lockCart($cartId);

            $isOwnedActiveDirectCart = $cart->customer_id === null
                && (string) $cart->direct_checkout_customer_id === $customerId
                && $cart->merged_into_cart_id === null
                && ($cart->expires_at === null || $cart->expires_at->isFuture());

            if (! $isOwnedActiveDirectCart) {
                throw (new ModelNotFoundException)->setModel(SalesCart::class, [$cartId]);
            }

            $changed = false;
            foreach ($cart->activeItems()->lockForUpdate()->get() as $item) {
                $changed = $this->refreshItem($item) || $changed;
            }

            if ($changed) {
                $this->touch($cart);
            }

            return $cart->fresh()->load('activeItems');
        });
    }

    public function acceptCurrentChanges(
        string $cartId,
        string $itemId,
        int $expectedVersion,
    ): SalesCartItem {
        return DB::transaction(function () use ($cartId, $itemId, $expectedVersion): SalesCartItem {
            $cart = $this->lockCart($cartId);
            $this->assertVersion($cart, $expectedVersion);
            $item = $cart->activeItems()->whereKey($itemId)->lockForUpdate()->first();

            if ($item === null) {
                throw (new ModelNotFoundException)->setModel(SalesCartItem::class, [$itemId]);
            }

            $this->refreshItem($item);
            if ($item->unavailable_reason !== null
                && ! in_array($item->unavailable_reason, [
                    'price_change_pending',
                    'commercial_change_pending',
                    'price_and_commercial_change_pending',
                ], true)) {
                throw ValidationException::withMessages([
                    'item' => ['Cette ligne est indisponible et ne peut pas être acceptée.'],
                ]);
            }

            $snapshot = $item->current_product_snapshot ?? [];
            $fingerprint = (string) ($snapshot['commercial_fingerprint'] ?? '');
            if ($fingerprint === '') {
                throw ValidationException::withMessages([
                    'item' => ['Les informations commerciales actuelles sont incomplètes.'],
                ]);
            }

            $newLineFingerprint = hash('sha256', $cart->getKey().'|'.$fingerprint);
            $duplicate = $cart->activeItems()
                ->whereKeyNot($item->getKey())
                ->where('line_fingerprint', $newLineFingerprint)
                ->lockForUpdate()
                ->first();

            if ($duplicate !== null) {
                $combinedQuantity = $this->quantityToMilli((string) $duplicate->quantity, (string) $duplicate->unit_code, allowStoredDecimal: true)
                    + $this->quantityToMilli((string) $item->quantity, (string) $item->unit_code, allowStoredDecimal: true);
                $this->assertQuantityLimit($combinedQuantity);
                $duplicate->forceFill(['quantity' => $this->formatQuantity($combinedQuantity)])->save();
                $item->forceFill([
                    'status' => 'merged',
                    'removed_at' => now(),
                    'line_fingerprint' => null,
                    'unavailable_reason' => null,
                ])->save();
                $this->touch($cart);

                return $duplicate->refresh();
            }

            $item->forceFill([
                'accepted_unit_price' => $item->current_unit_price,
                'accepted_price_fingerprint' => hash('sha256', $fingerprint.'|'.$item->current_unit_price.'|MAD'),
                'accepted_commercial_fingerprint' => $fingerprint,
                'commercial_fingerprint' => $fingerprint,
                'line_fingerprint' => $newLineFingerprint,
                'unavailable_reason' => null,
            ])->save();

            $this->touch($cart);

            return $item->refresh();
        });
    }

    private function refreshItem(SalesCartItem $item): bool
    {
        $product = $this->catalog->resolveForCheckout(
            (string) $item->product_id,
            $item->product_variant_id === null ? null : (string) $item->product_variant_id,
        );

        $reason = null;
        if ($product === null || $product->productIsDeleted) {
            $reason = 'product_deleted';
        } elseif (! $product->productIsActive) {
            $reason = 'product_unavailable';
        } elseif ($product->variantRequested && ! $product->variantFound) {
            $reason = 'variant_deleted';
        } elseif ($product->variantRequested && $product->variantIsDeleted) {
            $reason = 'variant_deleted';
        } elseif ($product->variantRequested && ! $product->variantIsActive) {
            $reason = 'variant_unavailable';
        } elseif (! $product->variantRequested && $product->hasVariants) {
            $reason = 'variant_required';
        } elseif ($product->unitCode === null || $product->unitLabel === null
            || $product->effectivePrice === null || $product->currency !== 'MAD') {
            $reason = 'product_unavailable';
        }

        if ($reason === null) {
            $cooperative = $this->cooperatives->findStatus($product->cooperativeId);
            if ($cooperative === null
                || ! $cooperative->isActive
                || $cooperative->isDeleted
                || ! $cooperative->isMarketplacePublished) {
                $reason = $cooperative !== null && ! $cooperative->isMarketplacePublished ? 'cooperative_unpublished' : 'cooperative_unavailable';
            }
        }

        $changes = [];
        if ($reason !== null) {
            $changes['unavailable_reason'] = $reason;
        } else {
            $snapshot = $this->productSnapshot($product);
            $commercialFingerprint = $this->commercialFingerprint($product);
            $snapshot['commercial_fingerprint'] = $commercialFingerprint;

            $legacyFingerprint = $item->accepted_commercial_fingerprint === null;
            $acceptedFingerprint = (string) ($item->accepted_commercial_fingerprint
                ?? $item->commercial_fingerprint);
            $commercialChanged = ! $legacyFingerprint
                && $acceptedFingerprint !== ''
                && ! hash_equals($acceptedFingerprint, $commercialFingerprint);

            if ($legacyFingerprint) {
                // First refresh after this field was introduced: establish the current
                // commercial baseline without forcing a false-positive acceptance.
                $changes['accepted_commercial_fingerprint'] = $commercialFingerprint;
                $changes['commercial_fingerprint'] = $commercialFingerprint;
            }

            $currentPriceCents = $this->moneyToCents((string) $product->effectivePrice);
            $acceptedPriceCents = $this->moneyToCents((string) ($item->accepted_unit_price ?? $item->initial_unit_price));
            $priceIncreased = $currentPriceCents > $acceptedPriceCents;
            $priceDecreased = $currentPriceCents < $acceptedPriceCents;

            $changes['current_product_snapshot'] = $snapshot;
            $changes['current_unit_price'] = $product->effectivePrice;

            if ($priceDecreased) {
                $changes['accepted_unit_price'] = $product->effectivePrice;
                $changes['accepted_price_fingerprint'] = hash('sha256', $commercialFingerprint.'|'.$product->effectivePrice.'|MAD');
            }

            $changes['unavailable_reason'] = match (true) {
                $priceIncreased && $commercialChanged => 'price_and_commercial_change_pending',
                $priceIncreased => 'price_change_pending',
                $commercialChanged => 'commercial_change_pending',
                default => null,
            };
        }

        $dirty = false;
        foreach ($changes as $key => $value) {
            if ($item->getAttribute($key) != $value) {
                $dirty = true;
                break;
            }
        }

        if ($dirty) {
            $item->forceFill($changes)->save();
        }

        return $dirty;
    }

    private function commercialFingerprint(CheckoutProductData $product): string
    {
        return hash('sha256', json_encode([
            'product_id' => $product->productId,
            'variant_id' => $product->variantId,
            'cooperative_id' => $product->cooperativeId,
            'unit_code' => $product->unitCode,
            'unit_label' => $product->unitLabel,
            'reference_value' => $product->referenceValue,
            'variant_label' => $product->variantLabel,
            'variant_attributes' => $product->variantAttributes,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function productSnapshot(CheckoutProductData $product): array
    {
        return [
            'product_id' => $product->productId,
            'name' => $product->productName,
            'slug' => $product->productSlug,
            'description' => $product->productDescription,
            'variant_id' => $product->variantId,
            'variant_label' => $product->variantLabel,
            'sku' => $product->variantSku,
            'variant_attributes' => $product->variantAttributes,
            'unit_code' => $product->unitCode,
            'unit_label' => $product->unitLabel,
            'reference_value' => $product->referenceValue,
            'currency' => $product->currency,
        ];
    }

    private function moneyToCents(string $amount): int
    {
        if (! preg_match('/^\d{1,12}(?:\\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages([
                'price' => ['Le prix du produit est invalide.'],
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public function addItem(
        string $cartId,
        string $productId,
        ?string $variantId,
        string|int|float $quantity,
        int $expectedVersion,
    ): SalesCartItem {
        return DB::transaction(function () use ($cartId, $productId, $variantId, $quantity, $expectedVersion): SalesCartItem {
            $cart = $this->lockCart($cartId);
            $this->assertVersion($cart, $expectedVersion);

            $product = $this->catalog->resolveForCheckout($productId, $variantId);
            if ($product === null || $product->productIsDeleted || ! $product->productIsActive
                || ($product->variantRequested && (! $product->variantFound || $product->variantIsDeleted || ! $product->variantIsActive))
                || (! $product->variantRequested && $product->hasVariants)
                || $product->unitCode === null
                || $product->unitLabel === null
                || $product->effectivePrice === null
                || $product->currency !== 'MAD') {
                throw ValidationException::withMessages([
                    'product_id' => ['Ce produit ou cette variante ne peut pas être ajouté au panier.'],
                ]);
            }

            $cooperative = $this->cooperatives->findStatus($product->cooperativeId);
            if ($cooperative === null || ! $cooperative->isActive || $cooperative->isDeleted || ! $cooperative->isMarketplacePublished) {
                throw ValidationException::withMessages([
                    'product_id' => [$cooperative !== null && ! $cooperative->isMarketplacePublished
                        ? __('storefront.cooperative_not_approved')
                        : __('storefront.cooperative_unavailable')],
                ]);
            }

            $quantityMilli = $this->quantityToMilli($quantity, $product->unitCode);

            $commercialFingerprint = $this->commercialFingerprint($product);
            $lineFingerprint = hash('sha256', $cart->getKey().'|'.$commercialFingerprint);
            $priceFingerprint = hash('sha256', $commercialFingerprint.'|'.$product->effectivePrice.'|'.$product->currency);
            $existing = $cart->activeItems()
                ->where('line_fingerprint', $lineFingerprint)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $newQuantity = $this->quantityToMilli((string) $existing->quantity, (string) $existing->unit_code, allowStoredDecimal: true) + $quantityMilli;
                $this->assertQuantityLimit($newQuantity);
                $existing->forceFill(['quantity' => $this->formatQuantity($newQuantity)])->save();
                $item = $existing;
            } else {
                $snapshot = $this->productSnapshot($product);
                $snapshot['commercial_fingerprint'] = $commercialFingerprint;
                $item = $cart->items()->create([
                    'product_id' => $product->productId,
                    'product_variant_id' => $product->variantId,
                    'cooperative_id' => $product->cooperativeId,
                    'unit_code' => $product->unitCode,
                    'quantity' => $this->formatQuantity($quantityMilli),
                    'initial_product_snapshot' => $snapshot,
                    'current_product_snapshot' => $snapshot,
                    'initial_unit_price' => $product->effectivePrice,
                    'current_unit_price' => $product->effectivePrice,
                    'accepted_unit_price' => $product->effectivePrice,
                    'accepted_price_fingerprint' => $priceFingerprint,
                    'accepted_commercial_fingerprint' => $commercialFingerprint,
                    'commercial_fingerprint' => $commercialFingerprint,
                    'line_fingerprint' => $lineFingerprint,
                    'status' => 'active',
                ]);
            }

            $this->touch($cart);

            return $item->refresh();
        });
    }

    public function changeQuantity(
        string $cartId,
        string $itemId,
        string|int|float $quantity,
        int $expectedVersion,
    ): SalesCartItem {
        return DB::transaction(function () use ($cartId, $itemId, $quantity, $expectedVersion): SalesCartItem {
            $cart = $this->lockCart($cartId);
            $this->assertVersion($cart, $expectedVersion);
            $item = $cart->activeItems()->whereKey($itemId)->lockForUpdate()->first();

            if ($item === null) {
                throw (new ModelNotFoundException)->setModel(SalesCartItem::class, [$itemId]);
            }

            $quantityMilli = $this->quantityToMilli($quantity, (string) $item->unit_code);
            $item->forceFill(['quantity' => $this->formatQuantity($quantityMilli)])->save();
            $this->touch($cart);

            return $item->refresh();
        });
    }

    public function removeItem(string $cartId, string $itemId, int $expectedVersion): void
    {
        DB::transaction(function () use ($cartId, $itemId, $expectedVersion): void {
            $cart = $this->lockCart($cartId);
            $this->assertVersion($cart, $expectedVersion);
            $item = $cart->activeItems()->whereKey($itemId)->lockForUpdate()->first();

            if ($item === null) {
                throw (new ModelNotFoundException)->setModel(SalesCartItem::class, [$itemId]);
            }

            $item->forceFill([
                'status' => 'removed',
                'removed_at' => now(),
                'line_fingerprint' => null,
            ])->save();

            $this->touch($cart);
        });
    }

    public function clear(string $cartId, int $expectedVersion): void
    {
        DB::transaction(function () use ($cartId, $expectedVersion): void {
            $cart = $this->lockCart($cartId);
            $this->assertVersion($cart, $expectedVersion);
            $cart->activeItems()->lockForUpdate()->get()->each(function (SalesCartItem $item): void {
                $item->forceFill([
                    'status' => 'removed',
                    'removed_at' => now(),
                    'line_fingerprint' => null,
                ])->save();
            });
            $this->touch($cart);
        });
    }

    public function mergeGuestCart(string $guestToken, string $customerId): SalesCart
    {
        return DB::transaction(function () use ($guestToken, $customerId): SalesCart {
            $guest = SalesCart::query()
                ->where('guest_token_hash', hash('sha256', $guestToken))
                ->whereNull('customer_id')
                ->whereNull('merged_into_cart_id')
                ->where('expires_at', '>', now())
                ->first();

            if ($guest === null) {
                return $this->getOrCreateCustomerCart($customerId)->load('activeItems');
            }

            $customerCart = $this->getOrCreateCustomerCart($customerId);
            $ids = [(string) $guest->getKey(), (string) $customerCart->getKey()];
            sort($ids, SORT_STRING);
            $locked = SalesCart::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $guest = $locked->get((string) $guest->getKey());
            $customerCart = $locked->get((string) $customerCart->getKey());

            if ($guest === null || $customerCart === null || $guest->merged_into_cart_id !== null) {
                return $customerCart?->load('activeItems') ?? $this->getOrCreateCustomerCart($customerId);
            }

            $guestItems = $guest->activeItems()->lockForUpdate()->get();
            foreach ($guestItems as $guestItem) {
                $target = $customerCart->activeItems()
                    ->where('commercial_fingerprint', $guestItem->commercial_fingerprint)
                    ->lockForUpdate()
                    ->first();

                if ($target !== null) {
                    $sum = $this->quantityToMilli((string) $target->quantity, (string) $target->unit_code, allowStoredDecimal: true)
                        + $this->quantityToMilli((string) $guestItem->quantity, (string) $guestItem->unit_code, allowStoredDecimal: true);
                    $this->assertQuantityLimit($sum);
                    $target->forceFill(['quantity' => $this->formatQuantity($sum)])->save();
                    $guestItem->forceFill([
                        'status' => 'merged',
                        'removed_at' => now(),
                        'line_fingerprint' => null,
                    ])->save();
                } else {
                    $guestItem->forceFill([
                        'cart_id' => $customerCart->getKey(),
                        'line_fingerprint' => hash('sha256', $customerCart->getKey().'|'.$guestItem->commercial_fingerprint),
                    ])->save();
                }
            }

            $guest->forceFill(['merged_into_cart_id' => $customerCart->getKey()])->save();
            $this->touch($customerCart);
            $guest->forceFill(['version' => $guest->version + 1, 'last_activity_at' => now()])->save();

            return $customerCart->refresh()->load('activeItems');
        });
    }

    private function lockCart(string $cartId): SalesCart
    {
        return SalesCart::query()->whereKey($cartId)->lockForUpdate()->firstOrFail();
    }

    private function assertVersion(SalesCart $cart, int $expectedVersion): void
    {
        if ($cart->version !== $expectedVersion) {
            throw new SalesCartVersionConflict($cart->version);
        }
    }

    private function touch(SalesCart $cart): void
    {
        $cart->forceFill([
            'version' => $cart->version + 1,
            'last_activity_at' => now(),
            'expires_at' => $cart->customer_id === null ? now()->addDays(30) : null,
        ])->save();
    }

    private function quantityToMilli(string|int|float $quantity, string $unitCode, bool $allowStoredDecimal = false): int
    {
        if (! $allowStoredDecimal && ! is_int($quantity) && ! is_string($quantity)) {
            throw ValidationException::withMessages([
                'quantity' => ['La quantité doit être un nombre entier positif, sans décimales, pour toutes les unités.'],
            ]);
        }

        $value = trim((string) $quantity);
        $unitCode = strtolower(trim($unitCode));
        if (! in_array($unitCode, ['kg', 'g', 'l', 'ml', 'u'], true)
            || ! preg_match($allowStoredDecimal ? '/^[1-9][0-9]{0,2}\.000$/' : '/^[1-9][0-9]{0,2}$/', $value)) {
            throw ValidationException::withMessages([
                'quantity' => ['La quantité doit être un nombre entier positif pour toutes les unités.'],
            ]);
        }

        [$whole] = explode('.', $value, 2);
        $milli = ((int) $whole) * 1000;
        $this->assertQuantityLimit($milli);

        return $milli;
    }

    private function assertQuantityLimit(int $quantityMilli): void
    {
        if ($quantityMilli <= 0 || $quantityMilli > self::MAX_QUANTITY_MILLI) {
            throw ValidationException::withMessages([
                'quantity' => ['La quantité doit être supérieure à zéro et ne pas dépasser 100 unités par ligne.'],
            ]);
        }
    }

    private function formatQuantity(int $quantityMilli): string
    {
        return number_format($quantityMilli / 1000, 3, '.', '');
    }
}
