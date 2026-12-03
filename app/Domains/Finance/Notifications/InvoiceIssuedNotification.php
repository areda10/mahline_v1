<?php

declare(strict_types=1);

namespace App\Domains\Finance\Notifications;

use App\Domains\Finance\Models\Invoice;
use Illuminate\Notifications\Notification;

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

        return [
            'domain' => 'finance',
            'event' => 'finance.invoice.issued',
            'title' => 'Nouvelle facture disponible',
            'message' => 'Votre facture '.$this->invoice->number.' d’un montant de '.number_format((float) $this->invoice->grand_total, 2, ',', ' ').' MAD est disponible.',
            'invoice_id' => (string) $this->invoice->getKey(),
            'invoice_number' => (string) $this->invoice->number,
            'order_id' => (string) $this->invoice->order_id,
            'cooperative_order_id' => (string) $this->invoice->cooperative_order_id,
            'cooperative_id' => (string) $this->invoice->cooperative_id,
            'cooperative_order_reference' => $snapshot['cooperative_order_reference'] ?? null,
            'url' => route('customer.finance.invoices.show', (string) $this->invoice->getKey(), absolute: false),
        ];
    }
}
