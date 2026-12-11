<?php

declare(strict_types=1);

namespace Tests\Framework\Domains\Inventory\Models;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Models\InventoryStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class InventoryStockAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_stock_is_calculated_as_whole_physical_pieces(): void
    {
        $cooperative = Cooperative::factory()->create();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
            'quantity_reserved_normal' => '10.000',
            'quantity_quarantined' => '5.000',
            'quantity_quarantine_authorized' => '2.000',
            'quantity_reserved_quarantine' => '1.000',
        ]);

        self::assertSame(186, $stock->availablePieces());
        self::assertSame('200.000', $stock->fresh()->quantity_on_hand);
    }

    public function test_available_stock_is_zero_while_a_physical_count_session_locks_the_stock(): void
    {
        $cooperative = Cooperative::factory()->create();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) str()->ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '12.000',
        ]);

        $stock->active_count_session_id = (string) str()->ulid();

        self::assertSame(0, $stock->availablePieces());
    }

    public function test_fractional_stock_quantity_is_rejected_in_the_piece_availability_calculation(): void
    {
        $cooperative = Cooperative::factory()->create();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) str()->ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '2.000',
        ]);
        $stock->quantity_on_hand = '2.500';

        $this->expectException(LogicException::class);

        $stock->availablePieces();
    }
}
