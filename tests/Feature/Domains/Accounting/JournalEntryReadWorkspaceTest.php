<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class JournalEntryReadWorkspaceTest extends TestCase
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

    public function test_cooperative_admin_can_filter_and_consult_its_journal_entries_and_lines(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', [
                'cooperativeId' => $cooperative->getKey(),
                'journal_code' => 'OD',
                'period_id' => AccountingPeriod::query()
                    ->where('cooperative_id', $cooperative->getKey())->value('id'),
                'from_date' => '2026-12-01',
                'to_date' => '2026-12-31',
                'account_code' => '5161',
                'status' => 'posted',
            ]))
            ->assertOk()
            ->assertSee('OD-000001')
            ->assertViewHas('entries', fn ($entries): bool => $entries->total() === 1);

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.show', [
                'cooperativeId' => $cooperative->getKey(),
                'entryId' => $entry->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Lignes comptables')
            ->assertSee('5161')
            ->assertSee('7111')
            ->assertSee('100.00');
    }

    public function test_entry_listing_is_paginated_and_keeps_filters_in_pagination_links(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $service = app(JournalEntryPostingService::class);

        for ($index = 1; $index <= 26; $index++) {
            $service->post($this->payload((string) $cooperative->getKey(), 'pagination-'.$index));
        }

        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', [
                'cooperativeId' => $cooperative->getKey(),
                'journal_code' => 'OD',
            ]))
            ->assertOk()
            ->assertViewHas('entries', function ($entries): bool {
                return $entries->total() === 26
                    && $entries->count() === 25
                    && str_contains($entries->nextPageUrl() ?? '', 'journal_code=OD');
            });
    }

    public function test_entry_read_routes_do_not_leak_other_cooperatives(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $this->configureAccounting((string) $otherCooperative->getKey());
        $ownEntry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey(), 'own-entry'));
        $otherEntry = app(JournalEntryPostingService::class)->post($this->payload((string) $otherCooperative->getKey(), 'other-entry'));

        // Journal numbering is scoped to a cooperative, so both entries may share OD-000001.
        $this->assertSame($ownEntry->entry_number, $otherEntry->entry_number);

        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Écriture de consultation own-entry')
            ->assertDontSee('Écriture de consultation other-entry');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.show', [
                'cooperativeId' => $cooperative->getKey(),
                'entryId' => $otherEntry->getKey(),
            ]))
            ->assertNotFound();

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_csv_export_preserves_filters_and_never_includes_another_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $this->configureAccounting((string) $otherCooperative->getKey());
        $ownPayload = $this->payload((string) $cooperative->getKey(), 'export-own');
        $ownPayload['description'] = '=HYPERLINK("https://example.invalid","ouvrir")';
        app(JournalEntryPostingService::class)->post($ownPayload);
        app(JournalEntryPostingService::class)->post($this->payload((string) $otherCooperative->getKey(), 'export-other'));
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $response = $this->actingAs($actor)->get(route('backoffice.accounting.entries.export', [
            'cooperativeId' => $cooperative->getKey(),
            'journal_code' => 'OD',
            'status' => 'posted',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Écriture de consultation export-other', $csv);
        $csvHeader = str_getcsv(explode("\n", ltrim($csv, "\xEF\xBB\xBF"))[0], ';', '"', '\\\\');
        $this->assertSame([
            'Date comptable', 'Journal', 'Numéro', 'Libellé écriture',
            'N° ligne', 'Compte PCSC', 'Libellé ligne', 'Type auxiliaire',
            'Référence auxiliaire', 'Débit', 'Crédit', 'Devise', 'État',
        ], $csvHeader);
        $this->assertStringContainsString(';5161;', $csv);
        $this->assertStringContainsString(';7111;', $csv);
        $this->assertStringContainsString(';100.00;', $csv);
    }

    public function test_general_ledger_and_trial_balance_csv_exports_are_scoped_and_formula_safe(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $this->configureAccounting((string) $otherCooperative->getKey());
        $ownPayload = $this->payload((string) $cooperative->getKey(), 'report-export-own');
        $ownPayload['description'] = '=HYPERLINK("https://example.invalid","ouvrir")';
        app(JournalEntryPostingService::class)->post($ownPayload);
        app(JournalEntryPostingService::class)->post($this->payload((string) $otherCooperative->getKey(), 'report-export-other'));
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $trialBalance = $this->actingAs($actor)->get(route('backoffice.accounting.reports.export', [
            'cooperativeId' => $cooperative->getKey(),
            'report' => 'trial_balance',
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]));
        $trialBalance->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $trialCsv = $trialBalance->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $trialCsv);
        $trialHeader = str_getcsv(explode("\n", ltrim($trialCsv, "\xEF\xBB\xBF"))[0], ';', '"', '\\\\');
        $this->assertSame([
            'Version du plan', 'Compte', 'Intitulé', 'Sens normal',
            'Solde initial débit', 'Solde initial crédit',
            'Mouvements débit', 'Mouvements crédit',
            'Solde final débit', 'Solde final crédit', 'Devise', 'Du', 'Au',
        ], $trialHeader);
        $this->assertStringNotContainsString('report-export-other', $trialCsv);
        $this->assertStringContainsString('100.00', $trialCsv);

        $ledger = $this->actingAs($actor)->get(route('backoffice.accounting.reports.export', [
            'cooperativeId' => $cooperative->getKey(),
            'report' => 'general_ledger',
            'account_code' => '5161',
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]));
        $ledger->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $ledgerCsv = $ledger->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $ledgerCsv);
        $this->assertStringContainsString('Solde progressif', $ledgerCsv);
        $this->assertStringContainsString("'=HYPERLINK", $ledgerCsv);
        $this->assertStringContainsString('OUVERTURE', $ledgerCsv);
        $this->assertStringContainsString('100.00', $ledgerCsv);
        $this->assertStringNotContainsString('report-export-other', $ledgerCsv);

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports.export', [
                'cooperativeId' => $otherCooperative->getKey(),
                'report' => 'trial_balance',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-31',
            ]))
            ->assertForbidden();
    }

    public function test_general_ledger_csv_export_streams_all_pages_with_continuous_running_balance(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $posting = app(JournalEntryPostingService::class);

        // 501 account lines cross the export's 500-row page boundary.
        for ($index = 1; $index <= 501; $index++) {
            $posting->post($this->payload(
                (string) $cooperative->getKey(),
                'large-ledger-export-'.$index,
            ));
        }

        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $response = $this->actingAs($actor)->get(route('backoffice.accounting.reports.export', [
            'cooperativeId' => $cooperative->getKey(),
            'report' => 'general_ledger',
            'account_code' => '5161',
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]));

        $response->assertOk();
        $csv = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
        $rows = array_map(
            static fn (string $line): array => str_getcsv($line, ';', '"', '\\\\'),
            array_filter(explode("\n", trim($csv)), static fn (string $line): bool => $line !== ''),
        );
        $entryRows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => isset($row[2]) && str_starts_with($row[2], 'OD-'),
        ));

        $this->assertCount(501, $entryRows);
        $this->assertSame('50100.00', $entryRows[500][10]);
        $this->assertSame('50100.00', $rows[array_key_last($rows)][10]);
    }

    public function test_accounting_reports_reject_non_mad_currency_before_generating_csv(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports', [
                'cooperativeId' => $cooperative->getKey(),
                'report' => 'trial_balance',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-31',
                'currency' => 'EUR',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('currency');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.reports.export', [
                'cooperativeId' => $cooperative->getKey(),
                'report' => 'trial_balance',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-31',
                'currency' => 'EUR',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('currency');
    }

    public function test_csv_export_rejects_access_to_an_unassigned_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.export', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_entry_filters_reject_invalid_dates_and_foreign_periods(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $this->configureAccounting((string) $cooperative->getKey());
        $this->configureAccounting((string) $otherCooperative->getKey());
        $foreignPeriodId = AccountingPeriod::query()
            ->where('cooperative_id', $otherCooperative->getKey())->value('id');
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', [
                'cooperativeId' => $cooperative->getKey(),
                'from_date' => '2026-02-31',
            ]))
            ->assertSessionHasErrors('from_date');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.entries.index', [
                'cooperativeId' => $cooperative->getKey(),
                'period_id' => $foreignPeriodId,
            ]))
            ->assertSessionHasErrors('period_id');
    }

    private function configureAccounting(string $cooperativeId): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-READ-'.strtoupper(bin2hex(random_bytes(4))),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('d', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([
            ['code' => '5161', 'label' => 'Banques'],
            ['code' => '7111', 'label' => 'Ventes de marchandises'],
        ] as $account) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $account['code'],
                'label_official_fr' => $account['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => false,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('d', 64),
            ]);
        }

        $chart->update(['status' => 'published']);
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
    }

    private function payload(string $cooperativeId, string $key = 'read-entry-001'): array
    {
        return [
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'idempotency_key' => $key,
            'description' => 'Écriture de consultation '.$key,
            'lines' => [
                ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
            ],
        ];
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
