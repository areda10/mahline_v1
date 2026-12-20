<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

final class PcscCpcMapping extends BaseModel
{
    protected $table = 'accounting_pcsc_cpc_mappings';

    protected $fillable = ['mapping_set_id', 'account_code', 'rubric'];

    public function mappingSet(): BelongsTo
    {
        return $this->belongsTo(PcscCpcMappingSet::class, 'mapping_set_id');
    }
}
