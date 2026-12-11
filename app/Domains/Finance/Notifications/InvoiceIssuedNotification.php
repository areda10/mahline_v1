<?php

declare(strict_types=1);

namespace App\Domains\Finance\Notifications;

use App\Domains\Finance\Models\Invoice;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class InvoiceIssuedNotification extends Notification
{
    public function __construct(private readonly Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $snapshot = $this->invoice->snapshot ?? [];
        $locale = $this->recipientLocale($notifiable);

        return [
            'domain' => 'finance',
            'event' => 'finance.invoice.issued',
            'title' => Lang::get('notifications.invoice_issued_title', [], $locale),
            'message' => Lang::get('notifications.invoice_issued_message', [
                'number' => $this->invoice->number,
                'amount' => mahline_money($this->invoice->grand_total, 'MAD', $locale),
            ], $locale),
            'invoice_id' => (string) $this->invoice->getKey(),
            'invoice_number' => (string) $this->invoice->number,
            'order_id' => (string) $this->invoice->order_id,
            'cooperative_order_id' => (string) $this->invoice->cooperative_order_id,
            'cooperative_id' => (string) $this->invoice->cooperative_id,
            'cooperative_order_reference' => $snapshot['cooperative_order_reference'] ?? null,
            'url' => route('customer.finance.invoices.show', (string) $this->invoice->getKey(), absolute: false),
        ];
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
