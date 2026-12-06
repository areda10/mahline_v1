<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    private const UNIT_TABLES = [
        'inventory_stocks',
        'inventory_movements',
        'inventory_reservation_items',
    ];

    private const SUPPORTED_LEGACY_UNITS = ['kg', 'g', 'l', 'ml', 'u'];

    /**
     * Every persisted quantity/delta/threshold field must already represent whole pieces.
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
        'inventory_reservation_allocations' => ['quantity'],
        'inventory_count_items' => [
            'expected_quantity',
            'counted_quantity',
            'difference_quantity',
        ],
        'inventory_count_item_events' => ['old_quantity', 'new_quantity'],
        'inventory_stock_thresholds' => ['low_stock_threshold'],
        'inventory_threshold_histories' => ['old_threshold', 'new_threshold'],
        'inventory_alert_episodes' => [
            'available_quantity_at_trigger',
            'threshold_at_trigger',
        ],
    ];

    public function up(): void
    {
        $this->assertWholePieceQuantities();
        $this->assertSupportedUnitCodes();

        foreach (self::UNIT_TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'unit_code')) {
                throw new RuntimeException("Cannot normalize Inventory units: {$tableName}.unit_code is missing.");
            }

            if (! Schema::hasColumn($tableName, 'legacy_unit_code')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('legacy_unit_code', 12)->nullable();
                });
            }

            // Preserve the exact previous code once. Query Builder intentionally bypasses
            // immutable Eloquent model events; this is a controlled schema migration.
            DB::table($tableName)
                ->where('unit_code', '!=', 'u')
                ->whereNull('legacy_unit_code')
                ->update(['legacy_unit_code' => DB::raw('unit_code')]);

            DB::table($tableName)
                ->where('unit_code', '!=', 'u')
                ->update(['unit_code' => 'u']);
        }
    }

    public function down(): void
    {
        foreach (self::UNIT_TABLES as $tableName) {
            if (! Schema::hasTable($tableName)
                || ! Schema::hasColumn($tableName, 'unit_code')
                || ! Schema::hasColumn($tableName, 'legacy_unit_code')) {
                continue;
            }

            DB::table($tableName)
                ->whereNotNull('legacy_unit_code')
                ->update(['unit_code' => DB::raw('legacy_unit_code')]);

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('legacy_unit_code');
            });
        }
    }

    private function assertWholePieceQuantities(): void
    {
        foreach (self::QUANTITY_COLUMNS as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($columns as $columnName) {
                if (! Schema::hasColumn($tableName, $columnName)) {
                    continue;
                }

                DB::table($tableName)
                    ->select(['id', $columnName])
                    ->orderBy('id')
                    ->chunkById(500, function ($rows) use ($tableName, $columnName): void {
                        foreach ($rows as $row) {
                            $value = $row->{$columnName};
                            if ($value === null || ! $this->hasNonZeroFractionalPart((string) $value)) {
                                continue;
                            }

                            throw new RuntimeException(sprintf(
                                'Inventory unit normalization aborted: fractional piece quantity at %s.%s (id=%s, value=%s). Run inventory:audit-fractional-quantities and correct the data explicitly.',
                                $tableName,
                                $columnName,
                                (string) $row->id,
                                (string) $value,
                            ));
                        }
                    });
            }
        }
    }

    private function assertSupportedUnitCodes(): void
    {
        foreach (self::UNIT_TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'unit_code')) {
                continue;
            }

            DB::table($tableName)
                ->select(['id', 'unit_code'])
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($tableName): void {
                    foreach ($rows as $row) {
                        $unitCode = (string) $row->unit_code;
                        if (in_array($unitCode, self::SUPPORTED_LEGACY_UNITS, true)) {
                            continue;
                        }

                        throw new RuntimeException(sprintf(
                            'Inventory unit normalization aborted: unsupported unit code at %s (id=%s, unit_code=%s). Resolve this value explicitly before retrying.',
                            $tableName,
                            (string) $row->id,
                            $unitCode,
                        ));
                    }
                });
        }
    }

    private function hasNonZeroFractionalPart(string $value): bool
    {
        if (! str_contains($value, '.')) {
            return false;
        }

        [, $fraction] = explode('.', $value, 2);

        return trim($fraction, '0') !== '';
    }
};
