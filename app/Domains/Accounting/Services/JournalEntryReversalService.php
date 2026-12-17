<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\JournalEntry;
use InvalidArgumentException;

final class JournalEntryReversalService
{
    public function reverse(string $entryId, string $reversalDate, string $idempotencyKey, ?string $createdBy = null): JournalEntry
    {
        $original = JournalEntry::query()->with('lines')->findOrFail($entryId);

        if ($original->status !== 'posted') {
            throw new InvalidArgumentException('Only a posted journal entry can be reversed.');
        }

        if ($original->reversal()->exists()) {
            throw new InvalidArgumentException('This journal entry has already been reversed.');
        }

        $lines = $original->lines->map(static fn ($line): array => [
            'account_code' => $line->account_code,
            'debit' => $line->credit,
            'credit' => $line->debit,
            'description' => $line->description,
            'operation_category_code' => $line->operation_category_code,
            'auxiliary_type' => $line->auxiliary_type,
            'auxiliary_id' => $line->auxiliary_id,
        ])->all();

        return app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $original->cooperative_id,
            'journal_code' => $original->journal_code,
            'accounting_date' => $reversalDate,
            'currency' => $original->currency,
            'description' => 'Contrepassation de '.$original->entry_number.' — '.$original->description,
            'source_type' => 'journal_reversal',
            'source_id' => $original->getKey(),
            'reversal_of_entry_id' => $original->getKey(),
            'idempotency_key' => $idempotencyKey,
            'created_by' => $createdBy,
            'lines' => $lines,
        ]);
    }
}
