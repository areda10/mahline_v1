<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * PCSC additive CAF and self-financing calculator.
 * Inputs must be classified using reviewed PCSC mappings; no account-prefix inference.
 */
final class PcscSelfFinancingCalculator
{
    private const MAX_CENTS = 999_999_999_999_999;

    /**
     * @param  array<string,mixed>  $inputs
     * @return array<string,mixed>
     */
    public function calculate(array $inputs): array
    {
        $model = $inputs['model'] ?? null;
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC accounting model.');
        }

        $netResult = $this->signedAmount($inputs['net_result'] ?? null, 'net result');
        $disposalProceeds = $this->lines($inputs['disposal_proceeds'] ?? [], 'disposal proceeds');
        $disposedNetBookValues = $this->lines($inputs['disposed_net_book_values'] ?? [], 'disposed net book values');
        $charges = $this->lines($inputs['eligible_depreciation_and_provision_charges'] ?? [], 'eligible depreciation and provision charges');
        $reversals = $this->lines($inputs['eligible_reversals'] ?? [], 'eligible reversals');
        $subsidyReversals = $this->lines($inputs['investment_subsidy_reversals'] ?? [], 'investment subsidy reversals');
        $distributions = $this->lines($inputs['distributions_and_withdrawals'] ?? [], 'distributions and withdrawals');

        $caf = $netResult;
        $caf = $this->safeSubtract($caf, $this->sum($disposalProceeds));
        $caf = $this->safeAdd($caf, $this->sum($disposedNetBookValues));
        $caf = $this->safeAdd($caf, $this->sum($charges));
        $caf = $this->safeSubtract($caf, $this->sum($reversals));
        $caf = $this->safeSubtract($caf, $this->sum($subsidyReversals));

        $distributionTotal = $this->sum($distributions);
        $selfFinancing = $this->safeSubtract($caf, $distributionTotal);

        return [
            'model' => $model,
            'method' => 'pcsc_additive',
            'net_result' => $this->fromCents($netResult),
            'disposal_proceeds' => ['lines' => $disposalProceeds, 'total' => $this->fromCents($this->sum($disposalProceeds)), 'sign' => 'deduction'],
            'disposed_net_book_values' => ['lines' => $disposedNetBookValues, 'total' => $this->fromCents($this->sum($disposedNetBookValues)), 'sign' => 'addition'],
            'eligible_depreciation_and_provision_charges' => ['lines' => $charges, 'total' => $this->fromCents($this->sum($charges)), 'sign' => 'addition'],
            'eligible_reversals' => ['lines' => $reversals, 'total' => $this->fromCents($this->sum($reversals)), 'sign' => 'deduction'],
            'investment_subsidy_reversals' => ['lines' => $subsidyReversals, 'total' => $this->fromCents($this->sum($subsidyReversals)), 'sign' => 'deduction'],
            'caf' => $this->fromCents($caf),
            'distributions_and_withdrawals' => ['lines' => $distributions, 'total' => $this->fromCents($distributionTotal), 'sign' => 'deduction'],
            'self_financing' => $this->fromCents($selfFinancing),
            'stable_resource_code' => 'SELF_FINANCING',
            'source' => 'explicit_reviewed_pcsc_rubric_amounts',
            'posting_performed' => false,
            'publication_ready' => false,
        ];
    }

    /** @return list<array{code:string,label:string,amount:string}> */
    private function lines(mixed $lines, string $field): array
    {
        if (! is_array($lines) || ! array_is_list($lines)) {
            throw new InvalidArgumentException(sprintf('%s must be a list of classified PCSC amounts.', ucfirst($field)));
        }
        $result = [];
        $seen = [];
        foreach ($lines as $line) {
            if (! is_array($line) || ! isset($line['code'], $line['label'], $line['amount'])
                || ! is_string($line['code']) || trim($line['code']) === ''
                || ! is_string($line['label']) || trim($line['label']) === '') {
                throw new InvalidArgumentException(sprintf('Each %s line requires a code, label and amount.', $field));
            }
            $code = trim($line['code']);
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate %s code: %s.', $field, $code));
            }
            $seen[$code] = true;
            $amount = $this->unsignedAmount($line['amount'], $field.' '.$code);
            $result[] = ['code' => $code, 'label' => trim($line['label']), 'amount' => $this->fromCents($amount)];
        }

        return $result;
    }

    private function sum(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total = $this->safeAdd($total, $this->unsignedAmount($line['amount'], $line['code']));
        }

        return $total;
    }

    private function signedAmount(mixed $value, string $field): int
    {
        if (! is_string($value) || preg_match('/\A-?\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('%s must be a signed decimal string with at most 13 integer digits and 2 decimals.', ucfirst($field)));
        }
        $negative = str_starts_with($value, '-');
        $unsigned = $negative ? substr($value, 1) : $value;
        $amount = $this->unsignedAmount($unsigned, $field);

        return $negative ? -$amount : $amount;
    }

    private function unsignedAmount(mixed $value, string $field): int
    {
        if (! is_string($value) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('%s must be a non-negative decimal string with at most 13 integer digits and 2 decimals.', ucfirst($field)));
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
        if ($cents > self::MAX_CENTS) {
            throw new InvalidArgumentException(sprintf('%s exceeds the supported numeric range.', ucfirst($field)));
        }

        return $cents;
    }

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('PCSC self-financing total exceeds the supported numeric range.');
        }
        $sum = $left + $right;
        if ($sum > self::MAX_CENTS || $sum < -self::MAX_CENTS) {
            throw new InvalidArgumentException('PCSC self-financing total exceeds the supported numeric range.');
        }

        return $sum;
    }

    private function safeSubtract(int $left, int $right): int
    {
        return $this->safeAdd($left, -$right);
    }

    private function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);

        return ($negative ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
