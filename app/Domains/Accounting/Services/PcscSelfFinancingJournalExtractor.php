<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Extracts the journal-backed PCSC CAF components from posted entries.
 *
 * Net result must come from the validated CPC and disposed net book value
 * must come from the fixed-asset disposal register; neither is inferred here.
 */
final class PcscSelfFinancingJournalExtractor
{
    private const COMPONENTS = [
        'DISPOSAL_PROCEEDS',
        'ELIGIBLE_DOTATIONS',
        'ELIGIBLE_REVERSALS',
        'INVESTMENT_SUBSIDY_REVERSALS',
        'DISTRIBUTIONS_AND_WITHDRAWALS',
    ];

    private const MAX_AMOUNT_CENTS = 999_999_999_999_999;

    /**
     * @param  list<array{account_code:string,operation_category_code:string,component_code:string,amount_side:string,label:string}>  $mappings
     * @return array{components:array<string,list<array{code:string,label:string,amount:string}>>,totals:array<string,string>,details:list<array<string,mixed>>,mapping_version:string,chart_version_id:string}
     */
    public function extract(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $currency,
        string $chartVersionId,
        string $mappingVersion,
        array $mappings,
    ): array {
        $this->assertScope($cooperativeId, $startsOn, $endsOn, $currency, $chartVersionId, $mappingVersion);
        $mappingByKey = $this->normalizeMappings($mappings);

        $entries = DB::table('accounting_journal_entries')
            ->where('cooperative_id', $cooperativeId)
            ->whereBetween('accounting_date', [$startsOn, $endsOn])
            ->where('currency', $currency)
            ->where('status', 'posted');

        if ((clone $entries)->whereNull('chart_version_id')->exists()) {
            throw new InvalidArgumentException('CAF extraction cannot include posted journal entries without a chart version.');
        }

        $chartIds = (clone $entries)->distinct()->pluck('chart_version_id')
            ->map(static fn ($id): string => (string) $id)->all();
        if (count($chartIds) > 1 || ($chartIds !== [] && $chartIds[0] !== $chartVersionId)) {
            throw new InvalidArgumentException('CAF extraction cannot mix chart versions or use a mapping for another chart.');
        }

        $entryIds = array_fill_keys(
            (clone $entries)->pluck('id')->map(static fn ($id): string => (string) $id)->all(),
            true,
        );
        $reversals = (clone $entries)->whereNotNull('reversal_of_entry_id')
            ->get(['id', 'reversal_of_entry_id']);
        $excludedEntryIds = [];
        foreach ($reversals as $reversal) {
            $originalId = (string) $reversal->reversal_of_entry_id;
            if (! isset($entryIds[$originalId])) {
                throw new InvalidArgumentException(
                    'A reversal of an entry outside the reporting period requires explicit PCSC CAF reclassification.',
                );
            }
            $excludedEntryIds[$originalId] = true;
            $excludedEntryIds[(string) $reversal->id] = true;
        }

        $components = [];
        $totals = [];
        foreach (self::COMPONENTS as $component) {
            $components[$component] = [];
            $totals[$component] = '0.00';
        }

        if ($mappingByKey === [] || $chartIds === []) {
            return [
                'components' => $components,
                'totals' => $totals,
                'details' => [],
                'mapping_version' => $mappingVersion,
                'chart_version_id' => $chartVersionId,
            ];
        }

        $accountCodes = array_values(array_unique(array_column(array_values($mappingByKey), 'account_code')));
        $operationCodes = array_values(array_unique(array_column(array_values($mappingByKey), 'operation_category_code')));

        $rows = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.cooperative_id', $cooperativeId)
            ->whereBetween('e.accounting_date', [$startsOn, $endsOn])
            ->where('e.currency', $currency)
            ->where('e.status', 'posted')
            ->where('e.chart_version_id', $chartVersionId)
            ->whereIn('l.account_code', $accountCodes)
            ->whereIn('l.operation_category_code', $operationCodes)
            ->when($excludedEntryIds !== [], static fn ($query) => $query->whereNotIn('e.id', array_keys($excludedEntryIds)))
            ->orderBy('e.accounting_date')
            ->orderBy('e.entry_number')
            ->orderBy('l.line_number')
            ->get([
                'l.id as journal_line_id',
                'l.account_code',
                'l.operation_category_code',
                'l.debit',
                'l.credit',
                'l.description as line_description',
                'e.id as journal_entry_id',
                'e.accounting_date',
                'e.journal_code',
                'e.entry_number',
                'e.description as entry_description',
                'e.reversal_of_entry_id',
            ]);

        $grouped = [];
        $definitions = [];
        $details = [];

        foreach ($rows as $row) {
            $key = (string) $row->account_code.'|'.(string) $row->operation_category_code;
            $mapping = $mappingByKey[$key] ?? null;
            if ($mapping === null) {
                continue;
            }

            $debit = $this->toCents($row->debit);
            $credit = $this->toCents($row->credit);
            if ($debit > 0 && $credit > 0) {
                throw new InvalidArgumentException('A CAF-mapped journal line cannot contain both debit and credit amounts.');
            }
            $signed = $mapping['amount_side'] === 'debit'
                ? $this->safeSubtract($debit, $credit)
                : $this->safeSubtract($credit, $debit);

            if ($signed === 0) {
                continue;
            }
            if ($signed < 0) {
                throw new InvalidArgumentException(
                    'A CAF-mapped journal movement is on the opposite side; classify it with an explicit component mapping instead.',
                );
            }

            $component = $mapping['component_code'];
            $label = $mapping['label'];
            if (isset($definitions[$component]) && $definitions[$component] !== $label) {
                throw new InvalidArgumentException('A CAF component must have one consistent label in the approved mapping.');
            }
            $definitions[$component] = $label;
            $grouped[$component] ??= 0;
            $grouped[$component] = $this->safeAdd($grouped[$component], $signed);

            $details[] = [
                'component_code' => $component,
                'label' => $label,
                'amount' => $this->fromCents($signed),
                'account_code' => (string) $row->account_code,
                'operation_category_code' => (string) $row->operation_category_code,
                'journal_entry_id' => (string) $row->journal_entry_id,
                'journal_line_id' => (string) $row->journal_line_id,
                'accounting_date' => (string) $row->accounting_date,
                'journal_code' => (string) $row->journal_code,
                'entry_number' => (string) $row->entry_number,
                'reversal_of_entry_id' => $row->reversal_of_entry_id === null ? null : (string) $row->reversal_of_entry_id,
                'description' => $row->line_description ?? $row->entry_description,
            ];
        }

        foreach ($grouped as $component => $amountCents) {
            $components[$component][] = [
                'code' => $component,
                'label' => $definitions[$component],
                'amount' => $this->fromCents($amountCents),
            ];
            $totals[$component] = $this->fromCents($amountCents);
        }

        return [
            'components' => $components,
            'totals' => $totals,
            'details' => $details,
            'mapping_version' => $mappingVersion,
            'chart_version_id' => $chartVersionId,
        ];
    }

