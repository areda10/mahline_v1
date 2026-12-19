<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProductShopFilteredPaginationSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtered_shop_pagination_preserves_filters_but_uses_unfiltered_canonical(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $this->seed(ProductUnitSeeder::class);

        $unitId = ProductUnit::query()->where('code', 'kg')->value('id');
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();
        $catalog = Catalog::factory()->create([
            'cooperative_id' => $cooperative->getKey(),
            'is_active' => true,
        ]);
        $category = Category::factory()->global()->create([
            'name' => 'Catégorie pagination SEO',
            'is_active' => true,
        ]);

        for ($index = 1; $index <= 13; $index++) {
            $name = sprintf('Produit pagination SEO %02d', $index);
            $product = Product::factory()->forCooperative($cooperative)->create([
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
                'unit_id' => $unitId,
                'price' => '10.00',
                'is_active' => true,
            ]);
            $catalog->products()->attach($product);
            $product->categories()->attach($category);
        }

        config(['app.url' => 'https://mahline.com']);

        $baseUrl = 'https://mahline.com'.route('storefront.products.index', [
            'locale' => 'fr',
        ], false);

        $response = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'category_id' => (string) $category->getKey(),
            'min_price' => '10',
            'sort' => 'name',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.$baseUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$baseUrl.'">', false)
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('hreflang="fr-MA" href="'.$baseUrl.'"', false)
            ->assertSee('hreflang="ar-MA" href="https://mahline.com/ar/boutique"', false)
            ->assertSee('hreflang="en-MA" href="https://mahline.com/en/boutique"', false)
            ->assertSee('hreflang="x-default" href="'.$baseUrl.'"', false)
            ->assertSee('"url":"'.$baseUrl.'"', false)
            ->assertSee('Produit pagination SEO 13')
            ->assertDontSee('Produit pagination SEO 01');

        $html = html_entity_decode($response->getContent() ?? '', ENT_QUOTES | ENT_HTML5);
        $this->assertStringContainsString('category_id='.rawurlencode((string) $category->getKey()), $html);
        $this->assertStringContainsString('min_price=10', $html);
        $this->assertStringContainsString('sort=name', $html);
        $this->assertStringContainsString('page=1', $html);
    }
}
