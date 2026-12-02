<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Support\Facades\DB;

final class DeliveryMissionReconciliationService
{
    /**
     * Recover shipment-ready suborders that became ready before the carrier
     * was configured or while the delivery event listener was unavailable.
     * Existing missions are never duplicated or reassigned from another carrier.
     */
    public function synchronize(DeliveryCarrier $carrier): int
    {
        if (! $carrier->is_global || ! $carrier->is_active) {
            return 0;
        }

        return DB::transaction(function () use ($carrier): int {
            $createdOrAssigned = 0;

            CooperativeOrder::query()
                ->where('status', CooperativeOrderStatus::READY_FOR_SHIPMENT)
                ->orderBy('id')
                ->chunkById(100, function ($orders) use ($carrier, &$createdOrAssigned): void {
                    foreach ($orders as $order) {
                        $mission = DeliveryMission::query()
                            ->where('cooperative_order_id', (string) $order->getKey())
                            ->lockForUpdate()
                            ->first();

                        if ($mission === null) {
                            DeliveryMission::query()->create([
                                'carrier_id' => (string) $carrier->getKey(),
                                'cooperative_order_id' => (string) $order->getKey(),
                                'status' => 'awaiting_pickup',
                                'cod_expected_amount' => (string) $order->grand_total,
                            ]);

                            $createdOrAssigned++;

                            continue;
                        }

                        if ($mission->carrier_id === null) {
                            $mission->forceFill([
                                'carrier_id' => (string) $carrier->getKey(),
                            ])->save();

                            $createdOrAssigned++;
                        }
                    }
                });

            return $createdOrAssigned;
        }, 3);
    }
}
