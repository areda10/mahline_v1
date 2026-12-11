<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class OrderPreparationStartedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly CooperativeOrder $cooperativeOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $locale = $this->recipientLocale($notifiable);
        $cooperative = (string) ($this->cooperativeOrder->cooperative?->name ?? '');

        return [
            'event' => 'order.preparation_started',
            'title' => Lang::get('notifications.order_preparation_started_title', [], $locale),
            'message' => Lang::get('notifications.order_preparation_started_message', [
                'cooperative' => $cooperative,
                'reference' => $this->cooperativeOrder->reference,
            ], $locale),
            'order_id' => (string) $this->cooperativeOrder->order_id,
            'order_reference' => (string) $this->cooperativeOrder->order?->reference,
            'cooperative_order_id' => (string) $this->cooperativeOrder->getKey(),
            'cooperative_order_reference' => (string) $this->cooperativeOrder->reference,
            'cooperative_id' => (string) $this->cooperativeOrder->cooperative_id,
            'url' => route('customer.orders.show', $this->cooperativeOrder->order_id, absolute: false).'#cooperative-order-'.$this->cooperativeOrder->getKey(),
        ];
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
