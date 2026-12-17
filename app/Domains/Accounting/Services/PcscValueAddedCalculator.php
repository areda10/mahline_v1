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

        // Exact Titre IV posting-account allowlists. Prefix matching alone can
        // accidentally admit fictitious accounts such as 71199.
        $validCodes = $model === 'normal'
            ? [
                '611', '612', '711', '712', '713', '714', '6111', '6112', '6114', '6118', '6119', '6121', '61211', '61212', '6122', '61221', '61222', '61223', '61224', '61225', '61226', '61227', '6123', '61231', '61232', '61233', '6124', '61241', '61242', '61243', '61245', '6125', '61251', '61252', '61253', '61254', '6126', '61261', '61262', '61263', '6128', '6129', '61291', '61292', '61293', '61295', '61296', '61298', '6131', '61311', '61312', '61313', '61314', '61315', '61316', '61317', '61318', '6132', '61321', '61322', '6133', '61331', '61332', '61335', '6134', '61341', '61343', '61345', '61348', '6135', '61351', '61352', '61353', '6136', '61361', '61365', '61367', '6137', '61371', '61378', '6141', '61411', '61413', '61415', '61416', '6142', '61421', '61425', '61426', '61428', '6143', '61431', '61433', '61435', '61436', '61437', '6144', '61441', '61442', '61443', '61444', '61446', '61447', '61448', '6145', '61451', '61455', '61456', '6146', '61461', '61462', '6147', '61471', '61472', '61473', '6148', '6149', '7111', '7113', '7118', '7119', '7121', '71211', '71212', '71217', '7122', '71221', '71222', '7124', '71241', '71242', '71243', '7125', '71251', '71252', '71253', '7126', '7127', '71271', '71272', '71273', '71275', '71276', '71278', '7128', '7129', '71291', '71292', '71294', '71295', '71298', '7131', '71311', '71312', '71317', '7132', '71321', '71322', '71327', '7134', '71341', '71342', '71343', '7135', '7136', '7141', '7142', '7143', '7148',
            ]
            : [
                '611', '612', '711', '712', '713', '714', '6111', '6114', '6118', '6119', '6121', '6122', '6123', '6124', '6125', '6126', '6128', '6129', '6131', '6132', '6133', '6134', '6135', '6136', '6137', '6141', '6142', '6143', '6144', '6145', '6146', '6147', '6148', '6149', '7111', '7118', '7119', '7121', '7122', '7124', '7125', '7126', '7127', '7128', '7129', '7131', '7132', '7134', '7135', '7136', '7138', '7141', '7148',
            ];

        $validCodeSet = array_fill_keys($validCodes, true);

        $selected = [];
        foreach ($accountBalances as $rawCode => $balance) {
            $code = (string) $rawCode;
            if (! preg_match('/^\d{3,6}$/', $code) || $code === '7123' || str_starts_with($code, '7123')) {
                continue;
            }

            $isInValueAddedScope = $this->matchesPrefix($code, ['611', '612', '613', '614', '711', '712', '713', '714']);
            if (! $isInValueAddedScope) {
                continue;
            }

            // 7123 and all its subdivisions are explicitly absent from Titre IV.
            if ($code === '7123' || str_starts_with($code, '7123')) {
                continue;
            }

            if (! isset($validCodeSet[$code])) {
                throw new InvalidArgumentException(sprintf('Unknown or non-posting PCSC account for the %s model: %s.', $model, $code));
            }

            $isProduct = str_starts_with($code, '7');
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
