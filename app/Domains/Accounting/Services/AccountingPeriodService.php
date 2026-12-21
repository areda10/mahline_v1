<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

final class AccountingPeriodService
{
    public function open(string $cooperativeId, string $periodCode, string $startsOn, string $endsOn, ?string $openedBy = null): AccountingPeriod
    {
        $this->assertValidDate($startsOn, 'starts_on');
        $this->assertValidDate($endsOn, 'ends_on');

        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException('Accounting period start date must not be after its end date.');
        }

        return DB::transaction(function () use ($cooperativeId, $periodCode, $startsOn, $endsOn, $openedBy): AccountingPeriod {
            // Lock the parent row so concurrent period creation cannot both pass an empty-range check.
            Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();

            $overlap = AccountingPeriod::query()
                ->where('cooperative_id', $cooperativeId)
                ->whereDate('starts_on', '<=', $endsOn)
                ->whereDate('ends_on', '>=', $startsOn)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                throw new LogicException('Accounting periods for the same cooperative cannot overlap.');
            }

            return AccountingPeriod::query()->create([
                'cooperative_id' => $cooperativeId,
                'period_code' => $periodCode,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'status' => 'open',
                'opened_by' => $openedBy,
                'opened_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Build a non-destructive closure preflight for one accounting period.
     *
     * Balances are grouped by currency: amounts in different currencies must
     * never be netted against each other during a closure control.
     *
     * @return array{period_id:string,cooperative_id:string,status:string,draft_entries_count:int,posted_entries_count:int,invalid_posted_entries_count:int,currency_totals:array{0:array{currency:string,debit:string,credit:string,balanced:bool}},blockers:array<int,string>,ready:bool}
     */
    public function preClose(string $periodId): array
    {
        $period = AccountingPeriod::query()->findOrFail($periodId);

        $baseQuery = DB::table('accounting_journal_entries')
            ->where('cooperative_id', $period->cooperative_id)
            ->whereDate('accounting_date', '>=', $period->starts_on->toDateString())
            ->whereDate('accounting_date', '<=', $period->ends_on->toDateString());

        $draftCount = (clone $baseQuery)->where('status', 'draft')->count();
        $postedCount = (clone $baseQuery)->where('status', 'posted')->count();

        $invalidPostedEntriesCount = DB::table('accounting_journal_entries as entries')
            ->leftJoin('accounting_journal_lines as lines', 'lines.journal_entry_id', '=', 'entries.id')
            ->where('entries.cooperative_id', $period->cooperative_id)
            ->whereDate('entries.accounting_date', '>=', $period->starts_on->toDateString())
            ->whereDate('entries.accounting_date', '<=', $period->ends_on->toDateString())
            ->where('entries.status', 'posted')
            ->groupBy('entries.id', 'entries.total_debit', 'entries.total_credit')
            ->havingRaw('COUNT(lines.id) < 2 OR COALESCE(SUM(lines.debit), 0) <> entries.total_debit OR COALESCE(SUM(lines.credit), 0) <> entries.total_credit OR entries.total_debit <> entries.total_credit')
            ->select('entries.id')
            ->get()
            ->count();

        $unsupportedCurrencies = (clone $baseQuery)
            ->where('currency', '<>', 'MAD')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->map(static fn ($currency): string => (string) $currency)
            ->all();

        $madTotals = (clone $baseQuery)
            ->where('status', 'posted')
            ->where('currency', 'MAD')
            ->selectRaw('COALESCE(SUM(total_debit), 0) AS debit_total')
            ->selectRaw('COALESCE(SUM(total_credit), 0) AS credit_total')
            ->first();

        $debit = (string) $madTotals->debit_total;
        $credit = (string) $madTotals->credit_total;
        $currencyTotals = [[
            'currency' => 'MAD',
            'debit' => $debit,
            'credit' => $credit,
            'balanced' => $this->decimalToCents($debit) === $this->decimalToCents($credit),
        ]];

        $blockers = [];
        if ($period->status === 'closed') {
            $blockers[] = 'La période est déjà clôturée.';
        }
        if ($draftCount > 0) {
            $blockers[] = sprintf('%d écriture(s) brouillon restent à traiter.', $draftCount);
        }
        if ($invalidPostedEntriesCount > 0) {
            $blockers[] = sprintf('%d écriture(s) comptabilisées présentent des lignes absentes, déséquilibrées ou incohérentes avec leurs totaux.', $invalidPostedEntriesCount);
        }
        if ($unsupportedCurrencies !== []) {
            $blockers[] = 'La période contient des écritures dans une devise non autorisée (MAD uniquement) : '.implode(', ', $unsupportedCurrencies).'.';
        }
        if (! $currencyTotals[0]['balanced']) {
            $blockers[] = 'Les totaux débit/crédit sont déséquilibrés pour la devise MAD.';
        }

        return [
            'period_id' => (string) $period->getKey(),
            'cooperative_id' => (string) $period->cooperative_id,
            'status' => (string) $period->status,
            'draft_entries_count' => $draftCount,
            'posted_entries_count' => $postedCount,
            'invalid_posted_entries_count' => $invalidPostedEntriesCount,
            'currency_totals' => $currencyTotals,
            'blockers' => $blockers,
            'ready' => $blockers === [],
        ];
    }

    private function decimalToCents(string $amount): string
    {
        if (preg_match('/\\A(-?)(\\d+)(?:\\.(\\d{1,2}))?\\z/', $amount, $matches) !== 1) {
            throw new LogicException('Accounting totals must be valid decimal amounts with at most two fractional digits.');
        }

        // Keep the comparison in decimal-string form to avoid integer overflow
        // for large, but valid, database totals.
        $whole = ltrim($matches[2], '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($matches[3] ?? '', 2, '0');
        $minorUnits = ltrim($whole.$fraction, '0');
        $minorUnits = $minorUnits === '' ? '0' : $minorUnits;

        return ($matches[1] ?? '') === '-' && $minorUnits !== '0'
            ? '-'.$minorUnits
            : $minorUnits;
    }

    /**
     * Request closure. The requester cannot approve their own request.
     * The period remains non-postable while approval is pending.
     */
    public function requestClosure(string $periodId, string $requestedBy, string $note): AccountingPeriod
    {
        $this->assertActor($requestedBy);
        $note = trim($note);
        if (mb_strlen($note) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('A closure request note must contain between 5 and 500 characters.');
        }

        return DB::transaction(function () use ($periodId, $requestedBy, $note): AccountingPeriod {
            $period = $this->lockPeriod($periodId);
            if ($period->status !== 'open') {
                throw new LogicException('Only an open accounting period can receive a closure request.');
            }

            $preflight = $this->preClose((string) $period->getKey());
            if (! $preflight['ready']) {
                throw new LogicException('Accounting period closure is blocked: '.implode(' ', $preflight['blockers']));
            }

            $period->forceFill([
                'status' => 'closure_pending',
                'closure_requested_by' => $requestedBy,
                'closure_requested_at' => now(),
                'closure_note' => $note,
                'closure_approved_by' => null,
                'closure_approved_at' => null,
                'closure_rejected_by' => null,
                'closure_rejected_at' => null,
                'closure_rejection_reason' => null,
                'closure_snapshot' => null,
                'closure_snapshot_sha256' => null,
                'closed_by' => null,
                'closed_at' => null,
            ])->save();

            $this->appendClosureEvent($period, 'requested', $requestedBy, $note, [
                'preflight' => $preflight,
            ]);

            return $period->refresh();
        }, 3);
    }

    /**
     * Approve a pending closure from a distinct actor and freeze a deterministic
     * journal/line snapshot with a SHA-256 integrity digest.
     */
    public function approveClosure(string $periodId, string $approvedBy): AccountingPeriod
    {
        $this->assertActor($approvedBy);

        return DB::transaction(function () use ($periodId, $approvedBy): AccountingPeriod {
            $period = $this->lockPeriod($periodId);
            if ($period->status !== 'closure_pending') {
                throw new LogicException('Only a pending accounting period closure can be approved.');
            }
            if ($period->closure_requested_by === null
                || hash_equals((string) $period->closure_requested_by, $approvedBy)) {
                throw new LogicException('The closure request must be approved by a different user.');
            }

            // Re-run all controls under the cooperative and period locks immediately
            // before approval; a stale UI preflight is never authoritative.
            $preflight = $this->preClose((string) $period->getKey());
            if (! $preflight['ready']) {
                throw new LogicException('Accounting period closure is blocked: '.implode(' ', $preflight['blockers']));
            }

            $snapshot = $this->buildClosureSnapshot($period, $preflight);
            $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $snapshotHash = $this->closureSnapshotHash($snapshot);

            $period->forceFill([
                'status' => 'closed',
                'closed_by' => $approvedBy,
                'closed_at' => now(),
                'closure_approved_by' => $approvedBy,
                'closure_approved_at' => now(),
                'closure_snapshot' => $snapshot,
                'closure_snapshot_sha256' => $snapshotHash,
            ])->save();

            $this->appendClosureEvent($period, 'approved', $approvedBy, $period->closure_note, [
                'preflight' => $preflight,
                'snapshot' => $snapshot,
            ], $snapshotHash);

            return $period->refresh();
        }, 3);
    }

    /**
     * Reject a pending request with a mandatory reason. The period reopens,
     * but the complete request/decision history remains in the append-only log.
     */
    public function rejectClosure(string $periodId, string $rejectedBy, string $reason): AccountingPeriod
    {
        $this->assertActor($rejectedBy);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
            throw new InvalidArgumentException('A closure rejection reason must contain between 5 and 500 characters.');
        }

        return DB::transaction(function () use ($periodId, $rejectedBy, $reason): AccountingPeriod {
            $period = $this->lockPeriod($periodId);
            if ($period->status !== 'closure_pending') {
                throw new LogicException('Only a pending accounting period closure can be rejected.');
            }
            if ($period->closure_requested_by === null
                || hash_equals((string) $period->closure_requested_by, $rejectedBy)) {
                throw new LogicException('The closure request must be rejected by a different user.');
            }

            $period->forceFill([
                'status' => 'open',
                'closure_rejected_by' => $rejectedBy,
                'closure_rejected_at' => now(),
                'closure_rejection_reason' => $reason,
            ])->save();

            $this->appendClosureEvent($period, 'rejected', $rejectedBy, $reason, [
                'requested_by' => $period->closure_requested_by,
                'requested_at' => $period->closure_requested_at?->toIso8601String(),
                'request_note' => $period->closure_note,
            ]);

            return $period->refresh();
        }, 3);
    }

    private function lockPeriod(string $periodId): AccountingPeriod
    {
        $cooperativeId = AccountingPeriod::query()->whereKey($periodId)->value('cooperative_id');
        if ($cooperativeId === null) {
            throw (new ModelNotFoundException)->setModel(AccountingPeriod::class, [$periodId]);
        }

        Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();
        $period = AccountingPeriod::query()->lockForUpdate()->findOrFail($periodId);
        if ((string) $period->cooperative_id !== (string) $cooperativeId) {
            throw new LogicException('Accounting period cooperative changed during closure.');
        }

        return $period;
    }

    /**
     * Verify the integrity digest of the immutable snapshot stored at closure.
     */
    public function verifyClosureSnapshot(string $periodId): bool
    {
        $period = AccountingPeriod::query()->findOrFail($periodId);
        if ($period->status !== 'closed'
            || ! is_array($period->closure_snapshot)
            || ! is_string($period->closure_snapshot_sha256)
            || strlen($period->closure_snapshot_sha256) !== 64) {
            return false;
        }

        return hash_equals($period->closure_snapshot_sha256, $this->closureSnapshotHash($period->closure_snapshot));
    }

    private function closureSnapshotHash(array $snapshot): string
    {
        $canonical = $this->canonicalizeSnapshotValue($snapshot);

        return hash('sha256', json_encode(
            $canonical,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }

    private function canonicalizeSnapshotValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->canonicalizeSnapshotValue($item), $value);
        }

        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalizeSnapshotValue($item);
        }

        return $value;
    }

    private function assertActor(string $actorId): void
    {
        if (trim($actorId) === '') {
            throw new InvalidArgumentException('An authenticated actor is required for accounting period closure decisions.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function appendClosureEvent(
        AccountingPeriod $period,
        string $eventType,
        string $actorId,
        ?string $note,
        array $payload,
        ?string $snapshotHash = null,
    ): void {
        DB::table('accounting_period_closure_events')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => $period->cooperative_id,
            'accounting_period_id' => $period->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'note' => $note,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'snapshot_sha256' => $snapshotHash,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $preflight
     * @return array<string, mixed>
     */
    private function buildClosureSnapshot(AccountingPeriod $period, array $preflight): array
    {
        $entries = DB::table('accounting_journal_entries')
            ->where('cooperative_id', $period->cooperative_id)
            ->whereDate('accounting_date', '>=', $period->starts_on->toDateString())
            ->whereDate('accounting_date', '<=', $period->ends_on->toDateString())
            ->where('status', 'posted')
            ->orderBy('accounting_date')
            ->orderBy('journal_code')
            ->orderBy('entry_number')
            ->orderBy('id')
            ->get([
                'id', 'chart_version_id', 'reversal_of_entry_id', 'journal_code', 'entry_number', 'accounting_date',
                'currency', 'description', 'source_type', 'source_id',
                'total_debit', 'total_credit', 'created_by', 'posted_at',
            ]);

        $entryIds = $entries->pluck('id')->all();
        $linesByEntry = $entryIds === []
            ? collect()
            : DB::table('accounting_journal_lines')
                ->whereIn('journal_entry_id', $entryIds)
                ->orderBy('journal_entry_id')
                ->orderBy('line_number')
                ->get([
                    'journal_entry_id', 'line_number', 'account_code',
                    'description', 'debit', 'credit', 'operation_category_code',
                    'auxiliary_type', 'auxiliary_id',
                ])->groupBy('journal_entry_id');

        $accountTotals = DB::table('accounting_journal_lines as lines')
            ->join('accounting_journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.cooperative_id', $period->cooperative_id)
            ->whereDate('entries.accounting_date', '>=', $period->starts_on->toDateString())
            ->whereDate('entries.accounting_date', '<=', $period->ends_on->toDateString())
            ->where('entries.status', 'posted')
            ->where('entries.currency', 'MAD')
            ->groupBy('lines.account_code')
            ->orderBy('lines.account_code')
            ->get([
                'lines.account_code',
                DB::raw('COALESCE(SUM(lines.debit), 0) AS total_debit'),
                DB::raw('COALESCE(SUM(lines.credit), 0) AS total_credit'),
            ])->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'debit' => (string) $row->total_debit,
                'credit' => (string) $row->total_credit,
            ])->all();

        return [
            'schema_version' => 1,
            'cooperative_id' => (string) $period->cooperative_id,
            'period' => [
                'id' => (string) $period->getKey(),
                'code' => (string) $period->period_code,
                'starts_on' => $period->starts_on->toDateString(),
                'ends_on' => $period->ends_on->toDateString(),
            ],
            'currency' => 'MAD',
            'preflight' => $preflight,
            'account_totals' => $accountTotals,
            'entries' => $entries->map(static function ($entry) use ($linesByEntry): array {
                return [
                    'id' => (string) $entry->id,
                    'chart_version_id' => $entry->chart_version_id,
                    'reversal_of_entry_id' => $entry->reversal_of_entry_id,
                    'journal_code' => (string) $entry->journal_code,
                    'entry_number' => $entry->entry_number,
                    'accounting_date' => (string) $entry->accounting_date,
                    'currency' => (string) $entry->currency,
                    'description' => $entry->description,
                    'source_type' => $entry->source_type,
                    'source_id' => $entry->source_id,
                    'total_debit' => (string) $entry->total_debit,
                    'total_credit' => (string) $entry->total_credit,
                    'created_by' => $entry->created_by,
                    'posted_at' => $entry->posted_at,
                    'lines' => ($linesByEntry->get($entry->id) ?? collect())->map(static fn ($line): array => [
                        'line_number' => (int) $line->line_number,
                        'account_code' => (string) $line->account_code,
                        'description' => $line->description,
                        'debit' => (string) $line->debit,
                        'credit' => (string) $line->credit,
                        'operation_category_code' => $line->operation_category_code,
                        'auxiliary_type' => $line->auxiliary_type,
                        'auxiliary_id' => $line->auxiliary_id,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function assertOpenFor(string $cooperativeId, string $accountingDate): AccountingPeriod
    {
        $this->assertValidDate($accountingDate, 'accounting_date');

        $periods = AccountingPeriod::query()
            ->where('cooperative_id', $cooperativeId)
            ->whereDate('starts_on', '<=', $accountingDate)
            ->whereDate('ends_on', '>=', $accountingDate)
            ->lockForUpdate()
            ->get();

        if ($periods->count() !== 1) {
            throw new LogicException('Posting requires exactly one accounting period covering the date for this cooperative.');
        }

        $period = $periods->first();
        $period->assertOpenFor($cooperativeId, $accountingDate);

        return $period;
    }

    private function assertValidDate(string $date, string $field): void
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Invalid date for accounting field '.$field.'. Expected YYYY-MM-DD.');
        }
    }
}
