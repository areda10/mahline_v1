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
        $ids = DB::table('customer_order_notification_outbox')
            ->where(function ($query): void {
                $query->whereIn('status', ['pending', 'failed'])
                    ->orWhere(function ($stale): void {
                        $stale->whereIn('status', ['sending', 'queued'])
                            ->where('updated_at', '<=', now()->subMinutes(10));
                    });
            })
            ->where('available_at', '<=', now())
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id');

        $queued = 0;
        foreach ($ids as $id) {
            $claimed = DB::table('customer_order_notification_outbox')
                ->where('id', $id)
                ->where(function ($query): void {
                    $query->whereIn('status', ['pending', 'failed'])
                        ->orWhere(function ($stale): void {
                            $stale->whereIn('status', ['sending', 'queued'])
                                ->where('updated_at', '<=', now()->subMinutes(10));
                        });
                })
                ->update([
                    'status' => 'queued',
                    'updated_at' => now(),
                ]);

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
                    ->update([
                        'status' => 'pending',
                        'attempts' => DB::raw('attempts + 1'),
                        'available_at' => now()->addMinutes(1),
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
