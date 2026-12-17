<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Finance;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Finance\Models\CarrierCodRemittance;
use App\Domains\Finance\Services\CarrierCodRemittanceService;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CarrierCodRemittanceAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_confirmation_permission_is_seeded_for_root_only(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $permission = Permission::query()
            ->where('slug', 'finance.carrier_cod_remittances.confirm')
            ->firstOrFail();

        $rootRole = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $superAdminRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $cooperativeAdminRole = Role::query()->where('slug', 'cooperative_admin')->firstOrFail();

        $this->assertTrue($rootRole->permissions()->whereKey($permission->getKey())->exists());
        $this->assertFalse($superAdminRole->permissions()->whereKey($permission->getKey())->exists());
        $this->assertFalse($cooperativeAdminRole->permissions()->whereKey($permission->getKey())->exists());
    }

    public function test_carrier_can_declare_and_only_see_its_own_remittances(): void
    {
        [$carrierUser, $carrier] = $this->carrierAccount('carrier-a');
        $otherUser = $this->userWithRole('delivery_carrier');

        $own = app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $carrierUser->getKey(),
            '2026-12-01',
            '2026-12-15',
            '125.50',
            'BANK-OWN-REF',
        );

        $this->actingAs($carrierUser)
            ->get(route('delivery.cod-remittances.index'))
            ->assertOk()
            ->assertSee(__('finance.carrier_cod_outstanding_total'))
            ->assertSee($own->reference)
            ->assertSee('BANK-OWN-REF')
            ->assertDontSee('BANK-OTHER-REF');

        $this->actingAs($otherUser)
            ->get(route('delivery.cod-remittances.index'))
            ->assertNotFound();

        $this->actingAs($carrierUser)
            ->post(route('delivery.cod-remittances.store'), [
                'period_start' => '2026-12-10',
                'period_end' => '2026-12-17',
                'declared_amount' => '75.25',
                'payment_method' => 'bank_transfer',
                'transfer_reference' => 'BANK-NEW-REF',
                'notes' => 'Virement hebdomadaire',
            ])
            ->assertRedirect(route('delivery.cod-remittances.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_carrier_cod_remittances', [
            'carrier_id' => $carrier->getKey(),
            'declared_by_user_id' => $carrierUser->getKey(),
            'declared_amount' => '75.25',
            'transfer_reference' => 'BANK-NEW-REF',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'BANK-NEW-REF',
            'status' => 'pending',
        ]);
    }

    public function test_carrier_can_declare_cash_handover_without_bank_reference(): void
    {
        [$carrierUser, $carrier] = $this->carrierAccount('cash-carrier');

        $this->actingAs($carrierUser)
            ->post(route('delivery.cod-remittances.store'), [
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-17',
                'declared_amount' => '250.00',
                'payment_method' => 'cash',
                'notes' => 'Remise en espèces au bureau MAHLINE',
            ])
            ->assertRedirect(route('delivery.cod-remittances.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_carrier_cod_remittances', [
            'carrier_id' => $carrier->getKey(),
            'declared_by_user_id' => $carrierUser->getKey(),
            'declared_amount' => '250.00',
            'payment_method' => 'cash',
            'payment_reference' => null,
            'transfer_reference' => null,
            'status' => 'pending',
        ]);
    }

    public function test_bank_transfer_declaration_requires_a_transfer_reference(): void
    {
        [$carrierUser] = $this->carrierAccount('missing-bank-reference');

        $this->actingAs($carrierUser)
            ->from(route('delivery.cod-remittances.index'))
            ->post(route('delivery.cod-remittances.store'), [
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-17',
                'declared_amount' => '100.00',
                'payment_method' => 'bank_transfer',
            ])
            ->assertRedirect(route('delivery.cod-remittances.index'))
            ->assertSessionHasErrors('transfer_reference');
    }

    public function test_user_without_carrier_role_cannot_open_carrier_remittance_workspace(): void
    {
        $user = $this->userWithRole('customer');

        $this->actingAs($user)
            ->get(route('delivery.cod-remittances.index'))
            ->assertForbidden();
    }

    public function test_only_root_with_confirmation_permission_can_open_backoffice_reconciliation(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $this->grantRootConfirmationPermission();
        $remittance = $this->pendingRemittance();

        $this->actingAs($root)
            ->get(route('root.backoffice.carrier-cod-remittances.index'))
            ->assertOk()
            ->assertSee($remittance->reference)
            ->assertSee('BANK-ROOT-REF');

        $superAdmin = $this->userWithRole('super_admin');
        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.carrier-cod-remittances.index'))
            ->assertForbidden();

        $customer = $this->userWithRole('customer');
        $this->actingAs($customer)
            ->get(route('root.backoffice.carrier-cod-remittances.index'))
            ->assertForbidden();
    }

    public function test_root_reconciliation_displays_cash_handover_and_optional_receipt_reference(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $this->grantRootConfirmationPermission();
        [$carrierUser, $carrier] = $this->carrierAccount('cash-root-test');

        $remittance = app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $carrierUser->getKey(),
            '2026-12-01',
            '2026-12-17',
            '45.00',
            'CASH-RECEIPT-45',
            null,
            'cash',
        );

        $this->actingAs($root)
            ->get(route('root.backoffice.carrier-cod-remittances.index'))
            ->assertOk()
            ->assertSee($remittance->reference)
            ->assertSee('CASH-RECEIPT-45')
            ->assertSee(__('delivery.remittance_cash'))
            ->assertSee(__('finance.carrier_cod_balance_title'))
            ->assertSee(__('finance.carrier_cod_outstanding_total'))
            ->assertSee(__('finance.carrier_remittance_timeline'))
            ->assertSee(__('finance.carrier_remittance_event_declared'));
    }

    public function test_root_confirmation_uses_received_amount_and_keeps_declaration_unchanged(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $this->grantRootConfirmationPermission();
        $remittance = $this->pendingRemittance();

        $this->actingAs($root)
            ->post(route('root.backoffice.carrier-cod-remittances.confirm', $remittance), [
                'received_amount' => '80.25',
            ])
            ->assertRedirect(route('root.backoffice.carrier-cod-remittances.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_carrier_cod_remittances', [
            'id' => $remittance->getKey(),
            'declared_amount' => '100.00',
            'received_amount' => '80.25',
            'status' => 'confirmed',
            'confirmed_by_user_id' => $root->getKey(),
        ]);
    }

    private function carrierAccount(string $prefix): array
    {
        $user = $this->userWithRole('delivery_carrier');
        $carrier = DeliveryCarrier::query()->forceCreate([
            'id' => (string) Str::ulid(),
            'name' => 'Transporteur '.$prefix,
            'user_id' => $user->getKey(),
            'contact_email' => $prefix.'-'.Str::lower(Str::random(8)).'@example.test',
            'is_global' => true,
            'is_active' => true,
        ]);

        return [$user, $carrier];
    }

    private function pendingRemittance(): CarrierCodRemittance
    {
        [$carrierUser, $carrier] = $this->carrierAccount('root-test');

        return app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $carrierUser->getKey(),
            '2026-12-01',
            '2026-12-15',
            '100.00',
            'BANK-ROOT-REF',
        );
    }

    private function userWithRole(string $roleSlug): User
    {
        $user = User::factory()->create([
            'email' => Str::ulid().'@example.test',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => str($roleSlug)->replace('_', ' ')->title()->toString(), 'is_active' => true],
        );

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }

    private function grantRootConfirmationPermission(): void
    {
        $rootRole = Role::query()->firstOrCreate(
            ['slug' => 'super_admin_root'],
            ['name' => 'Super Admin Root', 'is_active' => true],
        );
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'finance.carrier_cod_remittances.confirm'],
            [
                'name' => 'Confirmer les remises COD',
                'description' => 'Vérifier et confirmer les remises transporteur',
                'is_active' => true,
            ],
        );
        $rootRole->permissions()->syncWithoutDetaching([$permission->getKey()]);
    }
}
