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

    private function chart(string $model = 'normal', string $status = 'published'): AccountingChartVersion
    {
        return AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-'.strtoupper($model).'-'.strtoupper($status).'-'.uniqid(),
            'title' => 'PCSC '.$model,
            'accounting_model' => $model,
            'status' => $status,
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

    public function test_rejects_impossible_calendar_date_when_resolving_chart_for_posting(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid accounting date for chart resolution');

        app(CooperativeAccountingConfigurationService::class)
            ->resolveForPosting('01J00000000000000000000000', '2026-02-30');
    }

}
