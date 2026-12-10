<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use App\Domains\Orders\Services\RootOrderStatusOverrideService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class RootOrderStatusOverrideServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_root_cancellation_updates_active_lines_totals_and_finance_lifecycle(): void
    {
        Event::fake([CooperativeOrderCancelled::class]);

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
        $cooperative = Cooperative::factory()->active()->create();

        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'ORD-ROOT-CANCEL-001',
            'status' => OrderStatus::AWAITING_COOPERATIVES,
            'currency' => 'MAD',
            'items_subtotal' => '50.00',
            'delivery_total' => '20.00',
            'grand_total' => '70.00',
            'delivery_address_snapshot' => ['street' => 'Test', 'city' => 'Casablanca'],
            'placed_at' => now(),
        ]);

        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'COOP-ROOT-CANCEL-001',
            'status' => CooperativeOrderStatus::AWAITING_COOPERATIVE,
            'items_subtotal' => '50.00',
            'delivery_fee' => '20.00',
            'grand_total' => '70.00',
        ]);

        $item = OrderItem::query()->create([
            'cooperative_order_id' => (string) $suborder->getKey(),
            'product_snapshot' => ['name' => 'Produit test'],
            'quantity' => '1',
            'unit' => 'u',
            'unit_price' => '50.00',
            'tax_rate' => '0.000',
            'tax_amount' => '0.00',
            'line_subtotal' => '50.00',
            'line_total' => '50.00',
            'status' => OrderItemStatus::ACTIVE,
        ]);

        app(RootOrderStatusOverrideService::class)->updateSuborder(
            $suborder,
            $root,
            CooperativeOrderStatus::CANCELLED,
            'Annulation Root demandée',
        );

        self::assertSame(CooperativeOrderStatus::CANCELLED, $suborder->fresh()->status);
        self::assertSame(OrderItemStatus::CANCELLED, $item->fresh()->status);
        self::assertSame('Annulation Root demandée', $item->fresh()->cancellation_reason);
        self::assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        self::assertSame('0.00', $order->fresh()->items_subtotal);
        self::assertSame('0.00', $order->fresh()->delivery_total);
        self::assertSame('0.00', $order->fresh()->grand_total);

        Event::assertDispatched(CooperativeOrderCancelled::class);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.suborder_cancelled',
            'channel' => 'database',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'event' => 'order.suborder_cancelled',
            'channel' => 'mail',
            'status' => 'pending',
        ]);
    }
}
