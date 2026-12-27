<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

/**
 * Read-only accounting reports built exclusively from posted journal entries.
 *
 * Reversal entries remain in the ledger: they are the auditable counter-entry
 * that offsets the original posting.
 */
final class AccountingReportService implements AccountingTrialBalanceProvider
{
    /**
     * Return the general ledger for one account, including its opening balance
     * and a chronological running balance.
     *
     * @return array<string, mixed>
     */
    public function generalLedger(
        string $cooperativeId,
        string $accountCode,
        string $startsOn,
        string $endsOn,
        ?string $auxiliaryType = null,
        ?string $auxiliaryId = null,
        string $currency = 'MAD',
        ?int $page = null,
        int $perPage = 100,
    ): array {
        $this->assertScope($cooperativeId, $startsOn, $endsOn);
        if ($page !== null && ($page < 1 || $perPage < 1 || $perPage > 500)) {
            throw new InvalidArgumentException('General ledger pagination parameters are invalid.');
        }
        $this->assertCurrency($currency);

        if (trim($accountCode) === '') {
            throw new InvalidArgumentException('A general ledger account code is required.');
        }

        return DB::transaction(function () use ($cooperativeId, $accountCode, $startsOn, $endsOn, $auxiliaryType, $auxiliaryId, $currency, $page, $perPage): array {
            $base = $this->linesQuery($cooperativeId, $endsOn, $currency)
                ->where('l.account_code', $accountCode);
    
            $this->applyAuxiliaryFilter($base, $auxiliaryType, $auxiliaryId);
    
            $opening = (clone $base)
                ->where('e.accounting_date', '<', $startsOn)
                ->selectRaw('COALESCE(SUM(l.debit), 0) AS debit')
                ->selectRaw('COALESCE(SUM(l.credit), 0) AS credit')
                ->first();
    
            $openingCents = $this->toCents($opening->debit) - $this->toCents($opening->credit);
            $openingBalanceCents = $openingCents;
    
            $periodBase = (clone $base)
                ->where('e.accounting_date', '>=', $startsOn)
                ->where('e.accounting_date', '<=', $endsOn);
    
            $periodTotals = (clone $periodBase)
                ->selectRaw('COALESCE(SUM(l.debit), 0) AS debit')
                ->selectRaw('COALESCE(SUM(l.credit), 0) AS credit')
                ->first();
            $debitCents = $this->toCents($periodTotals->debit);
            $creditCents = $this->toCents($periodTotals->credit);
            $periodCount = (clone $periodBase)->count();
    
            $rowsQuery = (clone $periodBase)
                ->select([
                    'e.id as entry_id',
                    'e.accounting_date',
                    'e.journal_code',
                    'e.entry_number',
                    'e.description as entry_description',
                    'e.currency',
                    'e.reversal_of_entry_id',
                    'l.id as line_id',
                    'l.line_number',
                    'l.description as line_description',
                    'l.auxiliary_type',
                    'l.auxiliary_id',
                    'l.debit',
                    'l.credit',
                ])
                ->orderBy('e.accounting_date')
                ->orderBy('e.journal_code')
                ->orderBy('e.entry_number')
                ->orderBy('e.id')
                ->orderBy('l.line_number')
                ->orderBy('l.id');
    
            $offset = $page === null ? 0 : ($page - 1) * $perPage;
            if ($page !== null && $offset > 0) {
                // Apply the page boundary before aggregation. A LIMIT on an
                // aggregate query does not limit the rows consumed by SUM().
                $priorLines = (clone $periodBase)
                    ->orderBy('e.accounting_date')
                    ->orderBy('e.journal_code')
                    ->orderBy('e.entry_number')
                    ->orderBy('e.id')
                    ->orderBy('l.line_number')
                    ->orderBy('l.id')
                    ->limit($offset)
                    ->select(['l.debit', 'l.credit']);
    
                $priorRows = DB::query()
                    ->fromSub($priorLines, 'prior_lines')
                    ->selectRaw('COALESCE(SUM(prior_lines.debit), 0) AS debit')
                    ->selectRaw('COALESCE(SUM(prior_lines.credit), 0) AS credit')
                    ->first();
                $openingCents += $this->toCents($priorRows->debit) - $this->toCents($priorRows->credit);
            }
    
            if ($page !== null) {
                $rowsQuery->offset($offset)->limit($perPage);
            }
            $rows = $rowsQuery->get();
    
            $runningCents = $openingCents;
            $lines = $rows->map(function (stdClass $row) use (&$runningCents): array {
                $debit = $this->toCents($row->debit);
                $credit = $this->toCents($row->credit);
                $runningCents += $debit - $credit;
    
                return [
                    'entry_id' => $row->entry_id,
                    'line_id' => $row->line_id,
                    'date' => (string) $row->accounting_date,
                    'journal_code' => $row->journal_code,
                    'entry_number' => $row->entry_number,
                    'entry_description' => $row->entry_description,
                    'line_number' => (int) $row->line_number,
                    'description' => $row->line_description ?: $row->entry_description,
                    'auxiliary_type' => $row->auxiliary_type,
                    'auxiliary_id' => $row->auxiliary_id,
                    'currency' => $row->currency,
                    'reversal_of_entry_id' => $row->reversal_of_entry_id,
                    'debit' => $this->fromCents($debit),
                    'credit' => $this->fromCents($credit),
                    'running_balance' => $this->fromCents($runningCents),
                    'running_side' => $runningCents > 0 ? 'debit' : ($runningCents < 0 ? 'credit' : 'zero'),
                ];
            });
    
            $account = DB::table('accounting_chart_accounts as a')
                ->join('accounting_journal_entries as e', 'e.chart_version_id', '=', 'a.chart_version_id')
                ->where('e.cooperative_id', $cooperativeId)
                ->where('e.status', 'posted')
                ->where('e.currency', $currency)
                ->where('e.accounting_date', '<=', $endsOn)
                ->where('a.code', $accountCode)
                ->orderByDesc('e.accounting_date')
                ->select('a.code', 'a.label_official_fr', 'a.label_official_ar', 'a.normal_balance')
                ->first();
    
            return [
                'cooperative_id' => $cooperativeId,
                'account_code' => $accountCode,
                'account_label_fr' => $account?->label_official_fr,
                'account_label_ar' => $account?->label_official_ar,
                'normal_balance' => $account?->normal_balance,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'currency' => $currency,
                'opening_balance' => $this->fromCents($openingBalanceCents),
                'opening_side' => $this->side($openingBalanceCents),
                'page_opening_balance' => $this->fromCents($openingCents),
                'page_opening_side' => $this->side($openingCents),
                'total_debit' => $this->fromCents($debitCents),
                'total_credit' => $this->fromCents($creditCents),
                'closing_balance' => $this->fromCents($openingBalanceCents + $debitCents - $creditCents),
                'closing_side' => $this->side($openingBalanceCents + $debitCents - $creditCents),
                'lines' => $lines->all(),
                'pagination' => $page === null ? null : [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $periodCount,
                    'last_page' => max(1, (int) ceil($periodCount / $perPage)),
                ],
            ];
        }, 3);
    }

