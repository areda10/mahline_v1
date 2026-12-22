<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscCpcAccountMapper;
use App\Domains\Accounting\Services\PcscCpcCalculator;
use App\Domains\Accounting\Services\PcscResultCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscCpcAccountMapperTest extends TestCase
{
    private function mapper(): PcscCpcAccountMapper
    {
        return new PcscCpcAccountMapper;
    }

    public function test_aggregates_trial_balance_by_explicit_rubric_and_normal_side(): void
    {
        $result = $this->mapper()->map('pcsc-cpc-map-v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '7118', 'period_debit' => '10.00', 'period_credit' => '0.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'period_debit' => '800.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
            ['account_code' => '2311', 'period_debit' => '500.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ['account_code' => '7118', 'rubric' => 'operating_products_71'],
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
        ]);

        self::assertSame('pcsc-cpc-map-v1', $result['mapping_version']);
        self::assertSame([
            'operating_expenses_61' => '800.00',
            'operating_products_71' => '1190.00',
        ], $result['rubric_balances']);
        self::assertSame(['6111', '7111', '7118'], $result['mapped_account_codes']);
        self::assertSame('explicit_versioned_account_mapping', $result['source']);
        self::assertFalse($result['posting_performed']);
    }

    public function test_mapped_trial_balance_can_feed_the_cpc_calculator_without_losing_reconciliation(): void
    {
        $mapped = $this->mapper()->map('v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'period_debit' => '800.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
            ['account_code' => '7311', 'period_debit' => '0.00', 'period_credit' => '100.00', 'normal_balance' => 'credit'],
            ['account_code' => '6311', 'period_debit' => '30.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
            ['account_code' => '7511', 'period_debit' => '0.00', 'period_credit' => '50.00', 'normal_balance' => 'credit'],
            ['account_code' => '6511', 'period_debit' => '20.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
            ['account_code' => '6700', 'period_debit' => '100.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
            ['account_code' => '7311', 'rubric' => 'financial_products_73'],
            ['account_code' => '6311', 'rubric' => 'financial_expenses_63'],
            ['account_code' => '7511', 'rubric' => 'non_current_products_75'],
            ['account_code' => '6511', 'rubric' => 'non_current_expenses_65'],
            ['account_code' => '6700', 'rubric' => 'income_taxes_670'],
        ]);

        $cpc = (new PcscCpcCalculator(new PcscResultCalculator))->calculate('normal', $mapped['rubric_balances']);

        self::assertSame('400.00', $cpc['sections']['after_tax']['net_result']);
        self::assertSame($cpc['result']['8800'], $cpc['sections']['after_tax']['net_result']);
    }


    public function test_explicit_merchandise_rubrics_also_feed_operating_totals_once(): void
    {
        $result = $this->mapper()->map('pcsc-cpc-map-v2', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'period_debit' => '800.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'merchandise_sales_711'],
            ['account_code' => '6111', 'rubric' => 'resale_purchases_611'],
        ]);

        self::assertSame('1200.00', $result['rubric_balances']['merchandise_sales_711']);
        self::assertSame('800.00', $result['rubric_balances']['resale_purchases_611']);
        self::assertSame('1200.00', $result['rubric_balances']['operating_products_71']);
        self::assertSame('800.00', $result['rubric_balances']['operating_expenses_61']);
    }


    public function test_keeps_zero_side_of_8110_when_one_mapped_family_has_no_period_activity(): void
    {
        $result = $this->mapper()->map('margin-v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'merchandise_sales_711'],
            ['account_code' => '6111', 'rubric' => 'resale_purchases_611'],
        ]);

        self::assertSame('1200.00', $result['rubric_balances']['merchandise_sales_711']);
        self::assertSame('0.00', $result['rubric_balances']['resale_purchases_611']);
        self::assertSame('1200.00', $result['rubric_balances']['operating_products_71']);
        self::assertSame('0.00', $result['rubric_balances']['operating_expenses_61']);
    }

    public function test_rejects_incomplete_8110_margin_mapping_pair(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The 8110 margin mapping requires both 711 sales and 611 resale-purchase account mappings.');

        $this->mapper()->map('margin-v1', [], [
            ['account_code' => '7111', 'rubric' => 'merchandise_sales_711'],
        ]);
    }

    public function test_rejects_account_codes_that_do_not_belong_to_the_selected_rubric(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Account 7111 does not belong to CPC rubric financial_products_73.');

        $this->mapper()->map('v1', [], [
            ['account_code' => '7111', 'rubric' => 'financial_products_73'],
        ]);
    }

    public function test_income_tax_rubric_accepts_only_the_670_account_family(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Account 6711 does not belong to CPC rubric income_taxes_670.');

        $this->mapper()->map('v1', [], [
            ['account_code' => '6711', 'rubric' => 'income_taxes_670'],
        ]);
    }

    public function test_rejects_unmapped_class_six_or_seven_account_instead_of_silently_omitting_it(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC mapping is missing for class 6/7 account 7129');

        $this->mapper()->map('v1', [
            ['account_code' => '7129', 'period_debit' => '0.00', 'period_credit' => '25.00', 'normal_balance' => 'credit'],
        ], []);
    }

    public function test_rejects_duplicate_account_mapping_and_unknown_rubric(): void
    {
        try {
            $this->mapper()->map('v1', [], [
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ]);
            self::fail('Duplicate mappings must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Account 7111 has more than one CPC mapping.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [], [
            ['account_code' => '7111', 'rubric' => 'operating_products'],
        ]);
    }

    public function test_rejects_duplicate_trial_balance_accounts_and_invalid_natural_side(): void
    {
        $mapping = [['account_code' => '7111', 'rubric' => 'operating_products_71']];
        $balance = ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '10.00', 'normal_balance' => 'credit'];

        try {
            $this->mapper()->map('v1', [$balance, $balance], $mapping);
            self::fail('Duplicate trial balance account codes must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Duplicate trial-balance account code: 7111.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '10.00', 'normal_balance' => 'mixed'],
        ], $mapping);
    }

    public function test_rejects_invalid_amounts_and_missing_mapping_version(): void
    {
        try {
            $this->mapper()->map('', [], []);
            self::fail('A mapping version is mandatory.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('A reviewed CPC mapping version is required.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [
            ['account_code' => '7111', 'period_debit' => '10000000000000.00', 'period_credit' => '0.00', 'normal_balance' => 'credit'],
        ], [['account_code' => '7111', 'rubric' => 'operating_products_71']]);
    }
}
