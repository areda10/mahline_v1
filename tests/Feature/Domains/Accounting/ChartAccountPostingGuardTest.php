<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\ChartAccountPostingGuard;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            'status' => 'draft',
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
            'source_hash' => str_repeat('a', 64),
        ]);

        $chart->update(['status' => 'published']);

        $resolved = app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '5161');

        $this->assertSame($account->getKey(), $resolved->getKey());
    }

    public function test_chart_is_not_considered_published_with_malformed_source_hash(): void
    {
        $chart = new AccountingChartVersion([
            'status' => 'published',
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
            'source_sha256' => 'not-a-sha256',
        ]);

        $this->assertFalse($chart->isPublished());
    }

    public function test_chart_is_considered_published_with_valid_source_hash(): void
    {
        $chart = new AccountingChartVersion([
            'status' => 'published',
            'accounting_model' => 'normal',
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
            'source_sha256' => str_repeat('a', 64),
        ]);

        $this->assertTrue($chart->isPublished());
    }

    public function test_chart_is_not_considered_published_without_complete_validation_metadata(): void
    {
        $missingValidator = new AccountingChartVersion([
            'status' => 'published',
            'accounting_model' => 'normal',
            'validated_by' => '   ',
            'validated_at' => now(),
            'source_sha256' => str_repeat('a', 64),
        ]);

        $missingTimestamp = new AccountingChartVersion([
            'status' => 'published',
            'accounting_model' => 'normal',
            'validated_by' => 'Validation comptable',
            'source_sha256' => str_repeat('a', 64),
        ]);

        $this->assertFalse($missingValidator->isPublished());
        $this->assertFalse($missingTimestamp->isPublished());
    }

    public function test_chart_is_not_considered_published_with_unsupported_accounting_model(): void
    {
        $chart = new AccountingChartVersion([
            'status' => 'published',
            'accounting_model' => 'unknown',
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
            'source_sha256' => str_repeat('a', 64),
        ]);

        $this->assertFalse($chart->isPublished());
    }

    public function test_chart_is_not_considered_published_with_reversed_effective_dates(): void
    {
        $chart = new AccountingChartVersion([
            'status' => 'published',
            'accounting_model' => 'normal',
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
            'source_sha256' => str_repeat('a', 64),
            'effective_from' => '2026-12-31',
            'effective_until' => '2026-01-01',
        ]);

        $this->assertFalse($chart->isPublished());
    }

    public function test_rejects_account_not_validated_even_if_marked_postable(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-2001-NORMAL-REVIEW',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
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

        $chart->update(['status' => 'published']);

        $this->expectException(InvalidArgumentException::class);
        app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '5161');
    }

    public function test_rejects_validated_postable_account_without_source_hash(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-MISSING-ACCOUNT-HASH',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('a', 64),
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
            'validation_status' => 'validated',
            'source_hash' => null,
        ]);

        $this->expectException(QueryException::class);
        $chart->update(['status' => 'published']);
    }

    public function test_rejects_validated_postable_account_with_malformed_source_hash(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-MALFORMED-ACCOUNT-HASH',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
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
            'validation_status' => 'validated',
            'source_hash' => 'not-a-sha256',
        ]);

        $this->expectException(QueryException::class);
        $chart->update(['status' => 'published']);
    }

    public function test_rejects_grouping_account_even_when_catalog_is_published(): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-2001-NORMAL-GROUP',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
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

        $chart->update(['status' => 'published']);

        $this->expectException(InvalidArgumentException::class);
        app(ChartAccountPostingGuard::class)->assertPostable((string) $chart->getKey(), '51');
    }

    public function test_published_chart_and_its_accounts_are_immutable_at_database_level(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Published chart database triggers require MySQL or MariaDB.');
        }

        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-IMMUTABLE-TEST',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('f', 64),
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
            'source_hash' => str_repeat('c', 64),
        ]);

        $chart->update(['status' => 'published']);

        try {
            DB::table('accounting_chart_accounts')->where('id', $account->getKey())->update(['label_official_fr' => 'Altéré']);
            $this->fail('A published chart account must not be modified.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }

        try {
            DB::table('accounting_chart_accounts')->insert([
                'id' => (string) Str::ulid(),
                'chart_version_id' => $chart->getKey(),
                'code' => '5162',
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => false,
                'operation_split_required' => false,
                'validation_status' => 'validated',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('A published chart must not accept new accounts.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('published', strtolower($exception->getMessage()));
        }

        try {
            DB::table('accounting_chart_versions')->where('id', $chart->getKey())->update(['title' => 'Altéré']);
            $this->fail('A published chart version must not be modified.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_direct_publication_without_validation_metadata(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Accounting chart publication triggers require MySQL or MariaDB.');
        }

        try {
            DB::table('accounting_chart_versions')->insert([
                'id' => (string) Str::ulid(),
                'version_code' => 'PCSC-INVALID-PUBLISH',
                'title' => 'Invalid chart',
                'accounting_model' => 'normal',
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('A chart without validation metadata must not be inserted as published.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('validation metadata', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_draft_to_published_without_validation_metadata(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Accounting chart publication triggers require MySQL or MariaDB.');
        }

        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-INVALID-TRANSITION',
            'title' => 'Draft chart',
            'accounting_model' => 'normal',
            'status' => 'draft',
        ]);

        try {
            DB::table('accounting_chart_versions')
                ->where('id', $chart->getKey())
                ->update(['status' => 'published']);
            $this->fail('A draft chart without validation metadata must not be published.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('validation metadata', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_deleting_published_chart_and_published_account(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Published chart database triggers require MySQL or MariaDB.');
        }

        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-IMMUTABLE-DELETE',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('d', 64),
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
            'source_hash' => str_repeat('c', 64),
        ]);

        $chart->update(['status' => 'published']);

        try {
            DB::table('accounting_chart_accounts')->where('id', $account->getKey())->delete();
            $this->fail('A published chart account must not be deleted.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('cannot be deleted', strtolower($exception->getMessage()));
        }

        try {
            DB::table('accounting_chart_versions')->where('id', $chart->getKey())->delete();
            $this->fail('A published chart version must not be deleted.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('cannot be deleted', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_moving_an_account_out_of_a_published_chart(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Published chart database triggers require MySQL or MariaDB.');
        }

        $published = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-IMMUTABLE-MOVE',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('e', 64),
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
        ]);

        $account = AccountingChartAccount::query()->create([
            'chart_version_id' => $published->getKey(),
            'code' => '5161',
            'label_official_fr' => 'Banques',
            'hierarchy_level' => 4,
            'account_kind' => 'compte_principal',
            'is_postable' => true,
            'validation_status' => 'validated',
            'source_hash' => str_repeat('c', 64),
        ]);

        $draft = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-DRAFT-MOVE',
            'title' => 'PCSC brouillon',
            'accounting_model' => 'normal',
            'status' => 'draft',
        ]);

        $published->update(['status' => 'published']);

        try {
            DB::table('accounting_chart_accounts')
                ->where('id', $account->getKey())
                ->update(['chart_version_id' => $draft->getKey()]);
            $this->fail('An account must not be moved out of a published chart.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_moving_an_account_into_a_published_chart(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Published chart database triggers require MySQL or MariaDB.');
        }

        $draft = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-DRAFT-MOVE-IN',
            'title' => 'PCSC brouillon',
            'accounting_model' => 'normal',
            'status' => 'draft',
        ]);

        $account = AccountingChartAccount::query()->create([
            'chart_version_id' => $draft->getKey(),
            'code' => '5161',
            'label_official_fr' => 'Banques',
            'hierarchy_level' => 4,
            'account_kind' => 'compte_principal',
            'is_postable' => true,
            'validation_status' => 'validated',
            'source_hash' => str_repeat('c', 64),
        ]);

        $published = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-PUBLISHED-MOVE-IN',
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'Annexe PCSC',
            'source_sha256' => str_repeat('9', 64),
            'validated_by' => 'Validation comptable',
            'validated_at' => now(),
        ]);
        $published->update(['status' => 'published']);

        try {
            DB::table('accounting_chart_accounts')
                ->where('id', $account->getKey())
                ->update(['chart_version_id' => $published->getKey()]);
            $this->fail('An account must not be moved into a published chart.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('immutable', strtolower($exception->getMessage()));
        }
    }

    public function test_database_rejects_published_chart_with_invalid_source_hash_or_effective_dates(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Accounting chart publication triggers require MySQL or MariaDB.');
        }

        $invalidCharts = [
            [
                'version_code' => 'PCSC-BAD-HASH',
                'source_sha256' => 'not-a-sha256',
                'effective_from' => '2001-01-01',
                'effective_until' => '2001-12-31',
                'expected_message' => 'validation metadata',
            ],
            [
                'version_code' => 'PCSC-BAD-DATES',
                'source_sha256' => str_repeat('a', 64),
                'effective_from' => '2002-12-31',
                'effective_until' => '2002-01-01',
                'expected_message' => 'effective dates',
            ],
        ];

        foreach ($invalidCharts as $invalidChart) {
            try {
                DB::table('accounting_chart_versions')->insert([
                    'id' => (string) Str::ulid(),
                    'version_code' => $invalidChart['version_code'],
                    'title' => 'Invalid published chart',
                    'accounting_model' => 'normal',
                    'status' => 'published',
                    'source_sha256' => $invalidChart['source_sha256'],
                    'validated_by' => 'Validation comptable',
                    'validated_at' => now(),
                    'effective_from' => $invalidChart['effective_from'],
                    'effective_until' => $invalidChart['effective_until'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Invalid publication metadata must be rejected by the database.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString(
                    $invalidChart['expected_message'],
                    strtolower($exception->getMessage())
                );
            }
        }
    }
}
