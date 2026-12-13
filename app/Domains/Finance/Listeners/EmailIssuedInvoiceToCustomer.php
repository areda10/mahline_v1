<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Jobs\SendInvoiceIssuedEmail;
use App\Domains\Finance\Notifications\InvoiceIssuedNotification;
use App\Domains\Finance\Services\InvoiceIssuanceService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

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
            DB::transaction(function () use ($customer, $invoice): void {
                $notificationInserted = DB::table('finance_invoice_notification_dispatches')->insertOrIgnore([
                    'id' => (string) Str::ulid(),
                    'invoice_id' => $invoice->getKey(),
                    'dispatched_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($notificationInserted === 1) {
                    // Database notification and idempotency marker commit atomically.
                    $customer->notify(new InvoiceIssuedNotification($invoice));
                }
            });
        }

        $email = $event->snapshot['customer_email'] ?? null;
        if (! is_string($email) || trim($email) === '') {
            return;
        }

        $dispatchId = (string) Str::ulid();
        $inserted = DB::table('finance_invoice_email_dispatches')->insertOrIgnore([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => trim($email),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'last_enqueued_at' => now(),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted !== 1) {
            return;
        }

        try {
            SendInvoiceIssuedEmail::dispatch($dispatchId);
        } catch (Throwable $exception) {
            DB::table('finance_invoice_email_dispatches')
                ->where('id', $dispatchId)
                ->where('status', '!=', 'sent')
                ->update([
                    'last_enqueued_at' => null,
                    'available_at' => now()->addMinutes(5),
                    'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                    'updated_at' => now(),
                ]);

            report($exception);
        }
    }
}
