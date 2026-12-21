<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingJournal;
use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class JournalEntryReadController
{
    public function index(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $filters = $request->validate([
            'journal_code' => [
                'nullable', 'string', 'max:12',
                Rule::exists('accounting_journals', 'code')->where('cooperative_id', $cooperativeId),
            ],
            'period_id' => [
                'nullable', 'string',
                Rule::exists('accounting_periods', 'id')->where('cooperative_id', $cooperativeId),
            ],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => array_values(array_filter([
                'nullable',
                'date_format:Y-m-d',
                $request->filled('from_date') ? 'after_or_equal:from_date' : null,
            ])),
            'account_code' => ['nullable', 'regex:/\A\d{3,12}\z/'],
            'status' => ['nullable', Rule::in(['posted', 'draft'])],
        ]);

        $entries = JournalEntry::query()
            ->where('cooperative_id', $cooperativeId)
            ->when($filters['journal_code'] ?? null, fn ($query, $code) => $query->where('journal_code', $code))
            ->when($filters['period_id'] ?? null, function ($query, $periodId) use ($cooperativeId): void {
                $period = AccountingPeriod::query()
                    ->where('cooperative_id', $cooperativeId)
                    ->whereKey($periodId)
                    ->firstOrFail();
                $query->whereBetween('accounting_date', [
                    $period->starts_on->toDateString(),
                    $period->ends_on->toDateString(),
                ]);
            })
            ->when($filters['from_date'] ?? null, fn ($query, $date) => $query->whereDate('accounting_date', '>=', $date))
            ->when($filters['to_date'] ?? null, fn ($query, $date) => $query->whereDate('accounting_date', '<=', $date))
            ->when($filters['account_code'] ?? null, fn ($query, $code) => $query->whereHas(
                'lines',
                fn ($lines) => $lines->where('account_code', $code),
            ))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->withCount('lines')
            ->orderByDesc('accounting_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('backoffice.accounting.entries.index', [
            'cooperative' => $cooperative,
            'entries' => $entries,
            'journals' => AccountingJournal::query()
                ->where('cooperative_id', $cooperativeId)
                ->orderBy('code')
                ->get(),
            'periods' => AccountingPeriod::query()
                ->where('cooperative_id', $cooperativeId)
                ->orderByDesc('starts_on')
                ->get(),
            'filters' => $filters,
        ]);
    }

    public function export(Request $request, string $cooperativeId): StreamedResponse
    {
        $this->authorizedCooperative($request, $cooperativeId);
        $filters = $request->validate([
            'journal_code' => [
                'nullable', 'string', 'max:12',
                Rule::exists('accounting_journals', 'code')->where('cooperative_id', $cooperativeId),
            ],
            'period_id' => [
                'nullable', 'string',
                Rule::exists('accounting_periods', 'id')->where('cooperative_id', $cooperativeId),
            ],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => array_values(array_filter([
                'nullable', 'date_format:Y-m-d',
                $request->filled('from_date') ? 'after_or_equal:from_date' : null,
            ])),
            'account_code' => ['nullable', 'regex:/\\A\\d{3,12}\\z/'],
            'status' => ['nullable', Rule::in(['posted', 'draft'])],
        ]);

        $query = JournalEntry::query()
            ->where('cooperative_id', $cooperativeId)
            ->when($filters['journal_code'] ?? null, fn ($query, $code) => $query->where('journal_code', $code))
            ->when($filters['period_id'] ?? null, function ($query, $periodId) use ($cooperativeId): void {
                $period = AccountingPeriod::query()->where('cooperative_id', $cooperativeId)->whereKey($periodId)->firstOrFail();
                $query->whereBetween('accounting_date', [$period->starts_on->toDateString(), $period->ends_on->toDateString()]);
            })
            ->when($filters['from_date'] ?? null, fn ($query, $date) => $query->whereDate('accounting_date', '>=', $date))
            ->when($filters['to_date'] ?? null, fn ($query, $date) => $query->whereDate('accounting_date', '<=', $date))
            ->when($filters['account_code'] ?? null, fn ($query, $code) => $query->whereHas('lines', fn ($lines) => $lines->where('account_code', $code)))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->withCount('lines')
            ->orderBy('accounting_date')
            ->orderBy('id');

        Log::info('Accounting journal entries exported.', [
            'cooperative_id' => $cooperativeId,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'filters' => $filters,
        ]);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            fwrite($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, [
                'Date comptable', 'Journal', 'Numéro', 'Libellé écriture',
                'N° ligne', 'Compte PCSC', 'Libellé ligne', 'Type auxiliaire',
                'Référence auxiliaire', 'Débit', 'Crédit', 'Devise', 'État',
            ], ';', '"', chr(92));

            $query->chunk(500, static function ($entries) use ($output): void {
                $entries->load('lines');

                foreach ($entries as $entry) {
                    foreach ($entry->lines as $line) {
                        $cells = [
                            $entry->accounting_date->format('Y-m-d'),
                            $entry->journal_code,
                            $entry->entry_number ?? '',
                            $entry->description ?? '',
                            (string) $line->line_number,
                            $line->account_code,
                            $line->description ?? '',
                            $line->auxiliary_type ?? '',
                            $line->auxiliary_id ?? '',
                            (string) $line->debit,
                            (string) $line->credit,
                            $entry->currency,
                            $entry->status,
                        ];

                        // Only text columns are formula-escaped; numeric amounts stay numeric in spreadsheets.
                        foreach ([1, 2, 3, 5, 6, 7, 8, 11, 12] as $index) {
                            if (preg_match('/^[\\s]*[=+@\\-]/u', $cells[$index]) === 1) {
                                $cells[$index] = "'".$cells[$index];
                            }
                        }

                        fputcsv($output, $cells, ';', '"', chr(92));
                    }
                }
            });

            fclose($output);
        }, 'mahline-ecritures-comptables-'.$cooperativeId.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function show(Request $request, string $cooperativeId, string $entryId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $entry = JournalEntry::query()
            ->where('cooperative_id', $cooperativeId)
            ->whereKey($entryId)
            ->with(['lines', 'reversedEntry', 'reversal'])
            ->firstOrFail();

        return view('backoffice.accounting.entries.show', [
            'cooperative' => $cooperative,
            'entry' => $entry,
        ]);
    }

    private function authorizedCooperative(Request $request, string $cooperativeId): Cooperative
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->hasPermission('accounting.reports.view'), 403);

        if ($actor->hasRole('cooperative_admin')) {
            abort_unless($actor->cooperativeId() === $cooperativeId, 403);
        } elseif ($actor->hasRole('super_admin')) {
            abort_unless($actor->cooperatives()->whereKey($cooperativeId)->exists(), 403);
        } else {
            abort_unless($actor->hasRole('super_admin_root'), 403);
        }

        return Cooperative::query()->whereKey($cooperativeId)->firstOrFail();
    }
}
