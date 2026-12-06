<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerOrderCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly CooperativeOrder $cooperativeOrder,
        private readonly string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $locale = $this->recipientLocale($notifiable);

        return [
            'event' => 'order.customer_cancelled',
            'title' => Lang::get('notifications.order_cancelled_title', [], $locale),
            'message' => Lang::get('notifications.order_cancelled_message', [
                'reference' => $this->cooperativeOrder->reference,
                'reason' => $this->reason,
            ], $locale),
            'order_id' => (string) $this->cooperativeOrder->order_id,
            'order_reference' => (string) $this->cooperativeOrder->order?->reference,
            'cooperative_order_id' => (string) $this->cooperativeOrder->getKey(),
            'cooperative_order_reference' => (string) $this->cooperativeOrder->reference,
            'cancellation_reason' => $this->reason,
            'priority' => 'high',
            'url' => route('customer.orders.show', $this->cooperativeOrder->order_id, absolute: false).'#cooperative-order-'.$this->cooperativeOrder->getKey(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->recipientLocale($notifiable);

        return (new MailMessage)
            ->subject(Lang::get('notifications.order_cancelled_subject', [], $locale))
            ->greeting(Lang::get('notifications.mail_greeting', [], $locale))
            ->line(Lang::get('notifications.order_cancelled_message', [
                'reference' => $this->cooperativeOrder->reference,
                'reason' => $this->reason,
            ], $locale))
            ->line(Lang::get('notifications.order_reference', [], $locale).' '.$this->cooperativeOrder->order?->reference)
            ->line(Lang::get('notifications.order_cancelled_total', [], $locale))
            ->action(Lang::get('notifications.view_order', [], $locale), route('customer.orders.show', $this->cooperativeOrder->order_id))
            ->salutation(Lang::get('notifications.mail_salutation', [], $locale));
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
