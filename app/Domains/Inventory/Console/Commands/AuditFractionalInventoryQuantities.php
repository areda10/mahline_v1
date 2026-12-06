<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class AuditFractionalInventoryQuantities extends Command
{
    protected $signature = 'inventory:audit-fractional-quantities {--chunk=500} {--report-limit=100}';

    protected $description = 'Read-only audit of fractional quantities in inventory tables before piece-unit normalization.';

    /**
     * Every persisted quantity/delta/threshold field that must represent whole pieces.
     *
     * @var array<string, list<string>>
     */
    private const QUANTITY_COLUMNS = [
        'inventory_stocks' => [
            'quantity_on_hand',
            'quantity_reserved',
            'quantity_reserved_normal',
            'quantity_reserved_quarantine',
            'quantity_quarantined',
            'quantity_quarantine_authorized',
        ],
        'inventory_reservation_items' => [
            'quantity',
            'quantity_normal',
            'quantity_quarantine',
        ],
        'inventory_movements' => [
            'quantity_delta',
            'reserved_delta',
            'reserved_normal_delta',
            'reserved_quarantine_delta',
            'quarantined_delta',
            'quarantine_authorized_delta',
        ],
        'inventory_quarantines' => [
            'quantity_received',
            'quantity_remaining',
            'quantity_authorized',
        ],
        'inventory_quarantine_authorizations' => [
            'quantity_authorized',
            'quantity_remaining',
            'quantity_reserved',
        ],
        'inventory_reservation_allocations' => [
            'quantity',
        ],
        'inventory_count_items' => [
            'expected_quantity',
            'counted_quantity',
            'difference_quantity',
        ],
        'inventory_count_item_events' => [
            'old_quantity',
            'new_quantity',
        ],
        'inventory_stock_thresholds' => [
            'low_stock_threshold',
        ],
        'inventory_threshold_histories' => [
            'old_threshold',
            'new_threshold',
        ],
        'inventory_alert_episodes' => [
            'available_quantity_at_trigger',
            'threshold_at_trigger',
        ],
    ];

    public function handle(): int
    {
        $chunkSize = max(1, min(5000, (int) $this->option('chunk')));
        $reportLimit = max(1, min(10000, (int) $this->option('report-limit')));
        $findings = 0;
        $reported = 0;
        $scannedColumns = 0;

        foreach (self::QUANTITY_COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                $scannedColumns++;

                DB::table($table)
                    ->select(['id', $column])
                    ->orderBy('id')
                    ->chunkById($chunkSize, function ($rows) use (
                        $table,
                        $column,
                        $reportLimit,
                        &$findings,
                        &$reported,
                    ): void {
                        foreach ($rows as $row) {
                            $value = $row->{$column};

                            if ($value === null || ! $this->hasNonZeroFractionalPart($value)) {
                                continue;
                            }

                            $findings++;

                            if ($reported < $reportLimit) {
                                $this->line(sprintf(
                                    '%s.%s | id=%s | valeur=%s',
                                    $table,
                                    $column,
                                    (string) $row->id,
                                    (string) $value,
                                ));
                                $reported++;
                            }
                        }
                    });
            }
        }

        $this->newLine();
        $this->info(sprintf('%d colonne(s) de quantité contrôlée(s).', $scannedColumns));

        if ($findings > 0) {
            $this->error(sprintf(
                '%d valeur(s) fractionnaire(s) détectée(s). Aucune donnée n’a été modifiée. Rapport limité à %d ligne(s).',
                $findings,
                $reported,
            ));

            return self::FAILURE;
        }

        $this->info('Aucune quantité fractionnaire détectée. Aucune donnée n’a été modifiée.');

        return self::SUCCESS;
    }

    private function hasNonZeroFractionalPart(int|float|string $value): bool
    {
        $decimal = trim((string) $value);

        if (! str_contains($decimal, '.')) {
            return false;
        }

        [, $fraction] = explode('.', $decimal, 2);

        return trim($fraction, '0') !== '';
    }
}
