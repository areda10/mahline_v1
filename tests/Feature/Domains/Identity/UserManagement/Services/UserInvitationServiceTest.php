<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\UserManagement\Services;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\UserManagement\Exceptions\UserInvitationDeliveryException;
use App\Domains\Identity\UserManagement\Models\UserInvitation;
use App\Domains\Identity\UserManagement\Notifications\UserInvitationNotification;
use App\Domains\Identity\UserManagement\Services\UserInvitationService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UserInvitationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sending_new_invitation_revokes_previous_active_invitation(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
        ]);

        $previousInvitation = UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->getKey(),
            'token_hash' => hash('sha256', 'previous-token'),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        app(UserInvitationService::class)->sendInvitation($user);

        $previousInvitation->refresh();

        $this->assertNotNull($previousInvitation->revoked_at);
        $this->assertNull($previousInvitation->used_at);

        $newInvitation = UserInvitation::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->whereNull('used_at')
            ->firstOrFail();

        $this->assertNotSame(
            $previousInvitation->token_hash,
            $newInvitation->token_hash,
        );

        $this->assertTrue(
            $newInvitation->expires_at->between(
                now()->addMinutes(59),
                now()->addMinutes(61),
            ),
        );

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.invitation_created',
            'subject_id' => $user->getKey(),
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.invitation_sent',
            'subject_id' => $user->getKey(),
        ]);

        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
        );
    }

    public function test_sending_invitation_to_pending_unverified_user_is_allowed(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
        ]);

        app(UserInvitationService::class)->sendInvitation($user);

        $this->assertDatabaseHas('user_invitations', [
            'user_id' => $user->getKey(),
            'used_at' => null,
            'revoked_at' => null,
        ]);

        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
        );
    }

    public function test_root_manual_verification_invitation_is_allowed_for_active_unverified_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => null,
        ]);

        app(UserInvitationService::class)->sendInvitation(
            $user,
            'root_manual_verification',
        );

        $invitation = UserInvitation::query()
            ->where('user_id', $user->getKey())
            ->firstOrFail();

        $this->assertSame('root_manual_verification', $invitation->purpose);
        $this->assertNull($invitation->used_at);
        $this->assertNull($invitation->revoked_at);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'status' => UserStatus::Active->value,
            'email_verified_at' => null,
        ]);

        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
        );
    }

    public function test_active_user_can_accept_root_manual_verification_invitation_without_status_change(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Alice',
            'last_name' => 'Example',
            'display_name' => 'Alice Example',
            'email' => 'alice.example@invitation.test',
            'status' => UserStatus::Active,
            'email_verified_at' => null,
            'must_change_password' => true,
        ]);

        $token = 'root-manual-verification-token';

        $invitation = UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->getKey(),
            'purpose' => 'root_manual_verification',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        $service = app(UserInvitationService::class);

        $service->validateInvitation($token);

        $acceptedUser = $service->acceptInvitation(
            $token,
            'MahlineSecure2026!',
        );

        $this->assertSame(UserStatus::Active, $acceptedUser->status);
        $this->assertNotNull($acceptedUser->email_verified_at);
        $this->assertFalse((bool) $acceptedUser->must_change_password);
        $this->assertTrue(Hash::check(
            'MahlineSecure2026!',
            $acceptedUser->password,
        ));

        $this->assertNotNull($invitation->fresh()->used_at);
        $this->assertNull($invitation->fresh()->revoked_at);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.invitation_accepted',
            'subject_id' => $user->getKey(),
        ]);
    }

    public function test_root_manual_verification_invitation_is_rejected_after_user_is_suspended(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => null,
        ]);

        $token = 'root-manual-verification-suspended-token';

        UserInvitation::query()->create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->getKey(),
            'purpose' => 'root_manual_verification',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        $user->status = UserStatus::Suspended;
        $user->save();

        try {
            app(UserInvitationService::class)->validateInvitation($token);

            $this->fail('A suspended user must not use a root verification invitation.');
        } catch (\DomainException $exception) {
            $this->assertSame(
                'The account status does not allow this invitation to be accepted.',
                $exception->getMessage(),
            );
        }

        try {
            app(UserInvitationService::class)->acceptInvitation(
                $token,
                'MahlineSecure2026!',
            );

            $this->fail('A suspended user must not accept a root verification invitation.');
        } catch (\DomainException $exception) {
            $this->assertSame(
                'Only pending, unverified users can accept an activation invitation.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(UserStatus::Suspended, $user->fresh()->status);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull(
            UserInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->firstOrFail()
                ->used_at,
        );
    }

    public function test_sending_invitation_to_inactive_user_is_rejected(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Inactive,
            'email_verified_at' => null,
        ]);

        try {
            app(UserInvitationService::class)->sendInvitation($user);

            $this->fail(
                'The service should reject invitations to inactive users.',
            );
        } catch (\DomainException $exception) {
            $this->assertSame(
                'Only pending, unverified users can receive an activation invitation.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseMissing('user_invitations', [
            'user_id' => $user->getKey(),
        ]);

        $this->assertDatabaseMissing('audit_events', [
            'event_key' => 'identity.user.invitation_created',
            'subject_id' => $user->getKey(),
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function test_failed_delivery_keeps_user_pending_and_revokes_invitation(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Pending,
            'email_verified_at' => null,
            'email' => 'invitation-failure@example.test',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Simulate a mail transport failure
        |--------------------------------------------------------------------------
        */

        Notification::extend('mail', function () {
            return new class
            {
                public function send(
                    object $notifiable,
                    object $notification,
                ): void {
                    throw new \RuntimeException(
                        'Mail transport unavailable.',
                    );
                }
            };
        });

        /*
        |--------------------------------------------------------------------------
        | Execute invitation service
        |--------------------------------------------------------------------------
        */

        try {
            app(UserInvitationService::class)
                ->sendInvitation($user);

            $this->fail(
                'The service should throw UserInvitationDeliveryException.',
            );
        } catch (UserInvitationDeliveryException $exception) {
            $this->assertSame(
                'The user was created, but the invitation email could not be delivered.',
                $exception->getMessage(),
            );

            $this->assertInstanceOf(
                \RuntimeException::class,
                $exception->getPrevious(),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Verify user remains pending
        |--------------------------------------------------------------------------
        */

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'status' => UserStatus::Pending->value,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Verify invitation was created and revoked
        |--------------------------------------------------------------------------
        */

        $invitation = UserInvitation::query()
            ->where('user_id', $user->getKey())
            ->firstOrFail();

        $this->assertNotNull($invitation->expires_at);
        $this->assertNotNull($invitation->created_at);
        $this->assertNotNull($invitation->revoked_at);
        $this->assertNull($invitation->used_at);

        /*
        |--------------------------------------------------------------------------
        | Verify audit events
        |--------------------------------------------------------------------------
        */

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.user.invitation_created',
            'subject_id' => $user->getKey(),
        ]);

        $this->assertDatabaseMissing('audit_events', [
            'event_key' => 'identity.user.invitation_sent',
            'subject_id' => $user->getKey(),
        ]);
    }
}
