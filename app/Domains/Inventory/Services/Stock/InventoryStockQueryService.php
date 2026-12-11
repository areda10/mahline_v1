<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services\Stock;

use App\Core\Foundation\Services\BaseService;
use App\Domains\Cooperatives\Contracts\CooperativeIdentityReference;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Models\InventoryStockThreshold;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductVariant;
use App\Shared\Contracts\ActorContextProvider;
use App\Shared\Contracts\SuperAdminCooperativeAssignmentReader;
use App\Shared\DTOs\ActorContext;
use Illuminate\Auth\Access\AuthorizationException;

final class InventoryStockQueryService extends BaseService
{
    public function __construct(
        private readonly ActorContextProvider $actors,
        private readonly SuperAdminCooperativeAssignmentReader $assignments,
        private readonly CheckoutCatalog $catalog,
        private readonly CooperativeIdentityReference $cooperatives,
    ) {}

    /** @return list<array<string, string>> Stock quantities are visible to authorized cooperative members. */
    public function index(string $actorId, ?string $cooperativeId = null): array
    {
        $actor = $this->actors->forUserId($actorId);
        $cooperativeIds = $this->authorizedCooperatives($actor, $cooperativeId);

        $query = InventoryStock::query()->orderBy('cooperative_id')->orderBy('stockable_type')->orderBy('stockable_id');
        if ($cooperativeIds !== null) {
            $query->whereIn('cooperative_id', $cooperativeIds);
        }

        $stocks = $query->get();
        $thresholds = InventoryStockThreshold::query()
            ->whereIn('stock_id', $stocks->modelKeys())
            ->pluck('low_stock_threshold', 'stock_id');

        return $stocks->map(fn (InventoryStock $stock): array => $this->present(
            $stock,
            $thresholds->get((string) $stock->getKey()),
            $actor->hasRole('user'),
        ))->all();
    }

    /** @return array<string, string> Stock quantities are visible to authorized cooperative members. */
    public function show(string $stockId, string $actorId): array
    {
        $actor = $this->actors->forUserId($actorId);
        $stock = InventoryStock::query()->findOrFail($stockId);
        $this->authorizeCooperative($actor, (string) $stock->cooperative_id);

        $threshold = InventoryStockThreshold::query()
            ->where('stock_id', $stock->getKey())
            ->value('low_stock_threshold');

        return $this->present(
            $stock,
            $threshold === null ? null : (string) $threshold,
            $actor->hasRole('user'),
        );
    }

    /** @return list<string>|null Null means global root scope. */
    private function authorizedCooperatives(ActorContext $actor, ?string $requestedCooperativeId): ?array
    {
        if (! $actor->authorized || ! $actor->hasPermission('inventory.stock.view')) {
            throw new AuthorizationException('The actor cannot view Inventory stock status.');
        }

        if ($actor->hasRole('super_admin_root')) {
            return $requestedCooperativeId === null ? null : [$requestedCooperativeId];
        }

        if ($requestedCooperativeId !== null) {
            $this->authorizeCooperative($actor, $requestedCooperativeId);

            return [$requestedCooperativeId];
        }

        if ($actor->hasRole('super_admin')) {
            return $this->assignments->cooperativeIdsFor($actor->id);
        }

        if (($actor->hasRole('cooperative_admin') || $actor->hasRole('user')) && $actor->cooperativeId !== null) {
            return [$actor->cooperativeId];
        }

        throw new AuthorizationException('A cooperative scope is required to view Inventory stock status.');
    }

    private function authorizeCooperative(ActorContext $actor, string $cooperativeId): void
    {
        if (! $actor->authorized || ! $actor->hasPermission('inventory.stock.view')) {
            throw new AuthorizationException('The actor cannot view Inventory stock status.');
        }

        if ($actor->hasRole('super_admin_root')) {
            return;
        }

        if (($actor->hasRole('cooperative_admin') || $actor->hasRole('user'))
            && $actor->cooperativeId === $cooperativeId) {
            return;
        }

        if ($actor->hasRole('super_admin') && $this->assignments->isAssigned($actor->id, $cooperativeId)) {
            return;
        }

        throw new AuthorizationException('The actor is outside the cooperative stock visibility scope.');
    }

    /** @return array<string, string> */
    private function present(InventoryStock $stock, ?string $lowStockThreshold = null, bool $hideThreshold = false): array
    {
        $available = $stock->availablePieces();

        $reference = $this->catalog->resolveForInventory((string) $stock->stockable_type, (string) $stock->stockable_id);
        $stockableName = $reference === null
            ? __('operations.stock_report_product_unavailable')
            : $reference->productName.($reference->variantLabel !== null ? ' · '.$reference->variantLabel : '')
                .($reference->referenceValue !== null ? ' · '.rtrim(rtrim((string) $reference->referenceValue, '0'), '.').' '.$reference->unitCode : '');

        $thresholdPieces = $lowStockThreshold === null ? null : (int) $lowStockThreshold;
        $statusKey = $available <= 0
            ? 'out_of_stock'
            : ($thresholdPieces !== null && $thresholdPieces > 0 && $available <= $thresholdPieces
                ? 'low_stock'
                : 'in_stock');
        $status = match ($statusKey) {
            'out_of_stock' => __('operations.stock_report_out_of_stock'),
            'low_stock' => __('operations.stock_report_low_stock'),
            default => __('operations.stock_report_in_stock'),
        };

        return [
            'id' => (string) $stock->getKey(),
            'cooperative_id' => (string) $stock->cooperative_id,
            'cooperative_name' => $this->cooperatives->displayName((string) $stock->cooperative_id) ?? __('operations.stock_report_cooperative_unavailable'),
            'stockable_type' => (string) $stock->stockable_type,
            'stockable_id' => (string) $stock->stockable_id,
            'stockable_name' => $stockableName,
            'primary_image_url' => $this->primaryImageUrl($stock),
            // Inventory quantities are physical article counts; the content unit remains in the product reference above.
            'unit_code' => 'u',
            'available_quantity' => (string) $available,
            'available_pieces' => (string) $available,
            'low_stock_threshold' => $hideThreshold || $lowStockThreshold === null ? '' : (string) $thresholdPieces,
            'status' => $status,
            'status_key' => $statusKey,
        ];
    }

    private function primaryImageUrl(InventoryStock $stock): string
    {
        $productId = (string) $stock->stockable_id;

        if ($stock->stockable_type === 'variant') {
            $productId = (string) (ProductVariant::withTrashed()
                ->whereKey($stock->stockable_id)
                ->value('product_id') ?? '');
        }

        if ($productId === '') {
            return '';
        }

        $product = Product::withTrashed()
            ->with('primaryImage')
            ->whereKey($productId)
            ->where('cooperative_id', $stock->cooperative_id)
            ->first();

        $image = $product?->primaryImage;

        return $image === null
            ? ''
            : route('media.variant', ['media' => $image, 'variant' => 'medium']);
    }
}
