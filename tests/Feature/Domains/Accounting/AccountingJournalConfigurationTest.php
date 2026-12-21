<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class AccountingJournalConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_codes_are_unique_per_cooperative_but_isolated_between_cooperatives(): void
    {
        $first = (string) Cooperative::factory()->active()->create()->getKey();
        $second = (string) Cooperative::factory()->active()->create()->getKey();
        $service = app(AccountingJournalConfigurationService::class);

        $journal = $service->create($first, [
            'code' => 'VE',
            'label' => 'Ventes',
            'type' => 'sales',
            'numbering_prefix' => 'VTE',
        ]);
        $other = $service->create($second, [
            'code' => 'VE',
            'label' => 'Ventes coopérative B',
            'type' => 'sales',
        ]);

        $this->assertSame('VTE', $journal->numbering_prefix);
        $this->assertSame($first, (string) $journal->cooperative_id);
        $this->assertSame($second, (string) $other->cooperative_id);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already exists');
        $service->create($first, ['code' => 'VE', 'label' => 'Duplicate', 'type' => 'sales']);
    }

    public function test_rejects_invalid_journal_code_type_and_label(): void
    {
        $cooperativeId = (string) Cooperative::factory()->active()->create()->getKey();
        $service = app(AccountingJournalConfigurationService::class);

        try {
            $service->create($cooperativeId, ['code' => 've', 'label' => 'Ventes', 'type' => 'sales']);
            $this->fail('Lowercase journal codes should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Journal code', $exception->getMessage());
        }

        try {
            $service->create($cooperativeId, ['code' => 'VE', 'label' => 'Ventes', 'type' => 'unknown']);
            $this->fail('Unknown journal types should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Journal type', $exception->getMessage());
        }

        $this->assertDatabaseCount('accounting_journals', 0);
    }

    public function test_inactive_journal_cannot_be_used_for_posting(): void
    {
        $cooperativeId = (string) Cooperative::factory()->active()->create()->getKey();
        $service = app(AccountingJournalConfigurationService::class);
        $journal = $service->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
        ]);
        $service->update($cooperativeId, (string) $journal->getKey(), ['is_active' => false]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not configured or is inactive');
        $service->assertActive($cooperativeId, 'OD');
    }

    public function test_journal_type_cannot_change_after_entries_exist(): void
    {
        $cooperativeId = (string) Cooperative::factory()->active()->create()->getKey();
        $journal = app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
        ]);

        DB::table('accounting_journal_entries')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'entry_number' => 'OD-000001',
            'accounting_date' => '2026-12-17',
            'status' => 'draft',
            'currency' => 'MAD',
            'idempotency_key' => 'journal-type-guard-test',
            'payload_hash' => str_repeat('b', 64),
            'total_debit' => '1.00',
            'total_credit' => '1.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(\\LogicException::class);
        $this->expectExceptionMessage('type cannot change after journal entries');
        app(AccountingJournalConfigurationService::class)->update(
            $cooperativeId,
            (string) $journal->getKey(),
            ['type' => 'sales'],
        );
    }

    public function test_numbering_prefix_cannot_change_after_entries_exist(): void
    {
        $cooperativeId = (string) Cooperative::factory()->active()->create()->getKey();
        $journal = app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
        ]);

        // A draft journal entry is enough to preserve the numbering policy; the DB trigger forbids direct posted inserts.
        DB::table('accounting_journal_entries')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'entry_number' => 'OD-000001',
            'accounting_date' => '2026-12-17',
            'status' => 'draft',
            'currency' => 'MAD',
            'idempotency_key' => 'prefix-guard-test',
            'payload_hash' => str_repeat('a', 64),
            'total_debit' => '1.00',
            'total_credit' => '1.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('cannot change after journal entries');
        app(AccountingJournalConfigurationService::class)->update(
            $cooperativeId,
            (string) $journal->getKey(),
            ['numbering_prefix' => 'NEW'],
        );
    }
}
