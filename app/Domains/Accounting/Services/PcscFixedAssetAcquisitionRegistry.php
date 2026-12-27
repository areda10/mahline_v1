<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PcscFixedAssetAcquisitionRegistry
{
    /**
     * @param  array<string,mixed>  $input
     */
    public function createDraft(array $input): AccountingFixedAssetAcquisition
    {
        return DB::transaction(function () use ($input): AccountingFixedAssetAcquisition {
            $coop = $this->requiredString($input['cooperative_id'] ?? null, 'cooperative');
            $reference = $this->requiredString($input['asset_reference'] ?? null, 'asset reference');
            $label = $this->requiredString($input['asset_label'] ?? null, 'asset label');
            $date = $this->date($input['acquisition_date'] ?? null);
            $amount = $this->cents($input['acquisition_cost'] ?? null);
            if ($amount <= 0) {
                throw new InvalidArgumentException('Fixed-asset acquisition cost must be greater than zero.');
            }

            $accountCode = $input['asset_account_code'] ?? null;
            if (! is_string($accountCode) || preg_match('/\A2\d{2,11}\z/', $accountCode) !== 1) {
                throw new InvalidArgumentException('Acquisition must use an explicit fixed-asset account from class 2.');
            }

            $entryId = $this->requiredString($input['acquisition_journal_entry_id'] ?? null, 'acquisition journal entry');
            $entry = JournalEntry::query()->whereKey($entryId)->lockForUpdate()->first();
            if ($entry === null || $entry->cooperative_id !== $coop || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Acquisition must reference a posted journal entry for the same cooperative and acquisition date.');
            }

            $account = AccountingChartAccount::query()
                ->where('chart_version_id', $entry->chart_version_id)
                ->where('code', $accountCode)
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->first();
            if ($account === null || ! $account->isEligibleForPosting()) {
                throw new InvalidArgumentException('The acquisition asset account must be validated and postable in the journal chart.');
            }

            $debit = 0;
            $credit = 0;
            foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->where('account_code', $accountCode)->get() as $line) {
                $debit = $this->safeAdd($debit, $this->cents((string) $line->debit));
                $credit = $this->safeAdd($credit, $this->cents((string) $line->credit));
            }
            if ($debit !== $amount || $credit !== 0) {
                throw new InvalidArgumentException('Acquisition journal must debit the selected fixed-asset account for the exact gross cost and contain no credit on that account.');
            }

            $evidenceReference = $this->requiredString($input['evidence_reference'] ?? null, 'evidence reference');
            $hash = $input['evidence_sha256'] ?? null;
            if (! is_string($hash) || preg_match('/\A[a-f0-9]{64}\z/i', $hash) !== 1) {
                throw new InvalidArgumentException('A SHA-256 hash of the acquisition evidence is required.');
            }
            $creator = $input['created_by'] ?? null;
            if (! is_string($creator) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $creator) !== 1) {
                throw new InvalidArgumentException('A valid creator ULID is required.');
            }
            // Preserve the exact ULID representation used by the authenticated identity.

            return AccountingFixedAssetAcquisition::query()->create([
                'cooperative_id' => $coop,
                'asset_reference' => $reference,
                'asset_label' => $label,
                'acquisition_date' => $date,
                'acquisition_cost' => $this->fromCents($amount),
                'asset_account_code' => $accountCode,
                'acquisition_journal_entry_id' => $entryId,
                'evidence_reference' => $evidenceReference,
                'evidence_sha256' => strtolower($hash),
                'status' => 'draft',
                'created_by' => $creator,
            ]);
        }, 3);
    }

    public function approve(string $acquisitionId, string $approverId, string $approvalEvidence): AccountingFixedAssetAcquisition
    {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $approverId) !== 1 || trim($approvalEvidence) === '') {
            throw new InvalidArgumentException('A valid ULID approver and approval evidence are required.');
        }

        return DB::transaction(function () use ($acquisitionId, $approverId, $approvalEvidence): AccountingFixedAssetAcquisition {
            $asset = AccountingFixedAssetAcquisition::query()->whereKey($acquisitionId)->lockForUpdate()->firstOrFail();
            if ($asset->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft fixed-asset acquisition can be approved.');
            }
            if (! is_string($asset->created_by) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $asset->created_by) !== 1) {
                throw new InvalidArgumentException('A valid draft creator is required before approval.');
            }
            if (strtoupper($asset->created_by) === strtoupper($approverId)) {
                throw new InvalidArgumentException('The acquisition creator cannot approve their own draft.');
            }

            $entry = JournalEntry::query()->whereKey($asset->acquisition_journal_entry_id)->lockForUpdate()->first();
            if ($entry === null || $entry->cooperative_id !== $asset->cooperative_id || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $asset->acquisition_date->format('Y-m-d')) {
                throw new InvalidArgumentException('The linked acquisition journal entry is no longer valid.');
            }
            $amount = $this->cents($asset->acquisition_cost);
            $debit = 0;
            $credit = 0;
            foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->where('account_code', $asset->asset_account_code)->get() as $line) {
                $debit = $this->safeAdd($debit, $this->cents((string) $line->debit));
                $credit = $this->safeAdd($credit, $this->cents((string) $line->credit));
            }
            $account = AccountingChartAccount::query()
                ->where('chart_version_id', $entry->chart_version_id)
                ->where('code', $asset->asset_account_code)
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->first();
            if ($amount <= 0 || $debit !== $amount || $credit !== 0 || $account === null || ! $account->isEligibleForPosting()
                || preg_match('/\A[a-f0-9]{64}\z/i', $asset->evidence_sha256) !== 1
                || trim($asset->evidence_reference) === '') {
                throw new InvalidArgumentException('Acquisition ledger amounts, account validation or evidence metadata are inconsistent.');
            }

            $asset->forceFill([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
                'approval_evidence' => trim($approvalEvidence),
            ])->save();

            return $asset->fresh();
        }, 3);
    }

    public function resolveApproved(string $cooperativeId, string $assetReference): AccountingFixedAssetAcquisition
    {
        $asset = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->first();
        if ($asset === null) {
            throw new InvalidArgumentException('No approved fixed-asset acquisition exists for this cooperative and asset reference.');
        }

        return $asset;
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

    private function cents(mixed $value): int
    {
        if (! is_string($value) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException('Fixed-asset amounts must be non-negative decimal strings.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('Fixed-asset acquisition totals exceed the supported integer range.');
        }

        return $left + $right;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
