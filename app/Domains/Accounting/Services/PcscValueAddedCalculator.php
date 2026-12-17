<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Pure PCSC value-added calculation. It never posts journal entries.
 *
 * Inputs are account balances, not cash receipts/payments. Revenue accounts
 * use credit-debit; expense accounts use debit-credit. A signed natural
 * balance string is also accepted for compatibility with pre-aggregated
 * trial-balance data.
 */
final class PcscValueAddedCalculator
{
    /**
     * VA = 711 + 712 + 713 + 714 - 611 - 612 - 613/614.
     *
     * 613/614 is a printed heading, not a numeric posting account. Its
     * descendants are selected through the catalogue's numeric accounts.
     * 7123 is intentionally excluded: it is cited in Titre V but absent from
     * the Titre IV catalogues, which govern the account master.
     *
     * @param  array<string, string|array{debit:string,credit:string}>  $accountBalances
     * @return array{model:string,operating_products:string,operating_expenses:string,value_added:string}
     */
    public function calculate(string $model, array $accountBalances): array
    {
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC model.');
        }

        $productPrefixes = ['711', '712', '713', '714'];
        $expensePrefixes = ['611', '612'];
        foreach (range(1, 7) as $suffix) {
            $expensePrefixes[] = '613'.$suffix;
        }
        foreach (range(1, 9) as $suffix) {
            $expensePrefixes[] = '614'.$suffix;
        }

        $selected = [];
        foreach ($accountBalances as $rawCode => $balance) {
            $code = (string) $rawCode;
            if (! preg_match('/^\d{3,6}$/', $code) || $code === '7123' || str_starts_with($code, '7123')) {
                continue;
            }

            $isProduct = $this->matchesPrefix($code, $productPrefixes);
            $isExpense = $this->matchesPrefix($code, $expensePrefixes);
            if (! $isProduct && ! $isExpense) {
                continue;
            }

            $selected[$code] = ['balance' => $balance, 'product' => $isProduct];
        }

        $codes = array_keys($selected);
        foreach ($codes as $rawCode) {
            $code = (string) $rawCode;
            foreach ($codes as $rawCandidate) {
                $candidate = (string) $rawCandidate;
                if ($candidate !== $code && str_starts_with($candidate, $code)) {
                    throw new InvalidArgumentException(sprintf(
                        'Ambiguous PCSC balance input: parent account %s and descendant %s cannot both be included.',
                        $code,
                        $candidate,
                    ));
                }
            }
        }

        $products = 0;
        $expenses = 0;
        foreach ($selected as $entry) {
            $cents = $this->naturalBalanceCents($entry['balance'], $entry['product']);
            if ($entry['product']) {
                $products += $cents;
            } else {
                $expenses += $cents;
            }
        }

        return [
            'model' => $model,
            'operating_products' => $this->fromCents($products),
            'operating_expenses' => $this->fromCents($expenses),
            'value_added' => $this->fromCents($products - $expenses),
        ];
    }

    /** @param list<string> $prefixes */
    private function matchesPrefix(string $code, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($code === $prefix || str_starts_with($code, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function naturalBalanceCents(mixed $balance, bool $isProduct): int
    {
        if (is_string($balance)) {
            return $this->toSignedCents($balance);
        }

        if (! is_array($balance) || count($balance) !== 2
            || ! array_key_exists('debit', $balance) || ! array_key_exists('credit', $balance)) {
            throw new InvalidArgumentException('Account balances must be decimal strings or debit/credit arrays.');
        }

        $debit = $this->toCents($balance['debit']);
        $credit = $this->toCents($balance['credit']);

        return $isProduct ? $credit - $debit : $debit - $credit;
    }

    private function toSignedCents(mixed $amount): int
    {
        if (! is_string($amount) || ! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Balances must be signed decimal strings with at most two decimals.');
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
