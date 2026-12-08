<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Notifications;

use App\Domains\Delivery\Models\DeliveryMission;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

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
            'title' => Lang::get('notifications.mission_assigned_title', [], $this->recipientLocale($notifiable)),
            'message' => Lang::get('notifications.mission_assigned_message', ['reference' => (string) $suborder?->reference], $this->recipientLocale($notifiable)),
            'delivery_mission_id' => (string) $this->mission->getKey(),
            'cooperative_order_id' => (string) $this->mission->cooperative_order_id,
            'cooperative_order_reference' => (string) $suborder?->reference,
            'order_id' => (string) $suborder?->order_id,
            'url' => route('delivery.missions.show', (string) $this->mission->getKey(), absolute: false),
        ];
    }
    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }

}
