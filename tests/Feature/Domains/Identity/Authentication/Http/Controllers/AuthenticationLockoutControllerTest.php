<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Authentication\Http\Controllers;

use App\Domains\Audit\Models\AuditEvent;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authentication\Models\PersonalAccessToken;
use App\Domains\Identity\Authentication\Services\AuthenticationSecurityService;
use App\Domains\Identity\Authentication\Services\SessionService;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthenticationLockoutControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_root_can_open_the_lockout_management_page(): void
    {
        $root = $this->actor('super_admin_root');

        $this->actingAs($root)
            ->get(route('root.backoffice.security.authentication-lockouts.index'))
            ->assertOk()
            ->assertViewIs('identity.security.lockouts.index')
            ->assertSee('Déverrouillage des accès')
            ->assertSee('compteur partagé');
    }

    public function test_lockout_management_warning_is_localized(): void
    {
        $root = $this->actor('super_admin_root');
        $root->forceFill(['locale' => 'en'])->save();
        app()->setLocale('en');

        $this->actingAs($root)
            ->get(route('root.backoffice.security.authentication-lockouts.index'))
            ->assertOk()
            ->assertSee('Warning: clearing the shared IP counter')
            ->assertDontSee('Attention : effacer le compteur IP partagé');
    }

    public function test_root_can_unlock_account_ip_and_ip_email_counters_and_audit_the_action(): void
    {
        $root = $this->actor('super_admin_root');
        $target = User::factory()->create(['email' => 'locked@example.com']);
        $service = app(AuthenticationSecurityService::class);
        $ipAddress = '203.0.113.45';
        $otherEmail = 'other@example.com';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $service->recordFailedAttempt($otherEmail);
            $service->recordFailedAttemptByIpAndEmail($ipAddress, $otherEmail);
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $service->recordFailedAttempt($target->email);
            $service->recordFailedAttemptByIpAndEmail($ipAddress, $target->email);
        }

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $service->recordFailedAttemptByIp($ipAddress);
        }

        self::assertTrue($service->isLocked($target->email));
        self::assertTrue($service->isIpLocked($ipAddress));
        self::assertTrue($service->isIpEmailLocked($ipAddress, $target->email));

        $this->actingAs($root)
            ->post(route('root.backoffice.security.authentication-lockouts.unlock'), [
                'email' => $target->email,
                'ip_address' => $ipAddress,
                'reason' => 'Déblocage après vérification administrative.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        self::assertFalse($service->isLocked($target->email));
        self::assertFalse($service->isIpLocked($ipAddress));
        self::assertFalse($service->isIpEmailLocked($ipAddress, $target->email));
        self::assertTrue($service->isLocked($otherEmail));
        self::assertTrue($service->isIpEmailLocked($ipAddress, $otherEmail));

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.authentication.lockouts.unlocked',
            'actor_id' => $root->getKey(),
            'subject_id' => $target->getKey(),
        ]);

        $event = AuditEvent::query()
            ->where('event_key', 'identity.authentication.lockouts.unlocked')
            ->firstOrFail();
        self::assertSame(
            hash_hmac('sha256', $target->email, (string) config('app.key')),
            $event->metadata['email_fingerprint'],
        );
        self::assertSame(
            hash_hmac('sha256', $ipAddress, (string) config('app.key')),
            $event->metadata['ip_fingerprint'],
        );
        self::assertArrayNotHasKey('email', $event->metadata);
        self::assertArrayNotHasKey('ip_address', $event->metadata);
    }

    public function test_non_root_user_cannot_unlock_authentication_counters(): void
    {
        $superAdmin = $this->actor('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.security.authentication-lockouts.index'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('root.backoffice.security.authentication-lockouts.unlock'), [
                'email' => 'locked@example.com',
                'ip_address' => '203.0.113.45',
                'reason' => 'Déblocage administratif demandé.',
            ])
            ->assertForbidden();
    }

    public function test_root_unlock_requires_email_ip_address_and_reason(): void
    {
        $root = $this->actor('super_admin_root');

        $this->actingAs($root)
            ->from(route('root.backoffice.dashboard'))
            ->post(route('root.backoffice.security.authentication-lockouts.unlock'), [
                'email' => 'not-an-email',
                'ip_address' => 'invalid-ip',
                'reason' => 'court',
            ])
            ->assertSessionHasErrors(['email', 'ip_address', 'reason']);
    }

    public function test_root_emergency_lock_revokes_all_sessions_and_api_tokens_and_blocks_login_until_root_releases_it(): void
    {
        $root = $this->actor('super_admin_root');
        $target = User::factory()->create([
            'email' => 'emergency@example.com',
            'email_verified_at' => now(),
        ]);
        $sessions = app(SessionService::class);
        $first = $sessions->create($target, 'emergency-session-one');
        $second = $sessions->create($target, 'emergency-session-two');
        $plainToken = $target->createToken('emergency-api')->plainTextToken;

        $this->actingAs($root)
            ->post(route('root.backoffice.security.authentication-lockouts.emergency-lock'), [
                'email' => $target->email,
                'reason' => 'Suspicion confirmée de compromission du compte.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $target->refresh();
        self::assertNotNull($target->emergency_locked_at);
        self::assertFalse($target->isAuthorized());
        self::assertNotNull($first->fresh()->revoked_at);
        self::assertNotNull($second->fresh()->revoked_at);
        self::assertSame('emergency_lock', $first->fresh()->revocation_reason);
        self::assertNull(PersonalAccessToken::findToken($plainToken));

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.authentication.emergency_lock.applied',
            'subject_id' => $target->getKey(),
        ]);

        $this->actingAs($root)
            ->post(route('root.backoffice.security.authentication-lockouts.emergency-unlock'), [
                'email' => $target->email,
                'reason' => 'Investigation terminée, accès réautorisé.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $target->refresh();
        self::assertNull($target->emergency_locked_at);
        self::assertTrue($target->isAuthorized());
        self::assertNotNull($first->fresh()->revoked_at);
        self::assertNull(PersonalAccessToken::findToken($plainToken));
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.authentication.emergency_lock.released',
            'subject_id' => $target->getKey(),
        ]);
    }

    public function test_non_root_user_cannot_apply_or_release_an_emergency_lock(): void
    {
        $superAdmin = $this->actor('super_admin');
        $target = User::factory()->create(['email' => 'target@example.com']);

        $this->actingAs($superAdmin)
            ->post(route('root.backoffice.security.authentication-lockouts.emergency-lock'), [
                'email' => $target->email,
                'reason' => 'Suspicion confirmée de compromission.',
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('root.backoffice.security.authentication-lockouts.emergency-unlock'), [
                'email' => $target->email,
                'reason' => 'Fin de vérification administrative.',
            ])
            ->assertForbidden();

        self::assertNull($target->fresh()->emergency_locked_at);
    }

    private function actor(string $roleSlug): User
    {
        $actor = User::factory()->create();

        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            [
                'name' => str($roleSlug)->replace('_', ' ')->title()->toString(),
                'is_active' => true,
            ],
        );

        $actor->roles()->syncWithoutDetaching([$role->getKey()]);

        return $actor;
    }
}
