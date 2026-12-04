<?php

declare(strict_types=1);

namespace App\Domains\Finance\Notifications;

use App\Domains\Finance\Models\CodReceipt;
use Illuminate\Notifications\Notification;

final class CodReceiptIssuedNotification extends Notification
{
    public function __construct(private readonly CodReceipt $receipt) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $snapshot = $this->receipt->snapshot ?? [];

        return [
            'domain' => 'finance',
            'event' => $this->receipt->receipt_type === 'final'
                ? 'finance.cod_receipt.final_issued'
                : 'finance.cod_receipt.partial_issued',
            'title' => $this->receipt->receipt_type === 'final'
                ? 'Reçu COD final disponible'
                : 'Reçu COD de livraison disponible',
            'message' => Lang::get('notifications.cod_receipt_message', [\n                'number' => $this->receipt->number,\n                'amount' => mahline_money($this->receipt->amount, 'MAD', $this->recipientLocale($notifiable)),\n            ], $this->recipientLocale($notifiable)),
            'receipt_id' => (string) $this->receipt->getKey(),
            'receipt_number' => (string) $this->receipt->number,
            'order_id' => (string) $this->receipt->order_id,
            'cooperative_order_id' => isset($snapshot['cooperative_order_id'])
                ? (string) $snapshot['cooperative_order_id']
                : null,
            'url' => route('customer.finance.receipts.show', (string) $this->receipt->getKey(), absolute: false),
        ];
    }
}
