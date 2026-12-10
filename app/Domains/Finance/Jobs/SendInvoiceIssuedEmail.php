<?php

declare(strict_types=1);

namespace App\Domains\Finance\Jobs;

use App\Domains\Finance\Mail\InvoiceIssuedMail;
use App\Domains\Finance\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class SendInvoiceIssuedEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public int $timeout = 60;

    public bool $failOnTimeout = true;

    public int $uniqueFor = 180;

    private const LEASE_SECONDS = 180;

    private ?string $leaseToken = null;

    public function __construct(public readonly string $dispatchId) {}

    public function uniqueId(): string
    {
        return $this->dispatchId;
    }

    public function handle(): void
    {
        $this->leaseToken = (string) Str::uuid();

        $dispatch = DB::transaction(function (): ?object {
            $row = DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->lockForUpdate()
                ->first();

            if (
                $row === null
                || ! in_array($row->status, ['pending', 'failed'], true)
            ) {
                return null;
            }

            $claimed = DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->whereIn('status', ['pending', 'failed'])
                ->update([
                    'status' => 'sending',
                    'lease_token' => $this->leaseToken,
                    'lease_expires_at' => now()->addSeconds(self::LEASE_SECONDS),
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            if ($claimed !== 1) {
                return null;
            }

            return (object) [
                'invoice_id' => (string) $row->invoice_id,
                'recipient_email' => is_string($row->recipient_email) ? trim($row->recipient_email) : '',
            ];
        }, 3);

        if ($dispatch === null) {
            $this->leaseToken = null;

            return;
        }

        try {
            $invoice = Invoice::query()->findOrFail($dispatch->invoice_id);
            $snapshot = is_array($invoice->snapshot) ? $invoice->snapshot : [];
            $recipient = $dispatch->recipient_email !== ''
                ? $dispatch->recipient_email
                : (is_string($snapshot['customer_email'] ?? null) ? trim($snapshot['customer_email']) : '');

            if ($recipient === '') {
                throw new \RuntimeException('Adresse e-mail destinataire absente pour cette facture.');
            }

            // Do not use the affected-row count to prove lease ownership:
            // MySQL may report 0 when recipient_email and updated_at are unchanged
            // at the database column's second-level precision.
            DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->update(['recipient_email' => $recipient]);

            $ownsLease = DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->where('lease_expires_at', '>', now())
                ->exists();

            if (! $ownsLease) {
                return;
            }

            Mail::to($recipient)->send(new InvoiceIssuedMail($invoice));

            DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->where('lease_expires_at', '>', now())
                ->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'last_error' => null,
                    'updated_at' => now(),
                ]);
        } catch (Throwable $exception) {
            $attempts = (int) DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->where('lease_token', $this->leaseToken)
                ->value('attempts');
            $delay = [60, 300, 900][min(max($attempts - 1, 0), 2)];

            DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->update([
                    'status' => 'failed',
                    'available_at' => now()->addSeconds($delay),
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                    'updated_at' => now(),
                ]);

            throw $exception;
        } finally {
            $this->leaseToken = null;
        }
    }

    public function failed(?Throwable $exception): void
    {
        // Never change a dispatch here: after retries, its lease may belong to a
        // newer attempt. handle() releases only the lease token it acquired.
        report($exception ?? new \RuntimeException('Invoice email job failed.'));
    }
}
