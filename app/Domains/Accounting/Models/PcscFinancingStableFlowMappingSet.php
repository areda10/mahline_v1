<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

final class PcscFinancingStableFlowMappingSet extends BaseModel
{
    protected $table = 'accounting_pcsc_financing_stable_flow_mapping_sets';

    protected $fillable = [
        'chart_version_id', 'version_code', 'status', 'title', 'source_title',
        'source_sha256', 'created_by', 'approved_by', 'approved_at', 'approval_evidence',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $set): void {
            if ($set->getOriginal('status') === 'approved') {
                throw new LogicException('An approved stable-flow mapping version is immutable.');
            }
        });
        self::deleting(static function (self $set): void {
            if ($set->status === 'approved') {
                throw new LogicException('An approved stable-flow mapping version cannot be deleted.');
            }
        });
    }

    public function chartVersion(): BelongsTo
    {
        return $this->belongsTo(AccountingChartVersion::class, 'chart_version_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(PcscFinancingStableFlowMapping::class, 'mapping_set_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved'
            && $this->approved_at !== null
            && filled($this->approved_by)
            && filled($this->approval_evidence);
    }
}
