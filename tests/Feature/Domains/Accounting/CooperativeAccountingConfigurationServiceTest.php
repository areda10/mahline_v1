<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class CooperativeAccountingConfigurationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function chart(string $model = 'normal', string $status = 'published', ?string $effectiveFrom = null, ?string $effectiveUntil = null): AccountingChartVersion
    {
        return AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-'.strtoupper($model).'-'.strtoupper($status).'-'.uniqid(),
            'title' => 'PCSC '.$model,
            'accounting_model' => $model,
            'status' => $status,
            'effective_from' => $effectiveFrom,
            'effective_until' => $effectiveUntil,
            'source_title' => 'PCSC source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Expert comptable',
            'validated_at' => now(),
        ]);
    }

    public function test_configures_cooperative_with_matching_published_chart(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart();

        $settings = app(CooperativeAccountingConfigurationService::class)
            ->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());

        $this->assertSame('normal', $settings->accounting_model);
        $this->assertSame($chart->getKey(), $settings->accounting_chart_version_id);
    }

    public function test_rejects_chart_with_different_accounting_model(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart('simplified');

        $this->expectException(InvalidArgumentException::class);
        app(CooperativeAccountingConfigurationService::class)
            ->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());
    }

    public function test_rejects_unpublished_chart(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart('normal', 'draft');

        $this->expectException(InvalidArgumentException::class);
        app(CooperativeAccountingConfigurationService::class)
            ->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());
    }


    public function test_resolves_chart_on_both_effective_date_boundaries(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart('normal', 'published', '2026-01-01', '2026-12-31');
        $service = app(CooperativeAccountingConfigurationService::class);

        $service->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());

        $this->assertSame(
            $chart->getKey(),
            $service->resolveForPosting((string) $cooperative->getKey(), '2026-01-01')->getKey(),
        );
        $this->assertSame(
            $chart->getKey(),
            $service->resolveForPosting((string) $cooperative->getKey(), '2026-12-31')->getKey(),
        );
    }

    public function test_rejects_accounting_date_before_chart_effective_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart('normal', 'published', '2026-01-01', '2026-12-31');
        $service = app(CooperativeAccountingConfigurationService::class);
        $service->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not yet effective');

        $service->resolveForPosting((string) $cooperative->getKey(), '2025-12-31');
    }

    public function test_rejects_accounting_date_after_chart_effective_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart('normal', 'published', '2026-01-01', '2026-12-31');
        $service = app(CooperativeAccountingConfigurationService::class);
        $service->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('no longer effective');

        $service->resolveForPosting((string) $cooperative->getKey(), '2027-01-01');
    }

    public function test_restores_soft_deleted_cooperative_settings_when_reconfiguring_accounting(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = $this->chart();
        $service = app(CooperativeAccountingConfigurationService::class);

        $originalSettings = $service->configure(
            (string) $cooperative->getKey(),
            'normal',
            (string) $chart->getKey(),
        );

        $originalSettings->delete();

        $restoredSettings = $service->configure(
            (string) $cooperative->getKey(),
            'normal',
            (string) $chart->getKey(),
        );

        $this->assertSame($originalSettings->getKey(), $restoredSettings->getKey());
        $this->assertNull($restoredSettings->fresh()->deleted_at);
        $this->assertDatabaseCount('cooperative_settings', 1);
    }

    public function test_rejects_impossible_calendar_date_when_resolving_chart_for_posting(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid accounting date for chart resolution');

        app(CooperativeAccountingConfigurationService::class)
            ->resolveForPosting('01J00000000000000000000000', '2026-02-30');
    }

}
