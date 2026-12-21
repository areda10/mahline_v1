<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StorefrontSeoCanonicalHreflangTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_uses_configured_primary_domain_and_ignores_query_parameters(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $this->get('/fr/boutique?q=artisanat&page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/boutique">', false)
            ->assertDontSee('canonical" href="http://localhost', false)
            ->assertDontSee('canonical" href="https://mahline.com/fr/boutique?q=', false);
    }

    public function test_filtered_shop_pages_are_noindex_follow_and_canonicalize_to_the_unfiltered_shop(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $this->get('/fr/boutique?q=artisanat&sort=price_asc&page=2')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/boutique">', false)
            ->assertDontSee('canonical" href="https://mahline.com/fr/boutique?', false);
    }

    public function test_shop_collection_schema_url_matches_canonical_for_filtered_and_paginated_pages(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $filtered = $this->get('/fr/boutique?q=artisanat&page=2');
        $filtered->assertOk()
            ->assertSee('"url":"https://mahline.com/fr/boutique"', false);

        $paginated = $this->get('/fr/boutique?page=2');
        $paginated->assertOk()
            ->assertSee('"url":"https://mahline.com/fr/boutique?page=2"', false);
    }

    public function test_unfiltered_paginated_shop_page_has_a_self_referencing_canonical(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $this->get('/fr/boutique?page=2')
            ->assertOk()
            ->assertDontSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/boutique?page=2">', false);
    }

    public function test_open_graph_url_matches_canonical_url_including_unfiltered_shop_pagination(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $this->get('/fr/boutique?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/boutique?page=2">', false)
            ->assertSee('<meta property="og:url" content="https://mahline.com/fr/boutique?page=2">', false);
    }

    public function test_cooperative_section_pages_keep_their_own_canonical_and_hreflang_urls(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'fr' => ['name' => 'Coopérative SEO'],
                'en' => [
                    'name' => 'SEO Cooperative',
                    'introduction' => 'About this cooperative in English.',
                ],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $about = $this->get('/fr/cooperatives/'.$cooperative->getKey().'?section=about');
        $about->assertOk()
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'?section=about">', false)
            ->assertSee('<meta property="og:url" content="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'?section=about">', false)
            ->assertSee('hreflang="en-MA" href="https://mahline.com/en/cooperatives/'.$cooperative->getKey().'?section=about"', false);

        $categories = $this->get('/fr/cooperatives/'.$cooperative->getKey().'?section=categories');
        $categories->assertOk()
            ->assertSee('<link rel="canonical" href="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'?section=categories">', false)
            ->assertSee('<meta property="og:url" content="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'?section=categories">', false);
    }

    public function test_cooperative_language_switch_preserves_the_current_section(): void
    {
        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'fr' => ['name' => 'Coopérative SEO'],
                'en' => ['name' => 'SEO Cooperative'],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $this->get('/fr/cooperatives/'.$cooperative->getKey().'?section=about')
            ->assertOk()
            ->assertSee('value="'.route('storefront.cooperatives.show', [
                'locale' => 'en',
                'cooperative' => $cooperative,
                'section' => 'about',
            ]).'"', false);
    }

    public function test_cooperative_meta_description_never_falls_back_to_another_language(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'fr' => ['introduction' => 'Présentation française SEO unique.'],
                'ar' => ['name' => 'تعاونية عربية'],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $this->get('/ar/cooperatives/'.$cooperative->getKey())
            ->assertOk()
            ->assertSee('content="تعاونية عربية — تصفح المنتجات التي تقدمها التعاونيات المغربية."', false)
            ->assertDontSee('Présentation française SEO unique.');
    }

    public function test_untranslated_cooperative_locale_is_noindex_and_canonicalizes_to_french(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => ['ar' => ['name' => 'تعاونية عربية']],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $canonical = 'https://mahline.com/fr/cooperatives/'.$cooperative->getKey();

        $this->get('/en/cooperatives/'.$cooperative->getKey())
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
            ->assertSee('<meta property="og:locale" content="fr_MA">', false)
            ->assertDontSee('hreflang="en-MA"', false);
    }

    public function test_cooperative_about_tab_prefers_requested_locale_description_before_source_language_intro(): void
    {
        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'fr' => [
                    'name' => 'Coopérative française',
                    'introduction' => 'Présentation source en français.',
                ],
                'en' => [
                    'name' => 'English cooperative name',
                    'description' => 'The cooperative grows local organic produce.',
                ],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $this->get('/en/cooperatives/'.$cooperative->getKey().'?section=about')
            ->assertOk()
            ->assertSee('The cooperative grows local organic produce.')
            ->assertDontSee('Présentation source en français.');
    }

    public function test_cooperative_about_tab_is_not_indexed_in_a_locale_without_localized_editorial_text(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'fr' => [
                    'name' => 'Coopérative française',
                    'introduction' => 'Présentation française affichée dans l’onglet à propos.',
                ],
                'en' => [
                    'name' => 'English cooperative name',
                ],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $canonical = 'https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'?section=about';

        $this->get('/en/cooperatives/'.$cooperative->getKey().'?section=about')
            ->assertOk()
            ->assertSee('Présentation française affichée dans l’onglet à propos.')
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
            ->assertSee('<meta property="og:locale" content="fr_MA">', false)
            ->assertDontSee('hreflang="en-MA"', false);
    }

    public function test_cooperative_hreflang_only_advertises_existing_name_translations(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $cooperative = Cooperative::factory()->active()->create([
            'translations' => [
                'ar' => ['name' => 'تعاونية عربية'],
            ],
        ]);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $response = $this->get('/fr/cooperatives/'.$cooperative->getKey())->assertOk();

        $response->assertSee('hreflang="fr-MA"', false)
            ->assertSee('hreflang="ar-MA"', false)
            ->assertDontSee('hreflang="en-MA"', false)
            ->assertSee('hreflang="x-default" href="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'"', false)
            ->assertDontSee('href="http://localhost/ar/cooperatives/', false)
            ->assertSee('rel="canonical" href="https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'"', false);
    }
}
