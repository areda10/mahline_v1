<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\AccountingTrialBalanceProvider;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\PcscCpcCalculator;
use App\Domains\Accounting\Services\PcscCpcMappingRegistry;
use App\Domains\Accounting\Services\PcscCpcReportService;
use App\Domains\Accounting\Services\PcscFinancingBalanceMapper;
use App\Domains\Accounting\Services\PcscFinancingMappingRegistry;
use App\Domains\Accounting\Services\PcscFinancingStableFlowExtractor;
use App\Domains\Accounting\Services\PcscFinancingStableFlowMappingRegistry;
use App\Domains\Accounting\Services\PcscFinancingTableCalculator;
use App\Domains\Accounting\Services\PcscFinancingTableReportService;
use App\Domains\Accounting\Services\PcscResultCalculator;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscFinancingTableReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function chart(string $model = 'normal'): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-FIN-REPORT-'.uniqid(),
            'title' => 'PCSC modèle '.$model,
            'accounting_model' => $model,
            'status' => 'draft',
            'source_title' => 'PCSC source de test',
            'source_sha256' => str_repeat('f', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1010', '2310', '3111', '4410', '5111', '5161', '6111', '7111'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('f', 64),
            ]);
        }

        $chart->update(['status' => 'published']);

        return $chart->fresh();
    }

    private function mappings(): array
    {
        return [
            ['account_code' => '1010', 'mass' => 'permanent_financing', 'balance_side' => 'credit'],
            ['account_code' => '2310', 'mass' => 'fixed_assets', 'balance_side' => 'debit'],
            ['account_code' => '3111', 'mass' => 'current_assets_excluding_treasury', 'balance_side' => 'debit'],
            ['account_code' => '4410', 'mass' => 'current_liabilities_excluding_treasury', 'balance_side' => 'credit'],
            ['account_code' => '5111', 'mass' => 'treasury_assets', 'balance_side' => 'debit'],
            ['account_code' => '5161', 'mass' => 'treasury_liabilities', 'balance_side' => 'credit'],
        ];
    }

    private function snapshot(string $chartId, string $start, string $end): array
    {
        $rows = [
            ['1010', 'credit', '0.00', '1000.00'],
            ['2310', 'debit', '600.00', '0.00'],
            ['3111', 'debit', '300.00', '0.00'],
            ['4410', 'credit', '0.00', '200.00'],
            ['5111', 'debit', '450.00', '0.00'],
            ['5161', 'credit', '0.00', '150.00'],
            ['6111', 'debit', '0.00', '0.00'],
            ['7111', 'credit', '0.00', '0.00'],
        ];

        return [
            'cooperative_id' => 'coop-fin-1',
            'starts_on' => $start,
            'ends_on' => $end,
            'currency' => 'MAD',
            'accounts' => array_map(static fn (array $row): array => [
                'chart_version_id' => $chartId,
                'account_code' => $row[0],
                'normal_balance' => $row[1],
                'closing_debit' => $row[2],
                'closing_credit' => $row[3],
                'period_debit' => $row[0] === '6111' ? '40.00' : '0.00',
                'period_credit' => $row[0] === '7111' ? '100.00' : '0.00',
            ], $rows),
            'totals' => ['closing_debit' => '1350.00', 'closing_credit' => '1350.00'],
            'is_period_balanced' => true,
            'is_closing_balanced' => true,
        ];
    }

    private function service(
        array $snapshots,
        PcscFinancingMappingRegistry $registry,
        ?PcscFinancingStableFlowMappingRegistry $stableFlowRegistry = null,
        ?PcscFinancingStableFlowExtractor $stableFlowExtractor = null,
        ?PcscCpcReportService $cpcReportService = null,
    ): PcscFinancingTableReportService {
        $provider = new class($snapshots) implements AccountingTrialBalanceProvider
        {
            public function __construct(private array $snapshots) {}

            public function trialBalance(
                string $cooperativeId,
                string $startsOn,
                string $endsOn,
                ?string $accountFrom = null,
                ?string $accountTo = null,
                string $currency = 'MAD',
            ): array {
                return $this->snapshots[$startsOn] ?? [];
            }
        };

        $cpcReportService ??= new PcscCpcReportService(
            $provider,
            new PcscCpcCalculator(new PcscResultCalculator),
            app(PcscCpcMappingRegistry::class),
        );

        return new PcscFinancingTableReportService(
            $provider,
            $registry,
            new PcscFinancingBalanceMapper,
            new PcscFinancingTableCalculator,
            $stableFlowRegistry,
            $stableFlowExtractor,
            null,
            null,
            $cpcReportService,
        );
    }

    private function approvedMapping(AccountingChartVersion $chart, PcscFinancingMappingRegistry $registry): string
    {
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'FIN-REPORT-1',
            'Mapping tableau de financement',
            $this->mappings(),
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation signée');

        return (string) $draft->getKey();
    }

    public function test_generates_comparative_financing_table_from_two_balanced_trial_balances_and_approved_mappings(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);
        $mappingId = $this->approvedMapping($chart, $registry);
        $prior = $this->snapshot((string) $chart->getKey(), '2025-01-01', '2025-12-31');
        $current = $this->snapshot((string) $chart->getKey(), '2026-01-01', '2026-12-31');

        $report = $this->service([
            '2025-01-01' => $prior,
            '2026-01-01' => $current,
        ], $registry)->generateWithApprovedMappings(
            'coop-fin-1',
            '2025-01-01',
            '2025-12-31',
            '2026-01-01',
            '2026-12-31',
            $mappingId,
            $mappingId,
            [],
            [],
        );

        self::assertSame('400.00', $report['balance_mass_synthesis']['prior']['functional_working_capital']);
        self::assertSame('100.00', $report['balance_mass_synthesis']['prior']['global_financing_requirement']);
        self::assertSame('300.00', $report['balance_mass_synthesis']['prior']['net_treasury']);
        self::assertSame('FIN-REPORT-1', $report['mapping_versions']['prior']);
        self::assertSame('FIN-REPORT-1', $report['mapping_versions']['current']);
        self::assertTrue($report['is_reconciled']);
        self::assertSame('two_balanced_posted_trial_balances_with_approved_financing_mappings_and_explicit_stable_flows', $report['source']);
    }

    public function test_rejects_unbalanced_trial_balance_before_resolving_mapping(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);
        $snapshot = $this->snapshot((string) $chart->getKey(), '2025-01-01', '2025-12-31');
        $snapshot['is_closing_balanced'] = false;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Financing-table generation requires a balanced closing trial balance.');

        $this->service(['2025-01-01' => $snapshot], $registry)->generateWithApprovedMappings(
            'coop-fin-1',
            '2025-01-01',
            '2025-12-31',
            '2026-01-01',
            '2026-12-31',
            'mapping-not-resolved',
            'mapping-not-resolved',
            [],
            [],
        );
    }

    public function test_rejects_account_with_closing_balance_opposite_to_approved_mass_side(): void
    {
        $mapper = new PcscFinancingBalanceMapper;
        $accounts = [[
            'account_code' => '1010',
            'closing_debit' => '100.00',
            'closing_credit' => '0.00',
        ]];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('opposite to its approved financing mass side');

        $mapper->map('FIN-1', $accounts, [[
            'account_code' => '1010',
            'mass' => 'permanent_financing',
            'balance_side' => 'credit',
        ]]);
    }

    public function test_generates_report_using_approved_stable_flow_mappings_and_posted_journal_lines(): void
    {
        $chart = $this->chart();
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();

        app(AccountingPeriodService::class)->open($cooperativeId, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure(
            $cooperativeId,
            'normal',
            (string) $chart->getKey(),
        );
        app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
            'numbering_prefix' => 'OD',
        ]);

        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'idempotency_key' => 'pcsc-financing-stable-flow-report-001',
            'description' => 'Nouveau financement',
            'lines' => [
                ['account_code' => '1010', 'debit' => '0.00', 'credit' => '100.00', 'operation_category_code' => 'A'],
                ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
            ],
        ]);

        $registry = app(PcscFinancingMappingRegistry::class);
        $financingMappingId = $this->approvedMapping($chart, $registry);

        $stableRegistry = app(PcscFinancingStableFlowMappingRegistry::class);
        $stableDraft = $stableRegistry->createDraft(
            (string) $chart->getKey(),
            'STABLE-REPORT-1',
            'Flux stables du rapport',
            [[
                'account_code' => '1010',
                'operation_category_code' => 'A',
                'flow_code' => 'D',
                'flow_type' => 'resource',
                'amount_side' => 'credit',
                'label' => 'Augmentation des dettes de financement',
            ]],
        );
        $stableRegistry->approve((string) $stableDraft->getKey(), (string) Str::ulid(), 'Validation signée');

        $prior = $this->snapshot((string) $chart->getKey(), '2025-01-01', '2025-12-31');
        $prior['cooperative_id'] = $cooperativeId;
        $current = $this->snapshot((string) $chart->getKey(), '2026-01-01', '2026-12-31');
        $current['cooperative_id'] = $cooperativeId;
        foreach ($current['accounts'] as &$account) {
            if ($account['account_code'] === '1010') {
                $account['closing_credit'] = '1200.00';
            } elseif ($account['account_code'] === '5111') {
                $account['closing_debit'] = '700.00';
            } elseif ($account['account_code'] === '5161') {
                $account['closing_credit'] = '200.00';
            }
        }
        unset($account);
        $current['totals'] = ['closing_debit' => '1600.00', 'closing_credit' => '1600.00'];

        $report = $this->service(
            ['2025-01-01' => $prior, '2026-01-01' => $current],
            $registry,
            $stableRegistry,
            new PcscFinancingStableFlowExtractor,
        )->generateWithApprovedMappingsAndStableFlows(
            $cooperativeId,
            '2025-01-01',
            '2025-12-31',
            '2026-01-01',
            '2026-12-31',
            $financingMappingId,
            $financingMappingId,
            (string) $stableDraft->getKey(),
            'MAD',
            [
                'model' => 'normal',
                'net_result' => '100.00',
            ],
        );

        self::assertSame('STABLE-REPORT-1', $report['stable_flow_mapping_version']);
        self::assertSame((string) $chart->getKey(), $report['stable_flow_chart_version_id']);
        self::assertSame([
            ['code' => 'A', 'label' => 'Autofinancement (CAF moins distributions)', 'amount' => '100.00'],
            ['code' => 'D', 'label' => 'Augmentation des dettes de financement', 'amount' => '100.00'],
        ], $report['stable_resources']['lines']);
        self::assertSame('200.00', $report['stable_flow_totals']['resources']);
        self::assertSame('100.00', $report['pcsc_statement']['caf']);
        self::assertSame('100.00', $report['pcsc_statement']['self_financing']);
        self::assertTrue($report['pcsc_statement']['calculation_complete']);
        self::assertFalse($report['pcsc_statement']['publication_ready']);
        self::assertSame('provisional_not_certified', $report['pcsc_statement']['compliance_status']);
        self::assertSame((string) $entry->getKey(), $report['stable_flow_details'][0]['journal_entry_id']);
        self::assertTrue($report['is_reconciled']);
        self::assertTrue($report['pcsc_statement']['includes_employment_resources_table']);
        self::assertSame(
            'pcsc_441_01_model_aware_statement_from_approved_balance_mappings_and_accounting_data',
            $report['source'],
        );
    }

    public function test_simplified_model_uses_caf_and_balance_synthesis_without_normal_employment_resources_table(): void
    {
        $chart = $this->chart('simplified');
        $registry = app(PcscFinancingMappingRegistry::class);
        $mappingId = $this->approvedMapping($chart, $registry);
        $prior = $this->snapshot((string) $chart->getKey(), '2025-01-01', '2025-12-31');
        $current = $this->snapshot((string) $chart->getKey(), '2026-01-01', '2026-12-31');

        $report = $this->service([
            '2025-01-01' => $prior,
            '2026-01-01' => $current,
        ], $registry)->generateWithApprovedMappingsAndStableFlows(
            'coop-fin-1',
            '2025-01-01',
            '2025-12-31',
            '2026-01-01',
            '2026-12-31',
            $mappingId,
            $mappingId,
            null,
            'MAD',
            [
                'model' => 'simplified',
                'net_result' => '120.00',
            ],
        );

        self::assertSame('simplified', $report['pcsc_statement']['model']);
        self::assertSame('120.00', $report['pcsc_statement']['caf']);
        self::assertNull($report['pcsc_statement']['self_financing']);
        self::assertFalse($report['pcsc_statement']['includes_employment_resources_table']);
        self::assertNull($report['pcsc_statement']['employment_resources']);
        self::assertTrue($report['pcsc_statement']['calculation_complete']);
        self::assertFalse($report['pcsc_statement']['publication_ready']);
        self::assertTrue($report['pcsc_statement']['balance_mass_identity_validated']);
        self::assertNull($report['is_reconciled']);
        self::assertSame('balance_mass_identity_only_for_simplified_model', $report['reconciliation_scope']);
        self::assertNull($report['stable_flow_mapping_version']);
    }

    public function test_derives_caf_net_result_from_approved_cpc_mapping_and_same_trial_balance_snapshot(): void
    {
        $chart = $this->chart('simplified');
        $financingRegistry = app(PcscFinancingMappingRegistry::class);
        $financingMappingId = $this->approvedMapping($chart, $financingRegistry);

        $cpcRegistry = app(PcscCpcMappingRegistry::class);
        $cpcDraft = $cpcRegistry->createDraft(
            (string) $chart->getKey(),
            'CPC-FIN-REPORT-1',
            'Mapping CPC du rapport CAF',
            [
                ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ],
        );
        $cpcRegistry->approve((string) $cpcDraft->getKey(), (string) Str::ulid(), 'Validation CPC signée');

        $prior = $this->snapshot((string) $chart->getKey(), '2025-01-01', '2025-12-31');
        $current = $this->snapshot((string) $chart->getKey(), '2026-01-01', '2026-12-31');

        $report = $this->service([
            '2025-01-01' => $prior,
            '2026-01-01' => $current,
        ], $financingRegistry)->generateWithApprovedMappingsAndStableFlows(
            'coop-fin-1',
            '2025-01-01',
            '2025-12-31',
            '2026-01-01',
            '2026-12-31',
            $financingMappingId,
            $financingMappingId,
            null,
            'MAD',
            ['disposed_net_book_values' => []],
            null,
            (string) $cpcDraft->getKey(),
        );

        self::assertSame('60.00', $report['cpc_net_result']);
        self::assertSame('approved_cpc_mapping_from_current_trial_balance', $report['cpc_net_result_source']);
        self::assertSame('CPC-FIN-REPORT-1', $report['cpc_net_result_mapping_version']);
        self::assertSame('60.00', $report['pcsc_statement']['caf']);
        self::assertSame('0.00', $report['fixed_asset_disposal_nbv_total']);
        self::assertSame([], $report['fixed_asset_disposal_details']);
    }
}
