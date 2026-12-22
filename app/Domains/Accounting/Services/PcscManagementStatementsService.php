<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Orchestrates the existing pure PCSC management-statement calculators.
 *
 * This service deliberately accepts already validated, account-level balances
 * and explicit class-8 rubric totals. It does not infer statement mappings
 * from account-code prefixes, query unvalidated chart data, or post entries.
 */
final class PcscManagementStatementsService
{
    public function __construct(
        private readonly PcscValueAddedCalculator $valueAddedCalculator,
        private readonly PcscEsgCalculator $esgCalculator,
        private readonly PcscResultCalculator $resultCalculator,
    ) {}

    /**
     * @param  array<string, string|array{debit:string,credit:string}>  $accountBalances
     * @param  array<string, string>  $class8RubricBalances
     * @return array{model:string,value_added:array<string,string>,esg:array<string,string>,result:array<string,mixed>}
     */
    public function calculate(
        string $model,
        array $accountBalances,
        array $class8RubricBalances,
    ): array {
        if (! in_array($model, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Unsupported PCSC model.');
        }

        $valueAdded = $this->valueAddedCalculator->calculate($model, $accountBalances);
        $esg = $this->esgCalculator->calculateEbeIbe(
            $model,
            $valueAdded['value_added'],
            $accountBalances,
        );
        $result = $this->resultCalculator->calculate($model, $class8RubricBalances);

        if ($result['model'] !== $model || $valueAdded['model'] !== $model || $esg['model'] !== $model) {
            throw new InvalidArgumentException('PCSC statement model mismatch.');
        }

        // Class 8 explicitly distinguishes the credit EBE account (8171)
        // from the debit IBE account (8179). Keep the sign in the ESG
        // calculation and expose only the applicable destination amount.
        $ebeIbe = $esg['ebe_ibe'];
        $isDeficit = str_starts_with($ebeIbe, '-');
        $isZero = $ebeIbe === '0.00';
        $result['8171'] = ! $isDeficit && ! $isZero ? $ebeIbe : null;
        $result['8179'] = $isDeficit ? substr($ebeIbe, 1) : null;
        $result['ebe_ibe_classification'] = $isZero ? 'zero' : ($isDeficit ? 'insuffisance' : 'excedent');

        return [
            'model' => $model,
            'value_added' => $valueAdded,
            'esg' => $esg,
            'result' => $result,
        ];
    }
}
