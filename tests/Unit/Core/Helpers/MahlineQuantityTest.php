<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Helpers;

use Tests\TestCase;

final class MahlineQuantityTest extends TestCase
{
    public function test_mass_and_liquid_units_always_display_three_decimal_places(): void
    {
        foreach (['kg', 'g', 'l', 'ml', 'L'] as $unit) {
            self::assertSame('1.000', mahline_quantity('1', $unit, 'en'));
            self::assertSame('250.000', mahline_quantity('250', $unit, 'en'));
        }
    }

    public function test_piece_unit_displays_quantities_as_integers(): void
    {
        self::assertSame('1', mahline_quantity('1.000', 'u', 'en'));
        self::assertSame('250', mahline_quantity('250.000', 'u', 'en'));
    }

    public function test_unknown_unit_defaults_to_integer_display(): void
    {
        self::assertSame('12', mahline_quantity('12.000', null, 'en'));
    }
}
