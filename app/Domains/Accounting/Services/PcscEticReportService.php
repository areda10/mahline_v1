<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\AccountingPcscEticDisclosure;
use App\Domains\Accounting\Models\JournalEntry;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Read-only ETIC schedules backed by approved fixed-asset registers.
 *
 * This service intentionally reports coverage limitations: the current
 * sub-ledger has no certified opening-balance import or own-production/transfer
 * movements. B3 proceeds are only marked reconciled at aggregate journal-total
 * level until cooperative-approved account mappings and fee entries are checked.
 */
final class PcscEticReportService
{
    public function __construct(
        private readonly PcscEticTemplateRegistry $templates,
    ) {}

    /** @return array<string,mixed> */
    public function generate(string $cooperativeId, string $model, string $startsOn, string $endsOn): array
    {
        if (trim($cooperativeId) === '' || mb_strlen($cooperativeId) > 80) {
            throw new InvalidArgumentException('A valid cooperative identifier is required.');
        }
        $start = $this->date($startsOn);
        $end = $this->date($endsOn);
        if ($start > $end) {
            throw new InvalidArgumentException('The ETIC period start must not be after its end.');
        }

        $forms = [];
        foreach ($this->templates->forModel($model) as $template) {
            $forms[$template['code']] = [
                'template' => $template,
                'status' => 'manual_disclosure_required',
                'data' => null,
                'limitations' => ['No validated source extractor or approved disclosure record is available for this form.'],
            ];
        }

        $acquisitions = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereDate('acquisition_date', '<=', $endsOn)->orderBy('acquisition_date')->get();
        $depreciations = AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereDate('period_end', '<=', $endsOn)->orderBy('period_end')->get();
        $impairments = AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereDate('impairment_date', '<=', $endsOn)->orderBy('impairment_date')->get();
        $disposals = AccountingFixedAssetDisposal::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereDate('disposal_date', '<=', $endsOn)->orderBy('disposal_date')->get();

        $proceedsEntries = JournalEntry::query()
            ->with('lines')
            ->where('cooperative_id', $cooperativeId)
            ->whereIn('id', $disposals->pluck('proceeds_journal_entry_id')->merge($disposals->pluck('disposal_costs_journal_entry_id'))->filter()->unique())
            ->get()
            ->keyBy(fn (JournalEntry $entry): string => (string) $entry->getKey());

        $schedules = $this->fixedAssetSchedules(
            $acquisitions->map(fn ($row): array => [
                'reference' => $row->asset_reference,
                'label' => $row->asset_label,
                'date' => $row->acquisition_date->format('Y-m-d'),
                'amount' => (string) $row->acquisition_cost,
                'account_code' => $row->asset_account_code,
            ])->all(),
            $depreciations->map(fn ($row): array => [
                'reference' => $row->asset_reference,
                'date' => $row->period_end->format('Y-m-d'),
                'amount' => (string) $row->depreciation_amount,
                'account_code' => $row->accumulated_depreciation_account_code,
            ])->all(),
            $impairments->map(fn ($row): array => [
                'reference' => $row->asset_reference,
                'date' => $row->impairment_date->format('Y-m-d'),
                'amount' => (string) $row->impairment_amount,
                'account_code' => $row->accumulated_impairment_account_code,
            ])->all(),
            $disposals->map(fn ($row): array => [
                'reference' => $row->asset_reference,
                'date' => $row->disposal_date->format('Y-m-d'),
                'gross' => (string) $row->acquisition_cost,
                'depreciation' => (string) $row->accumulated_depreciation,
                'impairment' => (string) $row->accumulated_impairment,
                'net_book_value' => (string) $row->net_book_value,
                'disposal_proceeds' => $row->disposal_proceeds === null ? null : (string) $row->disposal_proceeds,
                'disposal_costs' => $row->disposal_costs === null ? null : (string) $row->disposal_costs,
                'disposal_vat' => $row->disposal_vat === null ? null : (string) $row->disposal_vat,
                'proceeds_journal_entry_id' => $row->proceeds_journal_entry_id,
                'disposal_costs_journal_entry_id' => $row->disposal_costs_journal_entry_id,
                'proceeds_entry' => ($entry = $proceedsEntries->get((string) $row->proceeds_journal_entry_id)) === null ? null : [
                    'status' => $entry->status,
                    'date' => $entry->accounting_date->format('Y-m-d'),
                    'currency' => $entry->currency,
                    'total_debit' => (string) $entry->total_debit,
                    'total_credit' => (string) $entry->total_credit,
                    'lines' => $entry->lines->map(fn ($line): array => [
                        'debit' => (string) $line->debit,
                        'credit' => (string) $line->credit,
                        'account_code' => $line->account_code,
                    ])->all(),
                ],
                'costs_entry' => ($costEntry = $proceedsEntries->get((string) $row->disposal_costs_journal_entry_id)) === null ? null : [
                    'status' => $costEntry->status,
                    'date' => $costEntry->accounting_date->format('Y-m-d'),
                    'currency' => $costEntry->currency,
                    'total_debit' => (string) $costEntry->total_debit,
                    'total_credit' => (string) $costEntry->total_credit,
                    'lines' => $costEntry->lines->map(fn ($line): array => [
                        'debit' => (string) $line->debit,
                        'credit' => (string) $line->credit,
                        'account_code' => $line->account_code,
                    ])->all(),
                ],
            ])->all(),
            $startsOn,
            $endsOn,
        );

        if ($model === 'normal') {
            $this->applySchedule($forms, 'B2', $schedules['b2']);
            $this->applySchedule($forms, 'B2.Bis', $schedules['b2bis']);
            $this->applySchedule($forms, 'B3', $schedules['b3']);
        } else {
            $this->applySchedule($forms, 'S1', $schedules['b2']);
            $this->applySchedule($forms, 'S1.Bis', $schedules['b2bis']);
            $this->applySchedule($forms, 'S2', $schedules['b3']);
        }

        $approvedDisclosures = AccountingPcscEticDisclosure::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('accounting_model', $model)
            ->whereDate('period_start', $startsOn)
            ->whereDate('period_end', $endsOn)
            ->where('status', 'approved')
            ->orderByDesc('revision')
            ->get()
            ->unique('form_code')
            ->keyBy('form_code');

        foreach ($forms as $code => &$form) {
            if (in_array($code, ['B2', 'B2.Bis', 'B3', 'S1', 'S1.Bis', 'S2'], true)) {
                continue;
            }
            $disclosure = $approvedDisclosures->get($code);
            if ($disclosure !== null) {
                $form['status'] = 'approved';
                $form['data'] = $disclosure->payload;
                $form['evidence'] = [
                    'reference' => $disclosure->evidence_reference,
                    'sha256' => $disclosure->evidence_sha256,
                    'source_references' => $disclosure->source_references,
                    'revision' => $disclosure->revision,
                    'approved_at' => $disclosure->approved_at?->toISOString(),
                    'approved_by' => $disclosure->approved_by,
                ];
                $form['limitations'] = [];
            }
        }
        unset($form);

        return [
            'cooperative_id' => $cooperativeId,
            'model' => $model,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => 'MAD',
            'forms' => $forms,
            'overall_status' => collect($forms)->every(fn (array $form): bool => in_array($form['status'], ['complete', 'approved'], true))
                ? 'complete' : 'incomplete',
            'read_only' => true,
            'posting_performed' => false,
            'source' => 'approved_fixed_asset_subledgers_and_manual_disclosures',
        ];
    }

