<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Http\Controllers;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class DeliveryCarrierManagementController
{
    public function create(): View
    {
        return view('delivery.carrier.create', [
            'carrier' => DeliveryCarrier::query()->with('user')->where('is_global', true)->first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'telephone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:12', 'max:128'],
        ]);

        if (DeliveryCarrier::query()->where('is_global', true)->exists()) {
            throw ValidationException::withMessages([
                'carrier' => ['La société de livraison globale est déjà configurée.'],
            ]);
        }

        $actorId = (string) $request->user()->getKey();

        DB::transaction(function () use ($data, $actorId): void {
            $role = Role::query()->where('slug', 'delivery_carrier')->where('is_active', true)->firstOrFail();

            $user = User::query()->create([
                'first_name' => $data['name'],
                'last_name' => 'Transporteur',
                'display_name' => $data['name'],
                'email' => $data['email'],
                'telephone' => $data['telephone'],
                'password' => Hash::make($data['password']),
                'status' => UserStatus::Active,
                'locale' => 'fr',
                'timezone' => 'Africa/Casablanca',
            ]);

            $user->forceFill([
                'email_verified_at' => now(),
                'must_change_password' => true,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ])->save();

            $user->roles()->sync([$role->getKey()]);

            $carrier = DeliveryCarrier::query()->create([
                'name' => $data['name'],
                'user_id' => (string) $user->getKey(),
                'is_global' => true,
                'is_active' => true,
            ]);

            DeliveryMission::query()->whereNull('carrier_id')->update([
                'carrier_id' => (string) $carrier->getKey(),
            ]);
        }, 3);

        return redirect()->route('root.backoffice.delivery-carrier.create')
            ->with('success', 'La société de livraison et son compte de connexion ont été créés. Le transporteur devra changer son mot de passe à la première connexion.');
    }
}
