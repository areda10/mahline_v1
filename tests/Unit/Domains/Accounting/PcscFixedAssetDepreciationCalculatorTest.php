<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscFixedAssetDepreciationCalculator;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscFixedAssetDepreciationCalculatorTest extends TestCase
{
    public function test_straight_line_schedule_respects_residual_value_and_anniversary_periods(): void
    {
        $result = app(PcscFixedAssetDepreciationCalculator::class)->straightLine([
            'acquisition_cost' => '10000.00',
            'residual_value' => '1000.00',
            'useful_life_years' => 3,
            'in_service_date' => '2026-01-01',
            'as_of_date' => '2028-12-31',
        ]);

        self::assertSame('9000.00', $result['depreciable_base']);
        self::assertSame('9000.00', $result['accumulated_depreciation']);
        self::assertSame('1000.00', $result['net_book_value']);
        self::assertSame('0.00', $result['remaining_depreciable_base']);
        self::assertCount(3, $result['schedule']);
        self::assertSame(['3000.00', '3000.00', '3000.00'], array_column($result['schedule'], 'amount'));
        self::assertSame('2027-01-01', $result['schedule'][1]['period_start']);
        self::assertSame('2027-12-31', $result['schedule'][1]['period_end']);
    }

    public function test_partial_year_is_prorated_by_actual_days_in_the_depreciation_year(): void
    {
        $result = app(PcscFixedAssetDepreciationCalculator::class)->straightLine([
            'acquisition_cost' => '3650.00',
            'residual_value' => '0.00',
            'useful_life_years' => 1,
            'in_service_date' => '2024-07-02',
            'as_of_date' => '2024-12-31',
        ]);

        self::assertSame(183, $result['schedule'][0]['days']);
        self::assertSame(365, $result['schedule'][0]['period_days']);
        self::assertSame('1830.00', $result['accumulated_depreciation']);
        self::assertSame('1820.00', $result['net_book_value']);
    }

    public function test_calendar_year_containing_february_29_uses_366_day_depreciation_year(): void
    {
        $result = app(PcscFixedAssetDepreciationCalculator::class)->straightLine([
            'acquisition_cost' => '3660.00',
            'residual_value' => '0.00',
            'useful_life_years' => 1,
            'in_service_date' => '2024-01-01',
            'as_of_date' => '2024-12-31',
        ]);

        self::assertSame(365, $result['schedule'][0]['days']);
        self::assertSame(366, $result['schedule'][0]['period_days']);
        self::assertSame('3650.00', $result['accumulated_depreciation']);
    }

    public function test_leap_day_anniversary_is_clamped_to_last_day_of_february(): void
    {
        $result = app(PcscFixedAssetDepreciationCalculator::class)->straightLine([
            'acquisition_cost' => '1200.00',
            'residual_value' => '0.00',
            'useful_life_years' => 2,
            'in_service_date' => '2024-02-29',
            'as_of_date' => '2025-02-27',
        ]);

        self::assertSame('2024-02-29', $result['schedule'][0]['period_start']);
        self::assertSame('2025-02-27', $result['schedule'][0]['period_end']);
        self::assertSame(365, $result['schedule'][0]['days']);
        self::assertSame('600.00', $result['accumulated_depreciation']);
    }

    public function test_rounding_remainder_is_absorbed_by_the_final_full_year(): void
    {
        $result = app(PcscFixedAssetDepreciationCalculator::class)->straightLine([
            'acquisition_cost' => '100.00',
            'residual_value' => '0.00',
            'useful_life_years' => 3,
            'in_service_date' => '2026-01-01',
            'as_of_date' => '2028-12-31',
        ]);

        self::assertSame(['33.33', '33.33', '33.34'], array_column($result['schedule'], 'amount'));
        self::assertSame('100.00', $result['accumulated_depreciation']);
        self::assertSame('0.00', $result['net_book_value']);
    }

    public function test_rejects_invalid_financial_and_date_inputs(): void
    {
        $calculator = app(PcscFixedAssetDepreciationCalculator::class);
        $base = [
            'acquisition_cost' => '1000.00',
            'residual_value' => '100.00',
            'useful_life_years' => 5,
            'in_service_date' => '2026-01-01',
            'as_of_date' => '2026-12-31',
        ];

        foreach ([
            array_merge($base, ['residual_value' => '1000.01']),
            array_merge($base, ['useful_life_years' => 0]),
            array_merge($base, ['in_service_date' => '2026-02-30']),
            array_merge($base, ['as_of_date' => '2025-12-31']),
            array_merge($base, ['acquisition_cost' => '1.001']),
        ] as $invalid) {
            try {
                $calculator->straightLine($invalid);
                self::fail('Invalid depreciation inputs must be rejected.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }
}
