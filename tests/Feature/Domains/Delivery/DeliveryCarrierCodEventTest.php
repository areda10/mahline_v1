<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class DeliveryCarrierCodEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_carrier_delivery_publishes_cod_event_and_replays_it_without_duplicate_transition(): void
    {
        Event::fake([DeliveryCodCollected::class]);

        $role = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrierUser = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $carrierUser->roles()->attach($role->getKey());

        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur global',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-CARRIER-COD-001',
            'status' => OrderStatus::SHIPPED,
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
            'reference' => 'CMD-CARRIER-COD-001-C1',
            'status' => CooperativeOrderStatus::SHIPPED,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'picking',
            'cod_expected_amount' => '60.00',
        ]);

        $statusUpdater = \Mockery::mock(OrderDeliveryStatusUpdater::class);
        $statusUpdater->shouldReceive('markDelivered')
            ->once()
            ->with((string) $suborder->getKey(), (string) $carrierUser->getKey());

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

        $this->app->instance(OrderDeliveryStatusUpdater::class, $statusUpdater);
        $this->app->instance(OrderDeliveryDetailsReader::class, $detailsReader);
        $this->app->instance(InventoryReservationManager::class, \Mockery::mock(InventoryReservationManager::class));

        $service = app(DeliveryMissionService::class);
        $service->markDelivered($mission, (string) $carrierUser->getKey(), '60.00');
        $service->markDelivered($mission->fresh(), (string) $carrierUser->getKey(), '60.00');

        self::assertSame('delivered', $mission->fresh()->status);
        Event::assertDispatchedTimes(DeliveryCodCollected::class, 2);
        $this->assertDatabaseCount('delivery_cod_event_outbox', 1);
        $this->assertDatabaseHas('delivery_cod_event_outbox', ['delivery_mission_id' => (string) $mission->getKey(), 'status' => 'published', 'attempts' => 1]);
        Event::assertDispatched(
            DeliveryCodCollected::class,
            static fn (DeliveryCodCollected $event): bool => $event->delivery['customer_id'] === (string) $customer->getKey()
                && $event->delivery['cooperative_order_id'] === (string) $suborder->getKey()
                && $event->delivery['expected_amount'] === '60.00'
                && $event->delivery['collected_amount'] === '60.00',
        );
    }

    public function test_cod_outbox_command_replays_pending_event_and_marks_it_published(): void
    {
        Event::fake([DeliveryCodCollected::class]);
        $missionId = (string) \Illuminate\Support\Str::ulid();
        $outboxId = (string) \Illuminate\Support\Str::ulid();
        $payload = [
            'order_id' => (string) \Illuminate\Support\Str::ulid(),
            'cooperative_order_id' => (string) \Illuminate\Support\Str::ulid(),
            'cooperative_id' => (string) \Illuminate\Support\Str::ulid(),
            'customer_id' => (string) \Illuminate\Support\Str::ulid(),
            'order_reference' => 'CMD-OUTBOX-TEST',
            'cooperative_order_reference' => 'CMD-OUTBOX-TEST-C1',
            'expected_amount' => '50.00',
            'collected_amount' => '50.00',
            'expected_suborder_count' => 1,
        ];

        DB::table('delivery_cod_event_outbox')->insert([
            'id' => $outboxId,
            'delivery_mission_id' => $missionId,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('delivery:publish-cod-outbox')->assertSuccessful();

        Event::assertDispatched(DeliveryCodCollected::class, static fn (DeliveryCodCollected $event): bool =>
            $event->delivery['order_reference'] === 'CMD-OUTBOX-TEST'
        );
        $this->assertDatabaseHas('delivery_cod_event_outbox', [
            'id' => $outboxId,
            'status' => 'published',
            'attempts' => 1,
        ]);
    }

    public function test_carrier_pickup_only_records_handover_without_touching_inventory(): void
    {
        $role = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrierUser = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $carrierUser->roles()->attach($role->getKey());

        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur global',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);
        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-CARRIER-LOCK-001',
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
            'reference' => 'CMD-CARRIER-LOCK-001-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'awaiting_pickup',
            'cod_expected_amount' => '60.00',
        ]);

        $inventory = \Mockery::mock(InventoryReservationManager::class);
        $inventory->shouldNotReceive('consumeForSuborder');
        $this->app->instance(InventoryReservationManager::class, $inventory);

        $statusUpdater = \Mockery::mock(OrderDeliveryStatusUpdater::class);
        $statusUpdater->shouldReceive('markShipped')
            ->once()
            ->with((string) $suborder->getKey(), (string) $carrierUser->getKey());
        $this->app->instance(OrderDeliveryStatusUpdater::class, $statusUpdater);

        $this->actingAs($carrierUser)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('delivery.missions.picking', $mission))
            ->assertRedirect(route('delivery.missions.show', $mission))
            ->assertSessionHas('success', __('delivery.pickup_recorded'));

        $this->assertSame('picking', $mission->fresh()->status);
        $this->assertDatabaseHas('delivery_shipment_events', [
            'delivery_mission_id' => (string) $mission->getKey(),
            'event_type' => 'picking',
        ]);
    }
}
