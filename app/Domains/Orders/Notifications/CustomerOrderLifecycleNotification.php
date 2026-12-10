<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerOrderLifecycleNotification extends Notification
{
    public function __construct(
        private readonly Order $order,
        private readonly string $event,
        private readonly string $title,
        private readonly string $message,
        private readonly ?CooperativeOrder $cooperativeOrder = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $locale = $this->recipientLocale($notifiable);
        $cooperativeOrder = $this->cooperativeOrder();

        return [
            'event' => $this->event,
            'title' => Lang::get($this->title, [], $locale),
            'message' => $cooperativeOrder === null
                ? Lang::get($this->message, [], $locale)
                : Lang::get($this->message, [], $locale).' '.Lang::get('notifications.suborder_reference', [], $locale).' '.$cooperativeOrder->reference.'.',
            'order_id' => (string) $this->order->getKey(),
            'order_reference' => (string) $this->order->reference,
            'cooperative_order_id' => $this->cooperativeOrder === null ? null : (string) $cooperativeOrder->getKey(),
            'cooperative_order_reference' => $cooperativeOrder?->reference,
            'cooperative_id' => $this->cooperativeOrder === null ? null : (string) $cooperativeOrder->cooperative_id,
            'url' => route('customer.orders.show', $this->order->getKey(), absolute: false)
                .($this->cooperativeOrder === null ? '' : '#cooperative-order-'.$this->cooperativeOrder->getKey()),
            'priority' => in_array($this->event, ['order.created', 'order.confirmed'], true) ? 'high' : 'medium',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->recipientLocale($notifiable);
        $cooperativeOrder = $this->cooperativeOrder();
        $mail = (new MailMessage)
            ->subject(Lang::get($this->title, [], $locale).' — MAHLINE')
            ->greeting(Lang::get('notifications.mail_greeting', [], $locale))
            ->line(Lang::get($this->message, [], $locale))
            ->line(Lang::get('notifications.order_reference', [], $locale).' '.$this->order->reference);

        if ($cooperativeOrder !== null) {
            $mail->line(Lang::get('notifications.suborder_reference', [], $locale).' '.$cooperativeOrder->reference);
        }

        return $mail
            ->action(Lang::get('notifications.view_order', [], $locale), route('customer.orders.show', $this->order->getKey()))
            ->salutation(Lang::get('notifications.mail_salutation', [], $locale));
    }

    /**
     * Older queued notification payloads may not contain this property.
     * Treat an absent serialized property like the optional null value.
     */
    private function cooperativeOrder(): ?CooperativeOrder
    {
        return isset($this->cooperativeOrder) ? $this->cooperativeOrder : null;
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
