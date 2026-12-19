<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class JournalEntryReversalService
{
    public function reverse(string $entryId, string $reversalDate, string $idempotencyKey, ?string $createdBy = null): JournalEntry
    {
        return DB::transaction(function () use ($entryId, $reversalDate, $idempotencyKey, $createdBy): JournalEntry {
            // Resolve the cooperative, then use the shared lock order (cooperative -> entry)
            // used by posting, so reversal and posting cannot deadlock on these rows.
            $cooperativeId = JournalEntry::query()->whereKey($entryId)->value('cooperative_id');
            if ($cooperativeId === null) {
                throw (new ModelNotFoundException)->setModel(JournalEntry::class, [$entryId]);
            }

            Cooperative::query()
                ->whereKey($cooperativeId)
                ->lockForUpdate()
                ->firstOrFail();

            $original = JournalEntry::query()
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($entryId);

            if ($original->status !== 'posted') {
                throw new InvalidArgumentException('Only a posted journal entry can be reversed.');
            }

            $existingReversal = $original->reversal()->lockForUpdate()->first();
            if ($existingReversal !== null) {
                if ($existingReversal->idempotency_key === $idempotencyKey) {
                    if ($existingReversal->accounting_date->toDateString() !== $reversalDate
                        || $existingReversal->created_by !== $createdBy) {
                        throw new InvalidArgumentException('Idempotency key already used with a different reversal request.');
                    }

                    return $existingReversal->load('lines');
                }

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
        }, 3);
    }
}
