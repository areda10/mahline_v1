<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use Tests\TestCase;

final class StorefrontLocaleRoutingTest extends TestCase
{
    public function test_root_redirects_guests_to_the_french_storefront(): void
    {
        $this->get('/')->assertRedirect(route('storefront.home', ['locale' => 'fr']));
    }

    public function test_storefront_homepage_sets_the_correct_language_and_direction(): void
    {
        $this->get('/fr')->assertOk()->assertSee('<html lang="fr" dir="ltr">', false);
        $this->get('/ar')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
        $this->get('/en')->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
    }

    public function test_unsupported_locale_is_not_a_valid_storefront_route(): void
    {
        $this->get('/es')->assertNotFound();
    }

    public function test_private_customer_routes_are_not_exposed_under_locale_prefixes(): void
    {
        $this->get('/ar/customer/dashboard')->assertNotFound();
    }

    public function test_legacy_public_storefront_urls_redirect_to_french_urls(): void
    {
        $this->get('/boutique')->assertStatus(301)->assertRedirect(url('/fr/boutique'));
        $this->get('/panier')->assertStatus(301)->assertRedirect(url('/fr/panier'));
    }
}
