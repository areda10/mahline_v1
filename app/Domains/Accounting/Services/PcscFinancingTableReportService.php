<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PcscFinancingTableReportService
{
    public function __construct(
        private readonly AccountingTrialBalanceProvider $reports,
        private readonly PcscFinancingMappingRegistry $mappingRegistry,
        private readonly PcscFinancingBalanceMapper $mapper,
        private readonly PcscFinancingTableCalculator $calculator,
        private readonly ?PcscFinancingStableFlowMappingRegistry $stableFlowMappingRegistry = null,
        private readonly ?PcscFinancingStableFlowExtractor $stableFlowExtractor = null,
        private readonly ?PcscSelfFinancingMappingRegistry $selfFinancingMappingRegistry = null,
        private readonly ?PcscSelfFinancingJournalExtractor $selfFinancingJournalExtractor = null,
        private readonly ?PcscCpcReportService $cpcReportService = null,
        private readonly ?PcscFixedAssetDisposalRegistry $fixedAssetDisposalRegistry = null,
    ) {}

    /**
     * Builds a provisional comparative table from two balanced closing trial
     * balances and approved mappings. Stable-flow lines are explicit inputs.
     *
     * @param  list<array{code:string,label:string,amount:string}>  $stableResources
     * @param  list<array{code:string,label:string,amount:string}>  $stableUses
     * @return array<string,mixed>
     */
    public function generateWithApprovedMappings(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $priorMappingSetId,
        string $currentMappingSetId,
        array $stableResources,
        array $stableUses,
        string $currency = 'MAD',
    ): array {
        $this->assertRequest($cooperativeId, $priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn, $currency);

        return DB::transaction(function () use ($cooperativeId, $priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn, $priorMappingSetId, $currentMappingSetId, $stableResources, $stableUses, $currency): array {
            $priorSnapshot = $this->reports->trialBalance($cooperativeId, $priorStartsOn, $priorEndsOn, null, null, $currency);
            $currentSnapshot = $this->reports->trialBalance($cooperativeId, $currentStartsOn, $currentEndsOn, null, null, $currency);
    
            return $this->buildFromSnapshots(
                $cooperativeId,
                $priorStartsOn,
                $priorEndsOn,
                $currentStartsOn,
                $currentEndsOn,
                $priorMappingSetId,
                $currentMappingSetId,
                $priorSnapshot,
                $currentSnapshot,
                $stableResources,
                $stableUses,
                $currency,
            );
        }, 3);
    }

    /**
     * Builds a model-aware PCSC report from approved closing-balance mappings.
     * Normal model: requires approved stable-flow mappings and presents CAF/AF,
     * balance-mass synthesis and employment/resources. Simplified model: CAF
     * and balance-mass synthesis only; no stable-flow mapping is required.
     *
     * Account-backed CAF components can be extracted from posted journals with
     * an approved mapping. When a CPC mapping ID is supplied, net result is
     * derived from the same current trial-balance snapshot; disposed-asset NBV
     * remains an explicit fixed-asset-register input. The statement is never
     * marked publication-ready.
     *
     * @param  array<string,mixed>|null  $selfFinancingInputs
     * @return array<string,mixed>
     */
    public function generateWithApprovedMappingsAndStableFlows(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $priorMappingSetId,
        string $currentMappingSetId,
        ?string $currentStableFlowMappingSetId = null,
        string $currency = 'MAD',
        ?array $selfFinancingInputs = null,
        ?string $currentSelfFinancingMappingSetId = null,
        ?string $currentCpcMappingSetId = null,
    ): array {
        $this->assertRequest($cooperativeId, $priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn, $currency);

        $stableRegistry = $this->stableFlowMappingRegistry ?? app(PcscFinancingStableFlowMappingRegistry::class);
        $stableExtractor = $this->stableFlowExtractor ?? app(PcscFinancingStableFlowExtractor::class);
        $cafRegistry = $this->selfFinancingMappingRegistry ?? app(PcscSelfFinancingMappingRegistry::class);
        $cafExtractor = $this->selfFinancingJournalExtractor ?? app(PcscSelfFinancingJournalExtractor::class);
        $fixedAssetDisposals = $this->fixedAssetDisposalRegistry ?? app(PcscFixedAssetDisposalRegistry::class);

        return DB::transaction(function () use (
            $cooperativeId,
            $priorStartsOn,
            $priorEndsOn,
            $currentStartsOn,
            $currentEndsOn,
            $priorMappingSetId,
            $currentMappingSetId,
            $currentStableFlowMappingSetId,
            $currency,
            $selfFinancingInputs,
            $currentSelfFinancingMappingSetId,
            $currentCpcMappingSetId,
            $stableRegistry,
            $stableExtractor,
            $cafRegistry,
            $cafExtractor,
            $fixedAssetDisposals,
        ): array {
            $priorSnapshot = $this->reports->trialBalance($cooperativeId, $priorStartsOn, $priorEndsOn, null, null, $currency);
            $currentSnapshot = $this->reports->trialBalance($cooperativeId, $currentStartsOn, $currentEndsOn, null, null, $currency);
            $currentChartId = $this->assertSnapshot(
                $currentSnapshot,
                $cooperativeId,
                $currentStartsOn,
                $currentEndsOn,
                $currency,
            );

            $currentFinancingMapping = $this->mappingRegistry->resolveApproved($currentMappingSetId, $currentChartId);
            $accountingModel = $currentFinancingMapping['accounting_model'];
            $stableMapping = null;
            $flows = [
                'resources' => [],
                'uses' => [],
                'details' => [],
                'totals' => ['resources' => '0.00', 'uses' => '0.00'],
            ];

            // The PCSC normal model has an employment/resources table fed by
            // stable journal flows. The simplified model's official form has
            // CAF plus the balance-mass synthesis, not that detailed table.
            if ($accountingModel === 'normal') {
                if ($currentStableFlowMappingSetId === null || trim($currentStableFlowMappingSetId) === '') {
                    throw new InvalidArgumentException('The PCSC normal model requires an approved stable-flow mapping set.');
                }
                $stableMapping = $stableRegistry->resolveApproved($currentStableFlowMappingSetId, $currentChartId);
                $flows = $stableExtractor->extract(
                    $cooperativeId,
                    $currentStartsOn,
                    $currentEndsOn,
                    $currency,
                    $currentChartId,
                    $stableMapping['mappings'],
                );
            }

            $cafMapping = null;
            $cafExtraction = null;
            $cpcCalculation = null;
            $fixedAssetDisposalLines = [];
            if ($currentCpcMappingSetId !== null) {
                if (trim($currentCpcMappingSetId) === '' || $selfFinancingInputs === null) {
                    throw new InvalidArgumentException('An approved CPC mapping and CAF inputs are required for automatic CAF calculation.');
                }
                $fixedAssetDisposalLines = $fixedAssetDisposals->resolveApprovedForPeriod(
                    $cooperativeId,
                    $currentStartsOn,
                    $currentEndsOn,
                );
                $selfFinancingInputs['disposed_net_book_values'] = array_map(
                    static fn (array $line): array => [
                        'code' => $line['code'],
                        'label' => $line['label'],
                        'amount' => $line['amount'],
                    ],
                    $fixedAssetDisposalLines,
                );
                $cpcService = $this->cpcReportService ?? app(PcscCpcReportService::class);
                $cpcCalculation = $cpcService->generateWithApprovedMappingFromTrialBalance(
                    $currentSnapshot,
                    $cooperativeId,
                    $currentStartsOn,
                    $currentEndsOn,
                    $accountingModel,
                    $currentCpcMappingSetId,
                    $currency,
                );
                $selfFinancingInputs = [
                    ...$selfFinancingInputs,
                    'model' => $accountingModel,
                    'net_result' => $cpcCalculation['result']['8800'],
                ];
            }
            if ($currentSelfFinancingMappingSetId !== null) {
                if (trim($currentSelfFinancingMappingSetId) === '' || $selfFinancingInputs === null
                    || ! array_key_exists('net_result', $selfFinancingInputs)
                    || ! array_key_exists('disposed_net_book_values', $selfFinancingInputs)
                    || ! is_array($selfFinancingInputs['disposed_net_book_values'])
                    || ! array_is_list($selfFinancingInputs['disposed_net_book_values'])) {
                    throw new InvalidArgumentException('An approved CAF mapping, CPC net result and explicit fixed-asset disposal NBV list are required for automatic CAF extraction.');
                }
                $cafMapping = $cafRegistry->resolveApproved($currentSelfFinancingMappingSetId, $currentChartId);
                $cafExtraction = $cafExtractor->extract(
                    $cooperativeId,
                    $currentStartsOn,
                    $currentEndsOn,
                    $currency,
                    $currentChartId,
                    $cafMapping['mapping_version'],
                    $cafMapping['mappings'],
                );
                // Only account-backed components are extracted. CPC net result
                // and disposed-asset NBV remain independently validated inputs.
                $selfFinancingInputs = [
                    ...$selfFinancingInputs,
                    'disposal_proceeds' => $cafExtraction['components']['DISPOSAL_PROCEEDS'],
                    'eligible_depreciation_and_provision_charges' => $cafExtraction['components']['ELIGIBLE_DOTATIONS'],
                    'eligible_reversals' => $cafExtraction['components']['ELIGIBLE_REVERSALS'],
                    'investment_subsidy_reversals' => $cafExtraction['components']['INVESTMENT_SUBSIDY_REVERSALS'],
                    'distributions_and_withdrawals' => $cafExtraction['components']['DISTRIBUTIONS_AND_WITHDRAWALS'],
                ];
            }

            $selfFinancing = null;
            if ($selfFinancingInputs !== null) {
                $selfFinancing = app(PcscSelfFinancingCalculator::class)->calculate($selfFinancingInputs);
                if ($selfFinancing['model'] !== $accountingModel) {
                    throw new InvalidArgumentException('CAF/self-financing model must match the approved accounting chart model.');
                }
                if ($accountingModel === 'normal') {
                    $flowCode = $selfFinancing['stable_resource_code'];
                    foreach ([...$flows['resources'], ...$flows['uses']] as $line) {
                        if (($line['code'] ?? null) === $flowCode) {
                            throw new InvalidArgumentException('Self-financing must not also be mapped as an ordinary stable journal flow.');
                        }
                    }
                    $amount = $selfFinancing['self_financing'];
                    if ($amount !== '0.00') {
                        $isResource = ! str_starts_with($amount, '-');
                        $line = [
                            'code' => 'A',
                            'label' => 'Autofinancement (CAF moins distributions)',
                            'amount' => ltrim($amount, '-'),
                        ];
                        if ($isResource) {
                            $flows['resources'][] = $line;
                        } else {
                            $flows['uses'][] = $line;
                        }
                    }
                }
            }

            // Present the official PCSC rows in A-to-H order, regardless
            // of whether row A was added after extracting the journal flows.
            $pcscRowOrder = array_flip(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']);
            foreach (['resources', 'uses'] as $flowGroup) {
                usort($flows[$flowGroup], static fn (array $left, array $right): int => ($pcscRowOrder[$left['code']] ?? PHP_INT_MAX) <=> ($pcscRowOrder[$right['code']] ?? PHP_INT_MAX)
                );
            }

            $report = $this->buildFromSnapshots(
                $cooperativeId,
                $priorStartsOn,
                $priorEndsOn,
                $currentStartsOn,
                $currentEndsOn,
                $priorMappingSetId,
                $currentMappingSetId,
                $priorSnapshot,
                $currentSnapshot,
                $flows['resources'],
                $flows['uses'],
                $currency,
            );

            if ($accountingModel === 'simplified') {
                // The simplified PCSC form has no detailed stable employment/
                // resources reconciliation table; do not expose that normal-
                // model control as a failed or passed simplified-model control.
                $report['is_reconciled'] = null;
                $report['reconciliation_scope'] = 'balance_mass_identity_only_for_simplified_model';
            } else {
                $report['reconciliation_scope'] = 'stable_flows_and_balance_variations_for_normal_model';
            }

            return [
                ...$report,
                'stable_flow_mapping_version' => $stableMapping['mapping_version'] ?? null,
                'stable_flow_chart_version_id' => $stableMapping['chart_version_id'] ?? null,
                'stable_flow_details' => $flows['details'],
                'stable_flow_totals' => [
                    'resources' => $report['stable_resources']['total'],
                    'uses' => $report['stable_uses']['total'],
                ],
                'self_financing_calculation' => $selfFinancing,
                'cpc_net_result_source' => $cpcCalculation === null ? 'caller_supplied' : 'approved_cpc_mapping_from_current_trial_balance',
                'cpc_net_result_mapping_version' => $cpcCalculation['mapping_version'] ?? null,
                'cpc_net_result' => $cpcCalculation['result']['8800'] ?? null,
                'fixed_asset_disposal_details' => $fixedAssetDisposalLines,
                'fixed_asset_disposal_nbv_total' => $selfFinancing['disposed_net_book_values']['total'] ?? null,
                'self_financing_journal_mapping_version' => $cafMapping['mapping_version'] ?? null,
                'self_financing_journal_details' => $cafExtraction['details'] ?? [],
                'self_financing_journal_totals' => $cafExtraction['totals'] ?? null,
                'pcsc_statement' => [
                    'model' => $accountingModel,
                    'caf' => $selfFinancing['caf'] ?? null,
                    'cpc_net_result' => $cpcCalculation['result']['8800'] ?? ($selfFinancing['net_result'] ?? null),
                    'self_financing' => $accountingModel === 'normal' ? ($selfFinancing['self_financing'] ?? null) : null,
                    'balance_mass_synthesis' => $report['balance_mass_synthesis'],
                    'balance_mass_identity_validated' => true,
                    'employment_resources' => $accountingModel === 'normal' ? [
                        'stable_resources' => $report['stable_resources'],
                        'stable_uses' => $report['stable_uses'],
                        'working_capital_variation' => $report['working_capital_variation'],
                        'treasury_variation' => $report['treasury_variation'],
                        'total_resources' => $report['total_resources'],
                        'total_uses' => $report['total_uses'],
                    ] : null,
                    'includes_employment_resources_table' => $accountingModel === 'normal',
                    'calculation_complete' => $selfFinancing !== null
                        && ($accountingModel === 'simplified' || $report['is_reconciled'] === true),
                    'publication_ready' => false,
                    'compliance_status' => 'provisional_not_certified',
                ],
                'source' => 'pcsc_441_01_model_aware_statement_from_approved_balance_mappings_and_accounting_data',
                'presentation_level' => 'provisional_pcsc_model_aware_statement_not_certified',
            ];
        }, 3);
    }

    /**
     * @param  array<string,mixed>  $priorSnapshot
     * @param  array<string,mixed>  $currentSnapshot
     * @param  list<array{code:string,label:string,amount:string}>  $stableResources
     * @param  list<array{code:string,label:string,amount:string}>  $stableUses
     * @return array<string,mixed>
     */
    private function buildFromSnapshots(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $priorMappingSetId,
        string $currentMappingSetId,
        array $priorSnapshot,
        array $currentSnapshot,
        array $stableResources,
        array $stableUses,
        string $currency,
    ): array {
        $priorChartId = $this->assertSnapshot($priorSnapshot, $cooperativeId, $priorStartsOn, $priorEndsOn, $currency);
        $currentChartId = $this->assertSnapshot($currentSnapshot, $cooperativeId, $currentStartsOn, $currentEndsOn, $currency);

        $priorMapping = $this->mappingRegistry->resolveApproved($priorMappingSetId, $priorChartId);
        $currentMapping = $this->mappingRegistry->resolveApproved($currentMappingSetId, $currentChartId);
        if ($priorMapping['accounting_model'] !== $currentMapping['accounting_model']) {
            throw new InvalidArgumentException('Comparative financing tables cannot mix normal and simplified accounting models.');
        }

        $priorAccounts = $this->classOneToFiveAccounts($priorSnapshot['accounts']);
        $currentAccounts = $this->classOneToFiveAccounts($currentSnapshot['accounts']);
        $priorMapped = $this->mapper->map($priorMapping['mapping_version'], $priorAccounts, $priorMapping['account_mappings']);
        $currentMapped = $this->mapper->map($currentMapping['mapping_version'], $currentAccounts, $currentMapping['account_mappings']);

        $report = $this->calculator->calculate(
            [
                'cooperative_id' => $cooperativeId,
                'currency' => $currency,
                'starts_on' => $priorStartsOn,
                'ends_on' => $priorEndsOn,
                'masses' => $priorMapped['masses'],
            ],
            [
                'cooperative_id' => $cooperativeId,
                'currency' => $currency,
                'starts_on' => $currentStartsOn,
                'ends_on' => $currentEndsOn,
                'masses' => $currentMapped['masses'],
            ],
            $stableResources,
            $stableUses,
        );

        return [
            ...$report,
            'chart_versions' => ['prior' => $priorChartId, 'current' => $currentChartId],
            'mapping_versions' => [
                'prior' => $priorMapped['mapping_version'],
                'current' => $currentMapped['mapping_version'],
            ],
            'mapped_account_codes' => [
                'prior' => $priorMapped['mapped_account_codes'],
                'current' => $currentMapped['mapped_account_codes'],
            ],
            'trial_balance_totals' => [
                'prior' => $priorSnapshot['totals'] ?? [],
                'current' => $currentSnapshot['totals'] ?? [],
            ],
            'source' => 'two_balanced_posted_trial_balances_with_approved_financing_mappings_and_explicit_stable_flows',
            'presentation_level' => 'provisional_functional_financing_table',
            'posting_performed' => false,
        ];
    }

    private function assertRequest(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $currency,
    ): void {
        if (trim($cooperativeId) === '' || preg_match('/\A[A-Z]{3}\z/', $currency) !== 1) {
            throw new InvalidArgumentException('A cooperative and ISO currency are required for the financing table.');
        }
        $this->assertPeriods($priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn);
    }

    private function assertPeriods(string $priorStart, string $priorEnd, string $currentStart, string $currentEnd): void
    {
        foreach ([$priorStart, $priorEnd, $currentStart, $currentEnd] as $value) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                throw new InvalidArgumentException('Financing-table dates must be valid YYYY-MM-DD dates.');
            }
        }
        if ($priorStart > $priorEnd || $currentStart > $currentEnd || $priorEnd >= $currentStart) {
            throw new InvalidArgumentException('Financing-table periods must be chronological and non-overlapping.');
        }
    }

    private function assertSnapshot(array $snapshot, string $coop, string $start, string $end, string $currency): string
    {
        if (($snapshot['cooperative_id'] ?? null) !== $coop
            || ($snapshot['starts_on'] ?? null) !== $start
            || ($snapshot['ends_on'] ?? null) !== $end
            || ($snapshot['currency'] ?? null) !== $currency) {
            throw new InvalidArgumentException('Trial-balance scope does not match the requested financing-table period.');
        }
        if (($snapshot['is_closing_balanced'] ?? false) !== true) {
            throw new InvalidArgumentException('Financing-table generation requires a balanced closing trial balance.');
        }
        $accounts = $snapshot['accounts'] ?? null;
        if (! is_array($accounts) || $accounts === []) {
            throw new InvalidArgumentException('Financing-table generation requires accounts from one accounting chart version.');
        }
        $chartIds = [];
        foreach ($accounts as $account) {
            if (! is_array($account) || ! isset($account['chart_version_id'], $account['account_code'])) {
                throw new InvalidArgumentException('Each trial-balance account must identify its chart version and account code.');
            }
            $chartIds[(string) $account['chart_version_id']] = true;
        }
        if (count($chartIds) !== 1) {
            throw new InvalidArgumentException('Financing-table generation cannot mix accounting chart versions.');
        }

        return (string) array_key_first($chartIds);
    }

    /** @param list<array<string,mixed>> $accounts
     * @return list<array<string,mixed>>
     */
    private function classOneToFiveAccounts(array $accounts): array
    {
        return array_values(array_filter($accounts, static function (array $account): bool {
            $code = (string) ($account['account_code'] ?? '');

            return preg_match('/\A[1-5]/', $code) === 1;
        }));
    }
}
