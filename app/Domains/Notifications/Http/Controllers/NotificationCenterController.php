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

        // Older suborder lifecycle notifications may store only the parent order URL.
        // When their payload contains the exact cooperative suborder ID, rebuild
        // the canonical deep link instead of sending customers to an ambiguous view.
        if (
            in_array(data_get($notification->data, 'event'), ['order.ready_for_shipment', 'order.preparation_started', 'order.shipped', 'order.delivered', 'order.suborder_cancelled', 'order.customer_cancelled'], true)
            && is_string(data_get($notification->data, 'order_id'))
            && data_get($notification->data, 'order_id') !== ''
            && is_string(data_get($notification->data, 'cooperative_order_id'))
            && data_get($notification->data, 'cooperative_order_id') !== ''
        ) {
            $destination = route(
                'customer.orders.show',
                data_get($notification->data, 'order_id'),
                absolute: false,
            ).'#cooperative-order-'.data_get($notification->data, 'cooperative_order_id');
        } else {
            $destination = data_get($notification->data, 'url');
        }
        $path = is_string($destination) ? parse_url($destination, PHP_URL_PATH) : null;
        $query = is_string($destination) ? parse_url($destination, PHP_URL_QUERY) : null;
        $fragment = is_string($destination) ? parse_url($destination, PHP_URL_FRAGMENT) : null;
        $destinationHost = is_string($destination) ? parse_url($destination, PHP_URL_HOST) : null;

        // Accept relative URLs, the current host, and historical localhost
        // links. Never turn an arbitrary external URL into a local redirect.
        $normalizedHost = is_string($destinationHost) ? strtolower($destinationHost) : null;
        $allowedHosts = [strtolower(request()->getHost()), 'localhost', '127.0.0.1', '::1'];
        $isLocalPrivateIp = is_string($normalizedHost) && filter_var($normalizedHost, FILTER_VALIDATE_IP) !== false
            && filter_var($normalizedHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        $hasUntrustedHost = is_string($normalizedHost)
            && ! in_array($normalizedHost, $allowedHosts, true)
            && ! $isLocalPrivateIp;

        if (
            $hasUntrustedHost
            || ! is_string($path)
            || $path === ''
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            // Browsers normalize backslashes as URL separators. Reject them,
            // including encoded leading separators, to prevent scheme-relative redirects.
            || str_contains($path, '\\\\')
            || preg_match('/^\\/(?:%2f|%5c)/i', $path) === 1
        ) {
            return redirect()->route('notifications.index')
                ->with('success', __('notifications.marked_read'));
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

        return back()->with('success', __('notifications.notification_marked_read'));
    }

    public function markAllRead(): RedirectResponse
    {
        Auth::user()->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return back()->with('success', __('notifications.all_marked_read'));
    }
}
