<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\PcscFixedAssetDisposalAccountMappingSet;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PcscFixedAssetDisposalRegistry
{
    /**
     * @param  array{cooperative_id:string,asset_reference:string,asset_label:string,disposal_date:string,acquisition_cost:string,accumulated_depreciation:string,accumulated_impairment:string,disposal_proceeds?:string|null,disposal_costs?:string|null,disposal_vat?:string|null,proceeds_journal_entry_id?:string|null,disposal_costs_journal_entry_id?:string|null,disposal_account_mapping_set_id?:string|null,asset_account_code:string,accumulated_depreciation_account_code:string,impairment_account_code:string,disposal_journal_entry_id:string,evidence_reference:string,evidence_sha256:string,created_by:string}  $input
     */
    public function createDraft(array $input): AccountingFixedAssetDisposal
    {
        return DB::transaction(function () use ($input): AccountingFixedAssetDisposal {
            $coop = $this->requiredString($input['cooperative_id'] ?? null, 'cooperative');
            $assetReference = $this->requiredString($input['asset_reference'] ?? null, 'asset reference');
            $assetLabel = $this->requiredString($input['asset_label'] ?? null, 'asset label');
            $date = $this->date($input['disposal_date'] ?? null);
            $gross = $this->cents($input['acquisition_cost'] ?? null, 'acquisition cost');
            $depreciation = $this->cents($input['accumulated_depreciation'] ?? null, 'accumulated depreciation');
            $impairment = $this->cents($input['accumulated_impairment'] ?? null, 'accumulated impairment');

            $proceeds = $this->optionalCents($input['disposal_proceeds'] ?? null, 'disposal proceeds');
            $costs = $this->optionalCents($input['disposal_costs'] ?? null, 'disposal costs');
            $vat = $this->optionalCents($input['disposal_vat'] ?? null, 'disposal VAT');
            $proceedsEntryId = $input['proceeds_journal_entry_id'] ?? null;
            $costsEntryId = $input['disposal_costs_journal_entry_id'] ?? null;
            $mappingSetId = $input['disposal_account_mapping_set_id'] ?? null;
            $mapping = null;
            $proceedsEntry = null;
            $costsEntry = null;
            if ($proceeds !== null) {
                if ($costs === null || $vat === null) {
                    throw new InvalidArgumentException('Disposal proceeds require explicit disposal costs and VAT amounts, including zero values.');
                }
                if ($proceedsEntryId !== null && (! is_string($proceedsEntryId) || $proceedsEntryId === '')) {
                    throw new InvalidArgumentException('A valid proceeds journal entry identifier is required.');
                }
                if (! is_string($proceedsEntryId) || $proceedsEntryId === '') {
                    throw new InvalidArgumentException('Disposal proceeds require a linked posted proceeds journal entry.');
                }
                $proceedsEntry = JournalEntry::query()->whereKey($proceedsEntryId)->lockForUpdate()->first();
                if ($proceedsEntry === null || $proceedsEntry->cooperative_id !== $coop
                    || $proceedsEntry->status !== 'posted'
                    || $proceedsEntry->accounting_date->format('Y-m-d') !== $date) {
                    throw new InvalidArgumentException('The proceeds journal entry must be posted for the same cooperative and disposal date.');
                }
                $this->assertJournalEntryAmount($proceedsEntry, $this->safeAdd($proceeds, $vat), 'Disposal proceeds and VAT');
                if ($costs > 0) {
                    if (! is_string($costsEntryId) || $costsEntryId === '') {
                        throw new InvalidArgumentException('Non-zero disposal costs require a linked posted expense/payment journal entry.');
                    }
                    $costsEntry = JournalEntry::query()->whereKey($costsEntryId)->lockForUpdate()->first();
                    if ($costsEntry === null || $costsEntry->cooperative_id !== $coop
                        || $costsEntry->status !== 'posted'
                        || $costsEntry->accounting_date->format('Y-m-d') !== $date) {
                        throw new InvalidArgumentException('The disposal costs journal entry must be posted for the same cooperative and disposal date.');
                    }
                    $this->assertJournalEntryAmount($costsEntry, $costs, 'Disposal costs');
                } elseif ($costsEntryId !== null) {
                    throw new InvalidArgumentException('A disposal costs journal entry is not allowed when disposal costs are zero.');
                }
                $mapping = $this->approvedDisposalMapping($mappingSetId, $proceedsEntry->chart_version_id);
            } elseif ($costs !== null || $vat !== null || $proceedsEntryId !== null || $costsEntryId !== null || $mappingSetId !== null) {
                throw new InvalidArgumentException('Disposal costs, VAT and proceeds journal entry cannot be recorded without disposal proceeds.');
            }

            if ($gross <= 0 || $depreciation > $gross || $impairment > $gross - $depreciation) {
                throw new InvalidArgumentException('Acquisition cost must be positive and accumulated depreciation cannot exceed it.');
            }

            $assetAccountCode = $this->accountCode($input['asset_account_code'] ?? null, 'asset account');
            $depreciationAccountCode = $this->accountCode($input['accumulated_depreciation_account_code'] ?? null, 'accumulated depreciation account');
            $impairmentAccountCode = $this->accountCode($input['impairment_account_code'] ?? null, 'impairment account');
            if (! str_starts_with($assetAccountCode, '2') || ! str_starts_with($depreciationAccountCode, '28')
                || ! str_starts_with($impairmentAccountCode, '29')) {
                throw new InvalidArgumentException('PCSC fixed assets, accumulated depreciation and impairment must use class 2, 28 and 29 accounts respectively.');
            }
            if (count(array_unique([$assetAccountCode, $depreciationAccountCode, $impairmentAccountCode])) !== 3) {
                throw new InvalidArgumentException('Asset and accumulated depreciation accounts must be different.');
            }
            $entryId = $this->requiredString($input['disposal_journal_entry_id'] ?? null, 'disposal journal entry');
            if (($proceedsEntryId !== null && $proceedsEntryId === $entryId)
                || ($costsEntryId !== null && in_array($costsEntryId, [$entryId, $proceedsEntryId], true))) {
                throw new InvalidArgumentException('Disposal, sale and disposal-cost journal entries must be distinct.');
            }
            $entry = JournalEntry::query()->whereKey($entryId)->lockForUpdate()->first();
            if ($entry === null || $entry->cooperative_id !== $coop || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('The disposal must reference a posted journal entry of the same cooperative and accounting date.');
            }
            if ($mapping !== null && $proceedsEntry !== null && $proceeds !== null && $vat !== null && $costs !== null) {
                $this->assertMappedFinancialJournalLines($entry, $proceedsEntry, $costsEntry, $mapping, $proceeds, $vat, $costs);
            }
            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $coop)
                ->where('asset_reference', $assetReference)
                ->where('status', 'approved')
                ->lockForUpdate()
                ->first();
            if ($acquisition === null
                || $acquisition->acquisition_date->format('Y-m-d') > $date
                || $this->cents((string) $acquisition->acquisition_cost, 'registered acquisition cost') !== $gross
                || $acquisition->asset_account_code !== $assetAccountCode) {
                throw new InvalidArgumentException('Disposal must match an approved acquisition register record, its original gross cost and asset account, and occur on or after acquisition.');
            }

            // The database unique key protects every status; fail here with a domain
            // error instead of leaking a driver-specific duplicate-key exception.
            $existingDisposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $coop)
                ->where('asset_reference', $assetReference)
                ->lockForUpdate()
                ->first();
            if ($existingDisposal !== null) {
                throw new InvalidArgumentException('A disposal record already exists for this fixed asset.');
            }

            $this->assertRegisteredAccumulations($coop, $assetReference, $date, $depreciation, $impairment, $depreciationAccountCode, $impairmentAccountCode);

            $this->assertDisposalJournalLines($entry, $assetAccountCode, $depreciationAccountCode, $impairmentAccountCode, $gross, $depreciation, $impairment);

            $evidenceReference = $this->requiredString($input['evidence_reference'] ?? null, 'evidence reference');
            $evidenceHash = $input['evidence_sha256'] ?? null;
            if (! is_string($evidenceHash) || preg_match('/\A[a-f0-9]{64}\z/i', $evidenceHash) !== 1) {
                throw new InvalidArgumentException('A SHA-256 hash of the disposal evidence is required.');
            }

            $creator = $input['created_by'] ?? null;
            if (! is_string($creator) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $creator) !== 1) {
                throw new InvalidArgumentException('A valid creator ULID is required.');
            }
            // Preserve the exact ULID representation used by the authenticated identity.

            return AccountingFixedAssetDisposal::query()->create([
                'cooperative_id' => $coop,
                'asset_reference' => $assetReference,
                'asset_label' => $assetLabel,
                'disposal_date' => $date,
                'acquisition_cost' => $this->fromCents($gross),
                'accumulated_depreciation' => $this->fromCents($depreciation),
                'accumulated_impairment' => $this->fromCents($impairment),
                'asset_account_code' => $assetAccountCode,
                'accumulated_depreciation_account_code' => $depreciationAccountCode,
                'impairment_account_code' => $impairmentAccountCode,
                'net_book_value' => $this->fromCents($gross - $depreciation - $impairment),
                'disposal_proceeds' => $proceeds === null ? null : $this->fromCents($proceeds),
                'disposal_costs' => $costs === null ? null : $this->fromCents($costs),
                'disposal_vat' => $vat === null ? null : $this->fromCents($vat),
                'proceeds_journal_entry_id' => $proceedsEntryId,
                'disposal_costs_journal_entry_id' => $costsEntryId,
                'disposal_account_mapping_set_id' => $mappingSetId,
                'disposal_journal_entry_id' => $entryId,
                'evidence_reference' => $evidenceReference,
                'evidence_sha256' => strtolower($evidenceHash),
                'status' => 'draft',
                'created_by' => $creator,
            ]);
        }, 3);
    }

    /**
     * Update the commercial terms of a draft disposal. Approved records are immutable.
     *
     * @param  array{disposal_proceeds?:string|null,disposal_costs?:string|null,disposal_vat?:string|null,proceeds_journal_entry_id?:string|null}  $terms
     */
    public function updateDraftFinancialTerms(string $cooperativeId, string $disposalId, array $terms): AccountingFixedAssetDisposal
    {
        return DB::transaction(function () use ($cooperativeId, $disposalId, $terms): AccountingFixedAssetDisposal {
            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $cooperativeId)
                ->whereKey($disposalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($disposal->status !== 'draft') {
                throw new InvalidArgumentException('Only draft disposal financial terms can be changed.');
            }

            $proceeds = $this->optionalCents($terms['disposal_proceeds'] ?? null, 'disposal proceeds');
            $costs = $this->optionalCents($terms['disposal_costs'] ?? null, 'disposal costs');
            $vat = $this->optionalCents($terms['disposal_vat'] ?? null, 'disposal VAT');
            $entryId = $terms['proceeds_journal_entry_id'] ?? null;
            $costsEntryId = $terms['disposal_costs_journal_entry_id'] ?? null;
            $mappingSetId = $terms['disposal_account_mapping_set_id'] ?? null;
            $mapping = null;
            $costsEntry = null;
            if (($entryId !== null && $entryId === $disposal->disposal_journal_entry_id)
                || ($costsEntryId !== null && in_array($costsEntryId, [$disposal->disposal_journal_entry_id, $entryId], true))) {
                throw new InvalidArgumentException('Disposal, sale and disposal-cost journal entries must be distinct.');
            }

            if ($proceeds === null) {
                if ($costs !== null || $vat !== null || $entryId !== null || $costsEntryId !== null || $mappingSetId !== null) {
                    throw new InvalidArgumentException('Disposal costs, VAT and proceeds journal entry cannot be recorded without disposal proceeds.');
                }
            } else {
                if ($costs === null || $vat === null) {
                    throw new InvalidArgumentException('Disposal proceeds require explicit disposal costs and VAT amounts, including zero values.');
                }
                if (! is_string($entryId) || $entryId === '') {
                    throw new InvalidArgumentException('Disposal proceeds require a linked posted proceeds journal entry.');
                }
                $entry = JournalEntry::query()->whereKey($entryId)->lockForUpdate()->first();
                if ($entry === null || $entry->cooperative_id !== $cooperativeId
                    || $entry->status !== 'posted'
                    || $entry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                    throw new InvalidArgumentException('The proceeds journal entry must be posted for the same cooperative and disposal date.');
                }
                $this->assertJournalEntryAmount($entry, $this->safeAdd($proceeds, $vat), 'Disposal proceeds and VAT');
                if ($costs > 0) {
                    if (! is_string($costsEntryId) || $costsEntryId === '') {
                        throw new InvalidArgumentException('Non-zero disposal costs require a linked posted expense/payment journal entry.');
                    }
                    $costsEntry = JournalEntry::query()->whereKey($costsEntryId)->lockForUpdate()->first();
                    if ($costsEntry === null || $costsEntry->cooperative_id !== $cooperativeId
                        || $costsEntry->status !== 'posted'
                        || $costsEntry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                        throw new InvalidArgumentException('The disposal costs journal entry must be posted for the same cooperative and disposal date.');
                    }
                    $this->assertJournalEntryAmount($costsEntry, $costs, 'Disposal costs');
                } elseif ($costsEntryId !== null) {
                    throw new InvalidArgumentException('A disposal costs journal entry is not allowed when disposal costs are zero.');
                }
                $mapping = $this->approvedDisposalMapping($mappingSetId, $entry->chart_version_id);
            }

            if ($mapping !== null && $proceeds !== null && $vat !== null && $costs !== null) {
                $disposalEntry = JournalEntry::query()->whereKey($disposal->disposal_journal_entry_id)->lockForUpdate()->first();
                if ($disposalEntry === null || $disposalEntry->cooperative_id !== $cooperativeId
                    || $disposalEntry->status !== 'posted'
                    || $disposalEntry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                    throw new InvalidArgumentException('The linked disposal journal entry is no longer valid.');
                }
                $this->assertMappedFinancialJournalLines($disposalEntry, $entry, $costsEntry, $mapping, $proceeds, $vat, $costs);
            }

            $disposal->forceFill([
                'disposal_proceeds' => $proceeds === null ? null : $this->fromCents($proceeds),
                'disposal_costs' => $costs === null ? null : $this->fromCents($costs),
                'disposal_vat' => $vat === null ? null : $this->fromCents($vat),
                'proceeds_journal_entry_id' => $entryId,
                'disposal_costs_journal_entry_id' => $costsEntryId,
                'disposal_account_mapping_set_id' => $mappingSetId,
            ])->save();

            return $disposal->fresh();
        }, 3);
    }

    public function approve(string $disposalId, string $approverId, string $approvalEvidence): AccountingFixedAssetDisposal
    {
        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $approverId) !== 1 || trim($approvalEvidence) === '') {
            throw new InvalidArgumentException('A valid ULID approver and approval evidence are required.');
        }

        return DB::transaction(function () use ($disposalId, $approverId, $approvalEvidence): AccountingFixedAssetDisposal {
            $disposal = AccountingFixedAssetDisposal::query()->whereKey($disposalId)->lockForUpdate()->firstOrFail();
            if ($disposal->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft fixed-asset disposal can be approved.');
            }

            // Enforce maker-checker in the domain service as well as the HTTP layer;
            // callers such as jobs, CLI commands or future APIs must not bypass it.
            if (! is_string($disposal->created_by) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $disposal->created_by) !== 1) {
                throw new InvalidArgumentException('A valid draft creator is required before approval.');
            }
            if (strtoupper($disposal->created_by) === strtoupper($approverId)) {
                throw new InvalidArgumentException('The draft creator cannot approve their own fixed-asset disposal.');
            }

            // Lock the acquisition as the serialization point: two concurrent approvals
            // for the same asset cannot both pass the single-disposal check.
            $acquisition = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $disposal->cooperative_id)
                ->where('asset_reference', $disposal->asset_reference)
                ->where('status', 'approved')
                ->lockForUpdate()
                ->first();
            $entry = JournalEntry::query()->whereKey($disposal->disposal_journal_entry_id)->lockForUpdate()->first();
            if ($acquisition === null
                || $acquisition->acquisition_date->format('Y-m-d') > $disposal->disposal_date->format('Y-m-d')
                || $acquisition->asset_account_code !== $disposal->asset_account_code
                || $entry === null || $entry->cooperative_id !== $disposal->cooperative_id || $entry->status !== 'posted'
                || $entry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                throw new InvalidArgumentException('The approved acquisition or linked disposal journal entry is no longer valid.');
            }

            $proceeds = $this->optionalCents($disposal->disposal_proceeds, 'disposal proceeds');
            $costs = $this->optionalCents($disposal->disposal_costs, 'disposal costs');
            $vat = $this->optionalCents($disposal->disposal_vat, 'disposal VAT');
            $proceedsEntryId = $disposal->proceeds_journal_entry_id;
            $costsEntryId = $disposal->disposal_costs_journal_entry_id;
            $mappingSetId = $disposal->disposal_account_mapping_set_id;
            if (($proceedsEntryId !== null && $proceedsEntryId === $disposal->disposal_journal_entry_id)
                || ($costsEntryId !== null && in_array($costsEntryId, [$disposal->disposal_journal_entry_id, $proceedsEntryId], true))) {
                throw new InvalidArgumentException('Disposal, sale and disposal-cost journal entries must be distinct.');
            }

            if ($proceeds === null) {
                if ($costs !== null || $vat !== null || $proceedsEntryId !== null || $costsEntryId !== null || $mappingSetId !== null) {
                    throw new InvalidArgumentException('Disposal financial terms are incomplete or inconsistent.');
                }
            } else {
                if ($costs === null || $vat === null || ! is_string($proceedsEntryId) || $proceedsEntryId === '') {
                    throw new InvalidArgumentException('Disposal proceeds require explicit costs, VAT and a linked posted sale entry.');
                }
                $proceedsEntry = JournalEntry::query()->whereKey($proceedsEntryId)->lockForUpdate()->first();
                if ($proceedsEntry === null || $proceedsEntry->cooperative_id !== $disposal->cooperative_id
                    || $proceedsEntry->status !== 'posted'
                    || $proceedsEntry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                    throw new InvalidArgumentException('The proceeds journal entry is no longer valid for this disposal.');
                }
                $this->assertJournalEntryAmount($proceedsEntry, $this->safeAdd($proceeds, $vat), 'Disposal proceeds and VAT');
                $costsEntry = null;
                if ($costs > 0) {
                    if (! is_string($costsEntryId) || $costsEntryId === '') {
                        throw new InvalidArgumentException('Non-zero disposal costs require a linked posted expense/payment journal entry.');
                    }
                    $costsEntry = JournalEntry::query()->whereKey($costsEntryId)->lockForUpdate()->first();
                    if ($costsEntry === null || $costsEntry->cooperative_id !== $disposal->cooperative_id
                        || $costsEntry->status !== 'posted'
                        || $costsEntry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')) {
                        throw new InvalidArgumentException('The disposal costs journal entry is no longer valid.');
                    }
                    $this->assertJournalEntryAmount($costsEntry, $costs, 'Disposal costs');
                } elseif ($costsEntryId !== null) {
                    throw new InvalidArgumentException('A disposal costs journal entry is not allowed when disposal costs are zero.');
                }
                $mapping = $this->approvedDisposalMapping($mappingSetId, $proceedsEntry->chart_version_id);
                $this->assertMappedFinancialJournalLines($entry, $proceedsEntry, $costsEntry, $mapping, $proceeds, $vat, $costs);
            }

            $alreadyDisposed = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $disposal->cooperative_id)
                ->where('asset_reference', $disposal->asset_reference)
                ->where('status', 'approved')
                ->where('id', '<>', $disposal->getKey())
                ->exists();
            if ($alreadyDisposed) {
                throw new InvalidArgumentException('An approved disposal already exists for this fixed asset.');
            }
            $gross = $this->cents($disposal->acquisition_cost, 'acquisition cost');
            if ($gross !== $this->cents((string) $acquisition->acquisition_cost, 'registered acquisition cost')) {
                throw new InvalidArgumentException('Disposal gross cost no longer matches the approved acquisition register.');
            }
            $depreciation = $this->cents($disposal->accumulated_depreciation, 'accumulated depreciation');
            $impairment = $this->cents($disposal->accumulated_impairment, 'accumulated impairment');
            if ($gross <= 0 || $depreciation > $gross || $impairment > $gross - $depreciation
                || $this->cents($disposal->net_book_value, 'net book value') !== $gross - $depreciation - $impairment
                || preg_match('/\\A[a-f0-9]{64}\\z/i', $disposal->evidence_sha256) !== 1
                || trim($disposal->evidence_reference) === '') {
                throw new InvalidArgumentException('The fixed-asset disposal amounts or evidence metadata are inconsistent.');
            }

            $this->assertRegisteredAccumulations(
                (string) $disposal->cooperative_id,
                $disposal->asset_reference,
                $disposal->disposal_date->format('Y-m-d'),
                $depreciation,
                $impairment,
                $disposal->accumulated_depreciation_account_code,
                $disposal->impairment_account_code,
            );

            $this->assertDisposalJournalLines(
                $entry,
                $disposal->asset_account_code,
                $disposal->accumulated_depreciation_account_code,
                $disposal->impairment_account_code,
                $gross,
                $depreciation,
                $impairment,
            );

            $disposal->forceFill([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
                'approval_evidence' => trim($approvalEvidence),
            ])->save();

            return $disposal->fresh();
        }, 3);
    }

    /**
     * @return list<array{code:string,label:string,amount:string,asset_reference:string,disposal_id:string}>
     */
    public function resolveApprovedForPeriod(string $cooperativeId, string $startsOn, string $endsOn): array
    {
        $start = $this->date($startsOn);
        $end = $this->date($endsOn);
        if ($start > $end) {
            throw new InvalidArgumentException('Fixed-asset disposal period is invalid.');
        }

        return AccountingFixedAssetDisposal::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('status', 'approved')
            ->whereBetween('disposal_date', [$start, $end])
            ->orderBy('disposal_date')
            ->orderBy('asset_reference')
            ->get()
            ->map(static fn (AccountingFixedAssetDisposal $row): array => [
                'code' => 'ASSET_DISPOSAL_'.$row->asset_reference,
                'label' => 'VNC immobilisation cédée - '.$row->asset_label,
                'amount' => (string) $row->net_book_value,
                'asset_reference' => $row->asset_reference,
                'disposal_id' => (string) $row->getKey(),
            ])->values()->all();
    }

    /**
     * The disposal snapshot must equal the approved sub-ledgers as at the
     * disposal date. Draft or future events are deliberately excluded.
     */
    private function assertRegisteredAccumulations(
        string $cooperativeId,
        string $assetReference,
        string $disposalDate,
        int $declaredDepreciation,
        int $declaredImpairment,
        string $depreciationAccountCode,
        string $impairmentAccountCode,
    ): void {
        // No approved movement may remain dated after disposal. Otherwise a
        // depreciation/impairment event could have been approved before the
        // disposal and survive as a post-disposal balance in the sub-ledger.
        $futureDepreciation = AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('period_end', '>', $disposalDate)
            ->lockForUpdate()
            ->first();
        if ($futureDepreciation !== null) {
            throw new InvalidArgumentException('An approved depreciation event exists after the proposed disposal date.');
        }

        $futureImpairment = AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('impairment_date', '>', $disposalDate)
            ->lockForUpdate()
            ->first();
        if ($futureImpairment !== null) {
            throw new InvalidArgumentException('An approved impairment event exists after the proposed disposal date.');
        }

        $depreciation = 0;
        $depreciationEvents = AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('period_end', '<=', $disposalDate)
            ->orderBy('period_end')
            ->lockForUpdate()
            ->get();

        foreach ($depreciationEvents as $event) {
            if ($event->accumulated_depreciation_account_code !== $depreciationAccountCode) {
                throw new InvalidArgumentException('Disposal accumulated depreciation account does not match the approved depreciation register.');
            }
            $depreciation = $this->safeAdd(
                $depreciation,
                $this->cents((string) $event->depreciation_amount, 'registered depreciation'),
            );
        }

        $impairment = 0;
        $impairmentEvents = AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('impairment_date', '<=', $disposalDate)
            ->orderBy('impairment_date')
            ->lockForUpdate()
            ->get();

        foreach ($impairmentEvents as $event) {
            if ($event->accumulated_impairment_account_code !== $impairmentAccountCode) {
                throw new InvalidArgumentException('Disposal impairment account does not match the approved impairment register.');
            }
            $impairment = $this->safeAdd(
                $impairment,
                $this->cents((string) $event->impairment_amount, 'registered impairment'),
            );
        }

        if ($declaredDepreciation !== $depreciation || $declaredImpairment !== $impairment) {
            throw new InvalidArgumentException('Disposal accumulated depreciation and impairment must exactly match approved registers as at the disposal date.');
        }
    }

    private function accountCode(mixed $value, string $field): string
    {
        if (! is_string($value) || preg_match('/\\A\\d{3,12}\\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('A valid %s code is required.', $field));
        }

        return $value;
    }

    private function approvedDisposalMapping(mixed $mappingSetId, mixed $chartVersionId): PcscFixedAssetDisposalAccountMappingSet
    {
        if (! is_string($mappingSetId) || $mappingSetId === '' || ! is_string($chartVersionId) || $chartVersionId === '') {
            throw new InvalidArgumentException('Financial disposal entries require an approved account mapping set for their chart version.');
        }

        return app(PcscFixedAssetDisposalAccountMappingRegistry::class)->getApproved($mappingSetId, $chartVersionId);
    }

    private function assertMappedFinancialJournalLines(
        JournalEntry $disposalEntry,
        JournalEntry $proceedsEntry,
        ?JournalEntry $costsEntry,
        PcscFixedAssetDisposalAccountMappingSet $mapping,
        int $proceeds,
        int $vat,
        int $costs,
    ): void {
        $chartVersionId = (string) $mapping->chart_version_id;
        if ((string) $disposalEntry->chart_version_id !== $chartVersionId
            || (string) $proceedsEntry->chart_version_id !== $chartVersionId
            || ($costsEntry !== null && (string) $costsEntry->chart_version_id !== $chartVersionId)) {
            throw new InvalidArgumentException('Disposal, sale and cost journals must use the chart version selected by the approved disposal account mapping.');
        }

        $this->assertAccountMovement(
            $proceedsEntry,
            (string) $mapping->receivable_account_code,
            $this->safeAdd($proceeds, $vat),
            0,
            'Disposal receivable',
        );
        $this->assertAccountMovement($proceedsEntry, (string) $mapping->disposal_revenue_account_code, 0, $proceeds, 'Disposal revenue');
        $this->assertAccountMovement($proceedsEntry, (string) $mapping->vat_payable_account_code, 0, $vat, 'Disposal VAT payable');

        if ($costs > 0) {
            if ($costsEntry === null) {
                throw new InvalidArgumentException('Non-zero disposal costs require a separate mapped expense and settlement journal.');
            }
            $this->assertAccountMovement($costsEntry, (string) $mapping->disposal_cost_expense_account_code, $costs, 0, 'Disposal cost expense');
            $this->assertAccountMovement($costsEntry, (string) $mapping->disposal_cost_settlement_account_code, 0, $costs, 'Disposal cost settlement');
        }
    }

    private function assertAccountMovement(
        JournalEntry $entry,
        string $accountCode,
        int $expectedDebit,
        int $expectedCredit,
        string $role,
    ): void {
        $debit = 0;
        $credit = 0;
        foreach (JournalLine::query()
            ->where('journal_entry_id', $entry->getKey())
            ->where('account_code', $accountCode)
            ->get(['debit', 'credit']) as $line) {
            $debit = $this->safeAdd($debit, $this->cents((string) $line->debit, $role.' debit'));
            $credit = $this->safeAdd($credit, $this->cents((string) $line->credit, $role.' credit'));
        }

        if ($debit !== $expectedDebit || $credit !== $expectedCredit) {
            throw new InvalidArgumentException(sprintf(
                '%s must post exactly %s debit and %s credit to account %s.',
                $role,
                $this->fromCents($expectedDebit),
                $this->fromCents($expectedCredit),
                $accountCode,
            ));
        }
    }

    /**
     * Retain the balanced-entry total check as a second line of defence after
     * the five account-role movements have been checked against an approved map.
     */
    private function assertJournalEntryAmount(
        JournalEntry $entry,
        int $expectedAmount,
        string $description,
    ): void {
        $debit = 0;
        $credit = 0;

        foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get(['debit', 'credit']) as $line) {
            $debit = $this->safeAdd($debit, $this->cents((string) $line->debit, $description.' debit'));
            $credit = $this->safeAdd($credit, $this->cents((string) $line->credit, $description.' credit'));
        }

        if ($expectedAmount <= 0 || $debit !== $expectedAmount || $credit !== $expectedAmount) {
            throw new InvalidArgumentException(sprintf(
                '%s journal entry must have matching debit and credit totals equal to %s.',
                $description,
                $this->fromCents($expectedAmount),
            ));
        }
    }

    private function assertDisposalJournalLines(
        JournalEntry $entry,
        string $assetAccountCode,
        string $depreciationAccountCode,
        string $impairmentAccountCode,
        int $grossCost,
        int $accumulatedDepreciation,
        int $accumulatedImpairment,
    ): void {
        if (! str_starts_with($assetAccountCode, '2') || ! str_starts_with($depreciationAccountCode, '28')
            || ! str_starts_with($impairmentAccountCode, '29')) {
            throw new InvalidArgumentException('PCSC fixed assets, accumulated depreciation and impairment must use class 2, 28 and 29 accounts respectively.');
        }

        $accounts = AccountingChartAccount::query()
            ->where('chart_version_id', $entry->chart_version_id)
            ->whereIn('code', [$assetAccountCode, $depreciationAccountCode, $impairmentAccountCode])
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->get()
            ->keyBy('code');

        foreach ([$assetAccountCode, $depreciationAccountCode, $impairmentAccountCode] as $code) {
            if (! $accounts->has($code) || ! $accounts[$code]->isEligibleForPosting()) {
                throw new InvalidArgumentException('All fixed-asset accounts must remain eligible for posting in the published journal chart.');
            }
        }

        $assetCredit = 0;
        $assetDebit = 0;
        $depreciationDebit = 0;
        $depreciationCredit = 0;
        $impairmentDebit = 0;
        $impairmentCredit = 0;
        foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get() as $line) {
            if ($line->account_code === $assetAccountCode) {
                $assetDebit = $this->safeAdd($assetDebit, $this->cents((string) $line->debit, 'asset journal debit'));
                $assetCredit = $this->safeAdd($assetCredit, $this->cents((string) $line->credit, 'asset journal credit'));
            }
            if ($line->account_code === $depreciationAccountCode) {
                $depreciationDebit = $this->safeAdd($depreciationDebit, $this->cents((string) $line->debit, 'depreciation journal debit'));
                $depreciationCredit = $this->safeAdd($depreciationCredit, $this->cents((string) $line->credit, 'depreciation journal credit'));
            }
            if ($line->account_code === $impairmentAccountCode) {
                $impairmentDebit = $this->safeAdd($impairmentDebit, $this->cents((string) $line->debit, 'impairment journal debit'));
                $impairmentCredit = $this->safeAdd($impairmentCredit, $this->cents((string) $line->credit, 'impairment journal credit'));
            }
        }

        if ($assetDebit !== 0 || $assetCredit !== $grossCost
            || $depreciationCredit !== 0 || $depreciationDebit !== $accumulatedDepreciation
            || $impairmentCredit !== 0 || $impairmentDebit !== $accumulatedImpairment) {
            throw new InvalidArgumentException('Disposal journal lines must credit the exact gross asset cost and debit the exact accumulated depreciation and impairment.');
        }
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

    private function cents(mixed $value, string $field): int
    {
        if (! is_string($value) || preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('%s must be a non-negative decimal string.', ucfirst($field)));
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function optionalCents(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->cents($value, $field);
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('Fixed-asset disposal journal totals exceed the supported integer range.');
        }

        return $left + $right;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
