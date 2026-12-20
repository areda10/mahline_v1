<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscBalanceSheetComparativeCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscBalanceSheetComparativeCalculatorTest extends TestCase
{
    private function report(string $start, string $end, string $assets, string $equity, string $liabilities): array
    {
        return [
            'cooperative_id' => 'coop-1',
            'currency' => 'MAD',
            'starts_on' => $start,
            'ends_on' => $end,
            'groups' => ['assets' => $assets, 'equity' => $equity, 'liabilities' => $liabilities],
            'total_assets' => $assets,
            'total_equity_and_liabilities' => $this->sum($equity, $liabilities),
            'is_balanced' => true,
            'mapping_version' => 'BS-'.substr($start, 0, 4),
            'chart_version_id' => 'chart-'.substr($start, 0, 4),
        ];
    }

    private function sum(string $left, string $right): string
    {
        $toCents = static function (string $amount): int {
            [$units, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

            return ((int) $units * 100) + (int) str_pad($fraction, 2, '0');
        };
        $cents = $toCents($left) + $toCents($right);

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function test_calculates_variations_between_two_approved_aggregate_balance_sheets(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '1000.00', '700.00', '300.00');
        $current = $this->report('2026-01-01', '2026-12-31', '1250.00', '850.00', '400.00');

        $result = (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);

        self::assertSame('250.00', $result['groups']['assets']['variation']);
        self::assertSame('150.00', $result['groups']['equity']['variation']);
        self::assertSame('100.00', $result['groups']['liabilities']['variation']);
        self::assertSame('250.00', $result['total_assets']['variation']);
        self::assertSame('250.00', $result['total_equity_and_liabilities']['variation']);
        self::assertSame('BS-2025', $result['prior_mapping_version']);
        self::assertSame('BS-2026', $result['current_mapping_version']);
        self::assertFalse($result['posting_performed']);
    }

    public function test_supports_negative_variations(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '1000.00', '700.00', '300.00');
        $current = $this->report('2026-01-01', '2026-12-31', '900.00', '650.00', '250.00');

        $result = (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);

        self::assertSame('-100.00', $result['total_assets']['variation']);
        self::assertSame('-50.00', $result['groups']['equity']['variation']);
    }

    public function test_rejects_different_cooperatives_or_currencies(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '100.00', '80.00', '20.00');
        $current['cooperative_id'] = 'coop-2';

        $this->expectException(InvalidArgumentException::class);
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }

    public function test_rejects_different_currencies(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '100.00', '80.00', '20.00');
        $current['currency'] = 'EUR';

        $this->expectException(InvalidArgumentException::class);
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }

    public function test_rejects_totals_that_do_not_reconcile_with_groups(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '100.00', '80.00', '20.00');
        $current['total_assets'] = '101.00';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Comparative balance-sheet totals must reconcile with their reported groups.');
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }

    public function test_rejects_overlapping_periods(): void
    {
        $prior = $this->report('2025-01-01', '2026-06-30', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '100.00', '80.00', '20.00');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Comparative balance-sheet periods must be valid and non-overlapping, with the prior period first.');
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }

    public function test_rejects_an_unbalanced_period(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '100.00', '80.00', '20.00');
        $current['is_balanced'] = false;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Comparative balance-sheet generation requires both periods to be balanced.');
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }

    public function test_rejects_invalid_and_oversized_amounts(): void
    {
        $prior = $this->report('2025-01-01', '2025-12-31', '100.00', '80.00', '20.00');
        $current = $this->report('2026-01-01', '2026-12-31', '99999999999999.00', '80.00', '20.00');

        $this->expectException(InvalidArgumentException::class);
        (new PcscBalanceSheetComparativeCalculator)->calculate($prior, $current);
    }
}
