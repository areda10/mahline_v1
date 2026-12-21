<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use Tests\TestCase;

final class StorefrontInstitutionalPagesTest extends TestCase
{
    public function test_public_institutional_pages_render_with_complete_localized_seo_metadata(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $pages = [
            'home' => ['fr' => '/fr', 'ar' => '/ar', 'en' => '/en'],
            'about' => ['fr' => '/fr/a-propos', 'ar' => '/ar/a-propos', 'en' => '/en/a-propos'],
            'solution' => ['fr' => '/fr/solution', 'ar' => '/ar/solution', 'en' => '/en/solution'],
            'features' => ['fr' => '/fr/fonctionnalites', 'ar' => '/ar/fonctionnalites', 'en' => '/en/fonctionnalites'],
            'faq' => ['fr' => '/fr/faq', 'ar' => '/ar/faq', 'en' => '/en/faq'],
            'partners' => ['fr' => '/fr/partenaires', 'ar' => '/ar/partenaires', 'en' => '/en/partenaires'],
            'pricing' => ['fr' => '/fr/tarifs', 'ar' => '/ar/tarifs', 'en' => '/en/tarifs'],
            'contact' => ['fr' => '/fr/contact', 'ar' => '/ar/contact', 'en' => '/en/contact'],
        ];

        foreach ($pages as $locales) {
            foreach ($locales as $locale => $url) {
                $response = $this->get($url)->assertOk()
                    ->assertSee('name="description"', false)
                    ->assertSee('rel="canonical"', false)
                    ->assertSee('<link rel="canonical" href="https://mahline.com'.$url.'">', false)
                    ->assertSee('<meta property="og:url" content="https://mahline.com'.$url.'">', false)
                    ->assertSee('<meta property="og:locale" content="'.['fr' => 'fr_MA', 'ar' => 'ar_MA', 'en' => 'en_MA'][$locale].'">', false)
                    ->assertSee('<link rel="alternate" hreflang="fr-MA" href="https://mahline.com'.$locales['fr'].'">', false)
                    ->assertSee('<link rel="alternate" hreflang="ar-MA" href="https://mahline.com'.$locales['ar'].'">', false)
                    ->assertSee('<link rel="alternate" hreflang="en-MA" href="https://mahline.com'.$locales['en'].'">', false)
                    ->assertSee('<link rel="alternate" hreflang="x-default" href="https://mahline.com'.$locales['fr'].'">', false)
                    ->assertDontSee('<meta name="robots" content="noindex', false)
                    ->assertSee('MAHLINE');

                if ($locale === 'ar') {
                    $response->assertSee('dir="rtl"', false);
                } else {
                    $response->assertSee('dir="ltr"', false);
                }
            }
        }
    }

    public function test_homepage_and_pricing_structured_data_follow_the_configured_primary_domain(): void
    {
        config(['app.url' => 'https://primary.example']);

        $this->get('/fr')->assertOk()
            ->assertSee('"@id":"https://primary.example/#organization"', false)
            ->assertSee('"@id":"https://primary.example/#website"', false)
            ->assertSee('"url":"https://primary.example/"', false)
            ->assertSee('"publisher":{"@id":"https://primary.example/#organization"}', false)
            ->assertDontSee('"@id":"https://mahline.com/#organization"', false);

        $this->get('/fr/tarifs')->assertOk()
            ->assertSee('"@id":"https://primary.example/#organization"', false)
            ->assertSee('"url":"https://primary.example/"', false)
            ->assertDontSee('"@id":"https://mahline.com/#organization"', false);
    }

    public function test_unlocalized_institutional_urls_redirect_to_french(): void
    {
        foreach (['/contact', '/tarifs', '/a-propos', '/solution', '/fonctionnalites', '/faq', '/partenaires'] as $url) {
            $this->get($url)->assertRedirect('/fr'.substr($url, 0));
        }
    }

    public function test_homepage_exposes_website_and_organization_structured_data(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $response = $this->get('/fr')->assertOk();

        $response->assertSee('application/ld+json', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@id":"https://mahline.com/#website"', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@id":"https://mahline.com/#organization"', false)
            ->assertSee('"name":"MAHLINE"', false)
            ->assertSee('"url":"https://mahline.com/"', false);
    }

    public function test_pricing_page_exposes_organization_structured_data(): void
    {
        config(['app.url' => 'https://mahline.com']);

        $this->get('/fr/tarifs')->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@id":"https://mahline.com/#organization"', false);
    }
}
