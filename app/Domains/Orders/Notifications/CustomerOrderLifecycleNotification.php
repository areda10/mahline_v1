<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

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
        return [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->cooperativeOrder === null
                ? $this->message
                : $this->message.' Sous-commande : '.$this->cooperativeOrder->reference.'.',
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
        $mail = (new MailMessage)
            ->subject($this->title.' — MAHLINE')
            ->greeting('Bonjour,')
            ->line($this->message)
            ->line('Référence de commande : '.$this->order->reference);

        if ($this->cooperativeOrder !== null) {
            $mail->line('Sous-commande : '.$this->cooperativeOrder->reference);
        }

        return $mail
            ->action('Consulter ma commande', route('customer.orders.show', $this->order->getKey()))
            ->salutation('L’équipe MAHLINE');
    }
}
