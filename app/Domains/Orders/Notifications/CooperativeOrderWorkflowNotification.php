<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CooperativeOrderWorkflowNotification extends Notification
{
    public function __construct(
        private readonly CooperativeOrder $cooperativeOrder,
        private readonly string $event,
        private readonly string $title,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => Lang::get($this->title, [], $this->recipientLocale($notifiable)),
            'message' => Lang::get($this->message, [], $this->recipientLocale($notifiable)),
            'order_id' => (string) $this->cooperativeOrder->order_id,
            'order_reference' => (string) $this->cooperativeOrder->order?->reference,
            'cooperative_order_id' => (string) $this->cooperativeOrder->getKey(),
            'cooperative_order_reference' => (string) $this->cooperativeOrder->reference,
            'cooperative_id' => (string) $this->cooperativeOrder->cooperative_id,
            'url' => route(
                $notifiable instanceof User && $notifiable->hasRole('super_admin_root')
                    ? 'root.backoffice.orders.cooperative.show'
                    : 'backoffice.orders.cooperative.show',
                $this->cooperativeOrder->getKey(),
            ),
        ];
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
