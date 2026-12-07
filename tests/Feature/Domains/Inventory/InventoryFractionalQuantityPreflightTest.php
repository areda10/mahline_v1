<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Models\InventoryStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryFractionalQuantityPreflightTest extends TestCase
{
    use RefreshDatabase;

    public function test_preflight_fails_and_preserves_a_fractional_historical_quantity(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $stockableId = (string) Str::ulid();
        DB::table('inventory_stocks')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'ml',
            'quantity_on_hand' => '12.500',
            'quantity_reserved' => '0.000',
            'quantity_reserved_normal' => '0.000',
            'quantity_reserved_quarantine' => '0.000',
            'quantity_quarantined' => '0.000',
            'quantity_quarantine_authorized' => '0.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $exitCode = Artisan::call('inventory:audit-fractional-quantities');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('inventory_stocks.quantity_on_hand', $output);
        $this->assertStringContainsString('12.500', $output);
        $this->assertSame('12.500', DB::table('inventory_stocks')->where('stockable_id', $stockableId)->value('quantity_on_hand'));
        $this->assertSame('ml', DB::table('inventory_stocks')->where('stockable_id', $stockableId)->value('unit_code'));
    }

    public function test_preflight_succeeds_when_persisted_inventory_quantities_are_whole_pieces(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '12.000',
            'quantity_reserved' => '2.000',
        ]);

        $exitCode = Artisan::call('inventory:audit-fractional-quantities');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Aucune quantité fractionnaire détectée', $output);
        $this->assertSame('12.000', $stock->fresh()->quantity_on_hand);
        $this->assertSame('2.000', $stock->fresh()->quantity_reserved);
    }
}
