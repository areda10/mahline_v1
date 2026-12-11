<?php

declare(strict_types=1);

namespace App\Domains\Sales\Http\Controllers;

use App\Domains\Cooperatives\Contracts\CooperativeNameReader;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Contracts\CustomerCheckoutAddressListReader;
use App\Domains\Sales\Contracts\SalesCartManager;
use App\Domains\Sales\Exceptions\SalesCartVersionConflict;
use App\Domains\Sales\Models\SalesCart;
use App\Domains\Sales\Services\SalesCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class SalesCartController
{
    private const GUEST_COOKIE = 'mahline_sales_cart';

    private const GUEST_COOKIE_MINUTES = 43200;

    public function __construct(
        private readonly SalesCartManager $carts,
        private readonly SalesCheckoutService $checkout,
        private readonly CooperativeNameReader $cooperativeNames,
        private readonly CustomerCheckoutAddressListReader $checkoutAddresses,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);

        return $this->cartResponse($cart);
    }

    public function acceptCurrentChanges(Request $request, string $locale, string $itemId): JsonResponse
    {
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleMutation(function () use ($request, $itemId, $data): JsonResponse {
            $cart = $this->resolveCart($request);
            $this->carts->acceptCurrentChanges(
                (string) $cart->getKey(),
                $itemId,
                (int) $data['expected_version'],
            );

            return $this->cartResponse($cart->fresh()->load('activeItems'));
        });
    }

    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'string', 'size:26'],
            'product_variant_id' => ['nullable', 'string', 'size:26'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'expected_version' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleMutation(function () use ($request, $data): JsonResponse {
            $cart = $this->resolveCart($request);
            $this->carts->addItem(
                (string) $cart->getKey(),
                $data['product_id'],
                $data['product_variant_id'] ?? null,
                (string) $data['quantity'],
                (int) $data['expected_version'],
            );

            return $this->cartResponse($cart->fresh()->load('activeItems'));
        });
    }

    public function updateItem(Request $request, string $locale, string $itemId): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'expected_version' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleMutation(function () use ($request, $itemId, $data): JsonResponse {
            $cart = $this->resolveCart($request);
            $this->carts->changeQuantity(
                (string) $cart->getKey(),
                $itemId,
                (string) $data['quantity'],
                (int) $data['expected_version'],
            );

            return $this->cartResponse($cart->fresh()->load('activeItems'));
        });
    }

    public function removeItem(Request $request, string $locale, string $itemId): JsonResponse
    {
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleMutation(function () use ($request, $itemId, $data): JsonResponse {
            $cart = $this->resolveCart($request);
            $this->carts->removeItem(
                (string) $cart->getKey(),
                $itemId,
                (int) $data['expected_version'],
            );

            return $this->cartResponse($cart->fresh()->load('activeItems'));
        });
    }

    public function clear(Request $request): JsonResponse
    {
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleMutation(function () use ($request, $data): JsonResponse {
            $cart = $this->resolveCart($request);
            $this->carts->clear((string) $cart->getKey(), (int) $data['expected_version']);

            return $this->cartResponse($cart->fresh()->load('activeItems'));
        });
    }

    public function checkoutPage(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('customer'), 403);

        $cart = $this->resolveCart($request);

        return view('storefront.checkout', [
            'directCartId' => null,
            'idempotencyKey' => $this->checkoutIdempotencyKey($request, (string) $cart->getKey(), (int) $cart->version),
        ]);
    }

    public function startDirectCheckout(Request $request): mixed
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('customer'), 403);

        $data = $request->validate([
            'product_id' => ['required', 'string', 'size:26'],
            'product_variant_id' => ['nullable', 'string', 'size:26'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        // Create the isolated direct-checkout cart and its first line atomically.
        // Invalid products must not leave empty guest carts behind.
        $created = DB::transaction(function () use ($data, $user): array {
            $created = $this->carts->createDirectCheckoutCart((string) $user->getKey());
            $cartId = (string) $created['cart']->getKey();

            $this->carts->addItem(
                $cartId,
                $data['product_id'],
                $data['product_variant_id'] ?? null,
                (string) $data['quantity'],
                1,
            );

            return $created;
        });
        $cartId = (string) $created['cart']->getKey();

        return redirect()->route('sales.cart.checkout.direct', ['cartId' => $cartId]);
    }

    public function directCheckoutPage(Request $request, string $locale, string $cartId): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('customer'), 403);
        // A cart ULID is not an authorization secret: load by identifier,
        // then enforce every ownership/lifecycle condition against the persisted row.
        // Keeping authorization checks explicit also avoids hiding which condition
        // rejected a cart inside a compound SQL firstOrFail query.
        $directCart = SalesCart::query()->findOrFail($cartId);

        $isOwnedActiveDirectCart = $directCart->customer_id === null
            && (string) $directCart->direct_checkout_customer_id === (string) $user->getKey()
            && $directCart->merged_into_cart_id === null
            && (
                $directCart->expires_at === null
                || $directCart->expires_at->isFuture()
            );

        abort_unless($isOwnedActiveDirectCart, 404);

        // The checkout preview endpoint performs the catalog refresh. Rendering the
        // page must not refresh the cart a second time or turn catalog lookup failures
        // into a page-level 404 before the customer can see the checkout screen.
        $cart = $directCart;

        return view('storefront.checkout', [
            'directCartId' => $cartId,
            'idempotencyKey' => $this->checkoutIdempotencyKey($request, $cartId, (int) $cart->version),
        ]);
    }

    public function checkoutPreview(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->hasRole('customer')) {
            abort(403);
        }

        $directCartId = $request->query('direct_cart_id');
        $directCustomerId = null;
        if ($directCartId !== null) {
            abort_unless(is_string($directCartId) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $directCartId) === 1, 404);
            $directCustomerId = (string) $user->getKey();
            $cartId = $directCartId;
        } else {
            $cartId = (string) $this->resolveCart($request)->getKey();
        }

        if ($directCustomerId !== null) {
            // Verify ownership before refreshing: refresh mutates catalog snapshots.
            $this->carts->refreshDirectCheckoutCart($cartId, $directCustomerId);
        }

        $preview = $this->checkout->preview((string) $user->getKey(), $cartId, $directCustomerId);
        $cooperativeIds = collect($preview['groups'] ?? [])
            ->pluck('cooperative_id')
            ->merge(collect($preview['excluded_groups'] ?? [])->pluck('cooperative_id'))
            ->unique()
            ->values()
            ->all();
        $cooperativeNames = $this->cooperativeNames->namesFor($cooperativeIds);

        foreach (['groups', 'excluded_groups'] as $groupKey) {
            $preview[$groupKey] = array_map(static function (array $group) use ($cooperativeNames): array {
                $group['cooperative_name'] = (string) ($cooperativeNames[$group['cooperative_id']] ?? 'Coopérative');

                return $group;
            }, $preview[$groupKey] ?? []);
        }

        $addresses = $this->checkoutAddresses->listForCustomer((string) $user->getKey());

        return response()->json(['data' => $preview + ['addresses' => $addresses]]);
    }

    public function checkoutConfirm(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->hasRole('customer')) {
            abort(403);
        }

        $data = $request->validate([
            'delivery_address_id' => ['required', 'string', 'size:26'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:100'],
            'direct_cart_id' => ['nullable', 'string', 'size:26'],
        ]);

        $directCartId = $data['direct_cart_id'] ?? null;
        $directCustomerId = null;
        if ($directCartId !== null) {
            $directCustomerId = (string) $user->getKey();
            $cartId = $directCartId;
        } else {
            $cartId = (string) $this->resolveCart($request)->getKey();
        }

        if ($directCustomerId !== null) {
            // Verify ownership before refreshing: refresh mutates catalog snapshots.
            $this->carts->refreshDirectCheckoutCart($cartId, $directCustomerId);
        }

        try {
            $result = $this->checkout->confirm(
                (string) $user->getKey(),
                $cartId,
                $data['delivery_address_id'],
                $data['idempotency_key'],
                $directCustomerId,
            );
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
            $message = collect($errors)->flatten()->first() ?? $exception->getMessage();

            return response()->json([
                'message' => $message,
                'errors' => $errors,
            ], 422);
        }

        return response()->json(['data' => $result]);
    }

    private function checkoutIdempotencyKey(Request $request, string $cartId, int $version): string
    {
        $sessionKey = 'sales.checkout_keys.'.$cartId.'.'.$version;
        $key = $request->session()->get($sessionKey);
        if (! is_string($key) || $key === '') {
            $key = Str::random(48);
            $request->session()->put($sessionKey, $key);
        }

        return $key;
    }

    private function resolveCart(Request $request): SalesCart
    {
        $user = $request->user();
        $guestToken = (string) $request->cookie(self::GUEST_COOKIE, '');

        if ($user !== null) {
            if (! $user instanceof User || ! $user->hasRole('customer')) {
                abort(403);
            }

            $cart = $guestToken !== ''
                ? $this->carts->mergeGuestCart($guestToken, (string) $user->getKey())
                : $this->carts->getOrCreateCustomerCart((string) $user->getKey());

            Cookie::queue(Cookie::forget(self::GUEST_COOKIE));

            return $this->carts->refresh((string) $cart->getKey());
        }

        if ($guestToken !== '') {
            $cart = $this->carts->findGuestCart($guestToken);
            if ($cart !== null) {
                return $this->carts->refresh((string) $cart->getKey());
            }
        }

        $created = $this->carts->createGuestCart();
        Cookie::queue(cookie(
            self::GUEST_COOKIE,
            $created['guest_token'],
            self::GUEST_COOKIE_MINUTES,
            '/',
            null,
            (bool) config('session.secure', false),
            true,
            false,
            'lax',
        ));

        return $this->carts->refresh((string) $created['cart']->getKey());
    }

    private function cartResponse(SalesCart $cart): JsonResponse
    {
        $cooperativeNames = $this->cooperativeNames->namesFor(
            $cart->activeItems->pluck('cooperative_id')->map(static fn ($id): string => (string) $id)->unique()->values()->all(),
        );

        return response()->json([
            'data' => [
                'id' => (string) $cart->getKey(),
                'version' => (int) $cart->version,
                'items' => $cart->activeItems->map(static fn ($item): array => [
                    'id' => (string) $item->getKey(),
                    'product_id' => (string) $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'cooperative_id' => (string) $item->cooperative_id,
                    'cooperative_name' => (string) ($cooperativeNames[(string) $item->cooperative_id] ?? 'Coopérative'),
                    'quantity' => (string) $item->quantity,
                    'unit_code' => $item->unit_code,
                    'product' => $item->current_product_snapshot,
                    'unit_price' => (string) $item->current_unit_price,
                    'currency' => 'MAD',
                    'status' => $item->status,
                    'unavailable_reason' => $item->unavailable_reason,
                    'accepted_unit_price' => $item->accepted_unit_price === null ? null : (string) $item->accepted_unit_price,
                    'requires_acceptance' => in_array($item->unavailable_reason, [
                        'price_change_pending',
                        'commercial_change_pending',
                        'price_and_commercial_change_pending',
                    ], true),
                ])->values(),
            ],
        ]);
    }

    private function handleMutation(callable $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (SalesCartVersionConflict $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'sales_cart_version_conflict',
                'current_version' => $exception->currentVersion,
            ], 409);
        }
    }
}
