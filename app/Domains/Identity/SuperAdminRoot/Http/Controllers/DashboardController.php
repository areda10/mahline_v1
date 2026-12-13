<?php

declare(strict_types=1);

namespace App\Domains\Identity\SuperAdminRoot\Http\Controllers;

use App\Domains\Audit\Models\AuditEvent;
use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Products\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class DashboardController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        abort_unless($user?->hasRole('super_admin_root'), 403);

        // Apply the account locale before rendering the shared Root layout.
        if (is_string($user->locale) && in_array($user->locale, ['fr', 'ar', 'en'], true)) {
            app()->setLocale($user->locale);
        }

        $cooperativeStatuses = $this->countByStatus(Cooperative::class, CooperativeStatus::cases());
        $userStatuses = $this->countByStatus(User::class, UserStatus::cases());

        $usersByRole = collect(['super_admin_root', 'super_admin', 'cooperative_admin', 'user', 'customer', 'delivery_carrier'])
            ->mapWithKeys(fn (string $role): array => [
                $role => User::query()->whereHas(
                    'roles',
                    fn ($query) => $query->where('slug', $role),
                )->count(),
            ]);

        // Count parent order records directly: one customer order remains one,
        // even when it is split into several cooperative suborders.
        $ordersTotal = Order::query()->count();
        $subordersTotal = CooperativeOrder::query()->count();
        $pendingSubordersTotal = CooperativeOrder::query()
            ->where('status', CooperativeOrderStatus::AWAITING_COOPERATIVE)
            ->count();
        $pendingOrdersTotal = CooperativeOrder::query()
            ->where('status', CooperativeOrderStatus::AWAITING_COOPERATIVE)
            ->distinct('order_id')
            ->count('order_id');

        $deliveredSubordersTotal = CooperativeOrder::query()
            ->where('status', CooperativeOrderStatus::DELIVERED)
            ->count();
        $deliveredOrdersTotal = CooperativeOrder::query()
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('cooperative_orders as delivered_suborders')
                    ->whereColumn('delivered_suborders.order_id', 'cooperative_orders.order_id')
                    ->where('delivered_suborders.status', CooperativeOrderStatus::DELIVERED);
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('cooperative_orders as unfinished_suborders')
                    ->whereColumn('unfinished_suborders.order_id', 'cooperative_orders.order_id')
                    ->where('unfinished_suborders.status', '!=', CooperativeOrderStatus::DELIVERED);
            })
            ->distinct('order_id')
            ->count('order_id');

        $recentActivities = AuditEvent::query()
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get(['id', 'event_key', 'actor_id', 'subject_type', 'subject_id', 'occurred_at']);
        $recentActivityActors = User::query()
            ->whereIn('id', $recentActivities->pluck('actor_id')->filter()->unique())
            ->get(['id', 'display_name', 'email'])
            ->keyBy(fn (User $user): string => (string) $user->getKey());

        return view('super-admin-root.dashboard', [
            'recentActivityActors' => $recentActivityActors,
            'cooperativeTotal' => Cooperative::query()->count(),
            'ordersTotal' => $ordersTotal,
            'subordersTotal' => $subordersTotal,
            'pendingOrdersTotal' => $pendingOrdersTotal,
            'pendingSubordersTotal' => $pendingSubordersTotal,
            'deliveredOrdersTotal' => $deliveredOrdersTotal,
            'deliveredSubordersTotal' => $deliveredSubordersTotal,
            'cooperativeStatuses' => $cooperativeStatuses,
            'userTotal' => User::query()->count(),
            'userStatuses' => $userStatuses,
            'unverifiedUsers' => User::query()->whereNull('email_verified_at')->count(),
            'usersByRole' => $usersByRole,
            'catalogTotal' => Catalog::query()->count(),
            'activeCatalogTotal' => Catalog::query()->where('is_active', true)->count(),
            'productTotal' => Product::query()->count(),
            'activeProductTotal' => Product::query()->where('is_active', true)->count(),
            'categoryTotal' => Category::query()->count(),
            'globalCategoryTotal' => Category::query()->whereNull('cooperative_id')->count(),
            'localCategoryTotal' => Category::query()->whereNotNull('cooperative_id')->count(),
            'recentActivities' => $recentActivities,
        ]);
    }

    public function orders(Request $request): View
    {
        $user = $request->user();

        abort_unless($user?->hasRole('super_admin_root'), 403);

        if (is_string($user->locale) && in_array($user->locale, ['fr', 'ar', 'en'], true)) {
            app()->setLocale($user->locale);
        }

        $suborders = CooperativeOrder::query()
            ->with('cooperative')
            ->get(['id', 'order_id', 'cooperative_id', 'status']);

        $subordersByCooperative = $suborders->groupBy('cooperative_id');
        $cooperatives = Cooperative::query()->orderBy('name')->get(['id', 'name']);
        $cooperativeNames = $cooperatives->mapWithKeys(
            fn (Cooperative $cooperative): array => [(string) $cooperative->getKey() => $cooperative->name],
        );

        // The actual parent-order-to-cooperative map lets the dashboard distinguish
        // orders exclusive to one cooperative from orders split across cooperatives.
        $cooperativesByOrder = $suborders->groupBy('order_id')->map(
            fn (Collection $rows) => $rows->pluck('cooperative_id')->map(fn ($id): string => (string) $id)->unique()->values(),
        );
        $orderReferences = Order::query()
            ->whereIn('id', $suborders->pluck('order_id')->unique())
            ->get(['id', 'reference'])
            ->keyBy(fn (Order $order): string => (string) $order->getKey());

        $cooperativeOrderStats = $cooperatives
            ->map(function (Cooperative $cooperative) use ($subordersByCooperative, $cooperativesByOrder): array {
                $cooperativeId = (string) $cooperative->getKey();
                $rows = $subordersByCooperative->get($cooperativeId, collect());
                $receivedOrderIds = $rows->pluck('order_id')->map(fn ($id): string => (string) $id)->unique();
                $exclusiveOrders = $receivedOrderIds->filter(
                    fn (string $orderId): bool => $cooperativesByOrder->get($orderId, collect())->count() === 1,
                )->count();
                $sharedOrders = $receivedOrderIds->count() - $exclusiveOrders;
                $delivered = $rows->where('status', CooperativeOrderStatus::DELIVERED)->count();

                return [
                    'cooperative' => $cooperative->name,
                    'orders_received' => $receivedOrderIds->count(),
                    'exclusive_orders' => $exclusiveOrders,
                    'shared_orders' => $sharedOrders,
                    'suborders_received' => $rows->count(),
                    'delivered' => $delivered,
                    'delivery_rate' => $rows->isEmpty() ? 0 : round(($delivered / $rows->count()) * 100, 1),
                ];
            })
            ->values();

        $realOrderDistribution = $cooperativesByOrder->map(
            function (Collection $cooperativeIds, $orderId) use ($suborders, $cooperativeNames, $orderReferences): array {
                $orderRows = $suborders->where('order_id', $orderId);

                return [
                    'reference' => $orderReferences->get((string) $orderId)?->reference ?? (string) $orderId,
                    'cooperatives' => $cooperativeIds->map(
                        fn (string $cooperativeId): string => $cooperativeNames->get($cooperativeId, 'Coopérative inconnue'),
                    )->implode(', '),
                    'cooperative_count' => $cooperativeIds->count(),
                    'suborders_count' => $orderRows->count(),
                ];
            }
        )->values();

        // Unified Root order lifecycle: every suborder status is represented,
        // including closed outcomes, with a filter and status counters.
        $statusLabels = [
            CooperativeOrderStatus::AWAITING_COOPERATIVE->value => 'En attente coopérative',
            CooperativeOrderStatus::CONFIRMED->value => 'Confirmée',
            CooperativeOrderStatus::REFUSED->value => 'Refusée',
            CooperativeOrderStatus::EXPIRED->value => 'Expirée',
            CooperativeOrderStatus::PREPARING->value => 'En préparation',
            CooperativeOrderStatus::READY_FOR_SHIPMENT->value => 'Prête à expédier',
            CooperativeOrderStatus::SHIPPED->value => 'En livraison',
            CooperativeOrderStatus::DELIVERED->value => 'Livrée',
            CooperativeOrderStatus::RETURNED->value => 'Retournée (V2)',
            CooperativeOrderStatus::CANCELLED->value => 'Annulée',
        ];
        $statusCounts = CooperativeOrder::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $parentStatusLabels = [
            OrderStatus::AWAITING_COOPERATIVES->value => 'Attente des coopératives',
            OrderStatus::PARTIALLY_CONFIRMED->value => 'Partiellement confirmée',
            OrderStatus::CONFIRMED->value => 'Confirmée',
            OrderStatus::PARTIALLY_REFUSED->value => 'Partiellement refusée',
            OrderStatus::REFUSED->value => 'Refusée',
            OrderStatus::PREPARING->value => 'En préparation',
            OrderStatus::PARTIALLY_SHIPPED->value => 'Partiellement expédiée',
            OrderStatus::SHIPPED->value => 'Expédiée',
            OrderStatus::COMPLETED->value => 'Terminée / livrée',
            OrderStatus::PARTIALLY_CANCELLED->value => 'Partiellement annulée',
            OrderStatus::CANCELLED->value => 'Annulée',
        ];
        $parentStatusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $selectedParentStatus = (string) $request->query('order_status', 'all');
        if ($selectedParentStatus !== 'all' && ! array_key_exists($selectedParentStatus, $parentStatusLabels)) {
            $selectedParentStatus = 'all';
        }
        $selectedStatus = (string) $request->query('status', 'all');
        if ($selectedStatus !== 'all' && ! array_key_exists($selectedStatus, $statusLabels)) {
            $selectedStatus = 'all';
        }
        $lifecycleQuery = CooperativeOrder::query()
            ->with(['cooperative', 'order.customer', 'deliveryMission.carrier', 'deliveryMission.events'])
            ->when($selectedStatus !== 'all', fn ($query) => $query->where('status', $selectedStatus))
            ->latest('created_at');
        $lifecycleSuborders = $lifecycleQuery->paginate(25, ['*'], 'lifecycle_page')->withQueryString();
        $lifecycleOrders = Order::query()
            ->with(['customer', 'cooperativeOrders' => fn ($query) => $query->with('cooperative')->orderBy('created_at')])
            ->whereHas('cooperativeOrders')
            ->when($selectedParentStatus !== 'all', fn ($query) => $query->where('status', $selectedParentStatus))
            ->latest('created_at')
            ->paginate(15, ['*'], 'lifecycle_orders_page')
            ->withQueryString();

        $popularItems = OrderItem::query()
            ->whereHas('cooperativeOrder')
            ->get(['product_snapshot', 'quantity', 'unit', 'status'])
            ->groupBy(function (OrderItem $item): string {
                $snapshot = $item->product_snapshot ?? [];

                return implode('|', [
                    (string) ($snapshot['product_id'] ?? $snapshot['product_name'] ?? 'article'),
                    (string) ($snapshot['variant_id'] ?? ''),
                    (string) ($snapshot['unit'] ?? $item->unit),
                ]);
            })
            ->map(function (Collection $items): array {
                $snapshot = $items->first()->product_snapshot ?? [];
                $quantity = $items->sum(fn (OrderItem $item): float => (float) $item->quantity);

                return [
                    'name' => (string) ($snapshot['product_name'] ?? 'Article sans nom'),
                    'variant' => $snapshot['variant_label'] ?? null,
                    'unit' => (string) ($snapshot['unit_label'] ?? $snapshot['unit'] ?? $items->first()->unit),
                    'unit_code' => (string) ($snapshot['unit'] ?? $items->first()->unit),
                    'quantity' => $quantity,
                    'orders' => $items->count(),
                ];
            })
            ->sortByDesc('quantity')
            ->take(10)
            ->values();

        return view('super-admin-root.orders-dashboard', [
            'ordersTotal' => Order::query()->count(),
            'ordersReceivedTotal' => $suborders->pluck('order_id')->unique()->count(),
            'realOrderDistribution' => $realOrderDistribution,
            'subordersTotal' => $suborders->count(),
            'deliveredTotal' => $suborders->where('status', CooperativeOrderStatus::DELIVERED)->count(),
            'cooperativeOrderStats' => $cooperativeOrderStats,
            'statusLabels' => $statusLabels,
            'statusCounts' => $statusCounts,
            'selectedStatus' => $selectedStatus,
            'parentStatusLabels' => $parentStatusLabels,
            'parentStatusCounts' => $parentStatusCounts,
            'selectedParentStatus' => $selectedParentStatus,
            'lifecycleSuborders' => $lifecycleSuborders,
            'lifecycleOrders' => $lifecycleOrders,
            'popularItems' => $popularItems,
        ]);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, \\BackedEnum>  $statuses
     * @return Collection<string, int>
     */
    private function countByStatus(string $model, array $statuses): Collection
    {
        return collect($statuses)->mapWithKeys(
            fn (\BackedEnum $status): array => [
                (string) $status->value => $model::query()
                    ->where('status', $status->value)
                    ->count(),
            ],
        );
    }
}
