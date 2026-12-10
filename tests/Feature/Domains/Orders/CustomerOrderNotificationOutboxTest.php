<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Jobs\DeliverCustomerOrderNotification;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Notifications\CustomerOrderCancelledNotification;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use App\Domains\Orders\Notifications\OrderPreparationStartedNotification;
use App\Domains\Orders\Notifications\OrderReadyForShipmentNotification;
use App\Domains\Orders\Services\CustomerOrderNotificationOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CustomerOrderNotificationOutboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_customer_created_event_is_idempotent_and_tracks_each_channel(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);

        DB::transaction(function () use ($customer, $order): void {
            $outbox = app(CustomerOrderNotificationOutbox::class);
            $outbox->record($customer, $order, 'order.created');
            $outbox->record($customer, $order, 'order.created');
        });

        $this->assertDatabaseCount('customer_order_notification_outbox', 2);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'order_id' => (string) $order->getKey(),
            'event' => 'order.created',
            'channel' => 'database',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'recipient_id' => (string) $customer->getKey(),
            'order_id' => (string) $order->getKey(),
            'event' => 'order.created',
            'channel' => 'mail',
            'status' => 'pending',
        ]);
    }

    public function test_preparation_event_is_recorded_for_database_channel_only(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-PREP-001',
            'status' => 'preparing',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);

        app(CustomerOrderNotificationOutbox::class)->record(
            $customer,
            $order,
            'order.preparation_started',
            $suborder,
        );

        $this->assertDatabaseCount('customer_order_notification_outbox', 1);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'event' => 'order.preparation_started',
            'cooperative_order_id' => (string) $suborder->getKey(),
            'channel' => 'database',
            'status' => 'pending',
        ]);
    }

    public function test_shipped_and_delivered_events_track_database_and_mail_independently(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-SHIPPED-001',
            'status' => 'shipped',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);

        $outbox = app(CustomerOrderNotificationOutbox::class);
        $outbox->record($customer, $order, 'order.shipped', $suborder);
        $outbox->record($customer, $order, 'order.delivered', $suborder);

        $this->assertDatabaseCount('customer_order_notification_outbox', 4);
        foreach (['order.shipped', 'order.delivered'] as $event) {
            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'event' => $event,
                'channel' => 'database',
                'status' => 'pending',
            ]);
            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'event' => $event,
                'channel' => 'mail',
                'status' => 'pending',
            ]);
        }
    }

    public function test_publisher_queues_due_outbox_rows_and_marks_them_queued(): void
    {
        Queue::fake();
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');

        $this->artisan('orders:publish-customer-notification-outbox')
            ->assertSuccessful();

        Queue::assertPushed(DeliverCustomerOrderNotification::class, 2);
        $this->assertSame(
            2,
            DB::table('customer_order_notification_outbox')->where('status', 'queued')->count(),
        );
    }

    public function test_job_delivers_one_channel_and_marks_only_that_outbox_row_sent(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');

        $row = DB::table('customer_order_notification_outbox')
            ->where('channel', 'database')
            ->first();
        DB::table('customer_order_notification_outbox')
            ->where('id', $row->id)
            ->update(['status' => 'queued']);

        (new DeliverCustomerOrderNotification((string) $row->id))->handle();

        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'id' => $row->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'dispatch_key' => hash('sha256', implode('|', [
                (string) $customer->getKey(),
                'order.created',
                (string) $order->getKey(),
                'mail',
            ])),
            'status' => 'pending',
        ]);
        Notification::assertSentTo($customer, CustomerOrderLifecycleNotification::class);
    }

    public function test_job_delivers_preparation_and_ready_events_as_customer_notifications(): void
    {
        Notification::fake();

        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-FULFILLMENT-001',
            'status' => 'ready_for_shipment',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);

        $outbox = app(CustomerOrderNotificationOutbox::class);
        $outbox->record($customer, $order, 'order.preparation_started', $suborder);
        $outbox->record($customer, $order, 'order.ready_for_shipment', $suborder);

        $rows = DB::table('customer_order_notification_outbox')->orderBy('event')->get();
        foreach ($rows as $row) {
            DB::table('customer_order_notification_outbox')
                ->where('id', $row->id)
                ->update(['status' => 'queued']);

            (new DeliverCustomerOrderNotification((string) $row->id))->handle();

            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'id' => $row->id,
                'status' => 'sent',
            ]);
        }

        Notification::assertSentTo($customer, OrderPreparationStartedNotification::class);
        Notification::assertSentTo($customer, OrderReadyForShipmentNotification::class);
    }

    public function test_job_delivers_customer_cancellation_event_with_the_recorded_reason(): void
    {
        Notification::fake();

        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-CANCELLED-001',
            'status' => 'cancelled',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);
        $reason = 'Le client demande l’annulation.';

        app(CustomerOrderNotificationOutbox::class)->record(
            $customer,
            $order,
            'order.customer_cancelled',
            $suborder,
            $reason,
        );

        $rows = DB::table('customer_order_notification_outbox')->orderBy('channel')->get();
        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            DB::table('customer_order_notification_outbox')
                ->where('id', $row->id)
                ->update(['status' => 'queued']);

            (new DeliverCustomerOrderNotification((string) $row->id))->handle();

            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'id' => $row->id,
                'status' => 'sent',
            ]);
        }

        Notification::assertSentToTimes($customer, CustomerOrderCancelledNotification::class, 2);
        Notification::assertSentTo(
            $customer,
            CustomerOrderCancelledNotification::class,
            static fn (CustomerOrderCancelledNotification $notification, array $channels): bool => $notification->toDatabase($customer)['cancellation_reason'] === $reason,
        );
    }

    public function test_root_suborder_cancellation_event_is_delivered_on_each_recorded_channel(): void
    {
        Notification::fake();

        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-ROOT-CANCEL-001',
            'status' => 'cancelled',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);

        app(CustomerOrderNotificationOutbox::class)->record(
            $customer,
            $order,
            'order.suborder_cancelled',
            $suborder,
        );

        $rows = DB::table('customer_order_notification_outbox')
            ->where('event', 'order.suborder_cancelled')
            ->orderBy('channel')
            ->get();

        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            DB::table('customer_order_notification_outbox')
                ->where('id', $row->id)
                ->update(['status' => 'queued']);

            (new DeliverCustomerOrderNotification((string) $row->id))->handle();

            $this->assertDatabaseHas('customer_order_notification_outbox', [
                'id' => $row->id,
                'status' => 'sent',
            ]);
        }

        Notification::assertSentToTimes($customer, CustomerOrderLifecycleNotification::class, 2);
    }

    public function test_lifecycle_notification_uses_the_recipient_locale_for_all_lifecycle_events(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['locale' => 'en']);

        $order = $this->createOrder($customer);
        $cooperative = Cooperative::factory()->active()->create();
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'NOTICE-LOCALE-001',
            'status' => 'cancelled',
            'items_subtotal' => '20.00',
            'delivery_fee' => '0.00',
            'grand_total' => '20.00',
        ]);

        $cases = [
            ['order.confirmed', 'notifications.order_confirmed_title', 'notifications.order_confirmed_message', null, 'Your order has been confirmed'],
            ['order.shipped', 'notifications.order_shipped_title', 'notifications.order_shipped_message', $suborder, 'Your sub-order has been handed over'],
            ['order.delivered', 'notifications.order_delivered_title', 'notifications.order_delivered_message', $suborder, 'Your sub-order has been delivered'],
            ['order.suborder_cancelled', 'notifications.order_suborder_cancelled_title', 'notifications.order_suborder_cancelled_message', $suborder, 'Part of your order has been cancelled'],
        ];

        foreach ($cases as [$event, $title, $message, $relatedSuborder, $expectedTitle]) {
            $notification = new CustomerOrderLifecycleNotification(
                $order,
                $event,
                $title,
                $message,
                $relatedSuborder,
            );

            $payload = $notification->toDatabase($customer);

            $this->assertSame($expectedTitle, $payload['title']);
        }

        $customer->forceFill(['locale' => 'ar']);
        $arabicNotification = new CustomerOrderLifecycleNotification(
            $order,
            'order.suborder_cancelled',
            'notifications.order_suborder_cancelled_title',
            'notifications.order_suborder_cancelled_message',
            $suborder,
        );

        $this->assertSame(
            'تم إلغاء جزء من طلبك',
            $arabicNotification->toDatabase($customer)['title'],
        );
    }

    public function test_legacy_serialized_lifecycle_notification_without_suborder_property_is_safe(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);

        // Simulate a queued notification serialized before the optional
        // cooperativeOrder property existed in its current form.
        $reflection = new \ReflectionClass(CustomerOrderLifecycleNotification::class);
        /** @var CustomerOrderLifecycleNotification $notification */
        $notification = $reflection->newInstanceWithoutConstructor();

        foreach ([
            'order' => $order,
            'event' => 'order.created',
            'title' => 'notifications.order_created_title',
            'message' => 'notifications.order_created_message',
        ] as $property => $value) {
            $reflection->getProperty($property)->setValue($notification, $value);
        }

        $databasePayload = $notification->toDatabase($customer);
        $mailMessage = $notification->toMail($customer);

        $this->assertNull($databasePayload['cooperative_order_id']);
        $this->assertNull($databasePayload['cooperative_order_reference']);
        $this->assertStringContainsString((string) $order->reference, $databasePayload['order_reference']);
        $this->assertInstanceOf(MailMessage::class, $mailMessage);
    }



    public function test_repeated_publishers_do_not_enqueue_a_recently_queued_row_twice(): void
    {
        Queue::fake();
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');

        $this->artisan('orders:publish-customer-notification-outbox')->assertSuccessful();
        $this->artisan('orders:publish-customer-notification-outbox')->assertSuccessful();

        Queue::assertPushed(DeliverCustomerOrderNotification::class, 2);
        $this->assertSame(
            2,
            DB::table('customer_order_notification_outbox')->where('status', 'queued')->count(),
        );
    }

    public function test_job_never_reclaims_a_row_already_owned_by_an_active_lease(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');
        $row = DB::table('customer_order_notification_outbox')->where('channel', 'database')->first();
        $token = (string) Str::uuid();

        DB::table('customer_order_notification_outbox')->where('id', $row->id)->update([
            'status' => 'sending',
            'lease_token' => $token,
            'lease_expires_at' => now()->addMinutes(3),
        ]);

        (new DeliverCustomerOrderNotification((string) $row->id))->handle();

        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'id' => $row->id,
            'status' => 'sending',
            'lease_token' => $token,
        ]);
        Notification::assertNothingSent();
    }

    public function test_publisher_recovers_only_expired_sending_leases(): void
    {
        Queue::fake();
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');
        $rows = DB::table('customer_order_notification_outbox')->orderBy('channel')->get();

        $active = $rows[0];
        $expired = $rows[1];
        DB::table('customer_order_notification_outbox')->where('id', $active->id)->update([
            'status' => 'sending',
            'lease_token' => (string) Str::uuid(),
            'lease_expires_at' => now()->addMinute(),
            'updated_at' => now()->subHour(),
        ]);
        DB::table('customer_order_notification_outbox')->where('id', $expired->id)->update([
            'status' => 'sending',
            'lease_token' => (string) Str::uuid(),
            'lease_expires_at' => now()->subSecond(),
            'updated_at' => now(),
        ]);

        $this->artisan('orders:publish-customer-notification-outbox')->assertSuccessful();

        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'id' => $active->id,
            'status' => 'sending',
        ]);
        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'id' => $expired->id,
            'status' => 'queued',
            'lease_token' => null,
            'lease_expires_at' => null,
        ]);
        Queue::assertPushed(DeliverCustomerOrderNotification::class, 1);
    }

    public function test_delivery_failure_releases_only_its_lease_and_schedules_a_retry(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);
        app(CustomerOrderNotificationOutbox::class)->record($customer, $order, 'order.created');
        $row = DB::table('customer_order_notification_outbox')->where('channel', 'database')->first();
        DB::table('customer_order_notification_outbox')->where('id', $row->id)->update(['status' => 'queued']);

        Notification::shouldReceive('sendNow')
            ->once()
            ->andThrow(new \\RuntimeException('Simulated notification transport failure'));

        try {
            (new DeliverCustomerOrderNotification((string) $row->id))->handle();
            $this->fail('The notification transport exception should be rethrown.');
        } catch (\\RuntimeException $exception) {
            $this->assertSame('Simulated notification transport failure', $exception->getMessage());
        }

        $this->assertDatabaseHas('customer_order_notification_outbox', [
            'id' => $row->id,
            'status' => 'failed',
            'lease_token' => null,
            'lease_expires_at' => null,
            'last_error' => 'Simulated notification transport failure',
        ]);
        $this->assertTrue(
            DB::table('customer_order_notification_outbox')->where('id', $row->id)->value('available_at') > now()->toDateTimeString(),
        );
    }

    private function createOrder(User $customer): Order
    {
        return Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'NOTICE-'.Str::ulid(),
            'status' => 'awaiting_cooperatives',
            'currency' => 'MAD',
            'items_subtotal' => '20.00',
            'delivery_total' => '0.00',
            'grand_total' => '20.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
    }
}
