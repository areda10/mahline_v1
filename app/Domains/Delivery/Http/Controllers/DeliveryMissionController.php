<?php

declare(strict_types=1);

namespace App\\Domains\\Delivery\\Http\\Controllers;

use App\\Domains\\Delivery\\Models\\DeliveryCarrier;
use App\\Domains\\Delivery\\Models\\DeliveryMission;
use App\\Domains\\Delivery\\Services\\DeliveryMissionService;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

final class DeliveryMissionController
{
    public function index(Request $request): View
    {
        $carrier = $this->carrierFor($request);

        $missions = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->with(['cooperativeOrder.order.customer', 'cooperativeOrder.cooperative'])
            ->orderByRaw("CASE status WHEN 'awaiting_pickup' THEN 0 WHEN 'picking' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('delivery.missions.index', compact('missions'));
    }

    public function show(Request $request, string $missionId): View
    {
        $carrier = $this->carrierFor($request);
        $mission = DeliveryMission::query()
            ->where('carrier_id', (string) $carrier->getKey())
            ->whereKey($missionId)
            ->with([
                'cooperativeOrder.order.customer',
                'cooperativeOrder.cooperative',
                'cooperativeOrder.items',
                'events.actor',
            ])
            ->firstOrFail();

        return view('delivery.missions.show', compact('mission'));
    }

    public function picking(Request $request, string $missionId, DeliveryMissionService $service): RedirectResponse
    {
        $mission = $this->missionFor($request, $missionId);
        $service->markPicked($mission, $request->user());

        return redirect()->route('delivery.missions.show', $mission)->with('success', 'Prise en charge enregistrée.');
    }

    public function delivered(Request $request, string $missionId, DeliveryMissionService $service): RedirectResponse
    {
        $data = $request->validate([
            'collected_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $mission = $this->missionFor($request, $missionId);
        $service->markDelivered($mission, $request->user(), (string) $data['collected_amount']);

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
