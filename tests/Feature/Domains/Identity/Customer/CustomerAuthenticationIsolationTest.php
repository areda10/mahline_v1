<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Customer;

use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class CustomerAuthenticationIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );
    }

    public function test_guest_sees_customer_login_form_with_customer_only_action(): void
    {
        $this->get(route('customer.login', ['locale' => 'fr']))
            ->assertOk()
            ->assertSee(route('customer.login.store', ['locale' => 'fr']), false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-controls="password"', false)
            ->assertDontSee(route('authentication.login.store'), false);
    }

    public function test_customer_dashboard_exposes_only_customer_domain_cards(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('customer-domain-grid', false)
            ->assertSee('customer-domain-card', false)
            ->assertSee(route('storefront.products.index', ['locale' => app()->getLocale()]))
            ->assertSee(route('sales.cart.page', ['locale' => app()->getLocale()]))
            ->assertSee(route('customer.orders.index'))
            ->assertSee(route('customer.finance.invoices.index'))
            ->assertSee(route('customer.profile.edit'))
            ->assertDontSee(route('backoffice.inventory.index'));
    }

    public function test_customer_cannot_authenticate_through_internal_login(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['password' => Hash::make('MosaicRiver728!')])->save();

        $this->post(route('authentication.login.store'), [
            'email' => $customer->email,
            'password' => 'MosaicRiver728!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_internal_account_cannot_authenticate_through_customer_login(): void
    {
        $internalRole = Role::query()->firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'is_active' => true],
        );

        $internalUser = User::factory()->create([
            'email' => 'internal@example.com',
            'password' => Hash::make('MosaicRiver728!'),
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $internalUser->roles()->attach($internalRole->getKey());

        $this->post(route('customer.login.store', ['locale' => 'fr']), [
            'email' => $internalUser->email,
            'password' => 'MosaicRiver728!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_logout_uses_customer_login_route_and_ends_only_current_session(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.logout'))
            ->assertRedirect(route('customer.login', ['locale' => 'fr']));

        $this->assertGuest();
    }

    public function test_customer_cannot_access_internal_personal_security_routes(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('backoffice.security.sessions.index'))
            ->assertForbidden();
    }

    public function test_customer_cannot_use_generic_internal_logout_or_password_routes(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post(route('authentication.logout'))
            ->assertForbidden();

        $this->assertAuthenticatedAs($customer);

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('security.password.edit'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('password.force-change.edit'))
            ->assertForbidden();
    }

    public function test_internal_account_cannot_use_customer_security_password_routes(): void
    {
        $internalRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'is_active' => true],
        );

        $internalUser = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $internalUser->roles()->attach($internalRole->getKey());

        $this->actingAs($internalUser)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.security.password.edit'))
            ->assertForbidden();

        $this->actingAs($internalUser)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.logout'))
            ->assertForbidden();
    }

    public function test_customer_with_forced_password_change_uses_customer_security_routes_and_layout(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['must_change_password' => true])->save();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.password.force-change.edit'))
            ->assertOk()
            ->assertSee('Mon espace')
            ->assertSee(route('customer.password.force-change.update'), false)
            ->assertDontSee(route('password.force-change.update'), false);
    }

    public function test_customer_with_forced_password_change_is_redirected_to_customer_route_from_home(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['must_change_password' => true])->save();

        $this->actingAs($customer)
            ->get('/')
            ->assertRedirect(route('customer.password.force-change.edit'));
    }

    public function test_customer_with_forced_password_change_can_use_customer_logout(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['must_change_password' => true])->save();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.logout'))
            ->assertRedirect(route('customer.login', ['locale' => 'fr']));

        $this->assertGuest();
    }

    private function customer(): User
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $customer->roles()->attach(
            Role::query()->where('slug', 'customer')->value('id'),
        );

        return $customer;
    }
}