    /**
     * Pure schedule builder exposed for deterministic unit testing.
     *
     * @param  list<array{reference:string,label:string,date:string,amount:string,account_code:string}>  $acquisitions
     * @param  list<array{reference:string,date:string,amount:string,account_code:string}>  $depreciations
     * @param  list<array{reference:string,date:string,amount:string,account_code:string}>  $impairments
     * @param  list<array{reference:string,date:string,gross:string,depreciation:string,impairment:string,net_book_value:string}>  $disposals
     * @return array<string,mixed>
     */
    public function fixedAssetSchedules(
        array $acquisitions,
        array $depreciations,
        array $impairments,
        array $disposals,
        string $startsOn,
        string $endsOn,
    ): array {
        $this->date($startsOn);
        $this->date($endsOn);
        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException('The ETIC period start must not be after its end.');
        }

        $assets = [];
        foreach ($acquisitions as $row) {
            $this->assertDateAndAmount($row['date'] ?? null, $row['amount'] ?? null);
            if ($row['date'] > $endsOn) {
                continue;
            }
            $reference = $row['reference'];
            if (isset($assets[$reference])) {
                throw new InvalidArgumentException('Duplicate approved fixed-asset acquisition reference in ETIC source data.');
            }
            $this->date($row['date']);
            $assets[$reference] = $row;
        }

