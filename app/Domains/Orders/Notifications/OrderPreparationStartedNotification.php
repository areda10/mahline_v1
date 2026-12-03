<?php

declare(strict_types=1);

namespace App\Domains\Orders\Notifications;

use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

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
        return [
            'event' => 'order.preparation_started',
            'title' => 'La préparation de votre sous-commande a commencé',
            'message' => 'La coopérative '.(string) ($this->cooperativeOrder->cooperative?->name ?? 'concernée').' prépare actuellement votre sous-commande '.$this->cooperativeOrder->reference.'.',
            'order_id' => (string) $this->cooperativeOrder->order_id,
            'order_reference' => (string) $this->cooperativeOrder->order?->reference,
            'cooperative_order_id' => (string) $this->cooperativeOrder->getKey(),
            'cooperative_order_reference' => (string) $this->cooperativeOrder->reference,
            'cooperative_id' => (string) $this->cooperativeOrder->cooperative_id,
            'url' => route('customer.orders.show', $this->cooperativeOrder->order_id, absolute: false).'#cooperative-order-'.$this->cooperativeOrder->getKey(),
        ];
    }
}
