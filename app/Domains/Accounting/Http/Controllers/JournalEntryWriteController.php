<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingJournal;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Cooperatives\Models\CooperativeSettings;
use IlluminateHttp\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;

final class JournalEntryWriteController
{
    public function create(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $chartVersionId = CooperativeSettings::query()
            ->where('cooperative_id', $cooperativeId)
            ->value('accounting_chart_version_id');
        $chart = $chartVersionId === null ? null : AccountingChartVersion::query()->find($chartVersionId);

        $accounts = $chart?->isPublished() !== true
            ? collect()
            : AccountingChartAccount::query()
                ->where('chart_version_id', $chart->getKey())
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->orderBy('code')
                ->get(['code', 'label_official_fr', 'label_official_ar', 'is_collective', 'auxiliary_type', 'operation_split_required']);

        return view('backoffice.accounting.entries.create', [
            'cooperative' => $cooperative,
            'journals' => AccountingJournal::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(),
            'accounts' => $accounts,
            'idempotencyKey' => (string) Str::ulid(),
            'defaultDate' => now()->toDateString(),
        ]);
    }

    public function store(
        Request $request,
        string $cooperativeId,
        JournalEntryPostingService $posting,
    ): RedirectResponse {
        $this->authorizedCooperative($request, $cooperativeId);

        $rawLines = $request->input('lines', []);
        $lines = is_array($rawLines)
            ? array_values(array_filter($rawLines, static function ($line): bool {
                return is_array($line) && count(array_filter(
                    $line,
                    static fn ($value): bool => $value !== null && $value !== '',
                )) > 0;
            }))
            : $rawLines;
        $request->merge(['lines' => $lines]);

        $data = $request->validate([
            'journal_code' => [
                'required',
                'string',
                'max:12',
                Rule::exists('accounting_journals', 'code')->where(
                    fn ($query) => $query->where('cooperative_id', $cooperativeId)->where('is_active', true),
                ),
            ],
            'accounting_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:160'],
            'lines' => ['required', 'array', 'min:2', 'max:100'],
            'lines.*.account_code' => ['required', 'string', 'regex:/\A\d{3,12}\z/'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'lines.*.credit' => ['nullable', 'regex:/\A\d+(?:\.\d{1,2})?\z/'],
            'lines.*.operation_category_code' => ['nullable', 'string', 'size:1'],
            'lines.*.auxiliary_type' => ['nullable', 'string', 'max:30'],
            'lines.*.auxiliary_id' => ['nullable', 'string', 'max:100'],
        ]);

        $normalizedLines = array_map(static fn (array $line): array => [
            ...$line,
            'debit' => filled($line['debit'] ?? null) ? (string) $line['debit'] : '0.00',
            'credit' => filled($line['credit'] ?? null) ? (string) $line['credit'] : '0.00',
        ], $data['lines']);

        try {
            $entry = $posting->post([
                'cooperative_id' => $cooperativeId,
                'journal_code' => $data['journal_code'],
                'accounting_date' => $data['accounting_date'],
                'currency' => 'MAD',
                'description' => $data['description'] ?? null,
                'idempotency_key' => $data['idempotency_key'],
                'created_by' => (string) $request->user()->getAuthIdentifier(),
                'lines' => $normalizedLines,
            ]);
        } catch (InvalidArgumentException|LogicException $exception) {
            throw ValidationException::withMessages(['entry' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.entries.show', [$cooperativeId, $entry->getKey()])
            ->with('status', 'L’écriture a été validée et comptabilisée en MAD.');
    }

    private function authorizedCooperative(Request $request, string $cooperativeId): Cooperative
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->hasPermission('accounting.entries.create'), 403);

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
