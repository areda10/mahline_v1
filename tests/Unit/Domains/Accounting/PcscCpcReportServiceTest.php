<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\AccountingTrialBalanceProvider;
use App\Domains\Accounting\Services\PcscCpcCalculator;
use App\Domains\Accounting\Services\PcscCpcMappingRegistry;
use App\Domains\Accounting\Services\PcscCpcReportService;
use App\Domains\Accounting\Services\PcscResultCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscCpcReportServiceTest extends TestCase
{
    private function reportService(array $payload): AccountingTrialBalanceProvider
    {
        return new class($payload) implements AccountingTrialBalanceProvider
        {
            public function __construct(private array $payload) {}

            public function trialBalance(
                string $cooperativeId,
                string $startsOn,
                string $endsOn,
                ?string $accountFrom = null,
                ?string $accountTo = null,
                string $currency = 'MAD',
            ): array {
                return $this->payload;
            }
        };
    }

    private function payload(array $accounts = [], bool $balanced = true): array
    {
        return [
            'cooperative_id' => 'coop-1',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'currency' => 'MAD',
            'accounts' => $accounts,
            'totals' => [
                'period_debit' => '1000.00',
                'period_credit' => '1000.00',
            ],
            'is_period_balanced' => $balanced,
        ];
    }

    private function mappings(): array
    {
        return [
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
        ];
    }

    private function accounts(): array
    {
        return [
            [
                'chart_version_id' => 'chart-v1',
                'account_code' => '7111',
                'period_debit' => '0.00',
                'period_credit' => '700.00',
                'normal_balance' => 'credit',
            ],
            [
                'chart_version_id' => 'chart-v1',
                'account_code' => '6111',
                'period_debit' => '300.00',
                'period_credit' => '0.00',
                'normal_balance' => 'debit',
            ],
        ];
    }

    private function service(array $payload): PcscCpcReportService
    {
        return new PcscCpcReportService(
            $this->reportService($payload),
            new PcscCpcCalculator(new PcscResultCalculator),
            new PcscCpcMappingRegistry,
        );
    }

    public function test_generates_cpc_from_the_scoped_posted_trial_balance(): void
    {
        $report = $this->service($this->payload($this->accounts()))->generate(
            'coop-1',
            '2026-01-01',
            '2026-12-31',
            'normal',
            'pcsc-cpc-map-v1',
            $this->mappings(),
        );

        self::assertSame('coop-1', $report['cooperative_id']);
        self::assertSame('MAD', $report['currency']);
        self::assertSame('chart-v1', $report['chart_version_id']);
        self::assertSame('pcsc-cpc-map-v1', $report['mapping_version']);
        self::assertSame('400.00', $report['sections']['operating']['net_result']);
        self::assertSame('posted_trial_balance_with_explicit_versioned_mapping', $report['source']);
        self::assertFalse($report['posting_performed']);
    }

    public function test_refuses_an_unbalanced_period_before_calculation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC generation requires a balanced period trial balance.');

        $this->service($this->payload($this->accounts(), false))->generate(
            'coop-1', '2026-01-01', '2026-12-31', 'normal', 'v1', $this->mappings(),
        );
    }

    public function test_refuses_to_mix_chart_versions_even_when_period_is_balanced(): void
    {
        $accounts = $this->accounts();
        $accounts[1]['chart_version_id'] = 'chart-v2';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC generation cannot mix accounting chart versions.');

        $this->service($this->payload($accounts))->generate(
            'coop-1', '2026-01-01', '2026-12-31', 'normal', 'v1', $this->mappings(),
        );
    }

    public function test_refuses_an_empty_trial_balance(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC generation requires accounts from one accounting chart version.');

        $this->service($this->payload())->generate(
            'coop-1', '2026-01-01', '2026-12-31', 'normal', 'v1', [],
        );
    }

    public function test_refuses_a_report_scope_mismatch(): void
    {
        $payload = $this->payload($this->accounts());
        $payload['currency'] = 'EUR';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The trial balance scope does not match the requested CPC report.');

        $this->service($payload)->generate(
            'coop-1', '2026-01-01', '2026-12-31', 'normal', 'v1', $this->mappings(),
        );
    }
}
