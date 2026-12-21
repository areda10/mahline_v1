<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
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
     * @return array{period_id:string,cooperative_id:string,status:string,draft_entries_count:int,posted_entries_count:int,currency_totals:array{0:array{currency:string,debit:string,credit:string,balanced:bool}},blockers:array<int,string>,ready:bool}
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
        if ($period->status !== 'open') {
            $blockers[] = 'La période n’est pas ouverte.';
        }
        if ($draftCount > 0) {
            $blockers[] = sprintf('%d écriture(s) brouillon restent à traiter.', $draftCount);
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

    public function close(string $periodId, ?string $closedBy = null, ?string $note = null): AccountingPeriod
    {
        return DB::transaction(function () use ($periodId, $closedBy, $note): AccountingPeriod {
            // Resolve the owner first, then lock cooperative before period, matching posting/open/configure.
            $cooperativeId = AccountingPeriod::query()->whereKey($periodId)->value('cooperative_id');
            if ($cooperativeId === null) {
                throw (new ModelNotFoundException)->setModel(AccountingPeriod::class, [$periodId]);
            }

            Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();
            $period = AccountingPeriod::query()->lockForUpdate()->findOrFail($periodId);
            if ((string) $period->cooperative_id !== (string) $cooperativeId) {
                throw new LogicException('Accounting period cooperative changed during closure.');
            }

            if ($period->status !== 'open') {
                throw new LogicException('Only an open accounting period can be closed.');
            }

            $preflight = $this->preClose((string) $period->getKey());

            if (! $preflight['ready']) {
                throw new LogicException('Accounting period closure is blocked: '.implode(' ', $preflight['blockers']));
            }

            $period->forceFill([
                'status' => 'closed',
                'closed_by' => $closedBy,
                'closed_at' => now(),
                'closure_note' => $note,
            ])->save();

            return $period;
        }, 3);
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
