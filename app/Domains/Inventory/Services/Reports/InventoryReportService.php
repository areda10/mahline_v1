<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services\Reports;

use App\Core\Foundation\Services\BaseService;
use App\Domains\Cooperatives\Contracts\CooperativeIdentityReference;
use App\Domains\Inventory\Models\InventoryAlertEpisode;
use App\Domains\Inventory\Models\InventoryCountSession;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryQuarantine;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Models\InventoryStockThreshold;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Shared\Contracts\ActorContextProvider;
use App\Shared\Contracts\SuperAdminCooperativeAssignmentReader;
use App\Shared\DTOs\ActorContext;
use App\Shared\Pdf\PdfPageNumbering;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\View;

final class InventoryReportService extends BaseService
{
    public function __construct(
        private readonly ActorContextProvider $actors,
        private readonly SuperAdminCooperativeAssignmentReader $assignments,
        private readonly CheckoutCatalog $catalog,
        private readonly CooperativeIdentityReference $cooperatives,
    ) {}

    public function pdf(string $cooperativeId, string $actorId): string
    {
        $actor = $this->actors->forUserId($actorId);
        $simplified = $this->authorize($actor, $cooperativeId);

        $stockModels = InventoryStock::query()
            ->where('cooperative_id', $cooperativeId)
            ->orderBy('stockable_type')
            ->orderBy('stockable_id')
            ->get();
        $thresholds = $simplified
            ? collect()
            : InventoryStockThreshold::query()
                ->whereIn('stock_id', $stockModels->modelKeys())
                ->pluck('low_stock_threshold', 'stock_id');

        $stocks = $stockModels
            ->map(function (InventoryStock $stock) use ($simplified, $thresholds): array {
                $available = $stock->availablePieces();
                $threshold = $thresholds->get((string) $stock->getKey());

                $row = [
                    'stockable_type' => match ((string) $stock->stockable_type) {
                        'product' => __('operations.stock_report_product_type'), 'variant' => __('operations.stock_report_variant_type'), default => (string) $stock->stockable_type
                    },
                    'stockable_id' => $stock->stockable_id,
                    'stockable_name' => $this->stockableName((string) $stock->stockable_type, (string) $stock->stockable_id),
                    'unit_code' => 'u',
                    'status' => $available <= 0
                        ? __('operations.stock_report_out_of_stock')
                        : (! $simplified && $threshold !== null && (int) $threshold > 0 && $available <= (int) $threshold
                            ? __('operations.stock_report_low_stock')
                            : __('operations.stock_report_in_stock')),
                ];

                if (! $simplified) {
                    $row += [
                        'quantity_on_hand' => (string) $stock->quantity_on_hand,
                        'quantity_reserved' => (string) $stock->quantity_reserved,
                        'quantity_quarantined' => (string) $stock->quantity_quarantined,
                        'quantity_quarantine_authorized' => (string) $stock->quantity_quarantine_authorized,
                        'available_quantity' => (string) $available,
                        'low_stock_threshold' => $threshold === null ? '—' : (string) $threshold,
                    ];
                }

                return $row;
            })->all();

        $data = [
            'cooperativeId' => $cooperativeId,
            'cooperativeName' => $this->cooperatives->displayName($cooperativeId) ?? __('operations.stock_report_cooperative_unavailable'),
            'generatedAt' => now(),
            'simplified' => $simplified,
            'stocks' => $stocks,
            'movements' => [],
            'alerts' => [],
            'countSessions' => [],
            'quarantines' => [],
        ];

        if (! $simplified) {
            $data['reportCounts'] = [
                'movements' => InventoryMovement::query()->where('cooperative_id', $cooperativeId)->count(),
                'alerts' => InventoryAlertEpisode::query()
                    ->whereIn('stock_id', InventoryStock::query()->where('cooperative_id', $cooperativeId)->select('id'))
                    ->count(),
                'countSessions' => InventoryCountSession::query()->where('cooperative_id', $cooperativeId)->count(),
                'quarantines' => InventoryQuarantine::query()->where('cooperative_id', $cooperativeId)->count(),
            ];

            $data['movements'] = InventoryMovement::query()
                ->where('cooperative_id', $cooperativeId)
                ->with(['stock', 'actor'])
                ->latest('occurred_at')
                ->limit(5000)
                ->get()
                ->each(function (InventoryMovement $movement): void {
                    $movement->setAttribute('stockable_name', $movement->stock === null
                        ? __('operations.stock_report_product_unavailable')
                        : $this->stockableName((string) $movement->stock->stockable_type, (string) $movement->stock->stockable_id));

                    $actor = $movement->actor;
                    $actorName = $actor?->display_name;
                    if (! is_string($actorName) || trim($actorName) === '') {
                        $actorName = trim(implode(' ', array_filter([
                            $actor?->first_name,
                            $actor?->last_name,
                        ], static fn ($part): bool => is_string($part) && trim($part) !== '')));
                    }
                    $movement->setAttribute('actor_name', $actorName !== '' ? $actorName : '—');
                });
            $stockIds = InventoryStock::query()->where('cooperative_id', $cooperativeId)->pluck('id');
            $data['alerts'] = InventoryAlertEpisode::query()
                ->with('stock')
                ->whereIn('stock_id', $stockIds)
                ->latest('triggered_at')
                ->limit(1000)
                ->get();
            $data['countSessions'] = InventoryCountSession::query()
                ->with(['items' => static fn ($query) => $query->with('stock')->orderBy('created_at')])
                ->where('cooperative_id', $cooperativeId)
                ->latest('started_at')
                ->limit(100)
                ->get()
                ->each(function (InventoryCountSession $session): void {
                    foreach ($session->items as $item) {
                        $item->setAttribute('stockable_name', $item->stock === null
                            ? __('operations.stock_report_product_unavailable')
                            : $this->stockableName((string) $item->stock->stockable_type, (string) $item->stock->stockable_id));
                    }
                });
            $data['quarantines'] = InventoryQuarantine::query()
                ->with('stock')
                ->where('cooperative_id', $cooperativeId)
                ->latest('received_at')
                ->limit(1000)
                ->get()
                ->each(function (InventoryQuarantine $quarantine): void {
                    $quarantine->setAttribute('stockable_name', $quarantine->stock === null
                        ? __('operations.stock_report_product_unavailable')
                        : $this->stockableName((string) $quarantine->stock->stockable_type, (string) $quarantine->stock->stockable_id));
                });
        }

        $data['logoDataUri'] = $this->logoDataUri();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(View::make('inventory.reports.pdf', $data)->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        PdfPageNumbering::add($dompdf);

        return $dompdf->output();
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('images/branding/mahline-logo.jpg');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if (! is_string($contents) || $contents === '') {
            return null;
        }

        // Embed the local asset so Dompdf does not depend on browser-relative paths.
        return 'data:image/jpeg;base64,'.base64_encode($contents);
    }

    private function stockableName(string $type, string $id): string
    {
        $reference = $this->catalog->resolveForInventory($type, $id);

        return $reference === null
            ? __('operations.stock_report_product_unavailable')
            : $reference->productName.($reference->variantLabel !== null ? ' · '.$reference->variantLabel : '')
                .($reference->referenceValue !== null ? ' · '.rtrim(rtrim((string) $reference->referenceValue, '0'), '.').' '.$reference->unitCode : '');
    }

    private function authorize(ActorContext $actor, string $cooperativeId): bool
    {
        if (! $actor->authorized) {
            throw new AuthorizationException('The actor is not authorized to access Inventory reports.');
        }

        if ($actor->hasRole('user')) {
            if (! $actor->hasPermission('inventory.reports.view') || $actor->cooperativeId !== $cooperativeId) {
                throw new AuthorizationException('The actor cannot access this cooperative Inventory report.');
            }

            return true;
        }

        if (! $actor->hasPermission('inventory.reports.export')) {
            throw new AuthorizationException('The actor cannot export Inventory reports.');
        }

        if ($actor->hasRole('super_admin_root')) {
            return false;
        }
        if ($actor->hasRole('cooperative_admin') && $actor->cooperativeId === $cooperativeId) {
            return false;
        }
        if ($actor->hasRole('super_admin') && $this->assignments->isAssigned($actor->id, $cooperativeId)) {
            return false;
        }

        throw new AuthorizationException('The actor is outside the cooperative scope.');
    }
}
