<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class JournalEntryWriteWorkspaceTest extends TestCase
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

    public function test_cooperative_admin_can_create_and_post_a_balanced_mad_entry_in_its_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting($cooperative);
        $actor = $this->userForCooperative($cooperative);

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvelle écriture comptable')
            ->assertSee('5161 — Banques');

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.entries.store', $cooperative->getKey()), [
                'journal_code' => 'OD',
                'accounting_date' => '2026-06-15',
                'description' => 'Écriture manuelle de test',
                'idempotency_key' => (string) Str::ulid(),
                'lines' => [
                    ['account_code' => '5161', 'debit' => '125.00', 'credit' => ''],
                    ['account_code' => '7111', 'debit' => '', 'credit' => '125.00'],
                    ['account_code' => '', 'debit' => '', 'credit' => ''],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accounting_journal_entries', [
            'cooperative_id' => $cooperative->getKey(),
            'journal_code' => 'OD',
            'status' => 'posted',
            'currency' => 'MAD',
            'description' => 'Écriture manuelle de test',
            'created_by' => $actor->getKey(),
            'total_debit' => '125.00',
            'total_credit' => '125.00',
        ]);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_manual_entry_workspace_rejects_unbalanced_entries_without_persisting(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting($cooperative);
        $actor = $this->userForCooperative($cooperative);

        $this->actingAs($actor)
            ->from(route('backoffice.accounting.entries.create', $cooperative->getKey()))
            ->post(route('backoffice.accounting.entries.store', $cooperative->getKey()), [
                'journal_code' => 'OD',
                'accounting_date' => '2026-06-15',
                'idempotency_key' => (string) Str::ulid(),
                'lines' => [
                    ['account_code' => '5161', 'debit' => '125.00', 'credit' => ''],
                    ['account_code' => '7111', 'debit' => '', 'credit' => '124.99'],
                ],
            ])
            ->assertRedirect(route('backoffice.accounting.entries.create', $cooperative->getKey()))
            ->assertSessionHasErrors('entry');

        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertDatabaseCount('accounting_journal_lines', 0);
    }

    public function test_manual_entry_routes_enforce_cooperative_scope(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userForCooperative($otherCooperative);

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.create', $cooperative->getKey()))
            ->assertForbidden();

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.entries.store', $cooperative->getKey()), [])
            ->assertForbidden();
    }

    private function configureAccounting(Cooperative $cooperative): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'WRITE-'.strtoupper(bin2hex(random_bytes(4))),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([['5161', 'Banques'], ['7111', 'Ventes']] as [$code, $label]) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => $label,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => false,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('a', 64),
            ]);
        }

        $chart->update(['status' => 'published']);
        app(CooperativeAccountingConfigurationService::class)->configure(
            (string) $cooperative->getKey(),
            'normal',
            (string) $chart->getKey(),
        );
        app(AccountingJournalConfigurationService::class)->create((string) $cooperative->getKey(), [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
            'numbering_prefix' => 'OD',
        ]);
        app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
    }

    private function userForCooperative(Cooperative $cooperative): User
    {
        $role = Role::query()->where('slug', 'cooperative_admin')->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
