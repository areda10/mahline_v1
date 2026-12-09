<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\DTOs\InventoryReservationResult;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DeliveryRootCodEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_root_delivery_board_exposes_a_reasoned_cod_confirmation_action(): void
    {
        Event::fake([DeliveryCodCollected::class]);

        $role = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $root = User::factory()->create();
        $root->roles()->attach($role->getKey());

        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-ROOT-BOARD-COD-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '60.00',
            'delivery_total' => '0.00',
            'grand_total' => '60.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'CMD-ROOT-BOARD-COD-001-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
            'response_deadline_at' => now()->addHours(12),
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => null,
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'awaiting_pickup',
            'cod_expected_amount' => '60.00',
        ]);

        $this->actingAs($root)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('root.backoffice.delivery-missions.index'))
            ->assertOk()
            ->assertSee('root-delivery-table', false)
            ->assertSee('data-label=', false);

        $this->actingAs($root)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('root.backoffice.delivery-missions.delivered', $mission), [
                'collected_amount' => '60.00',
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $blockedInventory = \\Mockery::mock(InventoryReservationManager::class);
        $blockedInventory->shouldReceive('consumeForSuborder')
            ->once()
            ->andThrow(new InventoryReservationConflict('This stock is locked by an active physical inventory count.'));
        $this->app->instance(InventoryReservationManager::class, $blockedInventory);

        $this->actingAs($root)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('root.backoffice.delivery-missions.delivered', $mission), [
                'collected_amount' => '60.00',
                'reason' => 'Contrôle du dossier transporteur.',
            ])
            ->assertSessionHasErrors('mission');

        $this->assertSame('awaiting_pickup', $mission->fresh()->status);

        $inventory = \Mockery::mock(InventoryReservationManager::class);
        $inventory->shouldReceive('consumeForSuborder')
            ->once()
            ->with(
                (string) $suborder->getKey(),
                hash('sha256', (string) $suborder->getKey().'|delivery-pickup-consume|v1'),
                (string) $root->getKey(),
            )
            ->andReturn(new InventoryReservationResult(
                (string) Str::ulid(),
                (string) $suborder->getKey(),
                'consumed',
                null,
            ));

        $statusUpdater = \Mockery::mock(OrderDeliveryStatusUpdater::class);
        $statusUpdater->shouldReceive('markDeliveredByRoot')
            ->once()
            ->with((string) $suborder->getKey(), $root, 'Confirmation transporteur vérifiée.');

        $this->app->instance(InventoryReservationManager::class, $inventory);
        $this->app->instance(OrderDeliveryStatusUpdater::class, $statusUpdater);

        $this->actingAs($root)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('root.backoffice.delivery-missions.delivered', $mission), [
                'collected_amount' => '60.00',
                'reason' => 'Confirmation transporteur vérifiée.',
            ])
            ->assertRedirect(route('root.backoffice.delivery-missions.index'))
            ->assertSessionHas('success');

        $this->assertSame('delivered', $mission->fresh()->status);
        $this->assertSame('60.00', $mission->fresh()->cod_collected_amount);
        $this->assertDatabaseHas('delivery_shipment_events', [
            'delivery_mission_id' => (string) $mission->getKey(),
            'event_type' => 'delivered',
            'actor_user_id' => (string) $root->getKey(),
        ]);
        Event::assertDispatchedTimes(DeliveryCodCollected::class, 1);
    }

    public function test_root_delivery_confirmation_publishes_cod_event_after_commit(): void
    {
        Event::fake([DeliveryCodCollected::class]);

        $role = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $root = User::factory()->create();
        $root->roles()->attach($role->getKey());

        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-ROOT-COD-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '60.00',
            'delivery_total' => '0.00',
            'grand_total' => '60.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'CMD-ROOT-COD-001-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
            'response_deadline_at' => now()->addHours(12),
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => null,
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'awaiting_pickup',
            'cod_expected_amount' => '60.00',
        ]);

        $inventory = \Mockery::mock(InventoryReservationManager::class);
        $inventory->shouldReceive('consumeForSuborder')
            ->once()
            ->with(
                (string) $suborder->getKey(),
                hash('sha256', (string) $suborder->getKey().'|delivery-pickup-consume|v1'),
                (string) $root->getKey(),
            )
            ->andReturn(new InventoryReservationResult(
                (string) Str::ulid(),
                (string) $suborder->getKey(),
                'consumed',
                null,
            ));
        $statusUpdater = \Mockery::mock(OrderDeliveryStatusUpdater::class);
        $statusUpdater->shouldReceive('markDeliveredByRoot')
            ->once()
            ->with((string) $suborder->getKey(), $root, 'Confirmation transporteur vérifiée.');
        $details = new DeliveryOrderDetails(
            cooperativeOrderId: (string) $suborder->getKey(),
            cooperativeOrderReference: (string) $suborder->reference,
            orderReference: (string) $order->reference,
            customerName: 'Client test',
            customerTelephone: null,
            cooperativeName: (string) $cooperative->name,
            address: [],
            items: [],
            itemsSubtotal: '60.00',
            deliveryFee: '0.00',
            grandTotal: '60.00',
            orderId: (string) $order->getKey(),
            customerId: (string) $customer->getKey(),
            cooperativeId: (string) $cooperative->getKey(),
            cooperativeOrderCount: 1,
        );
        $detailsReader = \Mockery::mock(OrderDeliveryDetailsReader::class);
        $detailsReader->shouldReceive('forSuborders')
            ->twice()
            ->with([(string) $suborder->getKey()])
            ->andReturn([(string) $suborder->getKey() => $details]);

        $this->app->instance(InventoryReservationManager::class, $inventory);
        $this->app->instance(OrderDeliveryStatusUpdater::class, $statusUpdater);
        $this->app->instance(OrderDeliveryDetailsReader::class, $detailsReader);

        $service = app(DeliveryMissionService::class);
        $service->markDeliveredByRoot(
            $mission,
            $root,
            '60.00',
            'Confirmation transporteur vérifiée.',
        );
        // Replaying the same Root confirmation retries downstream Finance work
        // without duplicating the physical delivery transition.
        $service->markDeliveredByRoot(
            $mission->fresh(),
            $root,
            '60.00',
            'Confirmation transporteur vérifiée.',
        );

        $this->assertSame('delivered', $mission->fresh()->status);
        Event::assertDispatchedTimes(DeliveryCodCollected::class, 2);
        Event::assertDispatched(
            DeliveryCodCollected::class,
            static fn (DeliveryCodCollected $event): bool => $event->delivery['customer_id'] === (string) $customer->getKey()
                && $event->delivery['cooperative_order_id'] === (string) $suborder->getKey()
                && $event->delivery['expected_amount'] === '60.00'
                && $event->delivery['collected_amount'] === '60.00',
        );
    }
}
