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
use App\Domains\Accounting\Services\PcscFixedAssetDepreciationRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDisposalRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDisposalAccountMappingRegistry;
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

final class PcscFixedAssetDisposalRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function postedDisposalEntry(string $cooperativeId, string $date = '2026-06-15', string $assetCredit = '10000.00', ?string $subledgerDate = null): string
    {
        $eventDate = $subledgerDate ?? $date;
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-ASSET-'.uniqid(),
            'title' => 'PCSC immobilisations',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['5161', '7111', '2310', '2810', '2910', '6811', '6812', '3421', '4455', '6512', '3481', '7512', '6999'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('a', 64),
            ]);
        }
        $chart->update(['status' => 'published']);

        app(AccountingPeriodService::class)->open($cooperativeId, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure($cooperativeId, 'normal', (string) $chart->getKey());
        app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD', 'label' => 'Opérations diverses', 'type' => 'miscellaneous', 'numbering_prefix' => 'OD',
        ]);

        $acquisitionEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-01-01',
            'idempotency_key' => 'asset-acquisition-for-disposal-'.uniqid(),
            'description' => 'Acquisition immobilisation avant sortie',
            'lines' => [
                ['account_code' => '2310', 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ]);
        $acquisitionRegistry = app(PcscFixedAssetAcquisitionRegistry::class);
        $acquisitionDraft = $acquisitionRegistry->createDraft([
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'asset_label' => 'Machine de production',
            'acquisition_date' => '2026-01-01',
            'acquisition_cost' => '10000.00',
            'asset_account_code' => '2310',
            'acquisition_journal_entry_id' => (string) $acquisitionEntry->getKey(),
            'evidence_reference' => 'documents/acquisitions/IMM-001.pdf',
            'evidence_sha256' => hash('sha256', 'preuve acquisition'),
            'created_by' => (string) Str::ulid(),
        ]);
        $acquisitionRegistry->approve((string) $acquisitionDraft->getKey(), (string) Str::ulid(), 'PV acquisition validé');

        // Build the two approved sub-ledgers first. A disposal snapshot is not
        // an arbitrary input: it must reconcile to approved events as at its date.
        $depreciationEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => $eventDate,
            'idempotency_key' => 'asset-depreciation-for-disposal-'.uniqid(),
            'description' => 'Amortissement cumulé avant cession',
            'lines' => [
                ['account_code' => '6811', 'debit' => '6500.00', 'credit' => '0.00'],
                ['account_code' => '2810', 'debit' => '0.00', 'credit' => '6500.00'],
            ],
        ]);
        $depreciationRegistry = app(PcscFixedAssetDepreciationRegistry::class);
        $depreciationDraft = $depreciationRegistry->createDraft([
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'period_start' => '2026-01-01',
            'period_end' => $eventDate,
            'depreciation_amount' => '6500.00',
            'expense_account_code' => '6811',
            'accumulated_depreciation_account_code' => '2810',
            'journal_entry_id' => (string) $depreciationEntry->getKey(),
            'evidence_reference' => 'documents/amortissements/IMM-001.pdf',
            'evidence_sha256' => hash('sha256', 'preuve-amortissement'),
            'created_by' => (string) Str::ulid(),
        ]);
        $depreciationRegistry->approve((string) $depreciationDraft->getKey(), (string) Str::ulid(), 'PV amortissement validé');

        $impairmentEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => $eventDate,
            'idempotency_key' => 'asset-impairment-for-disposal-'.uniqid(),
            'description' => 'Dépréciation cumulée avant cession',
            'lines' => [
                ['account_code' => '6812', 'debit' => '500.00', 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '0.00', 'credit' => '500.00'],
            ],
        ]);
        $impairmentRegistry = app(PcscFixedAssetImpairmentRegistry::class);
        $impairmentDraft = $impairmentRegistry->createDraft([
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'impairment_date' => $eventDate,
            'impairment_amount' => '500.00',
            'expense_account_code' => '6812',
            'accumulated_impairment_account_code' => '2910',
            'journal_entry_id' => (string) $impairmentEntry->getKey(),
            'evidence_reference' => 'documents/depreciations/IMM-001.pdf',
            'evidence_sha256' => hash('sha256', 'preuve-depreciation'),
            'created_by' => (string) Str::ulid(),
        ]);
        $impairmentRegistry->approve((string) $impairmentDraft->getKey(), (string) Str::ulid(), 'PV dépréciation validé');

        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => $date,
            'idempotency_key' => 'asset-disposal-'.uniqid(),
            'description' => 'Écriture de sortie immobilisation',
            'lines' => [
                ['account_code' => '2310', 'debit' => '0.00', 'credit' => $assetCredit],
                ['account_code' => '2810', 'debit' => '6500.00', 'credit' => '0.00'],
                ['account_code' => '2910', 'debit' => '500.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => $assetCredit === '10000.00' ? '3000.00' : '2999.99', 'credit' => '0.00'],
            ],
        ]);

        return (string) $entry->getKey();
    }

    private function payload(string $cooperativeId, string $entryId): array
    {
        return [
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'asset_label' => 'Machine de production',
            'disposal_date' => '2026-06-15',
            'acquisition_cost' => '10000.00',
            'accumulated_depreciation' => '6500.00',
            'accumulated_impairment' => '500.00',
            'disposal_journal_entry_id' => $entryId,
            'asset_account_code' => '2310',
            'accumulated_depreciation_account_code' => '2810',
            'impairment_account_code' => '2910',
            'evidence_reference' => 'documents/cessions/IMM-001.pdf',
            'evidence_sha256' => hash('sha256', 'preuve-cession'),
            'created_by' => (string) Str::ulid(),
        ];
    }

    private function approvedDisposalMapping(string $chartVersionId): string
    {
        $registry = app(PcscFixedAssetDisposalAccountMappingRegistry::class);
        $draft = $registry->createDraft(
            $chartVersionId,
            'DISPOSAL-'.uniqid(),
            'Mapping PCSC cession immobilisation de test',
            [
                'receivable_account_code' => '3481',
                'disposal_revenue_account_code' => '7512',
                'vat_payable_account_code' => '4455',
                'disposal_cost_expense_account_code' => '6999',
                'disposal_cost_settlement_account_code' => '5161',
            ],
            (string) Str::ulid(),
            'PCSC test source',
            str_repeat('a', 64),
        );

        return (string) $registry->approve(
            (string) $draft->getKey(),
            (string) Str::ulid(),
            'Validation indépendante du mapping dans le test',
        )->getKey();
    }

    public function test_simplified_chart_uses_an_explicitly_approved_family_75_disposal_revenue_account(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-SIMPLE-DISPOSAL-'.uniqid(),
            'title' => 'PCSC simplifié cession',
            'accounting_model' => 'simplified',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('b', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);
        foreach (['3481', '7502', '4455', '6999', '5161'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('b', 64),
            ]);
        }
        $chart->update(['status' => 'published']);

        $draft = app(PcscFixedAssetDisposalAccountMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'SIMPLE-DISPOSAL-'.uniqid(),
            'Mapping cession modèle simplifié',
            [
                'receivable_account_code' => '3481',
                'disposal_revenue_account_code' => '7502',
                'vat_payable_account_code' => '4455',
                'disposal_cost_expense_account_code' => '6999',
                'disposal_cost_settlement_account_code' => '5161',
            ],
            (string) Str::ulid(),
        );

        self::assertSame('7502', $draft->disposal_revenue_account_code);
        self::assertSame('draft', $draft->status);
    }

    public function test_disposal_mapping_rejects_a_receivable_account_outside_pcsc_3481_family(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $chartVersionId = (string) DB::table('accounting_journal_entries')->where('id', $entryId)->value('chart_version_id');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The receivable_account_code must be an explicit postable account in the required PCSC account family.');

        app(PcscFixedAssetDisposalAccountMappingRegistry::class)->createDraft(
            $chartVersionId,
            'DISPOSAL-INVALID-'.uniqid(),
            'Mapping invalide',
            [
                'receivable_account_code' => '3421',
                'disposal_revenue_account_code' => '7512',
                'vat_payable_account_code' => '4455',
                'disposal_cost_expense_account_code' => '6999',
                'disposal_cost_settlement_account_code' => '5161',
            ],
            (string) Str::ulid(),
        );
    }

    public function test_disposal_requires_a_creator_ulid(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), $entryId);
        unset($payload['created_by']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid creator ULID is required.');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_legacy_disposal_draft_without_creator_cannot_be_approved(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));
        DB::table('accounting_fixed_asset_disposals')->where('id', $draft->getKey())->update(['created_by' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid draft creator is required before approval.');
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV de validation signé');
    }

    public function test_computes_nbv_from_gross_cost_and_accumulated_depreciation_and_requires_approval(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));

        self::assertSame('3000.00', $draft->net_book_value);
        self::assertSame([], $registry->resolveApprovedForPeriod((string) $cooperative->getKey(), '2026-01-01', '2026-12-31'));

        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV de validation signé');
        $lines = $registry->resolveApprovedForPeriod((string) $cooperative->getKey(), '2026-01-01', '2026-12-31');

        self::assertCount(1, $lines);
        self::assertSame('3000.00', $lines[0]['amount']);
        self::assertSame('IMM-001', $lines[0]['asset_reference']);
    }

    public function test_non_zero_disposal_costs_require_a_separate_posted_entry_and_are_revalidated_at_approval(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $disposalEntryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $saleEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-sale-'.uniqid(),
            'description' => 'Facture de cession immobilisation',
            'lines' => [
                ['account_code' => '3481', 'debit' => '1140.00', 'credit' => '0.00'],
                ['account_code' => '7512', 'debit' => '0.00', 'credit' => '950.00'],
                ['account_code' => '4455', 'debit' => '0.00', 'credit' => '190.00'],
            ],
        ]);
        $costsEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-costs-'.uniqid(),
            'description' => 'Frais de cession immobilisation',
            'lines' => [
                ['account_code' => '6999', 'debit' => '25.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '25.00'],
            ],
        ]);

        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $payload = $this->payload((string) $cooperative->getKey(), $disposalEntryId);
        $payload['disposal_proceeds'] = '950.00';
        $payload['disposal_costs'] = '25.00';
        $payload['disposal_vat'] = '190.00';
        $payload['proceeds_journal_entry_id'] = (string) $saleEntry->getKey();

        try {
            $registry->createDraft($payload);
            $this->fail('Non-zero disposal costs must require a separate posted expense/payment entry.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Non-zero disposal costs require', $exception->getMessage());
        }

        $payload['disposal_costs_journal_entry_id'] = (string) $costsEntry->getKey();
        $payload['disposal_account_mapping_set_id'] = $this->approvedDisposalMapping((string) $saleEntry->chart_version_id);
        $draft = $registry->createDraft($payload);
        $this->assertSame((string) $costsEntry->getKey(), (string) $draft->disposal_costs_journal_entry_id);

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV de cession et frais validé');
        $this->assertSame('approved', $approved->status);
    }

    public function test_financial_disposal_requires_an_approved_mapping_for_the_sale_chart(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $disposalEntryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $saleEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-missing-map-'.uniqid(),
            'description' => 'Facture de cession immobilisation',
            'lines' => [
                ['account_code' => '3481', 'debit' => '1140.00', 'credit' => '0.00'],
                ['account_code' => '7512', 'debit' => '0.00', 'credit' => '950.00'],
                ['account_code' => '4455', 'debit' => '0.00', 'credit' => '190.00'],
            ],
        ]);

        $payload = $this->payload((string) $cooperative->getKey(), $disposalEntryId);
        $payload['disposal_proceeds'] = '950.00';
        $payload['disposal_costs'] = '0.00';
        $payload['disposal_vat'] = '190.00';
        $payload['proceeds_journal_entry_id'] = (string) $saleEntry->getKey();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Financial disposal entries require an approved account mapping set for their chart version.');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_sale_journal_that_uses_unmapped_receivable_and_revenue_accounts(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $disposalEntryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $saleEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-wrong-role-'.uniqid(),
            'description' => 'Cession avec comptes non mappés',
            'lines' => [
                ['account_code' => '3421', 'debit' => '1140.00', 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => '950.00'],
                ['account_code' => '4455', 'debit' => '0.00', 'credit' => '190.00'],
            ],
        ]);

        $payload = $this->payload((string) $cooperative->getKey(), $disposalEntryId);
        $payload['disposal_proceeds'] = '950.00';
        $payload['disposal_costs'] = '0.00';
        $payload['disposal_vat'] = '190.00';
        $payload['proceeds_journal_entry_id'] = (string) $saleEntry->getKey();
        $payload['disposal_account_mapping_set_id'] = $this->approvedDisposalMapping((string) $saleEntry->chart_version_id);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Disposal receivable must post exactly 1140.00 debit and 0.00 credit to account 3481.');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_proceeds_journal_entry_whose_gross_amount_does_not_match_proceeds_plus_vat(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $disposalEntryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $saleEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-sale-mismatch-'.uniqid(),
            'description' => 'Cession avec montant incohérent',
            'lines' => [
                ['account_code' => '3481', 'debit' => '1140.01', 'credit' => '0.00'],
                ['account_code' => '7512', 'debit' => '0.00', 'credit' => '950.01'],
                ['account_code' => '4455', 'debit' => '0.00', 'credit' => '190.00'],
            ],
        ]);

        $payload = $this->payload((string) $cooperative->getKey(), $disposalEntryId);
        $payload['disposal_proceeds'] = '950.00';
        $payload['disposal_costs'] = '0.00';
        $payload['disposal_vat'] = '190.00';
        $payload['proceeds_journal_entry_id'] = (string) $saleEntry->getKey();
        $payload['disposal_account_mapping_set_id'] = $this->approvedDisposalMapping((string) $saleEntry->chart_version_id);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Disposal proceeds and VAT journal entry must have matching debit and credit totals equal to 1140.00.');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_disposal_costs_entry_whose_amount_does_not_match_registered_costs(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $disposalEntryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $saleEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-sale-for-cost-mismatch-'.uniqid(),
            'description' => 'Facture de cession immobilisation',
            'lines' => [
                ['account_code' => '3481', 'debit' => '1140.00', 'credit' => '0.00'],
                ['account_code' => '7512', 'debit' => '0.00', 'credit' => '950.00'],
                ['account_code' => '4455', 'debit' => '0.00', 'credit' => '190.00'],
            ],
        ]);
        $costsEntry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'idempotency_key' => 'asset-disposal-cost-mismatch-'.uniqid(),
            'description' => 'Frais de cession immobilisation',
            'lines' => [
                ['account_code' => '6999', 'debit' => '24.99', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '24.99'],
            ],
        ]);

        $payload = $this->payload((string) $cooperative->getKey(), $disposalEntryId);
        $payload['disposal_proceeds'] = '950.00';
        $payload['disposal_costs'] = '25.00';
        $payload['disposal_vat'] = '190.00';
        $payload['proceeds_journal_entry_id'] = (string) $saleEntry->getKey();
        $payload['disposal_costs_journal_entry_id'] = (string) $costsEntry->getKey();
        $payload['disposal_account_mapping_set_id'] = $this->approvedDisposalMapping((string) $saleEntry->chart_version_id);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Disposal costs journal entry must have matching debit and credit totals equal to 25.00.');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_accumulated_depreciation_above_acquisition_cost(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), $entryId);
        $payload['accumulated_depreciation'] = '10000.01';

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_impairment_that_exceeds_remaining_book_value(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), $entryId);
        $payload['accumulated_impairment'] = '3500.01';

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_journal_entry_from_another_cooperative_or_date(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $first->getKey());
        $payload = $this->payload((string) $second->getKey(), $entryId);

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_rejects_nbv_inputs_that_do_not_match_posted_asset_ledger_lines(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey(), '2026-06-15', '9999.99');
        $payload = $this->payload((string) $cooperative->getKey(), $entryId);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('credit the exact gross asset cost and debit the exact accumulated depreciation and impairment');
        app(PcscFixedAssetDisposalRegistry::class)->createDraft($payload);
    }

    public function test_domain_service_rejects_maker_approving_own_disposal(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $creator = (string) Str::ulid();
        $draft = $registry->createDraft(array_merge(
            $this->payload((string) $cooperative->getKey(), $entryId),
            ['created_by' => $creator],
        ));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The draft creator cannot approve their own fixed-asset disposal.');
        $registry->approve((string) $draft->getKey(), $creator, 'PV signé');
    }

    public function test_approved_disposal_is_immutable(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        $this->expectException(LogicException::class);
        $approved->asset_label = 'Modification interdite';
        $approved->save();
    }

    public function test_period_resolution_is_cooperative_scoped_and_excludes_out_of_period_disposals(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        self::assertSame([], $registry->resolveApprovedForPeriod((string) $cooperative->getKey(), '2026-07-01', '2026-12-31'));
        self::assertSame([], $registry->resolveApprovedForPeriod((string) Str::ulid(), '2026-01-01', '2026-12-31'));
    }

    public function test_rejects_disposal_when_approved_subledger_movements_are_dated_after_it(): void
    {
        $cooperative = Cooperative::factory()->create();
        $entryId = $this->postedDisposalEntry(
            (string) $cooperative->getKey(),
            '2026-06-15',
            '10000.00',
            '2026-07-15',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An approved depreciation event exists after the proposed disposal date.');

        app(PcscFixedAssetDisposalRegistry::class)->createDraft(
            $this->payload((string) $cooperative->getKey(), $entryId),
        );
    }

    public function test_approved_disposal_freezes_depreciation_register_even_for_historical_drafts(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $disposals = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $disposals->createDraft($this->payload($cooperativeId, $entryId));
        $disposals->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV de sortie signé');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An approved disposal freezes the fixed-asset depreciation register');
        app(PcscFixedAssetDepreciationRegistry::class)->createDraft([
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'period_start' => '2026-01-01',
            'period_end' => '2026-06-14',
        ]);
    }

    public function test_approved_disposal_freezes_impairment_register_even_for_historical_drafts(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $disposals = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $disposals->createDraft($this->payload($cooperativeId, $entryId));
        $disposals->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV de sortie signé');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An approved disposal freezes the fixed-asset impairment register');
        app(PcscFixedAssetImpairmentRegistry::class)->createDraft([
            'cooperative_id' => $cooperativeId,
            'asset_reference' => 'IMM-001',
            'impairment_date' => '2026-06-14',
        ]);
    }

    public function test_rejects_a_second_disposal_draft_for_the_same_asset(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entryId = $this->postedDisposalEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A disposal record already exists for this fixed asset.');
        $registry->createDraft($this->payload((string) $cooperative->getKey(), $entryId));
    }

    public function test_published_chart_accounts_cannot_be_mutated_to_remove_source_evidence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->postedDisposalEntry((string) $cooperative->getKey());

        $account = AccountingChartAccount::query()->where('code', '2910')->firstOrFail();

        try {
            $account->source_hash = null;
            $account->save();
            self::fail('A published accounting chart account must be immutable.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }

        self::assertSame(str_repeat('a', 64), $account->fresh()->source_hash);
    }

    public function test_disposal_approval_succeeds_when_published_chart_accounts_remain_immutable(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload($cooperativeId, $entryId));

        $account = AccountingChartAccount::query()->where('code', '2910')->firstOrFail();

        try {
            $account->source_hash = null;
            $account->save();
            self::fail('A published accounting chart account must be immutable.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        self::assertSame('approved', $approved->status);
        self::assertSame(str_repeat('a', 64), $account->fresh()->source_hash);
    }

    public function test_database_triggers_prevent_direct_mutation_and_deletion_of_approved_registers(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            self::markTestSkipped('Approved-register database triggers are enabled on the production MySQL driver.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload($cooperativeId, $entryId));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        $records = [
            'accounting_fixed_asset_acquisitions' => DB::table('accounting_fixed_asset_acquisitions')
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', 'IMM-001')->value('id'),
            'accounting_fixed_asset_depreciation_events' => DB::table('accounting_fixed_asset_depreciation_events')
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', 'IMM-001')->value('id'),
            'accounting_fixed_asset_impairment_events' => DB::table('accounting_fixed_asset_impairment_events')
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', 'IMM-001')->value('id'),
            'accounting_fixed_asset_disposals' => DB::table('accounting_fixed_asset_disposals')
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', 'IMM-001')->value('id'),
        ];

        foreach ($records as $table => $id) {
            self::assertNotNull($id, 'Expected an approved register record in '.$table.'.');

            try {
                DB::table($table)->where('id', $id)->update(['status' => 'draft']);
                self::fail('Direct SQL must not mutate an approved record in '.$table.'.');
            } catch (QueryException $exception) {
                self::assertStringContainsString('Approved fixed-asset register records are immutable', $exception->getMessage());
            }

            try {
                DB::table($table)->where('id', $id)->delete();
                self::fail('Direct SQL must not delete an approved record in '.$table.'.');
            } catch (QueryException $exception) {
                self::assertStringContainsString('Approved fixed-asset register records are immutable', $exception->getMessage());
            }
        }
    }

    public function test_asset_positions_report_active_and_disposed_totals_separately(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload($cooperativeId, $entryId));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        $report = app(PcscFixedAssetLedgerReconciliationService::class)
            ->approvedAssetPositions($cooperativeId);

        self::assertSame('disposed', $report['assets'][0]['status']);
        self::assertSame('0.00', $report['totals']['gross_cost']);
        self::assertSame('0.00', $report['totals']['net_book_value']);
        self::assertSame([
            'gross_cost' => '10000.00',
            'accumulated_depreciation' => '6500.00',
            'accumulated_impairment' => '500.00',
            'net_book_value' => '0.00',
        ], $report['disposed_totals']);
    }

    public function test_reconciles_approved_acquisition_depreciation_impairment_and_disposal_to_posted_journals(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $entryId = $this->postedDisposalEntry($cooperativeId);
        $registry = app(PcscFixedAssetDisposalRegistry::class);
        $draft = $registry->createDraft($this->payload($cooperativeId, $entryId));
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV signé');

        $result = app(PcscFixedAssetLedgerReconciliationService::class)
            ->reconcileApprovedRegisters($cooperativeId);

        self::assertSame('reconciled', $result['status']);
        self::assertSame(4, $result['checked']);
        self::assertSame([], $result['discrepancies']);
    }
}
