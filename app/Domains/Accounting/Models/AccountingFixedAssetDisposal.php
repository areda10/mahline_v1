<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use LogicException;

final class AccountingFixedAssetDisposal extends BaseModel
{
    protected $table = 'accounting_fixed_asset_disposals';

    protected function casts(): array
    {
        return [
            'disposal_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'accumulated_depreciation' => 'decimal:2',
            'accumulated_impairment' => 'decimal:2',
            'net_book_value' => 'decimal:2',
            'disposal_proceeds' => 'decimal:2',
            'disposal_costs' => 'decimal:2',
            'disposal_vat' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $disposal): void {
            if ($disposal->getOriginal('status') === 'approved') {
                throw new LogicException('Une sortie d’immobilisation approuvée est immuable.');
            }
        });

        self::deleting(static function (self $disposal): void {
            if ($disposal->status === 'approved') {
                throw new LogicException('Une sortie d’immobilisation approuvée ne peut pas être supprimée.');
            }
        });
    }
}
