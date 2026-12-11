<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Sales\Http;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Localization\Models\Address;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Sales\Contracts\SalesCartManager;
use App\Domains\Sales\Models\SalesCart;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SalesCustomerCheckoutFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $this->seed(ProductUnitSeeder::class);
    }

    public function test_customer_can_confirm_the_whole_persistent_cart_with_delivery_per_cooperative(): void
    {
        $customer = $this->checkoutCustomer();
        $address = Address::factory()->forUser($customer)->create();

        [, $firstProduct] = $this->productWithStock('4.000');
        [, $secondProduct] = $this->productWithStock('5.000');

        $manager = app(SalesCartManager::class);
        $cart = $manager->getOrCreateCustomerCart((string) $customer->getKey());
        $manager->addItem((string) $cart->getKey(), (string) $firstProduct->getKey(), null, '1', 1);
        $manager->addItem((string) $cart->getKey(), (string) $secondProduct->getKey(), null, '2', 2);

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('sales.cart.checkout.page', ['locale' => 'fr']))
            ->assertOk()
            ->assertViewIs('storefront.checkout')
            ->assertViewHas('directCartId', null);

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->getJson(route('sales.cart.checkout.preview', ['locale' => 'fr']))
            ->assertOk()
            ->assertJsonPath('data.checkout_allowed', true)
            ->assertJsonCount(2, 'data.groups');

        $response = $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->postJson(route('sales.cart.checkout.confirm', ['locale' => 'fr']), [
                'delivery_address_id' => (string) $address->getKey(),
                'idempotency_key' => 'feature-cart-checkout-flow-0001',
            ])
            ->assertOk()
            ->assertJsonPath('data.excluded_cooperative_ids', []);

        $orderId = $response->json('data.order_id');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'delivery_total' => '80.00',
        ]);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('sales_cart_items', [
            'cart_id' => $cart->getKey(),
            'product_id' => $firstProduct->getKey(),
            'status' => 'ordered',
        ]);
        $this->assertDatabaseHas('sales_cart_items', [
            'cart_id' => $cart->getKey(),
            'product_id' => $secondProduct->getKey(),
            'status' => 'ordered',
        ]);
        $this->assertSame(0, $cart->fresh()->activeItems()->count());
    }

    public function test_direct_checkout_orders_only_the_selected_product_and_never_changes_the_customer_cart(): void
    {
        $customer = $this->checkoutCustomer();
        $address = Address::factory()->forUser($customer)->create();

        [, $cartProduct] = $this->productWithStock('5.000');
        [, $directProduct] = $this->productWithStock('5.000');

        $manager = app(SalesCartManager::class);
        $customerCart = $manager->getOrCreateCustomerCart((string) $customer->getKey());
        $manager->addItem((string) $customerCart->getKey(), (string) $cartProduct->getKey(), null, '3', 1);

        $start = $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('sales.cart.checkout.direct.start', ['locale' => 'fr']), [
                'product_id' => (string) $directProduct->getKey(),
                'quantity' => '2',
            ])
            ->assertRedirect();

        $location = (string) $start->headers->get('Location');
        $this->assertMatchesRegularExpression(
            '#/cart/checkout/direct/[0-9A-HJKMNP-TV-Z]{26}#i',
            parse_url($location, PHP_URL_PATH) ?: '',
        );
        preg_match('#/cart/checkout/direct/([0-9A-HJKMNP-TV-Z]{26})#i', $location, $matches);
        $directCartId = $matches[1] ?? null;
        $this->assertIsString($directCartId);

        $directCart = SalesCart::query()->findOrFail($directCartId);
        $this->assertNull($directCart->customer_id);
        $this->assertSame((string) $customer->getKey(), (string) $directCart->direct_checkout_customer_id);
        $this->assertNotEmpty($directCart->guest_token_hash);
        $this->assertSame(1, $directCart->activeItems()->count());
        $this->assertDatabaseHas('sales_cart_items', [
            'cart_id' => $directCartId,
            'product_id' => $directProduct->getKey(),
            'quantity' => '2',
            'status' => 'active',
        ]);

        $directCart->refresh();

        $this->assertDatabaseHas('sales_carts', [
            'id' => $directCartId,
            'customer_id' => null,
            'direct_checkout_customer_id' => (string) $customer->getKey(),
            'merged_into_cart_id' => null,
        ]);
        $this->assertTrue(
            $directCart->expires_at === null || $directCart->expires_at->isFuture(),
        );

        $response = $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('sales.cart.checkout.direct', [
                'locale' => 'fr',
                'cartId' => $directCartId,
            ]));

        $response->assertOk()
            ->assertViewIs('storefront.checkout')
            ->assertViewHas('directCartId', $directCartId);

        $otherCustomer = $this->checkoutCustomer();
        $directItem = $directCart->activeItems()->firstOrFail();
        $originalPrice = (string) $directItem->current_unit_price;
        $directProduct->forceFill(['price' => '19.00'])->save();

        $this->actingAs($otherCustomer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('sales.cart.checkout.direct', ['locale' => 'fr', 'cartId' => $directCartId]))
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->getJson(route('sales.cart.checkout.preview', [
                'locale' => 'fr',
                'direct_cart_id' => $directCartId,
            ]))
            ->assertNotFound();

        self::assertSame($originalPrice, (string) $directItem->fresh()->current_unit_price);

        $this->actingAs($otherCustomer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->postJson(route('sales.cart.checkout.confirm', ['locale' => 'fr']), [
                'direct_cart_id' => $directCartId,
                'delivery_address_id' => (string) $address->getKey(),
                'idempotency_key' => 'foreign-direct-checkout-attempt-0001',
            ])
            ->assertNotFound();

        self::assertSame($originalPrice, (string) $directItem->fresh()->current_unit_price);
        $directProduct->forceFill(['price' => $originalPrice])->save();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->getJson(route('sales.cart.checkout.preview', ['locale' => 'fr', 'direct_cart_id' => $directCartId]))
            ->assertOk()
            ->assertJsonPath('data.checkout_allowed', true)
            ->assertJsonPath('data.groups.0.items.0.product.product_id', (string) $directProduct->getKey());

        $response = $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->postJson(route('sales.cart.checkout.confirm', ['locale' => 'fr']), [
                'direct_cart_id' => $directCartId,
                'delivery_address_id' => (string) $address->getKey(),
                'idempotency_key' => 'feature-direct-checkout-flow-0001',
            ])
            ->assertOk();

        $orderId = $response->json('data.order_id');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, OrderItem::query()
            ->whereHas('cooperativeOrder', static fn ($query) => $query->where('order_id', $orderId))
            ->where('product_id', $directProduct->getKey())
            ->count());
        $this->assertSame(0, OrderItem::query()
            ->whereHas('cooperativeOrder', static fn ($query) => $query->where('order_id', $orderId))
            ->where('product_id', $cartProduct->getKey())
            ->count());

        $this->assertSame(1, $customerCart->fresh()->activeItems()->count());
        $this->assertDatabaseHas('sales_cart_items', [
            'cart_id' => $customerCart->getKey(),
            'product_id' => $cartProduct->getKey(),
            'quantity' => '3',
            'status' => 'active',
        ]);
        $this->assertSame(0, $directCart->fresh()->activeItems()->count());
    }

    public function test_new_address_created_during_checkout_is_returned_for_selection_without_becoming_primary(): void
    {
        $customer = $this->checkoutCustomer();
        $primary = Address::factory()->forUser($customer)->create([
            'is_primary' => true,
            'street' => 'Adresse principale',
            'city' => 'Casablanca',
        ]);

        // Le checkout preview exige un panier persistant contenant au moins un article.
        [, $product] = $this->productWithStock('5.000');
        $cartManager = app(SalesCartManager::class);
        $cart = $cartManager->getOrCreateCustomerCart((string) $customer->getKey());
        $cartManager->addItem((string) $cart->getKey(), (string) $product->getKey(), null, '1', 1);

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('sales.cart.checkout.page', ['locale' => 'fr']))
            ->assertOk()
            ->assertSee('loadPreview(createdAddressId)', false);

        $created = $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->postJson(route('customer.profile.addresses.store', ['locale' => 'fr']), [
                'street' => 'Nouvelle adresse checkout',
                'city' => 'Rabat',
                'region' => 'Rabat-Salé-Kénitra',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Adresse ajoutée à votre carnet.');

        $newAddressId = $created->json('data.id');
        $this->assertIsString($newAddressId);
        $this->assertNotSame('', $newAddressId);

        $newAddress = Address::query()->findOrFail($newAddressId);
        self::assertFalse($newAddress->is_primary);
        self::assertTrue($primary->fresh()->is_primary);

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->getJson(route('sales.cart.checkout.preview', ['locale' => 'fr']))
            ->assertOk()
            ->assertJsonFragment(['id' => $newAddressId]);
    }

    private function checkoutCustomer(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );

        $customer = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $customer->roles()->attach($role->getKey());

        return $customer;
    }

    /** @return array{Cooperative, Product} */
    private function productWithStock(string $quantity): array
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '12.50',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
            'is_active' => true,
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => $quantity,
        ]);

        return [$cooperative, $product];
    }
}
