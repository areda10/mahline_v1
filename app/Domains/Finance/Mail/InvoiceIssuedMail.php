<?php

declare(strict_types=1);

namespace App\Domains\Finance\Mail;

use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Services\InvoicePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Lang;

final class InvoiceIssuedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function build(): self
    {
        $this->invoice->loadMissing('lines');

        $snapshot = is_array($this->invoice->snapshot) ? $this->invoice->snapshot : [];
        $customerLocale = $snapshot['customer_locale'] ?? 'fr';
        $locale = is_string($customerLocale) && in_array($customerLocale, ['fr', 'ar', 'en'], true)
            ? $customerLocale
            : 'fr';
        $this->locale($locale);

        return $this->subject(Lang::get('finance.invoice_email_subject', ['number' => $this->invoice->number], $locale))
            ->view('finance.emails.invoice-issued')
            ->with(['invoice' => $this->invoice])
            ->attachData(
                app(InvoicePdfService::class)->render($this->invoice, $locale),
                $this->invoice->number.'.pdf',
                ['mime' => 'application/pdf'],
            );
    }
}
