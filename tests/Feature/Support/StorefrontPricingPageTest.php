<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use Tests\TestCase;

final class StorefrontPricingPageTest extends TestCase
{
    public function test_pricing_page_displays_all_three_monthly_ht_and_ttc_amounts_in_supported_locales(): void
    {
        $expected = [
            '/fr/tarifs' => ['1 299 DH', '1 558,80 DH', '1 999 DH', '2 398,80 DH', '2 999 DH', '3 598,80 DH', 'Tarifs'],
            '/ar/tarifs' => ['1 299 درهم', '1 558,80 درهم', '1 999 درهم', '2 398,80 درهم', '2 999 درهم', '3 598,80 درهم', 'الأسعار'],
            '/en/tarifs' => ['MAD 1,299', 'MAD 1,558.80', 'MAD 1,999', 'MAD 2,398.80', 'MAD 2,999', 'MAD 3,598.80', 'Pricing'],
        ];

        foreach ($expected as $url => $content) {
            $response = $this->get($url)->assertOk();

            foreach ($content as $value) {
                $response->assertSee($value);
            }

            $response->assertSee('name="description"', false)
                ->assertSee('rel="canonical"', false);
        }
    }

    public function test_unlocalized_pricing_url_redirects_to_french_page(): void
    {
        $this->get('/tarifs')->assertRedirect('/fr/tarifs');
    }
}
