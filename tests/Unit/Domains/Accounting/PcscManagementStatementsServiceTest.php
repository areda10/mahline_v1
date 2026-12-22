<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscEsgCalculator;
use App\Domains\Accounting\Services\PcscManagementStatementsService;
use App\Domains\Accounting\Services\PcscResultCalculator;
use App\Domains\Accounting\Services\PcscValueAddedCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscManagementStatementsServiceTest extends TestCase
{
    private function service(): PcscManagementStatementsService
    {
        return new PcscManagementStatementsService(
            new PcscValueAddedCalculator,
            new PcscEsgCalculator,
            new PcscResultCalculator,
        );
    }

    public function test_orchestrates_value_added_ebe_ibe_and_class_eight_result_without_double_counting(): void
    {
        $result = $this->service()->calculate('normal', [
            '7111' => ['debit' => '0.00', 'credit' => '1000.00'],
            '6111' => ['debit' => '300.00', 'credit' => '0.00'],
            '7161' => ['debit' => '0.00', 'credit' => '100.00'],
            '6161' => ['debit' => '20.00', 'credit' => '0.00'],
            '6171' => ['debit' => '200.00', 'credit' => '0.00'],
        ], [
            'operating_products_71' => '1100.00',
            'operating_expenses_61' => '520.00',
            'financial_products_73' => '10.00',
            'financial_expenses_63' => '5.00',
            'non_current_products_75' => '0.00',
            'non_current_expenses_65' => '0.00',
            'income_taxes_670' => '50.00',
        ]);

        self::assertSame('700.00', $result['value_added']['value_added']);
        self::assertSame('580.00', $result['esg']['ebe_ibe']);
        self::assertSame('585.00', $result['result']['8400']);
        self::assertSame('535.00', $result['result']['8800']);
        self::assertSame('normal', $result['model']);
    }


    public function test_maps_positive_ebe_to_8171_and_never_to_8179(): void
    {
        $result = $this->service()->calculate('normal', [
            '7111' => '1000.00',
            '6111' => '300.00',
            '7161' => '100.00',
            '6161' => '20.00',
            '6171' => '200.00',
        ], [
            'operating_products_71' => '1100.00',
            'operating_expenses_61' => '520.00',
        ]);

        self::assertSame('580.00', $result['result']['8171']);
        self::assertNull($result['result']['8179']);
        self::assertSame('excedent', $result['result']['ebe_ibe_classification']);
    }

    public function test_maps_negative_ebe_to_8179_as_positive_destination_amount(): void
    {
        $result = $this->service()->calculate('simplified', [
            '7111' => '100.00',
            '6111' => '200.00',
        ], [
            'operating_products_71' => '100.00',
            'operating_expenses_61' => '200.00',
        ]);

        self::assertNull($result['result']['8171']);
        self::assertSame('100.00', $result['result']['8179']);
        self::assertSame('insuffisance', $result['result']['ebe_ibe_classification']);
    }

    public function test_zero_ebe_has_no_8171_or_8179_destination(): void
    {
        $result = $this->service()->calculate('normal', [
            '7111' => '100.00',
            '6111' => '100.00',
        ], [
            'operating_products_71' => '100.00',
            'operating_expenses_61' => '100.00',
        ]);

        self::assertNull($result['result']['8171']);
        self::assertNull($result['result']['8179']);
        self::assertSame('zero', $result['result']['ebe_ibe_classification']);
    }

    public function test_rejects_unknown_model_before_running_any_calculator(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported PCSC model.');

        $this->service()->calculate('custom', [], []);
    }

    public function test_keeps_simplified_model_calculators_separate(): void
    {
        $result = $this->service()->calculate('simplified', [
            '7111' => '500.00',
            '6111' => '100.00',
            '7162' => '20.00',
            '6161' => '10.00',
            '6177' => '15.00',
        ], [
            'operating_products_71' => '520.00',
            'operating_expenses_61' => '125.00',
        ]);

        self::assertSame('400.00', $result['value_added']['value_added']);
        self::assertSame('395.00', $result['esg']['ebe_ibe']);
        self::assertSame('395.00', $result['result']['8800']);
    }
}
