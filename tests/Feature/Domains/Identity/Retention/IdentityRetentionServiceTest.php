<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Retention;

use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Identity\Retention\Services\IdentityRetentionService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

final class IdentityRetentionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_temporary_credentials_are_purged_only_after_the_thirty_day_grace_period(): void
    {
        $user = User::factory()->create();
        $old = now()->subDays(31);
        $recent = now()->subDays(29);

        DB::table('password_reset_tokens')->insert([
            $this->resetToken($user->getKey(), $old),
            $this->resetToken($user->getKey(), $recent),
        ]);

        DB::table('customer_email_verifications')->insert([
            $this->emailVerification($user->getKey(), $old),
            $this->emailVerification($user->getKey(), $recent),
        ]);

        DB::table('customer_email_change_requests')->insert([
            $this->emailChange($user->getKey(), $old),
            $this->emailChange($user->getKey(), $recent),
        ]);

        DB::table('user_invitations')->insert([
            $this->invitation($user->getKey(), $old),
            $this->invitation($user->getKey(), $recent),
        ]);

        $audit = Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->once();

        $retention = new IdentityRetentionService($audit);
        $deleted = $retention->prune();

        self::assertSame([
            'password_reset_tokens' => 1,
            'customer_email_verifications' => 1,
            'customer_email_change_requests' => 1,
            'user_invitations' => 1,
            'authentication_sessions' => 0,
            'known_devices' => 0,
        ], $deleted);

        self::assertDatabaseCount('password_reset_tokens', 1);
        self::assertDatabaseCount('customer_email_verifications', 1);
        self::assertDatabaseCount('customer_email_change_requests', 1);
        self::assertDatabaseCount('user_invitations', 1);
    }

    public function test_only_old_soft_deleted_sessions_and_unreferenced_revoked_devices_are_purged(): void
    {
        $user = User::factory()->create();
        $oldSessionId = (string) Str::ulid();
        $recentSessionId = (string) Str::ulid();
        $oldDeviceId = (string) Str::ulid();
        $referencedDeviceId = (string) Str::ulid();

        DB::table('known_devices')->insert([
            $this->device($oldDeviceId, $user->getKey(), now()->subDays(91)),
            $this->device($referencedDeviceId, $user->getKey(), now()->subDays(91)),
        ]);

        DB::table('authentication_sessions')->insert([
            $this->authenticationSession($oldSessionId, $user->getKey(), null, now()->subDays(91)),
            $this->authenticationSession($recentSessionId, $user->getKey(), $referencedDeviceId, now()->subDays(30)),
        ]);

        $loginHistoryId = (string) Str::ulid();
        DB::table('login_histories')->insert([
            'id' => $loginHistoryId,
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'event' => 'success',
            'authentication_session_id' => $oldSessionId,
            'occurred_at' => now()->subDays(91),
            'created_at' => now()->subDays(91),
            'updated_at' => now()->subDays(91),
        ]);
        $securityEventId = (string) Str::ulid();
        DB::table('security_events')->insert([
            'id' => $securityEventId,
            'user_id' => $user->getKey(),
            'event' => 'device_revoked',
            'occurred_at' => now()->subDays(91),
            'created_at' => now()->subDays(91),
            'updated_at' => now()->subDays(91),
        ]);

        $audit = Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')->once();

        $retention = new IdentityRetentionService($audit);
        $deleted = $retention->prune();

        self::assertSame(1, $deleted['authentication_sessions']);
        self::assertSame(1, $deleted['known_devices']);
        self::assertDatabaseMissing('authentication_sessions', ['id' => $oldSessionId]);
        self::assertDatabaseHas('authentication_sessions', ['id' => $recentSessionId]);
        self::assertDatabaseMissing('known_devices', ['id' => $oldDeviceId]);
        self::assertDatabaseHas('known_devices', ['id' => $referencedDeviceId]);
        self::assertDatabaseHas('login_histories', [
            'id' => $loginHistoryId,
            'authentication_session_id' => null,
        ]);
        self::assertDatabaseHas('security_events', ['id' => $securityEventId]);
    }

    public function test_purge_rolls_back_when_the_audit_record_cannot_be_written(): void
    {
        $user = User::factory()->create();
        $token = $this->resetToken($user->getKey(), now()->subDays(31));
        DB::table('password_reset_tokens')->insert($token);

        $audit = Mockery::mock(AuditWriter::class);
        $audit->shouldReceive('record')
            ->once()
            ->andThrow(new \RuntimeException('Audit storage unavailable.'));

        $retention = new IdentityRetentionService($audit);

        try {
            $retention->prune();
            $this->fail('A failed audit write must roll back the purge.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Audit storage unavailable.', $exception->getMessage());
        }

        $this->assertDatabaseHas('password_reset_tokens', ['id' => $token['id']]);
    }

    public function test_identity_retention_command_is_scheduled_daily_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())->first(
            static fn ($scheduled): bool => str_contains(
                (string) $scheduled->command,
                'identity:retention:prune',
            ),
        );

        self::assertNotNull($event);
        self::assertSame('0 1 * * *', $event->expression);
        self::assertTrue($event->withoutOverlapping);
    }

    private function resetToken(string $userId, $date): array
    {
        return [
            'id' => (string) Str::ulid(),
            'user_id' => $userId,
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => $date,
            'used_at' => null,
            'created_at' => $date,
        ];
    }

    private function emailVerification(string $userId, $date): array
    {
        return [
            'id' => (string) Str::ulid(),
            'user_id' => $userId,
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => $date,
            'used_at' => null,
            'revoked_at' => null,
            'created_at' => $date,
        ];
    }

    private function emailChange(string $userId, $date): array
    {
        return [
            'id' => (string) Str::ulid(),
            'user_id' => $userId,
            'new_email' => Str::uuid().'@example.test',
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => $date,
            'used_at' => null,
            'revoked_at' => null,
            'created_at' => $date,
        ];
    }

    private function invitation(string $userId, $date): array
    {
        return [
            'id' => (string) Str::ulid(),
            'user_id' => $userId,
            'purpose' => 'account_activation',
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => $date,
            'used_at' => null,
            'revoked_at' => null,
            'created_at' => $date,
        ];
    }

    private function device(string $id, string $userId, $revokedAt): array
    {
        return [
            'id' => $id,
            'user_id' => $userId,
            'device' => 'Test device '.$id,
            'browser' => 'Firefox',
            'device_token_hash' => hash('sha256', $id),
            'status' => 'non_trusted',
            'pending_until' => null,
            'trusted_at' => null,
            'last_seen_at' => $revokedAt,
            'revoked_at' => $revokedAt,
            'created_at' => $revokedAt,
            'updated_at' => $revokedAt,
        ];
    }

    private function authenticationSession(string $id, string $userId, ?string $deviceId, $deletedAt): array
    {
        return [
            'id' => $id,
            'user_id' => $userId,
            'known_device_id' => $deviceId,
            'session_id' => 'session-'.$id,
            'authenticated_at' => $deletedAt,
            'last_activity_at' => $deletedAt,
            'revoked_at' => $deletedAt,
            'revocation_reason' => 'retention_test',
            'created_at' => $deletedAt,
            'updated_at' => $deletedAt,
            'deleted_at' => $deletedAt,
        ];
    }
}
