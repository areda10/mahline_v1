<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Listeners\CreateDeliveryMission;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use App\Domains\Orders\Services\CooperativeOrderEscalationService;
use App\Domains\Orders\Services\CooperativeOrderResponseService;
use App\Domains\Orders\Services\CustomerOrderCancellationService;
use App\Domains\Orders\Services\OrderCreationService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CooperativeOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([EnsureActiveAuthenticationSession::class]);
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        ProductUnit::query()->firstOrCreate(
            ['code' => 'u'],
            ['label' => 'Unité / pièce (u)', 'dimension' => 'count', 'sort_order' => 50, 'is_active' => true],
        );
    }

    public function test_customer_cancellation_dispatches_cod_finalization_event_after_commit(): void
    {
        Notification::fake();
        Event::fake([CooperativeOrderCancelled::class]);

        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'CUSTOMER-CANCEL-COD-EVENT-001');
        $suborder = $order->cooperativeOrders->firstOrFail();

        $cancelled = app(CustomerOrderCancellationService::class)->cancel(
            $suborder,
            $customer,
            'Annulation demandée par le client.',
        );

        $this->assertSame(CooperativeOrderStatus::CANCELLED, $cancelled->status);

        // The cancelled suborder remains readable for Finance, but no longer
        // contributes to the expected COD completion count.
        $details = app(OrderDeliveryDetailsReader::class)->forSuborders([(string) $suborder->getKey()]);
        $this->assertArrayHasKey((string) $suborder->getKey(), $details);
        $this->assertSame(0, $details[(string) $suborder->getKey()]->cooperativeOrderCount);

        Event::assertDispatched(
            CooperativeOrderCancelled::class,
            static fn (CooperativeOrderCancelled $event): bool => $event->cooperativeOrderId === (string) $suborder->getKey()
                && $event->actorUserId === (string) $customer->getKey()
                && $event->reason === 'Annulation demandée par le client.',
        );
    }

    public function test_cooperative_admin_sees_only_own_suborders_and_cannot_open_another_cooperative_suborder(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $adminA = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperativeA->getKey()]);
        $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperativeB->getKey()]);
        $orderA = $this->makeOrder($customer, $cooperativeA, 'INBOX-OWN-001');
        $orderB = $this->makeOrder($customer, $cooperativeB, 'INBOX-OTHER-001');
        $suborderA = $orderA->cooperativeOrders->firstOrFail();
        $suborderB = $orderB->cooperativeOrders->firstOrFail();

        $this->actingAs($adminA)
            ->get(route('backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee($suborderA->reference)
            ->assertDontSee($suborderB->reference);

        $this->actingAs($adminA)
            ->get(route('backoffice.orders.cooperative.show', $suborderB))
            ->assertNotFound();

        $this->assertSame((string) $cooperativeA->getKey(), (string) $suborderA->cooperative_id);
    }

    public function test_cooperative_order_list_renders_the_translated_fallback_for_a_missing_deadline(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperative->getKey()]);
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-NO-DEADLINE-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill(['response_deadline_at' => null])->save();

        $this->actingAs($admin)
            ->get(route('backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee(__('operations.undefined'))
            ->assertDontSee("{{ __('operations.undefined') }}");
    }

    public function test_cooperative_order_filters_use_the_account_locale(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill([
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ])->save();
        $admin = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperative->getKey()]);
        $admin->forceFill(['locale' => 'en'])->save();
        $this->makeOrder($customer, $cooperative, 'INBOX-LOCALE-001');

        app()->setLocale('en');

        $this->actingAs($admin)
            ->get(route('backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee('Order')
            ->assertSee('Customer')
            ->assertSee('Cooperative')
            ->assertSee('Status')
            ->assertSee('Deadline from')
            ->assertSee('Deadline until')
            ->assertSee('Response deadline')
            ->assertSee('Cooperative English')
            ->assertDontSee('Commande');
    }

    public function test_cooperative_admin_can_confirm_and_refuse_own_suborders_with_a_required_reason(): void
    {
        Notification::fake();
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperative->getKey()]);
        $employee = $this->userWithRole('user', ['cooperative_id' => $cooperative->getKey()]);
        $employee->forceFill(['locale' => 'en'])->save();
        $confirmOrder = $this->makeOrder($customer, $cooperative, 'INBOX-CONFIRM-001');
        $refuseOrder = $this->makeOrder($customer, $cooperative, 'INBOX-REFUSE-001');
        $toConfirm = $confirmOrder->cooperativeOrders->firstOrFail();
        $toRefuse = $refuseOrder->cooperativeOrders->firstOrFail();

        $this->actingAs($admin)
            ->post(route('backoffice.orders.cooperative.confirm', $toConfirm))
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::CONFIRMED, $toConfirm->fresh()->status);
        Notification::assertSentTo(
            $employee,
            CooperativeOrderWorkflowNotification::class,
            static fn (CooperativeOrderWorkflowNotification $notification): bool => $notification->toDatabase($employee)['title'] === 'Order to prepare'
                && $notification->toDatabase($employee)['message'] === 'An order has been confirmed and is awaiting preparation.',
        );
        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $toConfirm->getKey(),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->from(route('backoffice.orders.cooperative.show', $toRefuse))
            ->post(route('backoffice.orders.cooperative.refuse', $toRefuse), ['reason' => 'Stock indisponible après contrôle.'])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::REFUSED, $toRefuse->fresh()->status);
        $this->assertSame('Stock indisponible après contrôle.', $toRefuse->fresh()->refusal_reason);

        $this->actingAs($admin)
            ->from(route('backoffice.orders.cooperative.show', $toRefuse))
            ->post(route('backoffice.orders.cooperative.refuse', $toRefuse), ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    public function test_super_admin_can_access_only_assigned_cooperatives_and_root_can_access_all(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperativeA->getKey());
        $root = $this->userWithRole('super_admin_root');
        $orderA = $this->makeOrder($customer, $cooperativeA, 'INBOX-ASSIGNED-001');
        $orderB = $this->makeOrder($customer, $cooperativeB, 'INBOX-UNASSIGNED-001');

        $this->actingAs($superAdmin)
            ->get(route('backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee($orderA->cooperativeOrders->firstOrFail()->reference)
            ->assertDontSee($orderB->cooperativeOrders->firstOrFail()->reference);

        $rootSuborderA = $orderA->cooperativeOrders->firstOrFail();
        $rootSuborderB = $orderB->cooperativeOrders->firstOrFail();

        $this->actingAs($root)
            ->get(route('root.backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee($rootSuborderA->reference)
            ->assertSee(route('root.backoffice.orders.cooperative.show', $rootSuborderA), false)
            ->assertSee($rootSuborderB->reference)
            ->assertSee(route('root.backoffice.orders.cooperative.show', $rootSuborderB), false);

        $this->actingAs($root)
            ->get(route('root.backoffice.orders.cooperative.show', $rootSuborderA))
            ->assertOk()
            ->assertSee($rootSuborderA->reference)
            ->assertSee('Articles')
            ->assertSee('data-testid="cooperative-order-visual-progress"', false)
            ->assertSee(__('customer.statuses.confirmed'));
    }

    public function test_root_orders_dashboard_shows_cooperative_delivery_and_requested_item_statistics(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create(['name' => 'Coopérative Atlas']);
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-ORDER-DASHBOARD-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill(['status' => CooperativeOrderStatus::DELIVERED])->save();
        $item = $suborder->items->firstOrFail();
        $productName = $item->product_snapshot['product_name'];

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard.orders'))
            ->assertOk()
            ->assertSee('Commandes et sous-commandes par coopérative')
            ->assertSee('Coopérative Atlas')
            ->assertSee('Les 10 articles les plus commandés')
            ->assertSee($productName)
            ->assertSee('1')
            ->assertSee('100,0 %');
    }

    public function test_root_orders_dashboard_lists_orders_waiting_for_cooperative_confirmation(): void
    {
        $customer = $this->userWithRole('customer', ['display_name' => 'Client Test']);
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create(['name' => 'Coopérative En Attente']);
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-PENDING-ORDER-001');
        $suborder = $order->cooperativeOrders->firstOrFail();

        $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $suborder->status);

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard.orders'))
            ->assertOk()
            ->assertSee('En attente coopérative')
            ->assertSee($suborder->reference)
            ->assertSee($order->reference)
            ->assertSee('Client Test')
            ->assertSee('Coopérative En Attente')
            ->assertSee(route('root.backoffice.orders.cooperative.show', $suborder), false);
    }

    public function test_root_can_extend_cooperative_response_deadline(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->userWithRole('super_admin_root');
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-ADMIN-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $newDeadline = now()->addHours(20)->startOfMinute();

        $this->actingAs($root)
            ->post(route('root.backoffice.orders.cooperative.extend-deadline', $suborder), [
                'response_deadline_at' => $newDeadline->format('Y-m-d H:i:s'),
                'reason' => 'Délai supplémentaire justifié.',
            ])
            ->assertRedirect();

        $this->assertEquals($newDeadline->timestamp, $suborder->fresh()->response_deadline_at->timestamp);

        // Root substitution is tested separately at the H+24 escalation threshold.
    }

    public function test_assigned_super_admin_can_make_a_reasoned_substitute_decision_after_h12(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-H12-ADMIN-001');
        $suborder = $order->cooperativeOrders->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('backoffice.orders.cooperative.confirm', $suborder))
            ->assertForbidden();

        $suborder->forceFill([
            'created_at' => now()->subHours(13),
            'response_deadline_at' => now()->subHour(),
        ])->save();

        $this->actingAs($superAdmin)
            ->post(route('backoffice.orders.cooperative.administrative-decision', $suborder), [
                'accept' => false,
                'reason' => 'Aucune réponse de la coopérative après le délai.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::REFUSED, $suborder->fresh()->status);
        $this->assertSame('Aucune réponse de la coopérative après le délai.', $suborder->fresh()->substitution_reason);
        $this->assertSame((string) $superAdmin->getKey(), (string) $suborder->fresh()->substituted_by_admin_id);
    }

    public function test_root_can_make_a_substitute_decision_before_h24(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-ROOT-BEFORE-H24');
        $suborder = $order->cooperativeOrders->firstOrFail();

        $this->actingAs($root)
            ->post(route('root.backoffice.orders.cooperative.administrative-decision', $suborder), [
                'accept' => false,
                'reason' => 'Décision Root anticipée avec contrôle du dossier.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::REFUSED, $suborder->fresh()->status);
        $this->assertSame('Décision Root anticipée avec contrôle du dossier.', $suborder->fresh()->substitution_reason);
    }

    public function test_root_can_make_a_reasoned_substitute_decision_at_h24(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-ROOT-H24');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        $this->actingAs($root)
            ->post(route('root.backoffice.orders.cooperative.administrative-decision', $suborder), [
                'accept' => false,
                'reason' => 'Décision root après escalade H+24.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::REFUSED, $suborder->fresh()->status);
        $this->assertSame('Décision root après escalade H+24.', $suborder->fresh()->substitution_reason);
    }

    public function test_overdue_escalations_notify_super_admin_at_h12_and_root_at_h24_without_expiring_suborder(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());
        $root = $this->userWithRole('super_admin_root');
        $order = $this->makeOrder($customer, $cooperative, 'INBOX-ESCALATION-H24');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        $processed = app(CooperativeOrderEscalationService::class)->escalateOverdue();

        $this->assertSame(1, $processed);
        $suborder->refresh();
        $this->assertSame(CooperativeOrderStatus::AWAITING_COOPERATIVE, $suborder->status);
        $this->assertNotNull($suborder->response_overdue_at);
        $this->assertNotNull($suborder->super_admin_notified_at);
        $this->assertNotNull($suborder->root_escalated_at);
        Notification::assertSentTo($superAdmin, CooperativeOrderWorkflowNotification::class);
        Notification::assertSentTo($root, CooperativeOrderWorkflowNotification::class);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'to_status' => CooperativeOrderStatus::AWAITING_COOPERATIVE->value,
        ]);

        $this->assertSame(0, app(CooperativeOrderEscalationService::class)->escalateOverdue());
    }

    public function test_cooperative_user_can_prepare_only_own_confirmed_suborders_and_customer_is_notified_when_ready(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $employee = $this->userWithRole('user', ['cooperative_id' => $cooperative->getKey()]);
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperative->getKey()]);
        $otherCooperative = Cooperative::factory()->active()->create();
        $otherEmployee = $this->userWithRole('user', ['cooperative_id' => $otherCooperative->getKey()]);

        $order = $this->makeOrder($customer, $cooperative, 'INBOX-PREPARATION-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        Notification::assertSentTo($cooperativeAdmin, CooperativeOrderWorkflowNotification::class);
        $this->assertSame('cash_on_delivery', $order->fresh()->payment_method);
        app(CooperativeOrderResponseService::class)->confirmByCooperative($suborder, $cooperativeAdmin);

        $this->actingAs($employee)
            ->get(route('backoffice.orders.cooperative.index'))
            ->assertOk()
            ->assertSee('Commandes à traiter')
            ->assertSee(route('backoffice.orders.cooperative.show', $suborder), false);

        $this->actingAs($employee)
            ->get(route('backoffice.orders.cooperative.show', $suborder))
            ->assertOk()
            ->assertSee('Commencer la préparation')
            ->assertSee('data-testid="cooperative-order-visual-progress"', false)
            ->assertSee(__('customer.statuses.confirmed'));

        $this->actingAs($otherEmployee)
            ->get(route('backoffice.orders.cooperative.show', $suborder))
            ->assertNotFound();

        $this->actingAs($employee)
            ->post(route('backoffice.orders.cooperative.confirm', $suborder))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('backoffice.orders.cooperative.refuse', $suborder), ['reason' => 'Refus interdit pour un employé.'])
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('backoffice.orders.cooperative.start-preparation', $suborder))
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::PREPARING, $suborder->fresh()->status);

        $this->actingAs($employee)
            ->get(route('backoffice.orders.cooperative.show', $suborder))
            ->assertOk()
            ->assertSee('Marquer comme prête à l’envoi')
            ->assertSee('data-testid="cooperative-order-visual-progress"', false)
            ->assertSee(__('customer.statuses.preparing'));

        $this->actingAs($employee)
            ->post(route('backoffice.orders.cooperative.ready-for-shipment', $suborder))
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'to_status' => CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
            'actor_id' => $employee->getKey(),
        ]);

        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.preparation_started',
            'channel' => 'database',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.ready_for_shipment',
            'channel' => 'database',
            'status' => 'pending',
        ]);
    }

    public function test_cooperative_admin_and_assigned_super_admin_can_fulfill_orders_and_customer_tracks_each_step(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperativeA->getKey()]);
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperativeB->getKey());

        $orderA = $this->makeOrder($customer, $cooperativeA, 'INBOX-ADMIN-FULFILL-001');
        $suborderA = $orderA->cooperativeOrders->firstOrFail();
        app(CooperativeOrderResponseService::class)->confirmByCooperative($suborderA, $cooperativeAdmin);

        $orderB = $this->makeOrder($customer, $cooperativeB, 'INBOX-SUPER-FULFILL-001');
        $suborderB = $orderB->cooperativeOrders->firstOrFail();
        $suborderB->forceFill(['response_deadline_at' => now()->subMinute()])->save();
        app(CooperativeOrderResponseService::class)->decideOnBehalf(
            $suborderB,
            $superAdmin,
            true,
            'Décision du super administrateur affecté après H+12.',
        );

        foreach ([[$cooperativeAdmin, $suborderA], [$superAdmin, $suborderB]] as [$actor, $suborder]) {
            $this->actingAs($actor)
                ->get(route('backoffice.orders.cooperative.index'))
                ->assertOk()
                ->assertSee('Commandes à traiter')
                ->assertSee($suborder->reference);

            $this->actingAs($actor)
                ->get(route('backoffice.orders.cooperative.show', $suborder))
                ->assertOk()
                ->assertSee('Commencer la préparation');

            $this->actingAs($actor)
                ->post(route('backoffice.orders.cooperative.start-preparation', $suborder))
                ->assertRedirect();

            $this->assertSame(CooperativeOrderStatus::PREPARING, $suborder->fresh()->status);

            $this->actingAs($actor)
                ->get(route('backoffice.orders.cooperative.show', $suborder))
                ->assertOk()
                ->assertSee('Marquer comme prête à l’envoi');

            $this->actingAs($actor)
                ->post(route('backoffice.orders.cooperative.ready-for-shipment', $suborder))
                ->assertRedirect();

            $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
        }

        $this->assertSame(2, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $customer->getKey())
            ->where('event', 'order.preparation_started')
            ->where('channel', 'database')
            ->where('status', 'pending')
            ->count());
        $this->assertSame(2, DB::table('customer_order_notification_outbox')
            ->where('recipient_id', (string) $customer->getKey())
            ->where('event', 'order.ready_for_shipment')
            ->where('channel', 'database')
            ->where('status', 'pending')
            ->count());

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $orderA))
            ->assertOk()
            ->assertSee('En préparation')
            ->assertSee('Prête à expédier');

        $this->actingAs($superAdmin)
            ->post(route('backoffice.orders.cooperative.start-preparation', $suborderA))
            ->assertNotFound();
    }

    public function test_global_carrier_can_pick_and_deliver_only_its_missions_and_customer_history_is_updated(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $carrierUser = $this->userWithRole('delivery_carrier');
        $unlinkedCarrierUser = $this->userWithRole('delivery_carrier');

        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur MAHLINE',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $order = $this->makeOrder($customer, $cooperative, 'DELIVERY-LIFECYCLE-001');
        $suborder = $order->cooperativeOrders->firstOrFail();

        // A Delivery mission must never exist without the Inventory reservation
        // created by the Orders confirmation workflow.
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        app(CooperativeOrderResponseService::class)->confirmByCooperative($suborder, $cooperativeAdmin);
        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'active',
        ]);

        $suborder->forceFill([
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'confirmed_at' => now(),
        ])->save();

        app(CreateDeliveryMission::class)->handle(new CooperativeOrderReadyForShipment(
            (string) $suborder->getKey(),
            CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
            (string) $suborder->grand_total,
        ));
        app(CreateDeliveryMission::class)->handle(new CooperativeOrderReadyForShipment(
            (string) $suborder->getKey(),
            CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
            (string) $suborder->grand_total,
        ));

        $mission = DeliveryMission::query()->where('cooperative_order_id', $suborder->getKey())->firstOrFail();
        $this->assertSame((string) $carrier->getKey(), (string) $mission->carrier_id);
        $this->assertSame('40.00', $suborder->delivery_fee);
        $this->assertSame($suborder->grand_total, $mission->cod_expected_amount);

        $this->actingAs($carrierUser)
            ->get(route('delivery.missions.index'))
            ->assertOk()
            ->assertSee($suborder->reference);

        $this->actingAs($unlinkedCarrierUser)
            ->get(route('delivery.missions.index'))
            ->assertNotFound();

        $this->actingAs($carrierUser)
            ->get(route('delivery.missions.show', $mission))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Montant COD à encaisser');

        $service = app(DeliveryMissionService::class);
        $service->markPicked($mission, (string) $carrierUser->getKey());

        $this->assertSame('picking', $mission->fresh()->status);
        $this->assertSame(CooperativeOrderStatus::SHIPPED, $suborder->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'to_status' => CooperativeOrderStatus::SHIPPED->value,
            'actor_role' => 'delivery_carrier',
        ]);

        $service->markDelivered($mission->fresh(), (string) $carrierUser->getKey(), (string) $mission->cod_expected_amount);

        $this->assertSame('delivered', $mission->fresh()->status);
        $this->assertSame((string) $mission->cod_expected_amount, $mission->fresh()->cod_collected_amount);
        $this->assertSame(CooperativeOrderStatus::DELIVERED, $suborder->fresh()->status);
        $this->assertSame(OrderStatus::COMPLETED, $order->fresh()->status);
        $this->assertDatabaseHas('delivery_shipment_events', [
            'delivery_mission_id' => $mission->getKey(),
            'event_type' => 'picking',
            'actor_user_id' => $carrierUser->getKey(),
        ]);
        $this->assertDatabaseHas('delivery_shipment_events', [
            'delivery_mission_id' => $mission->getKey(),
            'event_type' => 'delivered',
            'actor_user_id' => $carrierUser->getKey(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Livrée')
            ->assertSee($suborder->reference);
    }

    public function test_root_detail_offers_cancellation_only_for_the_current_suborder(): void
    {
        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-SUBORDER-ONLY-CANCEL-001');
        $suborder = $order->cooperativeOrders->firstOrFail();

        $this->actingAs($root)
            ->get(route('root.backoffice.orders.cooperative.show', $suborder))
            ->assertOk()
            ->assertSeeInOrder(['Intervention administrative', 'Confirmer administrativement', 'Intervention Root — sous-commande'])
            ->assertSee('Valider la sous-commande et réserver le stock')
            ->assertSee('Annuler cette sous-commande')
            ->assertDontSee('Annuler toute la commande')
            ->assertDontSee('Intervention Root — commande principale');
    }

    public function test_root_uses_the_orders_fulfillment_workflow_and_creates_delivery_mission(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-FULFILLMENT-WORKFLOW-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        app(CooperativeOrderResponseService::class)->decideOnBehalf(
            $suborder,
            $root,
            true,
            'Root confirme la sous-commande avant préparation.',
        );

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::PREPARING->value,
                'reason' => 'Root supervise la préparation.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::PREPARING, $suborder->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'cooperative_order',
            'subject_id' => $suborder->getKey(),
            'to_status' => CooperativeOrderStatus::PREPARING->value,
            'actor_id' => $root->getKey(),
            'actor_role' => 'super_admin_root',
            'reason' => 'Root supervise la préparation.',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.preparation_started',
            'channel' => 'database',
            'status' => 'pending',
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
                'reason' => 'Préparation contrôlée par Root.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
        $this->assertDatabaseHas('delivery_missions', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'awaiting_pickup',
            'cod_expected_amount' => $suborder->grand_total,
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.ready_for_shipment',
            'channel' => 'database',
            'status' => 'pending',
        ]);

        foreach ([
            CooperativeOrderStatus::SHIPPED,
            CooperativeOrderStatus::RETURNED,
            CooperativeOrderStatus::EXPIRED,
        ] as $forbiddenStatus) {
            $this->actingAs($root)
                ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                    'status' => $forbiddenStatus->value,
                    'reason' => 'Transition non disponible dans V1.',
                ])
                ->assertSessionHasErrors('status');

            $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
        }

        // Root must provide a reason even when using a valid fulfillment transition.
        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::CANCELLED->value,
                'reason' => '  ',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
    }

    public function test_root_delivery_confirmation_requires_exact_cod_and_is_idempotent_across_domains(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-DELIVERY-COD-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        $this->actingAs($root)
            ->post(route('root.backoffice.orders.cooperative.administrative-decision', $suborder), [
                'accept' => true,
                'reason' => 'Confirmation Root après escalade H+24.',
            ])
            ->assertRedirect();

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::PREPARING->value,
                'reason' => 'Préparation suivie par Root.',
            ])
            ->assertRedirect();

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
                'reason' => 'Commande prête pour le transporteur.',
            ])
            ->assertRedirect();

        $mission = DeliveryMission::query()->where('cooperative_order_id', $suborder->getKey())->firstOrFail();
        $expectedAmount = (string) $mission->cod_expected_amount;

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::DELIVERED->value,
                'collected_amount' => '0.01',
                'reason' => 'Montant communiqué par le transporteur.',
            ])
            ->assertSessionHasErrors('collected_amount');

        $this->assertSame('awaiting_pickup', $mission->fresh()->status);
        $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);

        $payload = [
            'status' => CooperativeOrderStatus::DELIVERED->value,
            'collected_amount' => $expectedAmount,
            'reason' => 'Transporteur joint : livraison et montant exact confirmés.',
        ];

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), $payload)
            ->assertRedirect();

        $this->assertSame('delivered', $mission->fresh()->status);
        $this->assertSame($expectedAmount, $mission->fresh()->cod_collected_amount);
        $this->assertSame(CooperativeOrderStatus::DELIVERED, $suborder->fresh()->status);
        $this->assertSame(OrderStatus::COMPLETED, $order->fresh()->status);
        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'consumed',
        ]);
        $this->assertDatabaseHas('finance_cod_receipts', [
            'cooperative_order_id' => $suborder->getKey(),
            'receipt_type' => 'partial',
            'amount' => $expectedAmount,
        ]);
        $this->assertDatabaseHas('finance_cod_receipts', [
            'order_id' => $order->getKey(),
            'receipt_type' => 'final',
            'amount' => $expectedAmount,
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), $payload)
            ->assertRedirect();

        $this->assertDatabaseCount('finance_cod_receipts', 2);
        $this->assertDatabaseCount('delivery_shipment_events', 1);
    }

    public function test_root_safety_cancellation_restores_consumed_stock_and_cancels_pending_delivery_mission(): void
    {
        Notification::fake();

        $customer = $this->userWithRole('customer');
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $order = $this->makeOrder($customer, $cooperative, 'ROOT-CANCEL-CROSS-DOMAIN-001');
        $suborder = $order->cooperativeOrders->firstOrFail();
        $suborder->forceFill([
            'created_at' => now()->subHours(25),
            'response_deadline_at' => now()->subHours(13),
        ])->save();

        $this->actingAs($root)
            ->post(route('root.backoffice.orders.cooperative.administrative-decision', $suborder), [
                'accept' => true,
                'reason' => 'Confirmation Root après escalade H+24.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'active',
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::PREPARING->value,
                'reason' => 'Root lance la préparation.',
            ])
            ->assertRedirect();

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
                'reason' => 'Root valide la préparation.',
            ])
            ->assertRedirect();

        $mission = DeliveryMission::query()->where('cooperative_order_id', $suborder->getKey())->firstOrFail();
        $this->assertSame('awaiting_pickup', $mission->status);

        $this->actingAs($root)
            ->patch(route('root.backoffice.orders.cooperative.suborder-status', $suborder), [
                'status' => CooperativeOrderStatus::CANCELLED->value,
                'reason' => 'Annulation Root avant prise en charge.',
            ])
            ->assertRedirect();

        $this->assertSame(CooperativeOrderStatus::CANCELLED, $suborder->fresh()->status);
        $this->assertSame('cancelled', $mission->fresh()->status);
        $this->assertDatabaseHas('inventory_reservations', [
            'cooperative_order_id' => $suborder->getKey(),
            'status' => 'safety_returned',
        ]);

        $details = app(OrderDeliveryDetailsReader::class)->forSuborders([(string) $suborder->getKey()]);
        $this->assertArrayHasKey((string) $suborder->getKey(), $details);
        $this->assertSame(0, $details[(string) $suborder->getKey()]->cooperativeOrderCount);
        $this->assertDatabaseMissing('finance_cod_receipts', [
            'order_id' => $order->getKey(),
            'receipt_type' => 'final',
        ]);

        $stock = InventoryStock::query()
            ->where('cooperative_id', (string) $cooperative->getKey())
            ->firstOrFail();
        $this->assertSame('10.000', (string) $stock->quantity_on_hand);
    }

    public function test_root_can_create_the_single_global_delivery_carrier_account(): void
    {
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($root)
            ->post(route('root.backoffice.delivery-carrier.store'), [
                'name' => 'Transport Express',
                'email' => 'carrier@example.test',
                'telephone' => '+212600000000',
                'password' => 'TemporaryPassword2026!',
            ])
            ->assertRedirect(route('root.backoffice.delivery-carrier.create'));

        $this->assertDatabaseHas('delivery_carriers', [
            'name' => 'Transport Express',
            'is_global' => true,
            'is_active' => true,
        ]);

        $carrierUser = User::query()->where('email', 'carrier@example.test')->firstOrFail();
        $this->assertTrue($carrierUser->hasRole('delivery_carrier'));
        $this->assertTrue((bool) $carrierUser->must_change_password);
        $this->actingAs($carrierUser)
            ->get(route('authentication.login'))
            ->assertRedirect(route('password.force-change.edit'));
        $carrierUser->forceFill(['must_change_password' => false])->save();
        $this->actingAs($carrierUser)
            ->get(route('authentication.login'))
            ->assertRedirect(route('delivery.missions.index'));
        $this->assertNotNull($carrierUser->email_verified_at);

        $this->actingAs($root)
            ->post(route('root.backoffice.delivery-carrier.store'), [
                'name' => 'Deuxième transporteur',
                'email' => 'carrier-two@example.test',
                'telephone' => '+212600000001',
                'password' => 'TemporaryPassword2026!',
            ])
            ->assertSessionHasErrors('carrier');

        $this->assertDatabaseMissing('users', ['email' => 'carrier-two@example.test']);
    }

    private function makeOrder(User $customer, Cooperative $cooperative, string $key): Order
    {
        $product = Product::factory()->forCooperative($cooperative)->create([
            'price' => '20.00',
            'currency' => 'MAD',
            'unit_id' => ProductUnit::query()->where('code', 'u')->value('id'),
        ]);
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '10.000',
        ]);

        return app(OrderCreationService::class)->createFromCheckout($customer, [
            'idempotency_key' => $key,
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'delivery_quotes' => [[
                'quote_reference' => (string) Str::ulid(),
                'cooperative_id' => (string) $cooperative->getKey(),
                'amount' => '40.00',
                'currency' => 'MAD',
                'tariff_code' => 'TEST_INITIAL_FLAT',
                'issued_at' => now()->toIso8601String(),
                'expires_at' => now()->addMinutes(30)->toIso8601String(),
            ]],
            'items' => [['product_id' => (string) $product->getKey(), 'quantity' => '1']],
        ]);
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'is_active' => true],
        );
        $user = User::factory()->create(array_merge([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ], $attributes));
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
