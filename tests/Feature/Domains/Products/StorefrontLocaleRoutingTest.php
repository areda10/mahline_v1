<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Notifications\InvoiceIssuedNotification;
use App\Domains\Products\Models\Product;
use App\Support\Http\Middleware\ApplyUserLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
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

    public function test_storefront_homepage_removes_the_known_debug_query_parameters(): void
    {
        $this->get('/fr?view=welcome&status=200')
            ->assertStatus(301)
            ->assertRedirect(url('/fr'));

        $this->get('/ar?view=welcome&status=200')
            ->assertStatus(301)
            ->assertRedirect(url('/ar'));

        $this->get('/en?status=200')
            ->assertStatus(301)
            ->assertRedirect(url('/en'));

        $this->get('/fr?view=welcome')
            ->assertStatus(301)
            ->assertRedirect(url('/fr'));
    }

    public function test_public_language_selector_is_a_dropdown_and_does_not_propagate_debug_parameters(): void
    {
        $response = $this->get('/fr')->assertOk();

        $response->assertSee('id="storefront-language"', false);
        $response->assertSee('Français');
        $response->assertSee('العربية');
        $response->assertSee('English');
        $response->assertDontSee('view=welcome', false);
        $response->assertDontSee('status=200', false);

        // Route::view() stores internal view/data/status/headers defaults on the route.
        // None may leak into language-switch URLs on any public static storefront page.
        foreach (['fr', 'ar', 'en'] as $locale) {
            foreach (['', '/tarifs', '/a-propos', '/solution', '/fonctionnalites', '/faq', '/partenaires'] as $page) {
                $this->get('/'.$locale.$page)
                    ->assertOk()
                    ->assertDontSee('view=', false)
                    ->assertDontSee('data=', false)
                    ->assertDontSee('data%5B', false)
                    ->assertDontSee('status=', false)
                    ->assertDontSee('headers=', false)
                    ->assertDontSee('headers%5B', false);
            }
        }
    }

    public function test_customer_authentication_pages_use_the_language_dropdown(): void
    {
        foreach ([
            '/fr/customer/login',
            '/ar/customer/register',
            '/en/customer/password/forgot',
            '/fr/customer/verification/notice',
            '/fr/customer/password/reset?token=test-token&email=client%40example.test',
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="mahline-language-select"', false)
                ->assertSee('Français')
                ->assertSee('العربية')
                ->assertSee('English');
        }
    }

    public function test_storefront_language_selector_preserves_only_boutique_filters(): void
    {
        $this->get('/fr/boutique?q=artisanat&status=200&view=diagnostic')
            ->assertStatus(301)
            ->assertRedirect(url('/fr/boutique?q=artisanat'));

        $this->get('/fr/boutique?q=artisanat')
            ->assertOk()
            ->assertSee('q=artisanat', false)
            ->assertDontSee('status=200', false)
            ->assertDontSee('view=diagnostic', false);
    }

    public function test_identity_translation_dictionaries_have_matching_keys(): void
    {
        $french = require lang_path('fr/identity.php');
        $arabic = require lang_path('ar/identity.php');
        $english = require lang_path('en/identity.php');

        $this->assertSame(array_keys($french), array_keys($arabic));
        $this->assertSame(array_keys($french), array_keys($english));
    }

    public function test_homepage_publishes_localized_seo_metadata_and_social_cards(): void
    {
        $expectations = [
            '/fr' => [
                'title' => 'Le système d’information des coopératives marocaines — MAHLINE',
                'description' => 'MAHLINE est le système d’information des coopératives au Maroc : gestion du catalogue, des stocks, des commandes et des livraisons, avec une marketplace intégrée.',
                'language' => 'fr',
            ],
            '/ar' => [
                'title' => 'نظام معلومات متكامل للتعاونيات المغربية — MAHLINE',
                'description' => 'MAHLINE هو نظام معلومات للتعاونيات في المغرب، يتيح تدبير الكتالوج والمخزون والطلبات والتوصيل، مع سوق إلكتروني مدمج لعرض المنتجات.',
                'language' => 'ar',
            ],
            '/en' => [
                'title' => 'The information system for Moroccan cooperatives — MAHLINE',
                'description' => 'MAHLINE is an information system for cooperatives in Morocco, bringing together catalogue, inventory, order and delivery management with an integrated marketplace.',
                'language' => 'en',
            ],
        ];

        foreach ($expectations as $url => $expected) {
            $response = $this->get($url)->assertOk();

            $response->assertSee('<title>'.$expected['title'].'</title>', false);
            $response->assertSee('name="description" content="'.$expected['description'].'"', false);
            $response->assertSee('property="og:title" content="'.$expected['title'].'"', false);
            $response->assertSee('property="og:description" content="'.$expected['description'].'"', false);
            $response->assertSee('name="twitter:card" content="summary"', false);
            $response->assertDontSee('name="robots" content="noindex,nofollow"', false);
            $response->assertSee('<h1', false);
            $response->assertSee($expected['language'] === 'ar' ? 'نظام معلومات متكامل للتعاونيات المغربية' : ($expected['language'] === 'en' ? 'The information system for Moroccan cooperatives' : 'Le système d’information des coopératives marocaines'));
        }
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

    public function test_customer_access_pages_are_available_in_all_supported_locales(): void
    {
        $this->get('/fr/customer/login')
            ->assertOk()
            ->assertSee('<html lang="fr" dir="ltr">', false)
            ->assertSee('Connexion client', false);

        $this->get('/ar/customer/register')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('إنشاء حساب الزبون');

        $this->get('/en/customer/password/forgot')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Forgot password');

        $this->get('/fr/customer/password/reset?token=test-token&email=client@example.test')
            ->assertOk()
            ->assertSee('name="token"', false)
            ->assertSee('test-token');

        $this->get('/ar/customer/verification/notice')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('تحقق من بريدك الإلكتروني');
    }

    public function test_legacy_customer_verification_and_reset_links_keep_their_query_parameters(): void
    {
        $this->get('/customer/verification/verify?token=legacy-token')
            ->assertStatus(301)
            ->assertRedirect(url('/fr/customer/verification/verify?token=legacy-token'));

        $this->get('/customer/password/reset?token=reset-token&email=client%40example.test')
            ->assertStatus(301)
            ->assertRedirect(url('/fr/customer/password/reset?token=reset-token&email=client%40example.test'));
    }

    public function test_customer_access_pages_are_not_indexable_and_private_routes_stay_outside_locales(): void
    {
        $this->get('/fr/customer/login')
            ->assertOk()
            ->assertSee('name="robots" content="noindex,nofollow"', false);

        $this->get('/ar/customer/dashboard')->assertNotFound();
        $this->get('/en/customer/orders')->assertNotFound();
        $this->get('/fr/customer/profile')->assertNotFound();
    }

    public function test_core_translation_dictionaries_have_matching_validation_keys(): void
    {
        $french = require lang_path('fr/validation.php');
        $arabic = require lang_path('ar/validation.php');
        $english = require lang_path('en/validation.php');

        $this->assertSame(array_keys($french), array_keys($arabic));
        $this->assertSame(array_keys($french), array_keys($english));
        $this->assertSame(array_keys($french['attributes']), array_keys($arabic['attributes']));
        $this->assertSame(array_keys($french['attributes']), array_keys($english['attributes']));
    }

    public function test_money_helper_uses_the_active_locale_without_changing_currency(): void
    {
        $originalLocale = app()->getLocale();

        try {
            app()->setLocale('fr');
            $french = mahline_money(1234.5);

            app()->setLocale('en');
            $english = mahline_money(1234.5);

            $this->assertStringEndsWith('MAD', $french);
            $this->assertStringEndsWith('MAD', $english);
            $this->assertNotSame($french, $english);
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_authenticated_account_locale_is_applied_to_private_requests(): void
    {
        $request = Request::create('/customer/dashboard');
        $request->setUserResolver(fn () => (object) ['locale' => 'ar']);

        $response = (new ApplyUserLocale)->handle($request, fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_unsupported_account_locale_falls_back_to_application_locale(): void
    {
        $request = Request::create('/private');
        $request->setUserResolver(fn () => (object) ['locale' => 'es']);

        (new ApplyUserLocale)->handle($request, fn () => response('ok'));

        $this->assertSame(config('app.locale'), app()->getLocale());
    }

    public function test_customer_translation_dictionaries_have_matching_keys(): void
    {
        $french = require lang_path('fr/customer.php');
        $arabic = require lang_path('ar/customer.php');
        $english = require lang_path('en/customer.php');

        $this->assertSame(array_keys($french), array_keys($arabic));
        $this->assertSame(array_keys($french), array_keys($english));
        $this->assertSame(array_keys($french['statuses']), array_keys($arabic['statuses']));
        $this->assertSame(array_keys($french['statuses']), array_keys($english['statuses']));
    }

    public function test_customer_locale_preference_route_is_registered(): void
    {
        $this->assertTrue(Route::has('customer.profile.locale.update'));
    }

    public function test_finance_and_navigation_translation_dictionaries_have_matching_keys(): void
    {
        foreach (['finance', 'navigation', 'cooperative_publications', 'storefront'] as $group) {
            $french = require lang_path('fr/'.$group.'.php');
            $arabic = require lang_path('ar/'.$group.'.php');
            $english = require lang_path('en/'.$group.'.php');

            $this->assertSame(array_keys($french), array_keys($arabic), $group.' FR/AR keys');
            $this->assertSame(array_keys($french), array_keys($english), $group.' FR/EN keys');

            if ($group === 'cooperative_publications') {
                $this->assertSame(array_keys($french['statuses']), array_keys($arabic['statuses']));
                $this->assertSame(array_keys($french['statuses']), array_keys($english['statuses']));
            }
        }
    }

    public function test_number_helper_uses_the_active_locale(): void
    {
        $originalLocale = app()->getLocale();

        try {
            app()->setLocale('fr');
            $french = mahline_number(1234.5, 2);

            app()->setLocale('en');
            $english = mahline_number(1234.5, 2);

            $this->assertNotSame($french, $english);
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_shared_internal_locale_preference_route_is_registered(): void
    {
        $this->assertTrue(Route::has('preferences.locale.update'));
    }

    public function test_notification_translation_dictionaries_have_matching_keys(): void
    {
        $french = require lang_path('fr/notifications.php');
        $arabic = require lang_path('ar/notifications.php');
        $english = require lang_path('en/notifications.php');

        $this->assertSame(array_keys($french), array_keys($arabic));
        $this->assertSame(array_keys($french), array_keys($english));
    }

    public function test_validation_messages_follow_the_active_locale(): void
    {
        $originalLocale = app()->getLocale();

        try {
            app()->setLocale('ar');
            $validator = Validator::make([], ['email' => ['required']]);

            $this->assertStringContainsString('مطلوب', $validator->errors()->first('email'));
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_public_storefront_pages_publish_canonical_and_hreflang_links(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('hreflang="fr-MA"', false)
            ->assertSee('hreflang="ar-MA"', false)
            ->assertSee('hreflang="en-MA"', false)
            ->assertSee('hreflang="x-default"', false);
    }

    public function test_dashboard_and_delivery_translation_dictionaries_have_matching_keys(): void
    {
        foreach (['dashboard', 'delivery'] as $group) {
            $french = require lang_path('fr/'.$group.'.php');
            $arabic = require lang_path('ar/'.$group.'.php');
            $english = require lang_path('en/'.$group.'.php');

            $this->assertSame(array_keys($french), array_keys($arabic), $group.' FR/AR keys');

            $this->assertSame(array_keys($french), array_keys($english), $group.' FR/EN keys');

            if ($group === 'delivery') {
                $this->assertSame(array_keys($french['status']), array_keys($arabic['status']));
                $this->assertSame(array_keys($french['status']), array_keys($english['status']));
                $this->assertSame(array_keys($french['state']), array_keys($arabic['state']));
                $this->assertSame(array_keys($french['state']), array_keys($english['state']));
            }
        }
    }

    public function test_catalog_entities_use_translations_and_fall_back_to_source_content(): void
    {
        $originalLocale = app()->getLocale();

        try {
            $product = new Product([
                'name' => 'Produit français',
                'description' => 'Description française',
                'translations' => [
                    'ar' => ['name' => 'منتج عربي', 'description' => 'وصف عربي'],
                    'en' => ['name' => 'English product', 'description' => 'English description'],
                ],
            ]);
            $category = new Category([
                'name' => 'Catégorie française',
                'translations' => ['ar' => ['name' => 'فئة عربية']],
            ]);
            $cooperative = new Cooperative([
                'name' => 'Coopérative française',
                'translations' => ['en' => ['name' => 'English cooperative']],
            ]);

            app()->setLocale('ar');
            $this->assertSame('منتج عربي', $product->localized_name);
            $this->assertSame('وصف عربي', $product->localized_description);
            $this->assertSame('فئة عربية', $category->localized_name);
            $this->assertSame('Coopérative française', $cooperative->localized_name);

            app()->setLocale('en');
            $this->assertSame('English product', $product->localized_name);
            $this->assertSame('English cooperative', $cooperative->localized_name);
            $this->assertSame('Catégorie française', $category->localized_name);
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_catalogue_translation_dictionaries_have_matching_keys(): void
    {
        $french = require lang_path('fr/catalogue.php');
        $arabic = require lang_path('ar/catalogue.php');
        $english = require lang_path('en/catalogue.php');

        $this->assertSame(array_keys($french), array_keys($arabic));
        $this->assertSame(array_keys($french), array_keys($english));
    }

    public function test_finance_notification_uses_the_recipient_locale(): void
    {
        $invoice = new Invoice;
        $invoice->setAttribute('id', '01J00000000000000000000000');
        $invoice->setAttribute('number', 'INV-001');
        $invoice->setAttribute('grand_total', 1234.5);
        $invoice->setAttribute('order_id', '01J00000000000000000000001');
        $invoice->setAttribute('cooperative_order_id', '01J00000000000000000000002');
        $invoice->setAttribute('cooperative_id', '01J00000000000000000000003');
        $invoice->setAttribute('snapshot', []);

        $payload = (new InvoiceIssuedNotification($invoice))
            ->toDatabase((object) ['locale' => 'ar']);

        $this->assertSame('finance', $payload['domain']);
        $this->assertStringContainsString('فاتورتك', $payload['message']);
        $this->assertStringContainsString('INV-001', $payload['message']);
    }
}
