<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use LogicException;

final class AccountingFixedAssetAcquisition extends BaseModel
{
    protected $table = 'accounting_fixed_asset_acquisitions';

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $acquisition): void {
            if ($acquisition->getOriginal('status') === 'approved') {
                throw new LogicException('Une acquisition d’immobilisation approuvée est immuable.');
            }
        });

        self::deleting(static function (self $acquisition): void {
            if ($acquisition->status === 'approved') {
                throw new LogicException('Une acquisition d’immobilisation approuvée ne peut pas être supprimée.');
            }
        });
    }
}
