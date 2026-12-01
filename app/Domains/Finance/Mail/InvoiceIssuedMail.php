<?php

declare(strict_types=1);

namespace App\Domains\Finance\Mail;

use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Services\InvoicePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class InvoiceIssuedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function build(): self
    {
        $this->invoice->loadMissing('lines');

        return $this->subject('Votre facture '.$this->invoice->number.' — MAHLINE')
            ->view('finance.emails.invoice-issued')
            ->with(['invoice' => $this->invoice])
            ->attachData(
                app(InvoicePdfService::class)->render($this->invoice),
                $this->invoice->number.'.pdf',
                ['mime' => 'application/pdf'],
            );
    }
}
