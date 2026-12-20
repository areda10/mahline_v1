<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Finance;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\CodReceiptAllocation;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Models\InvoiceLine;
use App\Domains\Finance\Services\CodReceiptPdfService;
use App\Domains\Finance\Services\InvoicePdfService;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FinanceDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_invoice_pdf_embeds_the_mahline_logo_for_downloads_and_email_attachments(): void
    {
        $customer = $this->userWithRole('customer');
        $invoice = $this->invoiceFor($customer);
        $service = app(InvoicePdfService::class);

        $html = $service->renderHtml($invoice, 'fr');
        $logoPath = public_path('images/branding/mahline-logo.jpg');

        $this->assertFileExists($logoPath);
        $this->assertStringContainsString(
            'src="data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath)).'"',
            $html,
        );
        $this->assertStringStartsWith('%PDF-', $service->render($invoice, 'fr'));
    }

    public function test_customer_invoice_detail_uses_localized_customer_label(): void
    {
        $customer = $this->userWithRole('customer');
        $customer->forceFill(['locale' => 'en'])->save();
        $invoice = $this->invoiceFor($customer);

        app()->setLocale('en');

        $this->actingAs($customer)
            ->get(route('customer.finance.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Customer')
            ->assertDontSee('<span>Client</span>', false);
    }

    public function test_customer_can_download_only_their_own_invoice_as_a_private_pdf(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $ownInvoice = $this->invoiceFor($customer);
        $otherInvoice = $this->invoiceFor($otherCustomer);

        $response = $this->actingAs($customer)
            ->get(route('customer.finance.invoices.pdf', $ownInvoice));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="'.$ownInvoice->number.'.pdf"')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertEqualsCanonicalizing(
            ['private', 'no-store'],
            array_map('trim', explode(',', (string) $response->headers->get('Cache-Control'))),
        );

        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $this->actingAs($customer)
            ->get(route('customer.finance.invoices.pdf', $otherInvoice))
            ->assertNotFound();
    }

    public function test_cooperative_admin_can_download_only_invoices_of_their_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $ownInvoice = $this->invoiceFor($this->userWithRole('customer'), $cooperative);
        $otherInvoice = $this->invoiceFor($this->userWithRole('customer'), $otherCooperative);

        $response = $this->actingAs($admin)
            ->get(route('backoffice.finance.invoices.pdf', $ownInvoice));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="'.$ownInvoice->number.'.pdf"')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertEqualsCanonicalizing(
            ['private', 'no-store'],
            array_map('trim', explode(',', (string) $response->headers->get('Cache-Control'))),
        );

        $this->actingAs($admin)
            ->get(route('backoffice.finance.invoices.pdf', $otherInvoice))
            ->assertNotFound();
    }

    public function test_root_can_download_invoices_from_any_cooperative(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $cooperativeA = Cooperative::factory()->active()->create();
        $cooperativeB = Cooperative::factory()->active()->create();
        $invoiceA = $this->invoiceFor($this->userWithRole('customer'), $cooperativeA);
        $invoiceB = $this->invoiceFor($this->userWithRole('customer'), $cooperativeB);

        $this->actingAs($root)
            ->get(route('backoffice.finance.invoices.pdf', $invoiceA))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($root)
            ->get(route('backoffice.finance.invoices.pdf', $invoiceB))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_super_admin_can_download_only_invoices_from_assigned_cooperatives(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $assignedCooperative = Cooperative::factory()->active()->create();
        $unassignedCooperative = Cooperative::factory()->active()->create();
        $superAdmin->cooperatives()->attach($assignedCooperative->getKey());
        $assignedInvoice = $this->invoiceFor($this->userWithRole('customer'), $assignedCooperative);
        $unassignedInvoice = $this->invoiceFor($this->userWithRole('customer'), $unassignedCooperative);

        $this->actingAs($superAdmin)
            ->get(route('backoffice.finance.invoices.pdf', $assignedInvoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($superAdmin)
            ->get(route('backoffice.finance.invoices.pdf', $unassignedInvoice))
            ->assertNotFound();
    }

    public function test_customer_cannot_download_an_invoice_through_backoffice_route(): void
    {
        $customer = $this->userWithRole('customer');
        $invoice = $this->invoiceFor($customer);

        $this->actingAs($customer)
            ->get(route('backoffice.finance.invoices.pdf', $invoice))
            ->assertForbidden();
    }

    public function test_cooperative_user_without_finance_permission_cannot_download_invoices(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', $cooperative);
        $invoice = $this->invoiceFor($this->userWithRole('customer'), $cooperative);

        $this->actingAs($user)
            ->get(route('backoffice.finance.invoices.pdf', $invoice))
            ->assertForbidden();
    }

    public function test_invoice_permission_alone_does_not_grant_backoffice_cod_receipt_access(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $receiptPermission = Permission::query()->where('slug', 'finance.receipts.view')->firstOrFail();
        $admin->roles()->firstOrFail()->permissions()->detach($receiptPermission->getKey());

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.index'))
            ->assertForbidden();
    }

    public function test_customer_can_download_only_their_own_cod_receipt_pdf(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $ownReceipt = $this->receiptFor($customer, 'REC-PDF-OWN');
        $otherReceipt = $this->receiptFor($otherCustomer, 'REC-PDF-OTHER');

        $response = $this->actingAs($customer)
            ->get(route('customer.finance.receipts.pdf', $ownReceipt));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Disposition', 'attachment; filename="REC-PDF-OWN.pdf"');

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertContains('private', array_map('trim', explode(',', $cacheControl)));
        $this->assertContains('no-store', array_map('trim', explode(',', $cacheControl)));

        $this->actingAs($customer)
            ->get(route('customer.finance.receipts.pdf', $otherReceipt))
            ->assertNotFound();
    }

    public function test_backoffice_receipt_pdf_obeys_cooperative_scope_and_download_headers(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $receipt = $this->finalReceiptForCooperatives(
            $this->userWithRole('customer'),
            $cooperative,
            $otherCooperative,
            'REC-PDF-SCOPED',
        );

        $response = $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.pdf', $receipt));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertContains('private', array_map('trim', explode(',', $cacheControl)));
        $this->assertContains('no-store', array_map('trim', explode(',', $cacheControl)));

        $unrelated = $this->receiptForCooperative(
            $this->userWithRole('customer'),
            $otherCooperative,
            'REC-PDF-UNRELATED',
        );

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.pdf', $unrelated))
            ->assertNotFound();
    }

    public function test_receipt_pdf_renderer_embeds_local_logo_and_uses_receipt_snapshot(): void
    {
        $receipt = $this->receiptFor($this->userWithRole('customer'), 'REC-PDF-HTML');
        $html = app(CodReceiptPdfService::class)->renderHtml($receipt, 'fr');
        $logoPath = public_path('images/branding/mahline-logo.jpg');

        $this->assertFileExists($logoPath);
        $this->assertStringContainsString(
            'src="data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath)).'"',
            $html,
        );
        $this->assertStringContainsString('REC-PDF-HTML', $html);
        $this->assertStringContainsString('CMD-TEST', $html);
    }

    public function test_customer_receipt_list_contains_only_their_own_receipts(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $ownReceipt = $this->receiptFor($customer);
        $this->receiptFor($otherCustomer, 'REC-OTHER');

        $this->actingAs($customer)
            ->get(route('customer.finance.receipts.index'))
            ->assertOk()
            ->assertSee($ownReceipt->number)
            ->assertSee(route('customer.finance.receipts.show', $ownReceipt), false)
            ->assertDontSee('REC-OTHER');
    }

    public function test_customer_can_view_only_their_own_cod_receipt(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $ownReceipt = $this->receiptFor($customer);
        $otherReceipt = $this->receiptFor($otherCustomer, 'REC-OTHER');

        $this->actingAs($customer)
            ->get(route('customer.finance.receipts.show', $ownReceipt))
            ->assertOk()
            ->assertSee($ownReceipt->number);

        $this->actingAs($customer)
            ->get(route('customer.finance.receipts.show', $otherReceipt))
            ->assertNotFound();
    }

    public function test_cooperative_admin_can_view_only_cod_receipts_for_their_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $ownReceipt = $this->receiptForCooperative($this->userWithRole('customer'), $cooperative, 'REC-OWN');
        $otherReceipt = $this->receiptForCooperative($this->userWithRole('customer'), $otherCooperative, 'REC-OTHER-COOP');

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.index'))
            ->assertOk()
            ->assertSee('REC-OWN')
            ->assertSee(route('backoffice.finance.receipts.show', $ownReceipt), false)
            ->assertDontSee('REC-OTHER-COOP');

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.show', $ownReceipt))
            ->assertOk()
            ->assertSee('REC-OWN');

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.show', $otherReceipt))
            ->assertNotFound();
    }

    public function test_super_admin_can_view_cod_receipts_only_from_assigned_cooperatives(): void
    {
        $admin = $this->userWithRole('super_admin');
        $assigned = Cooperative::factory()->active()->create();
        $unassigned = Cooperative::factory()->active()->create();
        $admin->cooperatives()->attach($assigned->getKey());
        $assignedReceipt = $this->receiptForCooperative($this->userWithRole('customer'), $assigned, 'REC-ASSIGNED');
        $unassignedReceipt = $this->receiptForCooperative($this->userWithRole('customer'), $unassigned, 'REC-UNASSIGNED');

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.index'))
            ->assertOk()
            ->assertSee('REC-ASSIGNED')
            ->assertDontSee('REC-UNASSIGNED');

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.show', $unassignedReceipt))
            ->assertNotFound();
    }

    public function test_root_can_view_cod_receipts_from_any_cooperative(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $cooperative = Cooperative::factory()->active()->create();
        $receipt = $this->receiptForCooperative($this->userWithRole('customer'), $cooperative, 'REC-ROOT-VIEW');

        $this->actingAs($root)
            ->get(route('backoffice.finance.receipts.show', $receipt))
            ->assertOk()
            ->assertSee('REC-ROOT-VIEW');
    }

    public function test_cooperative_admin_sees_only_its_allocations_and_amount_on_a_consolidated_receipt(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $customer = $this->userWithRole('customer');
        $receipt = $this->finalReceiptForCooperatives(
            $customer,
            $cooperative,
            $otherCooperative,
            'REC-FINAL-SCOPED',
        );

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.show', $receipt))
            ->assertOk()
            ->assertViewHas('receipt', function (CodReceipt $visibleReceipt) use ($cooperative): bool {
                return (string) $visibleReceipt->amount === '125.00'
                    && $visibleReceipt->allocations->count() === 1
                    && (string) $visibleReceipt->allocations->first()->cooperative_id === (string) $cooperative->getKey()
                    && $visibleReceipt->allocations->contains(
                        fn (CodReceiptAllocation $allocation): bool => ($allocation->snapshot['cooperative_order_reference'] ?? null) === 'SOUS-REC-FINAL-OWN',
                    );
            })
            ->assertDontSee('SOUS-REC-FINAL-OTHER');
    }

    public function test_root_can_search_cod_receipts_by_official_number_and_sees_that_number(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $customer = $this->userWithRole('customer');
        $receipt = $this->receiptFor($customer, 'REC-COD-SEARCH-001');

        $this->actingAs($root)
            ->get(route('root.backoffice.cod-receipts.index', ['q' => 'REC-COD-SEARCH-001']))
            ->assertOk()
            ->assertSee('REC-COD-SEARCH-001')
            ->assertDontSee((string) $receipt->getKey());
    }

    public function test_root_global_cod_receipt_screen_is_not_available_to_other_roles(): void
    {
        $customer = $this->userWithRole('customer');
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', $cooperative);
        $superAdmin = $this->userWithRole('super_admin');

        foreach ([$customer, $cooperativeAdmin, $superAdmin] as $user) {
            $this->actingAs($user)
                ->get(route('root.backoffice.cod-receipts.index'))
                ->assertForbidden();
        }
    }

    public function test_customer_invoice_index_is_read_only(): void
    {
        $customer = $this->userWithRole('customer');

        $this->actingAs($customer)
            ->get(route('customer.finance.invoices.index'))
            ->assertOk();

        $this->assertDatabaseCount('finance_invoices', 0);
    }

    public function test_backoffice_receipt_pages_use_the_correct_role_layout(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative);
        $receipt = $this->receiptForCooperative(
            $this->userWithRole('customer'),
            $cooperative,
            'REC-ADMIN-LAYOUT',
        );

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.index'))
            ->assertOk()
            ->assertSee('class="topbar"', false)
            ->assertDontSee('class="customer-header-actions', false);

        $this->actingAs($admin)
            ->get(route('backoffice.finance.receipts.show', $receipt))
            ->assertOk()
            ->assertSee('class="topbar"', false)
            ->assertDontSee('class="customer-header-actions', false);

        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($root)
            ->get(route('backoffice.finance.receipts.show', $receipt))
            ->assertOk()
            ->assertSee('id="root-shell"', false);
    }

    private function userWithRole(string $roleSlug, ?Cooperative $cooperative = null): User
    {
        $user = User::factory()->create([
            'email' => Str::ulid().'@example.test',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperative?->getKey(),
        ]);

        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => str($roleSlug)->replace('_', ' ')->title()->toString(), 'is_active' => true],
        );

        if (in_array($roleSlug, ['super_admin_root', 'super_admin', 'cooperative_admin'], true)) {
            $permissions = collect([
                [
                    'slug' => 'finance.invoices.view',
                    'name' => 'Consulter les factures',
                    'description' => 'Consulter les factures dans le périmètre autorisé',
                ],
                [
                    'slug' => 'finance.receipts.view',
                    'name' => 'Consulter les reçus COD',
                    'description' => 'Consulter les reçus COD dans le périmètre autorisé',
                ],
            ])->map(function (array $attributes): Permission {
                return Permission::query()->firstOrCreate(
                    ['slug' => $attributes['slug']],
                    [...$attributes, 'is_active' => true],
                );
            });

            $role->permissions()->syncWithoutDetaching(
                $permissions->map(fn (Permission $permission): string => (string) $permission->getKey())->all(),
            );
        }

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }

    private function receiptFor(User $customer, ?string $number = null): CodReceipt
    {
        return CodReceipt::query()->create([
            'order_id' => (string) Str::ulid(),
            'cooperative_order_id' => (string) Str::ulid(),
            'customer_id' => (string) $customer->getKey(),
            'receipt_type' => 'partial',
            'number' => $number ?? 'REC-'.substr((string) Str::ulid(), -8),
            'currency' => 'MAD',
            'amount' => '125.00',
            'snapshot' => ['order_reference' => 'CMD-TEST'],
            'issued_at' => now(),
        ]);
    }

    private function receiptForCooperative(User $customer, Cooperative $cooperative, string $number): CodReceipt
    {
        $orderId = (string) Str::ulid();
        $cooperativeOrderId = (string) Str::ulid();

        DB::table('orders')->insert([
            'id' => $orderId,
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-'.$number,
            'status' => 'completed',
            'currency' => 'MAD',
            'items_subtotal' => '125.00',
            'delivery_total' => '0.00',
            'grand_total' => '125.00',
            'delivery_address_snapshot' => json_encode(['label' => 'Adresse de test'], JSON_THROW_ON_ERROR),
            'placed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('cooperative_orders')->insert([
            'id' => $cooperativeOrderId,
            'order_id' => $orderId,
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'SOUS-'.$number,
            'status' => 'delivered',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $receipt = CodReceipt::query()->create([
            'order_id' => $orderId,
            'cooperative_order_id' => $cooperativeOrderId,
            'customer_id' => (string) $customer->getKey(),
            'receipt_type' => 'partial',
            'number' => $number,
            'currency' => 'MAD',
            'amount' => '125.00',
            'snapshot' => [
                'order_reference' => 'CMD-'.$number,
                'cooperative_order_reference' => 'SOUS-'.$number,
                'kind' => 'partial',
                'cooperative_order_id' => $cooperativeOrderId,
            ],
            'issued_at' => now(),
        ]);

        $receipt->allocations()->create([
            'cooperative_order_id' => $cooperativeOrderId,
            'cooperative_id' => (string) $cooperative->getKey(),
            'amount' => '125.00',
            'snapshot' => [
                'cooperative_order_reference' => 'SOUS-'.$number,
                'items_subtotal' => '125.00',
                'delivery_fee' => '0.00',
                'grand_total' => '125.00',
                'items' => [],
            ],
        ]);

        return $receipt;
    }

    private function finalReceiptForCooperatives(
        User $customer,
        Cooperative $cooperative,
        Cooperative $otherCooperative,
        string $number,
    ): CodReceipt {
        $orderId = (string) Str::ulid();
        $cooperativeOrderIds = [(string) Str::ulid(), (string) Str::ulid()];

        DB::table('orders')->insert([
            'id' => $orderId,
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-'.$number,
            'status' => 'completed',
            'currency' => 'MAD',
            'items_subtotal' => '250.00',
            'delivery_total' => '0.00',
            'grand_total' => '250.00',
            'delivery_address_snapshot' => json_encode(['label' => 'Adresse de test'], JSON_THROW_ON_ERROR),
            'placed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            [$cooperativeOrderIds[0], $cooperative, 'SOUS-REC-FINAL-OWN'],
            [$cooperativeOrderIds[1], $otherCooperative, 'SOUS-REC-FINAL-OTHER'],
        ] as [$cooperativeOrderId, $owner, $reference]) {
            DB::table('cooperative_orders')->insert([
                'id' => $cooperativeOrderId,
                'order_id' => $orderId,
                'cooperative_id' => (string) $owner->getKey(),
                'reference' => $reference,
                'status' => 'delivered',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $receipt = CodReceipt::query()->create([
            'order_id' => $orderId,
            'cooperative_order_id' => $cooperativeOrderIds[0],
            'customer_id' => (string) $customer->getKey(),
            'receipt_type' => 'final',
            'final_key' => $orderId,
            'number' => $number,
            'currency' => 'MAD',
            'amount' => '250.00',
            'snapshot' => ['order_reference' => 'CMD-'.$number, 'kind' => 'final'],
            'issued_at' => now(),
        ]);

        foreach ([
            [$cooperativeOrderIds[0], $cooperative, 'SOUS-REC-FINAL-OWN'],
            [$cooperativeOrderIds[1], $otherCooperative, 'SOUS-REC-FINAL-OTHER'],
        ] as [$cooperativeOrderId, $owner, $reference]) {
            CodReceiptAllocation::query()->create([
                'receipt_id' => $receipt->getKey(),
                'cooperative_order_id' => $cooperativeOrderId,
                'cooperative_id' => (string) $owner->getKey(),
                'amount' => '125.00',
                'snapshot' => [
                    'cooperative_order_reference' => $reference,
                    'items_subtotal' => '125.00',
                    'delivery_fee' => '0.00',
                    'grand_total' => '125.00',
                    'items' => [],
                ],
            ]);
        }

        return $receipt;
    }

    private function invoiceFor(User $customer, ?Cooperative $cooperative = null): Invoice
    {
        $cooperative ??= Cooperative::factory()->active()->create();

        $invoice = Invoice::query()->create([
            'order_id' => (string) Str::ulid(),
            'cooperative_order_id' => (string) Str::ulid(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'customer_id' => (string) $customer->getKey(),
            'number' => 'FAC-'.now()->format('Y').'-'.substr((string) Str::ulid(), -6),
            'currency' => 'MAD',
            'status' => 'issued',
            'items_subtotal' => '100.00',
            'delivery_fee' => '25.00',
            'grand_total' => '125.00',
            'snapshot' => [
                'order_reference' => 'CMD-TEST',
                'cooperative_order_reference' => 'SOUS-CMD-TEST',
                'cooperative_name' => $cooperative->name,
                'customer_name' => $customer->display_name,
                'customer_telephone' => $customer->telephone,
                'items' => [],
            ],
            'issued_at' => now(),
        ]);

        InvoiceLine::query()->create([
            'invoice_id' => $invoice->getKey(),
            'snapshot' => ['product' => ['product_name' => 'Produit de test']],
            'quantity' => 2,
            'unit' => 'u',
            'unit_price' => '50.00',
            'line_total' => '100.00',
        ]);

        return $invoice->load('lines');
    }
}
