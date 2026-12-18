<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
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

    public function test_sitemap_route_is_registered_and_not_localized(): void
    {
        $this->assertSame('/sitemap.xml', route('seo.sitemap', [], false));

        $this->get('/fr/sitemap.xml')->assertNotFound();
    }
}
