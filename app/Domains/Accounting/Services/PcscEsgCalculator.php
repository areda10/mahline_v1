<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Pure ESG calculation helper. It does not create or post accounting entries.
 *
 * Account balances may be supplied as a legacy non-negative natural-balance
 * string, or as ['debit' => decimal-string, 'credit' => decimal-string].
 * Natural balance is credit-debit for 716 subsidies and debit-credit for 616/61515
 * taxes / 617 personnel expenses. Value added remains a signed decimal string
 * supplied after its PCSC calculation.
 */
final class PcscEsgCalculator
{
    /**
     * EBE/IBE = value added + operating subsidies - taxes - personnel expenses.
     *
     * Normal model: operating subsidy accounts 7161/7168 (and their
     * imputable descendants). Simplified model: all detailed 716 accounts
     * (7161/7162/7163/7166/7168 and imputable descendants). Taxes are limited
     * to 6161/6165/6167/6168 in both models, plus the normal-only 61515 source code. Personnel accounts are 6171/6174/6176/6178 in
     * normal and additionally 6177 in simplified. Normal-model 61515 is the literal
     * PCSC local-tax account under 6161; CGNC crosswalk 61615 is not a PCSC code.
     * 718 and 715 are excluded;
     * group/heading accounts are not posting balances.
     *
     * @param  array<string, string|array{debit:string,credit:string}>  $accountBalances
     * @return array{model:string,value_added:string,operating_subsidies:string,taxes:string,personnel_expenses:string,ebe_ibe:string}
     */
    public function calculateEbeIbe(string $model, string $valueAdded, array $accountBalances): array
    {
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC model.');
        }

        $valueAddedCents = $this->toSignedCents($valueAdded);
        $subsidyPrefixes = $model === 'normal' ? ['7161', '7168'] : ['716'];
        $taxAccounts = $model === 'normal'
            ? ['6161', '6165', '6167', '6168', '61515']
            : ['6161', '6165', '6167', '6168'];
        $personnelAccounts = $model === 'normal'
            ? ['6171', '6174', '6176', '6178']
            : ['6171', '6174', '6176', '6177', '6178'];

        // Parent and descendant balances must never be aggregated together.
        $eligibleCodes = [];
        foreach (array_keys($accountBalances) as $rawCode) {
            $code = (string) $rawCode;
            if (! preg_match('/^\\d{4,5}$/', $code)) {
                continue;
            }

            if ($this->matchesAnyPrefix($code, $subsidyPrefixes)
                || $this->matchesAnyPrefix($code, $taxAccounts)
                || $this->matchesAnyPrefix($code, $personnelAccounts)) {
                $eligibleCodes[] = $code;
            }
        }

        // PCSC source exception A22: 61515 is printed under parent 6161,
        // despite not sharing its numeric prefix. Do not aggregate both balances.
        if ($model === 'normal'
            && in_array('6161', $eligibleCodes, true)
            && in_array('61515', $eligibleCodes, true)) {
            throw new InvalidArgumentException(
                'Ambiguous PCSC balance input: parent account 6161 and descendant 61515 cannot both be included.'
            );
        }

        foreach ($eligibleCodes as $code) {
            foreach ($eligibleCodes as $candidateCode) {
                if ($candidateCode !== $code && str_starts_with($candidateCode, $code)) {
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

            $isSubsidy = false;
            foreach ($subsidyPrefixes as $prefix) {
                if ($code === $prefix || str_starts_with($code, $prefix)) {
                    $isSubsidy = true;
                    break;
                }
            }

            $isTax = $this->matchesAnyPrefix($code, $taxAccounts);
            $isPersonnel = $this->matchesAnyPrefix($code, $personnelAccounts);

            if (! $isSubsidy && ! $isTax && ! $isPersonnel) {
                continue;
            }

            $cents = $this->naturalBalanceCents($amount, $isSubsidy);

            if ($isSubsidy) {
                $subsidies += $cents;
            } elseif ($isTax) {
                $taxes += $cents;
            } elseif ($isPersonnel) {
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

    /**
     * Returns a signed natural balance in cents.
     * Legacy strings are positive natural balances; explicit arrays are netted
     * according to the account's natural debit or credit direction.
     */
    /** @param list<string> $prefixes */
    private function matchesAnyPrefix(string $code, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($code === $prefix || str_starts_with($code, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function naturalBalanceCents(mixed $balance, bool $isSubsidy): int
    {
        if (is_string($balance)) {
            return $this->toCents($balance);
        }

        if (! is_array($balance) || count($balance) !== 2
            || ! array_key_exists('debit', $balance) || ! array_key_exists('credit', $balance)) {
            throw new InvalidArgumentException('Account balances must be decimal strings or debit/credit arrays.');
        }

        $debit = $this->toCents($balance['debit']);
        $credit = $this->toCents($balance['credit']);

        return $isSubsidy ? $credit - $debit : $debit - $credit;
    }

    private function toSignedCents(mixed $amount): int
    {
        if (! is_string($amount) || ! preg_match('/^-?\\d+(?:\\.\\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Value added must be a signed decimal string with at most two decimals.');
        }

        $negative = str_starts_with($amount, '-');
        $unsigned = $negative ? substr($amount, 1) : $amount;

        return ($negative ? -1 : 1) * $this->toCents($unsigned);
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
