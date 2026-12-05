<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Mail\InvoiceIssuedMail;
use App\Domains\Finance\Notifications\InvoiceIssuedNotification;
use App\Domains\Finance\Services\InvoiceIssuanceService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class EmailIssuedInvoiceToCustomer
{
    public function __construct(private readonly InvoiceIssuanceService $invoices) {}

    public function handle(CooperativeOrderConfirmedForInvoicing $event): void
    {
        $invoice = $this->invoices->issue($event->snapshot);

        $customer = User::query()
            ->whereKey($invoice->customer_id)
            ->whereHas('roles', static fn ($roles) => $roles->where('slug', 'customer')->where('roles.is_active', true))
            ->first();

        if ($customer !== null) {
            $notificationDispatchId = (string) Str::ulid();
            $notificationInserted = DB::table('finance_invoice_notification_dispatches')->insertOrIgnore([
                'id' => $notificationDispatchId,
                'invoice_id' => $invoice->getKey(),
                'dispatched_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($notificationInserted === 1) {
                $customer->notify(new InvoiceIssuedNotification($invoice));
            }
        }

        $email = $event->snapshot['customer_email'] ?? null;
        if (! is_string($email) || trim($email) === '') {
            return;
        }

        $dispatchId = (string) Str::ulid();
        $inserted = DB::table('finance_invoice_email_dispatches')->insertOrIgnore([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 1) {
            Mail::to($email)->queue((new InvoiceIssuedMail($invoice))->afterCommit());
        }
    }
}
