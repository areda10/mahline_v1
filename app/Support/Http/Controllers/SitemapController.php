<?php

declare(strict_types=1);

namespace App\\Support\\Http\\Controllers;

use App\\Domains\\Categories\\Models\\Category;
use App\\Domains\\Cooperatives\\Enums\\CooperativeStatus;
use App\\Domains\\Cooperatives\\Models\\Cooperative;
use App\\Domains\\Products\\Models\\Product;
use Illuminate\\Database\\Eloquent\\Builder;
use Illuminate\\Http\\Response;

final class SitemapController
{
    private const LOCALES = ['fr', 'ar', 'en'];

    private const HREFLANG = [
        'fr' => 'fr-MA',
        'ar' => 'ar-MA',
        'en' => 'en-MA',
    ];

    public function __invoke(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $urls = [];

        foreach (['', '/solution', '/fonctionnalites', '/tarifs', '/a-propos', '/faq', '/partenaires', '/contact', '/boutique'] as $path) {
            $this->addLocalizedUrls(
                $urls,
                $baseUrl,
                self::LOCALES,
                static fn (string $locale): string => '/'.$locale.$path,
            );
        }

        $publishedCooperatives = Cooperative::query()
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->get(['id', 'translations']);

        foreach ($publishedCooperatives as $cooperative) {
            $cooperativeId = (string) $cooperative->getKey();
            $this->addLocalizedUrls(
                $urls,
                $baseUrl,
                $this->availableLocales($cooperative->translations),
                static fn (string $locale): string => '/'.$locale.'/cooperatives/'.$cooperativeId,
            );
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
            ->get(['id', 'cooperative_id', 'translations']);

        foreach ($publishedProducts as $product) {
            $productId = (string) $product->getKey();
            $this->addLocalizedUrls(
                $urls,
                $baseUrl,
                $this->availableLocales($product->translations),
                static fn (string $locale): string => '/'.$locale.'/boutique/produits/'.$productId,
            );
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

                $availableLocales = array_values(array_intersect(
                    $this->availableLocales($category->translations),
                    $this->availableLocales($cooperative->translations),
                ));
                $this->addLocalizedUrls(
                    $urls,
                    $baseUrl,
                    $availableLocales,
                    static fn (string $locale): string => '/'.$locale.'/cooperatives/'.$cooperativeId.'/categories/'.$category->getKey(),
                );
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'.PHP_EOL;

        foreach ($urls as $entry) {
            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.e($entry['loc']).'</loc>'.PHP_EOL;

            foreach ($entry['alternates'] as $locale => $alternateUrl) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="'.self::HREFLANG[$locale].'" href="'.e($alternateUrl).'"/>'.PHP_EOL;
            }

            if ($entry['x_default'] !== null) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($entry['x_default']).'"/>'.PHP_EOL;
            }

            $xml .= '  </url>'.PHP_EOL;
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /**
     * @param  array<string, array{loc: string, alternates: array<string, string>, x_default: ?string}>  $urls
     * @param  list<string>  $locales
     */
    private function addLocalizedUrls(array &$urls, string $baseUrl, array $locales, callable $pathForLocale): void
    {
        $alternates = [];

        foreach ($locales as $locale) {
            if (! isset(self::HREFLANG[$locale])) {
                continue;
            }

            $alternates[$locale] = $baseUrl.$pathForLocale($locale);
        }

        foreach ($alternates as $url) {
            $urls[$url] = [
                'loc' => $url,
                'alternates' => $alternates,
                'x_default' => $alternates['fr'] ?? null,
            ];
        }
    }

    /**
     * French is the source language; other locales require a non-empty translated name.
     *
     * @param  array<string, mixed>|null  $translations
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
