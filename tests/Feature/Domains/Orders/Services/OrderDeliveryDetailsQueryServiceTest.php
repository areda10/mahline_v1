<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Services;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Services\OrderDeliveryDetailsQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderDeliveryDetailsQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_snapshot_contains_only_active_order_items(): void
    {
        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'ORD-DELIVERY-SNAPSHOT-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '30.00',
            'delivery_total' => '40.00',
            'grand_total' => '70.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'CO-DELIVERY-SNAPSHOT-001',
            'status' => CooperativeOrderStatus::CONFIRMED,
            'items_subtotal' => '30.00',
            'delivery_fee' => '40.00',
            'grand_total' => '70.00',
        ]);

        OrderItem::query()->create([
            'cooperative_order_id' => (string) $suborder->getKey(),
            'product_snapshot' => ['product_name' => 'Article actif'],
            'quantity' => '1',
            'unit' => 'u',
            'unit_price' => '10.00',
            'tax_rate' => '0.000',
            'tax_amount' => '0.00',
            'line_subtotal' => '10.00',
            'line_total' => '10.00',
            'status' => OrderItemStatus::ACTIVE,
        ]);
        OrderItem::query()->create([
            'cooperative_order_id' => (string) $suborder->getKey(),
            'product_snapshot' => ['product_name' => 'Article annulé'],
            'quantity' => '2',
            'unit' => 'u',
            'unit_price' => '10.00',
            'tax_rate' => '0.000',
            'tax_amount' => '0.00',
            'line_subtotal' => '20.00',
            'line_total' => '20.00',
            'status' => OrderItemStatus::CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Annulation de la ligne',
        ]);

        $details = app(OrderDeliveryDetailsQueryService::class)
            ->forSuborders([(string) $suborder->getKey()]);

        self::assertArrayHasKey((string) $suborder->getKey(), $details);
        self::assertCount(1, $details[(string) $suborder->getKey()]->items);
        self::assertSame('Article actif', $details[(string) $suborder->getKey()]->items[0]['name']);
    }
}
