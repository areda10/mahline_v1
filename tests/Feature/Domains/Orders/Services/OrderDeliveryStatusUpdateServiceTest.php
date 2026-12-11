<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Exceptions\OrderFulfillmentBlocked;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderSafetyHold;
use App\Domains\Orders\Services\OrderDeliveryStatusUpdateService;
use App\Domains\Orders\Services\ReadyForShipmentSuborderQueryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class OrderDeliveryStatusUpdateServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_active_safety_hold_blocks_carrier_shipment_transition(): void
    {
        $carrierRole = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrier = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $carrier->roles()->attach($carrierRole->getKey());

        $customer = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'ORD-DELIVERY-HOLD-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '50.00',
            'delivery_total' => '20.00',
            'grand_total' => '70.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'COOP-DELIVERY-HOLD-001',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '50.00',
            'delivery_fee' => '20.00',
            'grand_total' => '70.00',
        ]);
        OrderSafetyHold::query()->create([
            'cooperative_order_id' => (string) $suborder->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'source_type' => 'inventory_quarantine_authorization',
            'source_id' => (string) Str::ulid(),
            'reason' => 'Autorisation de quarantaine révoquée',
            'status' => 'active',
            'raised_at' => now(),
        ]);

        $eligibleSuborders = collect(app(ReadyForShipmentSuborderQueryService::class)->forDeliveryReconciliation());
        self::assertFalse($eligibleSuborders->contains(
            static fn (array $suborderData): bool => $suborderData['cooperative_order_id'] === (string) $suborder->getKey(),
        ));

        try {
            app(OrderDeliveryStatusUpdateService::class)->markShipped(
                (string) $suborder->getKey(),
                (string) $carrier->getKey(),
            );

            self::fail('A safety hold must block the shipment transition.');
        } catch (OrderFulfillmentBlocked) {
            self::assertSame(CooperativeOrderStatus::READY_FOR_SHIPMENT, $suborder->fresh()->status);
        }
    }
}
