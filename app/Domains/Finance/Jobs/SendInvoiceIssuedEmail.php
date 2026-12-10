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
use Throwable;

final class SendInvoiceIssuedEmail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public int $uniqueFor = 3600;

    public function __construct(public readonly string $dispatchId) {}

    public function uniqueId(): string
    {
        return $this->dispatchId;
    }

    public function handle(): void
    {
        $dispatch = DB::transaction(function (): ?object {
            $row = DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->lockForUpdate()
                ->first();

            if ($row === null || $row->status === 'sent') {
                return null;
            }

            if (! is_string($row->recipient_email) || trim($row->recipient_email) === '') {
                throw new \RuntimeException('Adresse e-mail destinataire absente pour cette facture.');
            }

            DB::table('finance_invoice_email_dispatches')
                ->where('id', $this->dispatchId)
                ->update([
                    'status' => 'sending',
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            return (object) [
                'invoice_id' => (string) $row->invoice_id,
                'recipient_email' => is_string($row->recipient_email) ? trim($row->recipient_email) : '',
            ];
        }, 3);

        if ($dispatch === null) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($dispatch->invoice_id);
        $snapshot = is_array($invoice->snapshot) ? $invoice->snapshot : [];
        $recipient = $dispatch->recipient_email !== ''
            ? $dispatch->recipient_email
            : (is_string($snapshot['customer_email'] ?? null) ? trim($snapshot['customer_email']) : '');

        if ($recipient === '') {
            throw new \\RuntimeException('Adresse e-mail destinataire absente pour cette facture.');
        }

        DB::table('finance_invoice_email_dispatches')
            ->where('id', $this->dispatchId)
            ->update(['recipient_email' => $recipient, 'updated_at' => now()]);

        Mail::to($recipient)->send(new InvoiceIssuedMail($invoice));

        DB::table('finance_invoice_email_dispatches')
            ->where('id', $this->dispatchId)
            ->where('status', 'sending')
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
                'last_error' => null,
                'updated_at' => now(),
            ]);
    }

    public function failed(?Throwable $exception): void
    {
        DB::table('finance_invoice_email_dispatches')
            ->where('id', $this->dispatchId)
            ->where('status', '!=', 'sent')
            ->update([
                'status' => 'failed',
                'available_at' => now()->addMinutes(5),
                'last_error' => mb_substr($exception?->getMessage() ?? 'Échec définitif de mise en file.', 0, 4000),
                'updated_at' => now(),
            ]);
    }
}
