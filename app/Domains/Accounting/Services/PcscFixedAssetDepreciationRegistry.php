<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PcscFixedAssetDepreciationRegistry
{
    /**
     * Records a depreciation amount calculated and reviewed outside this service.
     * This registry validates its accounting evidence; it does not determine a
     * legal useful life, method, residual value or statutory depreciation rate.
     *
     * @param  array<string,mixed>  $input
     */
    public function createDraft(array $input): AccountingFixedAssetDepreciationEvent
    {
        return DB::transaction(function () use ($input): AccountingFixedAssetDepreciationEvent {
            $coop = $this->requiredString($input['cooperative_id'] ?? null, 'cooperative');
            $reference = $this->requiredString($input['asset_reference'] ?? null, 'asset reference');
            $start = $this->date($input['period_start'] ?? null);
            $end = $this->date($input['period_end'] ?? null);
            if ($start > $end) {
                throw new InvalidArgumentException('Depreciation period start must not be after its end.');
            }

            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            if ($acquisition === null || $start < $acquisition->acquisition_date->format('Y-m-d')) {
                throw new InvalidArgumentException('Depreciation requires an approved acquisition and cannot begin before acquisition.');
            }

            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            if ($disposal !== null && $end >= $disposal->disposal_date->format('Y-m-d')) {
                throw new InvalidArgumentException('Depreciation period cannot include or follow an approved disposal date.');
            }

            $overlap = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->where('period_start', '<=', $end)
                ->where('period_end', '>=', $start)->exists();
            if ($overlap) {
                throw new InvalidArgumentException('Depreciation period overlaps an already approved event for this asset.');
            }

            $amount = $this->cents($input['depreciation_amount'] ?? null);
            if ($amount <= 0) {
                throw new InvalidArgumentException('Depreciation amount must be greater than zero.');
            }
            // Apply the carrying-value ceiling as of this event's period end.
            // Later approved entries must not consume the historical capacity
            // of an earlier depreciation period.
            $alreadyApproved = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->whereDate('period_end', '<=', $end)
                ->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetDepreciationEvent $event): int => $this->safeAdd($total, $this->cents((string) $event->depreciation_amount)), 0);
            $approvedImpairments = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->whereDate('impairment_date', '<=', $end)
                ->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetImpairmentEvent $event): int => $this->safeAdd($total, $this->cents((string) $event->impairment_amount)), 0);
            $approvedTotal = $this->safeAdd($alreadyApproved, $approvedImpairments);
            $grossCost = $this->cents((string) $acquisition->acquisition_cost);
            if ($approvedTotal > $grossCost || $amount > $grossCost - $approvedTotal) {
                throw new InvalidArgumentException('Cumulative depreciation and impairment cannot exceed the registered gross acquisition cost.');
            }

            $expenseCode = $this->accountCode($input['expense_account_code'] ?? null);
            $accumulatedCode = $this->accountCode($input['accumulated_depreciation_account_code'] ?? null);
            if (! str_starts_with($expenseCode, '6') || ! str_starts_with($accumulatedCode, '28') || $expenseCode === $accumulatedCode) {
                throw new InvalidArgumentException('Depreciation must use a class 6 expense account and a distinct class 28 accumulated depreciation account.');
            }

            $entryId = $this->requiredString($input['journal_entry_id'] ?? null, 'journal entry');
            $entry = JournalEntry::query()->whereKey($entryId)->lockForUpdate()->first();
            if ($entry === null || $entry->cooperative_id !== $coop || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $end) {
                throw new InvalidArgumentException('Depreciation must link to a posted same-cooperative journal entry dated on the period end.');
            }
            $accounts = AccountingChartAccount::query()->where('chart_version_id', $entry->chart_version_id)
                ->whereIn('code', [$expenseCode, $accumulatedCode])->where('is_postable', true)
                ->where('validation_status', 'validated')->get()->keyBy('code');
            if (! $accounts->has($expenseCode) || ! $accounts->has($accumulatedCode)
                || ! $accounts[$expenseCode]->isEligibleForPosting() || ! $accounts[$accumulatedCode]->isEligibleForPosting()) {
                throw new InvalidArgumentException('Depreciation accounts must be validated and postable in the linked journal chart.');
            }

            $expenseDebit = $expenseCredit = $accumulatedDebit = $accumulatedCredit = 0;
            foreach (JournalLine::query()->where('journal_entry_id', $entryId)->get() as $line) {
                if ($line->account_code === $expenseCode) {
                    $expenseDebit = $this->safeAdd($expenseDebit, $this->cents((string) $line->debit));
                    $expenseCredit = $this->safeAdd($expenseCredit, $this->cents((string) $line->credit));
                }
                if ($line->account_code === $accumulatedCode) {
                    $accumulatedDebit = $this->safeAdd($accumulatedDebit, $this->cents((string) $line->debit));
                    $accumulatedCredit = $this->safeAdd($accumulatedCredit, $this->cents((string) $line->credit));
                }
            }
            if ($expenseDebit !== $amount || $expenseCredit !== 0 || $accumulatedDebit !== 0 || $accumulatedCredit !== $amount) {
                throw new InvalidArgumentException('Depreciation journal must debit the exact expense and credit the exact accumulated depreciation amount.');
            }

            $evidence = $this->requiredString($input['evidence_reference'] ?? null, 'evidence reference');
            $hash = $input['evidence_sha256'] ?? null;
            if (! is_string($hash) || preg_match('/\A[a-f0-9]{64}\z/i', $hash) !== 1) {
                throw new InvalidArgumentException('A SHA-256 hash of depreciation evidence is required.');
            }
            $creator = $input['created_by'] ?? null;
            if ($creator !== null && (! is_string($creator) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $creator) !== 1)) {
                throw new InvalidArgumentException('Creator must be a ULID.');
            }

            return AccountingFixedAssetDepreciationEvent::query()->create([
                'cooperative_id' => $coop, 'asset_reference' => $reference,
                'period_start' => $start, 'period_end' => $end,
                'depreciation_amount' => $this->fromCents($amount),
                'expense_account_code' => $expenseCode,
                'accumulated_depreciation_account_code' => $accumulatedCode,
                'journal_entry_id' => $entryId,
                'evidence_reference' => $evidence, 'evidence_sha256' => strtolower($hash),
                'status' => 'draft', 'created_by' => $creator,
            ]);
        }, 3);
    }

    public function approve(string $eventId, string $approverId, string $approvalEvidence): AccountingFixedAssetDepreciationEvent
    {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $approverId) !== 1 || trim($approvalEvidence) === '') {
            throw new InvalidArgumentException('A valid ULID approver and approval evidence are required.');
        }

        return DB::transaction(function () use ($eventId, $approverId, $approvalEvidence): AccountingFixedAssetDepreciationEvent {
            $event = AccountingFixedAssetDepreciationEvent::query()->whereKey($eventId)->lockForUpdate()->firstOrFail();
            if ($event->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft depreciation event can be approved.');
            }
            if ((string) $event->created_by === $approverId) {
                throw new InvalidArgumentException('The depreciation creator cannot approve their own draft.');
            }
            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            $entry = JournalEntry::query()->whereKey($event->journal_entry_id)->lockForUpdate()->first();
            if ($acquisition === null || $entry === null || $entry->cooperative_id !== $event->cooperative_id
                || $entry->status !== 'posted' || $entry->accounting_date->format('Y-m-d') !== $event->period_end->format('Y-m-d')
                || $event->period_start->format('Y-m-d') < $acquisition->acquisition_date->format('Y-m-d')
                || preg_match('/\A[a-f0-9]{64}\z/i', $event->evidence_sha256) !== 1
                || trim($event->evidence_reference) === '') {
                throw new InvalidArgumentException('Depreciation event acquisition, journal or evidence is no longer valid.');
            }
            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            if ($disposal !== null && $event->period_end->format('Y-m-d') >= $disposal->disposal_date->format('Y-m-d')) {
                throw new InvalidArgumentException('An approved disposal prevents approval of depreciation on or after its disposal date.');
            }
            $overlap = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->where('id', '<>', $event->getKey())
                ->where('period_start', '<=', $event->period_end)->where('period_end', '>=', $event->period_start)->exists();
            if ($overlap) {
                throw new InvalidArgumentException('Depreciation period overlaps an already approved event for this asset.');
            }

            $periodStart = $event->period_start->format('Y-m-d');
            $periodEnd = $event->period_end->format('Y-m-d');
            if ($periodStart > $periodEnd || $periodStart < $acquisition->acquisition_date->format('Y-m-d')) {
                throw new InvalidArgumentException('Depreciation period is invalid for the approved acquisition.');
            }

            $amount = $this->cents((string) $event->depreciation_amount);
            // Recalculate the shared ceiling at the event's historical period end.
            $approved = AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $event->cooperative_id)
                ->where('asset_reference', $event->asset_reference)->where('status', 'approved')
                ->where('id', '<>', $event->getKey())->whereDate('period_end', '<=', $periodEnd)
                ->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetDepreciationEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->depreciation_amount)), 0);
            $approvedImpairments = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->whereDate('impairment_date', '<=', $periodEnd)
                ->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetImpairmentEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->impairment_amount)), 0);
            $approvedTotal = $this->safeAdd($approved, $approvedImpairments);
            $grossCost = $this->cents((string) $acquisition->acquisition_cost);
            if ($amount <= 0 || $approvedTotal > $grossCost || $amount > $grossCost - $approvedTotal) {
                throw new InvalidArgumentException('Cumulative approved depreciation and impairment cannot exceed gross acquisition cost.');
            }

            $expenseCode = $event->expense_account_code;
            $accumulatedCode = $event->accumulated_depreciation_account_code;
            if (! is_string($expenseCode) || preg_match('/\\A\\d{3,12}\\z/', $expenseCode) !== 1
                || ! is_string($accumulatedCode) || preg_match('/\\A\\d{3,12}\\z/', $accumulatedCode) !== 1
                || ! str_starts_with($expenseCode, '6') || ! str_starts_with($accumulatedCode, '28')
                || $expenseCode === $accumulatedCode) {
                throw new InvalidArgumentException('Approved depreciation must retain valid, distinct class 6 and class 28 accounts.');
            }

            $accounts = AccountingChartAccount::query()->where('chart_version_id', $entry->chart_version_id)
                ->whereIn('code', [$expenseCode, $accumulatedCode])->where('is_postable', true)
                ->where('validation_status', 'validated')->get()->keyBy('code');
            if (! $accounts->has($expenseCode) || ! $accounts->has($accumulatedCode)
                || ! $accounts[$expenseCode]->isEligibleForPosting() || ! $accounts[$accumulatedCode]->isEligibleForPosting()) {
                throw new InvalidArgumentException('Approved depreciation accounts must remain validated and postable in the linked journal chart.');
            }

            $expenseDebit = $expenseCredit = $accumulatedDebit = $accumulatedCredit = 0;
            foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get() as $line) {
                if ($line->account_code === $expenseCode) {
                    $expenseDebit = $this->safeAdd($expenseDebit, $this->cents((string) $line->debit));
                    $expenseCredit = $this->safeAdd($expenseCredit, $this->cents((string) $line->credit));
                }
                if ($line->account_code === $accumulatedCode) {
                    $accumulatedDebit = $this->safeAdd($accumulatedDebit, $this->cents((string) $line->debit));
                    $accumulatedCredit = $this->safeAdd($accumulatedCredit, $this->cents((string) $line->credit));
                }
            }
            if ($expenseDebit !== $amount || $expenseCredit !== 0 || $accumulatedDebit !== 0 || $accumulatedCredit !== $amount) {
                throw new InvalidArgumentException('Approved depreciation journal lines must still debit the exact expense and credit the exact accumulated depreciation amount.');
            }

            $event->forceFill(['status' => 'approved', 'approved_by' => $approverId, 'approved_at' => now(),
                'approval_evidence' => trim($approvalEvidence)])->save();

            return $event->fresh();
        }, 3);
    }

    /** @return list<array{asset_reference:string,period_end:string,amount:string}> */
    public function resolveApprovedForPeriod(string $cooperativeId, string $startsOn, string $endsOn): array
    {
        $start = $this->date($startsOn);
        $end = $this->date($endsOn);
        if ($start > $end) {
            throw new InvalidArgumentException('Depreciation reporting period is invalid.');
        }

        return AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)
            ->where('status', 'approved')->whereBetween('period_end', [$start, $end])
            ->orderBy('period_end')->orderBy('asset_reference')->get()
            ->map(fn (AccountingFixedAssetDepreciationEvent $event): array => [
                'asset_reference' => $event->asset_reference,
                'period_end' => $event->period_end->format('Y-m-d'),
                'amount' => (string) $event->depreciation_amount,
            ])->values()->all();
    }

    private function requiredString(mixed $value, string $field): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > 500) {
            throw new InvalidArgumentException(sprintf('A valid %s is required.', $field));
        }

        return trim($value);
    }

    private function date(mixed $value): string
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('A valid YYYY-MM-DD date is required.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('A valid YYYY-MM-DD date is required.');
        }

        return $value;
    }

    private function accountCode(mixed $value): string
    {
        if (! is_string($value) || preg_match('/\A\d{3,12}\z/', $value) !== 1) {
            throw new InvalidArgumentException('A valid account code is required.');
        }

        return $value;
    }

    private function cents(mixed $value): int
    {
        if (! is_string($value) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException('Depreciation amounts must be non-negative decimal strings.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('Depreciation journal totals exceed supported integer range.');
        }

        return $left + $right;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
