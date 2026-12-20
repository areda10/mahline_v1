<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use LogicException;

final class PcscFinancingMapping extends BaseModel
{
    protected $table = 'accounting_pcsc_financing_mappings';

    protected $fillable = ['mapping_set_id', 'account_code', 'mass', 'balance_side'];

    protected static function booted(): void
    {
        self::updating(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved financing version are immutable.');
            }
        });
        self::deleting(static function (self $mapping): void {
            if ($mapping->mappingSet()->where('status', 'approved')->exists()) {
                throw new LogicException('Mappings belonging to an approved financing version cannot be deleted.');
            }
        });
    }

    public function mappingSet(): BelongsTo
    {
        return $this->belongsTo(PcscFinancingMappingSet::class, 'mapping_set_id');
    }
}
