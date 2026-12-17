<?php

declare(strict_types=1);

namespace App\Domains\Identity\SuperAdminRoot\Http\Controllers;

use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RootOperationsController
{
    public function deliveryMissions(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:awaiting_pickup,picking,delivered,cancelled'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = DeliveryMission::query()
            ->with(['carrier', 'events', 'cooperativeOrder.cooperative', 'cooperativeOrder.order.customer'])
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('status', $status))
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($builder) use ($filters): void {
                $term = '%'.trim($filters['q']).'%';
                $builder->whereHas('cooperativeOrder', fn ($sub) => $sub
                    ->where('reference', 'like', $term)
                    ->orWhereHas('order', fn ($order) => $order->where('reference', 'like', $term)));
            })
            ->latest();

        $counts = DeliveryMission::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');

        return view('super-admin-root.delivery-missions', [
            'missions' => $query->paginate(20)->withQueryString(),
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function confirmDelivery(
        Request $request,
        DeliveryMission $mission,
        DeliveryMissionService $delivery,
    ): RedirectResponse {
        $data = $request->validate([
            'collected_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $delivery->markDeliveredByRoot(
                $mission,
                $request->user(),
                (string) $data['collected_amount'],
                $data['reason'],
            );
        } catch (InventoryReservationConflict $exception) {
            report($exception);

            return redirect()->back()
                ->withErrors(['mission' => __('delivery.root_delivery_inventory_conflict')])
                ->withInput();
        }

        return redirect()
            ->route('root.backoffice.delivery-missions.index')
            ->with('success', __('root.cod_delivery_confirmed'));
    }

    public function codReceipts(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = CodReceipt::query()->with('allocations')->latest('issued_at')
            ->when($filters['from'] ?? null, fn ($builder, $date) => $builder->whereDate('issued_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($builder, $date) => $builder->whereDate('issued_at', '<=', $date))
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($builder) use ($filters): void {
                $term = '%'.trim($filters['q']).'%';
                $builder->where(function ($nested) use ($term): void {
                    $nested->where('number', 'like', $term)
                        ->orWhere('id', 'like', $term)
                        ->orWhere('customer_id', 'like', $term)
                        ->orWhere('snapshot->order_reference', 'like', $term);
                });
            });

        $receipts = $query->paginate(20)->withQueryString();
        $customers = User::query()
            ->whereIn('id', $receipts->getCollection()->pluck('customer_id')->filter()->unique())
            ->get(['id', 'display_name', 'email'])->keyBy(fn (User $user) => (string) $user->getKey());

        return view('super-admin-root.cod-receipts', compact('receipts', 'customers', 'filters'));
    }
}
