<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use LogicException;

final class AccountingFixedAssetImpairmentEvent extends BaseModel
{
    protected $table = 'accounting_fixed_asset_impairment_events';

    protected function casts(): array
    {
        return [
            'impairment_date' => 'date',
            'impairment_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $event): void {
            if ($event->getOriginal('status') === 'approved') {
                throw new LogicException('Une dépréciation d’immobilisation approuvée est immuable.');
            }
        });

        self::deleting(static function (self $event): void {
            if ($event->status === 'approved') {
                throw new LogicException('Une dépréciation d’immobilisation approuvée ne peut pas être supprimée.');
            }
        });
    }
}
