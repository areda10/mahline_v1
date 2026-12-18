<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Notifications;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Notifications\Http\Controllers\NotificationCenterController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

final class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_the_authenticated_users_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownNotification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'order_status_changed',
            'data' => ['title' => 'Commande mise à jour'],
        ]);
        $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'order_status_changed',
            'data' => ['title' => 'Notification privée'],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->index();

        $this->assertTrue($response->getData()['notifications']->getCollection()->contains('id', $ownNotification->getKey()));
        $this->assertSame(1, $response->getData()['notifications']->total());
    }

    public function test_notification_bell_shows_the_authenticated_users_unread_count(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_order_update',
            'data' => ['title' => 'Commande expédiée'],
        ]);
        $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'private_event',
            'data' => ['title' => 'Notification privée'],
        ]);

        Auth::login($owner);

        $html = view('notifications._bell')->render();

        $this->assertStringContainsString('mahline-notification-icon', $html);
        $this->assertStringContainsString('Notifications, 1 non lue(s)', $html);
        $this->assertStringContainsString('Commande expédiée', $html);
        $this->assertStringNotContainsString('Notification privée', $html);
    }

    public function test_notification_bell_preview_is_localized_and_uses_inline_end_for_rtl(): void
    {
        $owner = User::factory()->create();
        Auth::login($owner);

        app()->setLocale('en');
        $english = view('notifications._bell')->render();

        $this->assertStringContainsString('Recent notifications', $english);
        $this->assertStringContainsString('No notifications yet.', $english);
        $this->assertStringNotContainsString('Notifications récentes', $english);

        app()->setLocale('ar');
        $arabic = view('notifications._bell')->render();

        $this->assertStringContainsString('الإشعارات الأخيرة', $arabic);
        $this->assertStringContainsString('لا توجد إشعارات حتى الآن.', $arabic);
        $this->assertStringContainsString('inset-inline-end:0', $arabic);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $notification = $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'private_event',
            'data' => ['title' => 'Privé'],
        ]);

        Auth::login($owner);

        $this->expectException(ModelNotFoundException::class);

        app(NotificationCenterController::class)->markRead($notification->getKey());
    }

    public function test_mark_all_read_updates_only_the_authenticated_users_unread_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownNotification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'own_event',
            'data' => ['title' => 'À lire'],
        ]);
        $otherNotification = $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'other_event',
            'data' => ['title' => 'À conserver'],
        ]);

        Auth::login($owner);

        app(NotificationCenterController::class)->markAllRead();

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_opening_notification_marks_it_read_and_redirects_using_current_host_path(): void
    {
        $owner = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_order_update',
            'data' => [
                'title' => 'Commande mise à jour',
                'url' => 'http://localhost:8000/customer/orders/01h00000000000000000000000',
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(url('/customer/orders/01h00000000000000000000000'), $response->getTargetUrl());
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_notification_created_on_a_private_lan_ip_uses_the_current_host(): void
    {
        $owner = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_order_update',
            'data' => [
                'title' => 'Votre commande est prête à être livrée',
                'url' => 'http://192.168.11.145:8000/customer/orders/01h00000000000000000000000',
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(url('/customer/orders/01h00000000000000000000000'), $response->getTargetUrl());
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_notification_with_backslash_based_external_destination_returns_to_notification_center(): void
    {
        $owner = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_notice',
            'data' => [
                'title' => 'Notice',
                'url' => '/\\\\evil.example/phishing',
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(route('notifications.index'), $response->getTargetUrl());
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_notification_without_internal_destination_returns_to_notification_center(): void
    {
        $owner = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_notice',
            'data' => ['title' => 'Notice', 'url' => 'https://untrusted.example/phishing'],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(route('notifications.index'), $response->getTargetUrl());
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_legacy_ready_notification_targets_its_exact_cooperative_suborder(): void
    {
        $owner = User::factory()->create();
        $orderId = '01h00000000000000000000000';
        $cooperativeOrderId = '01h00000000000000000000001';
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'order_ready_for_shipment',
            'data' => [
                'event' => 'order.ready_for_shipment',
                'order_id' => $orderId,
                'cooperative_order_id' => $cooperativeOrderId,
                'url' => '/customer/orders/'.$orderId,
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(
            url('/customer/orders/'.$orderId.'#cooperative-order-'.$cooperativeOrderId),
            $response->getTargetUrl(),
        );
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_legacy_preparation_notification_targets_its_exact_cooperative_suborder(): void
    {
        $owner = User::factory()->create();
        $orderId = '01h00000000000000000000000';
        $cooperativeOrderId = '01h00000000000000000000001';
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'order_preparation_started',
            'data' => [
                'event' => 'order.preparation_started',
                'order_id' => $orderId,
                'cooperative_order_id' => $cooperativeOrderId,
                'url' => 'http://localhost/customer/orders/'.$orderId,
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(
            url('/customer/orders/'.$orderId.'#cooperative-order-'.$cooperativeOrderId),
            $response->getTargetUrl(),
        );
    }

    public function test_opening_legacy_delivery_lifecycle_notification_targets_its_exact_suborder(): void
    {
        $owner = User::factory()->create();
        $orderId = '01h00000000000000000000000';
        $cooperativeOrderId = '01h00000000000000000000001';
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer_order_lifecycle',
            'data' => [
                'event' => 'order.delivered',
                'order_id' => $orderId,
                'cooperative_order_id' => $cooperativeOrderId,
                'url' => '/customer/orders/'.$orderId,
            ],
        ]);

        Auth::login($owner);

        $response = app(NotificationCenterController::class)->open($notification->getKey());

        $this->assertSame(
            url('/customer/orders/'.$orderId.'#cooperative-order-'.$cooperativeOrderId),
            $response->getTargetUrl(),
        );
    }

    public function test_notification_routes_include_delivery_carrier_role(): void
    {
        $route = app('router')->getRoutes()->getByName('notifications.index');

        $this->assertNotNull($route);
        $this->assertContains(
            'role:super_admin_root,super_admin,cooperative_admin,user,customer,delivery_carrier',
            $route->gatherMiddleware(),
        );
    }

    public function test_user_cannot_open_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $notification = $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'private_event',
            'data' => [
                'title' => 'Privé',
                'url' => '/notifications',
            ],
        ]);

        Auth::login($owner);

        $this->expectException(ModelNotFoundException::class);

        app(NotificationCenterController::class)->open($notification->getKey());
    }
}
