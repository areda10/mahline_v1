<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\PcscFixedAssetAcquisitionRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDepreciationRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetImpairmentRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetLedgerReconciliationService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscFixedAssetDepreciationRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function setupAsset(string $coop): array
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-DEP-'.uniqid(), 'title' => 'PCSC immobilisations',
            'accounting_model' => 'normal', 'status' => 'draft', 'source_title' => 'Test',
            'source_sha256' => str_repeat('a', 64), 'validated_by' => 'Test', 'validated_at' => now(),
        ]);
        foreach (['2310', '5161', '6811', '2810', '6812', '2910'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(), 'code' => $code, 'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4, 'account_kind' => 'compte_principal', 'is_postable' => true,
                'validation_status' => 'validated', 'source_hash' => str_repeat('a', 64),
            ]);
        }
        $chart->update(['status' => 'published']);
        app(AccountingPeriodService::class)->open($coop, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure($coop, 'normal', (string) $chart->getKey());
        app(AccountingJournalConfigurationService::class)->create($coop, [
            'code' => 'OD', 'label' => 'Opérations diverses', 'type' => 'miscellaneous', 'numbering_prefix' => 'OD',
        ]);
        $posting = app(JournalEntryPostingService::class);
        $acqEntry = $posting->post([
            'cooperative_id' => $coop, 'journal_code' => 'OD', 'accounting_date' => '2026-01-01',
            'idempotency_key' => 'dep-acq-'.uniqid(), 'description' => 'Acquisition',
            'lines' => [
                ['account_code' => '2310', 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ]);
        $acqRegistry = app(PcscFixedAssetAcquisitionRegistry::class);
        $draft = $acqRegistry->createDraft([
            'cooperative_id' => $coop, 'asset_reference' => 'DEP-001', 'asset_label' => 'Machine',
            'acquisition_date' => '2026-01-01', 'acquisition_cost' => '10000.00', 'asset_account_code' => '2310',
            'acquisition_journal_entry_id' => (string) $acqEntry->getKey(),
            'evidence_reference' => 'acq.pdf', 'evidence_sha256' => hash('sha256', 'acq'),
            'created_by' => (string) Str::ulid(),
        ]);
        $acqRegistry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Acquisition vérifiée');

        $depEntry = $posting->post([
            'cooperative_id' => $coop, 'journal_code' => 'OD', 'accounting_date' => '2026-12-31',
            'idempotency_key' => 'dep-entry-'.uniqid(), 'description' => 'Amortissement',
            'lines' => [
                ['account_code' => '6811', 'debit' => '1200.00', 'credit' => '0.00'],
                ['account_code' => '2810', 'debit' => '0.00', 'credit' => '1200.00'],
            ],
        ]);

        return [(string) $depEntry->getKey(), app(PcscFixedAssetDepreciationRegistry::class)];
    }

    private function payload(string $coop, string $entry): array
    {
        return [
            'cooperative_id' => $coop, 'asset_reference' => 'DEP-001',
            'period_start' => '2026-01-01', 'period_end' => '2026-12-31',
            'depreciation_amount' => '1200.00', 'expense_account_code' => '6811',
            'accumulated_depreciation_account_code' => '2810', 'journal_entry_id' => $entry,
            'evidence_reference' => 'depreciation-2026.pdf',
            'evidence_sha256' => hash('sha256', 'depreciation evidence'),
            'created_by' => (string) Str::ulid(),
        ];
    }

    public function test_depreciation_requires_a_creator_ulid(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        unset($payload['created_by']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid creator ULID is required.');
        $registry->createDraft($payload);
    }

    public function test_legacy_depreciation_draft_without_creator_cannot_be_approved(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        DB::table('accounting_fixed_asset_depreciation_events')->where('id', $draft->getKey())->update(['created_by' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid draft creator is required before approval.');
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');
    }

    public function test_depreciation_creator_cannot_approve_their_own_draft(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $draft = $registry->createDraft($payload);

        try {
            $registry->approve((string) $draft->getKey(), $payload['created_by'], 'PV signé');
            self::fail('The depreciation creator must not approve their own draft.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('The depreciation creator cannot approve their own draft.', $exception->getMessage());
        }

        self::assertSame('draft', $draft->fresh()->status);
        self::assertSame('approved', $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé par un autre utilisateur')->status);
    }

    public function test_requires_approval_and_resolves_approved_depreciation_only(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        self::assertSame('1200.00', $draft->depreciation_amount);
        self::assertSame([], $registry->resolveApprovedForPeriod((string) $coop->getKey(), '2026-01-01', '2026-12-31'));

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');
        self::assertSame('approved', $approved->status);
        self::assertSame([[
            'asset_reference' => 'DEP-001', 'period_end' => '2026-12-31', 'amount' => '1200.00',
        ]], $registry->resolveApprovedForPeriod((string) $coop->getKey(), '2026-01-01', '2026-12-31'));
    }

    public function test_rejects_amount_above_gross_acquisition_cost(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $payload['depreciation_amount'] = '10000.01';
        $this->expectException(InvalidArgumentException::class);
        $registry->createDraft($payload);
    }

    public function test_approved_event_is_immutable(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue signée');
        $this->expectException(LogicException::class);
        $approved->asset_reference = 'ALTERATION';
        $approved->save();
    }

    public function test_reconciles_approved_acquisition_and_depreciation_to_posted_journals(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());

        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisters((string) $coop->getKey());

        self::assertSame('reconciled', $result['status']);
        self::assertSame(2, $result['checked']);
        self::assertSame([], $result['discrepancies']);
    }

    public function test_approved_asset_position_report_calculates_register_net_book_value(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        $report = app(PcscFixedAssetLedgerReconciliationService::class)
            ->approvedAssetPositions((string) $coop->getKey());

        self::assertSame((string) $coop->getKey(), $report['cooperative_id']);
        self::assertNull($report['as_of_date']);
        self::assertSame([
            'asset_reference' => 'DEP-001',
            'label' => 'Machine',
            'gross_cost' => '10000.00',
            'accumulated_depreciation' => '1200.00',
            'accumulated_impairment' => '0.00',
            'net_book_value' => '8800.00',
            'status' => 'active',
            'disposal_date' => null,
        ], $report['assets'][0]);
        self::assertSame([
            'gross_cost' => '10000.00',
            'accumulated_depreciation' => '1200.00',
            'accumulated_impairment' => '0.00',
            'net_book_value' => '8800.00',
        ], $report['totals']);
    }

    public function test_asset_position_report_respects_historical_cutoff_date(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        $report = app(PcscFixedAssetLedgerReconciliationService::class)
            ->approvedAssetPositions((string) $coop->getKey(), '2026-06-30');

        self::assertSame('2026-06-30', $report['as_of_date']);
        self::assertSame('10000.00', $report['assets'][0]['gross_cost']);
        self::assertSame('0.00', $report['assets'][0]['accumulated_depreciation']);
        self::assertSame('10000.00', $report['assets'][0]['net_book_value']);
    }

    public function test_asset_position_report_rejects_invalid_cutoff_date(): void
    {
        $coop = Cooperative::factory()->active()->create();

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetLedgerReconciliationService::class)
            ->approvedAssetPositions((string) $coop->getKey(), '2026-02-30');
    }

    public function test_approved_register_balances_reconcile_to_posted_general_ledger(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisterBalances((string) $coop->getKey(), '2026-12-31');

        self::assertSame('reconciled', $result['status']);
        self::assertSame([], $result['discrepancies']);
        // Reconcile fixed-asset balance-sheet accounts only. The 6811 expense
        // account is shared with other operations; its exact depreciation
        // journal lines are validated by reconcileApprovedRegisters().
        self::assertSame([
            ['account_code' => '2310', 'register_balance' => '10000.00', 'ledger_balance' => '10000.00', 'difference' => '0.00'],
            ['account_code' => '2810', 'register_balance' => '-1200.00', 'ledger_balance' => '-1200.00', 'difference' => '0.00'],
        ], $result['accounts']);
    }

    public function test_register_balance_reconciliation_detects_unregistered_ledger_movement_on_touched_account(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-12-31', 'idempotency_key' => 'unregistered-movement-'.uniqid(),
            'description' => 'Mouvement non référencé dans le registre',
            'lines' => [
                ['account_code' => '2310', 'debit' => '50.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '50.00'],
            ],
        ]);

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisterBalances((string) $coop->getKey(), '2026-12-31');

        self::assertSame('discrepancies_found', $result['status']);
        self::assertSame([
            'account_code' => '2310',
            'register_balance' => '10000.00',
            'ledger_balance' => '10050.00',
            'difference' => '50.00',
        ], $result['discrepancies'][0]);
    }

    public function test_depreciation_and_impairment_share_one_cumulative_gross_cost_ceiling(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$depreciationEntry, $depreciationRegistry] = $this->setupAsset((string) $coop->getKey());

        $impairmentEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-06-30', 'idempotency_key' => 'dep-cross-impairment-'.uniqid(),
            'description' => 'Dépréciation exceptionnelle',
            'lines' => [
                ['account_code' => '6812', 'debit' => '9000.00', 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '0.00', 'credit' => '9000.00'],
            ],
        ]);
        $impairmentRegistry = app(PcscFixedAssetImpairmentRegistry::class);
        $impairment = $impairmentRegistry->createDraft([
            'cooperative_id' => (string) $coop->getKey(), 'asset_reference' => 'DEP-001',
            'impairment_date' => '2026-06-30', 'impairment_amount' => '9000.00',
            'expense_account_code' => '6812', 'accumulated_impairment_account_code' => '2910',
            'journal_entry_id' => (string) $impairmentEntry->getKey(),
            'evidence_reference' => 'impairment.pdf', 'evidence_sha256' => hash('sha256', 'impairment'),
            'created_by' => (string) Str::ulid(),
        ]);
        $impairmentRegistry->approve((string) $impairment->getKey(), (string) Str::ulid(), 'Rapport signé');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cumulative approved depreciation and impairment exceed the registered gross acquisition cost');
        $depreciationRegistry->createDraft($this->payload((string) $coop->getKey(), $depreciationEntry));
    }

    public function test_historical_depreciation_cannot_make_future_impairment_exceed_gross_cost(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [, $registry] = $this->setupAsset((string) $coop->getKey());
        $posting = app(JournalEntryPostingService::class);

        $futureImpairmentEntry = $posting->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-12-31', 'idempotency_key' => 'future-impairment-'.uniqid(),
            'description' => 'Dépréciation exceptionnelle future',
            'lines' => [
                ['account_code' => '6812', 'debit' => '9000.00', 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '0.00', 'credit' => '9000.00'],
            ],
        ]);
        $impairmentRegistry = app(PcscFixedAssetImpairmentRegistry::class);
        $impairment = $impairmentRegistry->createDraft([
            'cooperative_id' => (string) $coop->getKey(), 'asset_reference' => 'DEP-001',
            'impairment_date' => '2026-12-31', 'impairment_amount' => '9000.00',
            'expense_account_code' => '6812', 'accumulated_impairment_account_code' => '2910',
            'journal_entry_id' => (string) $futureImpairmentEntry->getKey(),
            'evidence_reference' => 'future-impairment.pdf',
            'evidence_sha256' => hash('sha256', 'future impairment evidence'),
            'created_by' => (string) Str::ulid(),
        ]);
        $impairmentRegistry->approve((string) $impairment->getKey(), (string) Str::ulid(), 'Rapport signé');

        $historicalDepreciationEntry = $posting->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-06-30', 'idempotency_key' => 'historical-depreciation-'.uniqid(),
            'description' => 'Amortissement du premier semestre',
            'lines' => [
                ['account_code' => '6811', 'debit' => '1200.00', 'credit' => '0.00'],
                ['account_code' => '2810', 'debit' => '0.00', 'credit' => '1200.00'],
            ],
        ]);
        $payload = $this->payload((string) $coop->getKey(), (string) $historicalDepreciationEntry->getKey());
        $payload['period_end'] = '2026-06-30';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cumulative approved depreciation and impairment exceed the registered gross acquisition cost');
        $registry->createDraft($payload);
    }

    public function test_approval_revalidates_earlier_draft_against_newer_approved_movements(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [, $depreciationRegistry] = $this->setupAsset((string) $coop->getKey());
        $posting = app(JournalEntryPostingService::class);

        $historicalEntry = $posting->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-06-30', 'idempotency_key' => 'draft-before-future-impairment-'.uniqid(),
            'description' => 'Amortissement historique en attente',
            'lines' => [
                ['account_code' => '6811', 'debit' => '1200.00', 'credit' => '0.00'],
                ['account_code' => '2810', 'debit' => '0.00', 'credit' => '1200.00'],
            ],
        ]);
        $historicalPayload = $this->payload((string) $coop->getKey(), (string) $historicalEntry->getKey());
        $historicalPayload['period_end'] = '2026-06-30';
        $historicalDraft = $depreciationRegistry->createDraft($historicalPayload);

        $futureEntry = $posting->post([
            'cooperative_id' => (string) $coop->getKey(), 'journal_code' => 'OD',
            'accounting_date' => '2026-12-31', 'idempotency_key' => 'future-impairment-after-dep-draft-'.uniqid(),
            'description' => 'Dépréciation future approuvée avant validation du brouillon',
            'lines' => [
                ['account_code' => '6812', 'debit' => '9000.00', 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '0.00', 'credit' => '9000.00'],
            ],
        ]);
        $impairmentRegistry = app(PcscFixedAssetImpairmentRegistry::class);
        $futureDraft = $impairmentRegistry->createDraft([
            'cooperative_id' => (string) $coop->getKey(), 'asset_reference' => 'DEP-001',
            'impairment_date' => '2026-12-31', 'impairment_amount' => '9000.00',
            'expense_account_code' => '6812', 'accumulated_impairment_account_code' => '2910',
            'journal_entry_id' => (string) $futureEntry->getKey(),
            'evidence_reference' => 'future-impairment.pdf',
            'evidence_sha256' => hash('sha256', 'future impairment evidence'),
            'created_by' => (string) Str::ulid(),
        ]);
        $impairmentRegistry->approve((string) $futureDraft->getKey(), (string) Str::ulid(), 'Rapport futur signé');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cumulative approved depreciation and impairment exceed the registered gross acquisition cost');
        $depreciationRegistry->approve((string) $historicalDraft->getKey(), (string) Str::ulid(), 'Validation tardive');
    }

    public function test_database_prevents_posted_journal_corruption_and_reconciliation_stays_clean(): void
    {
        $coop = Cooperative::factory()->active()->create();
        [$entry, $registry] = $this->setupAsset((string) $coop->getKey());
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Revue amortissement');

        $acquisition = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', (string) $coop->getKey())
            ->where('asset_reference', 'DEP-001')->firstOrFail();

        // The DB trigger is the final integrity boundary: even direct SQL must
        // not mutate a posted journal. Assert that protection rather than
        // trying to manufacture an impossible corruption state in this test.
        try {
            DB::table('accounting_journal_lines')
                ->where('journal_entry_id', $acquisition->acquisition_journal_entry_id)
                ->where('account_code', $acquisition->asset_account_code)
                ->update(['debit' => '9999.99']);
            self::fail('Posted journal lines must be immutable at database level.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('Posted journal entry lines are immutable', $exception->getMessage());
        }

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisters((string) $coop->getKey());

        self::assertSame('reconciled', $result['status']);
        self::assertSame(2, $result['checked']);
        self::assertSame([], $result['discrepancies']);
    }
}
