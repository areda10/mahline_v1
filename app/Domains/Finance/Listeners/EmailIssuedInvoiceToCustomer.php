<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Mail\InvoiceIssuedMail;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Finance\Services\InvoiceIssuanceService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Support\Facades\Mail;

final class EmailIssuedInvoiceToCustomer
{
    public function __construct(private readonly InvoiceIssuanceService $invoices) {}

    public function handle(CooperativeOrderConfirmedForInvoicing $event): void
    {
        $invoice = $this->invoices->issue($event->snapshot);
        $email = User::query()->whereKey($invoice->customer_id)->value('email');

        if (! is_string($email) || trim($email) === '') {
            return;
        }

        Mail::to($email)->queue(new InvoiceIssuedMail($invoice));
    }
}
