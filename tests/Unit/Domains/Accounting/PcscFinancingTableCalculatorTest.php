<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscFinancingTableCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PcscFinancingTableCalculatorTest extends TestCase
{
    #[Test]
    public function it_calculates_functional_masses_and_reconciles_stable_resources_and_uses(): void
    {
        $report = (new PcscFinancingTableCalculator)->calculate(
            $this->period('2025-01-01', '2025-12-31', [
                'permanent_financing' => '1000.00',
                'fixed_assets' => '600.00',
                'current_assets_excluding_treasury' => '300.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '450.00',
                'treasury_liabilities' => '150.00',
            ]),
            $this->period('2026-01-01', '2026-12-31', [
                'permanent_financing' => '1200.00',
                'fixed_assets' => '700.00',
                'current_assets_excluding_treasury' => '350.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '500.00',
                'treasury_liabilities' => '150.00',
            ]),
            [
                ['code' => 'autofinancement', 'label' => 'Autofinancement', 'amount' => '100.00'],
                ['code' => 'new_loans', 'label' => 'Nouveaux emprunts', 'amount' => '50.00'],
            ],
            [
                ['code' => 'investments', 'label' => 'Investissements', 'amount' => '50.00'],
            ],
        );

        self::assertSame('400.00', $report['balance_mass_synthesis']['prior']['functional_working_capital']);
        self::assertSame('100.00', $report['balance_mass_synthesis']['prior']['global_financing_requirement']);
        self::assertSame('300.00', $report['balance_mass_synthesis']['prior']['net_treasury']);
        self::assertSame('100.00', $report['balance_mass_synthesis']['variations']['functional_working_capital']['variation']);
        self::assertSame('50.00', $report['balance_mass_synthesis']['variations']['global_financing_requirement']['variation']);
        self::assertSame('50.00', $report['balance_mass_synthesis']['variations']['net_treasury']['variation']);
        self::assertSame('150.00', $report['total_resources']);
        self::assertSame('150.00', $report['total_uses']);
        self::assertSame('0.00', $report['reconciliation_difference']);
        self::assertTrue($report['is_reconciled']);
        self::assertFalse($report['posting_performed']);
    }

    #[Test]
    public function it_classifies_a_decrease_in_bfg_as_a_resource_and_an_increase_in_treasury_as_an_employment(): void
    {
        $report = (new PcscFinancingTableCalculator)->calculate(
            $this->period('2025-01-01', '2025-12-31', [
                'permanent_financing' => '1000.00',
                'fixed_assets' => '600.00',
                'current_assets_excluding_treasury' => '350.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '400.00',
                'treasury_liabilities' => '150.00',
            ]),
            $this->period('2026-01-01', '2026-12-31', [
                'permanent_financing' => '1000.00',
                'fixed_assets' => '600.00',
                'current_assets_excluding_treasury' => '300.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '450.00',
                'treasury_liabilities' => '150.00',
            ]),
            [],
            [],
        );

        self::assertSame('50.00', $report['working_capital_variation']['resources']);
        self::assertSame('0.00', $report['working_capital_variation']['uses']);
        self::assertSame('0.00', $report['treasury_variation']['resources']);
        self::assertSame('50.00', $report['treasury_variation']['uses']);
        self::assertSame('50.00', $report['total_resources']);
        self::assertSame('50.00', $report['total_uses']);
        self::assertTrue($report['is_reconciled']);
    }

    #[Test]
    public function it_reports_unreconciled_stable_flows_without_forcing_an_adjustment(): void
    {
        $report = (new PcscFinancingTableCalculator)->calculate(
            $this->period('2025-01-01', '2025-12-31', [
                'permanent_financing' => '1000.00',
                'fixed_assets' => '600.00',
                'current_assets_excluding_treasury' => '300.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '450.00',
                'treasury_liabilities' => '150.00',
            ]),
            $this->period('2026-01-01', '2026-12-31', [
                'permanent_financing' => '1200.00',
                'fixed_assets' => '700.00',
                'current_assets_excluding_treasury' => '350.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '500.00',
                'treasury_liabilities' => '150.00',
            ]),
            [],
            [],
        );

        self::assertSame('100.00', $report['expected_working_capital_variation']);
        self::assertSame('0.00', $report['stable_net_resources']);
        self::assertFalse($report['is_reconciled']);
        self::assertSame('-100.00', $report['reconciliation_difference']);
    }

    #[Test]
    public function it_rejects_functional_masses_that_do_not_reconcile(): void
    {
        $prior = $this->period('2025-01-01', '2025-12-31', [
            'permanent_financing' => '1000.00',
            'fixed_assets' => '600.00',
            'current_assets_excluding_treasury' => '300.00',
            'current_liabilities_excluding_treasury' => '200.00',
            'treasury_assets' => '450.00',
            'treasury_liabilities' => '149.00',
        ]);

        $this->expectException(InvalidArgumentException::class);
        (new PcscFinancingTableCalculator)->calculate(
            $prior,
            $this->period('2026-01-01', '2026-12-31', [
                'permanent_financing' => '1200.00',
                'fixed_assets' => '700.00',
                'current_assets_excluding_treasury' => '350.00',
                'current_liabilities_excluding_treasury' => '200.00',
                'treasury_assets' => '500.00',
                'treasury_liabilities' => '150.00',
            ]),
            [],
            [],
        );
    }

    #[Test]
    public function it_rejects_overlapping_periods_and_different_cooperatives(): void
    {
        $prior = $this->period('2025-01-01', '2025-12-31', $this->balancedMasses());
        $overlap = $this->period('2025-12-01', '2026-11-30', $this->balancedMasses());

        try {
            (new PcscFinancingTableCalculator)->calculate($prior, $overlap, [], []);
            self::fail('Overlapping periods must be rejected.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }

        $next = $this->period('2026-01-01', '2026-12-31', $this->balancedMasses());
        $next['cooperative_id'] = 'another-cooperative';
        $this->expectException(InvalidArgumentException::class);
        (new PcscFinancingTableCalculator)->calculate($prior, $next, [], []);
    }

    #[Test]
    public function it_rejects_duplicate_or_negative_stable_flow_lines(): void
    {
        $period = $this->period('2025-01-01', '2025-12-31', $this->balancedMasses());
        $next = $this->period('2026-01-01', '2026-12-31', $this->balancedMasses());

        $this->expectException(InvalidArgumentException::class);
        (new PcscFinancingTableCalculator)->calculate($period, $next, [
            ['code' => 'investment', 'label' => 'Investment', 'amount' => '10.00'],
            ['code' => 'investment', 'label' => 'Duplicate', 'amount' => '5.00'],
        ], []);
    }

    /** @param array<string,string> $masses
     * @return array<string,mixed>
     */
    private function period(string $startsOn, string $endsOn, array $masses): array
    {
        return [
            'cooperative_id' => '01JACCOUNTINGCOOPERATIVE',
            'currency' => 'MAD',
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'masses' => $masses,
        ];
    }

    /** @return array<string,string> */
    private function balancedMasses(): array
    {
        return [
            'permanent_financing' => '1000.00',
            'fixed_assets' => '600.00',
            'current_assets_excluding_treasury' => '300.00',
            'current_liabilities_excluding_treasury' => '200.00',
            'treasury_assets' => '450.00',
            'treasury_liabilities' => '150.00',
        ];
    }
}
