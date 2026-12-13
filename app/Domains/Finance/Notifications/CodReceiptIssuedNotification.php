<?php

declare(strict_types=1);

namespace App\Domains\Finance\Notifications;

use App\Domains\Finance\Models\CodReceipt;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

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
        $locale = $this->recipientLocale($notifiable);

        return [
            'domain' => 'finance',
            'event' => $this->receipt->receipt_type === 'final'
                ? 'finance.cod_receipt.final_issued'
                : 'finance.cod_receipt.partial_issued',
            'title' => Lang::get(
                $this->receipt->receipt_type === 'final'
                    ? 'notifications.cod_receipt_final_title'
                    : 'notifications.cod_receipt_partial_title',
                [],
                $locale,
            ),
            'message' => Lang::get('notifications.cod_receipt_message', [
                'number' => $this->receipt->number,
                'amount' => mahline_money($this->receipt->amount, 'MAD', $locale),
            ], $locale),
            'receipt_id' => (string) $this->receipt->getKey(),
            'receipt_number' => (string) $this->receipt->number,
            'order_id' => (string) $this->receipt->order_id,
            'cooperative_order_id' => isset($snapshot['cooperative_order_id'])
                ? (string) $snapshot['cooperative_order_id']
                : null,
            'url' => route('customer.finance.receipts.show', (string) $this->receipt->getKey(), absolute: false),
        ];
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
