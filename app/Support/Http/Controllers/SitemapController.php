<?php

declare(strict_types=1);

namespace App\Support\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

final class SitemapController
{
    public function __invoke(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $locales = ['fr', 'ar', 'en'];
        $urls = [];

        foreach ($locales as $locale) {
            foreach (['', '/solution', '/fonctionnalites', '/tarifs', '/a-propos', '/faq', '/partenaires', '/contact', '/boutique'] as $path) {
                $urls[] = $baseUrl.'/'.$locale.$path;
            }
        }

        $publishedCooperatives = Cooperative::query()
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->get(['id']);

        foreach ($publishedCooperatives as $cooperative) {
            foreach ($locales as $locale) {
                $urls[] = $baseUrl.'/'.$locale.'/cooperatives/'.$cooperative->getKey();
            }
        }

        $publishedProducts = Product::query()
            ->where('is_active', true)
            ->whereHas('cooperative', static fn (Builder $query) => $query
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
            })
            ->get(['id']);

        foreach ($publishedProducts as $product) {
            foreach ($locales as $locale) {
                $urls[] = $baseUrl.'/'.$locale.'/boutique/produits/'.$product->getKey();
            }
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', static fn (Builder $products) => $products
                ->where('is_active', true)
                ->whereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                    ->where('status', CooperativeStatus::ACTIVE)
                    ->whereNotNull('marketplace_published_at')))
            ->with('cooperative:id')
            ->get();

        foreach ($categories as $category) {
            $cooperativeIds = $category->cooperative_id !== null
                ? [(string) $category->cooperative_id]
                : $category->products()
                    ->where('products.is_active', true)
                    ->whereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                        ->where('status', CooperativeStatus::ACTIVE)
                        ->whereNotNull('marketplace_published_at'))
                    ->distinct()
                    ->pluck('products.cooperative_id')
                    ->map(static fn ($id): string => (string) $id)
                    ->all();

            foreach ($cooperativeIds as $cooperativeId) {
                foreach ($locales as $locale) {
                    $urls[] = $baseUrl.'/'.$locale.'/cooperatives/'.$cooperativeId.'/categories/'.$category->getKey();
                }
            }
        }

        $urls = array_values(array_unique($urls));
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url).'</loc></url>'.PHP_EOL;
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
