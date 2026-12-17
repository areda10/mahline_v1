<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Pure ESG calculation helper. It does not create or post accounting entries.
 *
 * Amounts are positive debit/credit balance magnitudes expressed as decimal strings.
 * Value added is supplied by the caller after the PCSC value-added calculation.
 */
final class PcscEsgCalculator
{
    /**
     * EBE/IBE = value added + operating subsidies - taxes - personnel expenses.
     *
     * Normal model: operating subsidy accounts 7161/7168 (and documented
     * imputable descendants). Simplified model: 7108 and documented descendants.
     * Group/heading accounts are ignored; 715 is never included.
     *
     * @param  array<string, string>  $accountBalances  account code => positive amount
     * @return array{model:string,value_added:string,operating_subsidies:string,taxes:string,personnel_expenses:string,ebe_ibe:string}
     */
    public function calculateEbeIbe(string $model, string $valueAdded, array $accountBalances): array
    {
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC model.');
        }

        $valueAddedCents = $this->toCents($valueAdded);
        $subsidyPrefixes = ['7161', '7168'];

        // A parent account and one of its descendants cannot both be supplied
        // as independent balances: the parent may already include its children.
        // Reject this ambiguous input instead of silently dropping or double-counting it.
        foreach ($subsidyPrefixes as $prefix) {
            if (! array_key_exists($prefix, $accountBalances)) {
                continue;
            }

            foreach (array_keys($accountBalances) as $candidateCode) {
                $candidateCode = (string) $candidateCode;

                if ($candidateCode !== $prefix && preg_match('/^\\d{5}$/', $candidateCode)
                    && str_starts_with($candidateCode, $prefix)) {
                    throw new InvalidArgumentException(sprintf(
                        'Ambiguous PCSC balance input: parent account %s and descendant %s cannot both be included.',
                        $prefix,
                        $candidateCode,
                    ));
                }
            }
        }

        $subsidies = 0;
        $taxes = 0;
        $personnel = 0;

        foreach ($accountBalances as $code => $amount) {
            $code = (string) $code;
            if (! preg_match('/^\d{4,5}$/', $code)) {
                continue;
            }

            $cents = $this->toCents($amount);

            foreach ($subsidyPrefixes as $prefix) {
                if ($code === $prefix) {
                    $subsidies += $cents;

                    continue 2;
                }

                if (str_starts_with($code, $prefix)) {
                    $subsidies += $cents;

                    continue 2;
                }
            }

            if (str_starts_with($code, '616')) {
                $taxes += $cents;
            } elseif (str_starts_with($code, '617')) {
                $personnel += $cents;
            }
        }

        return [
            'model' => $model,
            'value_added' => $this->fromCents($valueAddedCents),
            'operating_subsidies' => $this->fromCents($subsidies),
            'taxes' => $this->fromCents($taxes),
            'personnel_expenses' => $this->fromCents($personnel),
            'ebe_ibe' => $this->fromCents($valueAddedCents + $subsidies - $taxes - $personnel),
        ];
    }

    private function toCents(mixed $amount): int
    {
        if (! is_string($amount) || ! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Amounts must be non-negative decimal strings with at most two decimals.');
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