    private function assertScope(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $currency,
        string $chartVersionId,
        string $mappingVersion,
    ): void {
        if (trim($cooperativeId) === '' || trim($chartVersionId) === '' || trim($mappingVersion) === ''
            || preg_match('/\A[A-Z]{3}\z/', $currency) !== 1) {
            throw new InvalidArgumentException('A cooperative, chart, mapping version and ISO currency are required for CAF extraction.');
        }
        foreach ([$startsOn, $endsOn] as $value) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                throw new InvalidArgumentException('CAF extraction dates must be valid YYYY-MM-DD dates.');
            }
        }
        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException('CAF extraction start date must not be after its end date.');
        }
    }

    /**
     * @param  list<array{account_code:string,operation_category_code:string,component_code:string,amount_side:string,label:string}>  $mappings
     * @return array<string,array{account_code:string,operation_category_code:string,component_code:string,amount_side:string,label:string}>
     */
    private function normalizeMappings(array $mappings): array
    {
        if (! array_is_list($mappings) || $mappings === []) {
            throw new InvalidArgumentException('CAF extraction mappings must be a non-empty list.');
        }
        $normalized = [];
        $definitions = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['operation_category_code'], $mapping['component_code'], $mapping['amount_side'], $mapping['label'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['operation_category_code'])
                || ! is_string($mapping['component_code'])
                || ! is_string($mapping['amount_side'])
                || ! is_string($mapping['label'])
                || preg_match('/\A\d{3,12}\z/', $mapping['account_code']) !== 1
                || ! in_array($mapping['account_code'][0], ['1', '2', '6', '7'], true)
                || preg_match('/\A[A-Z0-9]\z/', $mapping['operation_category_code']) !== 1
                || ! in_array($mapping['component_code'], self::COMPONENTS, true)
                || ! in_array($mapping['amount_side'], ['debit', 'credit'], true)
                || trim($mapping['label']) === ''
                || mb_strlen($mapping['label']) > 160) {
                throw new InvalidArgumentException('CAF extraction received an invalid approved mapping.');
            }
            $key = $mapping['account_code'].'|'.$mapping['operation_category_code'];
            if (isset($normalized[$key])) {
                throw new InvalidArgumentException('CAF extraction received duplicate account and operation mappings.');
            }
            $component = $mapping['component_code'];
            $label = trim($mapping['label']);
            if (isset($definitions[$component]) && $definitions[$component] !== $label) {
                throw new InvalidArgumentException('A CAF component must have one consistent label in the approved mapping.');
            }
            $definitions[$component] = $label;
            $normalized[$key] = [...$mapping, 'label' => $label];
        }

        return $normalized;
    }

    private function toCents(mixed $value): int
    {
        $value = (string) $value;
        if (preg_match('/\A(\d{1,13})(?:\.(\d{1,2}))?\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('A journal line contains an invalid decimal amount for CAF extraction.');
        }
        $cents = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '0', 2, '0');
        if ($cents > self::MAX_AMOUNT_CENTS) {
            throw new InvalidArgumentException('CAF journal amount exceeds the supported numeric range.');
        }

        return $cents;
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > self::MAX_AMOUNT_CENTS - $right) {
            throw new InvalidArgumentException('CAF extracted totals exceed the supported numeric range.');
        }
        $sum = $left + $right;
        if ($sum > self::MAX_AMOUNT_CENTS) {
            throw new InvalidArgumentException('CAF extracted totals exceed the supported numeric range.');
        }

        return $sum;
    }

    private function safeSubtract(int $left, int $right): int
    {
        return $left - $right;
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
