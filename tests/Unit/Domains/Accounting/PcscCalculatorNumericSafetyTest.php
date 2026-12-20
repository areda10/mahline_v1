<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscEsgCalculator;
use App\Domains\Accounting\Services\PcscResultCalculator;
use App\Domains\Accounting\Services\PcscValueAddedCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscCalculatorNumericSafetyTest extends TestCase
{
    public function test_value_added_calculator_rejects_amount_outside_safe_integer_range(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PcscValueAddedCalculator)->calculate('normal', ['7111' => '99999999999999.00']);
    }

    public function test_ebe_ibe_calculator_rejects_amount_outside_safe_integer_range(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PcscEsgCalculator)->calculateEbeIbe('normal', '0.00', ['7161' => '99999999999999.00']);
    }

    public function test_result_calculator_rejects_amount_outside_safe_integer_range(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PcscResultCalculator)->calculate('normal', ['operating_products_71' => '99999999999999.00']);
    }
}
