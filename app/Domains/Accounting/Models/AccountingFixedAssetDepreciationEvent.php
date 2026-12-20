<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use LogicException;

final class AccountingFixedAssetDepreciationEvent extends BaseModel
{
    protected $table = 'accounting_fixed_asset_depreciation_events';

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'depreciation_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $event): void {
            if ($event->getOriginal('status') === 'approved') {
                throw new LogicException('Un événement d’amortissement approuvé est immuable.');
            }
        });

        self::deleting(static function (self $event): void {
            if ($event->status === 'approved') {
                throw new LogicException('Un événement d’amortissement approuvé ne peut pas être supprimé.');
            }
        });
    }
}
