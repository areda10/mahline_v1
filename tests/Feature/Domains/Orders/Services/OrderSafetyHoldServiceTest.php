<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderSafetyHold;
use App\Domains\Orders\Services\OrderSafetyHoldService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

final class OrderSafetyHoldServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_safety_cancellation_uses_the_canonical_parent_order_status_aggregation(): void
    {
        $rootRole = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $root = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $root->roles()->attach($rootRole->getKey());

        $customer = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $shippedCooperative = Cooperative::factory()->active()->create();
        $preparingCooperative = Cooperative::factory()->active()->create();

        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'ORD-SAFETY-AGGREGATION-001',
            'status' => OrderStatus::PARTIALLY_SHIPPED,
            'currency' => 'MAD',
            'items_subtotal' => '100.00',
            'delivery_total' => '40.00',
            'grand_total' => '140.00',
            'delivery_address_snapshot' => ['street' => 'Test', 'city' => 'Casablanca'],
            'placed_at' => now(),
        ]);

        CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $shippedCooperative->getKey(),
            'reference' => 'COOP-SAFETY-SHIPPED-001',
            'status' => CooperativeOrderStatus::SHIPPED,
            'items_subtotal' => '50.00',
            'delivery_fee' => '20.00',
            'grand_total' => '70.00',
        ]);

        $preparingSuborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $preparingCooperative->getKey(),
            'reference' => 'COOP-SAFETY-PREPARING-001',
            'status' => CooperativeOrderStatus::PREPARING,
            'items_subtotal' => '50.00',
            'delivery_fee' => '20.00',
            'grand_total' => '70.00',
        ]);

        $hold = OrderSafetyHold::query()->create([
            'cooperative_order_id' => (string) $preparingSuborder->getKey(),
            'cooperative_id' => (string) $preparingCooperative->getKey(),
            'source_type' => 'inventory_quarantine_authorization',
            'source_id' => (string) Str::ulid(),
            'reason' => 'Autorisation de quarantaine révoquée',
            'status' => 'active',
            'raised_at' => now(),
        ]);

        $reservations = Mockery::mock(InventoryReservationManager::class);
        $reservations->shouldReceive('releaseForSuborder')
            ->once()
            ->with(
                (string) $preparingSuborder->getKey(),
                hash('sha256', (string) $hold->getKey().'|safety-cancel-release|v1'),
                'Risque sanitaire confirmé',
                (string) $root->getKey(),
            )
            ->andReturn(null);
        $this->app->instance(InventoryReservationManager::class, $reservations);

        $audit = Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->once();
        $this->app->instance(AuditWriter::class, $audit);

        app(OrderSafetyHoldService::class)->resolveHold(
            (string) $hold->getKey(),
            'cancel',
            'Risque sanitaire confirmé',
            (string) $root->getKey(),
        );

        self::assertSame(CooperativeOrderStatus::CANCELLED, $preparingSuborder->fresh()->status);
        self::assertSame(OrderStatus::SHIPPED, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'subject_type' => 'order',
            'subject_id' => (string) $order->getKey(),
            'from_status' => OrderStatus::PARTIALLY_SHIPPED->value,
            'to_status' => OrderStatus::SHIPPED->value,
            'actor_id' => null,
            'actor_role' => 'system',
        ]);
    }
}
