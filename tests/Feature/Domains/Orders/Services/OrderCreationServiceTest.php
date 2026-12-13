<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use App\Domains\Orders\Services\OrderCreationService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ProductUnitSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class OrderCreationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class, ProductUnitSeeder::class]);
    }

    public function test_checkout_creates_one_order_with_cooperative_segments_and_price_snapshots(): void
    {
        Notification::fake();

        $customer = $this->customer();
        $customer->forceFill(['locale' => 'en'])->save();
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();

        $adminA = $this->cooperativeRecipient($cooperativeA, 'cooperative_admin');
        $memberA = $this->cooperativeRecipient($cooperativeA, 'user');
        $memberA->forceFill(['locale' => 'en'])->save();
        $adminB = $this->cooperativeRecipient($cooperativeB, 'cooperative_admin');
        $memberB = $this->cooperativeRecipient($cooperativeB, 'user');
        $otherCooperative = Cooperative::factory()->active()->create();
        $unrelatedMember = $this->cooperativeRecipient($otherCooperative, 'user');

        $productA = Product::factory()->forCooperative($cooperativeA)->create([
            'price' => '20.00',
            'currency' => 'MAD',
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        $productA->update(['unit_id' => ProductUnit::query()->where('code', 'u')->value('id')]);
        $productB->update(['unit_id' => ProductUnit::query()->where('code', 'kg')->value('id')]);
        $this->stock($cooperativeA, 'product', (string) $productA->getKey(), 'u', '10.000');
        $this->stock($cooperativeB, 'product', (string) $productB->getKey(), 'u', '10.000');

        $checkout = $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-01',
            'delivery_address_snapshot' => [
                'street' => 'Avenue Hassan II',
                'city' => 'Casablanca',
                'country' => 'Maroc',
            ],
            'items' => [
                [
                    'product_id' => (string) $productA->getKey(),
                    'quantity' => '2',
                    'unit' => 'kg', // Valeur falsifiée : Orders doit reprendre l'unité Products.
                    'unit_price' => '0.01',
                ],
                [
                    'product_id' => (string) $productB->getKey(),
                    'quantity' => '1',
                ],
            ],
        ]);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $checkout);
        $this->assertDatabaseCount('customer_order_notification_outbox', 2);
        $this->assertSame(2, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $customer->getKey())
            ->where('order_id', (string) $order->getKey())
            ->where('event', 'order.created')
            ->where('status', 'pending')
            ->count());

        foreach (['database', 'mail'] as $channel) {
            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'recipient_id' => (string) $customer->getKey(),
                'order_id' => (string) $order->getKey(),
                'event' => 'order.created',
                'channel' => $channel,
                'status' => 'pending',
            ]);
        }

        $replayedOrder = app(OrderCreationService::class)->createFromCheckout($customer, $checkout);

        $this->assertSame($order->getKey(), $replayedOrder->getKey());
        $this->assertSame(2, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $customer->getKey())
            ->where('order_id', (string) $order->getKey())
            ->where('event', 'order.created')
            ->count(), 'Idempotent checkout replay must not duplicate customer outbox deliveries.');

        $this->assertCount(2, $order->cooperativeOrders);
        foreach ([
            [$adminA, $order->cooperativeOrders->firstWhere('cooperative_id', $cooperativeA->getKey())],
            [$memberA, $order->cooperativeOrders->firstWhere('cooperative_id', $cooperativeA->getKey())],
            [$adminB, $order->cooperativeOrders->firstWhere('cooperative_id', $cooperativeB->getKey())],
            [$memberB, $order->cooperativeOrders->firstWhere('cooperative_id', $cooperativeB->getKey())],
        ] as [$recipient, $suborder]) {
            Notification::assertSentTo(
                $recipient,
                CooperativeOrderWorkflowNotification::class,
                static fn (CooperativeOrderWorkflowNotification $notification, array $channels): bool => $channels === ['database']
                    && $notification->toDatabase($recipient)['event'] === 'order.awaiting_cooperative'
                    && $notification->toDatabase($recipient)['cooperative_order_id'] === (string) $suborder->getKey(),
            );
        }
        Notification::assertSentTo(
            $memberA,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($memberA)['title'] === 'New order awaiting review'
                && $notification->toDatabase($memberA)['message'] === 'A new order is awaiting your cooperative’s decision.',
        );
        Notification::assertNotSentTo($unrelatedMember, CooperativeOrderWorkflowNotification::class);
        Notification::assertSentToTimes($adminA, CooperativeOrderWorkflowNotification::class, 1);
        Notification::assertSentToTimes($memberA, CooperativeOrderWorkflowNotification::class, 1);
        Notification::assertSentToTimes($adminB, CooperativeOrderWorkflowNotification::class, 1);
        Notification::assertSentToTimes($memberB, CooperativeOrderWorkflowNotification::class, 1);
        $this->assertDatabaseCount('inventory_reservations', 0);
        $this->assertTrue($order->cooperativeOrders->every(
            static fn ($suborder): bool => abs($suborder->created_at->diffInSeconds($suborder->response_deadline_at) - 43200) <= 2,
        ));
        $this->assertDatabaseHas('inventory_stocks', [
            'cooperative_id' => $cooperativeA->getKey(),
            'stockable_id' => $productA->getKey(),
            'quantity_reserved' => '0.000',
        ]);
        $this->assertSame('50.00', $order->items_subtotal);
        $this->assertSame('130.00', $order->grand_total);
        $this->assertSame('80.00', $order->delivery_total);
        $this->assertTrue($order->cooperativeOrders->every(static fn ($suborder): bool => $suborder->delivery_fee === '40.00'));
        $this->assertSame('MAD', $order->currency);
        $this->assertSame(
            'Unité / pièce (u)',
            $order->cooperativeOrders->firstWhere('cooperative_id', $cooperativeA->getKey())
                ->items->first()->product_snapshot['unit_label'],
        );
        $this->assertDatabaseHas('order_items', [
            'product_id' => $productA->getKey(),
            'unit_price' => '20.00',
            'quantity' => '2',
            'line_total' => '40.00',
            'unit' => 'u',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $productB->getKey(),
            'unit_price' => '10.00',
            'line_total' => '10.00',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'order',
            'subject_id' => $order->getKey(),
            'to_status' => 'awaiting_cooperatives',
        ]);
    }

    public function test_checkout_excludes_every_line_of_a_cooperative_when_any_line_has_insufficient_stock(): void
    {
        $customer = $this->customer();
        $availableCooperative = Cooperative::factory()->active()->create();
        $unavailableCooperative = Cooperative::factory()->active()->create();

        $availableProduct = Product::factory()->forCooperative($availableCooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $unavailableProduct = Product::factory()->forCooperative($unavailableCooperative)->create([
            'price' => '10.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $otherProductFromUnavailableCooperative = Product::factory()->forCooperative($unavailableCooperative)->create([
            'price' => '15.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);

        $this->stock($availableCooperative, 'product', (string) $availableProduct->getKey(), 'u', '5.000');
        $this->stock($unavailableCooperative, 'product', (string) $unavailableProduct->getKey(), 'u', '0.000');
        $this->stock($unavailableCooperative, 'product', (string) $otherProductFromUnavailableCooperative->getKey(), 'u', '5.000');

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-partial-stock-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [
                ['product_id' => (string) $availableProduct->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $unavailableProduct->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $otherProductFromUnavailableCooperative->getKey(), 'quantity' => '1'],
            ],
        ]));

        $this->assertCount(1, $order->cooperativeOrders);
        $this->assertSame([(string) $unavailableCooperative->getKey()], $order->inventory_excluded_cooperative_ids);
        $this->assertSame('20.00', $order->items_subtotal);
        $this->assertSame('40.00', $order->delivery_total);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $availableProduct->getKey()]);
        $this->assertDatabaseMissing('order_items', ['product_id' => $unavailableProduct->getKey()]);
        $this->assertDatabaseMissing('order_items', ['product_id' => $otherProductFromUnavailableCooperative->getKey()]);
    }

    public function test_product_or_commercial_change_does_not_become_an_automatic_partial_checkout(): void
    {
        $customer = $this->customer();
        $availableCooperative = Cooperative::factory()->active()->create();
        $changedCooperative = Cooperative::factory()->active()->create();

        $availableProduct = Product::factory()->forCooperative($availableCooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $inactiveProduct = Product::factory()->forCooperative($changedCooperative)->create([
            'price' => '10.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
            'is_active' => false,
        ]);

        $this->stock($availableCooperative, 'product', (string) $availableProduct->getKey(), 'u', '5.000');
        $this->stock($changedCooperative, 'product', (string) $inactiveProduct->getKey(), 'u', '5.000');

        try {
            app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                'idempotency_key' => 'test-order-creation-invalid-product-01',
                'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                'items' => [
                    [
                        'product_id' => (string) $availableProduct->getKey(),
                        'cooperative_id' => (string) $availableCooperative->getKey(),
                        'quantity' => '1',
                    ],
                    [
                        'product_id' => (string) $inactiveProduct->getKey(),
                        'cooperative_id' => (string) $changedCooperative->getKey(),
                        'quantity' => '1',
                    ],
                ],
            ]));
            $this->fail('An inactive product must block the checkout instead of being silently excluded.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 0);
            $this->assertDatabaseCount('cooperative_orders', 0);
            $this->assertDatabaseCount('order_items', 0);
        }
    }

    public function test_checkout_rejects_amount_above_decimal_storage_limit_before_persistence(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '9999999999.99',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stock($cooperative, 'product', (string) $product->getKey(), 'u', '100.000');

        try {
            app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                'idempotency_key' => 'test-order-total-overflow-01',
                'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                'items' => [[
                    'product_id' => (string) $product->getKey(),
                    'quantity' => '100',
                ]],
            ]));
            $this->fail('A grand total exceeding DECIMAL(14, 2) must be rejected before persistence.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('grand_total', $exception->errors());
            $this->assertDatabaseCount('orders', 0);
            $this->assertDatabaseCount('cooperative_orders', 0);
            $this->assertDatabaseCount('order_items', 0);
        }
    }

    public function test_orders_domain_rejects_any_decimal_requested_item_quantity(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stock($cooperative, 'product', (string) $product->getKey(), 'u', '10.000');

        foreach (['1.0', '1.000', '1.250', 1.0, 1.25] as $index => $quantity) {
            try {
                app(OrderCreationService::class)->previewFromCheckout([
                    'items' => [[
                        'product_id' => (string) $product->getKey(),
                        'quantity' => $quantity,
                    ]],
                ]);
                $this->fail('Decimal quantity inputs must be rejected by the stock preview too.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('orders', 0);
            }

            try {
                app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                    'idempotency_key' => 'test-order-decimal-quantity-'.$index,
                    'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                    'items' => [[
                        'product_id' => (string) $product->getKey(),
                        'quantity' => $quantity,
                    ]],
                ]));
                $this->fail('Decimal quantity inputs must be rejected, including values ending in .0 or .000.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('orders', 0);
            }
        }
    }

    public function test_checkout_uses_variant_override_price_and_rejects_unpriced_products(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '80.00',
            'currency' => 'MAD',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'price' => '92.50',
            'unit_id' => ProductUnit::query()->where('code', 'ml')->value('id'),
        ]);
        $this->stock($cooperative, 'variant', (string) $variant->getKey(), 'u', '10.000');

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-02',
            'delivery_address_snapshot' => ['city' => 'Rabat', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'product_variant_id' => (string) $variant->getKey(),
                'quantity' => '1',
            ]],
        ]));

        $this->assertSame('92.50', $order->cooperativeOrders->first()->items->first()->unit_price);
        $this->assertSame('ml', $order->cooperativeOrders->first()->items->first()->unit);
        $this->assertSame('Millilitre (ml)', $order->cooperativeOrders->first()->items->first()->product_snapshot['unit_label']);

        $unpriced = Product::factory()->forCooperative($cooperative)->create([
            'price' => null,
            'unit_id' => ProductUnit::query()->where('code', 'kg')->value('id'),
        ]);

        $this->expectException(ValidationException::class);

        app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-03',
            'delivery_address_snapshot' => ['city' => 'Rabat', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $unpriced->getKey(),
                'quantity' => '1',
            ]],
        ]));
    }

    public function test_checkout_rechecks_product_activity_and_accepted_commercial_fingerprint(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
            'is_active' => false,
        ]);
        $this->stock($cooperative, 'product', (string) $product->getKey(), 'u', '10.000');

        try {
            app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                'idempotency_key' => 'test-order-inactive-product-01',
                'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                'items' => [[
                    'product_id' => (string) $product->getKey(),
                    'cooperative_id' => (string) $cooperative->getKey(),
                    'accepted_unit_price' => '20.00',
                    'quantity' => '1',
                ]],
            ]));
            $this->fail('An inactive product must not be ordered.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 0);
        }

        $product->forceFill(['is_active' => true])->save();

        try {
            app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                'idempotency_key' => 'test-order-commercial-fingerprint-01',
                'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                'items' => [[
                    'product_id' => (string) $product->getKey(),
                    'cooperative_id' => (string) $cooperative->getKey(),
                    'accepted_unit_price' => '20.00',
                    'accepted_commercial_fingerprint' => str_repeat('0', 64),
                    'quantity' => '1',
                ]],
            ]));
            $this->fail('A changed commercial identity must require renewed acceptance.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 0);
        }
    }

    public function test_checkout_requires_a_variant_when_the_product_has_variants(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => null,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'price' => '22.00',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);

        $this->expectException(ValidationException::class);

        app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-04',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'quantity' => '1',
            ]],
        ]));
    }

    public function test_checkout_rejects_parent_unit_when_a_variant_is_selected(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'kg')->value('id'),
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'price' => '22.00',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);

        $this->expectException(ValidationException::class);

        app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-05',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'product_variant_id' => (string) $variant->getKey(),
                'quantity' => '1',
            ]],
        ]));
    }

    public function test_checkout_rejects_products_without_a_registered_stock_unit(): void
    {
        $customer = $this->customer();
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '15.00',
            'currency' => 'MAD',
            'unit_id' => null,
        ]);

        $this->expectException(ValidationException::class);

        app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-creation-06',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'quantity' => '1',
                'unit' => 'u',
            ]],
        ]));
    }

    /** @param array<string, mixed> $checkout */
    private function withDeliveryQuotes(array $checkout): array
    {
        $productIds = array_values(array_unique(array_map(
            static fn (array $line): string => (string) $line['product_id'],
            $checkout['items'],
        )));
        $cooperativeIds = Product::query()->whereIn('id', $productIds)
            ->pluck('cooperative_id')->map(static fn ($id): string => (string) $id)->unique()->values();

        $checkout['delivery_quotes'] = $cooperativeIds->map(static fn (string $cooperativeId): array => [
            'quote_reference' => (string) Str::ulid(),
            'cooperative_id' => $cooperativeId,
            'amount' => '40.00',
            'currency' => 'MAD',
            'tariff_code' => 'TEST_INITIAL_FLAT',
            'issued_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(30)->toIso8601String(),
        ])->all();

        return $checkout;
    }

    private function stock(Cooperative $cooperative, string $stockableType, string $stockableId, string $unit, string $quantity): void
    {
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => $stockableType,
            'stockable_id' => $stockableId,
            'unit_code' => $unit,
            'quantity_on_hand' => $quantity,
        ]);
    }

    private function cooperativeRecipient(Cooperative $cooperative, string $roleSlug): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        $recipient = User::factory()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $recipient->roles()->attach($role->getKey());

        return $recipient;
    }

    private function customer(): User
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
}
