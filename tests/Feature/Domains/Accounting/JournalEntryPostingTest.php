<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\JournalEntryReversalService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class JournalEntryPostingTest extends TestCase
{
    use RefreshDatabase;

    private function configureChart(string $cooperativeId, string $numberingPrefix = 'OD'): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-NORMAL-'.uniqid(),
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
            [
                'code' => '5162',
                'label' => 'Banques avec ventilation obligatoire',
                'operation_split_required' => true,
            ],
            [
                'code' => '4111',
                'label' => 'Clients avec auxiliaire obligatoire',
                'is_collective' => true,
                'auxiliary_type' => 'customer',
            ],
        ] as $item) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $item['code'],
                'label_official_fr' => $item['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => $item['is_collective'] ?? false,
                'auxiliary_type' => $item['auxiliary_type'] ?? null,
                'operation_split_required' => $item['operation_split_required'] ?? false,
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
            'numbering_prefix' => $numberingPrefix,
        ]);
    }

    private function payload(string $cooperativeId, string $key = 'journal-test-001'): array
    {
        return [
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'idempotency_key' => $key,
            'description' => 'Écriture de test équilibrée',
            'lines' => [
                ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
            ],
        ];
    }

    public function test_posts_balanced_entry_and_persists_both_sides(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $this->assertSame('posted', $entry->status);
        $this->assertSame('100.00', $entry->total_debit);
        $this->assertSame('100.00', $entry->total_credit);
        $this->assertCount(2, $entry->lines);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_assigns_sequential_entry_numbers_per_cooperative_and_journal(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $service = app(JournalEntryPostingService::class);

        $first = $service->post($this->payload((string) $cooperative->getKey(), 'numbering-001'));
        $secondPayload = $this->payload((string) $cooperative->getKey(), 'numbering-002');
        $secondPayload['accounting_date'] = '2026-12-18';
        $second = $service->post($secondPayload);

        $this->assertSame('OD-000001', $first->entry_number);
        $this->assertSame('OD-000002', $second->entry_number);
        $this->assertDatabaseHas('accounting_journal_entries', [
            'id' => $first->getKey(),
            'entry_number' => 'OD-000001',
        ]);
    }

    public function test_uses_the_configured_journal_numbering_prefix(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey(), 'ODX');

        $entry = app(JournalEntryPostingService::class)->post(
            $this->payload((string) $cooperative->getKey(), 'custom-prefix-001'),
        );

        $this->assertSame('ODX-000001', $entry->entry_number);
        $this->assertSame('posted', $entry->status);
        $this->assertNotNull($entry->posted_at);
    }

    public function test_persists_the_exact_chart_version_used_for_posting(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());

        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $this->assertNotEmpty($entry->chart_version_id);
        $this->assertDatabaseHas('accounting_journal_entries', [
            'id' => $entry->getKey(),
            'chart_version_id' => $entry->chart_version_id,
        ]);
    }

    public function test_rejects_unknown_account_code_without_persisting_entry(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'][0]['account_code'] = '9999';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unknown, non-postable, or not validated');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_unbalanced_entry_without_persisting_anything(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'][1]['credit'] = '99.99';

        try {
            app(JournalEntryPostingService::class)->post($payload);
            $this->fail('An unbalanced journal entry must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('not balanced', $exception->getMessage());
        }

        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertDatabaseCount('accounting_journal_lines', 0);
    }

    public function test_rejects_a_single_amount_above_decimal_column_precision(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'][0]['debit'] = '1000000000000.00';
        $payload['lines'][1]['credit'] = '1000000000000.00';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('exceed the database DECIMAL(14, 2) limit');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_balanced_totals_above_decimal_column_precision(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'] = [
            ['account_code' => '5161', 'debit' => '600000000000.00', 'credit' => '0.00'],
            ['account_code' => '5161', 'debit' => '600000000000.00', 'credit' => '0.00'],
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '600000000000.00'],
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '600000000000.00'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Journal entry totals exceed the database DECIMAL(14, 2) limit');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_invalid_currency_and_journal_metadata_before_persistence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['currency'] = 'mad';

        try {
            app(JournalEntryPostingService::class)->post($payload);
            $this->fail('A lowercase currency code must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('three-letter uppercase', $exception->getMessage());
        }

        $payload = $this->payload((string) $cooperative->getKey(), 'source-pair-001');
        $payload['source_type'] = 'invoice';

        try {
            app(JournalEntryPostingService::class)->post($payload);
            $this->fail('A source type without a source ID must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('source_type and source_id', $exception->getMessage());
        }

        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    public function test_rejects_incomplete_auxiliary_reference_on_journal_line(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'][0]['auxiliary_type'] = 'member';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('auxiliary_type and auxiliary_id');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_account_line_without_required_operation_category_split(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), 'missing-operation-split');
        $payload['lines'] = [
            ['account_code' => '5162', 'debit' => '100.00', 'credit' => '0.00'],
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('requires an operation category split');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_collective_account_line_without_auxiliary_reference(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), 'missing-auxiliary');
        $payload['lines'] = [
            ['account_code' => '4111', 'debit' => '100.00', 'credit' => '0.00'],
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('requires an auxiliary reference of type customer');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_rejects_collective_account_line_with_wrong_auxiliary_type(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $payload = $this->payload((string) $cooperative->getKey(), 'wrong-auxiliary-type');
        $payload['lines'] = [
            [
                'account_code' => '4111',
                'debit' => '100.00',
                'credit' => '0.00',
                'auxiliary_type' => 'supplier',
                'auxiliary_id' => 'SUP-001',
            ],
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('requires an auxiliary reference of type customer');
        app(JournalEntryPostingService::class)->post($payload);
    }

    public function test_same_idempotency_key_and_payload_returns_existing_entry(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $service = app(JournalEntryPostingService::class);
        $payload = $this->payload((string) $cooperative->getKey());

        $first = $service->post($payload);
        $retry = $service->post($payload);

        $this->assertSame($first->getKey(), $retry->getKey());
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_rejects_reuse_of_idempotency_key_with_different_payload(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $service = app(JournalEntryPostingService::class);
        $service->post($this->payload((string) $cooperative->getKey()));
        $payload = $this->payload((string) $cooperative->getKey());
        $payload['lines'][0]['debit'] = '101.00';
        $payload['lines'][1]['credit'] = '101.00';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('different accounting payload');
        $service->post($payload);
    }

    public function test_journal_entry_is_immutable_after_posting(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $this->expectException(\LogicException::class);
        $entry->description = 'Modification interdite';
        $entry->save();
    }

    public function test_posted_journal_line_cannot_be_changed_or_deleted(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $line = $entry->lines->first();

        try {
            $line->description = 'Modification interdite';
            $line->save();
            $this->fail('A posted journal line must be immutable.');
        } catch (\LogicException) {
            $this->assertDatabaseHas('accounting_journal_lines', [
                'id' => $line->getKey(),
                'description' => null,
            ]);
        }

        $this->expectException(\LogicException::class);
        $line->delete();
    }

    public function test_reversal_creates_opposite_posted_entry_and_same_key_retry_is_idempotent(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $original = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $service = app(JournalEntryReversalService::class);

        $reversal = $service->reverse((string) $original->getKey(), '2026-12-18', 'reverse-001');
        $retry = $service->reverse((string) $original->getKey(), '2026-12-18', 'reverse-001');

        $this->assertSame($reversal->getKey(), $retry->getKey());
        $this->assertSame('posted', $reversal->status);
        $this->assertSame((string) $original->getKey(), (string) $reversal->reversal_of_entry_id);
        $this->assertSame('0.00', $reversal->lines[0]->debit);
        $this->assertSame('100.00', $reversal->lines[0]->credit);
        $this->assertDatabaseCount('accounting_journal_entries', 2);
    }

    public function test_reversal_same_key_with_different_date_is_rejected(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $original = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $service = app(JournalEntryReversalService::class);
        $service->reverse((string) $original->getKey(), '2026-12-18', 'reverse-date-001');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('different reversal request');
        $service->reverse((string) $original->getKey(), '2026-12-19', 'reverse-date-001');
    }

    public function test_reversal_rejects_a_different_second_reversal_request(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $original = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $service = app(JournalEntryReversalService::class);
        $service->reverse((string) $original->getKey(), '2026-12-18', 'reverse-002');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already been reversed');
        $service->reverse((string) $original->getKey(), '2026-12-19', 'reverse-003');
    }

    public function test_posting_rejects_a_forged_reversal_link_or_non_opposite_lines(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $original = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $payload = $this->payload((string) $cooperative->getKey(), 'forged-reversal-001');
        $payload['source_type'] = 'journal_reversal';
        $payload['source_id'] = (string) $original->getKey();
        $payload['reversal_of_entry_id'] = (string) $original->getKey();

        try {
            app(JournalEntryPostingService::class)->post($payload);
            $this->fail('A reversal with the original debit/credit direction must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('exact opposite', $exception->getMessage());
        }

        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_database_prevents_direct_mutation_of_posted_entries_and_lines(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Database triggers are verified on MySQL/MariaDB.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $this->configureChart((string) $cooperative->getKey());
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $line = $entry->lines->first();

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')
                ->where('id', $entry->getKey())
                ->update(['description' => 'SQL direct interdit'])
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')->insert([
                'id' => (string) Str::ulid(),
                'cooperative_id' => $cooperative->getKey(),
                'journal_code' => 'OD',
                'entry_number' => 'OD-999999',
                'accounting_date' => '2026-12-17',
                'status' => 'posted',
                'currency' => 'MAD',
                'idempotency_key' => 'direct-posted-insert',
                'payload_hash' => str_repeat('a', 64),
                'total_debit' => '10.00',
                'total_credit' => '10.00',
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ])
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')
                ->where('id', $entry->getKey())
                ->update(['total_debit' => '999.00'])
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')
                ->where('id', $entry->getKey())
                ->delete()
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_lines')
                ->where('id', $line->getKey())
                ->update(['description' => 'SQL direct interdit'])
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_lines')
                ->where('id', $line->getKey())
                ->delete()
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_lines')->insert([
                'id' => (string) Str::ulid(),
                'journal_entry_id' => $entry->getKey(),
                'line_number' => 3,
                'account_code' => '5161',
                'debit' => '1.00',
                'credit' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ])
        );

        $this->assertDatabaseHas('accounting_journal_entries', [
            'id' => $entry->getKey(),
            'status' => 'posted',
            'description' => 'Écriture de test équilibrée',
        ]);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_database_rejects_invalid_draft_entry_insert_and_update(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Database triggers are verified on MySQL/MariaDB.');
        }

        $cooperative = Cooperative::factory()->active()->create();

        $invalidDraft = [
            'id' => (string) Str::ulid(),
            'cooperative_id' => $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'status' => 'draft',
            'currency' => 'MAD',
            'idempotency_key' => 'direct-draft-unbalanced',
            'payload_hash' => str_repeat('b', 64),
            'total_debit' => '10.00',
            'total_credit' => '9.00',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')->insert($invalidDraft)
        );

        $draftId = (string) Str::ulid();

        DB::table('accounting_journal_entries')->insert([
            ...$invalidDraft,
            'id' => $draftId,
            'idempotency_key' => 'direct-draft-valid',
            'total_credit' => '10.00',
        ]);

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')
                ->where('id', $draftId)
                ->update(['status' => 'void'])
        );

        $this->assertDatabaseTriggerRejects(
            fn () => DB::table('accounting_journal_entries')
                ->where('id', $draftId)
                ->update(['total_debit' => '11.00'])
        );

        $this->assertDatabaseHas('accounting_journal_entries', [
            'id' => $draftId,
            'status' => 'draft',
            'total_debit' => '10.00',
            'total_credit' => '10.00',
        ]);
    }

    private function assertDatabaseTriggerRejects(callable $operation): void
    {
        try {
            $operation();
            $this->fail('A database trigger should reject this mutation.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }
}
