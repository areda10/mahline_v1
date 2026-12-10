<?php

declare(strict_types=1);

namespace App\Domains\Finance\Console\Commands;

use App\Domains\Finance\Jobs\SendInvoiceIssuedEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class RetryInvoiceEmailDispatches extends Command
{
    protected $signature = 'finance:retry-invoice-emails {--limit=100}';

    protected $description = 'Queue pending and failed invoice email dispatches for delivery or retry.';

    public function handle(): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $ids = DB::table('finance_invoice_email_dispatches')
            ->whereIn('status', ['pending', 'failed', 'sending'])
            ->where(function ($query): void {
                $query->whereNull('available_at')
                    ->orWhere('available_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('last_enqueued_at')
                    ->orWhere('last_enqueued_at', '<=', now()->subMinutes(15));
            })
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id');

        $queued = 0;
        foreach ($ids as $id) {
            try {
                $claimed = DB::table('finance_invoice_email_dispatches')
                    ->where('id', $id)
                    ->whereIn('status', ['pending', 'failed', 'sending'])
                    ->where(function ($query): void {
                        $query->whereNull('last_enqueued_at')
                            ->orWhere('last_enqueued_at', '<=', now()->subMinutes(15));
                    })
                    ->update([
                        'last_enqueued_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($claimed !== 1) {
                    continue;
                }

                SendInvoiceIssuedEmail::dispatch((string) $id);
                $queued++;
            } catch (Throwable $exception) {
                DB::table('finance_invoice_email_dispatches')
                    ->where('id', $id)
                    ->where('status', '!=', 'sent')
                    ->update([
                        'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                        'available_at' => now()->addMinutes(5),
                        'updated_at' => now(),
                    ]);

                report($exception);
            }
        }

        $this->info(sprintf('%d invoice email dispatch(es) queued for processing.', $queued));

        return self::SUCCESS;
    }
}
