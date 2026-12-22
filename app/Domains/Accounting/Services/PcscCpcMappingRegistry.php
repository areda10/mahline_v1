<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscCpcMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscCpcMappingRegistry
{
    private const RUBRIC_PREFIXES = [
        'operating_products_71' => '71',
        'operating_expenses_61' => '61',
        'financial_products_73' => '73',
        'financial_expenses_63' => '63',
        'non_current_products_75' => '75',
        'non_current_expenses_65' => '65',
        'income_taxes_670' => '670',
        'merchandise_sales_711' => '711',
        'resale_purchases_611' => '611',
    ];

    /**
     * Create a draft mapping version. Drafts can be edited by replacing their
     * complete mapping list; approved versions are immutable.
     *
     * @param  list<array{account_code:string,rubric:string}>  $mappings
     */
    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $mappings,
        ?string $createdBy = null,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscCpcMappingSet {
        $this->assertVersionCode($versionCode);
        $this->assertSourceHash($sourceSha256);
        if (trim($title) === '') {
            throw new InvalidArgumentException('A CPC mapping title is required.');
        }
        if ($createdBy !== null && ! Str::isUlid($createdBy)) {
            throw new InvalidArgumentException('The CPC mapping creator must be a valid ULID.');
        }

        return DB::transaction(function () use (
            $chartVersionId, $versionCode, $title, $mappings, $createdBy, $sourceTitle, $sourceSha256,
        ): PcscCpcMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for a CPC mapping.');
            }

            $this->assertMappingsBelongToChart($chart, $mappings);

            $set = PcscCpcMappingSet::query()->create([
                'chart_version_id' => $chart->getKey(),
                'version_code' => $versionCode,
                'status' => 'draft',
                'title' => trim($title),
                'source_title' => $sourceTitle,
                'source_sha256' => $sourceSha256,
                'created_by' => $createdBy,
            ]);

            $set->mappings()->createMany($mappings);

            return $set->load('mappings');
        }, 3);
    }

    /**
     * Replace a draft's complete mapping list. Approved/rejected/retired sets cannot be changed.
     *
     * @param  list<array{account_code:string,rubric:string}>  $mappings
     */
    public function replaceDraftMappings(string $mappingSetId, array $mappings): PcscCpcMappingSet
    {
        return DB::transaction(function () use ($mappingSetId, $mappings): PcscCpcMappingSet {
            $set = PcscCpcMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft CPC mapping version can be edited.');
            }

            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this CPC mapping is no longer published.');
            }

            $this->assertMappingsBelongToChart($chart, $mappings);
            $set->mappings()->delete();
            $set->mappings()->createMany($mappings);

            return $set->fresh('mappings');
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscCpcMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '') {
            throw new InvalidArgumentException('An approver and approval evidence are required.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscCpcMappingSet {
            $set = PcscCpcMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft CPC mapping version can be approved.');
            }

            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this CPC mapping is not published and validated.');
            }

            $mappingRows = $set->mappings()->get();
            $this->assertMappingsBelongToChart(
                $chart,
                $mappingRows->map(static fn ($mapping): array => [
                    'account_code' => (string) $mapping->account_code,
                    'rubric' => (string) $mapping->rubric,
                ])->all(),
            );
            $mappings = $mappingRows->keyBy('account_code');
            $rubrics = $mappingRows->pluck('rubric')->all();
            $hasMerchandiseSales = in_array('merchandise_sales_711', $rubrics, true);
            $hasResalePurchases = in_array('resale_purchases_611', $rubrics, true);
            if ($hasMerchandiseSales !== $hasResalePurchases) {
                throw new InvalidArgumentException('The 8110 margin mapping requires both 711 sales and 611 resale-purchase account mappings.');
            }

            $eligibleCodes = AccountingChartAccount::query()
                ->where('chart_version_id', $chart->getKey())
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->where(function ($query): void {
                    $query->where('code', 'like', '6%')->orWhere('code', 'like', '7%');
                })
                ->pluck('code')
                ->map(static fn ($code): string => (string) $code)
                ->all();

            $missing = array_values(array_diff($eligibleCodes, $mappings->keys()->all()));
            sort($missing, SORT_STRING);
            if ($missing !== []) {
                throw new InvalidArgumentException('CPC mapping is incomplete for postable class 6/7 accounts: '.implode(', ', $missing).'.');
            }

            if ($mappings->isEmpty()) {
                throw new InvalidArgumentException('An empty CPC mapping cannot be approved.');
            }

            $set->forceFill([
                'status' => 'approved',
                'approved_by' => trim($approvedBy),
                'approved_at' => now(),
                'approval_evidence' => trim($evidence),
            ])->save();

            return $set->fresh('mappings');
        }, 3);
    }

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscCpcMappingSet
    {
        $set = PcscCpcMappingSet::query()
            ->with(['mappings', 'chartVersion'])
            ->whereKey($mappingSetId)
            ->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')
            ->first();

        if ($set === null || ! $set->isApproved() || $set->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved CPC mapping for the requested accounting chart version is required.');
        }

        return $set;
    }

    /**
     * Resolve an approved mapping into the mapper's explicit input contract.
     *
     * @return array{mapping_version:string,chart_version_id:string,accounting_model:string,account_mappings:list<array{account_code:string,rubric:string}>}
     */
    public function resolveApproved(string $mappingSetId, string $chartVersionId): array
    {
        $set = $this->getApproved($mappingSetId, $chartVersionId);
        $mappings = $set->mappings
            ->map(static fn ($mapping): array => [
                'account_code' => (string) $mapping->account_code,
                'rubric' => (string) $mapping->rubric,
            ])
            ->values()
            ->all();

        return [
            'mapping_version' => (string) $set->version_code,
            'chart_version_id' => (string) $set->chart_version_id,
            'accounting_model' => (string) $set->chartVersion->accounting_model,
            'account_mappings' => $mappings,
        ];
    }

    /**
     * @param  list<array{account_code:string,rubric:string}>  $mappings
     */
    private function assertMappingsBelongToChart(AccountingChartVersion $chart, array $mappings): void
    {
        $seen = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['rubric'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['rubric'])
                || preg_match('/\A\d{3,8}\z/', $mapping['account_code']) !== 1
                || ! isset(self::RUBRIC_PREFIXES[$mapping['rubric']])
                || ! str_starts_with($mapping['account_code'], self::RUBRIC_PREFIXES[$mapping['rubric']])) {
                throw new InvalidArgumentException('Each CPC mapping must use a supported rubric matching its account family.');
            }

            $code = $mapping['account_code'];
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate CPC mapping for account %s.', $code));
            }
            $seen[$code] = true;
        }

        if ($seen === []) {
            throw new InvalidArgumentException('A CPC mapping draft must contain at least one account mapping.');
        }

        $accounts = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', array_keys($seen))
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->get(['code']);

        $validCodes = $accounts->pluck('code')->map(static fn ($code): string => (string) $code)->all();
        $invalid = array_values(array_diff(array_keys($seen), $validCodes));
        if ($invalid !== []) {
            sort($invalid, SORT_STRING);
            throw new InvalidArgumentException('CPC mappings may only reference validated, postable accounts in the selected chart: '.implode(', ', $invalid).'.');
        }
    }

    private function assertVersionCode(string $versionCode): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\z/', $versionCode) !== 1) {
            throw new InvalidArgumentException('CPC mapping version code has an invalid format.');
        }
    }

    private function assertSourceHash(?string $hash): void
    {
        if ($hash !== null && preg_match('/\A[a-fA-F0-9]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException('CPC mapping source SHA-256 must contain exactly 64 hexadecimal characters.');
        }
    }
}
