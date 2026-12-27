<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\PcscFixedAssetAcquisitionRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetImpairmentRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetLedgerReconciliationService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscFixedAssetImpairmentRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function setupAsset(string $coop): string
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-IMP-'.uniqid(), 'title' => 'PCSC dépréciations',
            'accounting_model' => 'normal', 'status' => 'draft', 'source_title' => 'Test',
            'source_sha256' => str_repeat('b', 64), 'validated_by' => 'Test', 'validated_at' => now(),
        ]);
        foreach (['2310', '5161', '6812', '2910'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(), 'code' => $code, 'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4, 'account_kind' => 'compte_principal', 'is_postable' => true,
                'validation_status' => 'validated', 'source_hash' => str_repeat('b', 64),
            ]);
        }
        $chart->update(['status' => 'published']);
        app(AccountingPeriodService::class)->open($coop, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure($coop, 'normal', (string) $chart->getKey());
        app(AccountingJournalConfigurationService::class)->create($coop, [
            'code' => 'OD', 'label' => 'Opérations diverses', 'type' => 'miscellaneous', 'numbering_prefix' => 'OD',
        ]);

        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $coop, 'journal_code' => 'OD', 'accounting_date' => '2026-01-01',
            'idempotency_key' => 'imp-acq-'.uniqid(), 'description' => 'Acquisition immobilisation',
            'lines' => [
                ['account_code' => '2310', 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ]);
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $draft = $registry->createDraft([
            'cooperative_id' => $coop, 'asset_reference' => 'IMP-001', 'asset_label' => 'Équipement',
            'acquisition_date' => '2026-01-01', 'acquisition_cost' => '10000.00',
            'asset_account_code' => '2310', 'acquisition_journal_entry_id' => (string) $entry->getKey(),
            'evidence_reference' => 'acquisition.pdf', 'evidence_sha256' => hash('sha256', 'acquisition'),
            'created_by' => (string) Str::ulid(),
        ]);
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Acquisition vérifiée');

        return (string) $chart->getKey();
    }

    private function postImpairment(string $coop, string $date = '2026-12-31', string $amount = '500.00'): string
    {
        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $coop, 'journal_code' => 'OD', 'accounting_date' => $date,
            'idempotency_key' => 'imp-entry-'.uniqid(), 'description' => 'Constatation dépréciation',
            'lines' => [
                ['account_code' => '6812', 'debit' => $amount, 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '0.00', 'credit' => $amount],
            ],
        ]);

        return (string) $entry->getKey();
    }

    private function payload(string $coop, string $entry): array
    {
        return [
            'cooperative_id' => $coop, 'asset_reference' => 'IMP-001', 'impairment_date' => '2026-12-31',
            'impairment_amount' => '500.00', 'expense_account_code' => '6812',
            'accumulated_impairment_account_code' => '2910', 'journal_entry_id' => $entry,
            'evidence_reference' => 'documents/depreciations/IMP-001.pdf',
            'evidence_sha256' => hash('sha256', 'impairment evidence'), 'created_by' => (string) Str::ulid(),
        ];
    }

    public function test_impairment_requires_a_creator_ulid(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        unset($payload['created_by']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid creator ULID is required.');
        app(PcscFixedAssetImpairmentRegistry::class)->createDraft($payload);
    }

    public function test_legacy_impairment_draft_without_creator_cannot_be_approved(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $registry = app(PcscFixedAssetImpairmentRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        DB::table('accounting_fixed_asset_impairment_events')->where('id', $draft->getKey())->update(['created_by' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid draft creator is required before approval.');
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Rapport signé');
    }

    public function test_requires_approval_and_resolves_only_approved_impairments(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $registry = app(PcscFixedAssetImpairmentRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));

        self::assertSame('500.00', $draft->impairment_amount);
        self::assertSame([], $registry->resolveApprovedForPeriod((string) $coop->getKey(), '2026-01-01', '2026-12-31'));

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Rapport de valeur signé');
        self::assertSame('approved', $approved->status);
        self::assertSame([[
            'asset_reference' => 'IMP-001', 'impairment_date' => '2026-12-31', 'amount' => '500.00',
        ]], $registry->resolveApprovedForPeriod((string) $coop->getKey(), '2026-01-01', '2026-12-31'));

        $position = app(PcscFixedAssetLedgerReconciliationService::class)
            ->approvedAssetPositions((string) $coop->getKey(), '2026-12-31');
        self::assertSame('500.00', $position['assets'][0]['accumulated_impairment']);
        self::assertSame('9500.00', $position['assets'][0]['net_book_value']);
        self::assertSame('9500.00', $position['totals']['net_book_value']);
    }

    public function test_impairment_creator_cannot_approve_their_own_draft(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $registry = app(PcscFixedAssetImpairmentRegistry::class);
        $draft = $registry->createDraft($payload);

        try {
            $registry->approve((string) $draft->getKey(), $payload['created_by'], 'Rapport signé');
            self::fail('The impairment creator must not approve their own draft.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('The impairment creator cannot approve their own draft.', $exception->getMessage());
        }

        self::assertSame('draft', $draft->fresh()->status);
        self::assertSame('approved', $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Rapport signé par un autre utilisateur')->status);
    }

    public function test_rejects_impairment_above_remaining_gross_asset_value(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey(), '2026-12-31', '10000.01');
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $payload['impairment_amount'] = '10000.01';

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetImpairmentRegistry::class)->createDraft($payload);
    }

    public function test_approved_impairment_is_immutable(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $registry = app(PcscFixedAssetImpairmentRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Rapport signé');

        try {
            $approved->impairment_amount = '400.00';
            $approved->save();
            self::fail('Approved impairment events must be immutable.');
        } catch (LogicException $exception) {
            self::assertStringContainsString('immuable', $exception->getMessage());
        }
    }

    public function test_impairment_register_is_included_in_balance_reconciliation(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $entry = $this->postImpairment((string) $coop->getKey());
        $registry = app(PcscFixedAssetImpairmentRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Rapport signé');

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisterBalances((string) $coop->getKey(), '2026-12-31');

        self::assertSame('reconciled', $result['status']);
        self::assertSame([], $result['discrepancies']);
        $sourceReconciliation = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisters((string) $coop->getKey());
        self::assertSame('reconciled', $sourceReconciliation['status']);
        self::assertSame(2, $sourceReconciliation['checked']);
        self::assertSame([], $sourceReconciliation['discrepancies']);
        // The balance reconciliation covers asset and contra-asset accounts only.
        // Expense account 6812 is shared across unrelated transactions; its exact
        // impairment journal debit is validated by reconcileApprovedRegisters().
        self::assertSame([
            ['account_code' => '2310', 'register_balance' => '10000.00', 'ledger_balance' => '10000.00', 'difference' => '0.00'],
            ['account_code' => '2910', 'register_balance' => '-500.00', 'ledger_balance' => '-500.00', 'difference' => '0.00'],
        ], $result['accounts']);
    }

    public function test_historical_impairment_cannot_make_future_movements_exceed_gross_cost(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $this->setupAsset((string) $coop->getKey());
        $registry = app(PcscFixedAssetImpairmentRegistry::class);

        $futureEntry = $this->postImpairment((string) $coop->getKey(), '2026-12-31', '9000.00');
        $futurePayload = $this->payload((string) $coop->getKey(), $futureEntry);
        $futurePayload['impairment_amount'] = '9000.00';
        $futureDraft = $registry->createDraft($futurePayload);
        $registry->approve((string) $futureDraft->getKey(), (string) Str::ulid(), 'Revue future signée');

        $historicalEntry = $this->postImpairment((string) $coop->getKey(), '2026-01-01', '2000.00');
        $historicalPayload = $this->payload((string) $coop->getKey(), $historicalEntry);
        $historicalPayload['impairment_date'] = '2026-01-01';
        $historicalPayload['impairment_amount'] = '2000.00';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cumulative approved depreciation and impairment exceed the registered gross acquisition cost');
        $registry->createDraft($historicalPayload);
    }
}
