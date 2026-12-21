<?php

declare(strict_types=1);

namespace App\Support\Seo;

use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class SitemapGenerator
{
    private const LOCALES = ['fr', 'ar', 'en'];

    private const HREFLANG = [
        'fr' => 'fr-MA',
        'ar' => 'ar-MA',
        'en' => 'en-MA',
    ];

    private const CACHE_TTL_SECONDS = 900;

    private const CACHE_VERSION = 'v2';

    public function index(string $baseUrl): Response
    {
        $cacheHost = sha1($baseUrl);
        $counts = Cache::remember($this->cacheKey('counts', $cacheHost), self::CACHE_TTL_SECONDS, fn (): array => $this->datasetCounts());

        // Keep the traditional URL-set response while the complete sitemap is safely
        // below protocol limits. Large installations switch to an index of bounded files.
        if (array_sum($counts) <= max(0, (int) config('seo.sitemap_index_threshold', 10000))) {
            $xml = Cache::remember($this->cacheKey('root', $cacheHost), self::CACHE_TTL_SECONDS, function () use ($baseUrl, $counts): string {
                $entries = [];
                $size = $this->chunkSize();

                foreach ($counts as $type => $count) {
                    if ($count === 0) {
                        continue;
                    }

                    $pages = max(1, (int) ceil($count / $size));
                    for ($page = 1; $page <= $pages; $page++) {
                        $entries = array_merge($entries, $this->entriesFor($type, $page, $baseUrl));
                    }
                }

                return $this->urlSet($entries);
            });
        } else {
            $xml = Cache::remember($this->cacheKey('index', $cacheHost), self::CACHE_TTL_SECONDS, function () use ($baseUrl, $counts): string {
                $size = $this->chunkSize();
                $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
                    .'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

                foreach ($counts as $type => $count) {
                    if ($count === 0) {
                        continue;
                    }

                    $pages = max(1, (int) ceil($count / $size));
                    for ($page = 1; $page <= $pages; $page++) {
                        $location = $baseUrl.'/sitemap/'.$type.'/'.$page.'.xml';
                        $xml .= '  <sitemap><loc>'.e($location).'</loc></sitemap>'.PHP_EOL;
                    }
                }

                return $xml.'</sitemapindex>';
            });
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /**
     * @return array{static: int, cooperatives: int, products: int, categories: int}
     */
    private function datasetCounts(): array
    {
        return [
            'static' => 1,
            'cooperatives' => (int) Cooperative::query()
                ->where('status', CooperativeStatus::ACTIVE)
                ->whereNotNull('marketplace_published_at')
                ->count(),
            'products' => (int) $this->eligibleProducts()->count(),
            'categories' => (int) DB::query()
                ->fromSub($this->eligibleCategoryPairs()->distinct(), 'eligible_category_pairs')
                ->count(),
        ];
    }

    private function entriesFor(string $type, int $page, string $baseUrl): array
    {
        $offset = ($page - 1) * $this->chunkSize();

        return match ($type) {
            'static' => $this->staticEntries($baseUrl),
            'cooperatives' => $this->cooperativeEntries($baseUrl, $offset),
            'products' => $this->productEntries($baseUrl, $offset),
            'categories' => $this->categoryEntries($baseUrl, $offset),
        };
    }

    public function chunk(string $type, int $page, string $baseUrl): Response
    {
        abort_unless(in_array($type, ['static', 'cooperatives', 'products', 'categories'], true), 404);
        abort_if($page < 1, 404);

        $counts = Cache::remember(
            $this->cacheKey('counts', sha1($baseUrl)),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->datasetCounts(),
        );
        $count = $counts[$type] ?? 0;
        abort_if($count === 0 || $page > (int) ceil($count / $this->chunkSize()), 404);

        $xml = Cache::remember($this->cacheKey($type, (string) $page, sha1($baseUrl)), self::CACHE_TTL_SECONDS, function () use ($type, $page, $baseUrl): string {
            return $this->urlSet($this->entriesFor($type, $page, $baseUrl));
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function staticEntries(string $baseUrl): array
    {
        $entries = [];
        foreach (['', '/solution', '/fonctionnalites', '/tarifs', '/a-propos', '/faq', '/partenaires', '/contact', '/boutique'] as $path) {
            $this->appendLocalized($entries, $baseUrl, self::LOCALES, static fn (string $locale): string => '/'.$locale.$path);
        }

        return $entries;
    }

    private function cooperativeEntries(string $baseUrl, int $offset): array
    {
        $cooperatives = Cooperative::query()
            ->where('status', CooperativeStatus::ACTIVE)
            ->whereNotNull('marketplace_published_at')
            ->orderBy('id')
            ->offset($offset)
            ->limit($this->chunkSize())
            ->get(['id', 'translations']);

        $entries = [];
        foreach ($cooperatives as $cooperative) {
            $id = (string) $cooperative->getKey();
            $this->appendLocalized(
                $entries,
                $baseUrl,
                $this->availableLocales($cooperative->translations),
                static fn (string $locale): string => '/'.$locale.'/cooperatives/'.$id,
            );
        }

        return $entries;
    }

    private function productEntries(string $baseUrl, int $offset): array
    {
        $products = $this->eligibleProducts()
            ->orderBy('products.id')
            ->offset($offset)
            ->limit($this->chunkSize())
            ->get(['products.id', 'products.translations', 'products.description']);

        $entries = [];
        foreach ($products as $product) {
            $id = (string) $product->getKey();
            $this->appendLocalized(
                $entries,
                $baseUrl,
                $this->availableProductLocales($product->translations, $product->description),
                static fn (string $locale): string => '/'.$locale.'/boutique/produits/'.$id,
            );
        }

        return $entries;
    }

    private function categoryEntries(string $baseUrl, int $offset): array
    {
        $pairs = $this->eligibleCategoryPairs()
            ->select([
                'categories.id as category_id',
                'categories.translations as category_translations',
                'cooperatives.id as cooperative_id',
                'cooperatives.translations as cooperative_translations',
            ])
            ->distinct()
            ->orderBy('categories.id')
            ->orderBy('cooperatives.id')
            ->offset($offset)
            ->limit($this->chunkSize())
            ->get();

        $entries = [];
        foreach ($pairs as $pair) {
            $categoryTranslations = $this->decodeTranslations($pair->category_translations);
            $cooperativeTranslations = $this->decodeTranslations($pair->cooperative_translations);
            $locales = array_values(array_intersect(
                $this->availableLocales($categoryTranslations),
                $this->availableLocales($cooperativeTranslations),
            ));

            $categoryId = (string) $pair->category_id;
            $cooperativeId = (string) $pair->cooperative_id;
            $this->appendLocalized(
                $entries,
                $baseUrl,
                $locales,
                static fn (string $locale): string => '/'.$locale.'/cooperatives/'.$cooperativeId.'/categories/'.$categoryId,
            );
        }

        return $entries;
    }

    private function eligibleProducts(): Builder
    {
        return Product::query()
            ->where('products.is_active', true)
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
            });
    }

    /**
     * Returns one row per eligible category/cooperative pair. The query stays in SQL,
     * so global categories do not require loading all their products into PHP memory.
     */
    private function eligibleCategoryPairs(): \Illuminate\Database\Query\Builder
    {
        $eligibleVariant = DB::table('product_variants as pv')
            ->whereColumn('pv.product_id', 'products.id')
            ->where('pv.is_active', true)
            ->whereNull('pv.deleted_at')
            ->whereNotNull('pv.unit_id')
            ->whereExists(static fn ($unit) => $unit->selectRaw('1')
                ->from('product_units as pu')
                ->whereColumn('pu.id', 'pv.unit_id'))
            ->where(function ($price): void {
                $price->whereNotNull('pv.price')
                    ->orWhereNotNull('products.price');
            });

        return DB::table('category_product')
            ->join('categories', 'categories.id', '=', 'category_product.category_id')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->join('cooperatives', 'cooperatives.id', '=', 'products.cooperative_id')
            ->whereNull('categories.deleted_at')
            ->whereNull('products.deleted_at')
            ->whereNull('cooperatives.deleted_at')
            ->where('categories.is_active', true)
            ->where('products.is_active', true)
            ->where('cooperatives.status', CooperativeStatus::ACTIVE->value)
            ->whereNotNull('cooperatives.marketplace_published_at')
            ->where(function ($ownership): void {
                $ownership->whereNull('categories.cooperative_id')
                    ->orWhereColumn('categories.cooperative_id', 'products.cooperative_id');
            })
            ->where(function ($product) use ($eligibleVariant): void {
                $product->where(function ($simple): void {
                    $simple->whereNotNull('products.unit_id')
                        ->whereNotNull('products.price')
                        ->whereNotExists(static fn ($variants) => $variants->selectRaw('1')
                            ->from('product_variants')
                            ->whereColumn('product_variants.product_id', 'products.id'));
                })->orWhereExists($eligibleVariant);
            })
            ->where(function ($categoryCooperative): void {
                $categoryCooperative->whereNull('categories.cooperative_id')
                    ->orWhereExists(static fn ($published) => $published->selectRaw('1')
                        ->from('cooperatives as category_cooperatives')
                        ->whereColumn('category_cooperatives.id', 'categories.cooperative_id')
                        ->whereNull('category_cooperatives.deleted_at')
                        ->where('category_cooperatives.status', CooperativeStatus::ACTIVE->value)
                        ->whereNotNull('category_cooperatives.marketplace_published_at'));
            })
            ->select([
                'categories.id as category_id',
                'categories.translations as category_translations',
                'cooperatives.id as cooperative_id',
                'cooperatives.translations as cooperative_translations',
            ]);
    }

    private function appendLocalized(array &$entries, string $baseUrl, array $locales, callable $path): void
    {
        $alternates = [];
        foreach ($locales as $locale) {
            if (isset(self::HREFLANG[$locale])) {
                $alternates[$locale] = $baseUrl.$path($locale);
            }
        }

        foreach ($alternates as $url) {
            $entries[] = [
                'loc' => $url,
                'alternates' => $alternates,
                'x_default' => $alternates['fr'] ?? null,
            ];
        }
    }

    private function urlSet(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'.PHP_EOL;

        foreach ($entries as $entry) {
            $xml .= '  <url><loc>'.e($entry['loc']).'</loc>'.PHP_EOL;
            foreach ($entry['alternates'] as $locale => $url) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="'.self::HREFLANG[$locale].'" href="'.e($url).'"/>'.PHP_EOL;
            }
            if ($entry['x_default'] !== null) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($entry['x_default']).'"/>'.PHP_EOL;
            }
            $xml .= '  </url>'.PHP_EOL;
        }

        return $xml.'</urlset>';
    }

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

    private function availableProductLocales(?array $translations, ?string $sourceDescription): array
    {
        return array_values(array_filter(
            $this->availableLocales($translations),
            static function (string $locale) use ($translations, $sourceDescription): bool {
                if ($locale === 'fr' || ! is_string($sourceDescription) || trim($sourceDescription) === '') {
                    return true;
                }

                $localizedDescription = data_get($translations, $locale.'.description');

                return is_string($localizedDescription) && trim($localizedDescription) !== '';
            },
        ));
    }

    private function decodeTranslations(mixed $translations): ?array
    {
        if (is_array($translations)) {
            return $translations;
        }

        if (! is_string($translations)) {
            return null;
        }

        $decoded = json_decode($translations, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function chunkSize(): int
    {
        return max(1, min(5000, (int) config('seo.sitemap_chunk_size', 5000)));
    }

    private function cacheKey(string ...$parts): string
    {
        return 'seo:sitemap:'.self::CACHE_VERSION.':'.implode(':', $parts);
    }
}
