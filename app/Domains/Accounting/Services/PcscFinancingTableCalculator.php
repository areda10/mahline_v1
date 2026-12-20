<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Read-only PCSC financing-table core.
 *
 * The calculator expects the six functional balance masses and the stable
 * flows to have been classified explicitly by an approved, reviewed mapping.
 * It does not infer classifications from account prefixes.
 */
final class PcscFinancingTableCalculator
{
    private const MASSES = [
        'permanent_financing',
        'fixed_assets',
        'current_assets_excluding_treasury',
        'current_liabilities_excluding_treasury',
        'treasury_assets',
        'treasury_liabilities',
    ];

    /**
     * @param  array<string,mixed>  $prior
     * @param  array<string,mixed>  $current
     * @param  list<array{code:string,label:string,amount:string}>  $stableResources
     * @param  list<array{code:string,label:string,amount:string}>  $stableUses
     * @return array<string,mixed>
     */
    public function calculate(
        array $prior,
        array $current,
        array $stableResources,
        array $stableUses,
    ): array {
        foreach (['cooperative_id', 'currency', 'starts_on', 'ends_on'] as $field) {
            if (! isset($prior[$field], $current[$field])
                || (($field === 'cooperative_id' || $field === 'currency') && $prior[$field] !== $current[$field])) {
                throw new InvalidArgumentException('Financing-table periods must share the same cooperative and currency.');
            }
        }

        $priorStart = $this->date($prior['starts_on']);
        $priorEnd = $this->date($prior['ends_on']);
        $currentStart = $this->date($current['starts_on']);
        $currentEnd = $this->date($current['ends_on']);
        if ($priorStart > $priorEnd || $currentStart > $currentEnd || $priorEnd >= $currentStart) {
            throw new InvalidArgumentException('Financing-table periods must be valid, chronological and non-overlapping.');
        }

        $priorMasses = $this->masses($prior['masses'] ?? null, 'prior');
        $currentMasses = $this->masses($current['masses'] ?? null, 'current');

        $priorDerived = $this->derive($priorMasses);
        $currentDerived = $this->derive($currentMasses);

        $variations = [];
        foreach (['functional_working_capital', 'global_financing_requirement', 'net_treasury'] as $key) {
            $variations[$key] = [
                'prior' => $this->fromCents($priorDerived[$key]),
                'current' => $this->fromCents($currentDerived[$key]),
                'variation' => $this->fromCents($this->safeSubtract($currentDerived[$key], $priorDerived[$key])),
            ];
        }

        $resourceLines = $this->flowLines($stableResources, 'stable resources');
        $useLines = $this->flowLines($stableUses, 'stable uses');
        $resourceTotal = $this->sumLines($resourceLines);
        $useTotal = $this->sumLines($useLines);

        $deltaBfg = $this->safeSubtract(
            $currentDerived['global_financing_requirement'],
            $priorDerived['global_financing_requirement'],
        );
        $deltaTreasury = $this->safeSubtract(
            $currentDerived['net_treasury'],
            $priorDerived['net_treasury'],
        );

        // An increase in BFG or net treasury is an employment; a decrease
        // is a resource. This sign convention follows FRF - BFG - TN = 0.
        $bfgEmployment = max($deltaBfg, 0);
        $bfgResource = max(-$deltaBfg, 0);
        $treasuryEmployment = max($deltaTreasury, 0);
        $treasuryResource = max(-$deltaTreasury, 0);

        $totalResources = $this->safeAdd($resourceTotal, $this->safeAdd($bfgResource, $treasuryResource));
        $totalUses = $this->safeAdd($useTotal, $this->safeAdd($bfgEmployment, $treasuryEmployment));
        $stableNet = $this->safeSubtract($resourceTotal, $useTotal);
        $expectedStableNet = $this->safeSubtract(
            $this->safeSubtract($currentDerived['functional_working_capital'], $priorDerived['functional_working_capital']),
            0,
        );
        $reconciliationDifference = $this->safeSubtract($stableNet, $expectedStableNet);
        $totalsReconcile = $totalResources === $totalUses
            && $reconciliationDifference === 0;

        return [
            'cooperative_id' => $prior['cooperative_id'],
            'currency' => $prior['currency'],
            'prior_period' => ['starts_on' => $prior['starts_on'], 'ends_on' => $prior['ends_on']],
            'current_period' => ['starts_on' => $current['starts_on'], 'ends_on' => $current['ends_on']],
            'balance_mass_synthesis' => [
                'prior' => $this->formatDerived($priorDerived),
                'current' => $this->formatDerived($currentDerived),
                'variations' => $variations,
                'identity' => 'functional_working_capital - global_financing_requirement - net_treasury = 0',
            ],
            'stable_resources' => [
                'lines' => $resourceLines,
                'total' => $this->fromCents($resourceTotal),
            ],
            'stable_uses' => [
                'lines' => $useLines,
                'total' => $this->fromCents($useTotal),
            ],
            'working_capital_variation' => [
                'resources' => $this->fromCents($bfgResource),
                'uses' => $this->fromCents($bfgEmployment),
            ],
            'treasury_variation' => [
                'resources' => $this->fromCents($treasuryResource),
                'uses' => $this->fromCents($treasuryEmployment),
            ],
            'total_resources' => $this->fromCents($totalResources),
            'total_uses' => $this->fromCents($totalUses),
            'stable_net_resources' => $this->fromCents($stableNet),
            'expected_working_capital_variation' => $this->fromCents($expectedStableNet),
            'reconciliation_difference' => $this->fromCents($reconciliationDifference),
            'is_reconciled' => $totalsReconcile,
            'presentation_level' => 'provisional_functional_financing_table',
            'source' => 'explicit_functional_masses_and_stable_flow_inputs',
            'posting_performed' => false,
        ];
    }

