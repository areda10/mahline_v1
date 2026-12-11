<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use LogicException;

final class OrderTotalsAggregationService
{
    public function refresh(string $orderId, ?string $actorId): Order
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Order totals must be recalculated inside the parent order transaction.');
        }

        $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
        $remaining = $order->cooperativeOrders()
            ->whereNotIn('status', [
                CooperativeOrderStatus::CANCELLED->value,
                CooperativeOrderStatus::REFUSED->value,
                CooperativeOrderStatus::EXPIRED->value,
            ])
            ->get(['items_subtotal', 'delivery_fee']);

        $itemsSubtotalCents = $remaining->sum(
            fn ($suborder): int => $this->moneyToCents((string) $suborder->items_subtotal),
        );
        $deliveryTotalCents = $remaining->sum(
            fn ($suborder): int => $this->moneyToCents((string) $suborder->delivery_fee),
        );

        $order->forceFill([
            'items_subtotal' => $this->formatMoney($itemsSubtotalCents),
            'delivery_total' => $this->formatMoney($deliveryTotalCents),
            'grand_total' => $this->formatMoney($itemsSubtotalCents + $deliveryTotalCents),
            'updated_by' => $actorId,
        ])->save();

        return $order->refresh();
    }

    private function moneyToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMoney(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
