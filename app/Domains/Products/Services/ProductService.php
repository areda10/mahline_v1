<?php

declare(strict_types=1);

namespace App\Domains\Products\Services;

use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Domains\Products\DTOs\CheckoutProductData;
use App\Domains\Products\DTOs\InventoryStockableData;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Repositories\ProductRepository;
use App\Shared\Contracts\StockUnitChangeGuard;
use App\Shared\DTOs\AuditEntryDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProductService implements CheckoutCatalog
{
    public function __construct(
        private readonly ProductRepository $repository,
        private readonly AuditWriter $audit,
        private readonly StockUnitChangeGuard $stockUnitGuard,
        private readonly ProductVariantService $variantService,
    ) {}

    public function resolveForCheckout(string $productId, ?string $variantId): ?CheckoutProductData
    {
        // Keep deleted and inactive records readable for historical cart validation.
        $product = Product::withTrashed()
            ->whereKey($productId)
            ->lockForUpdate()
            ->first();

        if ($product === null) {
            return null;
        }

        $variantRequested = $variantId !== null && $variantId !== '';
        $variant = null;

        if ($variantRequested) {
            $variant = ProductVariant::withTrashed()
                ->whereKey($variantId)
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->first();
        }

        $hasVariants = $product->variants()->withTrashed()->exists();
        $variantFound = ! $variantRequested || $variant !== null;
        $unit = $variant !== null ? $variant->unit : ($variantRequested ? null : $product->unit);

        return new CheckoutProductData(
            productId: (string) $product->getKey(),
            cooperativeId: (string) $product->cooperative_id,
            productName: (string) $product->name,
            productSlug: (string) $product->slug,
            currency: (string) $product->currency,
            effectivePrice: $variant === null ? $product->price : $variant->price,
            hasVariants: $hasVariants,
            hasParentUnit: $product->unit_id !== null,
            variantRequested: $variantRequested,
            variantFound: $variantFound,
            variantId: $variant === null ? null : (string) $variant->getKey(),
            variantLabel: $variant?->label,
            variantSku: $variant?->sku,
            unitCode: $unit?->code,
            unitLabel: $unit?->label,
            referenceValue: $unit === null ? null : ($variant !== null ? $variant->reference_value : $product->reference_value),
            productIsActive: (bool) $product->is_active,
            productIsDeleted: $product->trashed(),
            variantIsActive: $variant === null || (bool) $variant->is_active,
            variantIsDeleted: $variant?->trashed() ?? false,
            variantAttributes: $variant?->attributes,
            productDescription: $product->description,
        );
    }

    public function create(
        string $cooperativeId,
        array $attributes,
        ?User $actor = null,
    ): Product {
        return DB::transaction(function () use (
            $cooperativeId,
            $attributes,
            $actor,
        ): Product {
            $categoryIds = $this->normalizeIds(
                $attributes['category_ids'] ?? [],
            );

            $catalogIds = $this->normalizeIds(
                $attributes['catalog_ids'] ?? [],
            );

            $this->assertCategoriesAvailable(
                $categoryIds,
                $cooperativeId,
            );

            $this->assertCatalogsOwnedByCooperative(
                $catalogIds,
                $cooperativeId,
            );

            $productType = $attributes['product_type'] ?? 'simple';
            if (! in_array($productType, ['simple', 'variant'], true)) {
                throw ValidationException::withMessages([
                    'product_type' => ['Choisissez un type de produit valide.'],
                ]);
            }

            $variants = $attributes['variants'] ?? [];
            if ($productType === 'variant') {
                if (! is_array($variants) || count($variants) < 1) {
                    throw ValidationException::withMessages([
                        'variants' => ['Ajoutez au moins une variante au produit.'],
                    ]);
                }
                $unitId = null;
                $referenceValue = null;
                $parentPrice = null;
            } else {
                $unitId = $this->validatedUnitId($attributes['unit_id'] ?? null);
                $unitCode = (string) ProductUnit::query()->whereKey($unitId)->value('code');
                $referenceValue = ProductReferenceValue::normalize($attributes['reference_value'] ?? null, $unitCode);
                $parentPrice = $this->validatedPrice($attributes['price'] ?? null);
            }

            $name = trim((string) ($attributes['name'] ?? ''));

            if ($name === '') {
                throw ValidationException::withMessages([
                    'name' => [
                        'Le nom du produit est obligatoire.',
                    ],
                ]);
            }

            $product = $this->repository->create([
                'cooperative_id' => $cooperativeId,
                'product_type' => $productType,
                'name' => $name,
                'slug' => $this->uniqueSlug(
                    $cooperativeId,
                    $name,
                ),
                'description' => $attributes['description'] ?? null,
                'translations' => $attributes['translations'] ?? null,
                'price' => $parentPrice,
                'currency' => 'MAD',
                'unit_id' => $unitId,
                'reference_value' => $referenceValue,
                'is_active' => (bool) ($attributes['is_active'] ?? true),
            ]);

            if ($actor !== null) {
                $product->forceFill(['created_by' => (string) $actor->getKey()])->save();
            }

            $product->categories()->sync($categoryIds);
            $product->catalogs()->sync($catalogIds);

            if (
                ! $product->categories()
                    ->where('categories.is_active', true)
                    ->exists()
            ) {
                $product->is_active = false;
                $product->save();
            }

            if ($productType === 'variant') {
                foreach ($variants as $index => $variantData) {
                    if (! is_array($variantData)) {
                        throw ValidationException::withMessages([
                            "variants.{$index}" => ['Données de variante invalides.'],
                        ]);
                    }
                    $this->variantService->create($product, $variantData, $actor, allowInactiveParent: true);
                }
            }

            $this->record($actor, $product, 'product.created', 'created',
                newValues: $this->snapshot($product));

            return $product->load([
                'categories',
                'catalogs',
                'variants',
            ]);
        });
    }

    public function update(
        Product $product,
        string $cooperativeId,
        array $attributes,
        ?User $actor = null,
    ): Product {
        return DB::transaction(function () use (
            $product,
            $cooperativeId,
            $attributes,
            $actor,
        ): Product {
            $product = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            if ((string) $product->cooperative_id !== $cooperativeId) {
                throw ValidationException::withMessages([
                    'product' => [
                        'Ce produit ne relève pas de cette coopérative.',
                    ],
                ]);
            }

            $before = $this->snapshot($product);

            if (array_key_exists('product_type', $attributes) && $attributes['product_type'] !== $product->product_type) {
                throw ValidationException::withMessages([
                    'product_type' => ['Le type de produit est définitif après sa création.'],
                ]);
            }

            if (($product->product_type ?? 'simple') === 'variant' && array_key_exists('price', $attributes)) {
                throw ValidationException::withMessages([
                    'price' => ['Le prix se définit sur chaque variante, pas sur le produit parent.'],
                ]);
            }

            $hasVariants = ($product->product_type ?? 'simple') === 'variant';

            if ($hasVariants) {
                if ($product->unit_id !== null) {
                    throw ValidationException::withMessages([
                        'unit_id' => ['Un produit avec variantes ne peut pas porter d’unité parent.'],
                    ]);
                }

                if (array_key_exists('unit_id', $attributes)) {
                    throw ValidationException::withMessages([
                        'unit_id' => ['L’unité se définit sur chaque variante pour ce produit.'],
                    ]);
                }

                $unitId = null;
            } else {
                $unitId = $this->validatedUnitId(
                    $attributes['unit_id'] ?? $product->unit_id,
                    (string) $product->unit_id,
                );
            }

            // L’unité commerciale décrit le contenu d’une pièce.
            // Le stock reste un nombre de pièces : changer l’unité ne convertit
            // ni la quantité disponible, ni les réservations, ni les mouvements.

            $categoryIds = array_key_exists('category_ids', $attributes)
                ? $this->normalizeIds($attributes['category_ids'] ?? [])
                : null;

            $catalogIds = array_key_exists('catalog_ids', $attributes)
                ? $this->normalizeIds($attributes['catalog_ids'] ?? [])
                : null;

            if ($categoryIds === null && ! $product->categories()
                ->where('categories.is_active', true)
                ->exists()) {
                throw ValidationException::withMessages([
                    'category_ids' => ['Ce produit doit être affecté à au moins une catégorie active avant toute modification.'],
                ]);
            }

            if ($categoryIds !== null) {
                $this->assertCategoriesAvailable(
                    $categoryIds,
                    $cooperativeId,
                );
            }

            if ($catalogIds !== null) {
                $this->assertCatalogsOwnedByCooperative(
                    $catalogIds,
                    $cooperativeId,
                );
            }

            $changes = [];

            if (! $hasVariants) {
                $changes['unit_id'] = $unitId;
                if (array_key_exists('reference_value', $attributes)) {
                    $unitCode = (string) ProductUnit::query()->whereKey($unitId)->value('code');
                    $newReferenceValue = ProductReferenceValue::normalize(
                        $attributes['reference_value'],
                        $unitCode,
                    );
                    $hasStockRecord = $this->stockUnitGuard->hasStockRecord(
                        'product',
                        (string) $product->getKey(),
                    );

                    if ($product->reference_value !== null
                        && $newReferenceValue !== (string) $product->reference_value
                        && $hasStockRecord) {
                        throw ValidationException::withMessages([
                            'reference_value' => ['La valeur de référence ne peut plus être modifiée après l’initialisation du stock.'],
                        ]);
                    }
                    $changes['reference_value'] = $newReferenceValue;
                }
            }

            if (array_key_exists('name', $attributes)) {
                $name = trim((string) $attributes['name']);

                if ($name === '') {
                    throw ValidationException::withMessages([
                        'name' => [
                            'Le nom du produit est obligatoire.',
                        ],
                    ]);
                }

                $changes['name'] = $name;
                $changes['slug'] = $this->uniqueSlug(
                    $cooperativeId,
                    $name,
                    (string) $product->getKey(),
                );
            }

            if (array_key_exists('description', $attributes)) {
                $changes['description'] = $attributes['description'];
            }

            if (array_key_exists('translations', $attributes)) {
                $changes['translations'] = $attributes['translations'];
            }

            if (array_key_exists('price', $attributes)) {
                $changes['price'] = $this->validatedPrice($attributes['price']);
            }

            if (array_key_exists('is_active', $attributes)) {
                $requestedActive = (bool) $attributes['is_active'];

                if ($requestedActive && ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'is_active' => [
                            'Utilisez l’action de réactivation pour réactiver ce produit.',
                        ],
                    ]);
                }

                $changes['is_active'] = $requestedActive;
            }

            // Le propriétaire ne peut pas être changé via update.
            $this->repository->update($product, $changes);

            if ($categoryIds !== null) {
                $product->categories()->sync($categoryIds);
            }

            if ($catalogIds !== null) {
                $product->catalogs()->sync($catalogIds);
            }

            if (
                ! $product->categories()
                    ->where('categories.is_active', true)
                    ->exists()
                && $product->is_active
            ) {
                $product->is_active = false;
                $product->save();
            }

            $product->refresh();

            if ($actor !== null) {
                $product->forceFill(['updated_by' => (string) $actor->getKey()])->save();
            }

            if ($before !== $this->snapshot($product)) {
                $this->record($actor, $product, 'product.updated', 'updated',
                    oldValues: $before, newValues: $this->snapshot($product));
            }

            return $product->refresh()
                ->load([
                    'categories',
                    'catalogs',
                    'variants',
                ]);
        });
    }

    /**
     * Désactive un produit sans le supprimer.
     */
    public function deactivate(Product $product, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $locked = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            if (! $locked->is_active) {
                return $locked;
            }

            $before = $this->snapshot($locked);
            $locked->is_active = false;
            if ($actor !== null) {
                $locked->updated_by = (string) $actor->getKey();
            }
            $locked->save();

            $this->record($actor, $locked, 'product.deactivated', 'deactivated',
                oldValues: $before, newValues: $this->snapshot($locked));

            return $locked->refresh();
        });
    }

    /**
     * Supprime logiquement un produit.
     *
     * Le modèle Product utilise SoftDeletes.
     */
    public function delete(Product $product, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($product, $actor): bool {
            $locked = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $before = $this->snapshot($locked);
            if ($actor !== null) {
                $locked->deleted_by = (string) $actor->getKey();
                $locked->save();
            }

            $deleted = $this->repository->delete($locked);
            if ($deleted) {
                $this->record($actor, $locked, 'product.deleted', 'deleted',
                    oldValues: $before, newValues: ['deleted' => true]);
            }

            return $deleted;
        });
    }

    /**
     * Restaure logiquement un produit sans modifier ses variantes.
     */
    public function restore(Product $product, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($product, $actor): bool {
            $trashedProduct = Product::withTrashed()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $trashedProduct->trashed()) {
                return false;
            }

            $before = $this->snapshot($trashedProduct);

            // La restauration du parent ne touche jamais aux variantes.
            $trashedProduct->restore();

            // Un produit sans catégorie active ne peut pas redevenir publiable.
            $hasActiveCategory = $trashedProduct->categories()
                ->where('categories.is_active', true)
                ->where(function ($query) use ($trashedProduct): void {
                    $query->whereNull('categories.cooperative_id')
                        ->orWhere('categories.cooperative_id', $trashedProduct->cooperative_id);
                })
                ->exists();

            if ($trashedProduct->is_active && ! $hasActiveCategory) {
                $trashedProduct->is_active = false;
            }

            if ($actor !== null) {
                $trashedProduct->updated_by = (string) $actor->getKey();
            }
            $trashedProduct->save();

            $this->record($actor, $trashedProduct, 'product.restored', 'restored',
                oldValues: ['deleted' => true] + $before,
                newValues: ['deleted' => false] + $this->snapshot($trashedProduct));

            return true;
        });
    }

    private function validatedPrice(mixed $price): string
    {
        if ($price === null || $price === '') {
            throw ValidationException::withMessages([
                'price' => ['Le prix du produit simple est obligatoire.'],
            ]);
        }

        $value = (string) $price;
        if (! preg_match('/^\\d{1,12}(?:\\.\\d{1,2})?$/', $value)) {
            throw ValidationException::withMessages([
                'price' => ['Le prix doit être positif et comporter au maximum deux décimales.'],
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $fraction = str_pad($fraction, 2, '0');
        if ((int) $whole === 0 && (int) $fraction === 0) {
            throw ValidationException::withMessages([
                'price' => ['Le prix doit être strictement positif.'],
            ]);
        }

        return ((string) (int) $whole).'.'.$fraction;
    }

    private function validatedUnitId(mixed $unitId, ?string $currentUnitId = null): string
    {
        if (! is_string($unitId) || $unitId === '' || ! ProductUnit::query()
            ->whereKey($unitId)
            ->whereIn('code', ProductUnit::V1_CODES)
            ->where(function ($query) use ($currentUnitId, $unitId): void {
                $query->where('is_active', true);
                if ($currentUnitId !== null && $unitId === $currentUnitId) {
                    $query->orWhere('id', $currentUnitId);
                }
            })
            ->exists()) {
            throw ValidationException::withMessages([
                'unit_id' => ['Sélectionnez une unité de stock active parmi les unités autorisées.'],
            ]);
        }

        return $unitId;
    }

    private function assertCategoriesAvailable(
        array $categoryIds,
        string $cooperativeId,
    ): void {
        if ($categoryIds === []) {
            throw ValidationException::withMessages([
                'category_ids' => ['Au moins une catégorie active est obligatoire pour chaque produit.'],
            ]);
        }

        $count = Category::query()
            ->whereIn('id', $categoryIds)
            ->where('is_active', true)
            ->where(function ($query) use ($cooperativeId): void {
                $query->whereNull('cooperative_id')
                    ->orWhere('cooperative_id', $cooperativeId);
            })
            ->count();

        if ($count !== count($categoryIds)) {
            throw ValidationException::withMessages([
                'category_ids' => [
                    'Une catégorie est inexistante, inactive ou appartient à une autre coopérative.',
                ],
            ]);
        }
    }

    private function assertCatalogsOwnedByCooperative(
        array $catalogIds,
        string $cooperativeId,
    ): void {
        if ($catalogIds === []) {
            return;
        }

        $count = Catalog::query()
            ->whereIn('id', $catalogIds)
            ->where('cooperative_id', $cooperativeId)
            ->where('is_active', true)
            ->count();

        if ($count !== count($catalogIds)) {
            throw ValidationException::withMessages([
                'catalog_ids' => [
                    'Un catalogue est inexistant, inactif ou appartient à une autre coopérative.',
                ],
            ]);
        }
    }

    private function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_map(
            static fn ($id): string => (string) $id,
            $ids,
        )));
    }

    private function uniqueSlug(
        string $cooperativeId,
        string $name,
        ?string $ignoreId = null,
    ): string {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $suffix = 2;

        do {
            $query = Product::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('slug', $slug);

            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }

            $exists = $query->exists();

            if ($exists) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }
        } while ($exists);

        return $slug;
    }

    public function reactivate(Product $product, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Un produit déjà actif ne nécessite aucune modification.
            if ($lockedProduct->is_active) {
                return $lockedProduct;
            }

            $hasActiveCategory = $lockedProduct->categories()
                ->where('categories.is_active', true)
                ->where(function ($query) use ($lockedProduct): void {
                    $query->whereNull('categories.cooperative_id')
                        ->orWhere(
                            'categories.cooperative_id',
                            $lockedProduct->cooperative_id,
                        );
                })
                ->exists();

            if (! $hasActiveCategory) {
                throw ValidationException::withMessages([
                    'product' => [
                        'Un produit doit être associé à au moins une catégorie active pour être réactivé.',
                    ],
                ]);
            }

            $before = $this->snapshot($lockedProduct);
            $lockedProduct->is_active = true;
            if ($actor !== null) {
                $lockedProduct->updated_by = (string) $actor->getKey();
            }
            $lockedProduct->save();

            $this->record($actor, $lockedProduct, 'product.reactivated', 'reactivated',
                oldValues: $before, newValues: $this->snapshot($lockedProduct));

            return $lockedProduct->refresh();
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Product $product): array
    {
        return [
            'cooperative_id' => (string) $product->cooperative_id,
            'product_type' => $product->product_type,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'translations' => $product->translations,
            'price' => $product->price,
            'currency' => $product->currency,
            'unit_id' => $product->unit_id,
            'reference_value' => $product->reference_value,
            'is_active' => (bool) $product->is_active,
            'category_ids' => $product->categories()->orderBy('categories.id')->pluck('categories.id')->map(fn ($id): string => (string) $id)->all(),
            'catalog_ids' => $product->catalogs()->orderBy('catalogs.id')->pluck('catalogs.id')->map(fn ($id): string => (string) $id)->all(),
        ];
    }

    private function record(
        ?User $actor,
        Product $product,
        string $eventKey,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        if ($actor === null) {
            return;
        }

        $this->audit->record(new AuditEntryDTO(
            eventKey: $eventKey,
            action: $action,
            actorType: User::class,
            actorId: (string) $actor->getKey(),
            cooperativeId: (string) $product->cooperative_id,
            subjectType: Product::class,
            subjectId: (string) $product->getKey(),
            oldValues: $oldValues,
            newValues: $newValues,
        ));
    }

    /** @return list<array{id: string, type: string, label: string, unit_code: string}> */
    public function inventoryOptionsForCooperative(string $cooperativeId): array
    {
        $options = [];

        $products = Product::query()
            ->with(['unit', 'activeVariants.unit', 'variants' => static fn ($query) => $query->withTrashed()->select('id', 'product_id')])
            ->where('cooperative_id', $cooperativeId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        foreach ($products as $product) {
            if ($product->unit !== null && $product->variants->isEmpty()) {
                $options[] = [
                    'id' => (string) $product->getKey(),
                    'type' => 'product',
                    'label' => (string) $product->name.($product->reference_value !== null ? ' · '.rtrim(rtrim((string) $product->reference_value, '0'), '.') : ''),
                    'unit_code' => (string) $product->unit->code,
                ];
            }

            foreach ($product->activeVariants as $variant) {
                if ($variant->unit !== null) {
                    $options[] = [
                        'id' => (string) $variant->getKey(),
                        'type' => 'variant',
                        'label' => (string) $product->name.' · '.(string) $variant->label.($variant->reference_value !== null ? ' · '.rtrim(rtrim((string) $variant->reference_value, '0'), '.') : ''),
                        'unit_code' => (string) $variant->unit->code,
                    ];
                }
            }
        }

        return $options;
    }

    public function resolveForInventory(string $stockableType, string $stockableId): ?InventoryStockableData
    {
        if ($stockableType === 'product') {
            $product = Product::withTrashed()->with('unit')->whereKey($stockableId)->lockForUpdate()->first();
            if ($product === null || $product->unit === null) {
                return null;
            }

            $hasAnyVariant = ProductVariant::withTrashed()
                ->where('product_id', $stockableId)
                ->exists();

            if ($hasAnyVariant) {
                return null;
            }

            return new InventoryStockableData(
                cooperativeId: (string) $product->cooperative_id,
                stockableType: 'product',
                stockableId: (string) $product->getKey(),
                unitCode: (string) $product->unit->code,
                isOperational: $product->is_active && ! $product->trashed(),
                productName: (string) $product->name,
                variantLabel: null,
                referenceValue: $product->reference_value,
            );
        }

        if ($stockableType === 'variant') {
            $variantReference = ProductVariant::withTrashed()
                ->whereKey($stockableId)
                ->first();

            if ($variantReference === null) {
                return null;
            }

            $product = Product::withTrashed()
                ->with('unit')
                ->whereKey($variantReference->product_id)
                ->lockForUpdate()
                ->first();

            $variant = ProductVariant::withTrashed()
                ->with('unit')
                ->whereKey($stockableId)
                ->lockForUpdate()
                ->first();

            if ($variant === null || $product === null) {
                return null;
            }

            $unitCode = $variant->unit?->code;
            if ($unitCode === null || $product->unit_id !== null) {
                return null;
            }

            return new InventoryStockableData(
                cooperativeId: (string) $product->cooperative_id,
                stockableType: 'variant',
                stockableId: (string) $variant->getKey(),
                unitCode: (string) $unitCode,
                isOperational: $product->is_active && ! $product->trashed()
                    && $variant->is_active && ! $variant->trashed(),
                productName: (string) $product->name,
                variantLabel: (string) $variant->label,
                referenceValue: $variant->reference_value,
            );
        }

        return null;
    }
}
