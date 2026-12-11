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
        $now = now();

        $ids = DB::table('finance_invoice_email_dispatches')
            ->where(function ($query) use ($now): void {
                $query->where(function ($due) use ($now): void {
                    $due->whereIn('status', ['pending', 'failed'])
                        ->where(function ($available) use ($now): void {
                            $available->whereNull('available_at')->orWhere('available_at', '<=', $now);
                        })
                        ->where(function ($enqueued) use ($now): void {
                            $enqueued->whereNull('last_enqueued_at')
                                ->orWhere('last_enqueued_at', '<=', $now->copy()->subMinutes(15));
                        });
                })->orWhere(function ($expired) use ($now): void {
                    $expired->where('status', 'sending')
                        ->whereNotNull('lease_expires_at')
                        ->where('lease_expires_at', '<=', $now);
                });
            })
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id');

        $queued = 0;

        foreach ($ids as $id) {
            $claimed = DB::table('finance_invoice_email_dispatches')
                ->where('id', $id)
                ->where('status', 'sending')
                ->whereNotNull('lease_expires_at')
                ->where('lease_expires_at', '<=', $now)
                ->update([
                    'status' => 'failed',
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'available_at' => $now,
                    'last_enqueued_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($claimed !== 1) {
                $claimed = DB::table('finance_invoice_email_dispatches')
                    ->where('id', $id)
                    ->whereIn('status', ['pending', 'failed'])
                    ->where(function ($available) use ($now): void {
                        $available->whereNull('available_at')->orWhere('available_at', '<=', $now);
                    })
                    ->where(function ($enqueued) use ($now): void {
                        $enqueued->whereNull('last_enqueued_at')
                            ->orWhere('last_enqueued_at', '<=', $now->copy()->subMinutes(15));
                    })
                    ->update([
                        'last_enqueued_at' => $now,
                        'updated_at' => $now,
                    ]);
            }

            // Compare-and-set prevents concurrent publishers from reserving
            // the same due dispatch. Active sending leases are never eligible.
            if ($claimed !== 1) {
                continue;
            }

            try {
                SendInvoiceIssuedEmail::dispatch((string) $id);
                $queued++;
            } catch (Throwable $exception) {
                DB::table('finance_invoice_email_dispatches')
                    ->where('id', $id)
                    ->whereIn('status', ['pending', 'failed'])
                    ->whereNull('lease_token')
                    ->update([
                        'last_enqueued_at' => null,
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
