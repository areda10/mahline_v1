<?php

declare(strict_types=1);

namespace App\Support\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

final class SitemapController
{
    private const LOCALES = ['fr', 'ar', 'en'];

    public function __invoke(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $urls = [];

        foreach (self::LOCALES as $locale) {
            foreach (['', '/solution', '/fonctionnalites', '/tarifs', '/a-propos', '/faq', '/partenaires', '/contact', '/boutique'] as $path) {
                $urls[] = $baseUrl.'/'.$locale.$path;
            }
        }

        $publishedCooperatives = Cooperative::query()
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->get(['id', 'translations']);

        foreach ($publishedCooperatives as $cooperative) {
            foreach ($this->availableLocales($cooperative->translations) as $locale) {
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
                        ->where(fn (Builder $price) => $price->whereNotNull('price')
                            ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price')));
                });
            })
            ->with('cooperative:id,translations')
            ->get(['id', 'cooperative_id', 'translations']);

        foreach ($publishedProducts as $product) {
            foreach ($this->availableLocales($product->translations) as $locale) {
                $urls[] = $baseUrl.'/'.$locale.'/boutique/produits/'.$product->getKey();
            }
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->where(function (Builder $category): void {
                $category->whereNull('cooperative_id')
                    ->orWhereHas('cooperative', static fn (Builder $cooperative) => $cooperative
                        ->where('status', CooperativeStatus::ACTIVE)
                        ->whereNotNull('marketplace_published_at'));
            })
            ->whereHas('products', function (Builder $products): void {
                $products->where(function (Builder $ownership): void {
                    $ownership->whereNull('categories.cooperative_id')
                        ->orWhereColumn('products.cooperative_id', 'categories.cooperative_id');
                })->where('products.is_active', true)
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
                                ->where(fn (Builder $price) => $price->whereNotNull('price')
                                    ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price')));
                        });
                    });
            })
            ->get(['id', 'cooperative_id', 'translations']);

        foreach ($categories as $category) {
            $cooperativeIds = $category->cooperative_id !== null
                ? [(string) $category->cooperative_id]
                : $category->products()
                    ->where('products.is_active', true)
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
                                ->where(fn (Builder $price) => $price->whereNotNull('price')
                                    ->orWhereHas('product', static fn (Builder $parent) => $parent->whereNotNull('price')));
                        });
                    })
                    ->distinct()
                    ->pluck('products.cooperative_id')
                    ->map(static fn ($id): string => (string) $id)
                    ->all();

            foreach ($cooperativeIds as $cooperativeId) {
                $cooperative = $publishedCooperatives->first(
                    static fn (Cooperative $item): bool => (string) $item->getKey() === $cooperativeId
                );
                if ($cooperative === null) {
                    continue;
                }

                $available = array_intersect(
                    $this->availableLocales($category->translations),
                    $this->availableLocales($cooperative->translations),
                );

                foreach ($available as $locale) {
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

    /**
     * French is the source language; other locales require a non-empty translated name.
     *
     * @param array<string, mixed>|null $translations
     * @return list<string>
     */
    private function availableLocales(?array $translations): array
    {
        return array_values(array_filter(self::LOCALES, static function (string $locale) use ($translations): bool {
            if ($locale === 'fr') {
                return true;
            }

            $name = data_get($translations, $locale.'.name');

            return is_string($name) && trim($name) !== '';
        }));
    }
}
