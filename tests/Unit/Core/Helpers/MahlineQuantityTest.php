<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Helpers;

use Tests\TestCase;

final class MahlineQuantityTest extends TestCase
{
    public function test_weight_and_volume_units_always_display_three_decimal_places(): void
    {
        foreach (['kg', 'g', 'ml', 'l'] as $unit) {
            self::assertSame('1.250', mahline_quantity('1.25', $unit, 'en'));
            self::assertSame('0.005', mahline_quantity('0.005', $unit, 'en'));
        }
    }

    public function test_piece_unit_displays_an_integer_without_decimal_places(): void
    {
        self::assertSame('12', mahline_quantity('12.000', 'u', 'en'));
    }

    public function test_unknown_unit_defaults_to_integer_display(): void
    {
        self::assertSame('12', mahline_quantity('12.000', null, 'en'));
    }
}
