<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Services;

use App\Core\Foundation\Services\BaseService;
use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Identity\Authentication\Services\SessionService;
use App\Domains\Identity\Password\Exceptions\InvalidPasswordResetTokenException;
use App\Domains\Identity\Password\Exceptions\PasswordResetDeliveryException;
use App\Domains\Identity\Password\Notifications\PasswordResetLinkNotification;
use App\Domains\Identity\Password\Rules\PasswordPolicy;
use App\Domains\Identity\Users\Models\User;
use App\Shared\DTOs\AuditEntryDTO;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

final class PasswordResetService extends BaseService
{
    private const TOKEN_BYTES = 32;

    public function __construct(
        private readonly SessionService $sessionService,
        private readonly AuditWriter $audit,
        private readonly PasswordHistoryService $passwordHistory,
    ) {}

    public function canRequestReset(User $user, bool $customerOnly = false): bool
    {
        if ($user->status->value !== 'active') {
            return false;
        }

        $isCustomer = $this->isCustomerAccount($user);

        return $customerOnly ? $isCustomer : ! $isCustomer;
    }

    public function createToken(User $user, bool $customerOnly = false): string
    {
        $token = bin2hex(random_bytes(self::TOKEN_BYTES));

        DB::transaction(function () use ($user, $token, $customerOnly): void {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedUser->status->value !== 'active') {
                throw new InvalidPasswordResetTokenException('This account cannot reset its password.');
            }

            $isCustomer = $this->isCustomerAccount($lockedUser);

            if (($customerOnly && ! $isCustomer) || (! $customerOnly && $isCustomer)) {
                throw new InvalidPasswordResetTokenException('This account cannot use this password reset flow.');
            }

            DB::table('password_reset_tokens')
                ->where('user_id', $lockedUser->getKey())
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            DB::table('password_reset_tokens')->insert([
                'id' => (string) Str::ulid(),
                'user_id' => $lockedUser->getKey(),
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(30),
                'used_at' => null,
                'created_at' => now(),
            ]);
        });

        $resetBaseUrl = rtrim(
            (string) config('app.password_reset_url', config('app.url')),
            '/',
        );

        $resetUrl = $customerOnly
            ? $resetBaseUrl.route('customer.password.reset', [
                'locale' => in_array($user->locale, ['fr', 'ar', 'en'], true) ? $user->locale : 'fr',
                'token' => $token,
                'email' => $user->email,
            ], false)
            : $resetBaseUrl.'/password/reset?'.http_build_query([
                'token' => $token,
                'email' => $user->email,
            ]);

        $tokenHash = hash('sha256', $token);

        try {
            Notification::route('mail', $user->email)->notify(
                new PasswordResetLinkNotification($resetUrl, in_array($user->locale, ['fr', 'ar', 'en'], true) ? $user->locale : 'fr', $customerOnly),
            );
        } catch (\Throwable $exception) {
            // A token whose delivery failed must never remain usable.
            DB::table('password_reset_tokens')
                ->where('user_id', $user->getKey())
                ->where('token_hash', $tokenHash)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            throw new PasswordResetDeliveryException($exception);
        }

        return $token;
    }

    public function validateToken(string $token): User
    {
        $tokenHash = hash('sha256', $token);

        $record = DB::table('password_reset_tokens')
            ->where('token_hash', $tokenHash)
            ->first();

        if ($record === null) {
            throw new InvalidPasswordResetTokenException('Invalid password reset token.');
        }

        if ($record->used_at !== null) {
            throw new InvalidPasswordResetTokenException('Password reset token has already been used.');
        }

        if (now()->greaterThanOrEqualTo(Carbon::parse($record->expires_at))) {
            throw new InvalidPasswordResetTokenException('Password reset token has expired.');
        }

        $user = User::query()->find($record->user_id);

        if ($user === null || $user->status->value !== 'active') {
            throw new InvalidPasswordResetTokenException('Invalid password reset token.');
        }

        return $user;
    }

    /**
     * Consume the token, change the password, revoke all active
     * sessions and append the audit event atomically.
     */
    public function resetPassword(string $token, string $newPassword, bool $customerOnly = false): void
    {
        DB::transaction(function () use ($token, $newPassword, $customerOnly): void {
            $tokenHash = hash('sha256', $token);

            // Keep the global lock order consistent: User -> reset token.
            $tokenReference = DB::table('password_reset_tokens')
                ->where('token_hash', $tokenHash)
                ->first();

            if ($tokenReference === null) {
                throw new InvalidPasswordResetTokenException('Invalid password reset token.');
            }

            $user = User::query()
                ->whereKey($tokenReference->user_id)
                ->lockForUpdate()
                ->first();

            if (
                $user === null
                || $user->status->value !== 'active'
                || ($customerOnly && ! $this->isCustomerAccount($user))
                || (! $customerOnly && $this->isCustomerAccount($user))
            ) {
                throw new InvalidPasswordResetTokenException('Invalid password reset token.');
            }

            $record = DB::table('password_reset_tokens')
                ->where('token_hash', $tokenHash)
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                throw new InvalidPasswordResetTokenException('Invalid password reset token.');
            }

            if ($record->used_at !== null) {
                throw new InvalidPasswordResetTokenException('Password reset token has already been used.');
            }

            if (now()->greaterThanOrEqualTo(Carbon::parse($record->expires_at))) {
                throw new InvalidPasswordResetTokenException('Password reset token has expired.');
            }

            PasswordPolicy::validate($newPassword, $user);
            $this->passwordHistory->assertNotReused($user, $newPassword);
            $this->passwordHistory->archiveCurrentPassword($user);

            $user->password = $newPassword;
            $user->must_change_password = false;
            $user->save();

            DB::table('password_reset_tokens')
                ->where('token_hash', $tokenHash)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $this->sessionService->revokeForUser(
                user: $user,
                reason: 'password_reset',
            );
            $this->sessionService->revokeApiTokensForUser(
                user: $user,
                actor: $user,
                reason: 'password_reset',
            );

            $this->audit->record(new AuditEntryDTO(
                eventKey: 'identity.password.reset',
                action: 'reset',
                cooperativeId: $user->cooperative_id
                    ? (string) $user->cooperative_id
                    : null,
                subjectType: User::class,
                subjectId: (string) $user->getKey(),
                metadata: ['reason' => 'password_reset_token'],
            ));
        });
    }

    private function isCustomerAccount(User $user): bool
    {
        $roles = $user->roles()
            ->where('roles.is_active', true)
            ->pluck('roles.slug')
            ->all();

        return in_array('customer', $roles, true)
            && array_intersect(
                ['super_admin_root', 'super_admin', 'cooperative_admin', 'user'],
                $roles,
            ) === [];
    }
}
