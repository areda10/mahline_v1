<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class AccountingPeriod extends BaseModel
{
    protected $table = 'accounting_periods';

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'closure_requested_at' => 'datetime',
            'closure_approved_at' => 'datetime',
            'closure_rejected_at' => 'datetime',
            'closure_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        self::updating(function (Model $model): void {
            $originalStatus = (string) $model->getOriginal('status');
            $newStatus = (string) $model->status;

            if ($originalStatus === 'closed') {
                throw new LogicException('A closed accounting period is immutable.');
            }

            foreach (['cooperative_id', 'period_code', 'starts_on', 'ends_on', 'opened_by', 'opened_at'] as $identityField) {
                if ($model->isDirty($identityField)) {
                    throw new LogicException('Accounting period identity and date range are immutable after creation.');
                }
            }

            if ($originalStatus === 'closure_pending') {
                foreach (['closure_requested_by', 'closure_requested_at', 'closure_note'] as $requestField) {
                    if ($model->isDirty($requestField)) {
                        throw new LogicException('A pending closure request and its original requester metadata are immutable.');
                    }
                }

                if (! $model->isDirty('status')) {
                    throw new LogicException('A pending accounting period can only be changed by an approval or rejection decision.');
                }
            } elseif (! $model->isDirty('status')) {
                return;
            }

            if ($originalStatus === 'open' && $newStatus === 'closure_pending') {
                if (! filled($model->closure_requested_by)
                    || ! $model->closure_requested_at
                    || mb_strlen(trim((string) $model->closure_note)) < 5) {
                    throw new LogicException('A closure request requires an actor, timestamp, and explanatory note.');
                }

                return;
            }

            if ($originalStatus === 'closure_pending' && $newStatus === 'open') {
                if (! filled($model->closure_rejected_by)
                    || ! $model->closure_rejected_at
                    || mb_strlen(trim((string) $model->closure_rejection_reason)) < 5
                    || hash_equals((string) $model->closure_requested_by, (string) $model->closure_rejected_by)) {
                    throw new LogicException('Reopening a pending accounting period requires a distinct reviewer and rejection reason.');
                }

                return;
            }

            if ($originalStatus === 'closure_pending' && $newStatus === 'closed') {
                if (! filled($model->closure_requested_by)
                    || ! $model->closure_requested_at
                    || ! filled($model->closure_approved_by)
                    || ! $model->closure_approved_at
                    || ! filled($model->closed_by)
                    || ! $model->closed_at
                    || ! is_array($model->closure_snapshot)
                    || ! is_string($model->closure_snapshot_sha256)
                    || preg_match('/\\A[a-f0-9]{64}\\z/', $model->closure_snapshot_sha256) !== 1
                    || hash_equals((string) $model->closure_requested_by, (string) $model->closure_approved_by)
                    || (string) $model->closed_by !== (string) $model->closure_approved_by) {
                    throw new LogicException('Closing an accounting period requires a distinct approved closure request and an integrity snapshot.');
                }

                return;
            }

            throw new LogicException('Invalid accounting period status transition.');
        });

        self::deleting(function (Model $model): void {
            if ($model->status === 'closed') {
                throw new LogicException('A closed accounting period cannot be deleted.');
            }
        });
    }

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class, 'cooperative_id');
    }

    public function assertOpenFor(string $cooperativeId, string $accountingDate): void
    {
        if ((string) $this->cooperative_id !== $cooperativeId
            || $this->status !== 'open'
            || $accountingDate < $this->starts_on->toDateString()
            || $accountingDate > $this->ends_on->toDateString()) {
            throw new LogicException('Accounting period is closed, outside its date range, or belongs to another cooperative.');
        }
    }
}
