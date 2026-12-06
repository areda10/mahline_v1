<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class InventoryUnitNormalizationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalization_changes_only_unit_codes_and_rollback_restores_legacy_codes(): void
    {
        $migration = require base_path('app/Domains/Inventory/Database/Migrations/2026_12_06_000001_normalize_inventory_unit_codes_to_pieces.php');
        $migration->down();

        $now = now();
        $stockId = (string) Str::ulid();
        $reservationId = (string) Str::ulid();
        $movementId = (string) Str::ulid();
        $cooperativeId = (string) Str::ulid();

        DB::table('inventory_stocks')->insert([
            'id' => $stockId,
            'cooperative_id' => $cooperativeId,
            'stockable_type' => 'product',
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'ml',
            'quantity_on_hand' => '200.000',
            'quantity_reserved' => '2.000',
            'quantity_reserved_normal' => '2.000',
            'quantity_reserved_quarantine' => '0.000',
            'quantity_quarantined' => '0.000',
            'quantity_quarantine_authorized' => '0.000',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inventory_reservations')->insert([
            'id' => $reservationId,
            'cooperative_order_id' => (string) Str::ulid(),
            'cooperative_id' => $cooperativeId,
            'status' => 'active',
            'idempotency_key' => 'unit-normalization-test',
            'reserved_at' => $now,
            'expires_at' => $now->copy()->addDay(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inventory_reservation_items')->insert([
            'id' => (string) Str::ulid(),
            'reservation_id' => $reservationId,
            'stock_id' => $stockId,
            'order_item_id' => (string) Str::ulid(),
            'quantity' => '2.000',
            'quantity_normal' => '2.000',
            'quantity_quarantine' => '0.000',
            'unit_code' => 'ml',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inventory_movements')->insert([
            'id' => $movementId,
            'stock_id' => $stockId,
            'cooperative_id' => $cooperativeId,
            'movement_type' => 'opening_balance',
            'quantity_delta' => '200.000',
            'reserved_delta' => '0.000',
            'reserved_normal_delta' => '0.000',
            'reserved_quarantine_delta' => '0.000',
            'quarantined_delta' => '0.000',
            'quarantine_authorized_delta' => '0.000',
            'balance_before' => json_encode(['quantity_on_hand' => '0.000']),
            'balance_after' => json_encode(['quantity_on_hand' => '200.000']),
            'unit_code' => 'ml',
            'occurred_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration->up();

        $this->assertSame('u', DB::table('inventory_stocks')->where('id', $stockId)->value('unit_code'));
        $this->assertSame('ml', DB::table('inventory_stocks')->where('id', $stockId)->value('legacy_unit_code'));
        $this->assertSame('200.000', (string) DB::table('inventory_stocks')->where('id', $stockId)->value('quantity_on_hand'));
        $this->assertSame('2.000', (string) DB::table('inventory_stocks')->where('id', $stockId)->value('quantity_reserved'));

        $this->assertSame('u', DB::table('inventory_reservation_items')->value('unit_code'));
        $this->assertSame('ml', DB::table('inventory_reservation_items')->value('legacy_unit_code'));
        $this->assertSame('2.000', (string) DB::table('inventory_reservation_items')->value('quantity'));

        $this->assertSame('u', DB::table('inventory_movements')->where('id', $movementId)->value('unit_code'));
        $this->assertSame('ml', DB::table('inventory_movements')->where('id', $movementId)->value('legacy_unit_code'));
        $this->assertSame('200.000', (string) DB::table('inventory_movements')->where('id', $movementId)->value('quantity_delta'));

        $migration->down();

        $this->assertSame('ml', DB::table('inventory_stocks')->where('id', $stockId)->value('unit_code'));
        $this->assertSame('ml', DB::table('inventory_reservation_items')->value('unit_code'));
        $this->assertSame('ml', DB::table('inventory_movements')->where('id', $movementId)->value('unit_code'));
        $this->assertFalse(Schema::hasColumn('inventory_stocks', 'legacy_unit_code'));
    }

    public function test_normalization_aborts_before_schema_or_data_changes_when_fractional_piece_quantity_exists(): void
    {
        $migration = require base_path('app/Domains/Inventory/Database/Migrations/2026_12_06_000001_normalize_inventory_unit_codes_to_pieces.php');
        $migration->down();

        $now = now();
        $stockId = (string) Str::ulid();

        DB::table('inventory_stocks')->insert([
            'id' => $stockId,
            'cooperative_id' => (string) Str::ulid(),
            'stockable_type' => 'product',
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'ml',
            'quantity_on_hand' => '10.500',
            'quantity_reserved' => '0.000',
            'quantity_reserved_normal' => '0.000',
            'quantity_reserved_quarantine' => '0.000',
            'quantity_quarantined' => '0.000',
            'quantity_quarantine_authorized' => '0.000',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            $migration->up();
            $this->fail('A fractional physical quantity must block normalization.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('inventory_stocks.quantity_on_hand', $exception->getMessage());
        }

        $this->assertSame('ml', DB::table('inventory_stocks')->where('id', $stockId)->value('unit_code'));
        $this->assertFalse(Schema::hasColumn('inventory_stocks', 'legacy_unit_code'));
    }
}
