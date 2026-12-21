<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Support\DeviceTrustCookie;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Models\Address;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProductStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private string $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $this->seed(ProductUnitSeeder::class);
        $this->unitId = (string) ProductUnit::query()->where('code', 'kg')->value('id');
    }

    public function test_public_shop_lists_active_products_without_requiring_an_active_catalog(): void
    {
        [$visible] = $this->publishedProduct('Miel de montagne');
        [$inactiveProduct] = $this->publishedProduct('Savon désactivé', ['is_active' => false]);
        [$inactiveCooperativeProduct] = $this->publishedProduct('Huile coopérative fermée', [], false);
        [$inactiveCatalogProduct, $inactiveCatalog] = $this->publishedProduct('Produit catalogue fermé');
        $inactiveCatalog->forceFill(['is_active' => false])->save();

        $response = $this->get(route('storefront.products.index', ['locale' => 'fr']));

        $response->assertOk()
            ->assertViewIs('storefront.products.index')
            ->assertSee('Miel de montagne')
            ->assertDontSee('Savon désactivé')
            ->assertDontSee('Huile coopérative fermée')
            ->assertSee('Produit catalogue fermé');

        $this->assertNotNull($visible->getKey());
        $this->assertNotNull($inactiveProduct->getKey());
        $this->assertNotNull($inactiveCooperativeProduct->getKey());
        $this->assertNotNull($inactiveCatalogProduct->getKey());
    }

    public function test_unapproved_cooperative_products_and_cooperative_filters_are_hidden_from_the_public_shop(): void
    {
        [$product, , $cooperative] = $this->publishedProduct('Produit en attente de validation');
        $cooperative->forceFill(['marketplace_published_at' => null])->save();
        $hiddenCategory = Category::factory()->forCooperative($cooperative)->create(['name' => 'Catégorie non approuvée']);

        $this->get(route('storefront.products.index', ['locale' => 'fr']))
            ->assertOk()
            ->assertDontSee('Produit en attente de validation')
            ->assertDontSee($cooperative->name)
            ->assertDontSee($hiddenCategory->name);

        $this->get(route('storefront.products.show', ['locale' => 'fr', 'product' => (string) $product->getRouteKey()]))
            ->assertNotFound();
    }

    public function test_public_shop_outputs_collection_and_item_list_structured_data_for_visible_products(): void
    {
        config(['app.url' => 'https://mahline.com']);

        [$visible] = $this->publishedProduct('Miel SEO boutique');
        [$hidden, , $unpublishedCooperative] = $this->publishedProduct('Produit coopérative caché');
        $unpublishedCooperative->forceFill(['marketplace_published_at' => null])->save();

        $response = $this->get(route('storefront.products.index', ['locale' => 'fr']));

        $response->assertOk()
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"name":"Miel SEO boutique"', false)
            ->assertSee('"url":"'.rtrim((string) config('app.url'), '/').route('storefront.products.show', [
                'locale' => 'fr',
                'product' => $visible,
            ], false).'"', false)
            ->assertDontSee('"name":"Produit coopérative caché"', false)
            ->assertSee('"numberOfItems":1', false);

        $this->assertNotSame((string) $visible->getKey(), (string) $hidden->getKey());
    }

    public function test_public_shop_collection_schema_preserves_total_count_and_positions_across_pages(): void
    {
        // Keep the fixture order deterministic: product 1 is newest and product 13
        // is the sole record on page 2 when the storefront paginates 12 per page.
        $baseCreatedAt = now();
        $firstProduct = $this->publishedProduct('Produit boutique pagination 1')[0];
        $firstProduct->forceFill(['created_at' => $baseCreatedAt->copy()])->save();

        for ($index = 2; $index <= 13; $index++) {
            $product = $this->publishedProduct('Produit boutique pagination '.$index)[0];
            $product->forceFill([
                'created_at' => $baseCreatedAt->copy()->subSeconds($index - 1),
            ])->save();
        }

        config(['app.url' => 'https://mahline.com']);
        $firstPage = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'page' => 1,
        ]));
        $firstPage->assertOk()
            ->assertSee('Produit boutique pagination 1')
            ->assertDontSee('Produit boutique pagination 13');

        $pageUrl = 'https://mahline.com'.route('storefront.products.index', [
            'locale' => 'fr',
            'page' => 2,
        ], false);

        $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$pageUrl.'">', false)
            ->assertSee('"url":"'.$pageUrl.'"', false)
            ->assertSee('"numberOfItems":13', false)
            ->assertSee('"position":13', false)
            ->assertSee('Produit boutique pagination 13');
    }

    public function test_public_shop_product_card_wires_the_add_to_cart_action_for_guests(): void
    {
        [$product] = $this->publishedProduct('Miel prêt à ajouter');

        $response = $this->get(route('storefront.products.index', ['locale' => 'fr']));

        $response->assertOk()
            ->assertSee('data-add-cart', false)
            ->assertSee('data-product-id="'.$product->getKey().'"', false)
            ->assertSee('data-cart-url="'.route('sales.cart.show', ['locale' => 'fr'], false).'"', false)
            ->assertSee('data-cart-store-url="'.route('sales.cart.items.store', ['locale' => 'fr'], false).'"', false)
            ->assertSee('Produit ajouté à votre panier.', false);
    }

    public function test_guest_can_add_a_storefront_product_to_a_persisted_cart(): void
    {
        [$product] = $this->publishedProduct('Miel réellement ajouté au panier');

        // Mirror the browser flow: resolve the guest cart first, then submit
        // the product with the cart's current optimistic-lock version.
        $cartResponse = $this->get(route('sales.cart.show', ['locale' => 'fr']));
        $cartResponse->assertOk()
            ->assertJsonPath('data.version', 1)
            ->assertJsonCount(0, 'data.items');

        $guestCartCookie = $cartResponse->getCookie('mahline_sales_cart');
        $this->assertNotNull($guestCartCookie);

        // Simulate a browser sending the cookie back: withCookie encrypts the
        // decrypted response value so EncryptCookies can decode it on the next request.
        $this->withCookie('mahline_sales_cart', $guestCartCookie->getValue());
        // JSON requests omit cookies unless credentials are explicitly enabled.
        $this->withCredentials();

        $addResponse = $this->postJson(route('sales.cart.items.store', ['locale' => 'fr']), [
            'product_id' => (string) $product->getKey(),
            'product_variant_id' => null,
            'quantity' => 1,
            'expected_version' => 1,
        ]);

        $addResponse->assertOk()
            ->assertJsonPath('data.id', $cartResponse->json('data.id'))
            ->assertJsonPath('data.version', 2)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.product_id', (string) $product->getKey())
            ->assertJsonPath('data.items.0.quantity', 1);

        // The API exposes a business integer; DECIMAL(15, 3) is legacy
        // persistence compatibility and must not leak into the JSON contract.
        $this->assertDatabaseHas('sales_cart_items', [
            'cart_id' => $cartResponse->json('data.id'),
            'product_id' => $product->getKey(),
            'quantity' => '1.000',
        ]);
    }

    public function test_guest_cannot_add_a_fractional_cart_quantity(): void
    {
        [$product] = $this->publishedProduct('Produit quantité entière uniquement');

        $cartResponse = $this->get(route('sales.cart.show', ['locale' => 'fr']));
        $cartResponse->assertOk();

        $guestCartCookie = $cartResponse->getCookie('mahline_sales_cart');
        $this->assertNotNull($guestCartCookie);

        // Simulate a browser sending the cookie back: withCookie encrypts the
        // decrypted response value so EncryptCookies can decode it on the next request.
        $this->withCookie('mahline_sales_cart', $guestCartCookie->getValue());
        // JSON requests omit cookies unless credentials are explicitly enabled.
        $this->withCredentials();

        $response = $this->postJson(route('sales.cart.items.store', ['locale' => 'fr']), [
            'product_id' => (string) $product->getKey(),
            'product_variant_id' => null,
            'quantity' => '1.5',
            'expected_version' => 1,
        ]);

        // Inspect the raw JSON payload instead of Laravel's JSON structure
        // assertion helpers: this test only needs to verify the public 422 contract.
        $this->assertSame(422, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('errors', $payload);
        $this->assertIsArray($payload['errors']);
        $this->assertArrayHasKey('quantity', $payload['errors']);
        $this->assertNotEmpty($payload['errors']['quantity']);

        $this->assertDatabaseCount('sales_cart_items', 0);
    }

    public function test_public_shop_search_and_category_filter_return_matching_products(): void
    {
        [$first, $catalog] = $this->publishedProduct('Miel de montagne');
        [$second] = $this->publishedProduct('Savon naturel');
        $category = Category::factory()->global()->create(['name' => 'Produits de la ruche']);
        $first->categories()->attach($category);

        $search = $this->get(route('storefront.products.index', ['locale' => 'fr', 'q' => 'Miel']));
        $search->assertOk()->assertSee('Miel de montagne')->assertDontSee('Savon naturel');

        $filtered = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'category_id' => (string) $category->getKey(),
        ]));
        $filtered->assertOk()->assertSee('Miel de montagne')->assertDontSee('Savon naturel');

        $this->assertTrue($catalog->products()->whereKey($first->getKey())->exists());
        $this->assertNotSame((string) $first->getKey(), (string) $second->getKey());
    }

    public function test_public_shop_search_matches_product_and_cooperative_translations_in_the_active_locale(): void
    {
        [$translatedProduct] = $this->publishedProduct('Produit source français');
        $translatedProduct->forceFill([
            'translations' => [
                'en' => [
                    'name' => 'English honey',
                    'description' => 'Organic mountain honey',
                ],
                'ar' => [
                    'name' => 'عسل الجبل',
                    'description' => 'عسل طبيعي',
                ],
            ],
        ])->save();

        [$unmatchedProduct] = $this->publishedProduct('Produit sans traduction correspondante');
        $unmatchedProduct->forceFill([
            'translations' => [
                'en' => ['name' => 'English soap'],
                'ar' => ['name' => 'صابون'],
            ],
        ])->save();

        $this->get(route('storefront.products.index', ['locale' => 'en', 'q' => 'English honey']))
            ->assertOk()
            ->assertSee('English honey')
            ->assertDontSee('English soap');

        $this->get(route('storefront.products.index', ['locale' => 'ar', 'q' => 'عسل الجبل']))
            ->assertOk()
            ->assertSee('عسل الجبل')
            ->assertDontSee('صابون');

        $translatedProduct->cooperative->forceFill([
            'translations' => ['en' => ['name' => 'Atlas Cooperative']],
        ])->save();

        $this->get(route('storefront.products.index', ['locale' => 'en', 'q' => 'Atlas Cooperative']))
            ->assertOk()
            ->assertSee('English honey')
            ->assertDontSee('English soap');

        $this->assertNotSame((string) $translatedProduct->getKey(), (string) $unmatchedProduct->getKey());
    }

    public function test_cooperative_storefront_shows_only_its_own_published_products(): void
    {
        [$ownProduct, , $cooperative] = $this->publishedProduct('Produit de la coopérative A');
        [$otherProduct] = $this->publishedProduct('Produit de la coopérative B');

        $this->get(route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $cooperative]))
            ->assertOk()
            ->assertViewIs('storefront.cooperatives.show')
            ->assertSee('Produit de la coopérative A')
            ->assertDontSee('Produit de la coopérative B')
            ->assertSee(route('storefront.products.show', ['locale' => 'fr', 'product' => $ownProduct]), false);

        $this->assertNotSame((string) $ownProduct->getKey(), (string) $otherProduct->getKey());
    }

    public function test_cooperative_storefront_categories_and_category_products_are_scoped_to_that_cooperative(): void
    {
        [$ownProduct, , $cooperative] = $this->publishedProduct('Miel de la coopérative A');
        [$otherProduct, , $otherCooperative] = $this->publishedProduct('Savon de la coopérative B');
        $ownCategory = Category::factory()->global()->create(['name' => 'Miels']);
        $otherCategory = Category::factory()->global()->create(['name' => 'Savons']);
        $ownProduct->categories()->attach($ownCategory);
        $otherProduct->categories()->attach($otherCategory);

        $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr', 'cooperative' => $cooperative, 'section' => 'categories',
        ]))
            ->assertOk()
            ->assertSee('Miels')
            ->assertDontSee('Savons');

        $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'fr', 'cooperative' => $cooperative, 'category' => $ownCategory,
        ]))
            ->assertOk()
            ->assertSee('Miel de la coopérative A')
            ->assertDontSee('Savon de la coopérative B');

        $this->assertNotSame((string) $cooperative->getKey(), (string) $otherCooperative->getKey());
    }

    public function test_cooperative_storefront_outputs_description_and_organization_structured_data(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit vitrine SEO');
        $cooperative->forceFill([
            'translations' => ['fr' => [
                'name' => 'Coopérative SEO',
                'introduction' => 'Une coopérative spécialisée dans les produits locaux.',
            ]],
        ])->save();

        $this->get(route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $cooperative]))
            ->assertOk()
            ->assertSee('<title>Coopérative SEO — MAHLINE</title>', false)
            ->assertSee('name="description" content="Une coopérative spécialisée dans les produits locaux."', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"position":2,"name":"Coopérative SEO"', false)
            ->assertSee('"name":"Coopérative SEO"', false)
            ->assertSee('"description":"Une coopérative spécialisée dans les produits locaux."', false);
    }

    public function test_cooperative_structured_data_escapes_untrusted_text_inside_json_ld_scripts(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit vitrine sécurité');
        $cooperative->forceFill([
            'translations' => ['fr' => [
                'name' => 'Coopérative </script><script>alert(1)</script>',
                'introduction' => 'Description </script><script>alert(2)</script>',
            ]],
        ])->save();

        $response = $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
        ]));

        $response->assertOk()
            // The translated name is emitted as JSON-LD text and must be JSON-hex escaped.
            ->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E', false)
            // The description is intentionally stripped of HTML before it reaches JSON-LD.
            ->assertSee('"description":"Description alert(2)"', false)
            ->assertDontSee('</script><script>alert(1)</script>', false)
            ->assertDontSee('</script><script>alert(2)</script>', false);
    }

    public function test_cooperative_storefront_outputs_collection_schema_for_visible_products(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit vitrine collection 1');

        for ($index = 2; $index <= 13; $index++) {
            $this->publishedProduct(
                'Produit vitrine collection '.$index,
                [],
                true,
                $cooperative,
            );
        }

        config(['app.url' => 'https://mahline.com']);
        $pageUrl = 'https://mahline.com'.route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
        ], false).'?page=2';

        $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"url":"'.$pageUrl.'"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"numberOfItems":13', false)
            ->assertSee('"position":13', false);
    }

    public function test_cooperative_storefront_without_images_omits_social_and_structured_image_metadata(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit coopérative sans visuel SEO');

        $response = $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
        ]));

        $response->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertDontSee('property="og:image"', false)
            ->assertDontSee('name="twitter:image"', false)
            ->assertDontSee('"logo":', false)
            ->assertDontSee('"image":', false)
            ->assertSee('"@type":"Organization"', false);
    }

    public function test_cooperative_storefront_about_section_shows_intro_phone_address_and_google_maps_link(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit vitrine');
        $cooperative->forceFill([
            'translations' => ['fr' => ['introduction' => 'Une coopérative engagée dans les produits du terroir.']],
            'phone' => '+212 600 000 000',
        ])->save();
        // CooperativeFactory already creates the cooperative's single active address.
        // Update that fixture instead of inserting a second primary address.
        $cooperativeAddress = Address::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->firstOrFail();
        $cooperativeAddress->forceFill([
            'street' => 'Rue des coopératives',
            'city' => 'Agadir',
            'latitude' => '30.4278',
            'longitude' => '-9.5981',
        ])->save();

        $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr', 'cooperative' => $cooperative, 'section' => 'about',
        ]))
            ->assertOk()
            ->assertSee('Une coopérative engagée dans les produits du terroir.')
            ->assertSee('+212 600 000 000')
            ->assertSee('Rue des coopératives')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=', false);
    }

    public function test_product_detail_outputs_complete_search_metadata_and_product_structured_data(): void
    {
        [$product, , $cooperative] = $this->publishedProduct('Miel SEO', ['price' => '85.00', 'currency' => 'EUR']);
        $product->forceFill([
            'translations' => ['fr' => ['name' => 'Miel SEO', 'description' => 'Miel naturel récolté localement.']],
        ])->save();

        $this->get(route('storefront.products.show', ['locale' => 'fr', 'product' => (string) $product->getRouteKey()]))
            ->assertOk()
            ->assertSee('<title>Miel SEO — '.$cooperative->localized_name.' — MAHLINE</title>', false)
            ->assertSee('name="description" content="Miel naturel récolté localement."', false)
            ->assertSee('property="og:title" content="Miel SEO — '.$cooperative->localized_name.' — MAHLINE"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"itemListElement":[{"@type":"ListItem","position":1,"name":"Boutique","item":"'.route('storefront.products.index', ['locale' => 'fr']).'"},{"@type":"ListItem","position":2,"name":"Miel SEO","item":"'.route('storefront.products.show', ['locale' => 'fr', 'product' => (string) $product->getRouteKey()]).'"}]', false)
            ->assertSee('<nav aria-label="Boutique"', false)
            ->assertSee('<li aria-current="page">Miel SEO</li>', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"manufacturer":{"@type":"Organization","@id":"'.rtrim((string) config('app.url'), '/').route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $cooperative], false).'#organization","name":"'.$cooperative->localized_name.'"}', false)
            ->assertSee('"priceCurrency":"MAD"', false)
            ->assertDontSee('"priceCurrency":"EUR"', false)
            ->assertSee('"price":"85.00"', false);
    }

    public function test_product_seo_metadata_does_not_reuse_a_source_language_description(): void
    {
        [$product] = $this->publishedProduct('Produit bilingue SEO', [
            'description' => 'Description française source SEO unique.',
        ]);
        $product->forceFill([
            'translations' => [
                'fr' => ['name' => 'Produit français'],
                'en' => ['name' => 'English product'],
            ],
        ])->save();

        $response = $this->get(route('storefront.products.show', [
            'locale' => 'en',
            'product' => (string) $product->getRouteKey(),
        ]))->assertOk();

        $response->assertSee('name="description" content="English product —', false)
            ->assertDontSee('"description":"Description française source SEO unique."', false);
    }

    public function test_product_detail_uses_canonical_and_only_real_translation_hreflang_urls(): void
    {
        [$product] = $this->publishedProduct('Produit SEO multilingue', [
            // This test verifies name-only translations. The factory otherwise
            // randomly generates a source description, which requires a translated
            // description before another locale can be advertised in hreflang.
            'description' => null,
        ]);
        $product->forceFill([
            'translations' => [
                'en' => ['name' => 'Multilingual SEO product'],
            ],
        ])->save();

        config(['app.url' => 'https://mahline.com']);
        $productKey = (string) $product->getRouteKey();
        $canonicalUrl = 'https://mahline.com'.route('storefront.products.show', [
            'locale' => 'fr',
            'product' => $productKey,
        ], false);
        $englishUrl = 'https://mahline.com'.route('storefront.products.show', [
            'locale' => 'en',
            'product' => $productKey,
        ], false);

        $this->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => $productKey,
        ]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$canonicalUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonicalUrl.'">', false)
            ->assertSee('hreflang="fr-MA" href="'.$canonicalUrl.'"', false)
            ->assertSee('hreflang="en-MA" href="'.$englishUrl.'"', false)
            ->assertSee('hreflang="x-default" href="'.$canonicalUrl.'"', false)
            ->assertDontSee('hreflang="ar-MA"', false);
    }

    public function test_untranslated_product_locale_is_noindex_and_canonicalizes_to_french(): void
    {
        [$product] = $this->publishedProduct('Produit source SEO');
        $product->forceFill([
            'translations' => ['fr' => ['name' => 'Produit source SEO']],
        ])->save();

        config(['app.url' => 'https://mahline.com']);
        $canonical = 'https://mahline.com'.route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ], false);

        $this->get(route('storefront.products.show', [
            'locale' => 'en',
            'product' => (string) $product->getRouteKey(),
        ]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
            ->assertSee('<meta property="og:locale" content="fr_MA">', false)
            ->assertDontSee('hreflang="en-MA"', false);
    }

    public function test_product_with_untranslated_source_description_is_not_indexed_in_another_locale(): void
    {
        [$product] = $this->publishedProduct('Produit avec description source');
        $product->forceFill([
            'description' => 'Description source française non traduite.',
            'translations' => [
                'fr' => [
                    'name' => 'Produit avec description source',
                    'description' => 'Description source française non traduite.',
                ],
                'en' => [
                    'name' => 'Product with source description',
                ],
            ],
        ])->save();

        config(['app.url' => 'https://mahline.com']);
        $canonical = 'https://mahline.com'.route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ], false);

        $this->get(route('storefront.products.show', [
            'locale' => 'en',
            'product' => (string) $product->getRouteKey(),
        ]))
            ->assertOk()
            ->assertSee('Description source française non traduite.')
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertSee('<meta property="og:locale" content="fr_MA">', false)
            ->assertDontSee('hreflang="en-MA"', false);
    }

    public function test_localized_storefront_url_overrides_authenticated_users_saved_locale(): void
    {
        [$product] = $this->publishedProduct('Produit langue URL', [
            // This scenario verifies locale selection with name-only translations.
            // Keep the source description absent so the factory cannot randomly
            // make an English description mandatory for hreflang.
            'description' => null,
        ]);
        $product->forceFill([
            'translations' => [
                'fr' => ['name' => 'Nom français'],
                'en' => ['name' => 'English product'],
            ],
        ])->save();

        $customer = User::factory()->create(['locale' => 'en']);
        $response = $this->actingAs($customer)->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ]));

        $response->assertOk()
            ->assertSee('<title>Nom français — '.$product->cooperative->name.' — MAHLINE</title>', false)
            ->assertSee('<h1 class="shop-title"', false)
            ->assertSeeText('Nom français')
            ->assertDontSeeText('English product')
            ->assertDontSee('<title>English product —', false)
            ->assertSee('hreflang="fr-MA"', false)
            ->assertSee('hreflang="en-MA"', false);
    }

    public function test_product_detail_outputs_aggregate_offer_for_active_variants_only(): void
    {
        [$product] = $this->publishedProduct('Huile avec variantes', ['price' => '90.00']);
        ProductVariant::factory()->for($product)->create([
            'label' => '250 ml',
            'normalized_label' => '250 ml',
            'price' => '35.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => '500 ml',
            'normalized_label' => '500 ml',
            'price' => '60.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => '750 ml au prix parent',
            'normalized_label' => '750 ml au prix parent',
            'price' => null,
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => '1 litre désactivé',
            'normalized_label' => '1 litre desactive',
            'price' => '100.00',
            'unit_id' => $this->unitId,
            'is_active' => false,
        ]);
        $deletedVariant = ProductVariant::factory()->for($product)->create([
            'label' => '2 litres supprimé',
            'normalized_label' => '2 litres supprime',
            'price' => '200.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        $deletedVariant->delete();

        $this->get(route('storefront.products.show', ['locale' => 'fr', 'product' => (string) $product->getRouteKey()]))
            ->assertOk()
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('"lowPrice":"35.00"', false)
            ->assertSee('"highPrice":"90.00"', false)
            ->assertSee('"offerCount":3', false)
            ->assertDontSee('"highPrice":"100.00"', false)
            ->assertDontSee('"highPrice":"200.00"', false)
            ->assertDontSee('2 litres supprimé');
    }

    public function test_product_detail_uses_the_parent_price_and_mad_currency_for_unpriced_active_variants(): void
    {
        [$product] = $this->publishedProduct('Produit variante au prix parent', [
            'price' => '90.00',
            'currency' => 'MAD',
            'unit_id' => null,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => 'Format standard',
            'normalized_label' => 'format standard',
            'price' => null,
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);

        $this->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ]))
            ->assertOk()
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('"priceCurrency":"MAD"', false)
            ->assertDontSee('"priceCurrency":"EUR"', false)
            ->assertSee('"lowPrice":"90.00"', false)
            ->assertSee('"highPrice":"90.00"', false)
            ->assertSee('"offerCount":1', false)
            ->assertSee('data-price="90.00"', false)
            ->assertSee('Format standard —', false)
            ->assertSee('90,00 DH', false);
    }

    public function test_shop_price_filters_and_sorting_use_the_displayed_eligible_variant_price(): void
    {
        [$variantProduct] = $this->publishedProduct('Huile à variantes', [
            'price' => '90.00',
            'unit_id' => null,
        ]);
        ProductVariant::factory()->for($variantProduct)->create([
            'label' => 'Format éligible',
            'normalized_label' => 'format eligible',
            'price' => '30.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($variantProduct)->create([
            'label' => 'Variante invalide moins chère',
            'normalized_label' => 'variante invalide moins chere',
            'price' => '5.00',
            'unit_id' => null,
            'is_active' => true,
        ]);
        [$simpleProduct] = $this->publishedProduct('Savon prix simple', [
            'price' => '40.00',
        ]);

        $minimumFilter = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'min_price' => '35',
        ]));
        $minimumFilter->assertOk()
            ->assertDontSee('Huile à variantes')
            ->assertSee('Savon prix simple');

        $maximumFilter = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'max_price' => '35',
        ]));
        $maximumFilter->assertOk()
            ->assertSee('Huile à variantes')
            ->assertDontSee('Savon prix simple');

        $sorted = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'sort' => 'price_asc',
        ]));
        $sorted->assertOk();

        $variantPosition = strpos($sorted->getContent(), 'Huile à variantes');
        $simplePosition = strpos($sorted->getContent(), 'Savon prix simple');

        $this->assertNotFalse($variantPosition);
        $this->assertNotFalse($simplePosition);
        $this->assertLessThan($simplePosition, $variantPosition);

        $descending = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'sort' => 'price_desc',
        ]));
        $descending->assertOk();

        $descendingVariantPosition = strpos($descending->getContent(), 'Huile à variantes');
        $descendingSimplePosition = strpos($descending->getContent(), 'Savon prix simple');

        $this->assertNotFalse($descendingVariantPosition);
        $this->assertNotFalse($descendingSimplePosition);
        $this->assertLessThan($descendingVariantPosition, $descendingSimplePosition);
        $this->assertNotSame((string) $variantProduct->getKey(), (string) $simpleProduct->getKey());
    }

    public function test_storefront_name_sort_uses_the_name_displayed_in_the_active_locale(): void
    {
        [$zulu] = $this->publishedProduct('Source A', [
            'translations' => [
                'en' => ['name' => 'Zulu'],
                'ar' => ['name' => 'باء'],
            ],
        ]);
        [$alpha] = $this->publishedProduct('Source Z', [
            'translations' => [
                'en' => ['name' => 'Alpha'],
                'ar' => ['name' => 'ألف'],
            ],
        ]);

        $english = $this->get(route('storefront.products.index', [
            'locale' => 'en',
            'sort' => 'name',
        ]))->assertOk();

        $alphaEnglishPosition = strpos($english->getContent(), route('storefront.products.show', [
            'locale' => 'en',
            'product' => $alpha,
        ]));
        $zuluEnglishPosition = strpos($english->getContent(), route('storefront.products.show', [
            'locale' => 'en',
            'product' => $zulu,
        ]));

        $this->assertNotFalse($alphaEnglishPosition);
        $this->assertNotFalse($zuluEnglishPosition);
        $this->assertLessThan($zuluEnglishPosition, $alphaEnglishPosition);

        $arabic = $this->get(route('storefront.products.index', [
            'locale' => 'ar',
            'sort' => 'name',
        ]))->assertOk();

        $alifArabicPosition = strpos($arabic->getContent(), route('storefront.products.show', [
            'locale' => 'ar',
            'product' => $alpha,
        ]));
        $baaArabicPosition = strpos($arabic->getContent(), route('storefront.products.show', [
            'locale' => 'ar',
            'product' => $zulu,
        ]));

        $this->assertNotFalse($alifArabicPosition);
        $this->assertNotFalse($baaArabicPosition);
        $this->assertLessThan($baaArabicPosition, $alifArabicPosition);
    }

    public function test_storefront_sorting_uses_product_id_as_a_stable_tiebreaker(): void
    {
        $products = collect();

        foreach (range(1, 3) as $index) {
            [$product] = $this->publishedProduct('Produit au même prix', [
                'price' => '25.00',
            ]);
            $products->push($product);
        }

        $expectedIds = $products->pluck('id')->sort()->values()->all();

        foreach (['price_asc', 'price_desc', 'name'] as $sort) {
            $response = $this->get(route('storefront.products.index', [
                'locale' => 'fr',
                'sort' => $sort,
            ]))->assertOk();

            $content = $response->getContent();
            $positions = [];

            foreach ($expectedIds as $id) {
                $url = route('storefront.products.show', [
                    'locale' => 'fr',
                    'product' => $id,
                ]);
                $position = strpos($content, $url);
                $this->assertNotFalse($position);
                $positions[] = $position;
            }

            $this->assertSame($positions, collect($positions)->sort()->values()->all());
        }
    }

    public function test_shop_price_filters_use_parent_price_when_eligible_variant_price_is_null(): void
    {
        [$product] = $this->publishedProduct('Produit variante prix parent', [
            'price' => '90.00',
            'unit_id' => null,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => 'Format au prix parent',
            'normalized_label' => 'format au prix parent',
            'price' => null,
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);

        $atOrBelowParentPrice = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'max_price' => '90',
        ]));
        $atOrBelowParentPrice->assertOk()
            ->assertSee('Produit variante prix parent');

        $belowParentPrice = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'max_price' => '89.99',
        ]));
        $belowParentPrice->assertOk()
            ->assertDontSee('Produit variante prix parent');

        $minimumParentPrice = $this->get(route('storefront.products.index', [
            'locale' => 'fr',
            'min_price' => '90',
        ]));
        $minimumParentPrice->assertOk()
            ->assertSee('Produit variante prix parent');
    }

    public function test_related_product_cards_display_the_lowest_eligible_variant_price(): void
    {
        [$product, , $cooperative] = $this->publishedProduct('Produit principal', [
            'price' => '100.00',
        ]);

        [$related] = $this->publishedProduct('Huile liée avec variantes', [
            'price' => null,
            'unit_id' => null,
        ], true, $cooperative);
        ProductVariant::factory()->for($related)->create([
            'label' => 'Petit format',
            'normalized_label' => 'petit format',
            'price' => '35.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($related)->create([
            'label' => 'Variante sans unité',
            'normalized_label' => 'variante sans unite',
            'price' => '5.00',
            'unit_id' => null,
            'is_active' => true,
        ]);

        $response = $this->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ]));

        $response->assertOk()
            ->assertSee('Huile liée avec variantes')
            ->assertSee('À partir de')
            ->assertSee('35,00 DH');

        // Inspect only the related-product card. A page-wide assertion can
        // fail because an unrelated part of the layout contains the same amount.
        $previousLibxmlState = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent() ?? '');
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);

        $xpath = new \DOMXPath($document);
        $cards = $xpath->query(
            '//article[contains(concat(" ", normalize-space(@class), " "), " shop-card ")][.//h3[normalize-space()="Huile liée avec variantes"]]',
        );

        $this->assertNotFalse($cards);
        $this->assertSame(1, $cards->length);

        $cardText = preg_replace('/\s+/u', ' ', $cards->item(0)->textContent);
        $this->assertStringContainsString('35,00 DH', $cardText);
        $this->assertDoesNotMatchRegularExpression('/(?<![0-9])5,00 DH(?![0-9])/u', $cardText);
    }

    public function test_product_detail_without_any_image_omits_social_and_structured_image_metadata(): void
    {
        [$product] = $this->publishedProduct('Produit sans visuel SEO');

        $response = $this->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ]));

        $response->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertDontSee('property="og:image"', false)
            ->assertDontSee('name="twitter:image"', false)
            ->assertDontSee('"image":', false)
            ->assertSee('"@type":"Product"', false);
    }

    public function test_product_detail_uses_the_selected_locale_for_product_heading(): void
    {
        [$product] = $this->publishedProduct('Miel de montagne');
        $product->forceFill([
            'translations' => [
                'en' => [
                    'name' => 'Mountain honey',
                    'description' => 'Natural mountain honey',
                ],
            ],
        ])->save();

        $this->get(route('storefront.products.show', [
            'locale' => 'en',
            'product' => (string) $product->getRouteKey(),
        ]))
            ->assertOk()
            ->assertSee('<h1 class="shop-title" style="font-size:clamp(26px,3vw,36px)">Mountain honey</h1>', false)
            ->assertSee('<meta property="og:locale" content="en_MA">', false);
    }

    public function test_product_detail_shows_only_active_variants_and_requires_variant_selection(): void
    {
        [$product, $catalog] = $this->publishedProduct('Huile d’olive', ['unit_id' => null]);
        $catalog->forceFill(['is_active' => false])->save();
        $active = ProductVariant::factory()->for($product)->create([
            'label' => '500 ml',
            'normalized_label' => '500 ml',
            'price' => '45.00',
            'unit_id' => $this->unitId,
            'is_active' => true,
        ]);
        ProductVariant::factory()->for($product)->create([
            'label' => '1 litre désactivé',
            'normalized_label' => '1 litre desactive',
            'price' => '80.00',
            'unit_id' => $this->unitId,
            'is_active' => false,
        ]);

        $this->get(route('storefront.products.index', ['locale' => 'fr']))
            ->assertOk()
            ->assertSee('Huile d’olive')
            ->assertSee('À partir de');

        $this->get(route('storefront.products.show', ['locale' => 'fr', 'product' => (string) $product->getRouteKey()]))
            ->assertOk()
            ->assertViewIs('storefront.products.show')
            ->assertSee('Choisir une variante')
            ->assertSee('500 ml')
            ->assertDontSee('1 litre désactivé');

        $this->assertTrue($active->is_active);
    }

    public function test_product_detail_is_available_without_an_active_catalog(): void
    {
        [$product, $catalog] = $this->publishedProduct('Produit sans catalogue actif');
        $catalog->forceFill(['is_active' => false])->save();

        $this->get(route('storefront.products.show', ['locale' => 'fr', 'product' => $product]))
            ->assertOk()
            ->assertSee('Produit sans catalogue actif');
    }

    public function test_shop_filters_list_all_active_categories_and_cooperatives_even_without_products(): void
    {
        $cooperative = Cooperative::factory()->active()->create(['name' => 'Coopérative sans produit']);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();
        $category = Category::factory()->global()->create(['name' => 'Catégorie sans produit', 'is_active' => true]);

        $this->get(route('storefront.products.index', ['locale' => 'fr']))
            ->assertOk()
            ->assertSee('Coopérative sans produit')
            ->assertSee('Catégorie sans produit');

        $this->assertTrue($cooperative->exists);
        $this->assertTrue($category->exists);
    }

    public function test_authenticated_customer_can_navigate_from_shop_to_account_orders_and_profile(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );
        $customer = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $customer->forceFill(['must_change_password' => false])->save();
        $customer->roles()->attach($role->getKey());

        /*
         * Authenticate through the real customer HTTP endpoint. actingAs()
         * only injects a user into the test guard and does not exercise the
         * Laravel session regeneration or the MAHLINE session workflow.
         */
        $loginResponse = $this->post(route('customer.login.store', ['locale' => 'fr']), [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('customer.dashboard'));
        $sessionCookie = $loginResponse->getCookie(
            config('session.cookie'),
            false,
        );

        $this->assertNotNull($sessionCookie);

        /*
         * The real workflow binds the authentication session to the
         * regenerated Laravel session and issues the device-trust cookie.
         * Replay both response cookies on subsequent browser requests so
         * EnsureActiveAuthenticationSession validates the same device.
         */
        $deviceTrustCookie = $loginResponse->getCookie(
            DeviceTrustCookie::NAME,
            false,
        );

        $this->assertNotNull($deviceTrustCookie);
        $this->assertAuthenticatedAs($customer);

        $this->withUnencryptedCookie(
            config('session.cookie'),
            $sessionCookie->getValue(),
        );

        $this->withUnencryptedCookie(
            DeviceTrustCookie::NAME,
            $deviceTrustCookie->getValue(),
        );

        $shopResponse = $this->get(route('storefront.products.index', ['locale' => 'fr']));
        $shopResponse->assertOk()
            ->assertViewIs('storefront.products.index');

        $dashboardResponse = $this->get(route('customer.dashboard'));
        $dashboardResponse->assertOk()
            ->assertViewIs('customer.dashboard');

        $ordersResponse = $this->get(route('customer.orders.index'));
        $ordersResponse->assertOk()
            ->assertViewIs('customer.orders.index');

        $profileResponse = $this->get(route('customer.profile.edit'));
        $profileResponse->assertOk()
            ->assertViewIs('customer.profile.edit');
    }

    public function test_cooperative_category_meta_description_does_not_fall_back_to_source_language(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit catégorie bilingue SEO');
        $cooperative->forceFill([
            'translations' => [
                'fr' => ['name' => 'Coopérative française source'],
                'en' => ['name' => 'English cooperative'],
            ],
        ])->save();

        $product = Product::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->firstOrFail();
        $category = Category::factory()->global()->create([
            'name' => 'Catégorie française source',
            'description' => 'Description française catégorie source.',
            'translations' => ['en' => ['name' => 'SEO category']],
        ]);
        $product->categories()->attach($category);

        $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'en',
            'cooperative' => $cooperative,
            'category' => $category,
        ]))
            ->assertOk()
            ->assertSee('name="description" content="SEO category — English cooperative"', false)
            ->assertDontSee('Description française catégorie source.')
            ->assertDontSee('Coopérative française source');
    }

    public function test_cooperative_category_seo_uses_only_locales_translated_by_both_cooperative_and_category(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit catégorie SEO');
        $cooperative->forceFill([
            'translations' => [
                'ar' => ['name' => 'تعاونية'],
            ],
        ])->save();

        $product = Product::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->firstOrFail();
        $category = Category::factory()->global()->create([
            'name' => 'Catégorie SEO',
            'translations' => [
                'en' => ['name' => 'SEO category'],
            ],
        ]);
        $product->categories()->attach($category);

        config(['app.url' => 'https://mahline.com']);

        $response = $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'category' => $category,
        ]));

        $canonicalUrl = 'https://mahline.com'.route('storefront.cooperatives.categories.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'category' => $category,
        ], false);

        $response->assertOk()
            ->assertSee('<title>Catégorie SEO — '.$cooperative->localized_name.' — MAHLINE</title>', false)
            ->assertSee('property="og:title" content="Catégorie SEO — '.$cooperative->localized_name.' — MAHLINE"', false)
            ->assertSee('property="og:url" content="'.$canonicalUrl.'"', false)
            ->assertSee('<link rel="canonical" href="'.$canonicalUrl.'">', false)
            ->assertDontSee('name="robots"', false)
            ->assertSee('hreflang="fr-MA"', false)
            ->assertDontSee('hreflang="ar-MA"', false)
            ->assertDontSee('hreflang="en-MA"', false)
            ->assertSee('hreflang="x-default"', false)
            ->assertSee('Catégorie SEO')
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"isPartOf":{"@id":"https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'#organization"}', false);
    }

    public function test_cooperative_category_pagination_uses_self_referencing_canonical_and_schema_url(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit paginé catégorie');
        $category = Category::factory()->global()->create(['name' => 'Catégorie paginée']);
        $products = [];
        for ($index = 1; $index <= 13; $index++) {
            [$product] = $this->publishedProduct(
                'Produit pagination '.$index,
                [],
                true,
                $cooperative,
            );
            $product->categories()->attach($category);
            $products[] = $product;
        }

        config(['app.url' => 'https://mahline.com']);
        $baseUrl = 'https://mahline.com'.route('storefront.cooperatives.categories.show', [
            'locale' => 'fr', 'cooperative' => $cooperative, 'category' => $category,
        ], false);
        $pageUrl = $baseUrl.'?page=2';

        $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'fr', 'cooperative' => $cooperative, 'category' => $category, 'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$pageUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$pageUrl.'">', false)
            ->assertSee('"url":"'.$pageUrl.'"', false)
            ->assertSee('"position":13', false)
            ->assertSee('"numberOfItems":13', false);
    }

    public function test_cooperative_storefront_pagination_uses_self_referencing_canonical_and_hreflang_urls(): void
    {
        [, , $cooperative] = $this->publishedProduct('Produit vitrine paginée');
        $cooperative->forceFill([
            'translations' => ['ar' => ['name' => 'تعاونية']],
        ])->save();

        for ($index = 1; $index <= 13; $index++) {
            $this->publishedProduct(
                'Produit vitrine pagination '.$index,
                [],
                true,
                $cooperative,
            );
        }

        config(['app.url' => 'https://mahline.com']);
        $baseUrl = 'https://mahline.com'.route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
        ], false);
        $pageUrl = $baseUrl.'?page=2';
        $arabicPageUrl = 'https://mahline.com'.route('storefront.cooperatives.show', [
            'locale' => 'ar',
            'cooperative' => $cooperative,
            'page' => 2,
        ], false);

        $this->get(route('storefront.cooperatives.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$pageUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$pageUrl.'">', false)
            ->assertSee('hreflang="fr-MA" href="'.$pageUrl.'"', false)
            ->assertSee('hreflang="ar-MA" href="'.$arabicPageUrl.'"', false)
            ->assertSee('hreflang="x-default" href="'.$pageUrl.'"', false);
    }

    public function test_cooperative_category_page_outputs_category_specific_metadata_and_collection_schema(): void
    {
        [$product, , $cooperative] = $this->publishedProduct('Produit de la catégorie SEO');
        $cooperative->forceFill([
            'translations' => ['fr' => ['name' => 'Coopérative du terroir']],
        ])->save();

        $category = Category::factory()->global()->create([
            'name' => 'Produits du terroir',
            'translations' => [
                'fr' => [
                    'name' => 'Produits du terroir',
                    'description' => 'Sélection de produits artisanaux de la coopérative.',
                ],
            ],
        ]);
        $product->categories()->attach($category);
        config(['app.url' => 'https://mahline.com']);
        $categoryUrl = 'https://mahline.com'.route('storefront.cooperatives.categories.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'category' => $category,
        ], false);

        $response = $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'category' => $category,
        ]));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.$categoryUrl.'">', false)
            ->assertSee('<meta property="og:url" content="'.$categoryUrl.'">', false)
            ->assertSee('"url":"'.$categoryUrl.'"', false)
            ->assertSee('<title>Produits du terroir — Coopérative du terroir — MAHLINE</title>', false)
            ->assertSee('<h1 class="shop-title">Produits du terroir</h1>', false)
            ->assertSee('name="description" content="Sélection de produits artisanaux de la coopérative."', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"position":3,"name":"Produits du terroir"', false)
            ->assertSee('"name":"Produits du terroir — Coopérative du terroir"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"numberOfItems":1', false)
            ->assertSee('"name":"Produit de la catégorie SEO"', false)
            ->assertSee('"@id":"https://mahline.com/fr/cooperatives/'.$cooperative->getKey().'#organization"', false)
            ->assertDontSee('"@type":"Organization","name":"Coopérative du terroir"', false);
    }

    public function test_cooperative_category_structured_data_escapes_category_and_product_names(): void
    {
        [$product, , $cooperative] = $this->publishedProduct('Produit catégorie sécurité');
        $product->forceFill([
            'translations' => ['fr' => [
                'name' => 'Produit </script><script>alert(4)</script>',
                'description' => 'Description produit',
            ]],
        ])->save();

        $cooperative->forceFill([
            'translations' => ['fr' => ['name' => 'Coopérative </script><script>alert(5)</script>']],
        ])->save();

        $category = Category::factory()->global()->create([
            'name' => 'Catégorie sécurité',
            'translations' => ['fr' => [
                'name' => 'Catégorie </script><script>alert(3)</script>',
                'description' => 'Description catégorie',
            ]],
        ]);
        $product->categories()->attach($category);

        $response = $this->get(route('storefront.cooperatives.categories.show', [
            'locale' => 'fr',
            'cooperative' => $cooperative,
            'category' => $category,
        ]));

        $response->assertOk()
            ->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(3)\\u003C/script\\u003E', false)
            ->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(4)\\u003C/script\\u003E', false)
            ->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(5)\\u003C/script\\u003E', false)
            ->assertDontSee('</script><script>alert(3)</script>', false)
            ->assertDontSee('</script><script>alert(4)</script>', false)
            ->assertDontSee('</script><script>alert(5)</script>', false);
    }

    public function test_shop_collection_structured_data_escapes_untrusted_product_names(): void
    {
        [$product] = $this->publishedProduct('Produit catalogue sécurité');
        $product->forceFill([
            'translations' => ['fr' => [
                'name' => 'Produit </script><script>alert(6)</script>',
                'description' => 'Description produit',
            ]],
        ])->save();

        $response = $this->get(route('storefront.products.index', ['locale' => 'fr']));

        $response->assertOk()
            ->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(6)\\u003C/script\\u003E', false)
            ->assertDontSee('</script><script>alert(6)</script>', false);
    }

    private function publishedProduct(
        string $name,
        array $productAttributes = [],
        bool $activeCooperative = true,
        ?Cooperative $cooperative = null,
    ): array {
        $cooperative ??= $activeCooperative
            ? Cooperative::factory()->active()->create()
            : Cooperative::factory()->inactive()->create();

        if ($activeCooperative && $cooperative->marketplace_published_at === null) {
            $cooperative->forceFill(['marketplace_published_at' => now()])->save();
        }

        $catalog = Catalog::factory()->create([
            'cooperative_id' => $cooperative->getKey(),
            'is_active' => true,
        ]);

        $product = Product::factory()->forCooperative($cooperative)->create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'unit_id' => $this->unitId,
            'is_active' => true,
        ], $productAttributes));

        $catalog->products()->attach($product);

        return [$product, $catalog, $cooperative];
    }

    public function test_product_structured_data_escapes_untrusted_text_inside_json_ld_scripts(): void
    {
        [$product] = $this->publishedProduct('Produit sûr');
        $maliciousName = '</script><script>alert(1)</script>';
        $product->forceFill([
            'translations' => ['fr' => ['name' => $maliciousName, 'description' => $maliciousName]],
        ])->save();

        $response = $this->get(route('storefront.products.show', [
            'locale' => 'fr',
            'product' => (string) $product->getRouteKey(),
        ]))->assertOk();

        $response->assertSee('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E', false)
            ->assertDontSee('</script><script>alert(1)</script>', false);
    }
}