        $depreciationRows = [];
        foreach ($depreciations as $row) {
            $this->assertDateAndAmount($row['date'] ?? null, $row['amount'] ?? null);
            if ($row['date'] > $endsOn) {
                continue;
            }
            if (! isset($assets[$row['reference']])) {
                throw new InvalidArgumentException('ETIC depreciation references an unknown approved asset acquisition.');
            }
            if ($row['date'] < $assets[$row['reference']]['date']) {
                throw new InvalidArgumentException('ETIC depreciation cannot precede the approved asset acquisition date.');
            }
            $depreciationRows[] = $row;
        }
        $impairmentRows = [];
        foreach ($impairments as $row) {
            $this->assertDateAndAmount($row['date'] ?? null, $row['amount'] ?? null);
            if ($row['date'] > $endsOn) {
                continue;
            }
            if (! isset($assets[$row['reference']])) {
                throw new InvalidArgumentException('ETIC impairment references an unknown approved asset acquisition.');
            }
            if ($row['date'] < $assets[$row['reference']]['date']) {
                throw new InvalidArgumentException('ETIC impairment cannot precede the approved asset acquisition date.');
            }
            $impairmentRows[] = $row;
        }

        $disposalByReference = [];
        foreach ($disposals as $row) {
            $this->assertDateAndAmount($row['date'] ?? null, $row['gross'] ?? null);
            $this->assertDateAndAmount($row['date'], $row['depreciation']);
            $this->assertDateAndAmount($row['date'], $row['impairment']);
            $this->assertDateAndAmount($row['date'], $row['net_book_value']);
            if ($row['date'] > $endsOn) {
                continue;
            }
            if (! isset($assets[$row['reference']]) || isset($disposalByReference[$row['reference']])) {
                throw new InvalidArgumentException('ETIC disposal must reference one unique approved asset acquisition.');
            }
            $gross = $this->cents($row['gross']);
            $depreciation = $this->cents($row['depreciation']);
            $impairment = $this->cents($row['impairment']);
            if ($gross !== $this->cents($assets[$row['reference']]['amount'])
                || $depreciation + $impairment > $gross
                || $this->cents($row['net_book_value']) !== $gross - $depreciation - $impairment) {
                throw new InvalidArgumentException('ETIC disposal snapshot does not reconcile to the asset acquisition cost and accumulated adjustments.');
            }
            if ($row['date'] < $assets[$row['reference']]['date']) {
                throw new InvalidArgumentException('ETIC disposal cannot precede the approved asset acquisition date.');
            }
            $registeredDepreciation = 0;
            foreach ($depreciationRows as $event) {
                if ($event['reference'] === $row['reference'] && $event['date'] > $row['date']) {
                    throw new InvalidArgumentException('ETIC depreciation cannot occur after an approved disposal.');
                }
                if ($event['reference'] === $row['reference'] && $event['date'] <= $row['date']) {
                    $registeredDepreciation = $this->add($registeredDepreciation, $this->cents($event['amount']));
                }
            }
            $registeredImpairment = 0;
            foreach ($impairmentRows as $event) {
                if ($event['reference'] === $row['reference'] && $event['date'] > $row['date']) {
                    throw new InvalidArgumentException('ETIC impairment cannot occur after an approved disposal.');
                }
                if ($event['reference'] === $row['reference'] && $event['date'] <= $row['date']) {
                    $registeredImpairment = $this->add($registeredImpairment, $this->cents($event['amount']));
                }
            }
            if ($registeredDepreciation !== $depreciation || $registeredImpairment !== $impairment) {
                throw new InvalidArgumentException('ETIC disposal snapshot does not reconcile to approved depreciation and impairment events.');
            }
            $disposalByReference[$row['reference']] = $row;
        }

