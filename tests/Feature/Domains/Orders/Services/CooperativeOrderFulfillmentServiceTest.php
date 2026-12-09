<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\DTOs\InventoryReservationResult;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\CooperativeOrderFulfillmentService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CooperativeOrderFulfillmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_stock_reservation_is_consumed_atomically_before_order_becomes_ready_for_shipment(): void
    {
        Event::fake([CooperativeOrderReadyForShipment::class]);
        Notification::fake();

        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $actor = User::factory()->create(['cooperative_id' => (string) $cooperative->getKey()]);
        $actor->roles()->attach(Role::query()->where('slug', 'cooperative_admin')->value('id'));

        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'FULFILLMENT-STOCK-001',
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
            'reference' => 'FULFILLMENT-STOCK-001-C1',
            'status' => CooperativeOrderStatus::PREPARING,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);

        $inventory = \Mockery::mock(InventoryReservationManager::class);
        $inventory->shouldReceive('consumeForSuborder')
            ->once()
            ->with(
                (string) $suborder->getKey(),
                hash('sha256', (string) $suborder->getKey().'|ready-for-shipment-consume|v1'),
                (string) $actor->getKey(),
            )
            ->andReturn(new InventoryReservationResult('reservation-ready', (string) $suborder->getKey(), 'consumed', null));
        $this->app->instance(InventoryReservationManager::class, $inventory);

        $updated = app(CooperativeOrderFulfillmentService::class)->markReadyForShipment($suborder, $actor);

        $this->assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $updated->status);
        Event::assertDispatched(CooperativeOrderReadyForShipment::class);
    }

    public function test_active_physical_count_keeps_order_in_preparation_when_stock_cannot_be_consumed(): void
    {
        Event::fake([CooperativeOrderReadyForShipment::class]);
        Notification::fake();

        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $actor = User::factory()->create(['cooperative_id' => (string) $cooperative->getKey()]);
        $actor->roles()->attach(Role::query()->where('slug', 'cooperative_admin')->value('id'));

        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'FULFILLMENT-COUNT-LOCK-001',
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
            'reference' => 'FULFILLMENT-COUNT-LOCK-001-C1',
            'status' => CooperativeOrderStatus::PREPARING,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);

        $inventory = \\Mockery::mock(InventoryReservationManager::class);
        $inventory->shouldReceive('consumeForSuborder')
            ->once()
            ->andThrow(new InventoryReservationConflict('This stock is locked by an active physical inventory count.'));
        $this->app->instance(InventoryReservationManager::class, $inventory);

        try {
            app(CooperativeOrderFulfillmentService::class)->markReadyForShipment($suborder, $actor);
            $this->fail('A locked stock balance must prevent shipment readiness.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cooperative_order', $exception->errors());
        }

        $this->assertSame(CooperativeOrderStatus::PREPARING, $suborder->fresh()->status);
        Event::assertNotDispatched(CooperativeOrderReadyForShipment::class);
    }

}
