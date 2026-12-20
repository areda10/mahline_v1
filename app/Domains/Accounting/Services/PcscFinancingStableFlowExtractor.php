<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Extracts auditable stable resources and uses from posted journal lines.
 *
 * Amounts are signed against the approved mapping's expected debit/credit
 * side. Stable flows remain gross and are grouped by code and effective
 * direction; exact reversals remain visible as opposite-direction flows.
 */
final class PcscFinancingStableFlowExtractor
{
    /** Maximum amount accepted by the financing-table calculator, in cents. */
    private const MAX_REPORT_AMOUNT_CENTS = 999_999_999_999_999;

    /**
     * @param  list<array{account_code:string,operation_category_code:string,flow_code:string,flow_type:string,amount_side:string,label:string}>  $mappings
     * @return array{resources:list<array{code:string,label:string,amount:string}>,uses:list<array{code:string,label:string,amount:string}>,details:list<array<string,mixed>>,totals:array{resources:string,uses:string}}
     */
    public function extract(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $currency,
        string $chartVersionId,
        array $mappings,
    ): array {
        $this->assertScope($cooperativeId, $startsOn, $endsOn, $currency, $chartVersionId);
        $mappingByKey = $this->normalizeMappings($mappings);

        $entries = DB::table('accounting_journal_entries')
            ->where('cooperative_id', $cooperativeId)
            ->whereBetween('accounting_date', [$startsOn, $endsOn])
            ->where('currency', $currency)
            ->where('status', 'posted');

        if ((clone $entries)->whereNull('chart_version_id')->exists()) {
            throw new InvalidArgumentException('Stable-flow extraction cannot include posted journal entries without a chart version.');
        }

        $chartIds = (clone $entries)->distinct()->pluck('chart_version_id')
            ->map(static fn ($id): string => (string) $id)->all();
        if (count($chartIds) > 1 || ($chartIds !== [] && $chartIds[0] !== $chartVersionId)) {
            throw new InvalidArgumentException('Stable-flow extraction cannot mix chart versions or use a mapping for another chart.');
        }

        $entryIds = array_fill_keys(
            (clone $entries)->pluck('id')->map(static fn ($id): string => (string) $id)->all(),
            true,
        );
        $reversalEntries = (clone $entries)->whereNotNull('reversal_of_entry_id')
            ->get(['id', 'reversal_of_entry_id']);
        $excludedEntryIds = [];
        foreach ($reversalEntries as $reversalEntry) {
            $originalId = (string) $reversalEntry->reversal_of_entry_id;
            if (! isset($entryIds[$originalId])) {
                throw new InvalidArgumentException(
                    'A reversal of an entry outside the reporting period requires explicit PCSC reclassification before stable-flow extraction.',
                );
            }
            $excludedEntryIds[$originalId] = true;
            $excludedEntryIds[(string) $reversalEntry->id] = true;
        }
        $excludedEntryIds = array_keys($excludedEntryIds);

        if ($mappingByKey === [] || $chartIds === []) {
            return [
                'resources' => [],
                'uses' => [],
                'details' => [],
                'totals' => ['resources' => '0.00', 'uses' => '0.00'],
            ];
        }

        $accountCodes = array_values(array_unique(array_map(
            static fn (array $mapping): string => $mapping['account_code'],
            array_values($mappingByKey),
        )));
        $operationCodes = array_values(array_unique(array_map(
            static fn (array $mapping): string => $mapping['operation_category_code'],
            array_values($mappingByKey),
        )));

        $rows = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.cooperative_id', $cooperativeId)
            ->whereBetween('e.accounting_date', [$startsOn, $endsOn])
            ->where('e.currency', $currency)
            ->where('e.status', 'posted')
            ->where('e.chart_version_id', $chartVersionId)
            ->whereIn('l.account_code', $accountCodes)
            ->whereIn('l.operation_category_code', $operationCodes)
            ->when($excludedEntryIds !== [], static fn ($query) => $query->whereNotIn('e.id', $excludedEntryIds))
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

        // PCSC requires gross stable flows. Do not net unrelated operations
        // merely because they share a mapping code. Exact reversals remain
        // visible as opposite-direction flows and therefore cancel only in
        // the net reconciliation, not in the gross resource/use presentation.
        $groupedFlows = [];
        $flowDefinitions = [];
        $details = [];

        foreach ($rows as $row) {
            $key = (string) $row->account_code.'|'.(string) $row->operation_category_code;
            $mapping = $mappingByKey[$key] ?? null;
            if ($mapping === null) {
                continue;
            }

            $debit = $this->toCents($row->debit);
            $credit = $this->toCents($row->credit);
            $signed = $mapping['amount_side'] === 'debit'
                ? $this->safeSubtract($debit, $credit)
                : $this->safeSubtract($credit, $debit);

            if ($signed === 0) {
                continue;
            }

            $flowCode = $mapping['flow_code'];
            $label = $mapping['label'];
            if (isset($flowDefinitions[$flowCode])
                && ($flowDefinitions[$flowCode]['label'] !== $label
                    || $flowDefinitions[$flowCode]['flow_type'] !== $mapping['flow_type'])) {
                throw new InvalidArgumentException('A stable-flow code must have one consistent label and flow type in the approved mapping.');
            }
            $flowDefinitions[$flowCode] = [
                'label' => $label,
                'flow_type' => $mapping['flow_type'],
            ];

            $lineType = $signed > 0
                ? $mapping['flow_type']
                : ($mapping['flow_type'] === 'resource' ? 'use' : 'resource');
            $groupKey = $flowCode.'|'.$lineType;
            $groupedFlows[$groupKey] ??= [
                'code' => $flowCode,
                'label' => $label,
                'flow_type' => $lineType,
                'amount_cents' => 0,
            ];
            $groupedFlows[$groupKey]['amount_cents'] = $this->safeAdd(
                $groupedFlows[$groupKey]['amount_cents'],
                $this->absolute($signed),
            );

            $details[] = [
                'flow_code' => $flowCode,
                'flow_type' => $lineType,
                'mapped_flow_type' => $mapping['flow_type'],
                'label' => $label,
                'amount' => $this->fromCents($this->absolute($signed)),
                'signed_amount' => $this->fromCents($signed),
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

        $resources = [];
        $uses = [];
        foreach ($groupedFlows as $flow) {
            $line = [
                'code' => $flow['code'],
                'label' => $flow['label'],
                'amount' => $this->fromCents($flow['amount_cents']),
            ];
            if ($flow['flow_type'] === 'resource') {
                $resources[] = $line;
            } else {
                $uses[] = $line;
            }
        }

        usort($resources, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));
        usort($uses, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));

        return [
            'resources' => $resources,
            'uses' => $uses,
            'details' => $details,
            'totals' => [
                'resources' => $this->sumLines($resources),
                'uses' => $this->sumLines($uses),
            ],
        ];
    }

