<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscBalanceSheetMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscBalanceSheetMappingRegistry
{
    private const GROUPS = ['assets', 'equity', 'liabilities'];

    /**
     * @param  list<array{account_code:string,group:string}>  $mappings
     */
    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $mappings,
        ?string $createdBy = null,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscBalanceSheetMappingSet {
        $this->assertVersionCode($versionCode);
        $this->assertSourceHash($sourceSha256);
        if (trim($title) === '') {
            throw new InvalidArgumentException('A balance-sheet mapping title is required.');
        }
        if ($createdBy !== null && ! Str::isUlid($createdBy)) {
            throw new InvalidArgumentException('The balance-sheet mapping creator must be a valid ULID.');
        }

        return DB::transaction(function () use ($chartVersionId, $versionCode, $title, $mappings, $createdBy, $sourceTitle, $sourceSha256): PcscBalanceSheetMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for a balance-sheet mapping.');
            }

            $this->assertMappingsBelongToChart($chart, $mappings);
            $set = PcscBalanceSheetMappingSet::query()->create([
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

    /** @param list<array{account_code:string,group:string}> $mappings */
    public function replaceDraftMappings(string $mappingSetId, array $mappings): PcscBalanceSheetMappingSet
    {
        return DB::transaction(function () use ($mappingSetId, $mappings): PcscBalanceSheetMappingSet {
            $set = PcscBalanceSheetMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft balance-sheet mapping version can be edited.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this balance-sheet mapping is no longer published.');
            }
            $this->assertMappingsBelongToChart($chart, $mappings);
            $set->mappings()->delete();
            $set->mappings()->createMany($mappings);

            return $set->fresh('mappings');
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscBalanceSheetMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '') {
            throw new InvalidArgumentException('An approver and approval evidence are required for the balance-sheet mapping.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscBalanceSheetMappingSet {
            $set = PcscBalanceSheetMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft balance-sheet mapping version can be approved.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this balance-sheet mapping is not published and validated.');
            }

            $rows = $set->mappings()->get();
            $this->assertMappingsBelongToChart($chart, $rows->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'group' => (string) $row->group,
            ])->all());

            $mapped = $rows->keyBy('account_code');
            $eligibleCodes = AccountingChartAccount::query()
                ->where('chart_version_id', $chart->getKey())
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->where(function ($query): void {
                    $query->where('code', 'like', '1%')
                        ->orWhere('code', 'like', '2%')
                        ->orWhere('code', 'like', '3%')
                        ->orWhere('code', 'like', '4%')
                        ->orWhere('code', 'like', '5%');
                })
                ->pluck('code')->map(static fn ($code): string => (string) $code)->all();

            $missing = array_values(array_diff($eligibleCodes, $mapped->keys()->all()));
            sort($missing, SORT_STRING);
            if ($missing !== []) {
                throw new InvalidArgumentException('Balance-sheet mapping is incomplete for postable class 1-5 accounts: '.implode(', ', $missing).'.');
            }
            if ($mapped->isEmpty()) {
                throw new InvalidArgumentException('An empty balance-sheet mapping cannot be approved.');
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

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscBalanceSheetMappingSet
    {
        $set = PcscBalanceSheetMappingSet::query()->with(['mappings', 'chartVersion'])
            ->whereKey($mappingSetId)->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')->first();

        if ($set === null || ! $set->isApproved() || $set->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved balance-sheet mapping for the requested accounting chart version is required.');
        }

        return $set;
    }

    /** @return array{mapping_version:string,chart_version_id:string,account_mappings:list<array{account_code:string,group:string}>} */
    public function resolveApproved(string $mappingSetId, string $chartVersionId): array
    {
        $set = $this->getApproved($mappingSetId, $chartVersionId);
        $mappings = $set->mappings
            ->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'group' => (string) $row->group,
            ])
            ->sortBy('account_code', SORT_STRING)
            ->values()
            ->all();

        return [
            'mapping_version' => (string) $set->version_code,
            'chart_version_id' => (string) $set->chart_version_id,
            'account_mappings' => $mappings,
        ];
    }

    /** @param list<array{account_code:string,group:string}> $mappings */
    private function assertMappingsBelongToChart(AccountingChartVersion $chart, array $mappings): void
    {
        $seen = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['group'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['group'])
                || preg_match('/\A[1-5]\d{2,7}\z/', $mapping['account_code']) !== 1
                || ! in_array($mapping['group'], self::GROUPS, true)) {
                throw new InvalidArgumentException('Each balance-sheet mapping must use a valid class 1-5 account and supported group.');
            }
            $code = $mapping['account_code'];
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate balance-sheet mapping for account %s.', $code));
            }
            $seen[$code] = true;
        }
        if ($seen === []) {
            throw new InvalidArgumentException('A balance-sheet mapping draft must contain at least one account mapping.');
        }

        $validCodes = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', array_keys($seen))
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->pluck('code')->map(static fn ($code): string => (string) $code)->all();
        $invalid = array_values(array_diff(array_keys($seen), $validCodes));
        if ($invalid !== []) {
            sort($invalid, SORT_STRING);
            throw new InvalidArgumentException('Balance-sheet mappings may only reference validated, postable accounts in the selected chart: '.implode(', ', $invalid).'.');
        }
    }

    private function assertVersionCode(string $versionCode): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\z/', $versionCode) !== 1) {
            throw new InvalidArgumentException('Balance-sheet mapping version code has an invalid format.');
        }
    }

    private function assertSourceHash(?string $hash): void
    {
        if ($hash !== null && preg_match('/\A[a-fA-F0-9]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException('Balance-sheet mapping source SHA-256 must contain exactly 64 hexadecimal characters.');
        }
    }
}
