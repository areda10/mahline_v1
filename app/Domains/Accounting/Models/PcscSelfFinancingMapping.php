<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class PcscSelfFinancingMapping extends BaseModel
{
    protected $table = 'accounting_pcsc_self_financing_mappings';

    protected $fillable = [
        'mapping_set_id', 'account_code', 'operation_category_code',
        'component_code', 'amount_side', 'label',
    ];

    protected static function booted(): void
    {
        self::updating(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved PCSC self-financing version are immutable.');
            }
        });
        self::deleting(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved PCSC self-financing version cannot be deleted.');
            }
        });
    }

    public function mappingSet(): BelongsTo
    {
        return $this->belongsTo(PcscSelfFinancingMappingSet::class, 'mapping_set_id');
    }
}
