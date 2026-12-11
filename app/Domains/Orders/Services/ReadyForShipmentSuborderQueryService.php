<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Contracts\ReadyForShipmentSuborderReader;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;

final class ReadyForShipmentSuborderQueryService implements ReadyForShipmentSuborderReader
{
    public function forDeliveryReconciliation(): iterable
    {
        return CooperativeOrder::query()
            ->where('status', CooperativeOrderStatus::READY_FOR_SHIPMENT)
            ->whereDoesntHave('safetyHolds', static fn ($holds) => $holds->where('status', 'active'))
            ->orderBy('id')
            ->lazyById(100)
            ->map(static fn (CooperativeOrder $suborder): array => [
                'cooperative_order_id' => (string) $suborder->getKey(),
                'grand_total' => (string) $suborder->grand_total,
            ]);
    }
}
