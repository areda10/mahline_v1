<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class JournalEntryPostingTest extends TestCase
{
    use RefreshDatabase;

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
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $this->assertSame('posted', $entry->status);
        $this->assertSame('100.00', $entry->total_debit);
        $this->assertSame('100.00', $entry->total_credit);
        $this->assertCount(2, $entry->lines);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_journal_lines', 2);
    }

    public function test_rejects_unbalanced_entry_without_persisting_anything(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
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

    public function test_same_idempotency_key_and_payload_returns_existing_entry(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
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
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));

        $this->expectException(\LogicException::class);
        $entry->description = 'Modification interdite';
        $entry->save();
    }
    public function test_posted_journal_line_cannot_be_changed_or_deleted(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $entry = app(JournalEntryPostingService::class)->post($this->payload((string) $cooperative->getKey()));
        $line = $entry->lines->first();

        try {
            $line->description = 'Modification interdite';
            $line->save();
            $this->fail('A posted journal line must be immutable.');
        } catch (\\LogicException) {
            $this->assertDatabaseHas('accounting_journal_lines', [
                'id' => $line->getKey(),
                'description' => null,
            ]);
        }

        $this->expectException(\\LogicException::class);
        $line->delete();
    }

}
