<?php

declare(strict_types=1);

namespace App\\Domains\\Delivery\\Listeners;

use App\\Domains\\Delivery\\Models\\DeliveryCarrier;
use App\\Domains\\Delivery\\Models\\DeliveryMission;
use App\\Domains\\Orders\\Events\\CooperativeOrderReadyForShipment;

final class CreateDeliveryMission
{
    public function handle(CooperativeOrderReadyForShipment $event): void
    {
        $suborder = $event->cooperativeOrder->fresh();

        if ($suborder === null || $suborder->status->value !== 'ready_for_shipment') {
            return;
        }

        $carrier = DeliveryCarrier::query()->where('is_global', true)->where('is_active', true)->first();

        DeliveryMission::query()->firstOrCreate(
            ['cooperative_order_id' => (string) $suborder->getKey()],
            [
                'carrier_id' => $carrier?->getKey(),
                'status' => 'awaiting_pickup',
                'cod_expected_amount' => $suborder->grand_total,
            ],
        );
    }
}
