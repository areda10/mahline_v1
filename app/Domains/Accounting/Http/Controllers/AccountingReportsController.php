<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Services\AccountingReportService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AccountingReportsController
{
    public function index(Request $request, string $cooperativeId, AccountingReportService $reports): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $request->merge([
            'starts_on' => $request->input('starts_on') ?: now()->startOfYear()->toDateString(),
            'ends_on' => $request->input('ends_on') ?: now()->toDateString(),
        ]);
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(['trial_balance', 'general_ledger'])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'account_code' => ['nullable', 'string', 'regex:/\A\d{3,12}\z/'],
            'currency' => ['nullable', 'string', 'regex:/\A[A-Z]{3}\z/'],
        ]);

        $reportType = $filters['report'] ?? 'trial_balance';
        $startsOn = $filters['starts_on'];
        $endsOn = $filters['ends_on'];
        $currency = $filters['currency'] ?? 'MAD';
        $trialBalance = $reports->trialBalance($cooperativeId, $startsOn, $endsOn, null, null, $currency);
        $generalLedger = null;

        if ($reportType === 'general_ledger' && ! empty($filters['account_code'])) {
            $generalLedger = $reports->generalLedger(
                $cooperativeId,
                $filters['account_code'],
                $startsOn,
                $endsOn,
                null,
                null,
                $currency,
            );
        }

        return view('backoffice.accounting.reports.index', [
            'cooperative' => $cooperative,
            'reportType' => $reportType,
            'startsOn' => $startsOn,
            'endsOn' => $endsOn,
            'currency' => $currency,
            'trialBalance' => $trialBalance,
            'generalLedger' => $generalLedger,
            'selectedAccountCode' => $filters['account_code'] ?? null,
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
