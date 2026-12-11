<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\SuperAdminRoot\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authentication\Models\AuthenticationSession;
use App\Domains\Identity\Authentication\Models\PersonalAccessToken;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Customer\Models\CustomerEmailVerification;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Password\Notifications\PasswordResetLinkNotification;
use App\Domains\Identity\UserManagement\Models\UserInvitation;
use App\Domains\Identity\UserManagement\Notifications\UserInvitationNotification;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UserManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Match the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_root_user_index_hides_create_action_without_create_permission(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertDontSee(route('root.backoffice.users.create'));
    }

    public function test_root_user_show_hides_edit_link_without_update_permission(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);
        $target = User::factory()->create();

        $this->actingAs($root)
            ->get(route('root.backoffice.users.show', $target))
            ->assertOk()
            ->assertDontSee(route('root.backoffice.users.edit', $target));
    }

    public function test_root_can_create_super_admin_without_cooperative_and_send_invitation(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.create']);
        $this->ensureRole('super_admin');

        $payload = $this->validCreationPayload('super_admin');

        $this->actingAs($root)
            ->post(route('root.backoffice.users.store'), $payload)
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('success');

        $created = User::query()->where('email', $payload['email'])->firstOrFail();

        $this->assertSame(UserStatus::Pending, $created->status);
        $this->assertNull($created->cooperative_id);
        $this->assertNull($created->email_verified_at);
        $this->assertTrue($created->roles()->where('slug', 'super_admin')->exists());

        $invitation = UserInvitation::query()
            ->where('user_id', $created->getKey())
            ->firstOrFail();

        $this->assertNull($invitation->used_at);
        $this->assertNull($invitation->revoked_at);
        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_root_cannot_create_delivery_carrier_through_generic_user_management(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.create']);
        $this->ensureRole('delivery_carrier');

        $this->actingAs($root)
            ->get(route('root.backoffice.users.create'))
            ->assertOk()
            ->assertDontSee('delivery_carrier', false);

        $payload = $this->validCreationPayload('delivery_carrier');

        $this->actingAs($root)
            ->post(route('root.backoffice.users.store'), $payload)
            ->assertSessionHasErrors('role_slug');

        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
        $this->assertDatabaseMissing('delivery_carriers', ['contact_email' => $payload['email']]);
        Notification::assertNothingSent();
    }

    public function test_root_can_create_cooperative_admin_and_user_in_selected_cooperative(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.create']);
        $cooperative = Cooperative::factory()->create();

        foreach (['cooperative_admin', 'user'] as $roleSlug) {
            $this->ensureRole($roleSlug);
            $payload = $this->validCreationPayload($roleSlug, $cooperative->getKey());

            $this->actingAs($root)
                ->post(route('root.backoffice.users.store'), $payload)
                ->assertRedirect(route('root.backoffice.users.index'))
                ->assertSessionHas('success');

            $created = User::query()->where('email', $payload['email'])->firstOrFail();

            $this->assertSame(UserStatus::Pending, $created->status);
            $this->assertSame((string) $cooperative->getKey(), (string) $created->cooperative_id);
            $this->assertTrue($created->roles()->where('slug', $roleSlug)->exists());

            $this->assertDatabaseHas('user_invitations', [
                'user_id' => $created->getKey(),
                'used_at' => null,
                'revoked_at' => null,
            ]);
        }

        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_root_cannot_assign_super_admin_root_role_through_user_creation_form(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.create']);
        $payload = $this->validCreationPayload('super_admin_root');

        $this->actingAs($root)
            ->post(route('root.backoffice.users.store'), $payload)
            ->assertSessionHasErrors('role_slug');

        $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
        $this->assertDatabaseCount('user_invitations', 0);
        Notification::assertNothingSent();
    }

    public function test_root_can_resend_manual_verification_invitation_to_active_unverified_user(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.invite']);
        $target = $this->managedUser([
            'status' => UserStatus::Active,
            'email_verified_at' => null,
        ]);

        $oldInvitation = UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $target->getKey(),
            'purpose' => 'root_manual_verification',
            'token_hash' => hash('sha256', 'old-root-verification-token'),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        $this->actingAs($root)
            ->post(route('root.backoffice.users.resend-invitation', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $oldInvitation->refresh();

        $this->assertNotNull($oldInvitation->revoked_at);

        $newInvitation = UserInvitation::query()
            ->where('user_id', $target->getKey())
            ->whereNull('revoked_at')
            ->whereNull('used_at')
            ->firstOrFail();

        $this->assertSame('root_manual_verification', $newInvitation->purpose);
        $this->assertSame(UserStatus::Active, $target->fresh()->status);
        $this->assertNull($target->fresh()->email_verified_at);

        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_root_reactivation_activates_account_and_sends_verification_invitation(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.activate']);
        $target = $this->managedUser([
            'status' => UserStatus::Inactive,
            'email_verified_at' => null,
        ]);

        $oldInvitation = UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $target->getKey(),
            'token_hash' => hash('sha256', 'old-inactive-invitation'),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertSame(UserStatus::Active, $target->fresh()->status);
        $this->assertNull($target->fresh()->email_verified_at);
        $this->assertNotNull($oldInvitation->fresh()->revoked_at);

        $newInvitation = UserInvitation::query()
            ->where('user_id', $target->getKey())
            ->whereNull('revoked_at')
            ->whereNull('used_at')
            ->firstOrFail();

        $this->assertNotSame($oldInvitation->token_hash, $newInvitation->token_hash);
        $this->assertSame('root_manual_verification', $newInvitation->purpose);
        Notification::assertSentOnDemand(UserInvitationNotification::class);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.activated_for_email_verification',
            'actor_id' => $root->getKey(),
            'subject_id' => $target->getKey(),
        ]);
    }

    public function test_root_has_dedicated_activate_and_verify_route(): void
    {
        self::assertTrue(Route::has('root.backoffice.users.activate-and-verify'));
    }

    public function test_archived_user_must_be_restored_before_root_activation(): void
    {
        $root = $this->actor('super_admin_root', ['users.activate']);
        $target = $this->managedUser([
            'status' => UserStatus::Archived,
            'email_verified_at' => null,
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate', $target))
            ->assertForbidden();

        $this->assertSame(UserStatus::Archived, $target->fresh()->status);
        $this->assertDatabaseMissing('user_invitations', [
            'user_id' => $target->getKey(),
        ]);
    }

    public function test_root_can_deactivate_an_active_user(): void
    {
        $root = $this->actor('super_admin_root', ['users.deactivate']);
        $target = $this->managedUser(['status' => UserStatus::Active]);
        [$session, $token] = $this->createAccessCredentials($target);
        $invitation = $this->createPendingInvitation($target, 'deactivation-token');

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.deactivate', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertDatabaseHas('authentication_sessions', [
            'id' => $session->getKey(),
            'revocation_reason' => 'user_deactivated',
        ]);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_root_can_suspend_an_active_user(): void
    {
        $root = $this->actor('super_admin_root', ['users.suspend']);
        $target = $this->managedUser(['status' => UserStatus::Active]);
        [$session, $token] = $this->createAccessCredentials($target);
        $invitation = $this->createPendingInvitation($target, 'suspension-token');

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.suspend', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'status' => UserStatus::Suspended->value,
        ]);
        $this->assertSame('user_suspended', $session->fresh()->revocation_reason);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_root_can_archive_and_restore_a_user(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', [
            'users.archive',
            'users.restore',
        ]);
        $target = $this->managedUser(['status' => UserStatus::Active]);
        [$session, $token] = $this->createAccessCredentials($target);
        $invitation = $this->createPendingInvitation($target, 'archive-token');

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.archive', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'status' => UserStatus::Archived->value,
        ]);
        $this->assertSame('user_archived', $session->fresh()->revocation_reason);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);

        $session->forceFill(['revoked_at' => null, 'revocation_reason' => null])->save();
        $token->forceFill(['revoked_at' => null])->save();
        $invitation->forceFill(['revoked_at' => null])->save();

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.restore', $target))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'status' => UserStatus::Pending->value,
        ]);
        // Restoring never reactivates former invitations or credentials.
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertSame('user_restored', $session->fresh()->revocation_reason);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertDatabaseMissing('user_invitations', [
            'user_id' => $target->getKey(),
            'revoked_at' => null,
        ]);
        Notification::assertNothingSent();
    }

    public function test_root_can_soft_delete_and_restore_a_user(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', [
            'users.delete',
            'users.restore_deleted',
        ]);
        $target = $this->managedUser();
        [$session, $token] = $this->createAccessCredentials($target);
        $invitation = $this->createPendingInvitation($target, 'deleted-user-token');

        $this->actingAs($root)
            ->delete(route('root.backoffice.users.destroy', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $target->getKey()]);
        $this->assertSame('user_deleted', $session->fresh()->revocation_reason);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);

        $session->forceFill(['revoked_at' => null, 'revocation_reason' => null])->save();
        $token->forceFill(['revoked_at' => null])->save();
        $invitation->forceFill(['revoked_at' => null])->save();

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.restore-deleted', $target->getKey()))
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'deleted_at' => null,
            'status' => UserStatus::Pending->value,
            'email_verified_at' => null,
        ]);
        // Restoring a soft-deleted account leaves old sessions, tokens and invitations revoked.
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertSame('user_restored', $session->fresh()->revocation_reason);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertDatabaseMissing('user_invitations', [
            'user_id' => $target->getKey(),
            'revoked_at' => null,
        ]);
        Notification::assertNothingSent();
    }

    public function test_root_cannot_delete_its_own_permanent_account_through_the_http_route(): void
    {
        $root = $this->actor('super_admin_root', ['users.delete']);

        $this->actingAs($root)
            ->delete(route('root.backoffice.users.destroy', $root))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $root->getKey(),
            'deleted_at' => null,
        ]);
        $this->assertDatabaseMissing('audit_events', [
            'event_key' => 'identity.user.deleted',
            'subject_id' => $root->getKey(),
        ]);
    }

    public function test_root_status_cannot_be_changed_through_its_own_http_lifecycle_routes(): void
    {
        $root = $this->actor('super_admin_root', [
            'users.activate',
            'users.deactivate',
            'users.suspend',
            'users.archive',
            'users.restore',
        ]);

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate', $root))
            ->assertForbidden();
        $this->actingAs($root)
            ->patch(route('root.backoffice.users.deactivate', $root))
            ->assertForbidden();
        $this->actingAs($root)
            ->patch(route('root.backoffice.users.suspend', $root))
            ->assertForbidden();
        $this->actingAs($root)
            ->patch(route('root.backoffice.users.archive', $root))
            ->assertForbidden();
        $this->actingAs($root)
            ->patch(route('root.backoffice.users.restore', $root))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $root->getKey(),
            'status' => UserStatus::Active->value,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseMissing('audit_events', [
            'event_key' => 'identity.user.status_changed',
            'subject_id' => $root->getKey(),
        ]);
    }

    public function test_super_admin_cannot_use_root_lifecycle_routes(): void
    {
        $superAdmin = $this->actor('super_admin', [
            'users.activate',
            'users.deactivate',
            'users.suspend',
            'users.archive',
            'users.restore',
            'users.delete',
            'users.restore_deleted',
        ]);
        $pending = User::factory()->create(['status' => UserStatus::Pending]);
        $active = User::factory()->create(['status' => UserStatus::Active]);
        $archived = User::factory()->create(['status' => UserStatus::Archived]);

        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.users.activate', $pending))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.users.deactivate', $active))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.users.suspend', $active))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.users.archive', $active))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.users.restore', $archived))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->delete(route('root.backoffice.users.destroy', $active))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $pending->getKey(),
            'status' => UserStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $active->getKey(),
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $archived->getKey(),
            'status' => UserStatus::Archived->value,
        ]);
    }

    public function test_root_can_update_user_profile_and_role(): void
    {
        $root = $this->actor('super_admin_root', ['users.view', 'users.update']);
        $target = User::factory()->create([
            'status' => UserStatus::Active,
            'first_name' => 'Ancien',
            'last_name' => 'Nom',
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());
        $this->ensureRole('cooperative_admin');
        $cooperative = Cooperative::factory()->create();
        [$session, $token] = $this->createAccessCredentials($target);

        $this->actingAs($root)
            ->get(route('root.backoffice.users.edit', $target))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.edit')
            ->assertSee('Modifier un utilisateur')
            ->assertDontSee('super_admin_root');

        $this->actingAs($root)
            ->put(route('root.backoffice.users.update', $target), [
                'first_name' => 'Nouveau',
                'last_name' => 'Nom',
                'email' => $target->email,
                'telephone' => '+212622222222',
                'role_slug' => 'cooperative_admin',
                'cooperative_id' => $cooperative->getKey(),
            ])
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('Nouveau Nom', $target->display_name);
        $this->assertSame('+212622222222', $target->telephone);
        $this->assertSame((string) $cooperative->getKey(), (string) $target->cooperative_id);
        $this->assertSame(['cooperative_admin'], $target->roles()->pluck('slug')->all());
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);
    }

    public function test_root_email_change_requires_verification_and_sends_new_invitation(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.view', 'users.update']);
        $cooperative = Cooperative::factory()->create();
        $target = User::factory()->create([
            'status' => UserStatus::Active,
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());

        $this->actingAs($root)
            ->put(route('root.backoffice.users.update', $target), [
                'first_name' => $target->first_name,
                'last_name' => $target->last_name,
                'email' => 'changed-address@example.test',
                'telephone' => $target->telephone,
                'role_slug' => 'user',
                'cooperative_id' => $cooperative->getKey(),
            ])
            ->assertRedirect(route('root.backoffice.users.show', $target))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('changed-address@example.test', $target->email);
        $this->assertNull($target->email_verified_at);
        $this->assertDatabaseHas('user_invitations', [
            'user_id' => $target->getKey(),
            'used_at' => null,
            'revoked_at' => null,
        ]);
        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_root_cannot_edit_another_root_account(): void
    {
        $root = $this->actor('super_admin_root', ['users.view', 'users.update']);
        $protectedRoot = $this->actor('super_admin_root', ['users.view', 'users.update']);

        $this->actingAs($root)
            ->get(route('root.backoffice.users.edit', $protectedRoot))
            ->assertNotFound();

        $this->actingAs($root)
            ->put(route('root.backoffice.users.update', $protectedRoot), [
                'first_name' => 'Intrusion',
                'last_name' => 'Test',
                'email' => $protectedRoot->email,
                'telephone' => $protectedRoot->telephone,
                'role_slug' => 'user',
            ])
            ->assertNotFound();

        self::assertSame(UserStatus::Active, $protectedRoot->fresh()->status);
        self::assertSame(
            ['super_admin_root'],
            $protectedRoot->fresh()->roles()->pluck('slug')->all(),
        );
    }

    public function test_root_cannot_assign_root_role_through_user_edit(): void
    {
        $root = $this->actor('super_admin_root', ['users.view', 'users.update']);
        $target = User::factory()->create();
        $target->roles()->attach($this->ensureRole('user')->getKey());

        $this->actingAs($root)
            ->put(route('root.backoffice.users.update', $target), [
                'first_name' => $target->first_name,
                'last_name' => $target->last_name,
                'email' => $target->email,
                'telephone' => $target->telephone,
                'role_slug' => 'super_admin_root',
            ])
            ->assertSessionHasErrors('role_slug');

        $this->assertSame(['user'], $target->fresh()->roles()->pluck('slug')->all());
    }

    public function test_root_can_manage_super_admin_cooperative_assignments_in_root_workspace(): void
    {
        $root = $this->actor('super_admin_root', [
            'users.view',
            'users.assign_super_admin',
            'users.unassign_super_admin',
        ]);
        $superAdmin = User::factory()->create(['status' => UserStatus::Active]);
        $superAdmin->roles()->attach($this->ensureRole('super_admin')->getKey());
        $cooperative = Cooperative::factory()->create();

        $this->actingAs($root)
            ->get(route('root.backoffice.users.cooperatives.index', $superAdmin))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.cooperatives')
            ->assertSee('Affectations des coopératives')
            ->assertSee($cooperative->name);

        $this->actingAs($root)
            ->post(route('root.backoffice.users.cooperatives.store', [
                'superAdmin' => $superAdmin,
                'cooperative' => $cooperative,
            ]))
            ->assertRedirect(route('root.backoffice.users.cooperatives.index', $superAdmin))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('super_admin_cooperative', [
            'super_admin_id' => $superAdmin->getKey(),
            'cooperative_id' => $cooperative->getKey(),
        ]);

        $this->actingAs($root)
            ->delete(route('root.backoffice.users.cooperatives.destroy', [
                'superAdmin' => $superAdmin,
                'cooperative' => $cooperative,
            ]))
            ->assertRedirect(route('root.backoffice.users.cooperatives.index', $superAdmin))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('super_admin_cooperative', [
            'super_admin_id' => $superAdmin->getKey(),
            'cooperative_id' => $cooperative->getKey(),
        ]);
    }

    /**
     * @return array{AuthenticationSession, PersonalAccessToken}
     */
    private function createPendingInvitation(User $user, string $token): UserInvitation
    {
        return UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->getKey(),
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHour(),
            'created_at' => now(),
        ]);
    }

    private function createAccessCredentials(User $user): array
    {
        $session = AuthenticationSession::query()->create([
            'user_id' => $user->getKey(),
            'session_id' => 'test-session-'.str()->random(40),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'MAHLINE feature test',
            'browser' => 'Test Browser',
            'device' => 'Test Device',
            'authenticated_at' => now(),
            'last_activity_at' => now(),
        ]);

        $token = $user->createToken('MAHLINE feature test')->accessToken;

        return [$session, $token];
    }

    /**
     * @return array<string, string>
     */
    private function validCreationPayload(
        string $roleSlug,
        string|int|null $cooperativeId = null,
        UserStatus $status = UserStatus::Pending,
    ): array {
        return [
            'first_name' => 'Amina',
            'last_name' => 'Test',
            'email' => fake()->unique()->safeEmail(),
            'telephone' => '+212600000000',
            'role_slug' => $roleSlug,
            'status' => $status->value,
            ...($cooperativeId === null ? [] : [
                'cooperative_id' => (string) $cooperativeId,
            ]),
        ];
    }

    private function managedUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->syncWithoutDetaching([$this->ensureRole('user')->getKey()]);

        return $user;
    }

    private function ensureRole(string $slug): Role
    {
        return Role::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => str($slug)->replace('_', ' ')->title()->toString(),
                'is_active' => true,
            ],
        );
    }

    public function test_root_can_open_its_dedicated_user_list(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);
        $target = User::factory()->create(['display_name' => 'Utilisateur Root']);
        $target->roles()->attach($this->ensureRole('user')->getKey());

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.index')
            ->assertSee('Navigation Root')
            ->assertDontSee('Navigation principale')
            ->assertSee('Utilisateur Root')
            ->assertSee('Déconnexion')
            ->assertSee('root-users-filter-grid', false)
            ->assertSee('root-users-table', false)
            ->assertSee('data-label="'.__('user_management.action').'"', false);
    }

    public function test_root_user_list_includes_internal_accounts_with_inactive_roles_and_non_active_statuses(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);

        $inactiveRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'Utilisateur', 'is_active' => true],
        );
        $inactiveRole->forceFill(['is_active' => false])->save();

        $target = User::factory()->create([
            'display_name' => 'Compte utilisateur suspendu visible',
            'status' => UserStatus::Suspended,
        ]);
        $target->roles()->attach($inactiveRole->getKey());

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.index')
            ->assertSee('Compte utilisateur suspendu visible')
            ->assertSee('Utilisateur')
            ->assertSee(__('identity.statuses.suspended'));
    }

    public function test_root_user_list_includes_customer_and_root_accounts(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);
        $customerRole = $this->ensureRole('customer');
        $customer = User::factory()->create(['display_name' => 'Client boutique visible']);
        $customer->roles()->attach($customerRole->getKey());

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.index')
            ->assertSee('Client boutique visible')
            ->assertSee(__('identity.roles.customer'))
            ->assertSee($root->display_name)
            ->assertSee(__('identity.roles.super_admin_root'))
            ->assertSee('Consultation limitée');

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index', ['role' => 'customer']))
            ->assertOk()
            ->assertSee('Client boutique visible')
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->getCollection()->contains(fn (User $listedUser): bool => $listedUser->is($customer)));
    }

    public function test_root_can_open_its_dedicated_user_creation_form(): void
    {
        $root = $this->actor('super_admin_root', ['users.create']);
        Cooperative::factory()->create(['name' => 'Coopérative Root']);

        Role::query()->firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'is_active' => true],
        );

        $this->actingAs($root)
            ->get(route('root.backoffice.users.create'))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.create')
            ->assertSee('Navigation Root')
            ->assertDontSee('Navigation principale')
            ->assertSee('Coopérative Root')
            ->assertViewHas('roles', fn ($roles) => $roles->contains('slug', 'super_admin'));
    }

    public function test_root_can_open_user_detail_in_its_dedicated_space(): void
    {
        $root = $this->actor('super_admin_root', ['users.view']);
        $target = User::factory()->create(['display_name' => 'Utilisateur détaillé Root']);

        $this->actingAs($root)
            ->get(route('root.backoffice.users.show', $target))
            ->assertOk()
            ->assertViewIs('super-admin-root.users.show')
            ->assertSee('Navigation Root')
            ->assertDontSee('Navigation principale')
            ->assertSee('Utilisateur détaillé Root');
    }

    public function test_super_admin_cannot_access_root_user_management_routes_directly(): void
    {
        $superAdmin = $this->actor('super_admin', [
            'users.view',
            'users.create',
            'users.activate',
            'users.deactivate',
            'users.suspend',
        ]);
        $target = User::factory()->create();

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.users.index'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.users.create'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.users.show', $target))
            ->assertForbidden();
    }

    /**
     * @param  list<string>  $permissions
     */
    private function actor(string $roleSlug, array $permissions): User
    {
        $actor = User::factory()->create();

        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            [
                'name' => str($roleSlug)->replace('_', ' ')->title()->toString(),
                'is_active' => true,
            ],
        );

        foreach ($permissions as $slug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => str($slug)->replace('.', ' ')->title()->toString(),
                    'is_active' => true,
                ],
            );

            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }

        $actor->roles()->syncWithoutDetaching([$role->getKey()]);

        return $actor;
    }

    public function test_root_can_activate_customer_verify_email_and_send_secure_password_reset_link(): void
    {
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $customerRole = $this->ensureRole('customer');
        $target = User::factory()->create([
            'display_name' => 'Client à activer',
            'first_name' => 'Amina',
            'last_name' => 'Test',
            'email' => 'client.activation@example.test',
            'status' => UserStatus::Inactive,
            'email_verified_at' => null,
            'must_change_password' => false,
        ]);
        $target->roles()->attach($customerRole->getKey());

        [$session, $token] = $this->createAccessCredentials($target);
        $invitation = $this->createPendingInvitation($target, 'customer-old-invitation');
        $customerVerification = CustomerEmailVerification::query()->create([
            'user_id' => $target->getKey(),
            'token_hash' => hash('sha256', 'customer-pending-verification'),
            'expires_at' => now()->addHour(),
            'created_at' => now(),
        ]);
        $originalPasswordHash = (string) $target->password;

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertSee('Client à activer')
            ->assertSee(__('user_management.root_activate_verify'));

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('success');

        $activated = $target->fresh();

        $this->assertSame(UserStatus::Active, $activated->status);
        $this->assertNotNull($activated->email_verified_at);
        $this->assertTrue($activated->must_change_password);
        $this->assertNotSame($originalPasswordHash, $activated->password);
        $this->assertDatabaseHas('user_password_histories', ['user_id' => $target->getKey()]);
        $this->assertDatabaseHas('password_reset_tokens', [
            'user_id' => $target->getKey(),
            'used_at' => null,
        ]);
        Notification::assertSentOnDemand(PasswordResetLinkNotification::class);

        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertSame('root_activation_reset_temporary_password', $session->fresh()->revocation_reason);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertNotNull($customerVerification->fresh()->revoked_at);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.activated_and_email_verified_by_root',
            'actor_id' => $root->getKey(),
            'subject_id' => $target->getKey(),
        ]);
    }

    public function test_root_can_activate_and_verify_user_with_generic_password_without_sending_email(): void
    {
        config(['identity.generic_first_login_password' => 'TestOnlyGenericPassword@1234']);
        Notification::fake();

        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $target = User::factory()->create([
            'display_name' => 'Utilisateur GenPass',
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
            'must_change_password' => false,
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertSee(__('user_management.root_genpass'));

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify-genpass', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('success', __('user_management.account_activated_generic_password'));

        $activated = $target->fresh();

        $this->assertSame(UserStatus::Active, $activated->status);
        $this->assertNotNull($activated->email_verified_at);
        $this->assertTrue($activated->must_change_password);
        $this->assertTrue(Hash::check('TestOnlyGenericPassword@1234', $activated->password));
        $this->assertDatabaseHas('user_password_histories', ['user_id' => $target->getKey()]);
        $this->assertDatabaseMissing('password_reset_tokens', ['user_id' => $target->getKey()]);
        Notification::assertNothingSent();

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.activated_and_email_verified_by_root',
            'actor_id' => $root->getKey(),
            'subject_id' => $target->getKey(),
        ]);
    }

    public function test_genpass_activation_rejects_a_secret_that_does_not_meet_password_policy(): void
    {
        config(['identity.generic_first_login_password' => 'weak-password']);

        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $target = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
            'must_change_password' => false,
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());
        $originalPassword = $target->password;

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify-genpass', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('error', 'The configured generic first-login password is invalid or was previously used by this account.');

        $this->assertSame(UserStatus::Pending, $target->fresh()->status);
        $this->assertNull($target->fresh()->email_verified_at);
        $this->assertFalse($target->fresh()->must_change_password);
        $this->assertSame($originalPassword, $target->fresh()->password);
        $this->assertDatabaseMissing('user_password_histories', ['user_id' => $target->getKey()]);
    }

    public function test_genpass_activation_rejects_a_password_from_the_users_recent_password_history(): void
    {
        $genericPassword = 'TestOnlyGenericPassword@1234';
        config(['identity.generic_first_login_password' => $genericPassword]);

        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $target = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
            'must_change_password' => false,
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());

        DB::table('user_password_histories')->insert([
            'id' => (string) Str::ulid(),
            'user_id' => $target->getKey(),
            'password_hash' => Hash::make($genericPassword),
            'created_at' => now()->subDay(),
        ]);
        $originalPassword = $target->password;

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify-genpass', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('error', 'The configured generic first-login password is invalid or was previously used by this account.');

        $this->assertSame(UserStatus::Pending, $target->fresh()->status);
        $this->assertNull($target->fresh()->email_verified_at);
        $this->assertFalse($target->fresh()->must_change_password);
        $this->assertSame($originalPassword, $target->fresh()->password);
        $this->assertDatabaseCount('user_password_histories', 1);
    }

    public function test_genpass_activation_is_blocked_when_the_environment_secret_is_missing(): void
    {
        config(['identity.generic_first_login_password' => null]);

        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $target = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
            'must_change_password' => false,
        ]);
        $target->roles()->attach($this->ensureRole('user')->getKey());
        $originalPassword = $target->password;

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify-genpass', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('error', 'The generic first-login password is not configured.');

        $this->assertSame(UserStatus::Pending, $target->fresh()->status);
        $this->assertNull($target->fresh()->email_verified_at);
        $this->assertFalse($target->fresh()->must_change_password);
        $this->assertSame($originalPassword, $target->fresh()->password);
    }

    public function test_root_can_deactivate_every_supported_account_role_without_cooperative_scope(): void
    {
        $root = $this->actor('super_admin_root', ['users.deactivate']);

        foreach (['customer', 'user', 'cooperative_admin', 'super_admin'] as $roleSlug) {
            $target = User::factory()->create([
                'status' => UserStatus::Active,
                'cooperative_id' => null,
            ]);
            $target->roles()->attach($this->ensureRole($roleSlug)->getKey());

            $expectedRedirect = $roleSlug === 'customer'
                ? route('root.backoffice.users.index')
                : route('root.backoffice.users.show', $target);

            $this->actingAs($root)
                ->patch(route('root.backoffice.users.deactivate', $target))
                ->assertRedirect($expectedRedirect)
                ->assertSessionHas('success');

            $this->assertSame(UserStatus::Inactive, $target->fresh()->status);
        }
    }

    public function test_root_can_reactivate_an_inactive_customer_without_resetting_verified_email_or_password(): void
    {
        $root = $this->actor('super_admin_root', ['users.view', 'users.activate']);
        $customerRole = $this->ensureRole('customer');
        $target = User::factory()->create([
            'display_name' => 'Client réactivable',
            'first_name' => 'Salma',
            'last_name' => 'Test',
            'email' => 'client.reactivation@example.test',
            'status' => UserStatus::Inactive,
            'email_verified_at' => now()->subDay(),
            'must_change_password' => false,
        ]);
        $target->roles()->attach($customerRole->getKey());

        [$session, $token] = $this->createAccessCredentials($target);
        $originalPassword = (string) $target->password;
        $verifiedAt = $target->email_verified_at;

        $this->actingAs($root)
            ->get(route('root.backoffice.users.index'))
            ->assertOk()
            ->assertSee('Client réactivable')
            ->assertSee('Réactiver le client');

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate', $target))
            ->assertRedirect(route('root.backoffice.users.index'))
            ->assertSessionHas('success');

        $reactivated = $target->fresh();

        $this->assertSame(UserStatus::Active, $reactivated->status);
        $this->assertSame($verifiedAt?->toISOString(), $reactivated->email_verified_at?->toISOString());
        $this->assertSame($originalPassword, $reactivated->password);
        $this->assertFalse($reactivated->must_change_password);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNotNull($token->fresh()->revoked_at);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.customer.reactivated_by_root',
            'actor_id' => $root->getKey(),
            'subject_id' => $target->getKey(),
        ]);
    }

    public function test_root_can_archive_and_restore_every_managed_role_including_customer(): void
    {
        $root = $this->actor('super_admin_root', [
            'users.archive',
            'users.restore',
        ]);

        foreach (['super_admin', 'cooperative_admin', 'user', 'customer'] as $roleSlug) {
            $target = User::factory()->create([
                'status' => UserStatus::Active,
                'email_verified_at' => now()->subDay(),
                'cooperative_id' => null,
            ]);
            $target->roles()->attach($this->ensureRole($roleSlug)->getKey());

            $destination = $roleSlug === 'customer'
                ? route('root.backoffice.users.index')
                : route('root.backoffice.users.show', $target);

            $this->actingAs($root)
                ->patch(route('root.backoffice.users.archive', $target))
                ->assertRedirect($destination)
                ->assertSessionHas('success');

            $this->assertSame(UserStatus::Archived, $target->fresh()->status);

            $this->actingAs($root)
                ->patch(route('root.backoffice.users.restore', $target))
                ->assertRedirect($destination)
                ->assertSessionHas('success');

            $expectedRestoredStatus = $roleSlug === 'customer'
                ? UserStatus::Inactive
                : UserStatus::Pending;

            $this->assertSame($expectedRestoredStatus, $target->fresh()->status);
            $this->assertDatabaseHas('audit_events', [
                'event_key' => 'identity.user.status_changed',
                'actor_id' => $root->getKey(),
                'subject_id' => $target->getKey(),
            ]);
        }
    }

    public function test_root_cannot_activate_and_verify_its_own_account(): void
    {
        $root = $this->actor('super_admin_root', ['users.activate']);

        $this->actingAs($root)
            ->patch(route('root.backoffice.users.activate-and-verify', $root))
            ->assertForbidden();
    }
}
