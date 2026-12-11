<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Orders\Contracts\ReadyForShipmentSuborderReader;
use Illuminate\Support\Facades\DB;

final class DeliveryMissionReconciliationService
{
    public function __construct(
        private readonly ReadyForShipmentSuborderReader $readySuborders,
        private readonly DeliveryMissionAssignmentNotifier $notifier,
    ) {}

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

            foreach ($this->readySuborders->forDeliveryReconciliation() as $suborder) {
                $suborderId = (string) $suborder['cooperative_order_id'];
                $mission = DeliveryMission::query()
                    ->where('cooperative_order_id', $suborderId)
                    ->lockForUpdate()
                    ->first();

                if ($mission === null) {
                    $mission = DeliveryMission::query()->create([
                        'carrier_id' => (string) $carrier->getKey(),
                        'cooperative_order_id' => $suborderId,
                        'status' => 'awaiting_pickup',
                        'cod_expected_amount' => (string) $suborder['grand_total'],
                    ]);
                    $this->notifier->notify($mission);

                    $createdOrAssigned++;

                    continue;
                }

                // A ready-for-shipment source record does not revive a mission
                // that has already moved to another operational state.
                if ($mission->status !== 'awaiting_pickup') {
                    continue;
                }

                if ($mission->carrier_id === null) {
                    $mission->forceFill([
                        'carrier_id' => (string) $carrier->getKey(),
                    ])->save();

                    $createdOrAssigned++;
                }

                $this->notifier->notify($mission);
            }

            return $createdOrAssigned;
        }, 3);
    }
}
