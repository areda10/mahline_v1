<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Console\Commands;

use App\Domains\Delivery\Events\DeliveryCodCollected;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PublishDeliveryCodOutbox extends Command
{
    protected $signature = 'delivery:publish-cod-outbox {--limit=100}';

    protected $description = 'Retry committed COD collection events that Finance has not processed yet.';

    public function handle(): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $ids = DB::table('delivery_cod_event_outbox')
            ->where('status', 'pending')
            ->where('available_at', '<=', now())
            ->orderBy('created_at')
            ->limit($limit)
            ->pluck('id');

        $published = 0;
        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id, &$published): void {
                    $message = DB::table('delivery_cod_event_outbox')
                        ->where('id', $id)
                        ->where('status', 'pending')
                        ->where('available_at', '<=', now())
                        ->lockForUpdate()
                        ->first();

                    if ($message === null) {
                        return;
                    }

                    event(new DeliveryCodCollected((array) json_decode($message->payload, true, 512, JSON_THROW_ON_ERROR)));

                    DB::table('delivery_cod_event_outbox')
                        ->where('id', $id)
                        ->update([
                            'status' => 'published',
                            'attempts' => DB::raw('attempts + 1'),
                            'published_at' => now(),
                            'last_error' => null,
                            'updated_at' => now(),
                        ]);

                    $published++;
                }, 3);
            } catch (Throwable $exception) {
                DB::table('delivery_cod_event_outbox')
                    ->where('id', $id)
                    ->where('status', 'pending')
                    ->update([
                        'attempts' => DB::raw('attempts + 1'),
                        'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                        'available_at' => now()->addMinutes(5),
                        'updated_at' => now(),
                    ]);

                report($exception);
            }
        }

        $this->info(sprintf('%d COD event(s) replayed successfully.', $published));

        return self::SUCCESS;
    }
}
