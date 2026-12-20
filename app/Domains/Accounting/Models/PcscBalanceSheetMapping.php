<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class PcscBalanceSheetMapping extends BaseModel
{
    protected $table = 'accounting_pcsc_balance_sheet_mappings';

    protected $fillable = ['mapping_set_id', 'account_code', 'group'];

    protected static function booted(): void
    {
        self::updating(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved balance-sheet version are immutable.');
            }
        });
        self::deleting(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved balance-sheet version cannot be deleted.');
            }
        });
    }

    public function mappingSet(): BelongsTo
    {
        return $this->belongsTo(PcscBalanceSheetMappingSet::class, 'mapping_set_id');
    }
}
