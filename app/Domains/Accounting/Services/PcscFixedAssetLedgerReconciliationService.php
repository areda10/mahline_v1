<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\JournalLine;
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
                if ($entry === null || $entry->status !== 'posted' || $entry->cooperative_id !== $cooperativeId
                    || $entry->accounting_date->format('Y-m-d') !== $disposal->disposal_date->format('Y-m-d')
                    || $assetDebit !== 0 || $grossCredit !== $gross || $depDebit !== $depreciation || $depCredit !== 0
                    || $impDebit !== $impairment || $impCredit !== 0 || $nbv !== $gross - $depreciation - $impairment) {
                    $discrepancies[] = ['kind' => 'disposal', 'asset_reference' => $disposal->asset_reference, 'register_id' => (string) $disposal->getKey(), 'reason' => 'Approved disposal amounts or linked journal lines do not reconcile.'];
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
     * Produces an approved-register position by asset. Amounts are historical
     * register totals, not statutory depreciation calculations or a full GL
     * balance sheet. Disposed assets are reported with zero remaining position.
     *
     * @return array{cooperative_id:string,assets:list<array{asset_reference:string,label:string,gross_cost:string,accumulated_depreciation:string,net_book_value:string,status:string,disposal_date:?string}>,totals:array{gross_cost:string,accumulated_depreciation:string,net_book_value:string}}
     */
    public function approvedAssetPositions(string $cooperativeId): array
    {
        if (trim($cooperativeId) === '' || mb_strlen($cooperativeId) > 80) {
            throw new InvalidArgumentException('A valid cooperative identifier is required.');
        }

        $assets = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->orderBy('asset_reference')->get();
        $rows = [];
        $grossTotal = $depreciationTotal = $netTotal = 0;

        foreach ($assets as $asset) {
            $gross = $this->cents((string) $asset->acquisition_cost);
            $depreciation = AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', $asset->asset_reference)
                ->where('status', 'approved')->get()
                ->sum(fn (AccountingFixedAssetDepreciationEvent $event): int => $this->cents((string) $event->depreciation_amount));
            if ($depreciation > $gross) {
                throw new InvalidArgumentException('Approved depreciation register exceeds gross acquisition cost.');
            }

            $disposal = AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $cooperativeId)->where('asset_reference', $asset->asset_reference)
                ->where('status', 'approved')->first();
            if ($disposal !== null) {
                $rows[] = [
                    'asset_reference' => $asset->asset_reference,
                    'label' => $asset->asset_label,
                    'gross_cost' => $this->fromCents($gross),
                    'accumulated_depreciation' => $this->fromCents($depreciation),
                    'net_book_value' => '0.00',
                    'status' => 'disposed',
                    'disposal_date' => $disposal->disposal_date->format('Y-m-d'),
                ];

                continue;
            }

            $net = $gross - $depreciation;
            $grossTotal = $this->safeAdd($grossTotal, $gross);
            $depreciationTotal = $this->safeAdd($depreciationTotal, $depreciation);
            $netTotal = $this->safeAdd($netTotal, $net);
            $rows[] = [
                'asset_reference' => $asset->asset_reference,
                'label' => $asset->asset_label,
                'gross_cost' => $this->fromCents($gross),
                'accumulated_depreciation' => $this->fromCents($depreciation),
                'net_book_value' => $this->fromCents($net),
                'status' => 'active',
                'disposal_date' => null,
            ];
        }

        return [
            'cooperative_id' => $cooperativeId,
            'assets' => $rows,
            'totals' => [
                'gross_cost' => $this->fromCents($grossTotal),
                'accumulated_depreciation' => $this->fromCents($depreciationTotal),
                'net_book_value' => $this->fromCents($netTotal),
            ],
        ];
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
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
