<?php

declare(strict_types=1);

namespace App\Domains\Notifications\Http\Controllers;

use App\Core\Foundation\Http\Controllers\BaseController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class NotificationCenterController extends BaseController
{
    public function index(): View
    {
        $user = Auth::user();
        $notifications = $user->notifications()->latest()->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function open(string $notificationId): RedirectResponse
    {
        $notification = Auth::user()->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $destination = data_get($notification->data, 'url');
        $path = is_string($destination) ? parse_url($destination, PHP_URL_PATH) : null;
        $query = is_string($destination) ? parse_url($destination, PHP_URL_QUERY) : null;
        $fragment = is_string($destination) ? parse_url($destination, PHP_URL_FRAGMENT) : null;

        // Notifications can contain absolute links created under an old local
        // hostname (localhost vs LAN IP). Keep only a safe same-site path so
        // the browser retains the current host's session cookie.
        if (! is_string($path) || $path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return redirect()->route('notifications.index')
                ->with('success', 'Notification marquée comme lue.');
        }

        $target = $path;
        if (is_string($query) && $query !== '') {
            $target .= '?'.$query;
        }
        if (is_string($fragment) && $fragment !== '') {
            $target .= '#'.$fragment;
        }

        return redirect()->to($target);
    }

    public function markRead(string $notificationId): RedirectResponse
    {
        $notification = Auth::user()->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notification marquée comme lue.');
    }

    public function markAllRead(): RedirectResponse
    {
        Auth::user()->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return back()->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }
}