        $grossOpening = $grossIncreases = $grossDecreases = $grossClosing = 0;
        $assetRows = [];
        foreach ($assets as $reference => $asset) {
            $gross = $this->cents($asset['amount']);
            $disposed = $disposalByReference[$reference] ?? null;
            if ($asset['date'] < $startsOn) {
                $grossOpening = $this->add($grossOpening, $gross);
            }
            if ($asset['date'] >= $startsOn && $asset['date'] <= $endsOn) {
                $grossIncreases = $this->add($grossIncreases, $gross);
            }
            if ($disposed !== null && $disposed['date'] < $startsOn) {
                $grossOpening -= $gross;
            }
            if ($disposed !== null && $disposed['date'] >= $startsOn && $disposed['date'] <= $endsOn) {
                $grossDecreases = $this->add($grossDecreases, $gross);
            }
            if ($asset['date'] <= $endsOn && ($disposed === null || $disposed['date'] > $endsOn)) {
                $grossClosing = $this->add($grossClosing, $gross);
            }
            $assetRows[] = [
                'reference' => $reference,
                'label' => $asset['label'],
                'account_code' => $asset['account_code'],
                'acquisition_date' => $asset['date'],
                'gross_cost' => $this->money($gross),
                'disposal_date' => $disposed['date'] ?? null,
            ];
        }

        $depOpening = $depAllocations = $depDecreases = $depClosing = 0;
        foreach ($depreciationRows as $row) {
            $amount = $this->cents($row['amount']);
            if ($row['date'] < $startsOn) {
                $depOpening = $this->add($depOpening, $amount);
            }
            if ($row['date'] >= $startsOn && $row['date'] <= $endsOn) {
                $depAllocations = $this->add($depAllocations, $amount);
            }
            $depClosing = $this->add($depClosing, $amount);
        }
        foreach ($disposalByReference as $row) {
            if ($row['date'] < $startsOn) {
                $depOpening -= $this->cents($row['depreciation']);
            }
            if ($row['date'] >= $startsOn && $row['date'] <= $endsOn) {
                $depDecreases = $this->add($depDecreases, $this->cents($row['depreciation']));
            }
            if ($row['date'] <= $endsOn) {
                $depClosing -= $this->cents($row['depreciation']);
            }
        }

        $b2Limitations = [
            'Opening balances are reconstructed from approved acquisition and disposal records only.',
            'Own-production, transfers, revaluations, non-cash additions and unregistered opening assets are not represented.',
            'A full general-ledger reconciliation is required before statutory filing.',
        ];
        $b2bisLimitations = [
            'Only approved depreciation events in the fixed-asset register are included.',
            'The sub-ledger does not currently record depreciation reversals, changes of method or full statutory asset classes.',
            'Accumulated impairment is excluded from the depreciation table and must be disclosed separately where applicable.',
        ];

