<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use Tests\TestCase;

final class StorefrontInstitutionalPagesTest extends TestCase
{
    public function test_institutional_pages_render_in_all_supported_locales(): void
    {
        $pages = [
            'about' => ['fr' => '/fr/a-propos', 'ar' => '/ar/a-propos', 'en' => '/en/a-propos'],
            'solution' => ['fr' => '/fr/solution', 'ar' => '/ar/solution', 'en' => '/en/solution'],
            'features' => ['fr' => '/fr/fonctionnalites', 'ar' => '/ar/fonctionnalites', 'en' => '/en/fonctionnalites'],
            'faq' => ['fr' => '/fr/faq', 'ar' => '/ar/faq', 'en' => '/en/faq'],
            'partners' => ['fr' => '/fr/partenaires', 'ar' => '/ar/partenaires', 'en' => '/en/partenaires'],
        ];

        foreach ($pages as $page => $locales) {
            foreach ($locales as $locale => $url) {
                $response = $this->get($url)->assertOk()
                    ->assertSee('name="description"', false)
                    ->assertSee('rel="canonical"', false)
                    ->assertSee('MAHLINE');

                if ($locale === 'ar') {
                    $response->assertSee('dir="rtl"', false);
                } else {
                    $response->assertSee('dir="ltr"', false);
                }
            }
        }
    }

    public function test_unlocalized_institutional_urls_redirect_to_french(): void
    {
        foreach (['/a-propos', '/solution', '/fonctionnalites', '/faq', '/partenaires'] as $url) {
            $this->get($url)->assertRedirect('/fr'.substr($url, 0));
        }
    }
}
