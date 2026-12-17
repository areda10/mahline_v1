<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class JournalEntryPostingService
{
    /**
     * Persist a balanced, immutable journal entry.
     *
     * This first vertical slice deliberately does not resolve account codes
     * against a published chart or validate accounting periods; those are
     * separate prerequisites before production use.
     *
     * @param array{
     *   cooperative_id:string,journal_code:string,accounting_date:string,
     *   currency?:string,description?:?string,source_type?:?string,source_id?:?string,
     *   idempotency_key:string,created_by?:?string,
     *   lines:list<array{account_code:string,debit:string,credit:string,description?:?string,operation_category_code?:?string,auxiliary_type?:?string,auxiliary_id?:?string}>
     * } $data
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

            $chart = app(CooperativeAccountingConfigurationService::class)->resolveForPosting(\n                $normalized['cooperative_id'],\n                $normalized['accounting_date'],\n            );\n\n            $accountGuard = app(ChartAccountPostingGuard::class);\n            foreach ($normalized['lines'] as $line) {\n                $accountGuard->assertPostable((string) $chart->getKey(), $line['account_code']);\n            }\n\n            $entry = JournalEntry::query()->create([
                'cooperative_id' => $normalized['cooperative_id'],\n                'chart_version_id' => $chart->getKey(),
                'journal_code' => $normalized['journal_code'],
                'accounting_date' => $normalized['accounting_date'],
                'status' => 'posted',
                'currency' => $normalized['currency'],
                'description' => $normalized['description'],
                'source_type' => $normalized['source_type'],
                'source_id' => $normalized['source_id'],
                'idempotency_key' => $normalized['idempotency_key'],
                'payload_hash' => $payloadHash,
                'total_debit' => $normalized['total_debit'],
                'total_credit' => $normalized['total_credit'],
                'created_by' => $normalized['created_by'],
                'posted_at' => now(),
            ]);

            foreach ($normalized['lines'] as $index => $line) {
                $entry->lines()->create([
                    ...$line,
                    'line_number' => $index + 1,
                ]);
            }

            return $entry->load('lines');
        }, 3);
    }

    private function normalize(array $data): array
    {
        foreach (['cooperative_id', 'journal_code', 'accounting_date', 'idempotency_key'] as $required) {
            if (! isset($data[$required]) || ! is_string($data[$required]) || trim($data[$required]) === '') {
                throw new InvalidArgumentException('Missing required journal entry field: '.$required.'.');
            }
        }

        if (! isset($data['lines']) || ! is_array($data['lines']) || count($data['lines']) < 2) {
            throw new InvalidArgumentException('A journal entry must contain at least two lines.');
        }

        $lines = [];
        $debitTotal = 0;
        $creditTotal = 0;

        foreach (array_values($data['lines']) as $index => $line) {
            if (! is_array($line) || ! isset($line['account_code'])) {
                throw new InvalidArgumentException('Each journal line must identify an account code.');
            }

            $accountCode = (string) $line['account_code'];
            if (! preg_match('/^\d{3,12}$/', $accountCode)) {
                throw new InvalidArgumentException('Journal line account codes must contain 3 to 12 digits.');
            }

            $debit = $this->toCents($line['debit'] ?? null);
            $credit = $this->toCents($line['credit'] ?? null);
            if (($debit > 0) === ($credit > 0)) {
                throw new InvalidArgumentException('Each journal line must contain either a positive debit or a positive credit, never both.');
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
            'currency' => $data['currency'] ?? 'MAD',
            'description' => $data['description'] ?? null,
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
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

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0');
    }
}
