<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Pure ESG calculation helper. It does not create or post accounting entries.
 *
 * Amounts are non-negative decimal strings expressed in the natural direction
 * of each line: credit balance for 716 subsidies; debit balances for 616 taxes
 * and 617 personnel expenses. Contra/reversal balances must be normalized by
 * the caller before calculation; signed/raw debit-credit balances are not
 * accepted by this helper. Value added is supplied after its PCSC calculation.
 */
final class PcscEsgCalculator
{
    /**
     * EBE/IBE = value added + operating subsidies - taxes - personnel expenses.
     *
     * Normal model: operating subsidy accounts 7161/7168 (and their
     * imputable descendants). Simplified model: all detailed 716 accounts
     * (7161/7162/7163/7166/7168 and imputable descendants). Taxes are limited
     * to 6161/6165/6167/6168. Personnel accounts are 6171/6174/6176/6178 in
     * normal and additionally 6177 in simplified. 718 and 715 are excluded;
     * group/heading accounts are not posting balances.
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
        $subsidyPrefixes = $model === 'normal' ? ['7161', '7168'] : ['716'];
        $taxAccounts = ['6161', '6165', '6167', '6168'];
        $personnelAccounts = $model === 'normal'
            ? ['6171', '6174', '6176', '6178']
            : ['6171', '6174', '6176', '6177', '6178'];

        // A parent and its descendant cannot both be supplied as independent
        // balances: the parent may already include its children.
        $balanceCodes = array_map('strval', array_keys($accountBalances));
        foreach ($balanceCodes as $code) {
            if (! preg_match('/^716\\d$/', $code)) {
                continue;
            }

            foreach ($balanceCodes as $candidateCode) {
                if ($candidateCode !== $code && preg_match('/^\\d{5}$/', $candidateCode)
                    && str_starts_with($candidateCode, $code)) {
                    throw new InvalidArgumentException(sprintf(
                        'Ambiguous PCSC balance input: parent account %s and descendant %s cannot both be included.',
                        $code,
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

            if (in_array($code, $taxAccounts, true)) {
                $taxes += $cents;
            } elseif (in_array($code, $personnelAccounts, true)) {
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
