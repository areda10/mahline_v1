<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Exceptions\OrderFulfillmentBlocked;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use App\Domains\Orders\Services\CooperativeOrderEscalationService;
use App\Domains\Orders\Services\CooperativeOrderResponseService;
use App\Domains\Orders\Services\OrderAvailabilityQueryService;
use App\Domains\Orders\Services\OrderCreationService;
use App\Domains\Orders\Services\OrderStatusAggregationService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Shared\Contracts\OrderSafetyHoldManager;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CooperativeOrderResponseServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        ProductUnit::query()->firstOrCreate(
            ['code' => 'u'],
            [
                'label' => 'Unité / pièce (u)',
                'dimension' => 'count',
                'sort_order' => 50,
                'is_active' => true,
            ],
        );
    }

    public function test_preparation_notification_excludes_inactive_unverified_and_locked_cooperative_users(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $activeUser = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $activeUser->forceFill(['locale' => 'en'])->save();
        $inactiveUser = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
            'status' => UserStatus::Inactive,
        ]);
        $unverifiedUser = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
            'email_verified_at' => null,
        ]);
        $lockedUser = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
            'emergency_locked_at' => now(),
        ]);

        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '35.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-preparation-notification-recipient-filter',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        Notification::fake();
        app(CooperativeOrderResponseService::class)->confirmByCooperative(
            $order->cooperativeOrders()->firstOrFail(),
            $admin,
        );

        Notification::assertSentTo(
            $activeUser,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($activeUser)['title'] === 'Order to prepare'
                && $notification->toDatabase($activeUser)['message'] === 'An order has been confirmed and is awaiting preparation.',
        );
        Notification::assertNotSentTo($inactiveUser, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($unverifiedUser, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($lockedUser, CooperativeOrderWorkflowNotification::class);
    }

    public function test_order_escalations_notify_only_assigned_verified_active_super_admins_and_active_roots(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $assignedAdmin = $this->userWithRole('super_admin');
        $assignedAdmin->forceFill(['locale' => 'en'])->save();
        $unassignedAdmin = $this->userWithRole('super_admin');
        $unverifiedAdmin = $this->userWithRole('super_admin', ['email_verified_at' => null]);
        $lockedAdmin = $this->userWithRole('super_admin', ['emergency_locked_at' => now()]);

        // The assignment table intentionally permits only one super_admin
        // per cooperative, so each recipient-filter scenario needs its own
        // cooperative and overdue suborder.
        foreach ([$assignedAdmin, $unverifiedAdmin, $lockedAdmin] as $index => $admin) {
            $cooperative = Cooperative::factory()->active()->create();
            $admin->cooperatives()->attach($cooperative->getKey());

            $product = Product::factory()->forCooperative($cooperative)->create([
                'price' => '35.00',
                'currency' => 'MAD',
                'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
            ]);
            $this->stockFor($cooperative, $product);

            $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
                'idempotency_key' => 'test-order-escalation-notification-recipient-filter-'.$index,
                'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
                'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
            ]));

            $order->cooperativeOrders()->firstOrFail()->forceFill([
                'created_at' => now()->subHours(25),
                'response_deadline_at' => now()->subHours(13),
            ])->save();
        }

        $root = $this->userWithRole('super_admin_root');
        $root->forceFill(['locale' => 'en'])->save();
        $unverifiedRoot = $this->userWithRole('super_admin_root', ['email_verified_at' => null]);
        $lockedRoot = $this->userWithRole('super_admin_root', ['emergency_locked_at' => now()]);

        app(CooperativeOrderEscalationService::class)->escalateOverdue();

        Notification::assertSentTo(
            $assignedAdmin,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($assignedAdmin)['event'] === 'order.cooperative_response_overdue'
                && $notification->toDatabase($assignedAdmin)['title'] === 'Cooperative response overdue'
                && str_contains($notification->toDatabase($assignedAdmin)['message'], 'The cooperative did not respond')
                && $notification->toDatabase($assignedAdmin)['url'] === route('backoffice.orders.cooperative.show', $notification->toDatabase($assignedAdmin)['cooperative_order_id']),
        );
        Notification::assertNotSentTo($unassignedAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($unverifiedAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($lockedAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertSentTo(
            $root,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($root)['event'] === 'order.cooperative_response_escalated_to_root'
                && $notification->toDatabase($root)['title'] === 'Root intervention required'
                && str_contains($notification->toDatabase($root)['message'], 'No decision was recorded')
                && $notification->toDatabase($root)['url'] === route('root.backoffice.orders.cooperative.show', $notification->toDatabase($root)['cooperative_order_id']),
        );
        Notification::assertNotSentTo($unverifiedRoot, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($lockedRoot, CooperativeOrderWorkflowNotification::class);
    }

    public function test_escalations_are_retried_when_no_eligible_admin_exists_on_the_first_attempt(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $assignedAdmin = $this->userWithRole('super_admin', ['emergency_locked_at' => now()]);
        $root = $this->userWithRole('super_admin_root', ['emergency_locked_at' => now()]);
        $cooperative = Cooperative::factory()->active()->create();
        $assignedAdmin->cooperatives()->attach($cooperative->getKey());

        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '35.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-order-escalation-retry-no-recipient',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        app(CooperativeOrderEscalationService::class)->escalateOverdue();

        $this->assertNull($suborder->fresh()->super_admin_notified_at);
        $this->assertNull($suborder->fresh()->root_escalated_at);
        $this->assertDatabaseMissing('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'reason' => 'Délai de réponse de la coopérative dépassé : notification du super_admin affecté.',
        ]);

        $assignedAdmin->forceFill(['emergency_locked_at' => null])->save();
        $root->forceFill(['emergency_locked_at' => null])->save();

        app(CooperativeOrderEscalationService::class)->escalateOverdue();

        $this->assertNotNull($suborder->fresh()->super_admin_notified_at);
        $this->assertNotNull($suborder->fresh()->root_escalated_at);
        Notification::assertSentTo(
            $assignedAdmin,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($assignedAdmin)['event'] === 'order.cooperative_response_overdue',
        );
        Notification::assertSentTo(
            $root,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($root)['event'] === 'order.cooperative_response_escalated_to_root'
                && $notification->toDatabase($root)['url'] === route('root.backoffice.orders.cooperative.show', $notification->toDatabase($root)['cooperative_order_id']),
        );
    }

    public function test_cooperative_admin_can_confirm_own_suborder_and_global_status_is_recalculated(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '35.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $suborder = $order->cooperativeOrders->firstOrFail();
        $this->assertTrue($admin->hasRole('cooperative_admin'));
        $this->assertSame((string) $cooperative->getKey(), (string) $admin->cooperative_id);
        $this->assertSame((string) $cooperative->getKey(), (string) $suborder->cooperative_id);
        $updated = app(CooperativeOrderResponseService::class)
            ->confirmByCooperative($suborder, $admin);

        $this->assertSame(CooperativeOrderStatus::CONFIRMED, $updated->status);
        $this->assertSame(OrderStatus::CONFIRMED, $order->fresh()->status);
        $this->assertNotNull($updated->confirmed_at);
        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'active',
            'expires_at' => null,
        ]);
        $stock = InventoryStock::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('stockable_id', $product->getKey())
            ->firstOrFail();
        $this->assertSame('10.000', $stock->quantity_on_hand);
        $this->assertSame('1.000', $stock->quantity_reserved);
        $availability = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );
        $this->assertTrue($availability['suborders'][0]['available']);
    }

    public function test_confirmation_fails_atomically_when_stock_is_insufficient(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $stock = InventoryStock::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('stockable_id', $product->getKey())
            ->firstOrFail();

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-insufficient-stock-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));
        $suborder = $order->cooperativeOrders->firstOrFail();
        // Inventory stock is counted in whole physical pieces. Zero pieces
        // is sufficient to exercise the insufficient-stock confirmation path.
        $stock->quantity_on_hand = '0.000';
        $stock->save();

        try {
            app(CooperativeOrderResponseService::class)->confirmByCooperative($suborder, $admin);
            $this->fail('The cooperative must not confirm a suborder with insufficient stock.');
        } catch (ValidationException) {
            $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $suborder->fresh()->status);
            $this->assertDatabaseCount('inventory_reservations', 0);
            $this->assertSame('0.000', $stock->fresh()->quantity_reserved);
        }
    }

    public function test_separate_orders_cannot_over_reserve_the_same_stock_at_confirmation(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $firstOrder = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-reservation-race-first-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '7']],
        ]));
        $secondOrder = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-reservation-race-second-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '7']],
        ]));

        // Checkout is intentionally non-reserving; the first cooperative confirmation
        // acquires the stock row lock and reserves its quantity.
        $this->assertDatabaseCount('inventory_reservations', 0);
        $firstSuborder = $firstOrder->cooperativeOrders->firstOrFail();
        $secondSuborder = $secondOrder->cooperativeOrders->firstOrFail();

        app(CooperativeOrderResponseService::class)->confirmByCooperative($firstSuborder, $admin);

        try {
            app(CooperativeOrderResponseService::class)->confirmByCooperative($secondSuborder, $admin);
            $this->fail('The second confirmation must not reserve stock already reserved by the first.');
        } catch (ValidationException) {
            $this->assertSame(CooperativeOrderStatus::CONFIRMED, $firstSuborder->fresh()->status);
            $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $secondSuborder->fresh()->status);
            $this->assertDatabaseCount('inventory_reservations', 1);
            $this->assertSame('7.000', InventoryStock::query()
                ->where('cooperative_id', $cooperative->getKey())
                ->where('stockable_id', $product->getKey())
                ->value('quantity_reserved'));
        }
    }

    public function test_multi_cooperative_order_becomes_confirmed_only_after_every_suborder_is_confirmed(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $adminA = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperativeA->getKey(),
        ]);
        $adminB = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperativeB->getKey(),
        ]);
        $productA = Product::factory()->forCooperative($cooperativeA)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '25.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperativeA, $productA);
        $this->stockFor($cooperativeB, $productB);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-multi-coop-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [
                ['product_id' => (string) $productA->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $productB->getKey(), 'quantity' => '1'],
            ],
        ]));

        $suborders = $order->cooperativeOrders()->orderBy('cooperative_id')->get();
        $this->assertCount(2, $suborders);

        app(CooperativeOrderResponseService::class)->confirmByCooperative(
            $suborders->firstWhere('cooperative_id', (string) $cooperativeA->getKey()),
            $adminA,
        );
        $this->assertSame(OrderStatus::PARTIALLY_CONFIRMED, $order->fresh()->status);

        app(CooperativeOrderResponseService::class)->confirmByCooperative(
            $suborders->firstWhere('cooperative_id', (string) $cooperativeB->getKey()),
            $adminB,
        );
        $this->assertSame(OrderStatus::CONFIRMED, $order->fresh()->status);
    }

    public function test_cooperative_admin_cannot_decide_for_another_cooperative(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $adminA = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperativeA->getKey(),
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperativeB, $productB);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-02',
            'delivery_address_snapshot' => ['city' => 'Rabat', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $productB->getKey(), 'quantity' => '1']],
        ]));

        $this->expectException(AuthorizationException::class);

        app(CooperativeOrderResponseService::class)
            ->confirmByCooperative($order->cooperativeOrders->firstOrFail(), $adminA);
    }

    public function test_root_substitution_requires_reason(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-03',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $suborder = $order->cooperativeOrders->firstOrFail();

        $this->expectException(ValidationException::class);
        app(CooperativeOrderResponseService::class)
            ->decideOnBehalf($suborder, $root, true, '   ');
    }

    public function test_root_can_record_a_reasoned_administrative_decision(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-04',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        $updated = app(CooperativeOrderResponseService::class)
            ->decideOnBehalf($suborder, $root, false, 'Absence de réponse coopérative');

        $this->assertSame(CooperativeOrderStatus::REFUSED, $updated->status);
        $this->assertSame((string) $root->getKey(), (string) $updated->substituted_by_admin_id);
        $this->assertSame('Absence de réponse coopérative', $updated->substitution_reason);
        $this->assertSame(OrderStatus::REFUSED, $order->fresh()->status);
    }

    public function test_assigned_super_admin_can_substitute_cooperative_after_12_hours_with_a_reason(): void
    {
        $customer = $this->userWithRole('customer');
        $superAdmin = $this->userWithRole('super_admin');
        $cooperative = Cooperative::factory()->active()->create();
        $superAdmin->cooperatives()->attach($cooperative->getKey());
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-super-admin-h12',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(13),
            'response_deadline_at' => now()->subHour(),
        ])->save();

        $updated = app(CooperativeOrderResponseService::class)
            ->decideOnBehalf($suborder, $superAdmin, false, 'Absence de réponse après relance');

        $this->assertSame(CooperativeOrderStatus::REFUSED, $updated->status);
        $this->assertSame((string) $superAdmin->getKey(), (string) $updated->substituted_by_admin_id);
        $this->assertSame('Absence de réponse après relance', $updated->substitution_reason);
    }

    public function test_assigned_super_admin_cannot_substitute_before_the_12_hour_deadline(): void
    {
        $customer = $this->userWithRole('customer');
        $superAdmin = $this->userWithRole('super_admin');
        $cooperative = Cooperative::factory()->active()->create();
        $superAdmin->cooperatives()->attach($cooperative->getKey());
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-super-admin-before-h12',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $this->expectException(ValidationException::class);
        app(CooperativeOrderResponseService::class)
            ->decideOnBehalf($order->cooperativeOrders->firstOrFail(), $superAdmin, true, 'Intervention anticipée');
    }

    public function test_root_can_extend_cooperative_response_deadline_by_at_most_24_hours(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);
        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-response-05',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]));

        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill(['response_deadline_at' => now()->addHour()])->save();
        $newDeadline = now()->addHours(3);
        $updated = app(CooperativeOrderResponseService::class)
            ->extendResponseDeadline($suborder, $root, $newDeadline, 'Délai supplémentaire accordé');

        $this->assertEquals($newDeadline->timestamp, $updated->response_deadline_at->timestamp);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'to_status' => CooperativeOrderStatus::AWAITING_COOPERATIVE->value,
        ]);
    }

    public function test_safety_hold_blocks_fulfillment_and_cancellation_restores_stock(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $customer = $this->userWithRole('customer');
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-safety-cancel-01',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'quantity' => '1',
            ]],
        ]));
        $suborder = $order->cooperativeOrders->firstOrFail();

        app(CooperativeOrderResponseService::class)->confirmByCooperative($suborder, $admin);

        $stock = InventoryStock::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('stockable_id', $product->getKey())
            ->firstOrFail();
        $this->assertSame('10.000', $stock->quantity_on_hand);
        $this->assertSame('1.000', $stock->quantity_reserved);

        $holdId = app(OrderSafetyHoldManager::class)->raiseHold(
            (string) $suborder->getKey(),
            'test_security_report',
            (string) Str::ulid(),
            'Risque de sécurité à examiner.',
        );

        $this->expectException(OrderFulfillmentBlocked::class);
        app(OrderSafetyHoldManager::class)->assertCanShip((string) $suborder->getKey());
    }

    public function test_safety_hold_can_cancel_confirmed_unshipped_suborder_and_release_reservation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $customer = $this->userWithRole('customer');
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-safety-cancel-02',
            'delivery_address_snapshot' => ['city' => 'Fès', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'quantity' => '1',
            ]],
        ]));
        $suborder = $order->cooperativeOrders->firstOrFail();
        app(CooperativeOrderResponseService::class)->confirmByCooperative($suborder, $admin);

        $holdId = app(OrderSafetyHoldManager::class)->raiseHold(
            (string) $suborder->getKey(),
            'test_security_report',
            (string) Str::ulid(),
            'Risque confirmé.',
        );

        app(OrderSafetyHoldManager::class)->resolveHold(
            $holdId,
            'cancel',
            'Annulation de sécurité après examen.',
            (string) $admin->getKey(),
        );

        $suborder->refresh();
        $order->refresh();
        $stock = InventoryStock::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('stockable_id', $product->getKey())
            ->firstOrFail();

        $this->assertSame(CooperativeOrderStatus::CANCELLED, $suborder->status);
        $this->assertSame(OrderStatus::CANCELLED, $order->status);
        $this->assertSame('10.000', $stock->quantity_on_hand);
        $this->assertSame('0.000', $stock->quantity_reserved);
    }

    public function test_mono_cooperative_order_exposes_global_and_line_availability_indicators(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $customer = $this->userWithRole('customer');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperative, $product);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-availability-mono-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [[
                'product_id' => (string) $product->getKey(),
                'quantity' => '2',
            ]],
        ]));

        $availability = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );

        $this->assertFalse($availability['is_multi_cooperative']);
        $this->assertTrue($availability['global_available']);
        $this->assertCount(1, $availability['suborders'][0]['lines']);
        $this->assertTrue($availability['suborders'][0]['lines'][0]['available']);

        $suborder = $order->cooperativeOrders->firstOrFail();
        $stock = InventoryStock::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('stockable_id', $product->getKey())
            ->firstOrFail();
        $stock->quantity_on_hand = '0.000';
        $stock->save();

        $released = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );

        $this->assertFalse($released['global_available']);
        $this->assertFalse($released['suborders'][0]['lines'][0]['available']);
    }

    public function test_multi_cooperative_order_has_suborder_indicators_without_global_or_line_indicators(): void
    {
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $customer = $this->userWithRole('customer');
        $adminA = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperativeA->getKey(),
        ]);
        $productA = Product::factory()->forCooperative($cooperativeA)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '25.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperativeA, $productA);
        $this->stockFor($cooperativeB, $productB);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-availability-multi-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [
                ['product_id' => (string) $productA->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $productB->getKey(), 'quantity' => '1'],
            ],
        ]));

        $availability = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );

        $this->assertTrue($availability['is_multi_cooperative']);
        $this->assertNull($availability['global_available']);
        $this->assertCount(2, $availability['suborders']);
        $this->assertSame([[], []], array_column($availability['suborders'], 'lines'));
        $this->assertTrue($availability['suborders'][0]['available']);
        $this->assertTrue($availability['suborders'][1]['available']);

        $stockA = InventoryStock::query()
            ->where('cooperative_id', $cooperativeA->getKey())
            ->where('stockable_id', $productA->getKey())
            ->firstOrFail();
        $stockA->quantity_on_hand = '0.000';
        $stockA->save();

        $afterRelease = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );
        $byCooperative = collect($afterRelease['suborders'])->keyBy('cooperative_id');
        $this->assertFalse($byCooperative[(string) $cooperativeA->getKey()]['available']);
        $this->assertTrue($byCooperative[(string) $cooperativeB->getKey()]['available']);

        $adminView = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $adminA->getKey(),
        );
        $this->assertTrue($adminView['is_multi_cooperative']);
        $this->assertNull($adminView['global_available']);
        $this->assertCount(1, $adminView['suborders']);
        $this->assertSame((string) $cooperativeA->getKey(), $adminView['suborders'][0]['cooperative_id']);
    }

    public function test_multi_cooperative_checkout_with_exclusion_keeps_suborder_indicator_mode(): void
    {
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $customer = $this->userWithRole('customer');
        $productA = Product::factory()->forCooperative($cooperativeA)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '25.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperativeA, $productA);

        $checkout = [
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [
                ['product_id' => (string) $productA->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $productB->getKey(), 'quantity' => '1'],
            ],
        ];
        $checkout = $this->withDeliveryQuotes($checkout);
        $preview = app(OrderCreationService::class)->previewFromCheckout($checkout);
        $order = app(OrderCreationService::class)->createFromCheckout(
            $customer,
            $checkout,
            'test-availability-partial-01',
            $preview->fingerprint,
        );

        $this->assertCount(1, $order->cooperativeOrders);
        $this->assertSame([(string) $cooperativeB->getKey()], $order->inventory_excluded_cooperative_ids);

        $availability = app(OrderAvailabilityQueryService::class)->forOrder(
            (string) $order->getKey(),
            (string) $customer->getKey(),
        );

        $this->assertTrue($availability['is_multi_cooperative']);
        $this->assertNull($availability['global_available']);
        $this->assertCount(1, $availability['suborders']);
        $this->assertSame([], $availability['suborders'][0]['lines']);
        $this->assertTrue($availability['suborders'][0]['available']);
    }

    public function test_global_order_status_tracks_preparation_shipment_and_delivery_progress(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $productA = Product::factory()->forCooperative($cooperativeA)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $productB = Product::factory()->forCooperative($cooperativeB)->create([
            'price' => '25.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        $this->stockFor($cooperativeA, $productA);
        $this->stockFor($cooperativeB, $productB);

        $order = app(OrderCreationService::class)->createFromCheckout($customer, $this->withDeliveryQuotes([
            'idempotency_key' => 'test-status-aggregation-fulfillment-01',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'items' => [
                ['product_id' => (string) $productA->getKey(), 'quantity' => '1'],
                ['product_id' => (string) $productB->getKey(), 'quantity' => '1'],
            ],
        ]));

        $suborders = $order->cooperativeOrders()->orderBy('cooperative_id')->get();
        $first = $suborders[0];
        $second = $suborders[1];

        $first->forceFill(['status' => CooperativeOrderStatus::PREPARING])->save();
        $second->forceFill(['status' => CooperativeOrderStatus::CONFIRMED])->save();
        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Test agrégation préparation.');
        $this->assertSame(OrderStatus::PREPARING, $order->fresh()->status);

        $first->forceFill(['status' => CooperativeOrderStatus::SHIPPED])->save();
        $second->forceFill(['status' => CooperativeOrderStatus::READY_FOR_SHIPMENT])->save();
        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Test agrégation expédition partielle.');
        $this->assertSame(OrderStatus::PARTIALLY_SHIPPED, $order->fresh()->status);

        $second->forceFill(['status' => CooperativeOrderStatus::SHIPPED])->save();
        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Test agrégation expédition complète.');
        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);

        $first->forceFill(['status' => CooperativeOrderStatus::DELIVERED])->save();
        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Test livraison partielle.');
        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);

        $second->forceFill(['status' => CooperativeOrderStatus::DELIVERED])->save();
        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Test livraison complète.');
        $this->assertSame(OrderStatus::COMPLETED, $order->fresh()->status);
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

    private function stockFor(Cooperative $cooperative, Product $product): void
    {
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '10.000',
        ]);
    }

    private function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => $roleSlug, 'is_active' => true],
        );

        $user = User::factory()->create(array_merge([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ], $attributes));
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
