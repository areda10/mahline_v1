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
            'return_to' => ['sometimes', 'nullable', 'string', 'max:2048'],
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

        $message = __('navigation.language_updated');
        $returnTo = $request->input('return_to');

        if (
            is_string($returnTo)
            && str_starts_with($returnTo, '/')
            && ! str_starts_with($returnTo, '//')
            && ! str_contains($returnTo, chr(92))
            && ! preg_match('/[\r\n]/', $returnTo)
            && parse_url($returnTo, PHP_URL_HOST) === null
            && parse_url($returnTo, PHP_URL_SCHEME) === null
        ) {
            return redirect()->to($returnTo)->with('success', $message);
        }

        return redirect()->route($dashboard)->with('success', $message);
    }
}
