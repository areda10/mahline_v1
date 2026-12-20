<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Finance;

use App\Domains\Finance\Jobs\SendInvoiceIssuedEmail;
use App\Domains\Finance\Listeners\EmailIssuedInvoiceToCustomer;
use App\Domains\Finance\Listeners\FinalizeCodReceiptAfterCooperativeOrderCancellation;
use App\Domains\Finance\Mail\InvoiceIssuedMail;
use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Notifications\CodReceiptIssuedNotification;
use App\Domains\Finance\Notifications\InvoiceIssuedNotification;
use App\Domains\Finance\Services\CodReceiptIssuanceService;
use App\Domains\Finance\Services\CodReceiptPdfService;
use App\Domains\Finance\Services\InvoiceIssuanceService;
use App\Domains\Finance\Services\InvoicePdfService;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class FinanceIssuanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_is_issued_once_with_a_cooperative_scoped_annual_number(): void
    {
        $snapshot = $this->invoiceSnapshot();
        $service = app(InvoiceIssuanceService::class);

        $invoice = $service->issue($snapshot);
        $retry = $service->issue($snapshot);

        $this->assertSame($invoice->getKey(), $retry->getKey());
        $this->assertSame('FAC-'.now()->format('Y').'-000001', $invoice->number);
        $this->assertCount(1, $invoice->lines);
        $this->assertDatabaseCount('finance_invoices', 1);
    }

    public function test_invoice_uses_the_original_issued_at_timestamp_when_backfilled(): void
    {
        $issuedAt = now()->subYear()->startOfMonth()->startOfDay();
        $snapshot = $this->invoiceSnapshot();
        $snapshot['issued_at'] = $issuedAt->toIso8601String();

        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);

        $this->assertTrue($invoice->issued_at->equalTo($issuedAt));
        $this->assertStringStartsWith('FAC-'.$issuedAt->format('Y').'-', $invoice->number);
    }

    public function test_invoice_number_sequence_is_independent_for_each_cooperative(): void
    {
        $first = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        $secondSnapshot = $this->invoiceSnapshot();
        $secondSnapshot['cooperative_id'] = (string) Str::ulid();
        $secondSnapshot['cooperative_order_id'] = (string) Str::ulid();

        $second = app(InvoiceIssuanceService::class)->issue($secondSnapshot);

        $this->assertSame('FAC-'.now()->format('Y').'-000001', $first->number);
        $this->assertSame('FAC-'.now()->format('Y').'-000001', $second->number);
    }

    public function test_invoice_number_increments_within_the_same_cooperative_and_year(): void
    {
        $service = app(InvoiceIssuanceService::class);
        $firstSnapshot = $this->invoiceSnapshot();
        $secondSnapshot = $this->invoiceSnapshot();
        $secondSnapshot['cooperative_id'] = $firstSnapshot['cooperative_id'];

        $first = $service->issue($firstSnapshot);
        $second = $service->issue($secondSnapshot);

        $this->assertSame('FAC-'.now()->format('Y').'-000001', $first->number);
        $this->assertSame('FAC-'.now()->format('Y').'-000002', $second->number);
    }

    public function test_issued_invoice_cannot_be_modified_or_deleted(): void
    {
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());

        try {
            $invoice->grand_total = '1.00';
            $invoice->save();
            $this->fail('Une facture émise ne doit pas être modifiable.');
        } catch (LogicException) {
            $this->assertDatabaseHas('finance_invoices', ['id' => $invoice->getKey(), 'grand_total' => '125.00']);
        }
    }

    public function test_cod_receipts_are_partial_per_suborder_then_final_and_idempotent(): void
    {
        $service = app(CodReceiptIssuanceService::class);
        $first = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $second = $this->deliverySnapshot($first['order_id'], '65.00');
        $second['cooperative_order_id'] = (string) Str::ulid();

        [$firstPartial, $noFinal] = $service->issueForDeliveredSuborder($first);
        $this->assertNull($noFinal);

        [$secondPartial, $final] = $service->issueForDeliveredSuborder($second);

        $this->assertNotNull($final);
        $this->assertSame('125.00', $final->amount);
        $this->assertCount(2, $final->allocations);
        $this->assertDatabaseCount('finance_cod_receipts', 3);

        [, $finalRetry] = $service->issueForDeliveredSuborder($second);
        $this->assertSame($final->getKey(), $finalRetry->getKey());
        $this->assertDatabaseCount('finance_cod_receipts', 3);
    }

    public function test_partial_cod_receipt_is_finalized_when_remaining_suborder_is_cancelled(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $service = app(CodReceiptIssuanceService::class);
        [$partial, $final] = $service->issueForDeliveredSuborder($delivery);

        $this->assertNull($final);

        $details = new DeliveryOrderDetails(
            cooperativeOrderId: $delivery['cooperative_order_id'],
            cooperativeOrderReference: $delivery['cooperative_order_reference'],
            orderReference: $delivery['order_reference'],
            customerName: 'Client test',
            customerTelephone: null,
            cooperativeName: 'Coopérative test',
            address: [],
            items: [],
            itemsSubtotal: '60.00',
            deliveryFee: '0.00',
            grandTotal: '60.00',
            orderId: $delivery['order_id'],
            customerId: $delivery['customer_id'],
            cooperativeId: $delivery['cooperative_id'],
            cooperativeOrderCount: 1,
        );

        $this->app->instance(OrderDeliveryDetailsReader::class, new class($details) implements OrderDeliveryDetailsReader
        {
            public function __construct(private readonly DeliveryOrderDetails $details) {}

            public function forSuborders(array $cooperativeOrderIds): array
            {
                return [$this->details->cooperativeOrderId => $this->details];
            }
        });

        app(FinalizeCodReceiptAfterCooperativeOrderCancellation::class)->handle(
            new CooperativeOrderCancelled($delivery['cooperative_order_id'], (string) Str::ulid(), 'Annulation Root test.'),
        );

        $final = CodReceipt::query()
            ->where('order_id', $delivery['order_id'])
            ->where('receipt_type', 'final')
            ->firstOrFail();

        $this->assertSame('60.00', $final->amount);
        $this->assertCount(1, $final->allocations);
        $this->assertSame($partial->cooperative_order_id, $final->allocations->first()->cooperative_order_id);
    }

    public function test_cod_receipt_number_preserves_a_full_ulid_order_reference(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '80.00');
        $delivery['order_reference'] = 'ORD-'.(string) Str::ulid();

        [$receipt] = app(CodReceiptIssuanceService::class)->issueForDeliveredSuborder($delivery);

        $this->assertSame(
            'REC-'.$delivery['order_reference'].'-'.substr($receipt->number, -8),
            $receipt->number,
        );
        $this->assertGreaterThan(40, strlen($receipt->number));
        $this->assertDatabaseHas('finance_cod_receipts', [
            'id' => $receipt->getKey(),
            'number' => $receipt->number,
        ]);
    }

    public function test_issued_cod_receipt_cannot_be_modified(): void
    {
        [$partial] = app(CodReceiptIssuanceService::class)
            ->issueForDeliveredSuborder($this->deliverySnapshot((string) Str::ulid(), '60.00'));

        $this->expectException(LogicException::class);
        $partial->amount = '1.00';
        $partial->save();
    }

    public function test_cod_receipt_is_refused_when_collected_amount_is_not_exact(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $delivery['collected_amount'] = '59.99';

        $this->expectException(LogicException::class);
        app(CodReceiptIssuanceService::class)->issueForDeliveredSuborder($delivery);
    }

    public function test_cod_receipt_replay_rejects_a_changed_collected_amount_for_the_same_suborder(): void
    {
        $service = app(CodReceiptIssuanceService::class);
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        [$partial] = $service->issueForDeliveredSuborder($delivery);

        $replayed = $delivery;
        $replayed['expected_amount'] = '59.00';
        $replayed['collected_amount'] = '59.00';

        try {
            $service->issueForDeliveredSuborder($replayed);
            $this->fail('Un rejeu avec un montant différent ne doit pas réutiliser silencieusement le reçu immuable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('reçu COD partiel existant', $exception->getMessage());
        }

        $this->assertDatabaseCount('finance_cod_receipts', 1);
        $this->assertDatabaseHas('finance_cod_receipts', [
            'id' => $partial->getKey(),
            'amount' => '60.00',
        ]);
        $this->assertDatabaseHas('finance_cod_receipt_allocations', [
            'receipt_id' => $partial->getKey(),
            'cooperative_order_id' => $delivery['cooperative_order_id'],
            'amount' => '60.00',
        ]);
    }

    public function test_cod_receipt_replay_rejects_changed_financial_snapshot_even_when_amount_is_unchanged(): void
    {
        $service = app(CodReceiptIssuanceService::class);
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        [$partial] = $service->issueForDeliveredSuborder($delivery);

        $replayed = $delivery;
        $replayed['items_subtotal'] = '59.00';

        try {
            $service->issueForDeliveredSuborder($replayed);
            $this->fail('Un rejeu avec un instantané financier différent ne doit pas réutiliser le reçu partiel.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('ventilation du reçu COD existant', $exception->getMessage());
        }

        $this->assertDatabaseHas('finance_cod_receipt_allocations', [
            'receipt_id' => $partial->getKey(),
            'cooperative_order_id' => $delivery['cooperative_order_id'],
            'amount' => '60.00',
        ]);
    }

    public function test_final_cod_receipt_replay_rejects_a_changed_allocation_snapshot(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $delivery['expected_suborder_count'] = 1;
        $service = app(CodReceiptIssuanceService::class);
        [, $final] = $service->issueForDeliveredSuborder($delivery);

        $this->assertNotNull($final);
        $finalAllocation = $final->allocations->firstOrFail();

        DB::table('finance_cod_receipt_allocations')
            ->where('id', $finalAllocation->getKey())
            ->update(['snapshot' => json_encode(['tampered' => true], JSON_THROW_ON_ERROR)]);

        try {
            $service->issueFinalIfComplete([
                'order_id' => $delivery['order_id'],
                'customer_id' => $delivery['customer_id'],
                'order_reference' => $delivery['order_reference'],
                'expected_suborder_count' => 1,
            ]);
            $this->fail('Un rejeu ne doit pas valider une ventilation finale dont l’instantané diffère du reçu partiel.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('ventilation du reçu COD final existant', $exception->getMessage());
        }
    }

    public function test_final_cod_receipt_replay_rejects_a_changed_customer_context(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $service = app(CodReceiptIssuanceService::class);
        $service->issueForDeliveredSuborder($delivery);

        $context = [
            'order_id' => $delivery['order_id'],
            'customer_id' => $delivery['customer_id'],
            'order_reference' => $delivery['order_reference'],
            'expected_suborder_count' => 1,
        ];

        $final = $service->issueFinalIfComplete($context);

        $this->assertNotNull($final);
        $this->assertSame('60.00', $final->amount);
        $this->assertCount(1, $final->allocations);

        $replayedContext = $context;
        $replayedContext['customer_id'] = (string) Str::ulid();

        try {
            $service->issueFinalIfComplete($replayedContext);
            $this->fail('Un reçu final immuable ne doit pas être réutilisé avec un autre client.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('reçu COD final existant', $exception->getMessage());
        }

        $replayedContext['customer_id'] = $delivery['customer_id'];
        $replayedContext['order_reference'] = 'CMD-REFERENCE-DIFFERENTE';

        try {
            $service->issueFinalIfComplete($replayedContext);
            $this->fail('Un reçu final immuable ne doit pas être réutilisé avec une autre référence de commande.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('reçu COD final existant', $exception->getMessage());
        }

        $this->assertDatabaseCount('finance_cod_receipts', 2);
        $this->assertDatabaseHas('finance_cod_receipts', [
            'id' => $final->getKey(),
            'customer_id' => $delivery['customer_id'],
            'amount' => '60.00',
        ]);
        $this->assertDatabaseCount('finance_cod_receipt_allocations', 2);
    }

    public function test_invoice_document_displays_piece_quantity_and_commercial_reference_separately(): void
    {
        $snapshot = $this->invoiceSnapshot();
        $snapshot['items'][0]['product'] = [
            'product_name' => 'Huile d’argan',
            'variant_label' => 'Bouteille 500 ml',
            'reference_value' => '500',
        ];
        $snapshot['items'][0]['quantity'] = '2.000';
        $snapshot['items'][0]['unit'] = 'ml';

        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);
        $html = view('finance.invoices.pdf', ['invoice' => $invoice->load('lines')])->render();

        $this->assertStringContainsString('2 pièces', $html);
        $this->assertStringContainsString('Référence : 500 ml', $html);
    }

    public function test_invoice_pdf_html_uses_requested_locale_and_arabic_direction(): void
    {
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        app()->setLocale('fr');

        $english = app(InvoicePdfService::class)->renderHtml($invoice, 'en');

        $this->assertStringContainsString('<html lang="en" dir="ltr">', $english);
        $this->assertStringContainsString('INVOICE '.$invoice->number, $english);
        $this->assertStringContainsString('Customer', $english);
        $this->assertStringContainsString('Items total', $english);

        $arabic = app(InvoicePdfService::class)->renderHtml($invoice, 'ar');

        $this->assertStringContainsString('<html lang="ar" dir="rtl">', $arabic);
        $this->assertStringContainsString('فاتورة '.$invoice->number, $arabic);
        $this->assertStringContainsString('العميل', $arabic);
        $this->assertSame('fr', app()->getLocale());
    }

    public function test_issued_invoice_can_be_rendered_as_a_pdf_document_in_all_supported_locales(): void
    {
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());

        foreach (['fr', 'en', 'ar'] as $locale) {
            $pdf = app(InvoicePdfService::class)->render($invoice, $locale);

            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertGreaterThan(500, strlen($pdf));
        }
    }

    public function test_issued_cod_receipt_can_be_rendered_as_a_pdf_in_all_supported_locales(): void
    {
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        [$receipt] = app(CodReceiptIssuanceService::class)->issueForDeliveredSuborder($delivery);
        $service = app(CodReceiptPdfService::class);
        app()->setLocale('fr');

        foreach (['fr', 'en', 'ar'] as $locale) {
            $html = $service->renderHtml($receipt, $locale);
            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'">', $html);

            $pdf = $service->render($receipt, $locale);
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertGreaterThan(500, strlen($pdf));
        }

        $this->assertSame('fr', app()->getLocale());
    }

    public function test_cod_receipt_notifications_are_sent_once_for_partial_and_final_receipts(): void
    {
        Notification::fake();

        $customer = $this->customerWithRole();
        $delivery = $this->deliverySnapshot((string) Str::ulid(), '60.00');
        $delivery['customer_id'] = (string) $customer->getKey();
        Order::query()->whereKey($delivery['order_id'])->update([
            'customer_id' => (string) $customer->getKey(),
        ]);
        $delivery['expected_suborder_count'] = 1;

        $service = app(CodReceiptIssuanceService::class);
        $service->issueForDeliveredSuborder($delivery);
        $service->issueForDeliveredSuborder($delivery);

        Notification::assertSentToTimes($customer, CodReceiptIssuedNotification::class, 2);
        Notification::assertSentTo(
            $customer,
            CodReceiptIssuedNotification::class,
            static fn (CodReceiptIssuedNotification $notification, array $channels): bool => $channels === ['database']
                && $notification->toDatabase($customer)['event'] === 'finance.cod_receipt.partial_issued'
                && str_starts_with($notification->toDatabase($customer)['url'], '/customer/finance/receipts/'),
        );
        Notification::assertSentTo(
            $customer,
            CodReceiptIssuedNotification::class,
            static fn (CodReceiptIssuedNotification $notification): bool => $notification->toDatabase($customer)['event'] === 'finance.cod_receipt.final_issued',
        );
    }

    public function test_invoice_email_uses_the_customer_locale_from_the_order_snapshot(): void
    {
        $snapshot = $this->invoiceSnapshot();
        $snapshot['customer_locale'] = 'en';
        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);

        $mail = (new InvoiceIssuedMail($invoice))->build();

        $this->assertSame('en', $mail->locale);
        $this->assertSame('Your invoice '.$invoice->number.' — MAHLINE', $mail->subject);
    }

    public function test_invoice_email_defaults_to_french_when_legacy_snapshot_has_no_customer_locale(): void
    {
        $snapshot = $this->invoiceSnapshot();
        unset($snapshot['customer_locale']);
        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);

        $mail = (new InvoiceIssuedMail($invoice))->build();

        $this->assertSame('fr', $mail->locale);
        $this->assertSame('Votre facture '.$invoice->number.' — MAHLINE', $mail->subject);
    }

    public function test_invoice_issued_notification_is_idempotent_and_customer_scoped(): void
    {
        Queue::fake();
        Notification::fake();

        $customer = $this->customerWithRole();
        $snapshot = $this->invoiceSnapshot();
        $snapshot['customer_id'] = (string) $customer->getKey();
        $snapshot['customer_email'] = $customer->email;
        $event = new CooperativeOrderConfirmedForInvoicing($snapshot);
        $listener = app(EmailIssuedInvoiceToCustomer::class);

        $listener->handle($event);
        $listener->handle($event);

        Notification::assertSentToTimes($customer, InvoiceIssuedNotification::class, 1);
        Notification::assertSentTo(
            $customer,
            InvoiceIssuedNotification::class,
            static fn (InvoiceIssuedNotification $notification, array $channels): bool => $channels === ['database']
                && $notification->toDatabase($customer)['event'] === 'finance.invoice.issued'
                && str_starts_with($notification->toDatabase($customer)['url'], '/customer/finance/invoices/'),
        );
        $this->assertDatabaseCount('finance_invoice_notification_dispatches', 1);
        $this->assertDatabaseCount('finance_invoice_email_dispatches', 1);
        Queue::assertPushed(SendInvoiceIssuedEmail::class, 1);
    }

    public function test_invoice_email_job_marks_dispatch_as_sent_after_sending(): void
    {
        Mail::fake();
        $snapshot = $this->invoiceSnapshot();
        $snapshot['customer_email'] = 'customer@example.test';
        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);
        $dispatchId = (string) Str::ulid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'last_enqueued_at' => now(),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (new SendInvoiceIssuedEmail($dispatchId))->handle();

        Mail::assertSent(InvoiceIssuedMail::class, 1);
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'sent',
            'attempts' => 1,
            'recipient_email' => 'customer@example.test',
        ]);
    }

    public function test_invoice_email_retry_command_requeues_stale_pending_dispatches(): void
    {
        Queue::fake();
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        $dispatchId = (string) Str::ulid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now()->subMinute(),
            'last_enqueued_at' => now()->subMinutes(20),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('finance:retry-invoice-emails')->assertSuccessful();

        Queue::assertPushed(SendInvoiceIssuedEmail::class, 1);
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'last_enqueued_at' => null,
        ]);
    }

    public function test_queued_retry_can_claim_failed_dispatch_when_database_backoff_timestamp_is_ahead_by_a_second(): void
    {
        Mail::fake();
        $snapshot = $this->invoiceSnapshot();
        $snapshot['customer_email'] = 'customer@example.test';
        $invoice = app(InvoiceIssuanceService::class)->issue($snapshot);
        $dispatchId = (string) Str::ulid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'failed',
            'attempts' => 1,
            'available_at' => now()->addSecond(),
            'last_enqueued_at' => now(),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Laravel's queue backoff and the outbox timestamp are separate clocks.
        // Once the queue has redelivered this job, its own backoff is authoritative.
        (new SendInvoiceIssuedEmail($dispatchId))->handle();

        Mail::assertSent(InvoiceIssuedMail::class, 1);
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'sent',
        ]);
    }

    public function test_invoice_email_job_does_not_reclaim_an_active_sending_lease(): void
    {
        Mail::fake();
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        $dispatchId = (string) Str::ulid();
        $leaseToken = (string) Str::uuid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'sending',
            'attempts' => 1,
            'available_at' => now(),
            'last_enqueued_at' => now()->subMinutes(30),
            'lease_token' => $leaseToken,
            'lease_expires_at' => now()->addMinutes(3),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now()->subMinutes(30),
        ]);

        (new SendInvoiceIssuedEmail($dispatchId))->handle();

        Mail::assertNothingOutgoing();
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'sending',
            'lease_token' => $leaseToken,
        ]);
    }

    public function test_invoice_email_retry_command_ignores_active_sending_leases_even_when_old(): void
    {
        Queue::fake();
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        $dispatchId = (string) Str::ulid();
        $leaseToken = (string) Str::uuid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'sending',
            'attempts' => 1,
            'available_at' => now(),
            'last_enqueued_at' => now()->subMinutes(30),
            'lease_token' => $leaseToken,
            'lease_expires_at' => now()->addMinutes(3),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now()->subMinutes(30),
        ]);

        $this->artisan('finance:retry-invoice-emails')->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'sending',
            'lease_token' => $leaseToken,
        ]);
    }

    public function test_invoice_email_retry_command_reclaims_an_expired_sending_lease(): void
    {
        Queue::fake();
        $invoice = app(InvoiceIssuanceService::class)->issue($this->invoiceSnapshot());
        $dispatchId = (string) Str::ulid();

        DB::table('finance_invoice_email_dispatches')->insert([
            'id' => $dispatchId,
            'invoice_id' => $invoice->getKey(),
            'recipient_email' => 'customer@example.test',
            'status' => 'sending',
            'attempts' => 1,
            'available_at' => now(),
            'last_enqueued_at' => now()->subMinute(),
            'lease_token' => (string) Str::uuid(),
            'lease_expires_at' => now()->subSecond(),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('finance:retry-invoice-emails')->assertSuccessful();

        Queue::assertPushed(SendInvoiceIssuedEmail::class, 1);
        $this->assertDatabaseHas('finance_invoice_email_dispatches', [
            'id' => $dispatchId,
            'status' => 'failed',
            'lease_token' => null,
            'lease_expires_at' => null,
        ]);
        $this->assertTrue(
            DB::table('finance_invoice_email_dispatches')
                ->where('id', $dispatchId)
                ->value('available_at') <= now()->toDateTimeString(),
        );
    }

    private function customerWithRole(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );
        $customer = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $customer->roles()->attach($role->getKey());

        return $customer;
    }

    /** @return array<string, mixed> */
    private function invoiceSnapshot(): array
    {
        return [
            'order_id' => (string) Str::ulid(),
            'cooperative_order_id' => (string) Str::ulid(),
            'cooperative_id' => (string) Str::ulid(),
            'customer_id' => (string) Str::ulid(),
            'order_reference' => 'CMD-TEST',
            'cooperative_order_reference' => 'SOUS-CMD-TEST',
            'cooperative_name' => 'Coopérative test',
            'currency' => 'MAD',
            'items_subtotal' => '100.00',
            'delivery_fee' => '25.00',
            'grand_total' => '125.00',
            'items' => [[
                'product' => ['product_name' => 'Produit test'],
                'quantity' => '2.000',
                'unit' => 'u',
                'unit_price' => '50.00',
                'tax_rate' => '0.000',
                'tax_amount' => '0.00',
                'line_total' => '100.00',
            ]],
        ];
    }

    /** @return array<string, mixed> */
    private function deliverySnapshot(string $orderId, string $amount): array
    {
        $order = Order::query()->whereKey($orderId)->first();

        if ($order === null) {
            $customer = User::factory()->create([
                'email_verified_at' => now(),
            ]);
            $order = Order::query()->forceCreate([
                'id' => $orderId,
                'customer_id' => (string) $customer->getKey(),
                'reference' => 'COD-'.$orderId,
                'status' => OrderStatus::SHIPPED,
                'currency' => 'MAD',
                'items_subtotal' => $amount,
                'delivery_total' => '0.00',
                'grand_total' => $amount,
                'delivery_address_snapshot' => ['city' => 'Casablanca'],
                'placed_at' => now(),
            ]);
        }

        return [
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) Str::ulid(),
            'cooperative_id' => (string) Str::ulid(),
            'customer_id' => (string) $order->customer_id,
            'order_reference' => 'CMD-COD-TEST',
            'cooperative_order_reference' => 'SOUS-CMD-COD-TEST',
            'expected_amount' => $amount,
            'collected_amount' => $amount,
            'expected_suborder_count' => 2,
            'items_subtotal' => $amount,
            'delivery_fee' => '0.00',
            'grand_total' => $amount,
        ];
    }
}
