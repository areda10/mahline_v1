<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class JournalEntryPostingService
{
    /** Maximum value representable by DECIMAL(14, 2), expressed in cents. */
    private const MAX_AMOUNT_CENTS = 99_999_999_999_999;

    /**
     * Persist a balanced journal entry using the cooperative's effective,
     * published PCSC chart. Account codes are checked before persistence.
     *
     * @param  array<string, mixed>  $data
     */
    public function post(array $data): JournalEntry
    {
        $normalized = $this->normalize($data);
        $payloadHash = hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($normalized, $payloadHash): JournalEntry {
            $existing = JournalEntry::query()
                ->where('cooperative_id', $normalized['cooperative_id'])
                ->where('idempotency_key', $normalized['idempotency_key'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! hash_equals($existing->payload_hash, $payloadHash)) {
                    throw new InvalidArgumentException('Idempotency key already used with a different accounting payload.');
                }

                return $existing->load('lines');
            }

            // Keep a consistent lock order with period opening, configuration and reversal:
            // cooperative first, then entry/period rows. This reduces deadlock risk.
            Cooperative::query()->whereKey($normalized['cooperative_id'])->lockForUpdate()->firstOrFail();

            // A concurrent request with the same key may have committed while this request
            // waited for the cooperative lock. Recheck before numbering or creating anything.
            $existing = JournalEntry::query()
                ->where('cooperative_id', $normalized['cooperative_id'])
                ->where('idempotency_key', $normalized['idempotency_key'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! hash_equals($existing->payload_hash, $payloadHash)) {
                    throw new InvalidArgumentException('Idempotency key already used with a different accounting payload.');
                }

                return $existing->load('lines');
            }

            // Reversal validation locks its original entry; do it only after the cooperative lock.
            $this->assertValidReversal($normalized);

            app(AccountingPeriodService::class)->assertOpenFor(
                $normalized['cooperative_id'],
                $normalized['accounting_date'],
            );

            // Journal configuration is cooperative-scoped and shares the cooperative lock.
            // Resolve it before numbering so the configured prefix is the sole numbering source.
            $journal = app(AccountingJournalConfigurationService::class)->assertActive(
                $normalized['cooperative_id'],
                $normalized['journal_code'],
            );

            // The cooperative lock also serializes numbering across periods and journals.
            $entryNumber = $this->nextEntryNumber(
                $normalized['cooperative_id'],
                $normalized['journal_code'],
                $journal->numbering_prefix,
            );

            $chart = app(CooperativeAccountingConfigurationService::class)->resolveForPosting(
                $normalized['cooperative_id'],
                $normalized['accounting_date'],
            );

            $accountGuard = app(ChartAccountPostingGuard::class);
            foreach ($normalized['lines'] as $line) {
                $account = $accountGuard->assertPostable((string) $chart->getKey(), $line['account_code']);
                $accountGuard->assertLineDimensions($account, $line);
            }

            $entry = JournalEntry::query()->create([
                'cooperative_id' => $normalized['cooperative_id'],
                'chart_version_id' => $chart->getKey(),
                'journal_code' => $normalized['journal_code'],
                'entry_number' => $entryNumber,
                'accounting_date' => $normalized['accounting_date'],
                'status' => 'draft',
                'currency' => $normalized['currency'],
                'description' => $normalized['description'],
                'source_type' => $normalized['source_type'],
                'source_id' => $normalized['source_id'],
                'reversal_of_entry_id' => $normalized['reversal_of_entry_id'],
                'idempotency_key' => $normalized['idempotency_key'],
                'payload_hash' => $payloadHash,
                'total_debit' => $normalized['total_debit'],
                'total_credit' => $normalized['total_credit'],
                'created_by' => $normalized['created_by'],
                'posted_at' => null,
            ]);

            foreach ($normalized['lines'] as $index => $line) {
                $entry->lines()->create([
                    ...$line,
                    'line_number' => $index + 1,
                ]);
            }

            // The database only permits lines to be added while the entry is draft.
            // Posting is the final transition, after every line has been persisted.
            $entry->status = 'posted';
            $entry->posted_at = now();
            $entry->save();

            return $entry->load('lines');
        }, 3);
    }

    /**
     * A reversal link is reserved for a genuine, exact counter-entry.
     * This prevents callers from attaching arbitrary entries to an original.
     *
     * @param  array<string, mixed>  $normalized
     */
    private function assertValidReversal(array $normalized): void
    {
        $reversalOfEntryId = $normalized['reversal_of_entry_id'];

        if ($reversalOfEntryId === null) {
            if ($normalized['source_type'] === 'journal_reversal') {
                throw new InvalidArgumentException('A journal reversal must identify the original entry.');
            }

            return;
        }

        if ($normalized['source_type'] !== 'journal_reversal'
            || $normalized['source_id'] !== $reversalOfEntryId) {
            throw new InvalidArgumentException('A reversal must reference its original entry as its source.');
        }

        $original = JournalEntry::query()
            ->with('lines')
            ->lockForUpdate()
            ->findOrFail($reversalOfEntryId);

        if ($original->status !== 'posted'
            || (string) $original->cooperative_id !== $normalized['cooperative_id']
            || $original->journal_code !== $normalized['journal_code']
            || $original->currency !== $normalized['currency']) {
            throw new InvalidArgumentException('A reversal must match a posted original entry in the same cooperative, journal, and currency.');
        }

        $originalLines = $original->lines;
        if ($originalLines->count() !== count($normalized['lines'])) {
            throw new InvalidArgumentException('A reversal must contain the exact opposite of every original journal line.');
        }

        foreach ($originalLines as $index => $originalLine) {
            $reversalLine = $normalized['lines'][$index];

            if ($reversalLine['account_code'] !== $originalLine->account_code
                || $reversalLine['debit'] !== (string) $originalLine->credit
                || $reversalLine['credit'] !== (string) $originalLine->debit
                || $reversalLine['operation_category_code'] !== $originalLine->operation_category_code
                || $reversalLine['auxiliary_type'] !== $originalLine->auxiliary_type
                || $reversalLine['auxiliary_id'] !== $originalLine->auxiliary_id) {
                throw new InvalidArgumentException('A reversal must contain the exact opposite of every original journal line.');
            }
        }
    }

    private function nextEntryNumber(string $cooperativeId, string $journalCode, string $numberingPrefix): string
    {
        $lastNumber = JournalEntry::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('journal_code', $journalCode)
            ->whereNotNull('entry_number')
            ->pluck('entry_number')
            ->map(static function (string $number): int {
                if (preg_match('/-(\d+)$/', $number, $matches) !== 1) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max() ?? 0;

        return $numberingPrefix.'-'.str_pad((string) ($lastNumber + 1), 6, '0', STR_PAD_LEFT);
    }

    private function normalize(array $data): array
    {
        foreach (['cooperative_id', 'journal_code', 'accounting_date', 'idempotency_key'] as $required) {
            if (! isset($data[$required]) || ! is_string($data[$required]) || trim($data[$required]) === '') {
                throw new InvalidArgumentException('Missing required journal entry field: '.$required.'.');
            }
        }

        $accountingDate = $data['accounting_date'];
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $accountingDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $accountingDate) {
            throw new InvalidArgumentException('Invalid accounting_date. Expected a real date in YYYY-MM-DD format.');
        }

        if (! preg_match('/^[A-Z0-9_-]{1,12}$/', $data['journal_code'])) {
            throw new InvalidArgumentException('Journal code must contain 1 to 12 uppercase letters, digits, underscores, or hyphens.');
        }

        $currency = $data['currency'] ?? 'MAD';
        if (! is_string($currency) || preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException('Currency must be a three-letter uppercase ISO code.');
        }

        if ($currency !== 'MAD') {
            throw new InvalidArgumentException('MAHLINE accounting entries must use MAD as their only currency.');
        }

        if (strlen($data['idempotency_key']) > 160) {
            throw new InvalidArgumentException('Idempotency key cannot exceed 160 characters.');
        }

        foreach ([
            'description' => 500,
            'source_type' => 120,
            'source_id' => 100,
        ] as $field => $maxLength) {
            if (isset($data[$field]) && (! is_string($data[$field]) || strlen($data[$field]) > $maxLength)) {
                throw new InvalidArgumentException(sprintf('%s must be a string of at most %d characters.', $field, $maxLength));
            }
        }

        if ((isset($data['source_type']) && $data['source_type'] !== '') !== (isset($data['source_id']) && $data['source_id'] !== '')) {
            throw new InvalidArgumentException('source_type and source_id must either both be provided or both be null.');
        }

        if (! isset($data['lines']) || ! is_array($data['lines']) || count($data['lines']) < 2 || count($data['lines']) > 65535) {
            throw new InvalidArgumentException('A journal entry must contain at least two lines.');
        }

        $lines = [];
        $debitTotal = 0;
        $creditTotal = 0;

        foreach (array_values($data['lines']) as $line) {
            if (! is_array($line) || ! isset($line['account_code'])) {
                throw new InvalidArgumentException('Each journal line must identify an account code.');
            }

            $accountCode = (string) $line['account_code'];
            if (! preg_match('/^\d{3,12}$/', $accountCode)) {
                throw new InvalidArgumentException('Journal line account codes must contain 3 to 12 digits.');
            }

            foreach ([
                'description' => 500,
                'operation_category_code' => 1,
                'auxiliary_type' => 30,
                'auxiliary_id' => 100,
            ] as $field => $maxLength) {
                if (isset($line[$field]) && (! is_string($line[$field]) || strlen($line[$field]) > $maxLength)) {
                    throw new InvalidArgumentException(sprintf('Journal line %s must be a string of at most %d characters.', $field, $maxLength));
                }
            }

            if ((isset($line['auxiliary_type']) && $line['auxiliary_type'] !== '') !== (isset($line['auxiliary_id']) && $line['auxiliary_id'] !== '')) {
                throw new InvalidArgumentException('Journal line auxiliary_type and auxiliary_id must either both be provided or both be null.');
            }

            $debit = $this->toCents($line['debit'] ?? null);
            $credit = $this->toCents($line['credit'] ?? null);
            if (($debit > 0) === ($credit > 0)) {
                throw new InvalidArgumentException('Each journal line must contain either a positive debit or a positive credit, never both.');
            }

            if ($debit > self::MAX_AMOUNT_CENTS - $debitTotal
                || $credit > self::MAX_AMOUNT_CENTS - $creditTotal) {
                throw new InvalidArgumentException('Journal entry totals exceed the database DECIMAL(14, 2) limit.');
            }

            $debitTotal += $debit;
            $creditTotal += $credit;
            $lines[] = [
                'account_code' => $accountCode,
                'debit' => $this->fromCents($debit),
                'credit' => $this->fromCents($credit),
                'description' => $line['description'] ?? null,
                'operation_category_code' => $line['operation_category_code'] ?? null,
                'auxiliary_type' => $line['auxiliary_type'] ?? null,
                'auxiliary_id' => $line['auxiliary_id'] ?? null,
            ];
        }

        if ($debitTotal <= 0 || $debitTotal !== $creditTotal) {
            throw new InvalidArgumentException('Journal entry is not balanced: total debits must equal total credits and be greater than zero.');
        }

        return [
            'cooperative_id' => $data['cooperative_id'],
            'journal_code' => $data['journal_code'],
            'accounting_date' => $data['accounting_date'],
            'currency' => $currency,
            'description' => $data['description'] ?? null,
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
            'reversal_of_entry_id' => $data['reversal_of_entry_id'] ?? null,
            'idempotency_key' => $data['idempotency_key'],
            'created_by' => $data['created_by'] ?? null,
            'lines' => $lines,
            'total_debit' => $this->fromCents($debitTotal),
            'total_credit' => $this->fromCents($creditTotal),
        ];
    }

    private function toCents(mixed $amount): int
    {
        if (! is_string($amount) || ! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Journal amounts must be non-negative decimal strings with at most two decimals.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $normalizedWhole = ltrim($whole, '0');
        $normalizedWhole = $normalizedWhole === '' ? '0' : $normalizedWhole;

        // DECIMAL(14, 2) stores at most 12 integer digits. Compare as strings
        // before casting so oversized input cannot overflow a PHP integer.
        if (strlen($normalizedWhole) > 12
            || (strlen($normalizedWhole) === 12 && strcmp($normalizedWhole, '999999999999') > 0)) {
            throw new InvalidArgumentException('Journal amounts exceed the database DECIMAL(14, 2) limit.');
        }

        return ((int) $normalizedWhole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0');
    }
}
