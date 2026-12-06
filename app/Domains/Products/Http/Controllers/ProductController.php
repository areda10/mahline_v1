<?php

declare(strict_types=1);

namespace App\Domains\Products\Http\Controllers;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Repositories\ProductRepository;
use App\Domains\Products\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ProductController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly ProductService $productService,
    ) {}

    public function index(string $cooperative): View
    {
        $cooperativeModel = $this->resolveCooperative($cooperative);

        Gate::authorize('viewAny', Product::class);

        $products = $this->productRepository->paginateForCooperative(
            (string) $cooperativeModel->getKey(),
        );

        return view('backoffice.products.index', [
            'cooperative' => $cooperativeModel,
            'products' => $products,
            'stockQuantities' => $this->stockQuantitiesForProducts(
                $products->getCollection(),
                (string) $cooperativeModel->getKey(),
            ),
        ]);
    }

    public function create(string $cooperative): View
    {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        Gate::authorize('create', [
            Product::class,
            $cooperativeId,
        ]);

        return view('backoffice.products.create', [
            'cooperative' => $cooperativeModel,
            'product' => new Product,
            'productUnits' => ProductUnit::query()->whereIn('code', ProductUnit::V1_CODES)->where('is_active', true)->orderBy('sort_order')->orderBy('label')->get(),
            'hasVariants' => false,
            'categories' => Category::query()
                ->availableFor($cooperativeId)
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'catalogs' => Catalog::query()
                ->forCooperative($cooperativeId)
                ->active()
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(
        Request $request,
        string $cooperative,
    ): RedirectResponse {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        Gate::authorize('create', [
            Product::class,
            $cooperativeId,
        ]);

        if (! $request->has('product_type')) {
            $request->merge(['product_type' => 'simple']);
        }

        $data = $request->validate([
            'product_type' => ['required', Rule::in(['simple', 'variant'])],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'translations' => ['sometimes', 'array'],
            'translations.ar' => ['sometimes', 'array'],
            'translations.ar.name' => ['nullable', 'string', 'max:180'],
            'translations.ar.description' => ['nullable', 'string'],
            'translations.en' => ['sometimes', 'array'],
            'translations.en.name' => ['nullable', 'string', 'max:180'],
            'translations.en.description' => ['nullable', 'string'],
            'price' => ['required_if:product_type,simple', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
            'unit_id' => [
                'required_if:product_type,simple',
                'prohibited_if:product_type,variant',
                'nullable', 'string', 'size:26',
                Rule::exists('product_units', 'id')->where('is_active', true)->whereIn('code', ProductUnit::V1_CODES),
            ],
            'reference_value' => ['required_if:product_type,simple', 'nullable', 'integer', 'min:1', 'max:999999999'],
            'variants' => ['required_if:product_type,variant', 'array', 'min:1'],
            'variants.*.name' => ['required_if:product_type,variant', 'string', 'max:180'],
            'variants.*.price' => ['required_if:product_type,variant', 'numeric', 'gt:0', 'decimal:0,2'],
            'variants.*.unit_id' => ['required_if:product_type,variant', 'string', 'size:26', Rule::exists('product_units', 'id')->where('is_active', true)->whereIn('code', ProductUnit::V1_CODES)],
            'variants.*.reference_value' => ['required_if:product_type,variant', 'integer', 'min:1', 'max:999999999'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'category_ids' => ['required_if:product_type,variant', 'array', 'min:1'],
            'category_ids.*' => ['required', 'string', 'max:26', 'distinct'],
            'catalog_ids' => ['sometimes', 'array'],
            'catalog_ids.*' => ['required', 'string', 'max:26', 'distinct'],
        ]);

        $data['category_ids'] ??= [];
        $data['catalog_ids'] ??= [];

        $product = $this->productService->create(
            $cooperativeId,
            $data,
            $request->user(),
        );

        return redirect()
            ->route('backoffice.products.show', [
                'cooperative' => $cooperativeId,
                'product' => $product->getKey(),
            ])
            ->with('success', 'Le produit a été créé.');
    }

    public function show(
        string $cooperative,
        string $product,
    ): View {
        $cooperativeModel = $this->resolveCooperative($cooperative);

        $productModel = $this->productRepository
            ->findForCooperativeOrFail(
                $product,
                (string) $cooperativeModel->getKey(),
            );

        Gate::authorize('view', $productModel);

        $productModel->loadMissing(['unit', 'primaryImage', 'categories', 'catalogs']);

        if (($productModel->product_type ?? 'simple') === 'variant') {
            $productModel->setRelation('variants', ProductVariant::withTrashed()->with('unit')
                ->where('product_id', $productModel->getKey())
                ->orderBy('label')->get());
        }

        $stockableIds = [$productModel->getKey()];
        if (($productModel->product_type ?? 'simple') === 'variant') {
            $stockableIds = $productModel->variants->modelKeys();
        }

        $stockBalances = InventoryStock::query()
            ->where('cooperative_id', (string) $cooperativeModel->getKey())
            ->whereIn('stockable_id', $stockableIds)
            ->where('stockable_type', ($productModel->product_type ?? 'simple') === 'variant' ? 'variant' : 'product')
            ->get()
            ->keyBy(fn (InventoryStock $stock): string => $stock->stockable_type.'|'.$stock->stockable_id)
            ->map(function (InventoryStock $stock): array {
                $available = $stock->active_count_session_id !== null ? 0 : (
                    (float) $stock->quantity_on_hand
                    - (float) $stock->quantity_reserved_normal
                    - (float) $stock->quantity_quarantined
                    + (float) $stock->quantity_quarantine_authorized
                    - (float) $stock->quantity_reserved_quarantine
                );
                $isWhole = abs($available - round($available)) < 0.000001;

                return [
                    'unit_code' => (string) $stock->unit_code,
                    'available_pieces' => $isWhole ? (string) max(0, (int) round($available)) : null,
                    'requires_normalization' => $stock->unit_code !== 'u',
                    'has_fractional_legacy_value' => ! $isWhole,
                ];
            });

        return view('backoffice.products.show', [
            'cooperative' => $cooperativeModel,
            'product' => $productModel,
            'stockBalances' => $stockBalances,
        ]);
    }

    public function edit(
        string $cooperative,
        string $product,
    ): View {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        $productModel = $this->productRepository
            ->findForCooperativeOrFail($product, $cooperativeId);

        Gate::authorize('update', $productModel);

        return view('backoffice.products.edit', [
            'cooperative' => $cooperativeModel,
            'product' => $productModel,
            'productUnits' => ProductUnit::query()->whereIn('code', ProductUnit::V1_CODES)->where(function ($query) use ($productModel): void {
                $query->where('is_active', true)->orWhere('id', $productModel->unit_id);
            })->orderBy('sort_order')->orderBy('label')->get(),
            'hasVariants' => ($productModel->product_type ?? 'simple') === 'variant',
            'categories' => Category::query()
                ->availableFor($cooperativeId)
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'catalogs' => Catalog::query()
                ->forCooperative($cooperativeId)
                ->active()
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(
        Request $request,
        string $cooperative,
        string $product,
    ): RedirectResponse {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        $productModel = $this->productRepository
            ->findForCooperativeOrFail($product, $cooperativeId);

        Gate::authorize('update', $productModel);

        $isVariantProduct = ($productModel->product_type ?? 'simple') === 'variant';
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string'],
            'translations' => ['sometimes', 'array'],
            'translations.ar' => ['sometimes', 'array'],
            'translations.ar.name' => ['nullable', 'string', 'max:180'],
            'translations.ar.description' => ['nullable', 'string'],
            'translations.en' => ['sometimes', 'array'],
            'translations.en.name' => ['nullable', 'string', 'max:180'],
            'translations.en.description' => ['nullable', 'string'],
            'price' => $isVariantProduct
                ? ['prohibited']
                : ['sometimes', 'required', 'numeric', 'gt:0', 'decimal:0,2'],
            'unit_id' => $isVariantProduct
                ? ['prohibited']
                : ['required', 'string', 'size:26'],
            'reference_value' => $isVariantProduct
                ? ['prohibited']
                : ['sometimes', 'required', 'integer', 'min:1', 'max:999999999'],
            'is_active' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['required', 'string', 'max:26', 'distinct'],
            'catalog_ids' => ['sometimes', 'array'],
            'catalog_ids.*' => ['required', 'string', 'max:26', 'distinct'],
        ]);

        $this->productService->update(
            $productModel,
            $cooperativeId,
            $data,
            $request->user(),
        );

        return redirect()
            ->route('backoffice.products.show', [
                'cooperative' => $cooperativeId,
                'product' => $productModel->getKey(),
            ])
            ->with('success', 'Le produit a été mis à jour.');
    }

    public function destroy(
        Request $request,
        string $cooperative,
        string $product,
    ): RedirectResponse {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        $productModel = $this->productRepository
            ->findForCooperativeOrFail($product, $cooperativeId);

        Gate::authorize('delete', $productModel);

        // ProductService applique la suppression logique (SoftDeletes).
        $this->productService->delete($productModel, $request->user());

        return redirect()
            ->route('backoffice.products.index', [
                'cooperative' => $cooperativeId,
            ])
            ->with('success', 'Le produit a été supprimé.');
    }

    public function restore(
        Request $request,
        string $cooperative,
        string $product,
    ): RedirectResponse {
        $cooperativeModel = $this->resolveCooperative($cooperative);
        $cooperativeId = (string) $cooperativeModel->getKey();

        $productModel = $this->productRepository
            ->findTrashedForCooperativeOrFail($product, $cooperativeId);

        Gate::authorize('restore', $productModel);

        $this->productService->restore($productModel, $request->user());

        return redirect()
            ->route('backoffice.products.show', [
                'cooperative' => $cooperativeId,
                'product' => $productModel->getKey(),
            ])
            ->with('success', 'Le produit a été restauré.');

    }

    /** @return array<string, string> Available inventory quantities in physical pieces. */
    private function stockQuantitiesForProducts(Collection $products, string $cooperativeId): array
    {
        $productIds = $products->modelKeys();
        $variantIds = $products->flatMap(fn (Product $product) => $product->variants->modelKeys())->all();

        $stocks = InventoryStock::query()
            ->where('cooperative_id', $cooperativeId)
            ->where(function ($query) use ($productIds, $variantIds): void {
                $query->where(fn ($query) => $query->where('stockable_type', 'product')->whereIn('stockable_id', $productIds))
                    ->orWhere(fn ($query) => $query->where('stockable_type', 'variant')->whereIn('stockable_id', $variantIds));
            })
            ->get()
            ->keyBy(fn (InventoryStock $stock): string => $stock->stockable_type.'|'.$stock->stockable_id);

        return $products->mapWithKeys(function (Product $product) use ($stocks): array {
            $stockables = ($product->product_type ?? 'simple') === 'variant'
                ? $product->variants->map(fn ($variant): string => 'variant|'.$variant->getKey())
                : collect(['product|'.$product->getKey()]);

            $available = $stockables->sum(function (string $key) use ($stocks): float {
                $stock = $stocks->get($key);
                if ($stock === null || $stock->active_count_session_id !== null) {
                    return 0;
                }

                return max(0,
                    (float) $stock->quantity_on_hand
                    - (float) $stock->quantity_reserved_normal
                    - (float) $stock->quantity_quarantined
                    + (float) $stock->quantity_quarantine_authorized
                    - (float) $stock->quantity_reserved_quarantine
                );
            });

            return [(string) $product->getKey() => rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.')];
        })->all();
    }

    private function resolveCooperative(string $id): Cooperative
    {
        $cooperative = Cooperative::query()->findOrFail($id);

        Gate::authorize('view', $cooperative);

        return $cooperative;
    }

    public function reactivate(
        Request $request,
        string $cooperative,
        string $product,
    ): RedirectResponse {
        $cooperativeModel = $this->resolveCooperative($cooperative);

        $cooperativeId = (string) $cooperativeModel->getKey();

        $productModel = $this->productRepository
            ->findForCooperativeOrFail($product, $cooperativeId);

        Gate::authorize('reactivate', $productModel);

        $this->productService->reactivate($productModel, $request->user());

        return redirect()
            ->route('backoffice.products.show', [
                'cooperative' => $cooperativeId,
                'product' => $productModel->getKey(),
            ])
            ->with('success', 'Le produit a été réactivé avec succès.');
    }
}
