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
        static::updating(function (Model $model): void {
            if ($model->getOriginal('status') === 'closed') {
                throw new LogicException('A closed accounting period is immutable.');
            }
        });

        static::deleting(function (Model $model): void {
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
