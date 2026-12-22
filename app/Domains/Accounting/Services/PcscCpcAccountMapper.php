<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Maps posted trial-balance period movements to explicit PCSC CPC rubrics.
 *
 * No account-prefix inference is performed. The mapping set must come from a
 * reviewed, versioned catalogue. Every class 6/7 account in the supplied
 * period movements must be mapped before a CPC can be calculated.
 */
final class PcscCpcAccountMapper
{
    private const ALLOWED_RUBRICS = [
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

    /**
     * @param  list<array{account_code:string,period_debit:string,period_credit:string,normal_balance:string}>  $accountBalances
     * @param  list<array{account_code:string,rubric:string}>  $accountMappings
     * @return array{
     *   mapping_version:string,
     *   rubric_balances:array<string,string>,
     *   mapped_account_codes:list<string>,
     *   source:string,
     *   posting_performed:false
     * }
     */
    public function map(string $mappingVersion, array $accountBalances, array $accountMappings): array
    {
        if (trim($mappingVersion) === '') {
            throw new InvalidArgumentException('A reviewed CPC mapping version is required.');
        }

        $mappingByCode = [];
        foreach ($accountMappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['rubric'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['rubric'])
                || preg_match('/\A\d{3,8}\z/', $mapping['account_code']) !== 1) {
                throw new InvalidArgumentException('Each CPC mapping must contain a valid account code and rubric.');
            }

            $code = $mapping['account_code'];
            if (! in_array($mapping['rubric'], self::ALLOWED_RUBRICS, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported CPC rubric: %s.', $mapping['rubric']));
            }
            $this->assertRubricAccountFamily($code, $mapping['rubric']);
            if (array_key_exists($code, $mappingByCode)) {
                throw new InvalidArgumentException(sprintf('Account %s has more than one CPC mapping.', $code));
            }

            $mappingByCode[$code] = $mapping['rubric'];
        }

        $hasMerchandiseSalesMapping = in_array('merchandise_sales_711', $mappingByCode, true);
        $hasResalePurchasesMapping = in_array('resale_purchases_611', $mappingByCode, true);
        if ($hasMerchandiseSalesMapping !== $hasResalePurchasesMapping) {
            throw new InvalidArgumentException('The 8110 margin mapping requires both 711 sales and 611 resale-purchase account mappings.');
        }

        $rubricCents = [];
        if ($hasMerchandiseSalesMapping) {
            // Preserve explicit zero balances for both sides of the 8110
            // sub-analysis and their class-level 71/61 aggregates. A family
            // with no period movement must not disappear from the result.
            $rubricCents['merchandise_sales_711'] = 0;
            $rubricCents['resale_purchases_611'] = 0;
            $rubricCents['operating_products_71'] = 0;
            $rubricCents['operating_expenses_61'] = 0;
        }
        $seenCodes = [];
        foreach ($accountBalances as $balance) {
            if (! is_array($balance)
                || ! isset($balance['account_code'], $balance['period_debit'], $balance['period_credit'], $balance['normal_balance'])
                || ! is_string($balance['account_code'])
                || ! is_string($balance['normal_balance'])
                || preg_match('/\A\d{3,8}\z/', $balance['account_code']) !== 1) {
                throw new InvalidArgumentException('Each account balance must include a valid code, period debit, period credit and normal balance.');
            }

            $code = $balance['account_code'];
            if (isset($seenCodes[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate trial-balance account code: %s.', $code));
            }
            $seenCodes[$code] = true;

            if (! in_array($balance['normal_balance'], ['debit', 'credit'], true)) {
                throw new InvalidArgumentException(sprintf('Account %s has an unsupported normal balance.', $code));
            }

            $debit = $this->toCents($balance['period_debit']);
            $credit = $this->toCents($balance['period_credit']);

            if (! array_key_exists($code, $mappingByCode)) {
                if (str_starts_with($code, '6') || str_starts_with($code, '7')) {
                    throw new InvalidArgumentException(sprintf(
                        'CPC mapping is missing for class 6/7 account %s; statement generation is blocked.',
                        $code,
                    ));
                }

                continue;
            }

            $natural = $balance['normal_balance'] === 'debit'
                ? $debit - $credit
                : $credit - $debit;

            $rubric = $mappingByCode[$code];
            $rubricCents[$rubric] = $this->safeAdd($rubricCents[$rubric] ?? 0, $natural);

            // The 8110 merchandise margin is a sub-analysis of the same
            // class 71/61 accounts, not an additional operating movement.
            // Explicitly classified 711/611 accounts therefore also feed
            // their class-level operating totals exactly once.
            $operatingRubric = match ($rubric) {
                'merchandise_sales_711' => 'operating_products_71',
                'resale_purchases_611' => 'operating_expenses_61',
                default => null,
            };
            if ($operatingRubric !== null) {
                $rubricCents[$operatingRubric] = $this->safeAdd($rubricCents[$operatingRubric] ?? 0, $natural);
            }
        }

        // PHP converts numeric-looking string array keys (e.g. "6111") to integers.
        // Restore the public account-code contract as strings before returning it.
        $mappedCodes = array_map(
            static fn (int|string $code): string => (string) $code,
            array_keys(array_intersect_key($mappingByCode, $seenCodes)),
        );
        sort($mappedCodes, SORT_STRING);
        ksort($rubricCents, SORT_STRING);

        $rubricBalances = [];
        foreach ($rubricCents as $rubric => $cents) {
            $rubricBalances[$rubric] = $this->fromCents($cents);
        }

        return [
            'mapping_version' => $mappingVersion,
            'rubric_balances' => $rubricBalances,
            'mapped_account_codes' => $mappedCodes,
            'source' => 'explicit_versioned_account_mapping',
            'posting_performed' => false,
        ];
    }

    private function assertRubricAccountFamily(string $code, string $rubric): void
    {
        $expectedPrefix = match ($rubric) {
            'operating_products_71' => '71',
            'operating_expenses_61' => '61',
            'financial_products_73' => '73',
            'financial_expenses_63' => '63',
            'non_current_products_75' => '75',
            'non_current_expenses_65' => '65',
            'income_taxes_670' => '670',
            'merchandise_sales_711' => '711',
            'resale_purchases_611' => '611',
            default => null,
        };

        if ($expectedPrefix === null || ! str_starts_with($code, $expectedPrefix)) {
            throw new InvalidArgumentException(sprintf(
                'Account %s does not belong to CPC rubric %s.',
                $code,
                $rubric,
            ));
        }
    }

    private function toCents(mixed $amount): int
    {
        if (! is_string($amount) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $amount) !== 1) {
            throw new InvalidArgumentException('Trial-balance period amounts must be non-negative decimal strings with at most two decimals.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('Aggregated CPC rubric amount exceeds the supported integer range.');
        }

        return $left + $right;
    }

    private function fromCents(int $cents): string
    {
        if ($cents === PHP_INT_MIN) {
            throw new InvalidArgumentException('Aggregated CPC rubric amount exceeds the supported integer range.');
        }

        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
