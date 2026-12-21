<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\JournalLine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-only integrity reconciliation of approved fixed-asset registers to their
 * linked posted journal lines. This is a source-document/journal reconciliation,
 * not a full class-2/28/29 general-ledger balance reconciliation.
 */
final class PcscFixedAssetLedgerReconciliationService
{
    /** @return array{cooperative_id:string,status:string,checked:int,discrepancies:list<array<string,string>>} */
    public function reconcileApprovedRegisters(string $cooperativeId): array
    {
        if (trim($cooperativeId) === '' || mb_strlen($cooperativeId) > 80) {
            throw new InvalidArgumentException('A valid cooperative identifier is required.');
        }

        return DB::transaction(function () use ($cooperativeId): array {
            // Keep the report consistent while registers and linked journal entries
            // are read; no writes are performed by this reconciliation.
            $discrepancies = [];
            $checked = 0;

            foreach (AccountingFixedAssetAcquisition::query()->where('cooperative_id', $cooperativeId)->where('status', 'approved')->orderBy('id')->get() as $asset) {
                $checked++;
                $entry = JournalEntry::query()->whereKey($asset->acquisition_journal_entry_id)->first();
                $debit = $credit = 0;
                if ($entry !== null) {
                    foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->where('account_code', $asset->asset_account_code)->get() as $line) {
                        $debit = $this->safeAdd($debit, $this->cents((string) $line->debit));
                        $credit = $this->safeAdd($credit, $this->cents((string) $line->credit));
                    }
                }
                if ($entry === null || $entry->status !== 'posted' || $entry->cooperative_id !== $cooperativeId
                    || $entry->accounting_date->format('Y-m-d') !== $asset->acquisition_date->format('Y-m-d')
                    || $debit !== $this->cents((string) $asset->acquisition_cost) || $credit !== 0) {
                    $discrepancies[] = ['kind' => 'acquisition', 'asset_reference' => $asset->asset_reference, 'register_id' => (string) $asset->getKey(), 'reason' => 'Approved acquisition does not reconcile to its posted journal asset-account debit.'];
                }
            }

            foreach (AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'approved')->orderBy('id')->get() as $event) {
                $checked++;
                $entry = JournalEntry::query()->whereKey($event->journal_entry_id)->first();
                $expenseDebit = $expenseCredit = $accumDebit = $accumCredit = 0;
                if ($entry !== null) {
                    foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get() as $line) {
                        if ($line->account_code === $event->expense_account_code) {
                            $expenseDebit = $this->safeAdd($expenseDebit, $this->cents((string) $line->debit));
                            $expenseCredit = $this->safeAdd($expenseCredit, $this->cents((string) $line->credit));
                        }
                        if ($line->account_code === $event->accumulated_depreciation_account_code) {
                            $accumDebit = $this->safeAdd($accumDebit, $this->cents((string) $line->debit));
                            $accumCredit = $this->safeAdd($accumCredit, $this->cents((string) $line->credit));
                        }
                    }
                }
                $amount = $this->cents((string) $event->depreciation_amount);
                if ($entry === null || $entry->status !== 'posted' || $entry->cooperative_id !== $cooperativeId
                    || $entry->accounting_date->format('Y-m-d') !== $event->period_end->format('Y-m-d')
                    || $expenseDebit !== $amount || $expenseCredit !== 0 || $accumDebit !== 0 || $accumCredit !== $amount) {
                    $discrepancies[] = ['kind' => 'depreciation', 'asset_reference' => $event->asset_reference, 'register_id' => (string) $event->getKey(), 'reason' => 'Approved depreciation does not reconcile to its posted expense debit and accumulated-depreciation credit.'];
                }
            }

