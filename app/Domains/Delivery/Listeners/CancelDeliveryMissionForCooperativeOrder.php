<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Listeners;

use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Models\DeliveryShipmentEvent;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use Illuminate\Support\Facades\DB;

final class CancelDeliveryMissionForCooperativeOrder
{
    public function handle(CooperativeOrderCancelled $event): void
    {
        DB::transaction(function () use ($event): void {
            $mission = DeliveryMission::query()
                ->where('cooperative_order_id', $event->cooperativeOrderId)
                ->lockForUpdate()
                ->first();

            if ($mission === null || $mission->status !== 'awaiting_pickup') {
                return;
            }

            $mission->forceFill(['status' => 'cancelled'])->save();

            DeliveryShipmentEvent::query()->create([
                'delivery_mission_id' => (string) $mission->getKey(),
                'event_type' => 'cancelled',
                'actor_user_id' => $event->actorUserId,
                'metadata' => ['reason' => $event->reason, 'source' => 'orders.root_cancellation'],
                'occurred_at' => now(),
            ]);
        }, 3);
    }
}
