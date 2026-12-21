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
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FixedAssetWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_cooperative_admin_can_open_only_its_own_fixed_asset_workspace(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Registre des immobilisations')
            ->assertSee('Immobilisations');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $otherCooperative->getKey()))
            ->assertForbidden();

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.acquisitions.create', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_super_admin_can_open_only_an_assigned_cooperative_fixed_asset_workspace(): void
    {
        $assigned = Cooperative::factory()->active()->create();
        $unassigned = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('super_admin');

        $actor->cooperatives()->attach($assigned->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $assigned->getKey()))
            ->assertOk();

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $unassigned->getKey()))
            ->assertForbidden();
    }

    public function test_workspace_rejects_invalid_historical_cutoff_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', [
                'cooperativeId' => $cooperative->getKey(),
                'as_of_date' => '2026-02-31',
            ]))
            ->assertSessionHasErrors('as_of_date');
    }

    public function test_cooperative_admin_can_open_fixed_asset_reconciliation_for_its_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.reconciliation', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Contrôle des immobilisations')
            ->assertSee('Rapprochement registres / grand livre');
    }

    public function test_acquisition_creation_is_available_to_cooperative_admin_but_approval_is_segregated(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        self::assertTrue($cooperativeAdmin->hasPermission('accounting.fixed_assets.create'));
        self::assertFalse($cooperativeAdmin->hasPermission('accounting.fixed_assets.approve'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.create'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.approve'));

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.acquisitions.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvelle acquisition');

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.fixed-assets.acquisitions.approve', [
                'cooperativeId' => $cooperative->getKey(),
                'acquisitionId' => (string) Str::ulid(),
            ]), ['approval_evidence' => 'PV de validation'])
            ->assertForbidden();
    }

    public function test_depreciation_creation_is_scoped_and_approval_is_segregated(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        self::assertTrue($cooperativeAdmin->hasPermission('accounting.fixed_assets.depreciation.create'));
        self::assertFalse($cooperativeAdmin->hasPermission('accounting.fixed_assets.depreciation.approve'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.depreciation.approve'));

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.depreciations.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvel amortissement');

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.depreciations.create', $otherCooperative->getKey()))
            ->assertForbidden();

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.fixed-assets.depreciations.approve', [
                'cooperativeId' => $cooperative->getKey(),
                'depreciationId' => (string) Str::ulid(),
            ]), ['approval_evidence' => 'PV de validation'])
            ->assertForbidden();
    }

    public function test_impairment_creation_is_scoped_and_approval_is_segregated(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        self::assertTrue($cooperativeAdmin->hasPermission('accounting.fixed_assets.impairment.create'));
        self::assertFalse($cooperativeAdmin->hasPermission('accounting.fixed_assets.impairment.approve'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.impairment.approve'));

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.impairments.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvelle dépréciation');

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.impairments.create', $otherCooperative->getKey()))
            ->assertForbidden();

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.fixed-assets.impairments.approve', [
                'cooperativeId' => $cooperative->getKey(),
                'impairmentId' => (string) Str::ulid(),
            ]), ['approval_evidence' => 'Rapport de valeur'])
            ->assertForbidden();
    }

    public function test_cooperative_admin_can_submit_acquisition_with_private_evidence(): void
    {
        Storage::fake('local');
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $entryId = $this->postedAcquisitionEntry((string) $cooperative->getKey());

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.fixed-assets.acquisitions.store', $cooperative->getKey()), [
                'asset_reference' => 'IMM-WEB-001',
                'asset_label' => 'Machine de production',
                'acquisition_date' => '2026-02-01',
                'acquisition_cost' => '10000.00',
                'asset_account_code' => '2310',
                'acquisition_journal_entry_id' => $entryId,
                'evidence' => UploadedFile::fake()->create('facture.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()));

        $asset = AccountingFixedAssetAcquisition::query()->where('asset_reference', 'IMM-WEB-001')->firstOrFail();
        self::assertSame('draft', $asset->status);
        self::assertSame((string) $actor->getKey(), (string) $asset->created_by);
        Storage::disk('local')->assertExists($asset->evidence_reference);
        self::assertSame(hash_file('sha256', Storage::disk('local')->path($asset->evidence_reference)), $asset->evidence_sha256);

        $evidenceResponse = $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.acquisitions.evidence', [
                'cooperativeId' => $cooperative->getKey(),
                'acquisitionId' => $asset->getKey(),
            ]))
            ->assertOk();

        self::assertEqualsCanonicalizing(
            ['private', 'no-store'],
            array_map('trim', explode(',', (string) $evidenceResponse->headers->get('Cache-Control')))
        );
    }

    public function test_root_can_open_global_fixed_asset_workspace_for_a_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('super_admin_root');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()))
            ->assertOk();
    }

    public function test_accounting_workspace_is_scoped_to_the_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.index', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Journaux comptables')
            ->assertSee('Périodes comptables');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.index', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_cooperative_admin_can_configure_journals_only_in_its_own_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.journals.store', $cooperative->getKey()), [
                'code' => 'ACH',
                'label' => 'Journal des achats',
                'type' => 'purchases',
                'numbering_prefix' => 'ACH',
            ])
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $this->assertDatabaseHas('accounting_journals', [
            'cooperative_id' => $cooperative->getKey(),
            'code' => 'ACH',
            'numbering_prefix' => 'ACH',
        ]);

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.journals.store', $otherCooperative->getKey()), [
                'code' => 'ACH',
                'label' => 'Journal des achats',
                'type' => 'purchases',
                'numbering_prefix' => 'ACH',
            ])
            ->assertForbidden();
    }

    public function test_cooperative_admin_can_open_a_non_overlapping_accounting_period(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.periods.store', $cooperative->getKey()), [
                'period_code' => 'FY2027',
                'starts_on' => '2027-01-01',
                'ends_on' => '2027-12-31',
            ])
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $this->assertDatabaseHas('accounting_periods', [
            'cooperative_id' => $cooperative->getKey(),
            'period_code' => 'FY2027',
            'status' => 'open',
            'opened_by' => $actor->getKey(),
        ]);
    }

    public function test_accounting_period_close_requires_separate_permission_and_records_actor(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2027',
            '2027-01-01',
            '2027-12-31',
        );
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.periods.request-closure', [
                'cooperativeId' => $cooperative->getKey(),
                'periodId' => $period->getKey(),
            ]), ['closure_note' => 'Clôture contrôlée'])
            ->assertForbidden();

        $this->actingAs($root)
            ->post(route('backoffice.accounting.periods.request-closure', [
                'cooperativeId' => $cooperative->getKey(),
                'periodId' => $period->getKey(),
            ]), ['closure_note' => 'Clôture contrôlée'])
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $reviewer = $this->userWithRole('super_admin');
        $reviewer->cooperatives()->attach($cooperative->getKey());

        $this->actingAs($reviewer)
            ->post(route('backoffice.accounting.periods.approve-closure', [
                'cooperativeId' => $cooperative->getKey(),
                'periodId' => $period->getKey(),
            ]))
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $this->assertDatabaseHas('accounting_periods', [
            'id' => $period->getKey(),
            'status' => 'closed',
            'closed_by' => $reviewer->getKey(),
            'closure_note' => 'Clôture contrôlée',
        ]);
    }

    public function test_accounting_reports_are_available_only_within_the_authorized_cooperative_scope(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Grand livre et balance générale')
            ->assertSee('Balance générale');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_accounting_reports_reject_invalid_dates_and_account_codes(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports', [
                'cooperativeId' => $cooperative->getKey(),
                'starts_on' => '2026-02-30',
                'ends_on' => '2026-12-31',
            ]))
            ->assertSessionHasErrors('starts_on');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports', [
                'cooperativeId' => $cooperative->getKey(),
                'report' => 'general_ledger',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
                'account_code' => 'ABC',
            ]))
            ->assertSessionHasErrors('account_code');
    }

    public function test_disposal_workspace_is_scoped_and_approval_is_segregated(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        self::assertTrue($cooperativeAdmin->hasPermission('accounting.fixed_assets.disposal.create'));
        self::assertFalse($cooperativeAdmin->hasPermission('accounting.fixed_assets.disposal.approve'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.disposal.approve'));

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.disposals.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvelle sortie d’immobilisation');

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.disposals.create', $otherCooperative->getKey()))
            ->assertForbidden();

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.fixed-assets.disposals.approve', [
                'cooperativeId' => $cooperative->getKey(),
                'disposalId' => (string) Str::ulid(),
            ]), ['approval_evidence' => 'PV de validation'])
            ->assertForbidden();
    }

    public function test_depreciation_workspace_shows_a_read_only_straight_line_preview_for_its_approved_asset(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $entryId = $this->postedAcquisitionEntry((string) $cooperative->getKey());
        $registry = app(PcscFixedAssetAcquisitionRegistry::class);
        $creatorId = (string) Str::ulid();
        $draft = $registry->createDraft([
            'cooperative_id' => (string) $cooperative->getKey(),
            'asset_reference' => 'PREVIEW-001',
            'asset_label' => 'Équipement de test',
            'acquisition_date' => '2026-02-01',
            'acquisition_cost' => '10000.00',
            'asset_account_code' => '2310',
            'acquisition_journal_entry_id' => $entryId,
            'evidence_reference' => 'accounting/fixed-assets/test/acquisition.pdf',
            'evidence_sha256' => hash('sha256', 'evidence'),
            'created_by' => $creatorId,
        ]);
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Acquisition contrôlée');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.depreciations.create', [
                'cooperativeId' => $cooperative->getKey(),
                'preview' => '1',
                'preview_asset_reference' => 'PREVIEW-001',
                'residual_value' => '1000.00',
                'useful_life_years' => '5',
                'in_service_date' => '2026-02-01',
                'as_of_date' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('Simulateur indicatif')
            ->assertSee('Base amortissable')
            ->assertSee('9000.00 MAD')
            ->assertSee('Comparaison avec le registre auxiliaire approuvé')
            ->assertSee('Amortissements cumulés')
            ->assertSee('10000.00 MAD')
            ->assertSee('Aucun montant ni aucune écriture n’est enregistré');

        self::assertDatabaseCount('accounting_fixed_asset_depreciation_events', 0);
    }

    public function test_depreciation_preview_rejects_an_in_service_date_before_acquisition(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $entryId = $this->postedAcquisitionEntry((string) $cooperative->getKey());
        $draft = app(PcscFixedAssetAcquisitionRegistry::class)->createDraft([
            'cooperative_id' => (string) $cooperative->getKey(),
            'asset_reference' => 'PREVIEW-002',
            'asset_label' => 'Équipement de test',
            'acquisition_date' => '2026-02-01',
            'acquisition_cost' => '10000.00',
            'asset_account_code' => '2310',
            'acquisition_journal_entry_id' => $entryId,
            'evidence_reference' => 'accounting/fixed-assets/test/acquisition.pdf',
            'evidence_sha256' => hash('sha256', 'evidence'),
            'created_by' => (string) Str::ulid(),
        ]);
        app(PcscFixedAssetAcquisitionRegistry::class)->approve(
            (string) $draft->getKey(),
            (string) Str::ulid(),
            'Acquisition contrôlée',
        );

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.depreciations.create', [
                'cooperativeId' => $cooperative->getKey(),
                'preview' => '1',
                'preview_asset_reference' => 'PREVIEW-002',
                'residual_value' => '1000.00',
                'useful_life_years' => '5',
                'in_service_date' => '2026-01-31',
                'as_of_date' => '2026-12-31',
            ]))
            ->assertSessionHasErrors('in_service_date');
    }

    private function postedAcquisitionEntry(string $cooperativeId): string
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-WEB-'.uniqid(),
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
            'idempotency_key' => 'asset-web-'.uniqid(),
            'description' => 'Acquisition immobilisation',
            'lines' => [
                ['account_code' => '2310', 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_code' => '5161', 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ]);

        return (string) $entry->getKey();
    }

    private function userWithRole(string $roleSlug, ?string $cooperativeId = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperativeId,
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
