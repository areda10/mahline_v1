<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscFinancingStableFlowMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscFinancingStableFlowMappingRegistry
{
    private const ELIGIBLE_ACCOUNT_CLASSES = ['1', '2', '6', '7'];

    /**
     * @param  list<array{account_code:string,operation_category_code:string,flow_code:string,flow_type:string,amount_side:string,label:string}>  $mappings
     */
    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $mappings,
        ?string $createdBy = null,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscFinancingStableFlowMappingSet {
        $this->assertVersionCode($versionCode);
        $this->assertSourceHash($sourceSha256);
        if (trim($title) === '') {
            throw new InvalidArgumentException('A stable-flow mapping title is required.');
        }
        if ($createdBy !== null && ! Str::isUlid($createdBy)) {
            throw new InvalidArgumentException('The stable-flow mapping creator must be a valid ULID.');
        }

        return DB::transaction(function () use ($chartVersionId, $versionCode, $title, $mappings, $createdBy, $sourceTitle, $sourceSha256): PcscFinancingStableFlowMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for stable-flow mappings.');
            }

            $this->assertMappingsBelongToChart($chart, $mappings);
            $set = PcscFinancingStableFlowMappingSet::query()->create([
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

    /** @param list<array{account_code:string,operation_category_code:string,flow_code:string,flow_type:string,amount_side:string,label:string}> $mappings */
    public function replaceDraftMappings(string $mappingSetId, array $mappings): PcscFinancingStableFlowMappingSet
    {
        return DB::transaction(function () use ($mappingSetId, $mappings): PcscFinancingStableFlowMappingSet {
            $set = PcscFinancingStableFlowMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft stable-flow mapping version can be edited.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this stable-flow mapping is no longer published.');
            }
            $this->assertMappingsBelongToChart($chart, $mappings);
            $set->mappings()->delete();
            $set->mappings()->createMany($mappings);

            return $set->fresh('mappings');
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscFinancingStableFlowMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '') {
            throw new InvalidArgumentException('An approver and approval evidence are required for stable-flow mappings.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscFinancingStableFlowMappingSet {
            $set = PcscFinancingStableFlowMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft stable-flow mapping version can be approved.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this stable-flow mapping is not published and validated.');
            }

            $rows = $set->mappings()->get();
            $normalized = $rows->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'operation_category_code' => (string) $row->operation_category_code,
                'flow_code' => (string) $row->flow_code,
                'flow_type' => (string) $row->flow_type,
                'amount_side' => (string) $row->amount_side,
                'label' => (string) $row->label,
            ])->all();
            $this->assertMappingsBelongToChart($chart, $normalized);

            $set->forceFill([
                'status' => 'approved',
                'approved_by' => trim($approvedBy),
                'approved_at' => now(),
                'approval_evidence' => trim($evidence),
            ])->save();

            return $set->fresh('mappings');
        }, 3);
    }

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscFinancingStableFlowMappingSet
    {
        $set = PcscFinancingStableFlowMappingSet::query()->with(['mappings', 'chartVersion'])
            ->whereKey($mappingSetId)
            ->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')
            ->first();

        if ($set === null || ! $set->isApproved() || $set->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved stable-flow mapping for the requested accounting chart version is required.');
        }

        return $set;
    }

    /** @return array{mapping_version:string,chart_version_id:string,accounting_model:string,mappings:list<array{account_code:string,operation_category_code:string,flow_code:string,flow_type:string,amount_side:string,label:string}>} */
    public function resolveApproved(string $mappingSetId, string $chartVersionId): array
    {
        $set = $this->getApproved($mappingSetId, $chartVersionId);
        $mappings = $set->mappings->map(static fn ($row): array => [
            'account_code' => (string) $row->account_code,
            'operation_category_code' => (string) $row->operation_category_code,
            'flow_code' => (string) $row->flow_code,
            'flow_type' => (string) $row->flow_type,
            'amount_side' => (string) $row->amount_side,
            'label' => (string) $row->label,
        ])->sortBy(fn (array $row): string => $row['account_code'].'|'.$row['operation_category_code'], SORT_STRING)->values()->all();

        return [
            'mapping_version' => (string) $set->version_code,
            'chart_version_id' => (string) $set->chart_version_id,
            'accounting_model' => (string) $set->chartVersion->accounting_model,
            'mappings' => $mappings,
        ];
    }

    private function assertMappingsBelongToChart(AccountingChartVersion $chart, array $mappings): void
    {
        $seen = [];
        $flowDefinitions = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['operation_category_code'], $mapping['flow_code'], $mapping['flow_type'], $mapping['amount_side'], $mapping['label'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['operation_category_code'])
                || ! is_string($mapping['flow_code'])
                || ! is_string($mapping['flow_type'])
                || ! is_string($mapping['amount_side'])
                || ! is_string($mapping['label'])
                || preg_match('/\A\d{3,12}\z/', $mapping['account_code']) !== 1
                || ! in_array($mapping['account_code'][0], self::ELIGIBLE_ACCOUNT_CLASSES, true)
                || preg_match('/\A[A-Z0-9]\z/', $mapping['operation_category_code']) !== 1
                || preg_match('/\\A(?:[B-H]|SELF_FINANCING)\\z/', $mapping['flow_code']) !== 1
                || ! in_array($mapping['flow_type'], ['resource', 'use'], true)
                || ! in_array($mapping['amount_side'], ['debit', 'credit'], true)
                || trim($mapping['label']) === ''
                || mb_strlen($mapping['label']) > 160) {
                throw new InvalidArgumentException('Each stable-flow mapping must identify a valid class 1, 2, 6 or 7 account, one operation category, a flow, a resource/use type, an amount side and a label.');
            }

            if ($mapping['flow_code'] === 'SELF_FINANCING') {
                throw new InvalidArgumentException('SELF_FINANCING is reserved for the PCSC additive CAF/AF calculation and cannot be mapped as an ordinary journal flow.');
            }

            $expectedFlowType = in_array($mapping['flow_code'], ['B', 'C', 'D'], true) ? 'resource' : 'use';
            if ($mapping['flow_type'] !== $expectedFlowType) {
                throw new InvalidArgumentException('PCSC stable-flow rows B-D must be resources and rows E-H must be uses.');
            }

            $key = $mapping['account_code'].'|'.$mapping['operation_category_code'];
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate stable-flow mapping for account and operation category '.$key.'.');
            }
            $seen[$key] = true;

            $flowCode = $mapping['flow_code'];
            $definition = ['flow_type' => $mapping['flow_type'], 'label' => trim($mapping['label'])];
            if (isset($flowDefinitions[$flowCode]) && $flowDefinitions[$flowCode] !== $definition) {
                throw new InvalidArgumentException('A stable-flow code must have one consistent label and flow type in an approved mapping.');
            }
            $flowDefinitions[$flowCode] = $definition;
        }
        if ($seen === []) {
            throw new InvalidArgumentException('A stable-flow mapping draft must contain at least one mapping.');
        }

        $validCodes = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', array_values(array_unique(array_column($mappings, 'account_code'))))
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->pluck('code')
            ->map(static fn ($code): string => (string) $code)
            ->all();
        $mappedCodes = array_values(array_unique(array_column($mappings, 'account_code')));
        $invalid = array_values(array_diff($mappedCodes, $validCodes));
        if ($invalid !== []) {
            sort($invalid, SORT_STRING);
            throw new InvalidArgumentException('Stable-flow mappings may only reference validated, postable accounts in the selected chart: '.implode(', ', $invalid).'.');
        }
    }

    private function assertVersionCode(string $versionCode): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\z/', $versionCode) !== 1) {
            throw new InvalidArgumentException('Stable-flow mapping version code has an invalid format.');
        }
    }

    private function assertSourceHash(?string $hash): void
    {
        if ($hash !== null && preg_match('/\A[a-fA-F0-9]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException('Stable-flow mapping source SHA-256 must contain exactly 64 hexadecimal characters.');
        }
    }
}
