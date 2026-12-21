<?php

declare(strict_types=1);

namespace App\Domains\Products\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ProductStorefrontController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'string', 'size:26'],
            'cooperative_id' => ['nullable', 'string', 'size:26'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,name'],
        ]);

        $products = Product::query()
            ->with([
                'cooperative.logo',
                'primaryImage',
                'unit',
                'activeVariants' => static fn (HasMany $variants) => $variants
                    ->whereNotNull('unit_id')
                    ->whereHas('unit')
                    ->where(function (Builder $price) {
                        $price->whereNotNull('price')
                            ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price'));
                    })
                    ->with('unit'),
                'categories' => static fn ($query) => $query->where('categories.is_active', true),
            ])
            ->where('is_active', true);

        $this->applyPublishedVisibility($products);

        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $locale = (string) $request->route('locale', app()->getLocale());

            $products->where(function (Builder $query) use ($term, $locale): void {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
                    ->orWhere("translations->{$locale}->name", 'like', '%'.$term.'%')
                    ->orWhere("translations->{$locale}->description", 'like', '%'.$term.'%')
                    ->orWhereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                        ->where('name', 'like', '%'.$term.'%')
                        ->orWhere("translations->{$locale}->name", 'like', '%'.$term.'%'));
            });
        }

        if (! empty($filters['category_id'])) {
            $products->whereHas('categories', static fn (Builder $query) => $query
                ->whereKey($filters['category_id'])
                ->where('categories.is_active', true));
        }

        if (! empty($filters['cooperative_id'])) {
            $products->where('cooperative_id', $filters['cooperative_id']);
        }

        $eligibleVariantPrice = ProductVariant::query()
            ->selectRaw('MIN(COALESCE(product_variants.price, products.price))')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('product_variants.is_active', true)
            ->whereNotNull('product_variants.unit_id')
            ->whereHas('unit')
            ->where(function (Builder $price): void {
                $price->whereNotNull('product_variants.price')
                    ->orWhereNotNull('products.price');
            });

        $displayPriceSql = 'COALESCE(('.$eligibleVariantPrice->toSql().'), products.price)';

        if (isset($filters['min_price'])) {
            $products->whereRaw($displayPriceSql.' >= ?', [
                ...$eligibleVariantPrice->getBindings(),
                $filters['min_price'],
            ]);
        }

        if (isset($filters['max_price'])) {
            $products->whereRaw($displayPriceSql.' <= ?', [
                ...$eligibleVariantPrice->getBindings(),
                $filters['max_price'],
            ]);
        }

        if (in_array($filters['sort'] ?? '', ['price_asc', 'price_desc'], true)) {
            $products->select('products.*')
                ->selectSub($eligibleVariantPrice, 'storefront_min_variant_price');
        }

        // Sort by the name visitors actually see in the active storefront locale.
        // The locale is constrained to supported storefront languages before it is
        // used to build a bound JSON path (never interpolated into SQL).
        $locale = (string) $request->route('locale', app()->getLocale());
        $locale = in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
        $localizedNamePath = '$."'.$locale.'".name';
        $localizedNameOrder = static fn (Builder $query) => $query->orderByRaw(
            "COALESCE(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(products.translations, ?))), ''), products.name) ASC",
            [$localizedNamePath],
        );

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $products->orderByRaw('COALESCE(storefront_min_variant_price, products.price) ASC'),
            'price_desc' => $products->orderByRaw('COALESCE(storefront_min_variant_price, products.price) DESC'),
            'name' => null,
            default => $products->orderByDesc('created_at'),
        };

        if (in_array($filters['sort'] ?? '', ['price_asc', 'price_desc', 'name'], true)) {
            $localizedNameOrder($products);
        }

        // Every user-selected sort needs a unique final key: equal prices or names
        // must not move unpredictably between pages when records are inserted.
        $products->orderBy('products.id');

        $categories = Category::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('cooperative_id')
                    ->orWhereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                        ->where('status', CooperativeStatus::ACTIVE)
                        ->whereNotNull('marketplace_published_at'));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $cooperatives = Cooperative::query()
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('storefront.products.index', [
            'products' => $products->paginate(12)->withQueryString(),
            'categories' => $categories,
            'cooperatives' => $cooperatives,
            'filters' => $filters,
        ]);
    }

    public function show(string $locale, string $product): View
    {
        $query = Product::query()
            ->with([
                'cooperative.logo',
                'primaryImage',
                'images',
                'unit',
                'activeVariants' => static fn (HasMany $variants) => $variants
                    ->whereNotNull('unit_id')
                    ->whereHas('unit')
                    ->where(function (Builder $price) {
                        $price->whereNotNull('price')
                            ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price'));
                    })
                    ->with('unit'),
                'categories' => static fn ($categories) => $categories
                    ->where('categories.is_active', true),
            ])
            ->whereKey($product)
            ->where('is_active', true);

        $this->applyPublishedVisibility($query);

        $productModel = $query->firstOrFail();

        $relatedProducts = Product::query()
            ->with([
                'primaryImage',
                'unit',
                'activeVariants' => static fn (HasMany $variants) => $variants
                    ->whereNotNull('unit_id')
                    ->whereHas('unit')
                    ->where(function (Builder $price) {
                        $price->whereNotNull('price')
                            ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price'));
                    })
                    ->with('unit'),
            ])
            ->where('id', '!=', $productModel->getKey())
            ->where('cooperative_id', $productModel->cooperative_id)
            ->where('is_active', true);

        $this->applyPublishedVisibility($relatedProducts);

        $relatedProducts = $relatedProducts->latest()
            ->limit(4)
            ->get();

        $relatedProducts->each(static function (Product $related): void {
            $variantPrices = $related->activeVariants
                ->map(static fn ($variant) => $variant->price ?? $related->price)
                ->filter(static fn ($price) => $price !== null);

            $related->setAttribute(
                'storefront_has_priced_variants',
                $variantPrices->isNotEmpty(),
            );
            $related->setAttribute(
                'storefront_display_price',
                $variantPrices->isNotEmpty() ? $variantPrices->min() : $related->price,
            );
        });

        $hasVariants = $productModel->variants()->withTrashed()->exists();

        return view('storefront.products.show', [
            'product' => $productModel,
            'relatedProducts' => $relatedProducts,
            'hasVariants' => $hasVariants,
            'variantsAvailable' => $productModel->activeVariants->isNotEmpty(),
        ]);
    }

    private function applyPublishedVisibility(Builder $query): void
    {
        $query
            ->whereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                ->where('status', CooperativeStatus::ACTIVE)
                ->whereNotNull('marketplace_published_at'))
            ->where(function (Builder $product): void {
                $product->where(function (Builder $simple): void {
                    $simple->whereNotNull('unit_id')
                        ->whereNotNull('price')
                        ->whereDoesntHave('variants', static fn (Builder $variants) => $variants->withTrashed());
                })->orWhereHas('activeVariants', static function (Builder $variants): void {
                    $variants->whereNotNull('unit_id')
                        ->whereHas('unit')
                        ->where(function (Builder $price): void {
                            $price->whereNotNull('price')
                                ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price'));
                        });
                });
            });
    }
}
