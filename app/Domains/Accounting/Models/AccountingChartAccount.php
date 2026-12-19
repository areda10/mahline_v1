<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AccountingChartAccount extends BaseModel
{
    protected $table = 'accounting_chart_accounts';

    protected $fillable = [
        'chart_version_id', 'code', 'label_official_fr', 'label_official_ar',
        'parent_code', 'hierarchy_level', 'account_kind', 'normal_balance',
        'is_postable', 'is_collective', 'auxiliary_type',
        'operation_split_required', 'source_page', 'validation_status',
        'source_hash', 'accounting_notes',
    ];

    protected function casts(): array
    {
        return [
            'hierarchy_level' => 'integer',
            'is_postable' => 'boolean',
            'is_collective' => 'boolean',
            'operation_split_required' => 'boolean',
            'source_page' => 'integer',
        ];
    }

    public function chartVersion(): BelongsTo
    {
        return $this->belongsTo(AccountingChartVersion::class, 'chart_version_id');
    }

    public function isEligibleForPosting(): bool
    {
        return $this->is_postable
            && $this->validation_status === 'validated'
            && is_string($this->source_hash)
            && preg_match('/\\A[a-fA-F0-9]{64}\\z/', $this->source_hash) === 1
            && $this->chartVersion?->isPublished() === true;
    }
}
