<?php

declare(strict_types=1);

namespace App\Domains\Identity\Users\Http\Controllers;

use App\Domains\Identity\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LocalePreferenceController
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'locale' => ['required', 'string', 'in:fr,ar,en'],
        ]);

        $user->forceFill(['locale' => $data['locale']])->save();
        app()->setLocale($data['locale']);

        $dashboard = match (true) {
            $user->hasRole('super_admin_root') => 'root.backoffice.dashboard',
            $user->hasRole('customer') => 'customer.dashboard',
            $user->hasRole('user') => 'user.dashboard',
            $user->hasRole('delivery_carrier') => 'delivery.missions.index',
            default => 'backoffice.dashboard',
        };

        return redirect()
            ->route($dashboard)
            ->with('success', __('navigation.language_updated'));
    }
}