    /**
     * Return a cooperative-scoped trial balance, with opening, movement and
     * closing debit/credit columns for every account used through the end date.
     *
     * @return array<string, mixed>
     */
    public function trialBalance(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        ?string $accountFrom = null,
        ?string $accountTo = null,
        string $currency = 'MAD',
    ): array {
        $this->assertScope($cooperativeId, $startsOn, $endsOn);
        $this->assertCurrency($currency);

        $query = $this->linesQuery($cooperativeId, $endsOn, $currency)
            ->select(['e.chart_version_id', 'l.account_code'])
            ->selectRaw('MAX(a.label_official_fr) AS account_label_fr')
            ->selectRaw('MAX(a.label_official_ar) AS account_label_ar')
            ->selectRaw('MAX(a.normal_balance) AS normal_balance')
            ->selectRaw('COALESCE(SUM(CASE WHEN e.accounting_date < ? THEN l.debit ELSE 0 END), 0) AS opening_debit', [$startsOn])
            ->selectRaw('COALESCE(SUM(CASE WHEN e.accounting_date < ? THEN l.credit ELSE 0 END), 0) AS opening_credit', [$startsOn])
            ->selectRaw('COALESCE(SUM(CASE WHEN e.accounting_date >= ? AND e.accounting_date <= ? THEN l.debit ELSE 0 END), 0) AS period_debit', [$startsOn, $endsOn])
            ->selectRaw('COALESCE(SUM(CASE WHEN e.accounting_date >= ? AND e.accounting_date <= ? THEN l.credit ELSE 0 END), 0) AS period_credit', [$startsOn, $endsOn])
            ->groupBy('e.chart_version_id', 'l.account_code')
            ->orderBy('e.chart_version_id')
            ->orderBy('l.account_code');

        if ($accountFrom !== null) {
            $query->where('l.account_code', '>=', $accountFrom);
        }
        if ($accountTo !== null) {
            $query->where('l.account_code', '<=', $accountTo);
        }

        $rows = $query->get();
        $totalOpeningDebit = $totalOpeningCredit = 0;
        $totalPeriodDebit = $totalPeriodCredit = 0;
        $totalClosingDebit = $totalClosingCredit = 0;

        $accounts = $rows->map(function (stdClass $row) use (
            &$totalOpeningDebit,
            &$totalOpeningCredit,
            &$totalPeriodDebit,
            &$totalPeriodCredit,
            &$totalClosingDebit,
            &$totalClosingCredit,
        ): array {
            $openingDebitRaw = $this->toCents($row->opening_debit);
            $openingCreditRaw = $this->toCents($row->opening_credit);
            $openingNet = $openingDebitRaw - $openingCreditRaw;
            $openingDebit = max($openingNet, 0);
            $openingCredit = max(-$openingNet, 0);
            $periodDebit = $this->toCents($row->period_debit);
            $periodCredit = $this->toCents($row->period_credit);
            $closingNet = ($openingDebit - $openingCredit) + ($periodDebit - $periodCredit);
            $closingDebit = max($closingNet, 0);
            $closingCredit = max(-$closingNet, 0);

            $totalOpeningDebit += $openingDebit;
            $totalOpeningCredit += $openingCredit;
            $totalPeriodDebit += $periodDebit;
            $totalPeriodCredit += $periodCredit;
            $totalClosingDebit += $closingDebit;
            $totalClosingCredit += $closingCredit;

            return [
                'chart_version_id' => $row->chart_version_id,
                'account_code' => $row->account_code,
                'account_label_fr' => $row->account_label_fr,
                'account_label_ar' => $row->account_label_ar,
                'normal_balance' => $row->normal_balance,
                'opening_debit' => $this->fromCents($openingDebit),
                'opening_credit' => $this->fromCents($openingCredit),
                'period_debit' => $this->fromCents($periodDebit),
                'period_credit' => $this->fromCents($periodCredit),
                'closing_debit' => $this->fromCents($closingDebit),
                'closing_credit' => $this->fromCents($closingCredit),
            ];
        });

        return [
            'cooperative_id' => $cooperativeId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => $currency,
            'accounts' => $accounts->all(),
            'totals' => [
                'opening_debit' => $this->fromCents($totalOpeningDebit),
                'opening_credit' => $this->fromCents($totalOpeningCredit),
                'period_debit' => $this->fromCents($totalPeriodDebit),
                'period_credit' => $this->fromCents($totalPeriodCredit),
                'closing_debit' => $this->fromCents($totalClosingDebit),
                'closing_credit' => $this->fromCents($totalClosingCredit),
            ],
            'is_opening_balanced' => $totalOpeningDebit === $totalOpeningCredit,
            'is_period_balanced' => $totalPeriodDebit === $totalPeriodCredit,
            'is_closing_balanced' => $totalClosingDebit === $totalClosingCredit,
        ];
    }

