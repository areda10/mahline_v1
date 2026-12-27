<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscEticReportService;
use App\Domains\Accounting\Services\PcscEticTemplateRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscEticReportServiceTest extends TestCase
{
    private function service(): PcscEticReportService
    {
        return new PcscEticReportService(new PcscEticTemplateRegistry);
    }

    public function test_builds_fixed_asset_gross_and_depreciation_movements_for_the_period(): void
    {
        $result = $this->service()->fixedAssetSchedules(
            [
                ['reference' => 'A-1', 'label' => 'Machine', 'date' => '2025-01-01', 'amount' => '1000.00', 'account_code' => '2311'],
                ['reference' => 'A-2', 'label' => 'Vehicle', 'date' => '2026-04-01', 'amount' => '500.00', 'account_code' => '2340'],
            ],
            [
                ['reference' => 'A-1', 'date' => '2025-12-31', 'amount' => '100.00', 'account_code' => '2831'],
                ['reference' => 'A-1', 'date' => '2026-06-30', 'amount' => '50.00', 'account_code' => '2831'],
            ],
            [],
            [
                ['reference' => 'A-1', 'date' => '2026-06-30', 'gross' => '1000.00', 'depreciation' => '150.00', 'impairment' => '0.00', 'net_book_value' => '850.00'],
            ],
            '2026-01-01',
            '2026-12-31',
        );

        self::assertSame('1000.00', $result['b2']['data']['opening_gross']);
        self::assertSame('500.00', $result['b2']['data']['increases']);
        self::assertSame('1000.00', $result['b2']['data']['decreases']);
        self::assertSame('500.00', $result['b2']['data']['closing_gross']);
        self::assertSame('100.00', $result['b2bis']['data']['opening_accumulated_depreciation']);
        self::assertSame('50.00', $result['b2bis']['data']['period_allocations']);
        self::assertSame('150.00', $result['b2bis']['data']['decreases_on_disposal']);
        self::assertSame('0.00', $result['b2bis']['data']['closing_accumulated_depreciation']);
        self::assertSame('incomplete', $result['b3']['status']);
        self::assertNull($result['b3']['data']['disposals'][0]['disposal_proceeds']);
    }

    public function test_calculates_b3_gain_or_loss_only_when_proceeds_and_costs_are_recorded(): void
    {
        $result = $this->service()->fixedAssetSchedules(
            [['reference' => 'A-1', 'label' => 'Machine', 'date' => '2025-01-01', 'amount' => '1000.00', 'account_code' => '2311']],
            [['reference' => 'A-1', 'date' => '2026-06-30', 'amount' => '200.00', 'account_code' => '2831']],
            [],
            [[
                'reference' => 'A-1',
                'date' => '2026-06-30',
                'gross' => '1000.00',
                'depreciation' => '200.00',
                'impairment' => '0.00',
                'net_book_value' => '800.00',
                'disposal_proceeds' => '950.00',
                'disposal_costs' => '25.00',
                'disposal_vat' => '190.00',
                'proceeds_journal_entry_id' => '01JGF5M6QW3R8K2N7P4T9V6XAZ',
                'disposal_costs_journal_entry_id' => '01JGF5M6QW3R8K2N7P4T9V6XB',
                'proceeds_entry' => [
                    'status' => 'posted',
                    'date' => '2026-06-30',
                    'currency' => 'MAD',
                    'total_debit' => '1140.00',
                    'total_credit' => '1140.00',
                    'lines' => [
                        ['debit' => '1140.00', 'credit' => '0.00', 'account_code' => '3421'],
                        ['debit' => '0.00', 'credit' => '950.00', 'account_code' => '7111'],
                        ['debit' => '0.00', 'credit' => '190.00', 'account_code' => '4455'],
                    ],
                ],
                'costs_entry' => [
                    'status' => 'posted',
                    'date' => '2026-06-30',
                    'currency' => 'MAD',
                    'total_debit' => '25.00',
                    'total_credit' => '25.00',
                    'lines' => [
                        ['debit' => '25.00', 'credit' => '0.00', 'account_code' => '6512'],
                        ['debit' => '0.00', 'credit' => '25.00', 'account_code' => '5161'],
                    ],
                ],
            ]],
            '2026-01-01',
            '2026-12-31',
        );

        self::assertSame('950.00', $result['b3']['data']['disposals'][0]['disposal_proceeds']);
        self::assertSame('25.00', $result['b3']['data']['disposals'][0]['disposal_costs']);
        self::assertSame('190.00', $result['b3']['data']['disposals'][0]['disposal_vat']);
        self::assertSame('925.00', $result['b3']['data']['disposals'][0]['net_disposal_proceeds_before_tax']);
        self::assertSame('125.00', $result['b3']['data']['disposals'][0]['capital_gain_or_loss']);
        self::assertSame('pending_reconciliation', $result['b3']['status']);
        self::assertSame('totals_reconciled_account_mapping_pending', $result['b3']['data']['disposals'][0]['proceeds_entry_reconciliation']['status']);
        self::assertSame('1140.00', $result['b3']['data']['disposals'][0]['proceeds_entry_reconciliation']['journal_debit']);
        self::assertSame('totals_reconciled_account_mapping_pending', $result['b3']['data']['disposals'][0]['costs_entry_reconciliation']['status']);
        self::assertSame('25.00', $result['b3']['data']['disposals'][0]['costs_entry_reconciliation']['journal_debit']);
        self::assertNotEmpty($result['b3']['limitations']);
    }

    public function test_flags_b3_when_linked_sale_entry_totals_do_not_match_proceeds_and_vat(): void
    {
        $result = $this->service()->fixedAssetSchedules(
            [['reference' => 'A-1', 'label' => 'Machine', 'date' => '2025-01-01', 'amount' => '1000.00', 'account_code' => '2311']],
            [['reference' => 'A-1', 'date' => '2026-06-30', 'amount' => '200.00', 'account_code' => '2831']],
            [],
            [[
                'reference' => 'A-1',
                'date' => '2026-06-30',
                'gross' => '1000.00',
                'depreciation' => '200.00',
                'impairment' => '0.00',
                'net_book_value' => '800.00',
                'disposal_proceeds' => '950.00',
                'disposal_costs' => '25.00',
                'disposal_vat' => '190.00',
                'proceeds_journal_entry_id' => '01JGF5M6QW3R8K2N7P4T9V6XAZ',
                'proceeds_entry' => [
                    'status' => 'posted',
                    'date' => '2026-06-30',
                    'currency' => 'MAD',
                    'total_debit' => '1139.99',
                    'total_credit' => '1139.99',
                    'lines' => [
                        ['debit' => '1139.99', 'credit' => '0.00', 'account_code' => '3421'],
                        ['debit' => '0.00', 'credit' => '949.99', 'account_code' => '7111'],
                        ['debit' => '0.00', 'credit' => '190.00', 'account_code' => '4455'],
                    ],
                ],
            ]],
            '2026-01-01',
            '2026-12-31',
        );

        self::assertSame('reconciliation_failed', $result['b3']['status']);
        self::assertSame('mismatch', $result['b3']['data']['disposals'][0]['proceeds_entry_reconciliation']['status']);
        self::assertSame('1139.99', $result['b3']['data']['disposals'][0]['proceeds_entry_reconciliation']['journal_debit']);
        self::assertSame('missing_or_unavailable', $result['b3']['data']['disposals'][0]['costs_entry_reconciliation']['status']);
    }

    public function test_rejects_a_disposal_snapshot_that_does_not_match_its_asset(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service()->fixedAssetSchedules(
            [['reference' => 'A-1', 'label' => 'Machine', 'date' => '2025-01-01', 'amount' => '1000.00', 'account_code' => '2311']],
            [],
            [],
            [['reference' => 'A-1', 'date' => '2026-06-30', 'gross' => '900.00', 'depreciation' => '0.00', 'impairment' => '0.00', 'net_book_value' => '900.00']],
            '2026-01-01',
            '2026-12-31',
        );
    }

    public function test_rejects_depreciation_for_an_unknown_asset(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service()->fixedAssetSchedules(
            [],
            [['reference' => 'MISSING', 'date' => '2026-06-30', 'amount' => '10.00', 'account_code' => '2831']],
            [],
            [],
            '2026-01-01',
            '2026-12-31',
        );
    }

    public function test_rejects_invalid_or_reversed_periods(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service()->fixedAssetSchedules([], [], [], [], '2026-12-31', '2026-01-01');
    }

    public function test_ignores_future_acquisitions_and_movements_outside_the_report_period(): void
    {
        $result = $this->service()->fixedAssetSchedules(
            [['reference' => 'FUTURE', 'label' => 'Future asset', 'date' => '2027-01-01', 'amount' => '100.00', 'account_code' => '2311']],
            [],
            [],
            [],
            '2026-01-01',
            '2026-12-31',
        );

        self::assertSame('0.00', $result['b2']['data']['closing_gross']);
        self::assertSame([], $result['b2']['data']['assets']);
    }

    public function test_rejects_depreciation_before_the_asset_acquisition(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service()->fixedAssetSchedules(
            [['reference' => 'A-1', 'label' => 'Machine', 'date' => '2026-03-01', 'amount' => '1000.00', 'account_code' => '2311']],
            [['reference' => 'A-1', 'date' => '2026-02-28', 'amount' => '10.00', 'account_code' => '2831']],
            [],
            [],
            '2026-01-01',
            '2026-12-31',
        );
    }

    public function test_rejects_depreciation_recorded_after_asset_disposal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service()->fixedAssetSchedules(
            [['reference' => 'A-1', 'label' => 'Machine', 'date' => '2025-01-01', 'amount' => '1000.00', 'account_code' => '2311']],
            [['reference' => 'A-1', 'date' => '2026-07-01', 'amount' => '50.00', 'account_code' => '2831']],
            [],
            [['reference' => 'A-1', 'date' => '2026-06-30', 'gross' => '1000.00', 'depreciation' => '0.00', 'impairment' => '0.00', 'net_book_value' => '1000.00']],
            '2026-01-01',
            '2026-12-31',
        );
    }
}
