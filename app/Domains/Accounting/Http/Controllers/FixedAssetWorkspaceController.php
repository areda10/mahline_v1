<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Services\PcscFixedAssetLedgerReconciliationService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class FixedAssetWorkspaceController
{
    public function index(Request $request, string $cooperativeId, PcscFixedAssetLedgerReconciliationService $ledger): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $filters = $request->validate([
            'as_of_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $asOfDate = $filters['as_of_date'] ?? null;

        $positions = $ledger->approvedAssetPositions($cooperativeId, $asOfDate);

        return view('backoffice.accounting.fixed-assets.index', [
            'cooperative' => $cooperative,
            'positions' => $positions,
            'asOfDate' => $asOfDate,
            'pending' => [
                'acquisitions' => AccountingFixedAssetAcquisition::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'depreciations' => AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'impairments' => AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'disposals' => AccountingFixedAssetDisposal::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
            ],
        ]);
    }

    public function reconciliation(Request $request, string $cooperativeId, PcscFixedAssetLedgerReconciliationService $ledger): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $filters = $request->validate([
            'as_of_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $asOfDate = $filters['as_of_date'] ?? null;

        return view('backoffice.accounting.fixed-assets.reconciliation', [
            'cooperative' => $cooperative,
            'asOfDate' => $asOfDate,
            'registerAudit' => $ledger->reconcileApprovedRegisters($cooperativeId),
            'balances' => $ledger->reconcileApprovedRegisterBalances($cooperativeId, $asOfDate),
        ]);
    }

    private function authorizedCooperative(Request $request, string $cooperativeId): Cooperative
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->hasPermission('accounting.fixed_assets.view'), 403);

        $query = Cooperative::query()->whereKey($cooperativeId);

        if ($actor->hasRole('cooperative_admin')) {
            abort_unless($actor->cooperativeId() === $cooperativeId, 403);
        } elseif ($actor->hasRole('super_admin')) {
            $assigned = $actor->cooperatives()->whereKey($cooperativeId)->exists();
            abort_unless($assigned, 403);
        } else {
            abort_unless($actor->hasRole('super_admin_root'), 403);
        }

        return $query->firstOrFail();
    }
}
