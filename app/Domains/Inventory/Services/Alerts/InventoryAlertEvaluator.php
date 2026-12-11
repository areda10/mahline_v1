<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services\Alerts;

use App\Domains\Inventory\Models\InventoryAlertEpisode;
use App\Domains\Inventory\Models\InventoryOutboxMessage;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Models\InventoryStockThreshold;

final class InventoryAlertEvaluator
{
    public function evaluate(InventoryStock $stock): void
    {
        $stock = InventoryStock::query()->whereKey($stock->getKey())->lockForUpdate()->firstOrFail();
        $availablePieces = $stock->availablePieces();
        $threshold = InventoryStockThreshold::query()->where('stock_id', $stock->getKey())->first();
        $thresholdPieces = $threshold === null ? null : (int) $threshold->low_stock_threshold;

        $this->syncEpisode(
            $stock,
            'out_of_stock',
            $availablePieces === 0,
            $availablePieces,
            $thresholdPieces,
        );

        $this->syncEpisode(
            $stock,
            'low_stock',
            $availablePieces > 0 && $thresholdPieces !== null && $thresholdPieces > 0 && $availablePieces <= $thresholdPieces,
            $availablePieces,
            $thresholdPieces,
        );
    }

    private function syncEpisode(
        InventoryStock $stock,
        string $type,
        bool $shouldBeActive,
        int $availablePieces,
        ?int $thresholdPieces,
    ): void {
        $active = InventoryAlertEpisode::query()
            ->where('stock_id', $stock->getKey())
            ->where('alert_type', $type)
            ->whereNull('cleared_at')
            ->lockForUpdate()
            ->first();

        if ($shouldBeActive && $active === null) {
            $episode = InventoryAlertEpisode::query()->create([
                'stock_id' => (string) $stock->getKey(),
                'alert_type' => $type,
                'available_quantity_at_trigger' => (string) $availablePieces,
                'threshold_at_trigger' => $thresholdPieces === null ? null : (string) $thresholdPieces,
                'triggered_at' => now(),
            ]);

            InventoryOutboxMessage::query()->create([
                'event_key' => 'inventory.stock_alert.triggered',
                'payload' => [
                    'episode_id' => (string) $episode->getKey(),
                    'stock_id' => (string) $stock->getKey(),
                    'cooperative_id' => (string) $stock->cooperative_id,
                    'alert_type' => $type,
                    'available_quantity' => (string) $availablePieces,
                    'threshold' => $thresholdPieces === null ? null : (string) $thresholdPieces,
                ],
                'available_at' => now(),
            ]);
        } elseif (! $shouldBeActive && $active !== null) {
            $active->cleared_at = now();
            $active->save();

            InventoryOutboxMessage::query()->create([
                'event_key' => 'inventory.stock_alert.cleared',
                'payload' => [
                    'episode_id' => (string) $active->getKey(),
                    'stock_id' => (string) $stock->getKey(),
                    'cooperative_id' => (string) $stock->cooperative_id,
                    'alert_type' => $type,
                    'available_quantity' => (string) $availablePieces,
                ],
                'available_at' => now(),
            ]);
        }
    }
}
