<?php

declare(strict_types=1);

namespace App\Domains\Identity\Users\Http\Controllers;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Contracts\UserAddressLifecycleManager;
use App\Domains\Localization\Enums\MoroccanRegion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PersonalAddressController
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $user->load('primaryAddress.country');

        return view('identity.profile.address', [
            'user' => $user,
            'address' => $user->primaryAddress,
            'regions' => MoroccanRegion::values(),
            'layout' => match (true) {
                $user->hasRole('super_admin_root') => 'layouts.root',
                $user->hasRole('user') => 'layouts.user',
                default => 'layouts.admin',
            },
        ]);
    }

    public function update(Request $request, UserAddressLifecycleManager $addresses): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['required', 'string', 'in:'.implode(',', MoroccanRegion::values())],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $addresses->savePrimaryAddressForUser((string) $user->getKey(), (string) $user->getKey(), $data);

        $destination = match (true) {
            $user->hasRole('super_admin_root') => 'root.backoffice.profile.address.edit',
            $user->hasAnyRole(['cooperative_admin', 'user']) => 'backoffice.profile.edit',
            default => 'backoffice.profile.address.edit',
        };

        return redirect()
            ->route($destination)
            ->with('success', 'Votre adresse personnelle a été mise à jour.');
    }

    public function updateUser(Request $request, User $user, UserAddressLifecycleManager $addresses): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        // Cooperative administrators may edit contact details only; address
        // changes remain reserved to root and delegated super administrators.
        abort_if($actor->hasRole('cooperative_admin'), 403);

        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['required', 'string', 'in:'.implode(',', MoroccanRegion::values())],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $addresses->savePrimaryAddressForUser((string) $actor->getKey(), (string) $user->getKey(), $data);

        return back()->with('success', 'L’adresse personnelle de cet utilisateur a été mise à jour.');
    }
}