        $periodDisposals = array_values(array_filter(
            $disposalByReference,
            fn (array $row): bool => $row['date'] >= $startsOn && $row['date'] <= $endsOn,
        ));
        $b3TermsComplete = $periodDisposals !== [] && collect($periodDisposals)->every(
            fn (array $row): bool => ($row['disposal_proceeds'] ?? null) !== null
                && ($row['disposal_costs'] ?? null) !== null
                && ($row['disposal_vat'] ?? null) !== null
                && is_string($row['proceeds_journal_entry_id'] ?? null)
                && $row['proceeds_journal_entry_id'] !== '',
        );
        $b3JournalTotalsReconciled = $periodDisposals !== [] && collect($periodDisposals)->every(
            fn (array $row): bool => ($this->reconcileProceedsEntry($row)['status'] ?? null) === 'totals_reconciled_account_mapping_pending'
                && in_array($this->reconcileDisposalCostsEntry($row)['status'] ?? null, ['not_applicable', 'totals_reconciled_account_mapping_pending'], true),
        );

        return [
            'b2' => [
                'status' => 'incomplete',
                'data' => [
                    'opening_gross' => $this->money($grossOpening),
                    'increases' => $this->money($grossIncreases),
                    'decreases' => $this->money($grossDecreases),
                    'closing_gross' => $this->money($grossClosing),
                    'assets' => $assetRows,
                ],
                'limitations' => $b2Limitations,
            ],
            'b2bis' => [
                'status' => 'incomplete',
                'data' => [
                    'opening_accumulated_depreciation' => $this->money($depOpening),
                    'period_allocations' => $this->money($depAllocations),
                    'decreases_on_disposal' => $this->money($depDecreases),
                    'closing_accumulated_depreciation' => $this->money($depClosing),
                ],
                'limitations' => $b2bisLimitations,
            ],
            'b3' => [
                'status' => ! $b3TermsComplete ? 'incomplete' : (! $b3JournalTotalsReconciled ? 'reconciliation_failed' : 'pending_reconciliation'),
                'data' => [
                    'disposals' => array_values(array_map(fn (array $row): array => [
                        'reference' => $row['reference'],
                        'disposal_date' => $row['date'],
                        'gross_cost' => $this->money($this->cents($row['gross'])),
                        'accumulated_depreciation' => $this->money($this->cents($row['depreciation'])),
                        'accumulated_impairment' => $this->money($this->cents($row['impairment'])),
                        'net_book_value' => $this->money($this->cents($row['net_book_value'])),
                        'disposal_proceeds' => ($row['disposal_proceeds'] ?? null) === null ? null : $this->money($this->cents((string) $row['disposal_proceeds'])),
                        'disposal_costs' => ($row['disposal_costs'] ?? null) === null ? null : $this->money($this->cents((string) $row['disposal_costs'])),
                        'disposal_vat' => ($row['disposal_vat'] ?? null) === null ? null : $this->money($this->cents((string) $row['disposal_vat'])),
                        'proceeds_journal_entry_id' => $row['proceeds_journal_entry_id'] ?? null,
                        'disposal_costs_journal_entry_id' => $row['disposal_costs_journal_entry_id'] ?? null,
                        'proceeds_entry_reconciliation' => $this->reconcileProceedsEntry($row),
                        'costs_entry_reconciliation' => $this->reconcileDisposalCostsEntry($row),
                        'net_disposal_proceeds_before_tax' => ($row['disposal_proceeds'] ?? null) === null || ($row['disposal_costs'] ?? null) === null
                            ? null
                            : $this->money($this->cents((string) $row['disposal_proceeds']) - $this->cents((string) $row['disposal_costs'])),
                        'capital_gain_or_loss' => ! $b3TermsComplete
                            ? null
                            : $this->money($this->cents((string) $row['disposal_proceeds']) - $this->cents((string) $row['disposal_costs']) - $this->cents($row['net_book_value'])),
                    ], $periodDisposals)),
                ],
                'limitations' => array_values(array_filter([
                    $b3TermsComplete ? null : 'Each disposal requires an explicit price excluding VAT, disposal costs, VAT amount and linked posted proceeds entry.',
                    $b3TermsComplete && ! $b3JournalTotalsReconciled ? 'At least one linked sale or disposal-cost entry is missing, out of scope, unbalanced or does not reconcile to its declared amount.' : null,
                    'VAT is reported separately and is not included in the capital gain or loss calculation.',
                    'The gain or loss is calculated as proceeds excluding VAT less disposal costs less net book value.',
                    'Revenue, VAT, expense and payment account classification still require cooperative-approved PCSC mappings and line-level reconciliation.',
                ])),
            ],
        ];
    }

    /**
     * Reconcile a separately posted expense/payment entry for disposal fees.
     *
     * @param  array<string,mixed>  $disposal
     * @return array<string,mixed>
     */
    private function reconcileDisposalCostsEntry(array $disposal): array
    {
        $costs = $this->cents((string) ($disposal['disposal_costs'] ?? '0.00'));
        if ($costs === 0) {
            if (is_string($disposal['disposal_costs_journal_entry_id'] ?? null)
                && $disposal['disposal_costs_journal_entry_id'] !== '') {
                return ['status' => 'mismatch', 'checks' => ['unexpected_costs_entry_for_zero_costs']];
            }

            return ['status' => 'not_applicable', 'checks' => ['zero_disposal_costs']];
        }

        $entry = $disposal['costs_entry'] ?? null;
        if (! is_array($entry)) {
            return ['status' => 'missing_or_unavailable', 'checks' => ['posted_costs_entry_required']];
        }
        if (($entry['status'] ?? null) !== 'posted'
            || ($entry['date'] ?? null) !== $disposal['date']
            || ($entry['currency'] ?? null) !== 'MAD'
            || ! is_array($entry['lines'] ?? null)
            || $entry['lines'] === []) {
            return ['status' => 'mismatch', 'checks' => ['posted_scope_date_currency_and_lines']];
        }

        $debit = 0;
        $credit = 0;
        foreach ($entry['lines'] as $line) {
            if (! is_array($line) || ! is_string($line['debit'] ?? null) || ! is_string($line['credit'] ?? null)) {
                return ['status' => 'mismatch', 'checks' => ['journal_line_amounts']];
            }
            $lineDebit = $this->cents($line['debit']);
            $lineCredit = $this->cents($line['credit']);
            if (($lineDebit > 0 && $lineCredit > 0) || ($lineDebit === 0 && $lineCredit === 0)) {
                return ['status' => 'mismatch', 'checks' => ['one_sided_nonzero_journal_lines']];
            }
            $debit = $this->add($debit, $lineDebit);
            $credit = $this->add($credit, $lineCredit);
        }

        $headerDebit = $this->cents((string) ($entry['total_debit'] ?? ''));
        $headerCredit = $this->cents((string) ($entry['total_credit'] ?? ''));
        if ($debit !== $headerDebit || $credit !== $headerCredit
            || $debit !== $credit || $debit !== $costs) {
            return [
                'status' => 'mismatch',
                'checks' => ['journal_lines_equal_header_totals', 'entry_balanced', 'debit_equals_disposal_costs'],
                'journal_debit' => $this->money($debit),
                'journal_credit' => $this->money($credit),
                'expected_disposal_costs' => $this->money($costs),
            ];
        }

        return [
            'status' => 'totals_reconciled_account_mapping_pending',
            'checks' => ['journal_lines_equal_header_totals', 'entry_balanced', 'debit_equals_disposal_costs'],
            'journal_debit' => $this->money($debit),
            'journal_credit' => $this->money($credit),
            'expected_disposal_costs' => $this->money($costs),
            'limitations' => [
                'Expense and payment accounts are not yet checked against cooperative-approved PCSC mappings.',
            ],
        ];
    }

    /**
     * Reconcile the linked sale entry's posted totals against declared proceeds
     * and VAT. This deliberately does not certify account classification or
     * disposal-cost postings; those require explicit cooperative PCSC mappings.
     *
     * @param  array<string,mixed>  $disposal
     * @return array<string,mixed>
     */
    private function reconcileProceedsEntry(array $disposal): array
    {
        $entry = $disposal['proceeds_entry'] ?? null;
        if (! is_array($entry)) {
            return ['status' => 'missing_or_unavailable', 'checks' => []];
        }

        $expected = $this->add(
            $this->cents((string) ($disposal['disposal_proceeds'] ?? '0.00')),
            $this->cents((string) ($disposal['disposal_vat'] ?? '0.00')),
        );
        if (($entry['status'] ?? null) !== 'posted'
            || ($entry['date'] ?? null) !== $disposal['date']
            || ($entry['currency'] ?? null) !== 'MAD'
            || ! is_array($entry['lines'] ?? null)
            || $entry['lines'] === []) {
            return ['status' => 'mismatch', 'checks' => ['posted_scope_date_currency_and_lines']];
        }

        $debit = 0;
        $credit = 0;
        foreach ($entry['lines'] as $line) {
            if (! is_array($line) || ! is_string($line['debit'] ?? null) || ! is_string($line['credit'] ?? null)) {
                return ['status' => 'mismatch', 'checks' => ['journal_line_amounts']];
            }
            $lineDebit = $this->cents($line['debit']);
            $lineCredit = $this->cents($line['credit']);
            if (($lineDebit > 0 && $lineCredit > 0) || ($lineDebit === 0 && $lineCredit === 0)) {
                return ['status' => 'mismatch', 'checks' => ['one_sided_nonzero_journal_lines']];
            }
            $debit = $this->add($debit, $lineDebit);
            $credit = $this->add($credit, $lineCredit);
        }

        $headerDebit = $this->cents((string) ($entry['total_debit'] ?? ''));
        $headerCredit = $this->cents((string) ($entry['total_credit'] ?? ''));
        if ($debit !== $headerDebit || $credit !== $headerCredit
            || $debit !== $credit || $debit !== $expected) {
            return [
                'status' => 'mismatch',
                'checks' => ['journal_lines_equal_header_totals', 'entry_balanced', 'debit_equals_proceeds_plus_vat'],
                'journal_debit' => $this->money($debit),
                'journal_credit' => $this->money($credit),
                'expected_receivable_or_cash' => $this->money($expected),
            ];
        }

        return [
            'status' => 'totals_reconciled_account_mapping_pending',
            'checks' => ['journal_lines_equal_header_totals', 'entry_balanced', 'debit_equals_proceeds_plus_vat'],
            'journal_debit' => $this->money($debit),
            'journal_credit' => $this->money($credit),
            'expected_receivable_or_cash' => $this->money($expected),
            'limitations' => [
                'Revenue and VAT account codes are not yet checked against cooperative-approved PCSC mappings.',
                'Disposal costs are not yet linked to and reconciled with their posted expense/payment entry.',
            ],
        ];
    }

    /** @param array<string,array<string,mixed>> $forms @param array<string,mixed> $schedule */
    private function applySchedule(array &$forms, string $code, array $schedule): void
    {
        $forms[$code]['status'] = $schedule['status'];
        $forms[$code]['data'] = $schedule['data'];
        $forms[$code]['limitations'] = $schedule['limitations'];
    }

    /** @param array<string,mixed> $source */
    private function simplifiedForm(array $source, string $code): array
    {
        $source['template']['code'] = $code;
        $source['template']['normal_equivalent'] = match ($code) {
            'S1' => 'B2', 'S1.Bis' => 'B2.Bis', 'S2' => 'B3', default => null,
        };

        return $source;
    }

    private function assertDateAndAmount(mixed $date, mixed $amount): void
    {
        if (! is_string($date) || ! is_string($amount)) {
            throw new InvalidArgumentException('ETIC source rows require string dates and decimal amounts.');
        }
        $this->date($date);
        $this->cents($amount);
    }

    private function date(string $value): string
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('ETIC dates must use valid YYYY-MM-DD values.');
        }

        return $value;
    }

    private function cents(string $amount): int
    {
        if (preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $amount) !== 1) {
            throw new InvalidArgumentException('ETIC amounts must be non-negative decimals with at most two decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function add(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('ETIC aggregate exceeds the supported numeric range.');
        }

        return $left + $right;
    }

    private function money(int $amount): string
    {
        if ($amount < 0) {
            return '-'.$this->money(-$amount);
        }

        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
