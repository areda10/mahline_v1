<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Cooperatives\Models\CooperativeSettings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CooperativeAccountingConfigurationService
{
    public function configure(string $cooperativeId, string $accountingModel, string $chartVersionId): CooperativeSettings
    {
        if (! in_array($accountingModel, ['normal', 'simplified'], true)) {
            throw new InvalidArgumentException('Accounting model must be normal or simplified.');
        }

        return DB::transaction(function () use ($cooperativeId, $accountingModel, $chartVersionId): CooperativeSettings {
            // Serialize first-time settings creation and chart changes against postings.
            Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();

            $chart = AccountingChartVersion::query()
                ->whereKey($chartVersionId)
                ->lockForUpdate()
                ->first();

            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('The selected accounting chart is not published and validated.');
            }

            if ($chart->accounting_model !== $accountingModel) {
                throw new InvalidArgumentException('The selected accounting chart does not match the cooperative accounting model.');
            }

            // cooperative_id is unique even across soft-deleted rows. Reuse and
            // restore an existing settings row instead of attempting a duplicate insert.
            $settings = CooperativeSettings::withTrashed()
                ->where('cooperative_id', $cooperativeId)
                ->lockForUpdate()
                ->first();

            if ($settings === null) {
                $settings = new CooperativeSettings(['cooperative_id' => $cooperativeId]);
            } elseif ($settings->trashed()) {
                $settings->restore();
            }

            $settings->accounting_model = $accountingModel;
            $settings->accounting_chart_version_id = $chart->getKey();
            $settings->save();

            return $settings->load('accountingChartVersion');
        }, 3);
    }

    public function resolveForPosting(string $cooperativeId, string $accountingDate): AccountingChartVersion
    {
        $parsedDate = \\DateTimeImmutable::createFromFormat('!Y-m-d', $accountingDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $accountingDate) {
            throw new InvalidArgumentException('Invalid accounting date for chart resolution. Expected a real date in YYYY-MM-DD format.');
        }

        $settings = CooperativeSettings::query()
            ->with('accountingChartVersion')
            ->where('cooperative_id', $cooperativeId)
            ->first();

        if ($settings === null || $settings->accounting_chart_version_id === null || $settings->accounting_model === null) {
            throw new InvalidArgumentException('The cooperative has no accounting chart configured.');
        }

        $chart = $settings->accountingChartVersion;
        if ($chart === null || ! $chart->isPublished()) {
            throw new InvalidArgumentException('The cooperative accounting chart is not published and validated.');
        }

        if ($chart->accounting_model !== $settings->accounting_model) {
            throw new InvalidArgumentException('The cooperative accounting model does not match its selected chart.');
        }

        if ($chart->effective_from !== null && $accountingDate < $chart->effective_from->toDateString()) {
            throw new InvalidArgumentException('The selected accounting chart is not yet effective for this entry date.');
        }

        if ($chart->effective_until !== null && $accountingDate > $chart->effective_until->toDateString()) {
            throw new InvalidArgumentException('The selected accounting chart is no longer effective for this entry date.');
        }

        return $chart;
    }
}
