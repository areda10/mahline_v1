<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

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
        return [
            'event' => 'order.customer_cancelled',
            'title' => Lang::get('notifications.order_cancelled_title', [], $this->recipientLocale($notifiable)),
            'message' => Lang::get('notifications.order_cancelled_message', [\n                'reference' => $this->cooperativeOrder->reference,\n                'reason' => $this->reason,\n            ], $this->recipientLocale($notifiable)),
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
        return (new MailMessage)
            ->subject('Annulation de votre sous-commande MAHLINE')
            ->greeting('Bonjour,')
            ->line('Votre sous-commande '.$this->cooperativeOrder->reference.' a été annulée à votre demande.')
            ->line('Motif : '.$this->reason)
            ->line('Commande : '.$this->cooperativeOrder->order?->reference)
            ->line('Le total de votre commande a été recalculé.')
            ->action('Consulter ma commande', route('customer.orders.show', $this->cooperativeOrder->order_id))
            ->salutation('L’équipe MAHLINE');
    }
}