    /** @return array<string,int> */
    private function masses(mixed $raw, string $period): array
    {
        if (! is_array($raw)) {
            throw new InvalidArgumentException(sprintf('The %s period must provide all six functional balance masses.', $period));
        }

        $result = [];
        foreach (self::MASSES as $key) {
            if (! array_key_exists($key, $raw)) {
                throw new InvalidArgumentException(sprintf('The %s period is missing functional mass %s.', $period, $key));
            }
            $result[$key] = $this->amount($raw[$key], $period.' '.$key);
            if ($result[$key] < 0) {
                throw new InvalidArgumentException(sprintf('The %s functional mass %s cannot be negative.', $period, $key));
            }
        }

        return $result;
    }

    /** @param array<string,int> $masses
     * @return array{functional_working_capital:int,global_financing_requirement:int,net_treasury:int}
     */
    private function derive(array $masses): array
    {
        $frf = $this->safeSubtract($masses['permanent_financing'], $masses['fixed_assets']);
        $bfg = $this->safeSubtract(
            $masses['current_assets_excluding_treasury'],
            $masses['current_liabilities_excluding_treasury'],
        );
        $treasury = $this->safeSubtract($masses['treasury_assets'], $masses['treasury_liabilities']);

        if ($this->safeSubtract($this->safeSubtract($frf, $bfg), $treasury) !== 0) {
            throw new InvalidArgumentException('Functional balance masses do not satisfy FRF - BFG - net treasury = 0.');
        }

        return [
            'functional_working_capital' => $frf,
            'global_financing_requirement' => $bfg,
            'net_treasury' => $treasury,
        ];
    }

    /** @param array{functional_working_capital:int,global_financing_requirement:int,net_treasury:int} $derived
     * @return array<string,string>
     */
    private function formatDerived(array $derived): array
    {
        return array_map(fn (int $value): string => $this->fromCents($value), $derived);
    }

    /**
     * @param  list<array{code:string,label:string,amount:string}>  $lines
     * @return list<array{code:string,label:string,amount:string}>
     */
    private function flowLines(array $lines, string $label): array
    {
        $normalized = [];
        $seen = [];
        foreach ($lines as $line) {
            if (! is_array($line) || ! isset($line['code'], $line['label'], $line['amount'])
                || ! is_string($line['code']) || trim($line['code']) === ''
                || ! is_string($line['label']) || trim($line['label']) === '') {
                throw new InvalidArgumentException(sprintf('Each %s line requires a non-empty code, label and decimal amount.', $label));
            }
            $code = trim($line['code']);
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate %s line code: %s.', $label, $code));
            }
            $seen[$code] = true;
            $amount = $this->amount($line['amount'], $label.' '.$code);
            if ($amount < 0) {
                throw new InvalidArgumentException(sprintf('%s line amounts must be non-negative.', ucfirst($label)));
            }
            $normalized[] = ['code' => $code, 'label' => trim($line['label']), 'amount' => $this->fromCents($amount)];
        }

        return $normalized;
    }

    /** @param list<array{code:string,label:string,amount:string}> $lines */
    private function sumLines(array $lines): int
    {
        $sum = 0;
        foreach ($lines as $line) {
            $sum = $this->safeAdd($sum, $this->amount($line['amount'], $line['code']));
        }

        return $sum;
    }

    private function date(mixed $value): string
    {
        if (! is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            throw new InvalidArgumentException('Financing-table dates must use YYYY-MM-DD format.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Financing-table dates must be valid calendar dates.');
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

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('Financing-table total exceeds the supported numeric range.');
        }
        $sum = $left + $right;
        if ($sum === PHP_INT_MIN) {
            throw new InvalidArgumentException('Financing-table total exceeds the supported numeric range.');
        }

        return $sum;
    }

    private function safeSubtract(int $left, int $right): int
    {
        if (($right > 0 && $left < PHP_INT_MIN + $right)
            || ($right < 0 && $left > PHP_INT_MAX + $right)) {
            throw new InvalidArgumentException('Financing-table variation exceeds the supported numeric range.');
        }

        return $left - $right;
    }

    private function fromCents(int $cents): string
    {
        if ($cents === PHP_INT_MIN) {
            throw new InvalidArgumentException('Financing-table amount exceeds the supported numeric range.');
        }
        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
