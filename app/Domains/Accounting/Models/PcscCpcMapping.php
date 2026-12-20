<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class PcscCpcMapping extends BaseModel
{
    protected $table = 'accounting_pcsc_cpc_mappings';

    protected $fillable = ['mapping_set_id', 'account_code', 'rubric'];

    protected static function booted(): void
    {
        static::updating(static function (self $mapping): void {
            if ($mapping->mappingSet?->status === 'approved') {
                throw new LogicException('Mappings belonging to an approved CPC version are immutable.');
            }
        });

        static::deleting(static function (self $mapping): void {
            if ($mapping->mappingSet?->status === 'approved') {
                throw new LogicException('Mappings belonging to an approved CPC version cannot be deleted.');
            }
        });
    }

    public function mappingSet(): BelongsTo
    {
        return $this->belongsTo(PcscCpcMappingSet::class, 'mapping_set_id');
    }
}
