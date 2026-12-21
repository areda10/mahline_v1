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

final class PcscFixedAssetImpairmentRegistry
{
    /** @param array<string,mixed> $input */
    public function createDraft(array $input): AccountingFixedAssetImpairmentEvent
    {
        return DB::transaction(function () use ($input): AccountingFixedAssetImpairmentEvent {
            $coop = $this->requiredString($input['cooperative_id'] ?? null, 'cooperative', 80);
            $reference = $this->requiredString($input['asset_reference'] ?? null, 'asset reference', 80);
            $date = $this->date($input['impairment_date'] ?? null);

            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            if ($acquisition === null || $date < $acquisition->acquisition_date->format('Y-m-d')) {
                throw new InvalidArgumentException('Impairment requires an approved acquisition and cannot precede it.');
            }

            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            if ($disposal !== null && $date >= $disposal->disposal_date->format('Y-m-d')) {
                throw new InvalidArgumentException('An asset cannot be impaired on or after its approved disposal date.');
            }

            $existingEvent = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->whereDate('impairment_date', $date)->lockForUpdate()->first();
            if ($existingEvent !== null) {
                throw new InvalidArgumentException('An impairment event already exists for this asset and date.');
            }

            $amount = $this->cents($input['impairment_amount'] ?? null, 'impairment amount');
            if ($amount <= 0) {
                throw new InvalidArgumentException('Impairment amount must be greater than zero.');
            }

            $depreciation = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->whereDate('period_end', '<=', $date)->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetDepreciationEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->depreciation_amount, 'depreciation')), 0);
            $impairments = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $coop)->where('asset_reference', $reference)
                ->where('status', 'approved')->whereDate('impairment_date', '<=', $date)->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetImpairmentEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->impairment_amount, 'impairment')), 0);
            $gross = $this->cents((string) $acquisition->acquisition_cost, 'gross acquisition cost');
            $approvedTotal = $this->safeAdd($depreciation, $impairments);
            if ($approvedTotal > $gross || $amount > $gross - $approvedTotal) {
                throw new InvalidArgumentException('Cumulative depreciation and impairment cannot exceed the registered gross acquisition cost.');
            }

            $expense = $this->accountCode($input['expense_account_code'] ?? null);
            $accumulated = $this->accountCode($input['accumulated_impairment_account_code'] ?? null);
            if (! str_starts_with($expense, '6') || ! str_starts_with($accumulated, '29') || $expense === $accumulated) {
                throw new InvalidArgumentException('Impairment must use a class 6 expense account and a distinct class 29 accumulated impairment account.');
            }

            $entryId = $this->requiredString($input['journal_entry_id'] ?? null, 'journal entry', 26);
            if (preg_match('/\\A[0-7][0-9A-HJKMNP-TV-Z]{25}\\z/i', $entryId) !== 1) {
                throw new InvalidArgumentException('Journal entry identifier must be a ULID.');
            }
            $entry = JournalEntry::query()->whereKey($entryId)->lockForUpdate()->first();
            if ($entry === null || $entry->cooperative_id !== $coop || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Impairment must link to a posted same-cooperative journal entry dated on the impairment date.');
            }
            $accounts = AccountingChartAccount::query()->where('chart_version_id', $entry->chart_version_id)
                ->whereIn('code', [$expense, $accumulated])->where('is_postable', true)
                ->where('validation_status', 'validated')->get()->keyBy('code');
            if (! $accounts->has($expense) || ! $accounts->has($accumulated)
                || ! $accounts[$expense]->isEligibleForPosting() || ! $accounts[$accumulated]->isEligibleForPosting()) {
                throw new InvalidArgumentException('Impairment accounts must be validated and postable in the linked journal chart.');
            }
            $this->assertJournalLines($entryId, $expense, $accumulated, $amount);

            $evidence = $this->requiredString($input['evidence_reference'] ?? null, 'evidence reference');
            $hash = $input['evidence_sha256'] ?? null;
            if (! is_string($hash) || preg_match('/\A[a-f0-9]{64}\z/i', $hash) !== 1) {
                throw new InvalidArgumentException('A SHA-256 hash of impairment evidence is required.');
            }
            $creator = $input['created_by'] ?? null;
            if ($creator !== null && (! is_string($creator) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $creator) !== 1)) {
                throw new InvalidArgumentException('Creator must be a ULID.');
            }

            return AccountingFixedAssetImpairmentEvent::query()->create([
                'cooperative_id' => $coop, 'asset_reference' => $reference, 'impairment_date' => $date,
                'impairment_amount' => $this->fromCents($amount), 'expense_account_code' => $expense,
                'accumulated_impairment_account_code' => $accumulated, 'journal_entry_id' => $entryId,
                'evidence_reference' => $evidence, 'evidence_sha256' => strtolower($hash),
                'status' => 'draft', 'created_by' => $creator,
            ]);
        }, 3);
    }

    public function approve(string $eventId, string $approverId, string $approvalEvidence): AccountingFixedAssetImpairmentEvent
    {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $approverId) !== 1 || trim($approvalEvidence) === '') {
            throw new InvalidArgumentException('A valid ULID approver and approval evidence are required.');
        }

        return DB::transaction(function () use ($eventId, $approverId, $approvalEvidence): AccountingFixedAssetImpairmentEvent {
            $event = AccountingFixedAssetImpairmentEvent::query()->whereKey($eventId)->lockForUpdate()->firstOrFail();
            if ($event->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft impairment event can be approved.');
            }
            if ((string) $event->created_by === $approverId) {
                throw new InvalidArgumentException('The impairment creator cannot approve their own draft.');
            }
            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->lockForUpdate()->first();
            $entry = JournalEntry::query()->whereKey($event->journal_entry_id)->lockForUpdate()->first();
            $date = $event->impairment_date->format('Y-m-d');
            if ($acquisition === null || $date < $acquisition->acquisition_date->format('Y-m-d')
                || ($disposal !== null && $date >= $disposal->disposal_date->format('Y-m-d'))
                || $entry === null || $entry->cooperative_id !== $event->cooperative_id
                || $entry->status !== 'posted' || $entry->accounting_date->format('Y-m-d') !== $date
                || preg_match('/\A[a-f0-9]{64}\z/i', $event->evidence_sha256) !== 1
                || trim($event->evidence_reference) === '') {
                throw new InvalidArgumentException('Impairment acquisition, disposal, journal or evidence is no longer valid.');
            }

            $gross = $this->cents((string) $acquisition->acquisition_cost, 'gross acquisition cost');
            // Approval must validate the asset's carrying value as at this event
            // date. Future depreciation entries must not consume historical value.
            $depreciation = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->whereDate('period_end', '<=', $date)->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetDepreciationEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->depreciation_amount, 'depreciation')), 0);
            $otherImpairments = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $event->cooperative_id)->where('asset_reference', $event->asset_reference)
                ->where('status', 'approved')->where('id', '<>', $event->getKey())
                ->whereDate('impairment_date', '<=', $date)->lockForUpdate()->get()
                ->reduce(fn (int $total, AccountingFixedAssetImpairmentEvent $row): int => $this->safeAdd($total, $this->cents((string) $row->impairment_amount, 'impairment')), 0);
            $amount = $this->cents((string) $event->impairment_amount, 'impairment');
            $approvedTotal = $this->safeAdd($depreciation, $otherImpairments);
            if ($amount <= 0 || $approvedTotal > $gross || $amount > $gross - $approvedTotal) {
                throw new InvalidArgumentException('Approved impairment would exceed the remaining registered asset value.');
            }

            $expense = $this->accountCode($event->expense_account_code);
            $accumulated = $this->accountCode($event->accumulated_impairment_account_code);
            if (! str_starts_with($expense, '6') || ! str_starts_with($accumulated, '29') || $expense === $accumulated) {
                throw new InvalidArgumentException('Approved impairment must retain valid class 6 and class 29 accounts.');
            }
            $accounts = AccountingChartAccount::query()->where('chart_version_id', $entry->chart_version_id)
                ->whereIn('code', [$expense, $accumulated])->where('is_postable', true)
                ->where('validation_status', 'validated')->get()->keyBy('code');
            if (! $accounts->has($expense) || ! $accounts->has($accumulated)
                || ! $accounts[$expense]->isEligibleForPosting() || ! $accounts[$accumulated]->isEligibleForPosting()) {
                throw new InvalidArgumentException('Approved impairment accounts must remain validated and postable.');
            }
            $this->assertJournalLines((string) $entry->getKey(), $expense, $accumulated, $amount);

            $event->forceFill(['status' => 'approved', 'approved_by' => $approverId, 'approved_at' => now(),
                'approval_evidence' => trim($approvalEvidence)])->save();

            return $event->fresh();
        }, 3);
    }

    /** @return list<array{asset_reference:string,impairment_date:string,amount:string}> */
    public function resolveApprovedForPeriod(string $cooperativeId, string $startsOn, string $endsOn): array
    {
        $start = $this->date($startsOn);
        $end = $this->date($endsOn);
        if ($start > $end) {
            throw new InvalidArgumentException('Impairment reporting period is invalid.');
        }

        return AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)
            ->where('status', 'approved')->whereBetween('impairment_date', [$start, $end])
            ->orderBy('impairment_date')->orderBy('asset_reference')->get()
            ->map(static fn (AccountingFixedAssetImpairmentEvent $row): array => [
                'asset_reference' => $row->asset_reference,
                'impairment_date' => $row->impairment_date->format('Y-m-d'),
                'amount' => (string) $row->impairment_amount,
            ])->values()->all();
    }

    private function assertJournalLines(string $entryId, string $expense, string $accumulated, int $amount): void
    {
        $expenseDebit = $expenseCredit = $accumulatedDebit = $accumulatedCredit = 0;
        foreach (JournalLine::query()->where('journal_entry_id', $entryId)->get() as $line) {
            if ($line->account_code === $expense) {
                $expenseDebit = $this->safeAdd($expenseDebit, $this->cents((string) $line->debit, 'expense debit'));
                $expenseCredit = $this->safeAdd($expenseCredit, $this->cents((string) $line->credit, 'expense credit'));
            }
            if ($line->account_code === $accumulated) {
                $accumulatedDebit = $this->safeAdd($accumulatedDebit, $this->cents((string) $line->debit, 'impairment debit'));
                $accumulatedCredit = $this->safeAdd($accumulatedCredit, $this->cents((string) $line->credit, 'impairment credit'));
            }
        }
        if ($expenseDebit !== $amount || $expenseCredit !== 0 || $accumulatedDebit !== 0 || $accumulatedCredit !== $amount) {
            throw new InvalidArgumentException('Impairment journal must debit the exact expense and credit the exact accumulated impairment amount.');
        }
    }

    private function requiredString(mixed $value, string $field, int $maxLength = 500): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > $maxLength) {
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

    private function cents(mixed $value, string $field): int
    {
        if (! is_string($value) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException(ucfirst($field).' must be a non-negative decimal string.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('Impairment totals exceed the supported integer range.');
        }

        return $left + $right;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
