<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\JournalEntryReversalService;
use App\Domains\Accounting\Services\PcscFinancingStableFlowExtractor;
use App\Domains\Accounting\Services\PcscFinancingStableFlowMappingRegistry;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscFinancingStableFlowExtractorTest extends TestCase
{
    use RefreshDatabase;

    private function configureAccounting(): array
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-FLOW-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('c', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1010', '2310', '5161'] as $code) {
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

        return [$cooperativeId, $chart];
    }

    private function createPostedJournalEntry(string $cooperativeId, string $key, array $lines): JournalEntry
    {
        return app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'idempotency_key' => $key,
            'description' => 'Flux stable de test',
            'lines' => $lines,
        ]);
    }

    public function test_neutralizes_exact_reversals_within_the_reporting_period_before_flow_classification(): void
    {
        [$cooperativeId, $chart] = $this->configureAccounting();

        $firstResource = $this->createPostedJournalEntry($cooperativeId, 'stable-resource-001', [
            ['account_code' => '1010', 'debit' => '0.00', 'credit' => '100.00', 'operation_category_code' => 'A'],
            ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
        ]);
        $secondResource = $this->createPostedJournalEntry($cooperativeId, 'stable-resource-002', [
            ['account_code' => '1010', 'debit' => '0.00', 'credit' => '60.00', 'operation_category_code' => 'A'],
            ['account_code' => '5161', 'debit' => '60.00', 'credit' => '0.00'],
        ]);
        $this->createPostedJournalEntry($cooperativeId, 'stable-use-001', [
            ['account_code' => '2310', 'debit' => '40.00', 'credit' => '0.00', 'operation_category_code' => 'B'],
            ['account_code' => '5161', 'debit' => '0.00', 'credit' => '40.00'],
        ]);
        $reversal = app(JournalEntryReversalService::class)->reverse(
            (string) $secondResource->getKey(),
            '2026-12-18',
            'stable-resource-reversal-001',
        );

        $registry = app(PcscFinancingStableFlowMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'STABLE-FLOW-1',
            'Flux stables PCSC',
            [
                [
                    'account_code' => '1010',
                    'operation_category_code' => 'A',
                    'flow_code' => 'D',
                    'flow_type' => 'resource',
                    'amount_side' => 'credit',
                    'label' => 'Augmentation des dettes de financement',
                ],
                [
                    'account_code' => '2310',
                    'operation_category_code' => 'B',
                    'flow_code' => 'E',
                    'flow_type' => 'use',
                    'amount_side' => 'debit',
                    'label' => 'Acquisitions et augmentations des immobilisations',
                ],
            ],
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation signée');
        $mapping = $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey());

        $result = app(PcscFinancingStableFlowExtractor::class)->extract(
            $cooperativeId,
            '2026-01-01',
            '2026-12-31',
            'MAD',
            (string) $chart->getKey(),
            $mapping['mappings'],
        );

        self::assertSame([
            ['code' => 'D', 'label' => 'Augmentation des dettes de financement', 'amount' => '100.00'],
        ], $result['resources']);
        self::assertSame([
            ['code' => 'E', 'label' => 'Acquisitions et augmentations des immobilisations', 'amount' => '40.00'],
        ], $result['uses']);
        self::assertSame('100.00', $result['totals']['resources']);
        self::assertSame('40.00', $result['totals']['uses']);
        self::assertCount(2, $result['details']);
        self::assertNotContains((string) $reversal->getKey(), array_column($result['details'], 'journal_entry_id'));
        self::assertNotContains((string) $secondResource->getKey(), array_column($result['details'], 'journal_entry_id'));
        self::assertSame('posted', $firstResource->status);
    }

    public function test_rejects_flow_code_outside_official_pcsc_rows(): void
    {
        $mapping = [[
            'account_code' => '1010',
            'operation_category_code' => 'A',
            'flow_code' => 'NEW_LOAN',
            'flow_type' => 'resource',
            'amount_side' => 'credit',
            'label' => 'Flux non PCSC',
        ]];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Stable-flow extraction received an invalid approved mapping.');

        app(PcscFinancingStableFlowExtractor::class)->extract(
            'cooperative-id',
            '2026-01-01',
            '2026-12-31',
            'MAD',
            'chart-version-id',
            $mapping,
        );
    }

    public function test_rejects_resource_direction_for_pcsc_employment_row(): void
    {
        $mapping = [[
            'account_code' => '2310',
            'operation_category_code' => 'B',
            'flow_code' => 'E',
            'flow_type' => 'resource',
            'amount_side' => 'debit',
            'label' => 'Acquisitions et augmentations des immobilisations',
        ]];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Stable-flow extraction received an invalid approved mapping.');

        app(PcscFinancingStableFlowExtractor::class)->extract(
            'cooperative-id',
            '2026-01-01',
            '2026-12-31',
            'MAD',
            'chart-version-id',
            $mapping,
        );
    }

    public function test_ignores_posted_entries_outside_cooperative_period_or_currency_scope(): void
    {
        [$cooperativeId, $chart] = $this->configureAccounting();
        $this->createPostedJournalEntry($cooperativeId, 'stable-scope-001', [
            ['account_code' => '1010', 'debit' => '0.00', 'credit' => '25.00', 'operation_category_code' => 'A'],
            ['account_code' => '5161', 'debit' => '25.00', 'credit' => '0.00'],
        ]);

        $result = app(PcscFinancingStableFlowExtractor::class)->extract(
            $cooperativeId,
            '2025-01-01',
            '2025-12-31',
            'MAD',
            (string) $chart->getKey(),
            [[
                'account_code' => '1010',
                'operation_category_code' => 'A',
                'flow_code' => 'D',
                'flow_type' => 'resource',
                'amount_side' => 'credit',
                'label' => 'Augmentation des dettes de financement',
            ]],
        );

        self::assertSame([], $result['resources']);
        self::assertSame([], $result['uses']);
        self::assertSame('0.00', $result['totals']['resources']);
    }
}
