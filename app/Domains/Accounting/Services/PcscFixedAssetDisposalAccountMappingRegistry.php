<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscFixedAssetDisposalAccountMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscFixedAssetDisposalAccountMappingRegistry
{
    private const ROLE_PREFIXES = [
        'receivable_account_code' => '3481',
        'vat_payable_account_code' => '4455',
        'disposal_cost_expense_account_code' => '6',
        'disposal_cost_settlement_account_code' => '5',
    ];

    /**
     * @param  array{receivable_account_code:string,disposal_revenue_account_code:string,vat_payable_account_code:string,disposal_cost_expense_account_code:string,disposal_cost_settlement_account_code:string}  $accounts
     */
    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $accounts,
        string $createdBy,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscFixedAssetDisposalAccountMappingSet {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\z/', $versionCode) !== 1
            || trim($title) === '' || mb_strlen(trim($title)) > 160
            || ! Str::isUlid($createdBy)
            || ($sourceSha256 !== null && preg_match('/\A[a-fA-F0-9]{64}\z/', $sourceSha256) !== 1)) {
            throw new InvalidArgumentException('The fixed-asset disposal mapping metadata is invalid.');
        }

        return DB::transaction(function () use ($chartVersionId, $versionCode, $title, $accounts, $createdBy, $sourceTitle, $sourceSha256): PcscFixedAssetDisposalAccountMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for fixed-asset disposal mappings.');
            }

            $normalized = $this->validateAccounts($chart, $accounts);

            return PcscFixedAssetDisposalAccountMappingSet::query()->create([
                'chart_version_id' => $chart->getKey(),
                'version_code' => $versionCode,
                'status' => 'draft',
                'title' => trim($title),
                ...$normalized,
                'created_by' => $createdBy,
                'source_title' => $sourceTitle,
                'source_sha256' => $sourceSha256,
            ]);
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscFixedAssetDisposalAccountMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '' || mb_strlen(trim($evidence)) > 2000) {
            throw new InvalidArgumentException('A valid approver and approval evidence are required for disposal account mappings.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscFixedAssetDisposalAccountMappingSet {
            $mapping = PcscFixedAssetDisposalAccountMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($mapping->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft fixed-asset disposal mapping can be approved.');
            }
            if (is_string($mapping->created_by) && strtoupper($mapping->created_by) === strtoupper($approvedBy)) {
                throw new InvalidArgumentException('The mapping creator cannot approve their own fixed-asset disposal account mapping.');
            }

            $chart = AccountingChartVersion::query()->whereKey($mapping->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The chart linked to the disposal mapping is no longer published.');
            }

            $accounts = $this->validateAccounts($chart, [
                'receivable_account_code' => (string) $mapping->receivable_account_code,
                'disposal_revenue_account_code' => (string) $mapping->disposal_revenue_account_code,
                'vat_payable_account_code' => (string) $mapping->vat_payable_account_code,
                'disposal_cost_expense_account_code' => (string) $mapping->disposal_cost_expense_account_code,
                'disposal_cost_settlement_account_code' => (string) $mapping->disposal_cost_settlement_account_code,
            ]);

            $mapping->forceFill([
                ...$accounts,
                'status' => 'approved',
                'approved_by' => $approvedBy,
                'approved_at' => now(),
                'approval_evidence' => trim($evidence),
            ])->save();

            return $mapping->fresh();
        }, 3);
    }

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscFixedAssetDisposalAccountMappingSet
    {
        $mapping = PcscFixedAssetDisposalAccountMappingSet::query()
            ->with('chartVersion')
            ->whereKey($mappingSetId)
            ->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')
            ->first();

        if ($mapping === null || ! $mapping->isApproved() || $mapping->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved fixed-asset disposal account mapping for the journal chart version is required.');
        }

        $this->validateAccounts($mapping->chartVersion, [
            'receivable_account_code' => (string) $mapping->receivable_account_code,
            'disposal_revenue_account_code' => (string) $mapping->disposal_revenue_account_code,
            'vat_payable_account_code' => (string) $mapping->vat_payable_account_code,
            'disposal_cost_expense_account_code' => (string) $mapping->disposal_cost_expense_account_code,
            'disposal_cost_settlement_account_code' => (string) $mapping->disposal_cost_settlement_account_code,
        ]);

        return $mapping;
    }

    /**
     * @param  array<string,mixed>  $accounts
     * @return array{receivable_account_code:string,disposal_revenue_account_code:string,vat_payable_account_code:string,disposal_cost_expense_account_code:string,disposal_cost_settlement_account_code:string}
     */
    private function validateAccounts(AccountingChartVersion $chart, array $accounts): array
    {
        $normalized = [];
        foreach (self::ROLE_PREFIXES as $field => $prefix) {
            $code = $accounts[$field] ?? null;
            if (! is_string($code) || preg_match('/\A\d{3,12}\z/', $code) !== 1 || ! str_starts_with($code, $prefix)) {
                throw new InvalidArgumentException(sprintf('The %s must be an explicit postable account in the required PCSC account family.', $field));
            }
            if ($field === 'disposal_cost_expense_account_code'
                && (str_starts_with($code, '6512') || str_starts_with($code, '6513') || str_starts_with($code, '6514'))) {
                throw new InvalidArgumentException('The disposal cost expense account cannot be a 6512/6513/6514 net-book-value disposal account.');
            }
            $normalized[$field] = $code;
        }

        $revenueCode = $accounts['disposal_revenue_account_code'] ?? null;
        $validRevenueFamily = is_string($revenueCode)
            && ($chart->accounting_model === 'normal'
                ? preg_match('/\\A751[234]\\d*\\z/', $revenueCode) === 1
                : str_starts_with($revenueCode, '75'));
        if (! $validRevenueFamily) {
            throw new InvalidArgumentException($chart->accounting_model === 'normal'
                ? 'The normal-model disposal revenue account must belong to PCSC family 7512, 7513 or 7514.'
                : 'The simplified-model disposal revenue account must be an explicitly approved postable account in PCSC non-current products family 75.');
        }
        $normalized['disposal_revenue_account_code'] = $revenueCode;

        if (count(array_unique(array_values($normalized))) !== count($normalized)) {
            throw new InvalidArgumentException('Each fixed-asset disposal accounting role must use a distinct account.');
        }

        $found = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', array_values($normalized))
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->get()
            ->keyBy('code');

        foreach ($normalized as $field => $code) {
            $account = $found->get($code);
            if ($account === null || ! $account->isEligibleForPosting()) {
                throw new InvalidArgumentException(sprintf('The account %s selected for %s is not validated and postable in the selected published chart.', $code, $field));
            }
        }

        return $normalized;
    }
}
