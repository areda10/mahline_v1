<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Http\Controllers;

use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionReconciliationService;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DeliveryMissionController
{
    public function index(
        Request $request,
        OrderDeliveryDetailsReader $detailsReader,
        DeliveryMissionReconciliationService $reconciliation,
    ): View {
        $carrier = $this->carrierFor($request);
        $reconciliation->synchronize($carrier);

        $missions = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->orderByRaw("CASE status WHEN 'awaiting_pickup' THEN 0 WHEN 'picking' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(15);

        $details = $detailsReader->forSuborders($missions->getCollection()->pluck('cooperative_order_id')->map(static fn ($id): string => (string) $id)->all());

        return view('delivery.missions.index', compact('missions', 'details'));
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

    public function picking(Request $request, string $missionId, DeliveryMissionService $service): RedirectResponse
    {
        $mission = $this->missionFor($request, $missionId);
        $service->markPicked($mission, (string) $request->user()->getKey());

        return redirect()->route('delivery.missions.show', $mission)->with('success', 'Prise en charge enregistrée.');
    }

    public function delivered(Request $request, string $missionId, DeliveryMissionService $service, OrderDeliveryDetailsReader $detailsReader): RedirectResponse
    {
        $data = $request->validate([
            'collected_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $mission = $this->missionFor($request, $missionId);
        $delivered = $service->markDelivered($mission, (string) $request->user()->getKey(), (string) $data['collected_amount']);
        $details = $detailsReader->forSuborders([(string) $delivered->cooperative_order_id])[(string) $delivered->cooperative_order_id] ?? abort(404);

        event(new DeliveryCodCollected([
            'order_id' => $details->orderId,
            'cooperative_order_id' => $details->cooperativeOrderId,
            'cooperative_id' => $details->cooperativeId,
            'customer_id' => $details->customerId,
            'order_reference' => $details->orderReference,
            'cooperative_order_reference' => $details->cooperativeOrderReference,
            'expected_amount' => (string) $delivered->cod_expected_amount,
            'collected_amount' => (string) $delivered->cod_collected_amount,
            'expected_suborder_count' => $details->cooperativeOrderCount,
            'items_subtotal' => $details->itemsSubtotal,
            'delivery_fee' => $details->deliveryFee,
            'grand_total' => $details->grandTotal,
            'items' => $details->items,
        ]));

        return redirect()->route('delivery.missions.show', $mission)->with('success', 'Livraison et encaissement COD enregistrés.');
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
