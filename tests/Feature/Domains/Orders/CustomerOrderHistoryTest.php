<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Customer\Http\Middleware\EnsureCustomerAccount;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use App\Domains\Orders\Notifications\CustomerOrderCancelledNotification;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use App\Domains\Orders\Notifications\OrderPreparationStartedNotification;
use App\Domains\Orders\Notifications\OrderReadyForShipmentNotification;
use App\Domains\Orders\Services\OrderStatusAggregationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->withoutMiddleware([
            EnsureActiveAuthenticationSession::class,
            EnsureCustomerAccount::class,
        ]);
    }

    public function test_customer_can_list_only_their_orders_and_filter_by_status_and_reference(): void
    {
        $customer = $this->customer();
        $otherCustomer = $this->customer();
        $visible = $this->order($customer, OrderStatus::CONFIRMED, 'MH-CLIENT-001');
        $this->order($customer, OrderStatus::CANCELLED, 'MH-CLIENT-002');
        $this->order($otherCustomer, OrderStatus::CONFIRMED, 'MH-PRIVATE-999');

        $this->actingAs($customer)
            ->get(route('customer.orders.index', ['q' => 'MH-CLIENT-001', 'status' => 'confirmed']))
            ->assertOk()
            ->assertSee($visible->reference)
            ->assertDontSee('MH-CLIENT-002')
            ->assertDontSee('MH-PRIVATE-999');
    }

    public function test_customer_can_view_order_details_and_status_timeline(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-DETAIL-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $item = $suborder->items()->firstOrFail();
        $item->forceFill([
            'product_snapshot' => [
                'product_name' => 'Article de test',
                'variant_label' => 'Format 500 g',
                'unit_label' => 'Unité',
            ],
        ])->save();

        OrderStatusHistory::query()->create([
            'subject_type' => 'order',
            'subject_id' => (string) $order->getKey(),
            'from_status' => OrderStatus::AWAITING_COOPERATIVES->value,
            'to_status' => OrderStatus::CONFIRMED->value,
            'actor_id' => (string) $customer->getKey(),
            'actor_role' => 'customer',
            'reason' => 'Commande confirmée',
            'metadata' => null,
            'occurred_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('MH-DETAIL-001')
            ->assertSee('Confirmée')
            ->assertSee('Étape actuelle : Confirmée')
            ->assertSee('Article de test')
            ->assertSee('Format 500 g')
            ->assertSee('Avenue Hassan II')
            ->assertSee('Maroc')
            ->assertDontSee('01HADDRESSULID00000000000000')
            ->assertDontSee('01HCOUNTRYULID0000000000000')
            ->assertDontSee('33.5731000')
            ->assertSee($suborder->reference);
    }

    public function test_order_detail_labels_follow_the_customer_locale(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['locale' => 'en'])->save();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-DETAIL-EN-001');

        app()->setLocale('en');

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Reference')
            ->assertSee('Cooperative total')
            ->assertDontSee('Total de cette coopérative');
    }

    public function test_ready_for_shipment_notification_targets_the_exact_cooperative_suborder(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-NOTIFY-READY-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $suborder->load('cooperative');

        $notification = new OrderReadyForShipmentNotification($suborder);
        $data = $notification->toDatabase($customer);

        $this->assertSame((string) $order->getKey(), $data['order_id']);
        $this->assertSame((string) $suborder->getKey(), $data['cooperative_order_id']);
        $this->assertSame(route('customer.orders.show', $order, absolute: false).'#cooperative-order-'.$suborder->getKey(), $data['url']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('id="cooperative-order-'.$suborder->getKey().'"', false);
    }

    public function test_preparation_started_notification_targets_the_exact_cooperative_suborder(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-NOTIFY-PREPARING-EXACT-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $suborder->load(['cooperative', 'order']);

        $notification = new OrderPreparationStartedNotification($suborder);
        $data = $notification->toDatabase($customer);

        $this->assertSame('order.preparation_started', $data['event']);
        $this->assertSame((string) $order->getKey(), $data['order_id']);
        $this->assertSame((string) $suborder->getKey(), $data['cooperative_order_id']);
        $this->assertStringContainsString($suborder->reference, $data['message']);
        $this->assertSame(
            route('customer.orders.show', $order, absolute: false).'#cooperative-order-'.$suborder->getKey(),
            $data['url'],
        );
    }

    public function test_customer_history_is_isolated_per_order_even_for_the_same_cooperative(): void
    {
        $customer = $this->customer();
        $firstOrder = $this->order($customer, OrderStatus::CONFIRMED, 'MH-ISOLATED-001');
        $secondOrder = $this->order($customer, OrderStatus::CONFIRMED, 'MH-ISOLATED-002');

        $firstSuborder = $firstOrder->cooperativeOrders()->firstOrFail();
        $secondSuborder = $secondOrder->cooperativeOrders()->firstOrFail();

        // Both purchases come from the same cooperative, but each keeps its
        // own suborder and status history.
        $firstSuborder->forceFill(['status' => CooperativeOrderStatus::PREPARING])->save();
        $secondSuborder->forceFill(['status' => CooperativeOrderStatus::READY_FOR_SHIPMENT])->save();
        $secondSuborder->forceFill([
            'cooperative_id' => $firstSuborder->cooperative_id,
        ])->save();

        OrderStatusHistory::query()->create([
            'subject_type' => 'cooperative_order',
            'subject_id' => (string) $firstSuborder->getKey(),
            'from_status' => CooperativeOrderStatus::CONFIRMED->value,
            'to_status' => CooperativeOrderStatus::PREPARING->value,
            'actor_id' => (string) $customer->getKey(),
            'actor_role' => 'user',
            'reason' => 'Historique propre à la première commande.',
            'metadata' => null,
            'occurred_at' => now()->subMinute(),
        ]);

        OrderStatusHistory::query()->create([
            'subject_type' => 'cooperative_order',
            'subject_id' => (string) $secondSuborder->getKey(),
            'from_status' => CooperativeOrderStatus::CONFIRMED->value,
            'to_status' => CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
            'actor_id' => (string) $customer->getKey(),
            'actor_role' => 'user',
            'reason' => 'Historique propre à la deuxième commande.',
            'metadata' => null,
            'occurred_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $firstOrder))
            ->assertOk()
            ->assertSee('Étape actuelle : En préparation')
            ->assertDontSee('Étape actuelle : Prête à expédier')
            ->assertDontSee($secondOrder->reference);

        $this->get(route('customer.orders.show', $secondOrder))
            ->assertOk()
            ->assertSee('Étape actuelle : Prête à expédier')
            ->assertDontSee('Étape actuelle : En préparation')
            ->assertDontSee($firstOrder->reference);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customer = $this->customer();
        $owner = $this->customer();
        $order = $this->order($owner, OrderStatus::CONFIRMED, 'MH-PRIVATE-001');

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertNotFound();
    }

    public function test_customer_can_cancel_only_a_pending_cooperative_suborder_and_totals_are_recalculated(): void
    {
        Notification::fake();

        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::AWAITING_COOPERATIVES, 'MH-CANCEL-PARTIAL-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $adminRole = Role::query()->where('slug', 'cooperative_admin')->firstOrFail();
        $activeAdmin = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $suborder->cooperative_id,
        ]);
        $activeAdmin->roles()->attach($adminRole->getKey());
        $inactiveAdmin = User::factory()->create([
            'status' => UserStatus::Inactive,
            'email_verified_at' => now(),
            'cooperative_id' => $suborder->cooperative_id,
        ]);
        $inactiveAdmin->roles()->attach($adminRole->getKey());
        $unverifiedAdmin = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => null,
            'cooperative_id' => $suborder->cooperative_id,
        ]);
        $unverifiedAdmin->roles()->attach($adminRole->getKey());
        $lockedAdmin = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'emergency_locked_at' => now(),
            'cooperative_id' => $suborder->cooperative_id,
        ]);
        $lockedAdmin->roles()->attach($adminRole->getKey());
        $suborder->forceFill([
            'status' => CooperativeOrderStatus::AWAITING_COOPERATIVE,
            'items_subtotal' => '25.00',
            'delivery_fee' => '5.00',
            'grand_total' => '30.00',
        ])->save();

        $remainingCooperative = Cooperative::factory()->active()->create();
        CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $remainingCooperative->getKey(),
            'reference' => 'MH-CANCEL-PARTIAL-001-C2',
            'status' => CooperativeOrderStatus::AWAITING_COOPERATIVE,
            'items_subtotal' => '15.00',
            'delivery_fee' => '8.00',
            'grand_total' => '23.00',
            'response_deadline_at' => now()->addHours(12),
        ]);

        $order->forceFill([
            'items_subtotal' => '40.00',
            'delivery_total' => '13.00',
            'grand_total' => '53.00',
        ])->save();

        $this->actingAs($customer)
            ->from(route('customer.orders.show', $order))
            ->post(route('customer.orders.cooperative-orders.cancel', [$order, $suborder]), [
                'reason' => 'Je souhaite annuler cette coopérative.',
            ])
            ->assertRedirect(route('customer.orders.show', $order));

        $this->assertSame(CooperativeOrderStatus::CANCELLED, $suborder->fresh()->status);
        $this->assertSame(OrderItemStatus::CANCELLED, $suborder->items()->firstOrFail()->fresh()->status);
        $this->assertSame(OrderStatus::PARTIALLY_CANCELLED, $order->fresh()->status);
        $this->assertSame('15.00', $order->fresh()->items_subtotal);
        $this->assertSame('8.00', $order->fresh()->delivery_total);
        $this->assertSame('23.00', $order->fresh()->grand_total);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'actor_id' => $customer->getKey(),
            'reason' => 'Je souhaite annuler cette coopérative.',
        ]);
        Notification::assertSentTo($activeAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($inactiveAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($unverifiedAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertNotSentTo($lockedAdmin, CooperativeOrderWorkflowNotification::class);
        $this->assertDatabaseCount('customer_order_notification_outbox', 2);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.customer_cancelled',
            'reason' => 'Je souhaite annuler cette coopérative.',
            'channel' => 'database',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.customer_cancelled',
            'channel' => 'mail',
            'status' => 'pending',
        ]);
    }

    public function test_shipped_and_delivered_lifecycle_notifications_target_the_exact_suborder(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-NOTIFY-DELIVERY-EXACT-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();

        $notification = new CustomerOrderLifecycleNotification(
            $order,
            'order.shipped',
            'Votre commande est prise en charge',
            'Le transporteur a récupéré votre sous-commande.',
            $suborder,
        );
        $data = $notification->toDatabase($customer);

        $this->assertSame((string) $suborder->getKey(), $data['cooperative_order_id']);
        $this->assertSame($suborder->reference, $data['cooperative_order_reference']);
        $this->assertSame(
            route('customer.orders.show', $order, absolute: false).'#cooperative-order-'.$suborder->getKey(),
            $data['url'],
        );
        $this->assertStringContainsString($suborder->reference, $data['message']);
    }

    public function test_customer_is_notified_once_when_order_becomes_confirmed(): void
    {
        Notification::fake();

        $customer = $this->customer();
        $otherCustomer = $this->customer();
        $order = $this->order($customer, OrderStatus::AWAITING_COOPERATIVES, 'MH-NOTIFY-CONFIRMED-001');

        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'Toutes les coopératives ont confirmé.');
        app(OrderStatusAggregationService::class)->refresh($order->fresh(), $customer, 'Nouvel appel idempotent.');

        $this->assertDatabaseCount('customer_order_notification_outbox', 2);
        $this->assertSame(2, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $customer->getKey())
            ->where('order_id', (string) $order->getKey())
            ->where('event', 'order.confirmed')
            ->where('status', 'pending')
            ->count());
        $this->assertSame(0, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $otherCustomer->getKey())
            ->count());
    }

    public function test_global_preparation_aggregation_does_not_emit_a_duplicate_parent_notification(): void
    {
        Notification::fake();

        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-NOTIFY-PREPARING-001');
        $order->cooperativeOrders()->firstOrFail()->forceFill([
            'status' => CooperativeOrderStatus::PREPARING,
        ])->save();

        app(OrderStatusAggregationService::class)->refresh($order, $customer, 'La préparation commence.');

        Notification::assertNotSentTo($customer, CustomerOrderLifecycleNotification::class);
    }

    public function test_customer_cannot_cancel_a_suborder_after_cooperative_confirmation(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::CONFIRMED, 'MH-CANCEL-BLOCKED-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();

        $this->actingAs($customer)
            ->from(route('customer.orders.show', $order))
            ->post(route('customer.orders.cooperative-orders.cancel', [$order, $suborder]), [
                'reason' => 'Je souhaite annuler.',
            ])
            ->assertSessionHasErrors('cooperative_order');

        $this->assertSame(CooperativeOrderStatus::CONFIRMED, $suborder->fresh()->status);
    }

    public function test_customer_cannot_cancel_another_customers_suborder(): void
    {
        $customer = $this->customer();
        $owner = $this->customer();
        $order = $this->order($owner, OrderStatus::AWAITING_COOPERATIVES, 'MH-CANCEL-PRIVATE-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $suborder->forceFill(['status' => CooperativeOrderStatus::AWAITING_COOPERATIVE])->save();

        $this->actingAs($customer)
            ->post(route('customer.orders.cooperative-orders.cancel', [$order, $suborder]), [
                'reason' => 'Tentative non autorisée.',
            ])
            ->assertNotFound();

        $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $suborder->fresh()->status);
    }

    public function test_customer_cancellation_requires_a_reason(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, OrderStatus::AWAITING_COOPERATIVES, 'MH-CANCEL-REASON-001');
        $suborder = $order->cooperativeOrders()->firstOrFail();
        $suborder->forceFill(['status' => CooperativeOrderStatus::AWAITING_COOPERATIVE])->save();

        $this->actingAs($customer)
            ->from(route('customer.orders.show', $order))
            ->post(route('customer.orders.cooperative-orders.cancel', [$order, $suborder]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $suborder->fresh()->status);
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

    private function order(User $customer, OrderStatus $status, string $reference): Order
    {
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => $reference,
            'status' => $status,
            'currency' => 'MAD',
            'items_subtotal' => '25.00',
            'delivery_total' => '0.00',
            'grand_total' => '25.00',
            'delivery_address_snapshot' => [
                'address_id' => '01HADDRESSULID00000000000000',
                'number' => '12',
                'street' => 'Avenue Hassan II',
                'city' => 'Casablanca',
                'country_id' => '01HCOUNTRYULID0000000000000',
                'country_name' => 'Maroc',
                'latitude' => '33.5731000',
                'longitude' => '-7.5898000',
            ],
            'placed_at' => now(),
        ]);

        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => $reference.'-C1',
            'status' => CooperativeOrderStatus::CONFIRMED,
            'items_subtotal' => '25.00',
            'delivery_fee' => '0.00',
            'grand_total' => '25.00',
            'response_deadline_at' => now()->addHours(12),
        ]);

        OrderItem::query()->create([
            'cooperative_order_id' => (string) $suborder->getKey(),
            'product_id' => null,
            'product_variant_id' => null,
            'product_snapshot' => [
                'product_name' => 'Article de test',
                'variant_label' => null,
                'unit_label' => 'Unité',
            ],
            'quantity' => '1',
            'unit' => 'u',
            'unit_price' => '25.00',
            'tax_rate' => '0.000',
            'tax_amount' => '0.00',
            'line_subtotal' => '25.00',
            'line_total' => '25.00',
            'status' => OrderItemStatus::ACTIVE,
        ]);

        return $order;
    }
}
