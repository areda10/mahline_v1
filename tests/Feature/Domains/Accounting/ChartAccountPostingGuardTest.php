<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\ChartAccountPostingGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class ChartAccountPostingGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_validated_postable_account_from_published_chart_is_accepted(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-2001-NORMAL-DRAFT',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'published',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
        ]);

        $account = AccountingChartAccount::query()->create([
            'chart_version_id' => $chart->getKey(),
            'code' => '5161',
            'label_official_fr' => 'Banques',
            'hierarchy_level' => 4,
            'account_kind' => 'compte_principal',
            'is_postable' => true,
            'validation_status' => 'validated',
        ]);

        $resolved = app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '5161');

        $this->assertSame($account->getKey(), $resolved->getKey());
    }

    public function test_rejects_account_not_validated_even_if_marked_postable(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-2001-NORMAL-REVIEW',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'published',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('b', 64),
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
        ]);

        AccountingChartAccount::query()->create([
            'chart_version_id' => $chart->getKey(),
            'code' => '5161',
            'label_official_fr' => 'Banques',
            'hierarchy_level' => 4,
            'account_kind' => 'compte_principal',
            'is_postable' => true,
            'validation_status' => 'transcribed',
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '5161');
    }

    public function test_rejects_grouping_account_even_when_catalog_is_published(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-2001-NORMAL-GROUP',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'published',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('c', 64),
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
        ]);

        AccountingChartAccount::query()->create([
            'chart_version_id' => $chart->getKey(),
            'code' => '51',
            'label_official_fr' => 'Trésorerie',
            'hierarchy_level' => 2,
            'account_kind' => 'rubrique',
            'is_postable' => false,
            'validation_status' => 'validated',
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '51');
    }
}
