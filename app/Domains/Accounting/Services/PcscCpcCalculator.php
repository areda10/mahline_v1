<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

/**
 * Read-only CPC presentation from explicitly classified PCSC rubric balances.
 *
 * This calculator intentionally does not map raw account codes to CPC rubrics.
 * Its caller must supply balances classified against a reviewed, versioned
 * mapping. Amounts are signed natural-balance totals in decimal strings.
 */
final class PcscCpcCalculator
{
    private readonly PcscCpcAccountMapper $accountMapper;

    public function __construct(
        private readonly PcscResultCalculator $resultCalculator,
        ?PcscCpcAccountMapper $accountMapper = null,
    ) {
        $this->accountMapper = $accountMapper ?? new PcscCpcAccountMapper;
    }

    /**
     * @param  array<string, string>  $rubricBalances
     * @return array{
     *   model:string,
     *   sections:array<string, array{products:?string, expenses:?string, net_result:?string}>,
     *   result:array<string, mixed>,
     *   source:"explicit_rubric_balances",
     *   posting_performed:false
     * }
     */
    public function calculate(string $model, array $rubricBalances): array
    {
        $result = $this->resultCalculator->calculate($model, $rubricBalances);

        $sections = [
            'merchandise_margin' => [
                'products' => $rubricBalances['merchandise_sales_711'] ?? null,
                'expenses' => $rubricBalances['resale_purchases_611'] ?? null,
                'net_result' => $result['8110'] ?? null,
            ],
            'operating' => [
                'products' => $rubricBalances['operating_products_71'] ?? '0.00',
                'expenses' => $rubricBalances['operating_expenses_61'] ?? '0.00',
                'net_result' => $result['8100'],
            ],
            'financial' => [
                'products' => $rubricBalances['financial_products_73'] ?? '0.00',
                'expenses' => $rubricBalances['financial_expenses_63'] ?? '0.00',
                'net_result' => $result['8300'],
            ],
            'current' => [
                'products' => null,
                'expenses' => null,
                'net_result' => $result['8400'],
            ],
            'non_current' => [
                'products' => $rubricBalances['non_current_products_75'] ?? '0.00',
                'expenses' => $rubricBalances['non_current_expenses_65'] ?? '0.00',
                'net_result' => $result['8500'],
            ],
            'before_tax' => [
                'products' => null,
                'expenses' => null,
                'net_result' => $result['8600'],
            ],
            'after_tax' => [
                'products' => null,
                'expenses' => $rubricBalances['income_taxes_670'] ?? '0.00',
                'net_result' => $result['8800'],
            ],
        ];

        return [
            'model' => $model,
            'sections' => $sections,
            'result' => $result,
            'source' => 'explicit_rubric_balances',
            'posting_performed' => false,
        ];
    }

    /**
     * Build a CPC directly from a pre-scoped trial balance and a reviewed,
     * versioned account-to-rubric mapping. Every class 6/7 balance must map.
     *
     * @param  list<array{account_code:string,period_debit:string,period_credit:string,normal_balance:string}>  $accountBalances
     * @param  list<array{account_code:string,rubric:string}>  $accountMappings
     * @return array<string, mixed>
     */
    public function calculateFromTrialBalance(
        string $model,
        string $mappingVersion,
        array $accountBalances,
        array $accountMappings,
    ): array {
        $mapped = $this->accountMapper->map($mappingVersion, $accountBalances, $accountMappings);
        $cpc = $this->calculate($model, $mapped['rubric_balances']);

        return [
            ...$cpc,
            'source' => 'trial_balance_with_explicit_versioned_mapping',
            'mapping_version' => $mapped['mapping_version'],
            'mapped_account_codes' => $mapped['mapped_account_codes'],
        ];
    }
}
