<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Compares two already-generated provisional balance sheets.
 *
 * Variations are current period minus prior period, expressed in currency
 * units. This calculator does not infer statutory PCSC line classifications.
 */
final class PcscBalanceSheetComparativeCalculator
{
    private const GROUPS = ['assets', 'equity', 'liabilities'];

    /**
     * @param  array<string,mixed>  $prior
     * @param  array<string,mixed>  $current
     * @return array<string,mixed>
     */
    public function calculate(array $prior, array $current): array
    {
        foreach (['cooperative_id', 'currency', 'starts_on', 'ends_on'] as $field) {
            if (! isset($prior[$field], $current[$field])
                || (($field === 'cooperative_id' || $field === 'currency') && $prior[$field] !== $current[$field])) {
                throw new InvalidArgumentException('Comparative balance sheets must share the same cooperative and currency.');
            }
        }

        $priorStart = $this->date($prior['starts_on']);
        $priorEnd = $this->date($prior['ends_on']);
        $currentStart = $this->date($current['starts_on']);
        $currentEnd = $this->date($current['ends_on']);

        if ($priorStart > $priorEnd || $currentStart > $currentEnd || $priorEnd >= $currentStart) {
            throw new InvalidArgumentException('Comparative balance-sheet periods must be valid and non-overlapping, with the prior period first.');
        }

        if (($prior['is_balanced'] ?? false) !== true || ($current['is_balanced'] ?? false) !== true) {
            throw new InvalidArgumentException('Comparative balance-sheet generation requires both periods to be balanced.');
        }

        $groups = [];
        foreach (self::GROUPS as $group) {
            $priorAmount = $this->amount($prior['groups'][$group] ?? null, $group);
            $currentAmount = $this->amount($current['groups'][$group] ?? null, $group);
            $groups[$group] = [
                'prior' => $this->fromCents($priorAmount),
                'current' => $this->fromCents($currentAmount),
                'variation' => $this->fromCents($this->safeSubtract($currentAmount, $priorAmount)),
            ];
        }

        $priorAssets = $this->amount($prior['total_assets'] ?? null, 'prior total assets');
        $currentAssets = $this->amount($current['total_assets'] ?? null, 'current total assets');
        $priorFunding = $this->amount($prior['total_equity_and_liabilities'] ?? null, 'prior total equity and liabilities');
        $currentFunding = $this->amount($current['total_equity_and_liabilities'] ?? null, 'current total equity and liabilities');
        $priorEquity = $this->amount($prior['groups']['equity'] ?? null, 'prior equity');
        $currentEquity = $this->amount($current['groups']['equity'] ?? null, 'current equity');
        $priorLiabilities = $this->amount($prior['groups']['liabilities'] ?? null, 'prior liabilities');
        $currentLiabilities = $this->amount($current['groups']['liabilities'] ?? null, 'current liabilities');
        $priorGroupAssets = $this->amount($prior['groups']['assets'] ?? null, 'prior assets');
        $currentGroupAssets = $this->amount($current['groups']['assets'] ?? null, 'current assets');

        if ($priorAssets !== $priorGroupAssets || $currentAssets !== $currentGroupAssets
            || $this->safeSubtract($priorFunding, $priorEquity) !== $priorLiabilities
            || $this->safeSubtract($currentFunding, $currentEquity) !== $currentLiabilities) {
            throw new InvalidArgumentException('Comparative balance-sheet totals must reconcile with their reported groups.');
        }

        return [
            'cooperative_id' => $prior['cooperative_id'],
            'currency' => $prior['currency'],
            'prior_period' => ['starts_on' => $prior['starts_on'], 'ends_on' => $prior['ends_on']],
            'current_period' => ['starts_on' => $current['starts_on'], 'ends_on' => $current['ends_on']],
            'groups' => $groups,
            'total_assets' => [
                'prior' => $this->fromCents($priorAssets),
                'current' => $this->fromCents($currentAssets),
                'variation' => $this->fromCents($this->safeSubtract($currentAssets, $priorAssets)),
            ],
            'total_equity_and_liabilities' => [
                'prior' => $this->fromCents($priorFunding),
                'current' => $this->fromCents($currentFunding),
                'variation' => $this->fromCents($this->safeSubtract($currentFunding, $priorFunding)),
            ],
            'prior_mapping_version' => $prior['mapping_version'] ?? null,
            'current_mapping_version' => $current['mapping_version'] ?? null,
            'prior_chart_version_id' => $prior['chart_version_id'] ?? null,
            'current_chart_version_id' => $current['chart_version_id'] ?? null,
            'presentation_level' => 'provisional_aggregate_comparative',
            'source' => 'two_independently_generated_approved_mapping_balance_sheets',
            'posting_performed' => false,
        ];
    }

    private function date(mixed $value): string
    {
        if (! is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            throw new InvalidArgumentException('Comparative balance-sheet dates must use YYYY-MM-DD format.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Comparative balance-sheet dates must be valid calendar dates.');
        }

        return $value;
    }

    private function amount(mixed $value, string $label): int
    {
        if (! is_string($value) || preg_match('/\A(-?)(\d{1,13})(?:\.(\d{1,2}))?\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('The %s amount must be a decimal string with at most 13 integer digits and 2 decimals.', $label));
        }

        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '0', 2, '0');

        return ($matches[1] ?? '') === '-' ? -$cents : $cents;
    }

    private function safeSubtract(int $left, int $right): int
    {
        if (($right > 0 && $left < PHP_INT_MIN + $right)
            || ($right < 0 && $left > PHP_INT_MAX + $right)) {
            throw new InvalidArgumentException('Comparative balance-sheet variation exceeds the supported numeric range.');
        }

        return $left - $right;
    }

    private function fromCents(int $cents): string
    {
        if ($cents === PHP_INT_MIN) {
            throw new InvalidArgumentException('Comparative balance-sheet amount exceeds the supported numeric range.');
        }

        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
