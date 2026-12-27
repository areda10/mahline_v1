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
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscFixedAssetAcquisitionRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function postedAcquisitionEntry(string $cooperativeId): string
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-ACQ-'.uniqid(),
            'title' => 'PCSC immobilisations',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);
        foreach (['2310', '5161'] as $code) {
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
        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-02-01',
            'idempotency_key' => 'asset-acquisition-'.uniqid(),
            'description' => 'Acquisition immobilisation',
            'lines' => [
                ['account_code' => '2310', 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ]);

        return (string) $entry->getKey();
    }

    private function payload(string $coop, string $entry): array
    {
        return [
            'cooperative_id' => $coop,
            'asset_reference' => 'IMM-ACQ-001',
            'asset_label' => 'Machine',
            'acquisition_date' => '2026-02-01',
            'acquisition_cost' => '10000.00',
            'asset_account_code' => '2310',
            'acquisition_journal_entry_id' => $entry,
            'evidence_reference' => 'documents/acquisitions/IMM-ACQ-001.pdf',
            'evidence_sha256' => hash('sha256', 'preuve acquisition'),
            'created_by' => (string) Str::ulid(),
        ];
    }

    public function test_acquisition_requires_a_creator_ulid(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        unset($payload['created_by']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid creator ULID is required.');
        app(PcscFixedAssetAcquisitionRegistry::class)->createDraft($payload);
    }

    public function test_legacy_acquisition_draft_without_creator_cannot_be_approved(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        DB::table('accounting_fixed_asset_acquisitions')->where('id', $draft->getKey())->update(['created_by' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A valid draft creator is required before approval.');
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV acquisition validé');
    }

    public function test_acquisition_requires_approval_and_is_resolvable_only_after_approval(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));

        self::assertSame('10000.00', $draft->acquisition_cost);
        try {
            $registry->resolveApproved((string) $coop->getKey(), 'IMM-ACQ-001');
            self::fail('Draft acquisitions must not be resolvable as approved assets.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV acquisition validé');
        self::assertSame('approved', $approved->status);
        self::assertSame('10000.00', $registry->resolveApproved((string) $coop->getKey(), 'IMM-ACQ-001')->acquisition_cost);
    }

    public function test_rejects_acquisition_amount_not_matching_posted_debit(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $payload['acquisition_cost'] = '9999.99';

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetAcquisitionRegistry::class)->createDraft($payload);
    }

    public function test_rejects_wrong_cooperative_or_date_entry(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $first->getKey());
        $payload = $this->payload((string) $second->getKey(), $entry);

        $this->expectException(InvalidArgumentException::class);
        app(PcscFixedAssetAcquisitionRegistry::class)->createDraft($payload);
    }

    public function test_acquisition_creator_cannot_approve_their_own_draft(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $payload = $this->payload((string) $coop->getKey(), $entry);
        $creatorId = $payload['created_by'];
        $draft = $registry->createDraft($payload);

        $this->expectException(InvalidArgumentException::class);
        $registry->approve((string) $draft->getKey(), $creatorId, 'PV acquisition validé');
    }

    public function test_mysql_rejects_direct_approval_without_distinct_checker(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            self::markTestSkipped('Fixed-asset database triggers are enforced on MySQL.');
        }

        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $draft = app(PcscFixedAssetAcquisitionRegistry::class)
            ->createDraft($this->payload((string) $coop->getKey(), $entry));

        try {
            DB::table('accounting_fixed_asset_acquisitions')
                ->where('id', $draft->getKey())
                ->update([
                    'status' => 'approved',
                    'approved_by' => $draft->created_by,
                    'approved_at' => now(),
                    'approval_evidence' => 'Tentative SQL directe',
                ]);
            self::fail('MySQL must reject approval when maker and checker are identical.');
        } catch (QueryException) {
            self::assertSame('draft', $draft->fresh()->status);
        }
    }

    public function test_mysql_rejects_direct_insert_of_an_approved_fixed_asset(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            self::markTestSkipped('Fixed-asset database triggers are enforced on MySQL.');
        }

        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $draft = app(PcscFixedAssetAcquisitionRegistry::class)
            ->createDraft($this->payload((string) $coop->getKey(), $entry));

        $attributes = $draft->getAttributes();
        $attributes['id'] = (string) Str::ulid();
        $attributes['status'] = 'approved';
        $attributes['approved_by'] = (string) Str::ulid();
        $attributes['approved_at'] = now();
        $attributes['approval_evidence'] = 'Tentative insertion directe';
        $attributes['created_at'] = now();
        $attributes['updated_at'] = now();

        try {
            DB::table('accounting_fixed_asset_acquisitions')->insert($attributes);
            self::fail('MySQL must reject direct insertion of an already approved fixed asset.');
        } catch (QueryException) {
            self::assertDatabaseCount('accounting_fixed_asset_acquisitions', 1);
        }
    }

    public function test_approved_acquisition_is_immutable(): void
    {
        $coop = Cooperative::factory()->active()->create();
        $entry = $this->postedAcquisitionEntry((string) $coop->getKey());
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $draft = $registry->createDraft($this->payload((string) $coop->getKey(), $entry));
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'PV validé');

        $this->expectException(LogicException::class);
        $approved->asset_label = 'Modification interdite';
        $approved->save();
    }
}
