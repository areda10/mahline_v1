<?php

declare(strict_types=1);

namespace App\Domains\Orders\Console\Commands;

use App\Domains\Orders\Jobs\DeliverCustomerOrderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PublishCustomerOrderNotificationOutbox extends Command
{
    protected $signature = 'orders:publish-customer-notification-outbox {--limit=100}';

    protected $description = 'Queue pending customer order notifications from the durable outbox.';

    public function handle(): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $now = now();
        $ids = DB::table('customer_order_notification_outbox')
            ->where(function ($query) use ($now): void {
                $query->where(function ($due) use ($now): void {
                    $due->whereIn('status', ['pending', 'failed'])
                        ->where('available_at', '<=', $now);
                })->orWhere(function ($stale) use ($now): void {
                    $stale->where('status', 'queued')
                        ->where('updated_at', '<=', $now->copy()->subMinutes(10));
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
            $claimed = DB::table('customer_order_notification_outbox')
                ->where('id', $id)
                ->where(function ($query) use ($now): void {
                    $query->where(function ($due) use ($now): void {
                        $due->whereIn('status', ['pending', 'failed'])
                            ->where('available_at', '<=', $now);
                    })->orWhere(function ($stale) use ($now): void {
                        $stale->where('status', 'queued')
                            ->where('updated_at', '<=', $now->copy()->subMinutes(10));
                    })->orWhere(function ($expired) use ($now): void {
                        $expired->where('status', 'sending')
                            ->whereNotNull('lease_expires_at')
                            ->where('lease_expires_at', '<=', $now);
                    });
                })
                ->update([
                    'status' => 'queued',
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'updated_at' => $now,
                ]);

            // Compare-and-set: only one concurrent publisher can reserve this row.
            if ($claimed !== 1) {
                continue;
            }

            try {
                DeliverCustomerOrderNotification::dispatch((string) $id);
                $queued++;
            } catch (Throwable $exception) {
                DB::table('customer_order_notification_outbox')
                    ->where('id', $id)
                    ->where('status', 'queued')
                    ->whereNull('lease_token')
                    ->update([
                        'status' => 'pending',
                        'attempts' => DB::raw('attempts + 1'),
                        'available_at' => now()->addMinute(),
                        'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                        'updated_at' => now(),
                    ]);
                report($exception);
            }
        }

        $this->info(sprintf('%d customer order notification(s) queued.', $queued));

        return self::SUCCESS;
    }
}
