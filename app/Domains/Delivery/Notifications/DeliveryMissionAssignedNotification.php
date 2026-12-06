<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Notifications;

use App\Domains\Delivery\Models\DeliveryMission;
use Illuminate\Notifications\Notification;

final class DeliveryMissionAssignedNotification extends Notification
{
    public function __construct(private readonly DeliveryMission $mission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $suborder = $this->mission->cooperativeOrder;

        return [
            'domain' => 'delivery',
            'event' => 'delivery.mission.assigned',
            'title' => 'Nouvelle mission de livraison',
            'message' => 'La mission de la sous-commande '.(string) $suborder?->reference.' vous a été attribuée.',
            'delivery_mission_id' => (string) $this->mission->getKey(),
            'cooperative_order_id' => (string) $this->mission->cooperative_order_id,
            'cooperative_order_reference' => (string) $suborder?->reference,
            'order_id' => (string) $suborder?->order_id,
            'url' => route('delivery.missions.show', (string) $this->mission->getKey(), absolute: false),
        ];
    }
}
