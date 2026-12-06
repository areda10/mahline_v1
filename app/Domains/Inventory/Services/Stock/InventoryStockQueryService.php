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

    /** @return list<array<string, string>> */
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
        ))->all();
    }

    /** @return array<string, string> */
    public function show(string $stockId, string $actorId): array
    {
        $actor = $this->actors->forUserId($actorId);
        $stock = InventoryStock::query()->findOrFail($stockId);
        $this->authorizeCooperative($actor, (string) $stock->cooperative_id);

        $threshold = InventoryStockThreshold::query()
            ->where('stock_id', $stock->getKey())
            ->value('low_stock_threshold');

        return $this->present($stock, $threshold === null ? null : (string) $threshold);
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
    private function present(InventoryStock $stock, ?string $lowStockThreshold = null): array
    {
        $available = $stock->active_count_session_id !== null ? 0 : max(0,
            $this->milli($stock->quantity_on_hand)
            - $this->milli($stock->quantity_reserved_normal)
            - $this->milli($stock->quantity_quarantined)
            + $this->milli($stock->quantity_quarantine_authorized)
            - $this->milli($stock->quantity_reserved_quarantine)
        );

        $reference = $this->catalog->resolveForInventory((string) $stock->stockable_type, (string) $stock->stockable_id);
        $stockableName = $reference === null
            ? 'Produit indisponible'
            : $reference->productName.($reference->variantLabel !== null ? ' · '.$reference->variantLabel : '')
                .($reference->referenceValue !== null ? ' · '.rtrim(rtrim((string) $reference->referenceValue, '0'), '.').' '.$reference->unitCode : '');

        $thresholdMilli = $lowStockThreshold === null ? null : $this->milli($lowStockThreshold);
        $status = $available <= 0
            ? 'Rupture de stock'
            : ($thresholdMilli !== null && $thresholdMilli > 0 && $available <= $thresholdMilli
                ? 'Stock faible'
                : 'En stock');

        return [
            'id' => (string) $stock->getKey(),
            'cooperative_id' => (string) $stock->cooperative_id,
            'cooperative_name' => $this->cooperatives->displayName((string) $stock->cooperative_id) ?? 'Coopérative indisponible',
            'stockable_type' => (string) $stock->stockable_type,
            'stockable_id' => (string) $stock->stockable_id,
            'stockable_name' => $stockableName,
            'primary_image_url' => $this->primaryImageUrl($stock),
            // Inventory quantities are physical article counts; the content unit remains in the product reference above.
            'unit_code' => 'u',
            'available_quantity' => rtrim(rtrim(number_format($available / 1000, 3, '.', ''), '0'), '.'),
            'available_pieces' => rtrim(rtrim(number_format($available / 1000, 3, '.', ''), '0'), '.'),
            'low_stock_threshold' => $lowStockThreshold === null ? '' : rtrim(rtrim((string) $lowStockThreshold, '0'), '.'),
            'status' => $status,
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

    private function milli(string|int|float $value): int
    {
        $formatted = (string) $value;
        [$whole, $fraction] = array_pad(explode('.', $formatted, 2), 2, '0');

        return ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0');
    }
}
