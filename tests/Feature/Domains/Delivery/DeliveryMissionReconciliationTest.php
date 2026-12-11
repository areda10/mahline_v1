<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Listeners\CreateDeliveryMission;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionAssignmentNotifier;
use App\Domains\Delivery\Services\DeliveryMissionReconciliationService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\ReadyForShipmentSuborderReader;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

final class DeliveryMissionReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_command_assigns_ready_suborders_to_the_global_carrier(): void
    {
        $carrierUser = User::factory()->create();
        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur global',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'DELIVERY-RECONCILE-COMMAND',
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
            'reference' => 'DELIVERY-RECONCILE-COMMAND-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);

        $this->artisan('delivery:reconcile-missions')->assertExitCode(0);

        $this->assertDatabaseHas('delivery_missions', [
            'cooperative_order_id' => (string) $suborder->getKey(),
            'carrier_id' => (string) $carrier->getKey(),
            'status' => 'awaiting_pickup',
        ]);
    }

    public function test_replayed_ready_event_does_not_notify_a_cancelled_mission(): void
    {
        $carrierUser = User::factory()->create();
        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur global',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) Str::ulid(),
            'status' => 'cancelled',
            'cod_expected_amount' => '60.00',
        ]);

        $notifier = Mockery::mock(DeliveryMissionAssignmentNotifier::class);
        $notifier->shouldNotReceive('notify');

        $listener = new CreateDeliveryMission($notifier);
        $listener->handle(new CooperativeOrderReadyForShipment(
            (string) $mission->cooperative_order_id,
            CooperativeOrderStatus::READY_FOR_SHIPMENT->value,
            '60.00',
        ));

        $this->assertSame('cancelled', $mission->fresh()->status);
        $this->assertSame((string) $carrier->getKey(), (string) $mission->fresh()->carrier_id);
    }

    public function test_reconciliation_does_not_assign_or_notify_a_cancelled_mission(): void
    {
        $carrierUser = User::factory()->create();
        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur global',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'DELIVERY-RECONCILE-CANCELLED',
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
            'reference' => 'DELIVERY-RECONCILE-CANCELLED-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => null,
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'cancelled',
            'cod_expected_amount' => '60.00',
        ]);

        $reader = Mockery::mock(ReadyForShipmentSuborderReader::class);
        $reader->shouldReceive('forDeliveryReconciliation')
            ->once()
            ->andReturn([[
                'cooperative_order_id' => (string) $suborder->getKey(),
                'grand_total' => '60.00',
            ]]);
        $notifier = Mockery::mock(DeliveryMissionAssignmentNotifier::class);
        $notifier->shouldNotReceive('notify');

        $service = new DeliveryMissionReconciliationService($reader, $notifier);

        $this->assertSame(0, $service->synchronize($carrier));
        $this->assertNull($mission->fresh()->carrier_id);
        $this->assertSame('cancelled', $mission->fresh()->status);
    }
}
