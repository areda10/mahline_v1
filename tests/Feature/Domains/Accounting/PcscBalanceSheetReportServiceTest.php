<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingTrialBalanceProvider;
use App\Domains\Accounting\Services\PcscBalanceSheetCalculator;
use App\Domains\Accounting\Services\PcscBalanceSheetMappingRegistry;
use App\Domains\Accounting\Services\PcscBalanceSheetReportService;
use App\Domains\Accounting\Services\PcscCpcCalculator;
use App\Domains\Accounting\Services\PcscCpcMappingRegistry;
use App\Domains\Accounting\Services\PcscCpcReportService;
use App\Domains\Accounting\Services\PcscResultCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscBalanceSheetReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-BL-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('c', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['2310', '1010', '4410', '6111', '7111'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('c', 64),
            ]);
        }

        $chart->update(['status' => 'published']);

        return $chart->fresh();
    }

    private function trialBalance(string $chartVersionId, bool $closingBalanced = true): array
    {
        $accounts = [
            ['account_code' => '2310', 'normal_balance' => 'debit', 'period_debit' => '0.00', 'period_credit' => '0.00', 'closing_debit' => '100.00', 'closing_credit' => '0.00'],
            ['account_code' => '1010', 'normal_balance' => 'credit', 'period_debit' => '0.00', 'period_credit' => '0.00', 'closing_debit' => '0.00', 'closing_credit' => '80.00'],
            ['account_code' => '4410', 'normal_balance' => 'credit', 'period_debit' => '0.00', 'period_credit' => '0.00', 'closing_debit' => '0.00', 'closing_credit' => '20.00'],
            ['account_code' => '6111', 'normal_balance' => 'debit', 'period_debit' => '10.00', 'period_credit' => '0.00', 'closing_debit' => '10.00', 'closing_credit' => '0.00'],
            ['account_code' => '7111', 'normal_balance' => 'credit', 'period_debit' => '0.00', 'period_credit' => '10.00', 'closing_debit' => '0.00', 'closing_credit' => '10.00'],
        ];

        return [
            'cooperative_id' => 'coop-1',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'currency' => 'MAD',
            'accounts' => array_map(
                static fn (array $account): array => ['chart_version_id' => $chartVersionId, ...$account],
                $accounts,
            ),
            'totals' => [
                'period_debit' => '10.00',
                'period_credit' => '10.00',
                'closing_debit' => $closingBalanced ? '110.00' : '111.00',
                'closing_credit' => '110.00',
            ],
            'is_period_balanced' => true,
            'is_closing_balanced' => $closingBalanced,
        ];
    }

    private function approvedBalanceMapping(
        AccountingChartVersion $chart,
        PcscBalanceSheetMappingRegistry $registry,
        string $version = 'BS-REPORT',
    ): string {
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            $version,
            'Mapping Bilan approuvé',
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
                ['account_code' => '4410', 'group' => 'liabilities'],
            ],
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation Bilan de test');

        return (string) $draft->getKey();
    }

    private function service(
        array $payload,
        PcscCpcMappingRegistry $cpcRegistry,
        PcscBalanceSheetMappingRegistry $balanceSheetRegistry,
    ): PcscBalanceSheetReportService
    {
        $provider = new class($payload) implements AccountingTrialBalanceProvider
        {
            public function __construct(private array $payload) {}

            public function trialBalance(
                string $cooperativeId,
                string $startsOn,
                string $endsOn,
                ?string $accountFrom = null,
                ?string $accountTo = null,
                string $currency = 'MAD',
            ): array {
                return $this->payload;
            }
        };

        $cpcReports = new PcscCpcReportService(
            $provider,
            new PcscCpcCalculator(new PcscResultCalculator),
            $cpcRegistry,
        );

        return new PcscBalanceSheetReportService(
            $provider,
            new PcscBalanceSheetCalculator,
            $cpcReports,
            $balanceSheetRegistry,
        );
    }

    private function approvedCpcMapping(AccountingChartVersion $chart, PcscCpcMappingRegistry $registry): string
    {
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'CPC-BL-INTEGRATION',
            'Mapping CPC intégration Bilan',
            [
                ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ],
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation comptable de test');

        return (string) $draft->getKey();
    }

    public function test_generates_balance_sheet_from_same_snapshot_and_approved_cpc_result(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);
        $cpcMappingSetId = $this->approvedCpcMapping($chart, $registry);

        $balanceSheetRegistry = app(PcscBalanceSheetMappingRegistry::class);
        $balanceMappingSetId = $this->approvedBalanceMapping($chart, $balanceSheetRegistry, 'BS-REPORT-APPROVED');
        $report = $this->service($this->trialBalance((string) $chart->getKey()), $registry, $balanceSheetRegistry)->generateWithApprovedMapping(
            'coop-1',
            '2026-01-01',
            '2026-12-31',
            'normal',
            $balanceMappingSetId,
            $cpcMappingSetId,
        );

        self::assertSame('BS-REPORT-APPROVED', $report['mapping_version']);
        self::assertSame('100.00', $report['total_assets']);
        self::assertSame('80.00', $report['groups']['equity']);
        self::assertSame('20.00', $report['groups']['liabilities']);
        self::assertSame('0.00', $report['current_period_result']);
        self::assertTrue($report['is_balanced']);
        self::assertSame((string) $chart->getKey(), $report['chart_version_id']);
        self::assertSame('CPC-BL-INTEGRATION', $report['cpc_mapping_version']);
        self::assertSame('provisional_aggregate', $report['presentation_level']);
    }

    public function test_generates_report_with_approved_balance_sheet_and_cpc_mapping_sets(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);
        $cpcMappingSetId = $this->approvedCpcMapping($chart, $registry);

        $balanceRegistry = app(\App\Domains\Accounting\Services\PcscBalanceSheetMappingRegistry::class);
        $balanceDraft = $balanceRegistry->createDraft(
            (string) $chart->getKey(),
            'BS-REPORT-APPROVED',
            'Mapping Bilan approuvé',
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
                ['account_code' => '4410', 'group' => 'liabilities'],
            ],
        );
        $balanceRegistry->approve((string) $balanceDraft->getKey(), (string) Str::ulid(), 'Validation Bilan signée');

        $report = $this->service($this->trialBalance((string) $chart->getKey()), $registry, $balanceRegistry)->generateWithApprovedMapping(
            'coop-1',
            '2026-01-01',
            '2026-12-31',
            'normal',
            (string) $balanceDraft->getKey(),
            $cpcMappingSetId,
        );

        self::assertSame('BS-REPORT-APPROVED', $report['mapping_version']);
        self::assertSame('CPC-BL-INTEGRATION', $report['cpc_mapping_version']);
        self::assertSame((string) $chart->getKey(), $report['chart_version_id']);
        self::assertSame('100.00', $report['total_assets']);
        self::assertTrue($report['is_balanced']);
        self::assertSame('posted_trial_balance_with_approved_balance_sheet_and_cpc_mappings', $report['source']);
    }

    public function test_refuses_an_unbalanced_closing_trial_balance(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);
        $cpcMappingSetId = $this->approvedCpcMapping($chart, $registry);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Balance-sheet generation requires a balanced closing trial balance.');

        $this->service($this->trialBalance((string) $chart->getKey(), false), $registry, app(PcscBalanceSheetMappingRegistry::class))->generateWithApprovedMapping(
            'coop-1',
            '2026-01-01',
            '2026-12-31',
            'normal',
            'not-resolved-because-closing-balance-is-invalid',
            $cpcMappingSetId,
        );
    }
}
