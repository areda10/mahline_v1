<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Finance;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\CodReceiptAllocation;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class CodReceiptCancellationFinalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_an_unanswered_suborder_allows_final_cod_receipt_for_remaining_delivered_suborders(): void
    {
        $customer = User::factory()->create();
        $deliveredCooperative = Cooperative::factory()->active()->create();
        $cancelledCooperative = Cooperative::factory()->active()->create();

        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-COD-CANCEL-001',
            'status' => OrderStatus::DELIVERED,
            'currency' => 'MAD',
            'items_subtotal' => '100.00',
            'delivery_total' => '0.00',
            'grand_total' => '100.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);

        $deliveredSuborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $deliveredCooperative->getKey(),
            'reference' => 'CMD-COD-CANCEL-001-C1',
            'status' => CooperativeOrderStatus::DELIVERED,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);

        $cancelledSuborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cancelledCooperative->getKey(),
            'reference' => 'CMD-COD-CANCEL-001-C2',
            'status' => CooperativeOrderStatus::CANCELLED,
            'items_subtotal' => '40.00',
            'delivery_fee' => '0.00',
            'grand_total' => '40.00',
        ]);

        $partialReceipt = CodReceipt::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) $deliveredSuborder->getKey(),
            'customer_id' => (string) $customer->getKey(),
            'receipt_type' => 'partial',
            'number' => 'REC-CMD-COD-CANCEL-001-C1',
            'currency' => 'MAD',
            'amount' => '60.00',
            'snapshot' => ['kind' => 'partial'],
            'issued_at' => now(),
        ]);

        CodReceiptAllocation::query()->create([
            'receipt_id' => (string) $partialReceipt->getKey(),
            'cooperative_order_id' => (string) $deliveredSuborder->getKey(),
            'cooperative_id' => (string) $deliveredCooperative->getKey(),
            'amount' => '60.00',
            'snapshot' => ['cooperative_order_reference' => $deliveredSuborder->reference],
        ]);

        Event::dispatch(new CooperativeOrderCancelled(
            cooperativeOrderId: (string) $cancelledSuborder->getKey(),
            actorUserId: (string) $customer->getKey(),
            reason: 'Annulation avant décision de la coopérative.',
        ));

        $finalReceipt = CodReceipt::query()
            ->where('order_id', (string) $order->getKey())
            ->where('receipt_type', 'final')
            ->first();

        $this->assertNotNull($finalReceipt);
        $this->assertSame('60.00', $finalReceipt->amount);
        $this->assertSame((string) $customer->getKey(), (string) $finalReceipt->customer_id);
        $this->assertCount(1, $finalReceipt->allocations);
        $this->assertSame((string) $deliveredSuborder->getKey(), (string) $finalReceipt->allocations->first()->cooperative_order_id);
        $this->assertSame('60.00', $finalReceipt->allocations->first()->amount);
    }
}
