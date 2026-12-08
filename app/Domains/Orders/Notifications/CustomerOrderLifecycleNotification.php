<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerOrderLifecycleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Order $order,
        private readonly string $event,
        private readonly string $title,
        private readonly string $message,
        private readonly ?CooperativeOrder $cooperativeOrder = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $locale = $this->recipientLocale($notifiable);

        return [
            'event' => $this->event,
            'title' => Lang::get($this->title, [], $locale),
            'message' => $this->cooperativeOrder === null
                ? Lang::get($this->message, [], $locale)
                : Lang::get($this->message, [], $locale).' '.Lang::get('notifications.suborder_reference', [], $locale).' '.$this->cooperativeOrder->reference.'.',
            'order_id' => (string) $this->order->getKey(),
            'order_reference' => (string) $this->order->reference,
            'cooperative_order_id' => $this->cooperativeOrder === null ? null : (string) $this->cooperativeOrder->getKey(),
            'cooperative_order_reference' => $this->cooperativeOrder?->reference,
            'cooperative_id' => $this->cooperativeOrder === null ? null : (string) $this->cooperativeOrder->cooperative_id,
            'url' => route('customer.orders.show', $this->order->getKey(), absolute: false)
                .($this->cooperativeOrder === null ? '' : '#cooperative-order-'.$this->cooperativeOrder->getKey()),
            'priority' => in_array($this->event, ['order.created', 'order.confirmed'], true) ? 'high' : 'medium',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->recipientLocale($notifiable);
        $mail = (new MailMessage)
            ->subject(Lang::get($this->title, [], $locale).' — MAHLINE')
            ->greeting(Lang::get('notifications.mail_greeting', [], $locale))
            ->line(Lang::get($this->message, [], $locale))
            ->line(Lang::get('notifications.order_reference', [], $locale).' '.$this->order->reference);

        if ($this->cooperativeOrder !== null) {
            $mail->line(Lang::get('notifications.suborder_reference', [], $locale).' '.$this->cooperativeOrder->reference);
        }

        return $mail
            ->action(Lang::get('notifications.view_order', [], $locale), route('customer.orders.show', $this->order->getKey()))
            ->salutation(Lang::get('notifications.mail_salutation', [], $locale));
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
