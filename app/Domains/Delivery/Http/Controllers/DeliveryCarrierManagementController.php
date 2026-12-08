<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Http\Controllers;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionAssignmentNotifier;
use App\Domains\Identity\Contracts\DeliveryCarrierAccountProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class DeliveryCarrierManagementController
{
    public function create(): View
    {
        return view('delivery.carrier.create', [
            'carrier' => DeliveryCarrier::query()->where('is_global', true)->first(),
        ]);
    }

    public function store(Request $request, DeliveryCarrierAccountProvisioner $accounts, DeliveryMissionAssignmentNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email', 'unique:delivery_carriers,contact_email'],
            'telephone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:12', 'max:128'],
        ]);

        if (DeliveryCarrier::query()->where('is_global', true)->exists()) {
            throw ValidationException::withMessages([
                'carrier' => ['La société de livraison globale est déjà configurée.'],
            ]);
        }

        $actorId = (string) $request->user()->getKey();

        DB::transaction(function () use ($data, $actorId, $accounts, $notifier): void {
            $userId = $accounts->create(
                name: $data['name'],
                email: $data['email'],
                telephone: $data['telephone'],
                temporaryPassword: $data['password'],
                createdBy: $actorId,
            );

            $carrier = DeliveryCarrier::query()->create([
                'name' => $data['name'],
                'user_id' => $userId,
                'contact_email' => $data['email'],
                'is_global' => true,
                'is_active' => true,
            ]);

            $unassignedMissions = DeliveryMission::query()->whereNull('carrier_id')->where('status', 'awaiting_pickup')->lockForUpdate()->get();
            foreach ($unassignedMissions as $mission) {
                $mission->forceFill(['carrier_id' => (string) $carrier->getKey()])->save();
                $notifier->notify($mission);
            }
        }, 3);

        return redirect()->route('root.backoffice.delivery-carrier.create')
            ->with('success', 'La société de livraison et son compte de connexion ont été créés. Le transporteur devra changer son mot de passe à la première connexion.');
    }
}
