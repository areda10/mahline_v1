<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_returns_valid_xml_with_public_localized_pages_and_excludes_unpublished_cooperatives(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $published = Cooperative::factory()->active()->create(['name' => 'Coopérative publiée']);
        $published->forceFill(['marketplace_published_at' => now()])->save();

        $unpublished = Cooperative::factory()->active()->create(['name' => 'Coopérative non publiée']);

        $response = $this->get('/sitemap.xml');

        $xml = new \DOMDocument;
        $this->assertTrue($xml->loadXML($response->getContent()), 'The sitemap response must be well-formed XML.');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', false)
            ->assertSee('<loc>https://mahline.com/fr</loc>', false)
            ->assertSee('<loc>https://mahline.com/ar</loc>', false)
            ->assertSee('<loc>https://mahline.com/en</loc>', false)
            ->assertSee('<loc>https://mahline.com/fr/cooperatives/'.$published->getKey().'</loc>', false)
            ->assertDontSee('<loc>https://mahline.com/ar/cooperatives/'.$published->getKey().'</loc>', false)
            ->assertDontSee('<loc>https://mahline.com/en/cooperatives/'.$published->getKey().'</loc>', false)
            ->assertDontSee((string) $unpublished->getKey(), false)
            ->assertDontSee('/customer/', false)
            ->assertDontSee('/panier', false)
            ->assertDontSee('/cart', false);
    }

    public function test_sitemap_includes_only_purchasable_published_products_and_categories_in_real_locales(): void
    {
        config(['app.url' => 'https://mahline.com']);
        $this->seed(ProductUnitSeeder::class);
        $unitId = ProductUnit::query()->where('code', 'kg')->value('id');

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => ['ar' => ['name' => 'تعاونية']],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitId,
            'price' => '45.00',
            // No source description: a translated name is sufficient for this locale.
            'description' => null,
            'translations' => ['en' => ['name' => 'Published honey']],
        ]);

        $sourceDescriptionProduct = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitId,
            'price' => '32.00',
            'description' => 'Description source uniquement en français.',
            'translations' => [
                'fr' => ['name' => 'Produit description source'],
                'en' => ['name' => 'Source description product'],
            ],
        ]);

        $category = Category::factory()->global()->create([
            'translations' => ['en' => ['name' => 'Honey']],
        ]);
        $product->categories()->attach($category);

        $inactiveCategory = Category::factory()->global()->create([
            'name' => 'Inactive category',
            'is_active' => false,
        ]);
        $product->categories()->attach($inactiveCategory);

        $unpricedProduct = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => null,
            'price' => null,
        ]);

        $inactiveProduct = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitId,
            'price' => '20.00',
            'is_active' => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertSee('<loc>https://mahline.com/fr/boutique/produits/'.$product->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/en/boutique/produits/'.$product->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/fr/boutique/produits/'.$sourceDescriptionProduct->getKey().'</loc>', false)
            ->assertDontSee('<loc>https://mahline.com/en/boutique/produits/'.$sourceDescriptionProduct->getKey().'</loc>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="fr-MA" href="https://mahline.com/fr/boutique/produits/'.$product->getKey().'"/>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="en-MA" href="https://mahline.com/en/boutique/produits/'.$product->getKey().'"/>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="x-default" href="https://mahline.com/fr/boutique/produits/'.$product->getKey().'"/>', false)
            ->assertDontSee('hreflang="ar-MA" href="https://mahline.com/ar/boutique/produits/'.$product->getKey().'"', false)
            ->assertDontSee('<loc>https://mahline.com/ar/boutique/produits/'.$product->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'/categories/'.$category->getKey().'</loc>', false)
            ->assertDontSee('<loc>https://mahline.com/ar/cooperatives/'.$cooperative->getKey().'/categories/'.$category->getKey().'</loc>', false)
            ->assertDontSee('<loc>https://mahline.com/en/cooperatives/'.$cooperative->getKey().'/categories/'.$category->getKey().'</loc>', false)
            ->assertDontSee('/categories/'.$inactiveCategory->getKey(), false)
            ->assertDontSee((string) $unpricedProduct->getKey(), false)
            ->assertDontSee((string) $inactiveProduct->getKey(), false);
    }

    public function test_sitemap_includes_variant_products_only_when_an_active_priced_unit_variant_exists(): void
    {
        config(['app.url' => 'https://mahline.com']);
        $this->seed(ProductUnitSeeder::class);
        $unitId = ProductUnit::query()->where('code', 'kg')->value('id');

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => ['en' => ['name' => 'Variant cooperative']],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $eligible = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit variante éligible sitemap',
            'unit_id' => null,
            'price' => null,
        ]);
        ProductVariant::factory()->for($eligible)->create([
            'unit_id' => $unitId,
            'price' => '25.00',
            'is_active' => true,
        ]);

        $variantCategory = Category::factory()->global()->create([
            'translations' => ['en' => ['name' => 'Variant products']],
        ]);
        $eligible->categories()->attach($variantCategory);

        $parentPriced = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit variante prix parent sitemap',
            'unit_id' => null,
            'price' => '17.00',
        ]);
        ProductVariant::factory()->for($parentPriced)->create([
            'unit_id' => $unitId,
            'price' => null,
            'is_active' => true,
        ]);

        $inactiveOnly = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit variante inactive sitemap',
            'unit_id' => null,
            'price' => null,
        ]);
        ProductVariant::factory()->for($inactiveOnly)->create([
            'unit_id' => $unitId,
            'price' => '30.00',
            'is_active' => false,
        ]);

        $unitlessOnly = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit variante sans unité sitemap',
            'unit_id' => null,
            'price' => null,
        ]);
        ProductVariant::factory()->for($unitlessOnly)->create([
            'unit_id' => null,
            'price' => '5.00',
            'is_active' => true,
        ]);

        $deletedOnly = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit variante supprimée sitemap',
            'unit_id' => null,
            'price' => null,
        ]);
        $deletedVariant = ProductVariant::factory()->for($deletedOnly)->create([
            'unit_id' => $unitId,
            'price' => '40.00',
            'is_active' => true,
        ]);
        $deletedVariant->delete();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>https://mahline.com/fr/boutique/produits/'.$eligible->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/fr/boutique/produits/'.$parentPriced->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'/categories/'.$variantCategory->getKey().'</loc>', false)
            ->assertSee('<loc>https://mahline.com/en/cooperatives/'.$cooperative->getKey().'/categories/'.$variantCategory->getKey().'</loc>', false)
            ->assertDontSee((string) $inactiveOnly->getKey(), false)
            ->assertDontSee((string) $unitlessOnly->getKey(), false)
            ->assertDontSee((string) $deletedOnly->getKey(), false);
    }

    public function test_sitemap_loads_global_category_products_without_per_category_queries(): void
    {
        config(['app.url' => 'https://mahline.com']);
        $this->seed(ProductUnitSeeder::class);
        $unitId = ProductUnit::query()->where('code', 'kg')->value('id');

        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitId,
            'price' => '12.00',
        ]);

        foreach (range(1, 3) as $index) {
            $category = Category::factory()->global()->create([
                'name' => 'Sitemap category '.$index,
            ]);
            $product->categories()->attach($category);
        }

        $categoryProductQueries = 0;
        DB::listen(static function ($query) use (&$categoryProductQueries): void {
            if (str_contains(strtolower($query->sql), 'category_product')) {
                $categoryProductQueries++;
            }
        });

        $this->get('/sitemap.xml')
            ->assertOk();

        $this->assertSame(
            2,
            $categoryProductQueries,
            'Category eligibility and product eager loading should use a fixed number of queries, not one query per category.',
        );
    }

    public function test_sitemap_hreflang_alternates_are_existing_reciprocal_urls(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'ar' => ['name' => 'تعاونية'],
                'en' => ['name' => 'Cooperative'],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $response = $this->get('/sitemap.xml')->assertOk();

        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()));

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xpath->registerNamespace('xhtml', 'http://www.w3.org/1999/xhtml');

        $locations = [];
        foreach ($xpath->query('//sm:url/sm:loc') as $location) {
            $locations[] = $location->textContent;
        }

        $this->assertCount(count(array_unique($locations)), $locations, 'Sitemap locations must be unique.');

        foreach ($xpath->query('//sm:url') as $urlNode) {
            $location = $xpath->query('./sm:loc', $urlNode)->item(0)?->textContent;
            $this->assertNotNull($location);
            $this->assertStringStartsWith('https://mahline.com/', $location);

            foreach ($xpath->query('./xhtml:link[@rel="alternate"]', $urlNode) as $alternate) {
                $href = $alternate->getAttribute('href');
                $hreflang = $alternate->getAttribute('hreflang');

                if ($hreflang === 'x-default') {
                    $expectedFrenchUrl = preg_replace(
                        '#^https://mahline\\.com/(?:ar|en)(?=/|$)#',
                        'https://mahline.com/fr',
                        $location,
                    );

                    $this->assertSame($expectedFrenchUrl, $href);

                    continue;
                }

                $this->assertContains($href, $locations, 'Every hreflang target must have its own sitemap URL.');

                $targetNode = null;
                foreach ($xpath->query('//sm:url') as $candidateNode) {
                    if ($xpath->query('./sm:loc', $candidateNode)->item(0)?->textContent === $href) {
                        $targetNode = $candidateNode;
                        break;
                    }
                }
                $this->assertNotNull($targetNode, 'Every hreflang target must resolve to a sitemap entry.');

                $reciprocal = false;
                foreach ($xpath->query('./xhtml:link[@rel="alternate"]', $targetNode) as $targetAlternate) {
                    if ($targetAlternate->getAttribute('href') === $location
                        && $targetAlternate->getAttribute('hreflang') !== 'x-default') {
                        $reciprocal = true;
                        break;
                    }
                }

                $this->assertTrue($reciprocal, 'Hreflang alternates must reference each other.');
            }
        }
    }

    public function test_large_sitemap_uses_an_index_and_bounded_xml_documents(): void
    {
        config([
            'app.url' => 'https://mahline.com',
            'seo.sitemap_index_threshold' => 0,
            'seo.sitemap_chunk_size' => 1,
        ]);

        $first = Cooperative::factory()->active()->create();
        $first->forceFill(['marketplace_published_at' => now()])->save();

        $second = Cooperative::factory()->active()->create();
        $second->forceFill(['marketplace_published_at' => now()])->save();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('https://mahline.com/sitemap/static/1.xml', false)
            ->assertSee('https://mahline.com/sitemap/cooperatives/2.xml', false);

        $this->get('/sitemap/static/1.xml')
            ->assertOk()
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', false)
            ->assertSee('<loc>https://mahline.com/fr</loc>', false);

        $expectedSecondPageCooperative = collect([$first, $second])
            ->sortBy(static fn (Cooperative $cooperative): string => (string) $cooperative->getKey())
            ->last();

        $this->get('/sitemap/cooperatives/2.xml')
            ->assertOk()
            ->assertSee('<loc>https://mahline.com/fr/cooperatives/'.$expectedSecondPageCooperative->getKey().'</loc>', false);

        $this->get('/sitemap/unknown/1.xml')->assertNotFound();
    }

    public function test_sitemap_route_is_registered_and_not_localized(): void
    {
        $this->assertSame('/sitemap.xml', route('seo.sitemap', [], false));

        $this->get('/fr/sitemap.xml')->assertNotFound();
    }
}
