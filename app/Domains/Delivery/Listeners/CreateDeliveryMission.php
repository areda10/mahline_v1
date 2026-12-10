<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Listeners;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionAssignmentNotifier;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;

final class CreateDeliveryMission
{
    public function __construct(private readonly DeliveryMissionAssignmentNotifier $notifier) {}

    public function handle(CooperativeOrderReadyForShipment $event): void
    {
        if ($event->status !== CooperativeOrderStatus::READY_FOR_SHIPMENT->value) {
            return;
        }

        $carrier = DeliveryCarrier::query()->where('is_global', true)->where('is_active', true)->first();

        $mission = DeliveryMission::query()->firstOrCreate(
            ['cooperative_order_id' => $event->cooperativeOrderId],
            [
                'carrier_id' => $carrier?->getKey(),
                'status' => 'awaiting_pickup',
                'cod_expected_amount' => $event->codExpectedAmount,
            ],
        );

        if ($mission->status === 'awaiting_pickup' && $mission->carrier_id !== null) {
            $this->notifier->notify($mission);
        }
    }
}
