<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Authentication\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authentication\Models\AuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApiTokenManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_each_role_can_open_personal_api_token_management_page(): void
    {
        foreach (['super_admin_root', 'super_admin', 'cooperative_admin', 'user'] as $roleSlug) {
            $user = $this->actor($roleSlug);
            $route = $roleSlug === 'super_admin_root'
                ? 'root.backoffice.security.api-tokens.index'
                : 'backoffice.security.api-tokens.index';

            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertViewIs('identity.security.api-tokens.index')
                ->assertSee('Mes clés API');
        }
    }

    public function test_api_token_validity_period_is_localized(): void
    {
        $user = $this->actor('user');
        $user->forceFill(['locale' => 'en'])->save();
        app()->setLocale('en');

        $this->actingAs($user)
            ->get(route('backoffice.security.api-tokens.index'))
            ->assertOk()
            ->assertSee('Validity period')
            ->assertSee('90 days')
            ->assertDontSee('90 jours');
    }

    public function test_owner_can_create_and_revoke_a_token_from_personal_backoffice(): void
    {
        $user = $this->actor('user');

        $csrfToken = str()->random(40);

        $this->withSession(['_token' => $csrfToken])
            ->actingAs($user)
            ->post(route('backoffice.security.api-tokens.store'), [
                '_token' => $csrfToken,
                'name' => 'web-personal-key',
            ])
            ->assertRedirect(route('backoffice.security.api-tokens.index'))
            ->assertSessionHas('new_api_token')
            ->assertSessionHas('success');

        $token = $user->tokens()->firstOrFail();

        $this->get(route('backoffice.security.api-tokens.index'))
            ->assertOk()
            ->assertSee('web-personal-key');

        $csrfToken = str()->random(40);

        $this->withSession(['_token' => $csrfToken])
            ->delete(route('backoffice.security.api-tokens.destroy', $token), [
                '_token' => $csrfToken,
            ])
            ->assertRedirect(route('backoffice.security.api-tokens.index'));

        self::assertNotNull($token->fresh()->revoked_at);
    }

    public function test_root_can_consult_and_revoke_tokens_on_any_user_detail_page(): void
    {
        $root = $this->actor('super_admin_root');
        $target = $this->actor('user');
        $token = $target->createToken('root-managed-key');

        $this->actingAs($root)
            ->get(route('root.backoffice.users.show', $target))
            ->assertOk()
            ->assertViewHas('apiTokens')
            ->assertSee('Clés API de l’utilisateur')
            ->assertSee('root-managed-key');

        $csrfToken = str()->random(40);

        $this->withSession(['_token' => $csrfToken])
            ->delete(route('root.backoffice.users.api-tokens.destroy', [
                'user' => $target,
                'token' => $token->accessToken,
            ]), [
                '_token' => $csrfToken,
            ])
            ->assertRedirect(route('root.backoffice.users.show', $target));

        self::assertNotNull($token->accessToken->fresh()->revoked_at);
    }

    public function test_non_root_cannot_open_root_user_token_management_routes(): void
    {
        $user = $this->actor('super_admin');
        $target = $this->actor('user');
        $token = $target->createToken('protected-key');

        $csrfToken = str()->random(40);

        $this->withSession(['_token' => $csrfToken])
            ->actingAs($user)
            ->delete(route('root.backoffice.users.api-tokens.destroy', [
                'user' => $target,
                'token' => $token->accessToken,
            ]), [
                '_token' => $csrfToken,
            ])
            ->assertForbidden();

        self::assertNull($token->accessToken->fresh()->revoked_at);
    }

    public function test_root_can_revoke_all_target_tokens_from_user_detail_without_revoking_web_sessions(): void
    {
        $root = $this->actor('super_admin_root');
        $target = $this->actor('cooperative_admin');
        $first = $target->createToken('root-web-first-key')->accessToken;
        $second = $target->createToken('root-web-second-key')->accessToken;

        $session = AuthenticationSession::query()->create([
            'user_id' => $target->getKey(),
            'session_id' => 'root-web-api-token-global-revoke-session',
            'authenticated_at' => now(),
            'last_activity_at' => now(),
        ]);

        $csrfToken = str()->random(40);

        $this->withSession(['_token' => $csrfToken])
            ->actingAs($root)
            ->delete(route('root.backoffice.users.api-tokens.destroy-all', $target), [
                '_token' => $csrfToken,
            ])
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        self::assertNotNull($first->fresh()->revoked_at);
        self::assertNotNull($second->fresh()->revoked_at);
        self::assertNull($session->fresh()->revoked_at);
    }

    public function test_root_cannot_manage_customer_tokens_from_the_web_fiche_routes(): void
    {
        $root = $this->actor('super_admin_root');
        $customer = $this->actor('customer');
        $token = $customer->createToken('customer-private-token');

        $this->actingAs($root)
            ->delete(route('root.backoffice.users.api-tokens.destroy', [
                'user' => $customer,
                'token' => $token->accessToken,
            ]))
            ->assertNotFound();

        self::assertNull($token->accessToken->fresh()->revoked_at);
    }

    public function test_root_cannot_manage_customer_tokens_from_the_sanctum_api_routes(): void
    {
        $root = $this->actor('super_admin_root');
        $customer = $this->actor('customer');
        $token = $customer->createToken('customer-api-private-token');

        $rootToken = $root->createToken('root-api-test', ['users.view']);

        $this->withToken($rootToken->plainTextToken)
            ->getJson(route('identity.root.users.tokens.index', $customer))
            ->assertNotFound();

        $this->withToken($rootToken->plainTextToken)
            ->deleteJson(route('identity.root.users.tokens.destroy', [
                'user' => $customer,
                'token' => $token->accessToken,
            ]))
            ->assertNotFound();

        self::assertNull($token->accessToken->fresh()->revoked_at);
    }

    private function actor(string $roleSlug): User
    {
        $attributes = in_array($roleSlug, ['cooperative_admin', 'user'], true)
            ? ['cooperative_id' => Cooperative::factory()->active()->create()->getKey()]
            : [];
        $user = User::factory()->create($attributes + [
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            [
                'name' => str($roleSlug)->replace('_', ' ')->title()->toString(),
                'is_active' => true,
            ],
        );

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        if ($roleSlug === 'super_admin_root') {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => 'users.view'],
                ['name' => 'View users', 'is_active' => true],
            );

            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }

        return $user;
    }
}
