<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Pure PCSC class 8 result calculator.
 *
 * Inputs are signed natural-balance totals already aggregated from a validated
 * trial balance. This service calculates the result accounts only; it never
 * creates, posts, or reverses journal entries.
 */
final class PcscResultCalculator
{
    /**
     * R8-03 through R8-10:
     * 8100 = 71 - 61
     * 8300 = 73 - 63
     * 8400 = 8100 + 8300
     * 8500 = 75 - 65
     * 8600 = 8400 + 8500
     * 8800 = 8600 - 670
     *
     * The closing destination is 1191 for an excess, 1199 for a deficit.
     * A zero result has no closing destination.
     *
     * @param  array<string, string>  $rubricBalances
     * @return array{
     *     model:string,
     *     8110:?string,
     *     8100:string,
     *     8300:string,
     *     8400:string,
     *     8500:string,
     *     8600:string,
     *     8800:string,
     *     closing_result_account:?string,
     *     closing_result_amount:string,
     *     result_classification:string
     * }
     */
    public function calculate(string $model, array $rubricBalances): array
    {
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC model.');
        }

        $allowedRubrics = [
            'operating_products_71',
            'operating_expenses_61',
            'financial_products_73',
            'financial_expenses_63',
            'non_current_products_75',
            'non_current_expenses_65',
            'income_taxes_670',
            'merchandise_sales_711',
            'resale_purchases_611',
        ];

        foreach (array_keys($rubricBalances) as $rubric) {
            if (! in_array($rubric, $allowedRubrics, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported PCSC result input: %s.', (string) $rubric));
            }
        }

        $hasMerchandiseSales = array_key_exists('merchandise_sales_711', $rubricBalances);
        $hasResalePurchases = array_key_exists('resale_purchases_611', $rubricBalances);
        if ($hasMerchandiseSales !== $hasResalePurchases) {
            throw new InvalidArgumentException('Optional 8110 margin requires both 711 sales and 611 resale purchases.');
        }

        $balance = fn (string $rubric): int => $this->toSignedCents($rubricBalances[$rubric] ?? '0.00');
        $grossMargin = $hasMerchandiseSales
            ? $balance('merchandise_sales_711') - $balance('resale_purchases_611')
            : null;

        $operatingResult = $balance('operating_products_71') - $balance('operating_expenses_61');
        $financialResult = $balance('financial_products_73') - $balance('financial_expenses_63');
        $currentResult = $operatingResult + $financialResult;
        $nonCurrentResult = $balance('non_current_products_75') - $balance('non_current_expenses_65');
        $beforeTaxResult = $currentResult + $nonCurrentResult;
        $afterTaxResult = $beforeTaxResult - $balance('income_taxes_670');

        $closingAccount = match (true) {
            $afterTaxResult > 0 => '1191',
            $afterTaxResult < 0 => '1199',
            default => null,
        };

        return [
            'model' => $model,
            '8110' => $grossMargin === null ? null : $this->fromCents($grossMargin),
            '8100' => $this->fromCents($operatingResult),
            '8300' => $this->fromCents($financialResult),
            '8400' => $this->fromCents($currentResult),
            '8500' => $this->fromCents($nonCurrentResult),
            '8600' => $this->fromCents($beforeTaxResult),
            '8800' => $this->fromCents($afterTaxResult),
            'closing_result_account' => $closingAccount,
            'closing_result_amount' => $this->fromCents(abs($afterTaxResult)),
            'result_classification' => match (true) {
                $afterTaxResult > 0 => 'excedent',
                $afterTaxResult < 0 => 'deficit',
                default => 'zero',
            },
        ];
    }

    private function toSignedCents(mixed $amount): int
    {
        if (! is_string($amount) || ! preg_match('/^-?\\d{1,13}(?:\\.\\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Rubric balances must be signed decimal strings with at most two decimals.');
        }

        $negative = str_starts_with($amount, '-');
        $unsigned = $negative ? substr($amount, 1) : $amount;

        return ($negative ? -1 : 1) * $this->toCents($unsigned);
    }

    private function toCents(string $amount): int
    {
        if (! preg_match('/^\\d{1,13}(?:\\.\\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Amounts must be decimal strings with at most two decimals.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0');
    }
}
