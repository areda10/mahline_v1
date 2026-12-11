<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Cooperatives\Contracts\CooperativeIdentityReference;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Contracts\InventorySecurityReportManager;
use App\Domains\Inventory\Services\Counts\InventoryCountQueryService;
use App\Domains\Inventory\Services\Quarantine\InventoryQuarantineQueryService;
use App\Domains\Inventory\Services\Stock\InventoryStockQueryService;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Shared\Contracts\ActorContextProvider;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class InventoryWorkspaceController
{
    public function __invoke(
        Request $request,
        InventoryStockQueryService $stocks,
        InventoryCountQueryService $counts,
        InventoryQuarantineQueryService $quarantines,
        InventorySecurityReportManager $securityReports,
        ActorContextProvider $actors,
        CheckoutCatalog $catalog,
        CooperativeIdentityReference $cooperatives,
    ): View {
        $actorId = (string) $request->user()->getKey();
        $stockRows = $stocks->index($actorId);
        $cooperativeIds = collect($stockRows)
            ->pluck('cooperative_id')
            ->unique()
            ->values();

        $sessions = $cooperativeIds
            ->flatMap(fn (string $cooperativeId): array => $counts->sessionsForCooperative($cooperativeId, $actorId))
            ->sortByDesc('started_at')
            ->values()
            ->all();

        $actor = $actors->forUserId($actorId);
        $canSelectCooperative = $actor->hasAnyRole(['super_admin_root', 'super_admin']);
        $assignedCooperativeIds = $actor->hasRole('super_admin')
            ? $request->user()->cooperatives()->pluck('cooperatives.id')->map(static fn ($id): string => (string) $id)->all()
            : [];
        $rootCooperatives = $canSelectCooperative
            ? Cooperative::query()
                ->visibleTo($request->user(), $assignedCooperativeIds)
                ->where('status', CooperativeStatus::ACTIVE)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();
        $initializedStockKeys = collect($stockRows)
            ->mapWithKeys(fn (array $stock): array => [
                implode('|', [
                    (string) $stock['cooperative_id'],
                    (string) $stock['stockable_type'],
                    (string) $stock['stockable_id'],
                ]) => true,
            ]);
        $uninitializedOptionsFor = static function (string $cooperativeId) use ($catalog, $initializedStockKeys): array {
            return collect($catalog->inventoryOptionsForCooperative($cooperativeId))
                ->reject(fn (array $option): bool => $initializedStockKeys->has(implode('|', [
                    $cooperativeId,
                    (string) $option['type'],
                    (string) $option['id'],
                ])))
                ->values()
                ->all();
        };
        $inventoryOptionsByCooperative = $rootCooperatives->mapWithKeys(
            fn (Cooperative $cooperative): array => [
                (string) $cooperative->getKey() => $uninitializedOptionsFor((string) $cooperative->getKey()),
            ],
        )->all();
        $isManager = $actor->hasRole('super_admin_root')
            || $actor->hasRole('super_admin')
            || $actor->hasRole('cooperative_admin');
        $canManageQuarantine = $actor->authorized
            && $isManager
            && $actor->hasPermission('inventory.quarantine.manage');
        $quarantineRows = $canManageQuarantine
            ? $cooperativeIds
                ->flatMap(fn (string $cooperativeId): array => $quarantines->index($cooperativeId, $actorId))
                ->values()
                ->all()
            : [];
        $visibleSecurityReports = $securityReports->visibleReports($actorId);
        $visibleSecurityReports->each(fn ($report) => $report->setAttribute(
            'cooperative_name',
            $cooperatives->displayName((string) $report->cooperative_id) ?? __('operations.stock_report_cooperative_unavailable'),
        ));

        return view('backoffice.inventory.index', [
            'stocks' => $stockRows,
            'stocksByCooperative' => collect($stockRows)->groupBy('cooperative_id'),
            'cooperativeIds' => $cooperativeIds->all(),
            'countSessions' => $sessions,
            'canCreateCount' => $actor->authorized && $isManager && $actor->hasPermission('inventory.count.create'),
            'canReceiveStock' => $actor->authorized && $isManager && $actor->hasPermission('inventory.stock.receive'),
            'canAdjustStock' => $actor->authorized && $isManager && $actor->hasPermission('inventory.stock.adjust'),
            'canManageThreshold' => $actor->authorized && $isManager && $actor->hasPermission('inventory.threshold.manage'),
            'canInitializeStock' => $actor->authorized && $isManager && $actor->hasPermission('inventory.stock.initialize'),
            'canManageQuarantine' => $canManageQuarantine,
            'quarantines' => $quarantineRows,
            'securityReports' => $visibleSecurityReports,
            'canCreateSecurityReport' => $actor->authorized && $actor->hasPermission('inventory.security_reports.create'),
            'canManageSecurityReports' => $actor->authorized && $isManager && $actor->hasPermission('inventory.security_reports.manage'),
            'defaultCooperativeId' => (string) ($actor->cooperativeId ?? ''),
            'defaultCooperativeName' => $actor->cooperativeId !== null
                ? ($cooperatives->displayName($actor->cooperativeId) ?? __('operations.stock_report_cooperative_unavailable'))
                : null,
            'inventoryOptions' => $actor->cooperativeId !== null
                ? $uninitializedOptionsFor($actor->cooperativeId)
                : [],
            'rootCooperatives' => $rootCooperatives,
            'inventoryOptionsByCooperative' => $inventoryOptionsByCooperative,
        ]);
    }
}