            foreach (AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'approved')->orderBy('id')->get() as $event) {
                $checked++;
                $entry = JournalEntry::query()->whereKey($event->journal_entry_id)->first();
                $expenseDebit = $expenseCredit = $accumDebit = $accumCredit = 0;
                if ($entry !== null) {
                    foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get() as $line) {
                        if ($line->account_code === $event->expense_account_code) {
                            $expenseDebit = $this->safeAdd($expenseDebit, $this->cents((string) $line->debit));
                            $expenseCredit = $this->safeAdd($expenseCredit, $this->cents((string) $line->credit));
                        }
                        if ($line->account_code === $event->accumulated_impairment_account_code) {
                            $accumDebit = $this->safeAdd($accumDebit, $this->cents((string) $line->debit));
                            $accumCredit = $this->safeAdd($accumCredit, $this->cents((string) $line->credit));
                        }
                    }
                }
                $amount = $this->cents((string) $event->impairment_amount);
                if ($entry === null || $entry->status !== 'posted' || $entry->cooperative_id !== $cooperativeId
                    || $entry->accounting_date->format('Y-m-d') !== $event->impairment_date->format('Y-m-d')
                    || $expenseDebit !== $amount || $expenseCredit !== 0 || $accumDebit !== 0 || $accumCredit !== $amount) {
                    $discrepancies[] = ['kind' => 'impairment', 'asset_reference' => $event->asset_reference, 'register_id' => (string) $event->getKey(), 'reason' => 'Approved impairment does not reconcile to its posted expense debit and accumulated-impairment credit.'];
                }
            }

            foreach (AccountingFixedAssetDisposal::query()->where('cooperative_id', $cooperativeId)->where('status', 'approved')->orderBy('id')->get() as $disposal) {
                $checked++;
                $entry = JournalEntry::query()->whereKey($disposal->disposal_journal_entry_id)->first();
                $grossCredit = $assetDebit = $depDebit = $depCredit = $impDebit = $impCredit = 0;
                if ($entry !== null) {
                    foreach (JournalLine::query()->where('journal_entry_id', $entry->getKey())->get() as $line) {
                        if ($line->account_code === $disposal->asset_account_code) {
                            $assetDebit = $this->safeAdd($assetDebit, $this->cents((string) $line->debit));
                            $grossCredit = $this->safeAdd($grossCredit, $this->cents((string) $line->credit));
                        }
                        if ($line->account_code === $disposal->accumulated_depreciation_account_code) {
                            $depDebit = $this->safeAdd($depDebit, $this->cents((string) $line->debit));
                            $depCredit = $this->safeAdd($depCredit, $this->cents((string) $line->credit));
                        }
                        if ($line->account_code === $disposal->impairment_account_code) {
                            $impDebit = $this->safeAdd($impDebit, $this->cents((string) $line->debit));
                            $impCredit = $this->safeAdd($impCredit, $this->cents((string) $line->credit));
                        }
                    }
                }
                $gross = $this->cents((string) $disposal->acquisition_cost);
                $depreciation = $this->cents((string) $disposal->accumulated_depreciation);
                $impairment = $this->cents((string) $disposal->accumulated_impairment);
                $nbv = $this->cents((string) $disposal->net_book_value);

                // Reconcile the immutable disposal snapshot to its source sub-ledgers,
                // not merely to a journal that could have been posted with wrong totals.
                $acquisition = AccountingFixedAssetAcquisition::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->where('asset_reference', $disposal->asset_reference)
                    ->where('status', 'approved')
                    ->first();
                $registeredDepreciation = 0;
                $depreciationAccountMatches = true;
                foreach (AccountingFixedAssetDepreciationEvent::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->where('asset_reference', $disposal->asset_reference)
                    ->where('status', 'approved')
                    ->whereDate('period_end', '<=', $disposal->disposal_date->format('Y-m-d'))
                    ->get() as $event) {
                    $registeredDepreciation = $this->safeAdd(
                        $registeredDepreciation,
                        $this->cents((string) $event->depreciation_amount),
                    );
                    $depreciationAccountMatches = $depreciationAccountMatches
                        && $event->accumulated_depreciation_account_code === $disposal->accumulated_depreciation_account_code;
                }

                $registeredImpairment = 0;
                $impairmentAccountMatches = true;
                foreach (AccountingFixedAssetImpairmentEvent::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->where('asset_reference', $disposal->asset_reference)
                    ->where('status', 'approved')
                    ->whereDate('impairment_date', '<=', $disposal->disposal_date->format('Y-m-d'))
                    ->get() as $event) {
                    $registeredImpairment = $this->safeAdd(
                        $registeredImpairment,
                        $this->cents((string) $event->impairment_amount),
                    );
                    $impairmentAccountMatches = $impairmentAccountMatches
                        && $event->accumulated_impairment_account_code === $disposal->impairment_account_code;
                }

                $hasPostDisposalDepreciation = AccountingFixedAssetDepreciationEvent::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->where('asset_reference', $disposal->asset_reference)
                    ->where('status', 'approved')
                    ->whereDate('period_end', '>', $disposal->disposal_date->format('Y-m-d'))
                    ->exists();
                $hasPostDisposalImpairment = AccountingFixedAssetImpairmentEvent::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->where('asset_reference', $disposal->asset_reference)
                    ->where('status', 'approved')
                    ->whereDate('impairment_date', '>', $disposal->disposal_date->format('Y-m-d'))
                    ->exists();

                $sourceRegistersMatch = ! $hasPostDisposalDepreciation
                    && ! $hasPostDisposalImpairment
                    && $acquisition !== null
                    && $this->cents((string) $acquisition->acquisition_cost) === $gross
                    && $acquisition->asset_account_code === $disposal->asset_account_code
                    && $acquisition->acquisition_date->format('Y-m-d') <= $disposal->disposal_date->format('Y-m-d')
                    && $registeredDepreciation === $depreciation
                    && $registeredImpairment === $impairment
                    && $depreciationAccountMatches
                    && $impairmentAccountMatches;

                if ($entry === null || $entry->status !== 'posted' || $entry->cooperative_id !== $cooperativeId
                    || $entry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')
                    || $assetDebit !== 0 || $grossCredit !== $gross || $depDebit !== $depreciation || $depCredit !== 0
                    || $impDebit !== $impairment || $impCredit !== 0 || $nbv !== $gross - $depreciation - $impairment
                    || ! $sourceRegistersMatch) {
                    $discrepancies[] = ['kind' => 'disposal', 'asset_reference' => $disposal->asset_reference, 'register_id' => (string) $disposal->getKey(), 'reason' => 'Approved disposal amounts, source sub-ledgers or linked journal lines do not reconcile.'];
                }
            }

            return [
                'cooperative_id' => $cooperativeId,
                'status' => $discrepancies === [] ? 'reconciled' : 'discrepancies_found',
                'checked' => $checked,
                'discrepancies' => $discrepancies,
            ];
        }, 3);
    }

    /**
     * Compares the net posted ledger balance of every account referenced by
     * approved fixed-asset registers with the balance implied by those registers.
     * This covers touched accounts only; it cannot discover unregistered assets
     * or prove that every class 2/28/29 account is correctly classified.
     *
     * @return array{cooperative_id:string,as_of_date:?string,status:string,accounts:list<array{account_code:string,register_balance:string,ledger_balance:string,difference:string}>,discrepancies:list<array{account_code:string,register_balance:string,ledger_balance:string,difference:string}>}
     */
    public function reconcileApprovedRegisterBalances(string $cooperativeId, ?string $asOfDate = null): array
    {
        if (trim($cooperativeId) === '' || mb_strlen($cooperativeId) > 80) {
            throw new InvalidArgumentException('A valid cooperative identifier is required.');
        }
        if ($asOfDate !== null) {
            $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $asOfDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $asOfDate) {
                throw new InvalidArgumentException('The ledger reconciliation date must use a valid YYYY-MM-DD date.');
            }
        }

        return DB::transaction(function () use ($cooperativeId, $asOfDate): array {
            $expected = [];
            $add = function (string $code, int $amount) use (&$expected): void {
                $expected[$code] = $this->safeSignedAdd($expected[$code] ?? 0, $amount);
            };

            $acquisitions = AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'approved');
            if ($asOfDate !== null) {
                $acquisitions->whereDate('acquisition_date', '<=', $asOfDate);
            }
            foreach ($acquisitions->get() as $asset) {
                $add($asset->asset_account_code, $this->cents((string) $asset->acquisition_cost));
            }

            $depreciations = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'approved');
            if ($asOfDate !== null) {
                $depreciations->whereDate('period_end', '<=', $asOfDate);
            }
            foreach ($depreciations->get() as $event) {
                $amount = $this->cents((string) $event->depreciation_amount);
                // Expense accounts are shared by many business transactions. Their
                // full posted balance cannot be reconciled to this fixed-asset
                // sub-ledger alone; the source-journal check above validates the
                // exact depreciation entry instead.
                $add($event->accumulated_depreciation_account_code, -$amount);
            }

            $impairments = AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'approved');
            if ($asOfDate !== null) {
                $impairments->whereDate('impairment_date', '<=', $asOfDate);
            }
            foreach ($impairments->get() as $event) {
                $amount = $this->cents((string) $event->impairment_amount);
                // Do not compare a shared expense account's global balance with
                // a single asset register. Exact event expense lines are checked
                // by reconcileApprovedRegisters().
                $add($event->accumulated_impairment_account_code, -$amount);
            }

            $disposals = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'approved');
            if ($asOfDate !== null) {
                $disposals->whereDate('disposal_date', '<=', $asOfDate);
            }
            foreach ($disposals->get() as $disposal) {
                $add($disposal->asset_account_code, -$this->cents((string) $disposal->acquisition_cost));
                $add($disposal->accumulated_depreciation_account_code, $this->cents((string) $disposal->accumulated_depreciation));
                // Reverse the accumulated impairment balance when the asset is disposed.
                $add($disposal->impairment_account_code, $this->cents((string) $disposal->accumulated_impairment));
            }

            ksort($expected, SORT_STRING);
            $actual = [];
            if ($expected !== []) {
                $lines = DB::table('accounting_journal_lines as l')
                    ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                    ->where('e.cooperative_id', $cooperativeId)->where('e.status', 'posted')
                    ->where('e.currency', 'MAD')->whereIn('l.account_code', array_keys($expected))
                    ->when($asOfDate !== null, fn ($query) => $query->whereDate('e.accounting_date', '<=', $asOfDate))
                    ->select(['l.account_code', 'l.debit', 'l.credit'])->get();

                foreach ($lines as $line) {
                    $movement = $this->cents((string) $line->debit) - $this->cents((string) $line->credit);
                    $actual[$line->account_code] = $this->safeSignedAdd($actual[$line->account_code] ?? 0, $movement);
                }
            }

            $accounts = [];
            $discrepancies = [];
            foreach ($expected as $code => $registerBalance) {
                $ledgerBalance = $actual[$code] ?? 0;
                $difference = $ledgerBalance - $registerBalance;
                $row = [
                    // PHP converts numeric-string array keys to integers; keep the public
                    // report contract stable because account codes are identifiers, not numbers.
                    'account_code' => (string) $code,
                    'register_balance' => $this->fromCentsSigned($registerBalance),
                    'ledger_balance' => $this->fromCentsSigned($ledgerBalance),
                    'difference' => $this->fromCentsSigned($difference),
                ];
                $accounts[] = $row;
                if ($difference !== 0) {
                    $discrepancies[] = $row;
                }
            }

            return [
                'cooperative_id' => $cooperativeId,
                'as_of_date' => $asOfDate,
                'status' => $discrepancies === [] ? 'reconciled' : 'discrepancies_found',
                'accounts' => $accounts,
                'discrepancies' => $discrepancies,
            ];
        }, 3);
    }

    /**
     * Produces an approved-register position by asset. Amounts are historical
     * register totals, not statutory depreciation calculations or a full GL
     * balance sheet. Disposed assets are reported with zero remaining position.
     *
     * @return array{cooperative_id:string,as_of_date:?string,assets:list<array{asset_reference:string,label:string,gross_cost:string,accumulated_depreciation:string,accumulated_impairment:string,net_book_value:string,status:string,disposal_date:?string}>,totals:array{gross_cost:string,accumulated_depreciation:string,accumulated_impairment:string,net_book_value:string},disposed_totals:array{gross_cost:string,accumulated_depreciation:string,accumulated_impairment:string,net_book_value:string}}
     */
    public function approvedAssetPositions(string $cooperativeId, ?string $asOfDate = null): array
    {
        if (trim($cooperativeId) === '' || mb_strlen($cooperativeId) > 80) {
            throw new InvalidArgumentException('A valid cooperative identifier is required.');
        }
        if ($asOfDate !== null) {
            $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $asOfDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $asOfDate) {
                throw new InvalidArgumentException('The asset position date must use a valid YYYY-MM-DD date.');
            }
        }

        $assetsQuery = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved');
        if ($asOfDate !== null) {
            $assetsQuery->whereDate('acquisition_date', '<=', $asOfDate);
        }
        $assets = $assetsQuery->orderBy('asset_reference')->get();

        // Load each approved sub-ledger once. The previous per-asset queries
        // scaled to three additional round trips for every registered asset.
        $depreciationsByAsset = AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->when($asOfDate !== null, fn ($query) => $query->whereDate('period_end', '<=', $asOfDate))
            ->orderBy('period_end')->get()->groupBy('asset_reference');
        $impairmentsByAsset = AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->when($asOfDate !== null, fn ($query) => $query->whereDate('impairment_date', '<=', $asOfDate))
            ->orderBy('impairment_date')->get()->groupBy('asset_reference');
        $disposalsByAsset = AccountingFixedAssetDisposal::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->when($asOfDate !== null, fn ($query) => $query->whereDate('disposal_date', '<=', $asOfDate))
            ->orderBy('disposal_date')->get()->groupBy('asset_reference');

        $rows = [];
        $grossTotal = $depreciationTotal = $impairmentTotal = $netTotal = 0;
        $disposedGrossTotal = $disposedDepreciationTotal = $disposedImpairmentTotal = 0;

        foreach ($assets as $asset) {
            $gross = $this->cents((string) $asset->acquisition_cost);
            $depreciation = 0;
            foreach ($depreciationsByAsset->get($asset->asset_reference, collect()) as $event) {
                $depreciation = $this->safeAdd($depreciation, $this->cents((string) $event->depreciation_amount));
            }
            $impairment = 0;
            foreach ($impairmentsByAsset->get($asset->asset_reference, collect()) as $event) {
                $impairment = $this->safeAdd($impairment, $this->cents((string) $event->impairment_amount));
            }
            if ($depreciation > $gross || $impairment > $gross - $depreciation) {
                throw new InvalidArgumentException('Approved depreciation and impairment registers exceed gross acquisition cost.');
            }

            $disposal = $disposalsByAsset->get($asset->asset_reference, collect())->first();
            if ($disposal !== null) {
                $disposedGrossTotal = $this->safeAdd($disposedGrossTotal, $gross);
                $disposedDepreciationTotal = $this->safeAdd($disposedDepreciationTotal, $depreciation);
                $disposedImpairmentTotal = $this->safeAdd($disposedImpairmentTotal, $impairment);
                $rows[] = [
                    'asset_reference' => $asset->asset_reference,
                    'label' => $asset->asset_label,
                    'gross_cost' => $this->fromCents($gross),
                    'accumulated_depreciation' => $this->fromCents($depreciation),
                    'accumulated_impairment' => $this->fromCents($impairment),
                    'net_book_value' => '0.00',
                    'status' => 'disposed',
                    'disposal_date' => $disposal->disposal_date->format('Y-m-d'),
                ];

                continue;
            }

            $net = $gross - $depreciation - $impairment;
            $grossTotal = $this->safeAdd($grossTotal, $gross);
            $depreciationTotal = $this->safeAdd($depreciationTotal, $depreciation);
            $impairmentTotal = $this->safeAdd($impairmentTotal, $impairment);
            $netTotal = $this->safeAdd($netTotal, $net);
            $rows[] = [
                'asset_reference' => $asset->asset_reference,
                'label' => $asset->asset_label,
                'gross_cost' => $this->fromCents($gross),
                'accumulated_depreciation' => $this->fromCents($depreciation),
                'accumulated_impairment' => $this->fromCents($impairment),
                'net_book_value' => $this->fromCents($net),
                'status' => 'active',
                'disposal_date' => null,
            ];
        }

        return [
            'cooperative_id' => $cooperativeId,
            'as_of_date' => $asOfDate,
            'assets' => $rows,
            'totals' => [
                'gross_cost' => $this->fromCents($grossTotal),
                'accumulated_depreciation' => $this->fromCents($depreciationTotal),
                'accumulated_impairment' => $this->fromCents($impairmentTotal),
                'net_book_value' => $this->fromCents($netTotal),
            ],
            // Active totals remain unchanged for existing consumers; disposed assets
            // are reported separately so every displayed asset row is represented.
            'disposed_totals' => [
                'gross_cost' => $this->fromCents($disposedGrossTotal),
                'accumulated_depreciation' => $this->fromCents($disposedDepreciationTotal),
                'accumulated_impairment' => $this->fromCents($disposedImpairmentTotal),
                'net_book_value' => '0.00',
            ],
        ];
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function safeSignedAdd(int $total, int $amount): int
    {
        if (($amount > 0 && $total > PHP_INT_MAX - $amount)
            || ($amount < 0 && $total < PHP_INT_MIN - $amount)) {
            throw new InvalidArgumentException('Ledger reconciliation total exceeds the supported integer range.');
        }

        return $total + $amount;
    }

    private function fromCentsSigned(int $amount): string
    {
        $whole = intdiv($amount, 100);
        $fraction = abs($amount % 100);

        return ($amount < 0 ? '-' : '').abs($whole).'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    private function safeAdd(int $total, int $amount): int
    {
        if ($amount > 0 && $total > PHP_INT_MAX - $amount) {
            throw new InvalidArgumentException('Ledger reconciliation total exceeds the supported integer range.');
        }

        return $total + $amount;
    }

    private function cents(string $amount): int
    {
        if (preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $amount) !== 1) {
            throw new InvalidArgumentException('Ledger reconciliation found an unsupported monetary amount.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }
}
