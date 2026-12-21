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

            $hasDraftEntries = DB::table('accounting_journal_entries')
                ->where('cooperative_id', $cooperativeId)
                ->whereDate('accounting_date', '>=', $period->starts_on->toDateString())
                ->whereDate('accounting_date', '<=', $period->ends_on->toDateString())
                ->where('status', 'draft')
                ->exists();

            if ($hasDraftEntries) {
                throw new LogicException('An accounting period cannot be closed while draft journal entries remain.');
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
