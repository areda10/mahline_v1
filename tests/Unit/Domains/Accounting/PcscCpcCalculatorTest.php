<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscCpcCalculator;
use App\Domains\Accounting\Services\PcscResultCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscCpcCalculatorTest extends TestCase
{
    private function calculator(): PcscCpcCalculator
    {
        return new PcscCpcCalculator(new PcscResultCalculator);
    }

    public function test_builds_cpc_sections_and_reconciles_with_class_eight_result(): void
    {
        $cpc = $this->calculator()->calculate('normal', [
            'operating_products_71' => '1200.00',
            'operating_expenses_61' => '800.00',
            'financial_products_73' => '100.00',
            'financial_expenses_63' => '30.00',
            'non_current_products_75' => '50.00',
            'non_current_expenses_65' => '20.00',
            'income_taxes_670' => '100.00',
        ]);

        self::assertSame('normal', $cpc['model']);
        self::assertSame('1200.00', $cpc['sections']['operating']['products']);
        self::assertSame('800.00', $cpc['sections']['operating']['expenses']);
        self::assertSame('400.00', $cpc['sections']['operating']['net_result']);
        self::assertSame('70.00', $cpc['sections']['financial']['net_result']);
        self::assertSame('470.00', $cpc['sections']['current']['net_result']);
        self::assertSame('30.00', $cpc['sections']['non_current']['net_result']);
        self::assertSame('500.00', $cpc['sections']['before_tax']['net_result']);
        self::assertSame('400.00', $cpc['sections']['after_tax']['net_result']);
        self::assertSame($cpc['result']['8800'], $cpc['sections']['after_tax']['net_result']);
        self::assertSame('explicit_rubric_balances', $cpc['source']);
        self::assertFalse($cpc['posting_performed']);
    }

    public function test_builds_cpc_from_trial_balance_only_with_explicit_versioned_mapping(): void
    {
        $cpc = $this->calculator()->calculateFromTrialBalance('normal', 'reviewed-map-v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'period_debit' => '800.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
        ]);

        self::assertSame('reviewed-map-v1', $cpc['mapping_version']);
        self::assertSame(['6111', '7111'], $cpc['mapped_account_codes']);
        self::assertSame('trial_balance_with_explicit_versioned_mapping', $cpc['source']);
        self::assertSame('400.00', $cpc['sections']['operating']['net_result']);
    }

    public function test_exposes_8110_merchandise_margin_separately_without_double_counting_operating_result(): void
    {
        $cpc = $this->calculator()->calculate('normal', [
            'merchandise_sales_711' => '1200.00',
            'resale_purchases_611' => '800.00',
            'operating_products_71' => '1200.00',
            'operating_expenses_61' => '800.00',
        ]);

        self::assertSame('1200.00', $cpc['sections']['merchandise_margin']['products']);
        self::assertSame('800.00', $cpc['sections']['merchandise_margin']['expenses']);
        self::assertSame('400.00', $cpc['sections']['merchandise_margin']['net_result']);
        self::assertSame('400.00', $cpc['sections']['operating']['net_result']);
        self::assertSame('400.00', $cpc['result']['8100']);
    }

    public function test_8110_does_not_replace_complete_class_71_61_operating_totals(): void
    {
        $cpc = $this->calculator()->calculate('normal', [
            'merchandise_sales_711' => '1200.00',
            'resale_purchases_611' => '800.00',
        ]);

        self::assertSame('400.00', $cpc['result']['8110']);
        self::assertSame('0.00', $cpc['result']['8100']);
    }

    public function test_trial_balance_mapping_builds_8110_and_reconciles_8100_without_double_counting(): void
    {
        $cpc = $this->calculator()->calculateFromTrialBalance('normal', 'margin-v1', [
            ['account_code' => '7111', 'period_debit' => '0.00', 'period_credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'period_debit' => '800.00', 'period_credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'merchandise_sales_711'],
            ['account_code' => '6111', 'rubric' => 'resale_purchases_611'],
        ]);

        self::assertSame('400.00', $cpc['result']['8110']);
        self::assertSame('400.00', $cpc['result']['8100']);
        self::assertSame('400.00', $cpc['sections']['merchandise_margin']['net_result']);
        self::assertSame('400.00', $cpc['sections']['operating']['net_result']);
        self::assertSame(['6111', '7111'], $cpc['mapped_account_codes']);
    }

    public function test_supports_simplified_model_without_claiming_esg_compliance(): void
    {
        $cpc = $this->calculator()->calculate('simplified', [
            'operating_products_71' => '500.00',
            'operating_expenses_61' => '700.00',
        ]);

        self::assertSame('simplified', $cpc['model']);
        self::assertSame('-200.00', $cpc['sections']['operating']['net_result']);
        self::assertSame('deficit', $cpc['result']['result_classification']);
    }

    public function test_rejects_unknown_rubrics_and_invalid_amounts(): void
    {
        try {
            $this->calculator()->calculate('normal', ['operating_products_72' => '10.00']);
            self::fail('Unknown rubrics must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Unsupported PCSC result input: operating_products_72.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate('normal', ['operating_products_71' => '99999999999999.00']);
    }
}
