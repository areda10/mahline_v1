<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class PcscFixedAssetDisposalAccountMappingSet extends BaseModel
{
    protected $table = 'accounting_pcsc_fixed_asset_disposal_mapping_sets';

    protected $fillable = [
        'chart_version_id', 'version_code', 'status', 'title',
        'receivable_account_code', 'disposal_revenue_account_code',
        'vat_payable_account_code', 'disposal_cost_expense_account_code',
        'disposal_cost_settlement_account_code', 'created_by',
        'approved_by', 'approved_at', 'approval_evidence',
        'source_title', 'source_sha256',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $mapping): void {
            if ($mapping->getOriginal('status') === 'approved') {
                throw new LogicException('An approved fixed-asset disposal account mapping is immutable.');
            }
        });

        self::deleting(static function (self $mapping): void {
            if ($mapping->status === 'approved') {
                throw new LogicException('An approved fixed-asset disposal account mapping cannot be deleted.');
            }
        });
    }

    public function chartVersion(): BelongsTo
    {
        return $this->belongsTo(AccountingChartVersion::class, 'chart_version_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved'
            && $this->approved_at !== null
            && filled($this->approved_by)
            && filled($this->approval_evidence);
    }
}
