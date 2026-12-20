<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscBalanceSheetAccountMapper;
use App\Domains\Accounting\Services\PcscBalanceSheetCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscBalanceSheetCalculatorTest extends TestCase
{
    public function test_aggregates_explicit_groups_and_includes_current_period_result(): void
    {
        $report = (new PcscBalanceSheetCalculator)->calculateFromTrialBalance(
            'BL-TEST-1',
            [
                ['account_code' => '2310', 'closing_debit' => '1000.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
                ['account_code' => '3110', 'closing_debit' => '250.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
                ['account_code' => '1010', 'closing_debit' => '0.00', 'closing_credit' => '900.00', 'normal_balance' => 'credit'],
                ['account_code' => '4410', 'closing_debit' => '0.00', 'closing_credit' => '200.00', 'normal_balance' => 'credit'],
            ],
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '3110', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
                ['account_code' => '4410', 'group' => 'liabilities'],
            ],
            '150.00',
        );

        self::assertSame('1250.00', $report['total_assets']);
        self::assertSame('1050.00', $report['groups']['equity']);
        self::assertSame('200.00', $report['groups']['liabilities']);
        self::assertSame('1250.00', $report['total_equity_and_liabilities']);
        self::assertSame('0.00', $report['balance_difference']);
        self::assertTrue($report['is_balanced']);
        self::assertFalse($report['posting_performed']);
        self::assertSame('provisional_aggregate', $report['presentation_level']);
    }

    public function test_abnormal_natural_balance_reduces_its_explicit_group(): void
    {
        $report = (new PcscBalanceSheetCalculator)->calculateFromTrialBalance(
            'BL-TEST-2',
            [
                ['account_code' => '2310', 'closing_debit' => '100.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
                ['account_code' => '2311', 'closing_debit' => '0.00', 'closing_credit' => '20.00', 'normal_balance' => 'debit'],
                ['account_code' => '1010', 'closing_debit' => '0.00', 'closing_credit' => '80.00', 'normal_balance' => 'credit'],
            ],
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '2311', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
            ],
        );

        self::assertSame('80.00', $report['groups']['assets']);
        self::assertSame('80.00', $report['groups']['equity']);
        self::assertTrue($report['is_balanced']);
    }

    public function test_includes_a_negative_current_period_result_in_equity(): void
    {
        $report = (new PcscBalanceSheetCalculator)->calculateFromTrialBalance(
            'BL-LOSS-1',
            [
                ['account_code' => '2310', 'closing_debit' => '100.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
                ['account_code' => '1010', 'closing_debit' => '0.00', 'closing_credit' => '120.00', 'normal_balance' => 'credit'],
            ],
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
            ],
            '-20.00',
        );

        self::assertSame('-20.00', $report['current_period_result']);
        self::assertSame('100.00', $report['groups']['equity']);
        self::assertSame('100.00', $report['total_equity_and_liabilities']);
        self::assertTrue($report['is_balanced']);
    }

    public function test_rejects_unmapped_class_one_to_five_account(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No explicit balance-sheet group mapping exists for account 2310.');

        (new PcscBalanceSheetAccountMapper)->map(
            'BL-TEST-3',
            [['account_code' => '2310', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit']],
            [],
        );
    }

    public function test_rejects_duplicate_mappings_and_duplicate_balances(): void
    {
        $mapper = new PcscBalanceSheetAccountMapper;

        try {
            $mapper->map(
                'BL-TEST-4',
                [['account_code' => '2310', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit']],
                [
                    ['account_code' => '2310', 'group' => 'assets'],
                    ['account_code' => '2310', 'group' => 'equity'],
                ],
            );
            self::fail('Duplicate mappings must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Account 2310 has more than one balance-sheet mapping.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate balance-sheet balance for account 2310.');
        $mapper->map(
            'BL-TEST-5',
            [
                ['account_code' => '2310', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
                ['account_code' => '2310', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit'],
            ],
            [['account_code' => '2310', 'group' => 'assets']],
        );
    }

    public function test_rejects_non_balance_sheet_classes_invalid_sides_and_oversized_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PcscBalanceSheetAccountMapper)->map(
            'BL-TEST-6',
            [['account_code' => '6111', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit']],
            [['account_code' => '6111', 'group' => 'assets']],
        );
    }

    public function test_rejects_a_closing_balance_with_both_debit_and_credit_sides(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Account 2310 has an invalid closing debit/credit position.');

        (new PcscBalanceSheetAccountMapper)->map(
            'BL-TEST-8',
            [['account_code' => '2310', 'closing_debit' => '100.00', 'closing_credit' => '10.00', 'normal_balance' => 'debit']],
            [['account_code' => '2310', 'group' => 'assets']],
        );
    }

    public function test_rejects_oversized_closing_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Balance-sheet amounts must be non-negative decimals with at most 13 integer digits and 2 decimals.');

        (new PcscBalanceSheetAccountMapper)->map(
            'BL-TEST-9',
            [['account_code' => '2310', 'closing_debit' => '99999999999999.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit']],
            [['account_code' => '2310', 'group' => 'assets']],
        );
    }

    public function test_rejects_invalid_current_period_result(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PcscBalanceSheetCalculator)->calculateFromTrialBalance(
            'BL-TEST-7',
            [['account_code' => '2310', 'closing_debit' => '10.00', 'closing_credit' => '0.00', 'normal_balance' => 'debit']],
            [['account_code' => '2310', 'group' => 'assets']],
            '99999999999999.00',
        );
    }
}
