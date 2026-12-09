<?php

declare(strict_types=1);

namespace App\\Domains\\Cooperatives\\Http\\Controllers;

use App\\Domains\\Categories\\Models\\Category;
use App\\Domains\\Cooperatives\\Enums\\CooperativeStatus;
use App\\Domains\\Cooperatives\\Models\\Cooperative;
use App\\Domains\\Products\\Models\\Product;
use Illuminate\\Database\\Eloquent\\Builder;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

final class CooperativeStorefrontController
{
    public function show(Request $request, string $locale, string $cooperative): View
    {
        $section = $request->string('section')->toString();
        $section = in_array($section, ['products', 'categories', 'about'], true) ? $section : 'products';

        return $this->render($cooperative, $section);
    }

    public function category(string $locale, string $cooperative, string $category): View
    {
        return $this->render($cooperative, 'categories', $category);
    }

    private function render(string $cooperativeId, string $section, ?string $categoryId = null): View
    {
        $cooperative = Cooperative::query()
            ->with(['logo', 'photos', 'address.country'])
            ->whereKey($cooperativeId)
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->firstOrFail();

        $visibleProducts = $this->visibleProducts($cooperative);
        $categories = Category::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('cooperative_id')->orWhere('cooperative_id', $cooperative->getKey()))
            ->whereHas('products', fn (Builder $products) => $products
                ->where('cooperative_id', $cooperative->getKey())
                ->where('is_active', true)
                ->whereHas('cooperative', fn (Builder $owner) => $owner
                    ->where('status', CooperativeStatus::ACTIVE)
                    ->whereNotNull('marketplace_published_at'))
                ->where(function (Builder $product): void {
                    $product->where(function (Builder $simple): void {
                        $simple->whereNotNull('unit_id')
                            ->whereNotNull('price')
                            ->whereDoesntHave('variants', fn (Builder $variants) => $variants->withTrashed());
                    })->orWhereHas('activeVariants', function (Builder $variants): void {
                        $variants->whereNotNull('unit_id')->whereHas('unit')
                            ->where(fn (Builder $price) => $price->whereNotNull('price')
                                ->orWhereHas('product', fn (Builder $parent) => $parent->whereNotNull('price')));
                    });
                }))
            ->orderBy('sort_order')->orderBy('name')->get();

        $selectedCategory = null;
        $productsQuery = clone $visibleProducts;
        if ($categoryId !== null) {
            $selectedCategory = $categories->first(fn (Category $item) => (string) $item->getKey() === $categoryId);
            abort_if($selectedCategory === null, 404);
            $productsQuery->whereHas('categories', fn (Builder $query) => $query
                ->whereKey($selectedCategory->getKey())
                ->where('categories.is_active', true));
        }

        $products = $productsQuery->with([
            'cooperative.logo', 'primaryImage', 'unit',
            'activeVariants' => fn (HasMany $variants) => $variants
                ->whereNotNull('unit_id')->whereHas('unit')
                ->where(fn (Builder $price) => $price->whereNotNull('price')
                    ->orWhereHas('product', fn (Builder $parent) => $parent->whereNotNull('price')))
                ->with('unit'),
        ])->latest()->paginate(12)->withQueryString();

        $coverImage = $cooperative->photos->first() ?? $cooperative->logo;

        return view('storefront.cooperatives.show', [
            'cooperative' => $cooperative,
            'coverImage' => $coverImage,
            'categories' => $categories,
            'products' => $products,
            'section' => $section,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    private function visibleProducts(Cooperative $cooperative): Builder
    {
        return Product::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('is_active', true)
            ->where(function (Builder $product): void {
                $product->where(function (Builder $simple): void {
                    $simple->whereNotNull('unit_id')
                        ->whereNotNull('price')
                        ->whereDoesntHave('variants', fn (Builder $variants) => $variants->withTrashed());
                })->orWhereHas('activeVariants', function (Builder $variants): void {
                    $variants->whereNotNull('unit_id')->whereHas('unit')
                        ->where(fn (Builder $price) => $price->whereNotNull('price')
                            ->orWhereHas('product', fn (Builder $parent) => $parent->whereNotNull('price')));
                });
            });
    }
}
