<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscResultCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscResultCalculatorTest extends TestCase
{
    private function calculator(): PcscResultCalculator
    {
        return new PcscResultCalculator;
    }

    public function test_calculates_all_class_8_result_stages_and_excess_destination(): void
    {
        $result = $this->calculator()->calculate('normal', [
            'operating_products_71' => '1200.00',
            'operating_expenses_61' => '800.00',
            'financial_products_73' => '100.00',
            'financial_expenses_63' => '30.00',
            'non_current_products_75' => '50.00',
            'non_current_expenses_65' => '20.00',
            'income_taxes_670' => '100.00',
            'merchandise_sales_711' => '400.00',
            'resale_purchases_611' => '250.00',
        ]);

        self::assertSame('150.00', $result['8110']);
        self::assertSame('400.00', $result['8100']);
        self::assertSame('70.00', $result['8300']);
        self::assertSame('470.00', $result['8400']);
        self::assertSame('30.00', $result['8500']);
        self::assertSame('500.00', $result['8600']);
        self::assertSame('400.00', $result['8800']);
        self::assertSame('1191', $result['closing_result_account']);
        self::assertSame('400.00', $result['closing_result_amount']);
        self::assertSame('excedent', $result['result_classification']);
    }

    public function test_calculates_deficit_and_uses_account_1199(): void
    {
        $result = $this->calculator()->calculate('simplified', [
            'operating_products_71' => '500.00',
            'operating_expenses_61' => '700.00',
            'financial_products_73' => '20.00',
            'financial_expenses_63' => '50.00',
            'non_current_products_75' => '10.00',
            'non_current_expenses_65' => '20.00',
            'income_taxes_670' => '60.00',
        ]);

        self::assertSame('-200.00', $result['8100']);
        self::assertSame('-30.00', $result['8300']);
        self::assertSame('-230.00', $result['8400']);
        self::assertSame('-10.00', $result['8500']);
        self::assertSame('-240.00', $result['8600']);
        self::assertSame('-300.00', $result['8800']);
        self::assertSame('1199', $result['closing_result_account']);
        self::assertSame('300.00', $result['closing_result_amount']);
        self::assertSame('deficit', $result['result_classification']);
    }

    public function test_zero_result_has_no_automatic_closing_destination(): void
    {
        $result = $this->calculator()->calculate('normal', [
            'operating_products_71' => '100.00',
            'operating_expenses_61' => '100.00',
        ]);

        self::assertSame('0.00', $result['8800']);
        self::assertNull($result['closing_result_account']);
        self::assertSame('0.00', $result['closing_result_amount']);
        self::assertSame('zero', $result['result_classification']);
    }

    public function test_signed_tax_balance_is_subtracted_algebraically(): void
    {
        $result = $this->calculator()->calculate('normal', [
            'operating_products_71' => '100.00',
            'operating_expenses_61' => '50.00',
            'income_taxes_670' => '-10.25',
        ]);

        self::assertSame('60.25', $result['8800']);
        self::assertSame('1191', $result['closing_result_account']);
    }

    public function test_optional_8110_requires_both_component_balances(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Optional 8110 margin requires both 711 sales and 611 resale purchases.');

        $this->calculator()->calculate('normal', [
            'merchandise_sales_711' => '100.00',
        ]);
    }

    public function test_rejects_unknown_model_unlisted_inputs_and_malformed_amounts(): void
    {
        try {
            $this->calculator()->calculate('other', []);
            self::fail('Unsupported models must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Unsupported PCSC model.', $exception->getMessage());
        }

        try {
            $this->calculator()->calculate('normal', ['result_8100' => '10.00']);
            self::fail('Unlisted rubric inputs must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Unsupported PCSC result input: result_8100.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate('normal', ['operating_products_71' => 10.25]);
    }
}
