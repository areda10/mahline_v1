<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscSelfFinancingCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscSelfFinancingCalculatorTest extends TestCase
{
    private function calculator(): PcscSelfFinancingCalculator
    {
        return new PcscSelfFinancingCalculator;
    }

    public function test_calculates_pcsc_caf_and_self_financing_additively(): void
    {
        $result = $this->calculator()->calculate([
            'model' => 'normal',
            'net_result' => '500.00',
            'disposal_proceeds' => [['code' => 'DISPOSAL_PROCEEDS', 'label' => 'Produits de cession', 'amount' => '100.00']],
            'disposed_net_book_values' => [['code' => 'DISPOSED_NBV', 'label' => 'VNC des immobilisations cédées', 'amount' => '60.00']],
            'eligible_depreciation_and_provision_charges' => [['code' => 'DEPR', 'label' => 'Dotations éligibles', 'amount' => '80.00']],
            'eligible_reversals' => [['code' => 'REV', 'label' => 'Reprises éligibles', 'amount' => '20.00']],
            'investment_subsidy_reversals' => [['code' => 'SUBSIDY_REV', 'label' => 'Reprises sur subventions', 'amount' => '10.00']],
            'distributions_and_withdrawals' => [['code' => 'DISTRIBUTION', 'label' => 'Ristournes et distributions', 'amount' => '150.00']],
        ]);

        self::assertSame('pcsc_additive', $result['method']);
        self::assertSame('510.00', $result['caf']);
        self::assertSame('150.00', $result['distributions_and_withdrawals']['total']);
        self::assertSame('360.00', $result['self_financing']);
        self::assertSame('SELF_FINANCING', $result['stable_resource_code']);
        self::assertFalse($result['publication_ready']);
    }

    public function test_supports_negative_net_result_and_negative_caf(): void
    {
        $result = $this->calculator()->calculate(['model' => 'simplified', 'net_result' => '-200.00']);
        self::assertSame('-200.00', $result['caf']);
        self::assertSame('-200.00', $result['self_financing']);
    }

    public function test_rejects_invalid_model_and_float_amounts(): void
    {
        try {
            $this->calculator()->calculate(['model' => 'other', 'net_result' => '1.00']);
            self::fail('Unsupported accounting models must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Unsupported PCSC accounting model.', $exception->getMessage());
        }
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate(['model' => 'normal', 'net_result' => 1.25]);
    }

    public function test_rejects_duplicate_component_codes_and_negative_adjustments(): void
    {
        try {
            $this->calculator()->calculate([
                'model' => 'normal',
                'net_result' => '1.00',
                'eligible_reversals' => [
                    ['code' => 'REV', 'label' => 'Reprise A', 'amount' => '1.00'],
                    ['code' => 'REV', 'label' => 'Reprise B', 'amount' => '2.00'],
                ],
            ]);
            self::fail('Duplicate component codes must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('Duplicate eligible reversals code', $exception->getMessage());
        }
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate([
            'model' => 'normal',
            'net_result' => '1.00',
            'eligible_reversals' => [['code' => 'REV', 'label' => 'Reprise', 'amount' => '-1.00']],
        ]);
    }

    public function test_rejects_amounts_outside_supported_range(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate([
            'model' => 'normal',
            'net_result' => '99999999999999.99',
            'disposed_net_book_values' => [['code' => 'VNC', 'label' => 'VNC', 'amount' => '1.00']],
        ]);
    }
}
