<?php

declare(strict_types=1);

namespace Tests\\Feature\\Domains\\Accounting;

use App\\Domains\\Accounting\\Models\\AccountingChartAccount;
use App\\Domains\\Accounting\\Models\\AccountingChartVersion;
use App\\Domains\\Accounting\\Services\\AccountingTrialBalanceProvider;
use App\\Domains\\Accounting\\Services\\PcscFinancingBalanceMapper;
use App\\Domains\\Accounting\\Services\\PcscFinancingMappingRegistry;
use App\\Domains\\Accounting\\Services\\PcscFinancingTableCalculator;
use App\\Domains\\Accounting\\Services\\PcscFinancingTableReportService;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Str;
use InvalidArgumentException;
use Tests\\TestCase;

final class PcscFinancingTableReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-FIN-REPORT-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC source de test',
            'source_sha256' => str_repeat('f', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1010', '2310', '3111', '4410', '5111', '5161'] as $code) {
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
            ], $rows),
            'totals' => ['closing_debit' => '1350.00', 'closing_credit' => '1350.00'],
            'is_period_balanced' => true,
            'is_closing_balanced' => true,
        ];
    }

    private function service(array $snapshots, PcscFinancingMappingRegistry $registry): PcscFinancingTableReportService
    {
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

        return new PcscFinancingTableReportService(
            $provider,
            $registry,
            new PcscFinancingBalanceMapper,
            new PcscFinancingTableCalculator,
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
}
