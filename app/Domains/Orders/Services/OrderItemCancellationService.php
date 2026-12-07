<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use LogicException;

final class OrderItemCancellationService
{
    public function cancelActiveItems(CooperativeOrder $cooperativeOrder, string $actorId, string $reason): int
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Order items must be cancelled inside the parent order transaction.');
        }

        return OrderItem::query()
            ->where('cooperative_order_id', (string) $cooperativeOrder->getKey())
            ->where('status', OrderItemStatus::ACTIVE->value)
            ->update([
                'status' => OrderItemStatus::CANCELLED->value,
                'cancelled_at' => now(),
                'cancellation_reason' => trim($reason),
                'updated_at' => now(),
                'updated_by' => $actorId,
            ]);
    }
}
