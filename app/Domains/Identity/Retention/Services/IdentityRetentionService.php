<?php

declare(strict_types=1);

namespace App\Domains\Identity\Retention\Services;

use App\Core\Foundation\Services\BaseService;
use App\Domains\Audit\Contracts\AuditWriter;
use App\Shared\DTOs\AuditEntryDTO;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class IdentityRetentionService extends BaseService
{
    public const int TEMPORARY_CREDENTIAL_RETENTION_DAYS = 30;

    public const int SESSION_RETENTION_DAYS = 90;

    public const int REVOKED_DEVICE_RETENTION_DAYS = 90;

    private const int CHUNK_SIZE = 500;

    public function __construct(
        private readonly AuditWriter $audit,
    ) {}

    /**
     * Purge expired or consumed one-time credentials after a 30-day grace
     * period. Only metadata/hash rows are removed; user accounts are untouched.
     *
     * @return array<string, int>
     */
    private function pruneTemporaryCredentials(): array
    {
        $cutoff = now()->subDays(self::TEMPORARY_CREDENTIAL_RETENTION_DAYS);

        return [
            'password_reset_tokens' => $this->deleteInChunks(
                DB::table('password_reset_tokens')
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query->where('expires_at', '<=', $cutoff)
                            ->orWhere('used_at', '<=', $cutoff);
                    }),
            ),
            'customer_email_verifications' => $this->deleteInChunks(
                DB::table('customer_email_verifications')
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query->where('expires_at', '<=', $cutoff)
                            ->orWhere('used_at', '<=', $cutoff)
                            ->orWhere('revoked_at', '<=', $cutoff);
                    }),
            ),
            'customer_email_change_requests' => $this->deleteInChunks(
                DB::table('customer_email_change_requests')
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query->where('expires_at', '<=', $cutoff)
                            ->orWhere('used_at', '<=', $cutoff)
                            ->orWhere('revoked_at', '<=', $cutoff);
                    }),
            ),
            'user_invitations' => $this->deleteInChunks(
                DB::table('user_invitations')
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query->where('expires_at', '<=', $cutoff)
                            ->orWhere('used_at', '<=', $cutoff)
                            ->orWhere('revoked_at', '<=', $cutoff);
                    }),
            ),
        ];
    }

    /**
     * Purge only sessions that were already soft-deleted at least 90 days ago.
     * Revoked-but-retained sessions are not removed by this operation.
     */
    private function pruneSoftDeletedSessions(): int
    {
        $cutoff = now()->subDays(self::SESSION_RETENTION_DAYS);

        return $this->deleteInChunks(
            DB::table('authentication_sessions')
                ->whereNotNull('deleted_at')
                ->where('deleted_at', '<=', $cutoff),
        );
    }

    /**
     * Purge only explicitly revoked devices older than 90 days and only after
     * every referencing session (including soft-deleted sessions) is gone.
     */
    private function pruneRevokedDevices(): int
    {
        $cutoff = now()->subDays(self::REVOKED_DEVICE_RETENTION_DAYS);

        return $this->deleteInChunks(
            DB::table('known_devices')
                ->whereNotNull('revoked_at')
                ->where('revoked_at', '<=', $cutoff)
                ->whereNotExists(function (Builder $query): void {
                    $query->selectRaw('1')
                        ->from('authentication_sessions')
                        ->whereColumn('authentication_sessions.known_device_id', 'known_devices.id');
                }),
        );
    }

    /**
     * Run the safe, automatic subset of Identity retention.
     *
     * LoginHistory is append-only (including a MySQL DELETE trigger), and
     * SecurityEvent has no approved retention period; neither is touched.
     *
     * @return array<string, int>
     */
    public function prune(): array
    {
        return DB::transaction(function (): array {
            $deleted = [
                ...$this->pruneTemporaryCredentials(),
                'authentication_sessions' => $this->pruneSoftDeletedSessions(),
                'known_devices' => $this->pruneRevokedDevices(),
            ];

            $total = array_sum($deleted);

            if ($total > 0) {
                $this->audit->record(new AuditEntryDTO(
                    eventKey: 'identity.retention.records_purged',
                    action: 'retention_purge',
                    metadata: [
                        'deleted_by_table' => $deleted,
                        'total_deleted' => $total,
                        'temporary_credential_retention_days' => self::TEMPORARY_CREDENTIAL_RETENTION_DAYS,
                        'session_retention_days' => self::SESSION_RETENTION_DAYS,
                        'revoked_device_retention_days' => self::REVOKED_DEVICE_RETENTION_DAYS,
                        'login_history_touched' => false,
                        'security_events_touched' => false,
                    ],
                ));
            }

            return $deleted;
        });
    }

    private function deleteInChunks(Builder $query): int
    {
        $deleted = 0;

        $query->select('id')
            ->orderBy('id')
            ->chunkById(self::CHUNK_SIZE, function ($records) use ($query, &$deleted): void {
                $ids = $records->pluck('id')->all();

                if ($ids === []) {
                    return;
                }

                $deleted += (clone $query)->whereIn('id', $ids)->delete();
            });

        return $deleted;
    }
}