    private function assertScope(string $cooperativeId, string $startsOn, string $endsOn, string $currency, string $chartVersionId): void
    {
        if (trim($cooperativeId) === '' || trim($chartVersionId) === ''
            || preg_match('/\A[A-Z]{3}\z/', $currency) !== 1) {
            throw new InvalidArgumentException('A cooperative, chart version and ISO currency are required for stable-flow extraction.');
        }
        foreach ([$startsOn, $endsOn] as $dateValue) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
            if ($date === false || $date->format('Y-m-d') !== $dateValue) {
                throw new InvalidArgumentException('Stable-flow extraction dates must be valid YYYY-MM-DD dates.');
            }
        }
        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException('Stable-flow extraction start date must not be after its end date.');
        }
    }

    /** @return array<string,array{account_code:string,operation_category_code:string,flow_code:string,flow_type:string,amount_side:string,label:string}> */
    private function normalizeMappings(array $mappings): array
    {
        $normalized = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['operation_category_code'], $mapping['flow_code'], $mapping['flow_type'], $mapping['amount_side'], $mapping['label'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['operation_category_code'])
                || ! is_string($mapping['flow_code'])
                || ! is_string($mapping['flow_type'])
                || ! is_string($mapping['amount_side'])
                || ! is_string($mapping['label'])
                || preg_match('/\\A\\d{3,12}\\z/', $mapping['account_code']) !== 1
                || preg_match('/\\A[A-Z0-9]\\z/', $mapping['operation_category_code']) !== 1
                || preg_match('/\\A[B-H]\\z/', $mapping['flow_code']) !== 1
                || trim($mapping['label']) === ''
                || $mapping['flow_type'] !== (in_array($mapping['flow_code'], ['B', 'C', 'D'], true) ? 'resource' : 'use')
                || ! in_array($mapping['amount_side'], ['debit', 'credit'], true)) {
                throw new InvalidArgumentException('Stable-flow extraction received an invalid approved mapping.');
            }
            $key = $mapping['account_code'].'|'.$mapping['operation_category_code'];
            if (isset($normalized[$key])) {
                throw new InvalidArgumentException('Stable-flow extraction received duplicate account and operation mappings.');
            }
            $normalized[$key] = $mapping;
        }

        return $normalized;
    }

    /** @param list<array{code:string,label:string,amount:string}> $lines */
    private function sumLines(array $lines): string
    {
        $sum = 0;
        foreach ($lines as $line) {
            $sum = $this->safeAdd($sum, $this->toCents($line['amount']));
        }

        return $this->fromCents($sum);
    }

    private function toCents(mixed $value): int
    {
        $value = (string) $value;
        if (preg_match('/\A(\d{1,12})(?:\.(\d{1,2}))?\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('A journal line contains an invalid decimal amount for stable-flow extraction.');
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '0', 2, '0');
    }

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('Stable-flow totals exceed the supported numeric range.');
        }

        $sum = $left + $right;
        if ($sum > self::MAX_REPORT_AMOUNT_CENTS || $sum < -self::MAX_REPORT_AMOUNT_CENTS) {
            throw new InvalidArgumentException('Stable-flow totals exceed the financing-table amount limit.');
        }

        return $sum;
    }

    private function safeSubtract(int $left, int $right): int
    {
        if (($right > 0 && $left < PHP_INT_MIN + $right)
            || ($right < 0 && $left > PHP_INT_MAX + $right)) {
            throw new InvalidArgumentException('Stable-flow signed amount exceeds the supported numeric range.');
        }

        return $left - $right;
    }

    private function absolute(int $amount): int
    {
        if ($amount === PHP_INT_MIN) {
            throw new InvalidArgumentException('Stable-flow amount exceeds the supported numeric range.');
        }

        return abs($amount);
    }

    private function fromCents(int $cents): string
    {
        if ($cents === PHP_INT_MIN) {
            throw new InvalidArgumentException('Stable-flow amount exceeds the supported numeric range.');
        }
        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