    private function linesQuery(string $cooperativeId, string $endsOn, string $currency)
    {
        return DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->leftJoin('accounting_chart_accounts as a', function ($join): void {
                $join->on('a.chart_version_id', '=', 'e.chart_version_id')
                    ->on('a.code', '=', 'l.account_code');
            })
            ->where('e.cooperative_id', $cooperativeId)
            ->where('e.status', 'posted')
            ->where('e.currency', $currency)
            ->where('e.accounting_date', '<=', $endsOn);
    }

    private function applyAuxiliaryFilter($query, ?string $auxiliaryType, ?string $auxiliaryId): void
    {
        if (($auxiliaryType === null) !== ($auxiliaryId === null)) {
            throw new InvalidArgumentException('Auxiliary type and auxiliary ID must be provided together.');
        }
        if ($auxiliaryType !== null) {
            $query->where('l.auxiliary_type', $auxiliaryType)
                ->where('l.auxiliary_id', $auxiliaryId);
        }
    }

    private function assertScope(string $cooperativeId, string $startsOn, string $endsOn): void
    {
        if (trim($cooperativeId) === '') {
            throw new InvalidArgumentException('A cooperative ID is required for accounting reports.');
        }
        foreach (['starts_on' => $startsOn, 'ends_on' => $endsOn] as $field => $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Invalid '.$field.' date. Expected YYYY-MM-DD.');
            }
        }
        if ($startsOn > $endsOn) {
            throw new InvalidArgumentException('Report start date must not be after its end date.');
        }
    }

    private function assertCurrency(string $currency): void
    {
        if ($currency !== 'MAD') {
            throw new InvalidArgumentException('MAHLINE accounting reports are available in MAD only.');
        }
    }

    private function toCents(mixed $amount): int
    {
        $value = (string) $amount;
        if (preg_match('/\A(-?)(\d+)(?:\.(\d{1,2}))?\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('Database returned an invalid accounting decimal amount.');
        }
        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '0', 2, '0');

        return ($matches[1] ?? '') === '-' ? -$cents : $cents;
    }

    private function fromCents(int $cents): string
    {
        return ($cents < 0 ? '-' : '').intdiv(abs($cents), 100).'.'.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
    }

    private function side(int $balance): string
    {
        return $balance > 0 ? 'debit' : ($balance < 0 ? 'credit' : 'zero');
    }
}
