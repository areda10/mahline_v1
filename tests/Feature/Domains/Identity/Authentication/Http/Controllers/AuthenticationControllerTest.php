<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Authentication\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Models\AuthenticationSession;
use App\Domains\Identity\Authentication\Services\AuthenticationSecurityService;
use App\Domains\Identity\Authentication\Support\DeviceTrustCookie;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthenticationControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $loginUrl;

    private string $logoutUrl;

    private string $userAgent =
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
        .'AppleWebKit/537.36 (KHTML, like Gecko) '
        .'Chrome/140.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        // Match the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        $this->loginUrl = route('authentication.login.store');
        $this->logoutUrl = route('authentication.logout');
    }

    public function test_login_page_renders_french_customer_prompt_and_registration_link_for_french_locale(): void
    {
        $this->get('/authentication/login?locale=fr')
            ->assertOk()
            ->assertSee('<html lang="fr"', false)
            ->assertSee('Vous êtes client ?')
            ->assertSee('Créer un compte client')
            ->assertSee('data-i18n="customerPrompt"', false)
            ->assertSee('data-i18n="customerRegister"', false)
            ->assertSee('/fr/customer/register')
            ->assertDontSee('Are you a customer?')
            ->assertDontSee('/en/customer/register');
    }

    public function test_login_page_renders_english_customer_prompt_and_registration_link_for_english_locale(): void
    {
        $this->get('/authentication/login?locale=en')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Are you a customer?')
            ->assertSee('Create a customer account')
            ->assertSee('data-i18n="customerPrompt"', false)
            ->assertSee('data-i18n="customerRegister"', false)
            ->assertSee('/en/customer/register')
            ->assertDontSee('/fr/customer/register');
    }

    public function test_login_page_renders_arabic_customer_prompt_and_registration_link_for_arabic_locale(): void
    {
        $this->get('/authentication/login?locale=ar')
            ->assertOk()
            ->assertSee('<html lang="ar"', false)
            ->assertSee('هل أنت زبون؟')
            ->assertSee('إنشاء حساب زبون')
            ->assertDontSee('هل أنت عميل؟')
            ->assertDontSee('إنشاء حساب عميل')
            ->assertSee('data-i18n="customerPrompt"', false)
            ->assertSee('data-i18n="customerRegister"', false)
            ->assertSee('/ar/customer/register')
            ->assertDontSee('Are you a customer?');
    }

    public function test_internal_password_recovery_pages_preserve_selected_locale(): void
    {
        $this->get('/password/forgot?locale=en')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('password-language')
            ->assertSee('action="'.route('password.email', ['locale' => 'en']).'"', false)
            ->assertSee(route('authentication.localized.login', ['locale' => 'en']));

        $this->get('/password/reset?token=sample-token&email=staff%40example.com&locale=ar')
            ->assertOk()
            ->assertSee('<html lang="ar"', false)
            ->assertSee('password-language')
            ->assertSee('action="'.route('password.update', ['locale' => 'ar']).'"', false)
            ->assertSee('sample-token')
            ->assertSee('staff@example.com');
    }

    public function test_guest_cannot_logout(): void
    {
        $response = $this->postJson($this->logoutUrl);

        $response->assertStatus(401);

        $response->assertJson([
            'message' => 'Unauthenticated.',
        ]);
    }

    public function test_web_logout_terminates_the_current_session_and_revokes_its_identity_session(): void
    {
        $userRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            [
                'name' => 'User',
                'is_active' => true,
            ],
        );

        $user = User::factory()->create([
            'email' => 'logout-controller@example.com',
            'cooperative_id' => Cooperative::factory()->active()->create()->getKey(),
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);

        $user->roles()->attach($userRole->getKey());

        $loginResponse = $this
            ->withHeader('User-Agent', $this->userAgent)
            ->post($this->loginUrl, [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $loginResponse->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $deviceCookie = $loginResponse->getCookie(DeviceTrustCookie::NAME);
        $this->assertNotNull($deviceCookie);
        $this->withCookie(DeviceTrustCookie::NAME, $deviceCookie->getValue());

        $authenticationSession = AuthenticationSession::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->firstOrFail();

        $logoutResponse = $this->post($this->logoutUrl);

        $logoutResponse->assertRedirect(route('authentication.login'));
        $this->assertGuest();
        $this->assertNotNull($authenticationSession->fresh()->revoked_at);
    }

    public function test_web_logout_still_ends_laravel_session_when_identity_session_reference_is_missing(): void
    {
        $user = User::factory()->create([
            'email' => 'logout-missing-session@example.com',
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($user);

        $response = $this->post($this->logoutUrl);

        $response->assertRedirect(route('authentication.login'));
        $this->assertGuest();
    }

    public function test_authentication_request_validates_required_fields(): void
    {
        $response = $this->postJson($this->loginUrl, []);

        $response->assertStatus(422);

        $response->assertJsonPath(
            'errors.email',
            fn ($errors): bool => is_array($errors) && $errors !== [],
        );

        $response->assertJsonPath(
            'errors.password',
            fn ($errors): bool => is_array($errors) && $errors !== [],
        );
    }

    public function test_invalid_email_is_rejected(): void
    {
        $response = $this->postJson(
            $this->loginUrl,
            [
                'email' => 'not-an-email',
                'password' => 'password',
            ],
        );

        $response->assertStatus(422);

        $response->assertJsonPath(
            'errors.email',
            fn ($errors): bool => is_array($errors) && $errors !== [],
        );
    }

    public function test_active_user_with_unverified_email_cannot_authenticate(): void
    {
        $user = User::factory()->create([
            'email' => 'unverified-controller@example.com',
            'password' => 'password',
            'status' => UserStatus::Active,
            'email_verified_at' => null,
        ]);

        $response = $this
            ->withHeader('User-Agent', $this->userAgent)
            ->postJson(
                $this->loginUrl,
                [
                    'email' => $user->email,
                    'password' => 'password',
                ],
            );

        $response->assertUnauthorized();

        $response->assertJson([
            'message' => 'Authentication failed.',
        ]);

        $this->assertGuest();

        $this->assertDatabaseMissing('authentication_sessions', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_super_admin_root_is_redirected_to_its_dedicated_dashboard_after_login(): void
    {
        $rootRole = Role::query()->firstOrCreate(
            ['slug' => 'super_admin_root'],
            [
                'name' => 'Super Admin Root',
                'is_active' => true,
            ],
        );

        $root = User::factory()->create([
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);

        $root->roles()->attach($rootRole->getKey());

        $response = $this->post(route('authentication.login.store'), [
            'email' => $root->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(
            route('root.backoffice.dashboard'),
        );

        $this->assertAuthenticatedAs($root);

        $sessionCookie = $response->getCookie(
            config('session.cookie'),
        );

        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());

        $this->withCookie(
            config('session.cookie'),
            $sessionCookie->getValue(),
        );

        $deviceCookie = $response->getCookie(DeviceTrustCookie::NAME);
        $this->assertNotNull($deviceCookie);
        $this->withCookie(DeviceTrustCookie::NAME, $deviceCookie->getValue());

        $dashboardResponse = $this->get(
            route('root.backoffice.dashboard'),
        );

        $dashboardResponse->assertOk();

        $this->assertAuthenticatedAs($root);
    }

    public function test_regular_user_is_redirected_to_its_personal_dashboard_after_login(): void
    {
        $userRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            [
                'name' => 'User',
                'is_active' => true,
            ],
        );

        $user = User::factory()->create([
            'password' => 'password',
            'status' => UserStatus::Active,
            'cooperative_id' => Cooperative::factory()->active()->create()->getKey(),
        ]);

        $user->roles()->attach($userRole->getKey());

        $response = $this->post(route('authentication.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $sessionCookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($sessionCookie);
        $this->assertGreaterThan(now()->getTimestamp(), $sessionCookie->getExpiresTime());
    }

    public function test_member_cannot_login_when_its_cooperative_is_inactive(): void
    {
        $cooperative = Cooperative::factory()->inactive()->create();
        $role = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'is_active' => true],
        );
        $user = User::factory()->create([
            'cooperative_id' => $cooperative->getKey(),
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);
        $user->roles()->attach($role->getKey());

        $response = $this->post($this->loginUrl, [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('authentication_sessions', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_super_admin_is_redirected_to_the_backoffice_dashboard_after_login(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'is_active' => true],
        );

        $user = User::factory()->create([
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);
        $user->roles()->attach($role->getKey());

        $response = $this->post(route('authentication.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('backoffice.dashboard'));
        $this->assertAuthenticatedAs($user);

        $sessionCookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());
    }

    public function test_cooperative_admin_is_redirected_to_the_cooperative_dashboard_after_login(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'cooperative_admin'],
            ['name' => 'Cooperative Admin', 'is_active' => true],
        );

        $user = User::factory()->create([
            'password' => 'password',
            'status' => UserStatus::Active,
            'cooperative_id' => Cooperative::factory()->active()->create()->getKey(),
        ]);
        $user->roles()->attach($role->getKey());

        $response = $this->post(route('authentication.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('backoffice.dashboard'));
        $this->assertAuthenticatedAs($user);

        $sessionCookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($sessionCookie);
        $this->assertGreaterThan(now()->getTimestamp(), $sessionCookie->getExpiresTime());
    }

    public function test_user_can_keep_multiple_active_web_sessions_on_different_devices(): void
    {
        $user = User::factory()->create([
            'email' => 'multiple-sessions@example.com',
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);

        $firstResponse = $this
            ->withHeader('User-Agent', 'MAHLINE Desktop Browser')
            ->postJson($this->loginUrl, [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $firstResponse->assertOk();

        $secondResponse = $this
            ->withHeader('User-Agent', 'MAHLINE Mobile Browser')
            ->postJson($this->loginUrl, [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $secondResponse->assertOk();

        $sessions = AuthenticationSession::query()
            ->where('user_id', $user->getKey())
            ->orderBy('authenticated_at')
            ->get();

        $this->assertCount(2, $sessions);
        $this->assertNull($sessions[0]->revoked_at);
        $this->assertNull($sessions[1]->revoked_at);
        $this->assertNotSame(
            $sessions[0]->session_id,
            $sessions[1]->session_id,
        );
    }

    public function test_user_can_authenticate_successfully(): void
    {
        $user = User::factory()->create([
            'email' => 'controller@example.com',
            'password' => 'password',
            'status' => UserStatus::Active,
        ]);

        $response = $this
            ->withHeader('User-Agent', $this->userAgent)
            ->postJson(
                $this->loginUrl,
                [
                    'email' => $user->email,
                    'password' => 'password',
                ],
            );

        $response->assertOk();

        $response->assertJson([
            'message' => 'Authentication successful.',
        ]);

        $response->assertJsonPath(
            'user.id',
            $user->getKey(),
        );

        $response->assertJsonPath(
            'user.email',
            $user->email,
        );

        $this->assertAuthenticatedAs($user);
    }

    public function test_authentication_failures_return_the_same_public_response_for_unknown_invalid_inactive_and_unverified_accounts(): void
    {
        $inactive = User::factory()->create([
            'email' => 'inactive-public-response@example.com',
            'password' => 'ValidPassword123!',
            'status' => UserStatus::Inactive,
            'email_verified_at' => now(),
        ]);

        $unverified = User::factory()->create([
            'email' => 'unverified-public-response@example.com',
            'password' => 'ValidPassword123!',
            'status' => UserStatus::Active,
            'email_verified_at' => null,
        ]);

        $active = User::factory()->create([
            'email' => 'active-public-response@example.com',
            'password' => 'ValidPassword123!',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $locked = User::factory()->create([
            'email' => 'locked-public-response@example.com',
            'password' => 'ValidPassword123!',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $securityService = app(AuthenticationSecurityService::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $securityService->recordFailedAttempt($locked->email);
        }

        $attempts = [
            [
                'email' => 'missing-public-response@example.com',
                'password' => 'ValidPassword123!',
            ],
            [
                'email' => $active->email,
                'password' => 'WrongPassword123!',
            ],
            [
                'email' => $inactive->email,
                'password' => 'ValidPassword123!',
            ],
            [
                'email' => $unverified->email,
                'password' => 'ValidPassword123!',
            ],
            [
                'email' => $locked->email,
                'password' => 'ValidPassword123!',
            ],
        ];

        foreach ($attempts as $credentials) {
            $response = $this
                ->withHeader('User-Agent', $this->userAgent)
                ->postJson($this->loginUrl, $credentials);

            $response->assertUnauthorized();
            $response->assertExactJson([
                'message' => 'Authentication failed.',
            ]);

            $this->assertGuest();
        }

        $this->assertDatabaseHas('login_histories', [
            'email' => $inactive->email,
            'event' => 'failed',
            'reason' => 'account_not_active',
        ]);

        $this->assertDatabaseHas('login_histories', [
            'email' => $unverified->email,
            'event' => 'failed',
            'reason' => 'email_not_verified',
        ]);
    }

    public function test_more_than_five_login_requests_from_one_ip_are_not_blocked_before_domain_failure_limits_apply(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $response = $this
                ->withServerVariables([
                    'REMOTE_ADDR' => '198.51.100.55',
                ])
                ->postJson($this->loginUrl, [
                    'email' => 'unknown-shared-network-'.$attempt.'@example.com',
                    'password' => 'ValidPassword123!',
                ]);

            $response->assertUnauthorized();
            $response->assertExactJson([
                'message' => 'Authentication failed.',
            ]);
        }
    }

    public function test_browser_login_validation_errors_redirect_back_to_the_form(): void
    {
        $response = $this
            ->from(route('authentication.login'))
            ->post($this->loginUrl, []);

        $response->assertRedirect(route('authentication.login'));
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_browser_login_failure_redirects_with_the_generic_error(): void
    {
        $response = $this
            ->from(route('authentication.login'))
            ->post($this->loginUrl, [
                'email' => 'unknown-browser-login@example.com',
                'password' => 'WrongPassword123!',
            ]);

        $response->assertRedirect(route('authentication.login'));
        $response->assertSessionHasErrors([
            'email' => 'Authentication failed.',
        ]);
        $this->assertGuest();
    }

    public function test_json_logout_returns_success_after_revoking_only_the_current_session(): void
    {
        $user = User::factory()->create([
            'email' => 'json-logout@example.com',
            'password' => 'ValidPassword123!',
            'status' => UserStatus::Active,
        ]);

        $loginResponse = $this
            ->withHeader('User-Agent', $this->userAgent)
            ->postJson($this->loginUrl, [
                'email' => $user->email,
                'password' => 'ValidPassword123!',
            ]);

        $loginResponse->assertOk();

        $authenticationSession = AuthenticationSession::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->firstOrFail();

        $this->postJson($this->logoutUrl)
            ->assertOk()
            ->assertExactJson([
                'message' => 'Logout successful.',
            ]);

        $this->assertGuest();
        $this->assertNotNull($authenticationSession->fresh()->revoked_at);
    }
}
