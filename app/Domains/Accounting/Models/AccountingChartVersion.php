<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AccountingChartVersion extends BaseModel
{
    protected $table = 'accounting_chart_versions';

    protected $fillable = [
        'version_code', 'title', 'accounting_model', 'status', 'effective_from',
        'effective_until', 'source_title', 'source_url', 'source_sha256',
        'source_type', 'transcribed_by', 'validated_by', 'validated_at',
        'validation_evidence',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'validated_at' => 'datetime',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(AccountingChartAccount::class, 'chart_version_id');
    }

    public function pcscBalanceSheetMappingSets(): HasMany
    {
        return $this->hasMany(PcscBalanceSheetMappingSet::class, 'chart_version_id');
    }

    public function pcscFinancingMappingSets(): HasMany
    {
        return $this->hasMany(PcscFinancingMappingSet::class, 'chart_version_id');
    }

    public function pcscFinancingStableFlowMappingSets(): HasMany
    {
        return $this->hasMany(PcscFinancingStableFlowMappingSet::class, 'chart_version_id');
    }

    public function pcscSelfFinancingMappingSets(): HasMany
    {
        return $this->hasMany(PcscSelfFinancingMappingSet::class, 'chart_version_id');
    }

    public function pcscCpcMappingSets(): HasMany
    {
        return $this->hasMany(PcscCpcMappingSet::class, 'chart_version_id');
    }

    public function pcscFixedAssetDisposalMappingSets(): HasMany
    {
        return $this->hasMany(PcscFixedAssetDisposalAccountMappingSet::class, 'chart_version_id');
    }

    public function isPublished(): bool
    {
        $effectiveFrom = $this->effective_from;
        $effectiveUntil = $this->effective_until;

        return $this->status === 'published'
            && in_array($this->accounting_model, ['normal', 'simplified'], true)
            && $this->validated_at !== null
            && filled($this->validated_by)
            && is_string($this->source_sha256)
            && preg_match('/\\A[a-fA-F0-9]{64}\\z/', $this->source_sha256) === 1
            && ($effectiveFrom === null || $effectiveUntil === null || $effectiveFrom->lte($effectiveUntil));
    }
}
