<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Sales;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StorefrontCartPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Sec-Fetch-Site', 'same-origin');
    }

    public function test_public_cart_routes_require_and_preserve_the_requested_locale(): void
    {
        self::assertSame('/fr/panier', parse_url(route('sales.cart.page', ['locale' => 'fr']), PHP_URL_PATH));
        self::assertSame('/fr/cart', parse_url(route('sales.cart.show', ['locale' => 'fr']), PHP_URL_PATH));
        self::assertSame('/ar/panier', parse_url(route('sales.cart.page', ['locale' => 'ar']), PHP_URL_PATH));
        self::assertSame('/ar/cart', parse_url(route('sales.cart.show', ['locale' => 'ar']), PHP_URL_PATH));
    }

    public function test_guest_can_open_the_public_cart_page_without_creating_an_account(): void
    {
        $this->get(route('sales.cart.page', ['locale' => 'fr']))
            ->assertOk()
            ->assertViewIs('storefront.cart')
            ->assertSee('Mon panier')
            ->assertSee('Votre panier est vide')
            ->assertSee('Continuer mes achats')
            ->assertSee('type="number" min="1" max="100" step="1"', false);
    }

    public function test_guest_cart_endpoint_creates_a_guest_cart_and_returns_a_versioned_snapshot(): void
    {
        $response = $this->getJson(route('sales.cart.show', ['locale' => 'fr']));

        $response->assertOk()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.items', []);

        $this->assertDatabaseCount('sales_carts', 1);
        $this->assertNotEmpty($response->headers->getCookies());
    }
}
