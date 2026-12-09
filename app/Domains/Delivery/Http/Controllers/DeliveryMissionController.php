<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Http\Controllers;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionPdfService;
use App\Domains\Delivery\Services\DeliveryMissionReconciliationService;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class DeliveryMissionController
{
    public function index(
        Request $request,
        OrderDeliveryDetailsReader $detailsReader,
        DeliveryMissionReconciliationService $reconciliation,
    ): View {
        $carrier = $this->carrierFor($request);
        $reconciliation->synchronize($carrier);

        $statusLabels = [
            'awaiting_pickup' => __('delivery.status.awaiting_pickup'),
            'picking' => __('delivery.status.picking'),
            'delivered' => __('delivery.status.delivered'),
            'cancelled' => __('delivery.cancelled'),
        ];
        $status = (string) $request->query('status', 'awaiting_pickup');
        if (! array_key_exists($status, $statusLabels)) {
            $status = 'awaiting_pickup';
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $counts = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $missionsQuery = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->whereExists(function ($subquery) use ($like): void {
                    $subquery->selectRaw('1')
                        ->from('cooperative_orders as delivery_cooperative_orders')
                        ->leftJoin('orders as delivery_orders', 'delivery_orders.id', '=', 'delivery_cooperative_orders.order_id')
                        ->leftJoin('cooperatives as delivery_cooperatives', 'delivery_cooperatives.id', '=', 'delivery_cooperative_orders.cooperative_id')
                        ->leftJoin('users as delivery_customers', 'delivery_customers.id', '=', 'delivery_orders.customer_id')
                        ->whereColumn('delivery_cooperative_orders.id', 'delivery_missions.cooperative_order_id')
                        ->where(function ($matches) use ($like): void {
                            $matches->where('delivery_cooperative_orders.reference', 'like', $like)
                                ->orWhere('delivery_orders.reference', 'like', $like)
                                ->orWhere('delivery_cooperatives.name', 'like', $like)
                                ->orWhere('delivery_customers.first_name', 'like', $like)
                                ->orWhere('delivery_customers.last_name', 'like', $like)
                                ->orWhere('delivery_customers.display_name', 'like', $like)
                                ->orWhere('delivery_customers.telephone', 'like', $like);
                        });
                });
            })
            ->when(! empty($filters['from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->orderByDesc('created_at');

        $missions = $missionsQuery->paginate(15)->withQueryString();
        $details = $detailsReader->forSuborders($missions->getCollection()->pluck('cooperative_order_id')->map(static fn ($id): string => (string) $id)->all());

        return view('delivery.missions.index', [
            'missions' => $missions,
            'details' => $details,
            'status' => $status,
            'statusLabels' => $statusLabels,
            'counts' => $counts,
            'filters' => $filters,
            'search' => $search,
        ]);
    }

    public function show(Request $request, string $missionId, OrderDeliveryDetailsReader $detailsReader): View
    {
        $carrier = $this->carrierFor($request);
        $mission = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->whereKey($missionId)
            ->with('events')
            ->firstOrFail();

        $details = $detailsReader->forSuborders([(string) $mission->cooperative_order_id])[(string) $mission->cooperative_order_id] ?? abort(404);

        return view('delivery.missions.show', compact('mission', 'details'));
    }

    public function pdf(
        Request $request,
        string $missionId,
        OrderDeliveryDetailsReader $detailsReader,
        DeliveryMissionPdfService $pdf,
    ): Response {
        $carrier = $this->carrierFor($request);
        $mission = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->whereKey($missionId)
            ->where('status', 'delivered')
            ->firstOrFail();

        $details = $detailsReader->forSuborders([(string) $mission->cooperative_order_id])[(string) $mission->cooperative_order_id] ?? abort(404);
        $content = $pdf->render($mission, $details);
        $reference = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $details->cooperativeOrderReference);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bon-livraison-'.$reference.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function picking(Request $request, string $missionId, DeliveryMissionService $service): RedirectResponse
    {
        $mission = $this->missionFor($request, $missionId);

        try {
            $service->markPicked($mission, (string) $request->user()->getKey());
        } catch (InventoryReservationConflict $exception) {
            report($exception);

            return redirect()->route('delivery.missions.show', $mission)
                ->withErrors(['mission' => __('delivery.pickup_inventory_conflict')]);
        }

        return redirect()->route('delivery.missions.show', $mission)->with('success', __('delivery.pickup_recorded'));
    }

    public function delivered(Request $request, string $missionId, DeliveryMissionService $service): RedirectResponse
    {
        $data = $request->validate([
            'collected_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $mission = $this->missionFor($request, $missionId);
        $service->markDelivered($mission, (string) $request->user()->getKey(), (string) $data['collected_amount']);

        return redirect()->route('delivery.missions.show', $mission)->with('success', __('delivery.delivery_cod_recorded'));
    }

    private function carrierFor(Request $request): DeliveryCarrier
    {
        return DeliveryCarrier::query()
            ->where('user_id', (string) $request->user()->getKey())
            ->where('is_global', true)
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function missionFor(Request $request, string $missionId): DeliveryMission
    {
        $carrier = $this->carrierFor($request);

        return DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->whereKey($missionId)
            ->firstOrFail();
    }
}
