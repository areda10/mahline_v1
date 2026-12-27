<?php

declare(strict_types=1);

namespace Tests\\Unit\\Domains\\Accounting;

use App\\Domains\\Accounting\\Services\\PcscEticTemplateRegistry;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;

final class PcscEticTemplateRegistryTest extends TestCase
{
    public function test_returns_the_complete_normal_etic_form_structure(): void
    {
        $states = (new PcscEticTemplateRegistry)->forModel('normal');

        self::assertCount(24, $states);
        self::assertSame(
            ['A1', 'A2', 'A3', 'B1', 'B2', 'B2.Bis', 'B3', 'B4', 'B5', 'B6', 'B7', 'B8', 'B9', 'B10', 'B11', 'B12', 'B12.Bis', 'B13', 'B14', 'C1', 'C2', 'C3', 'C4', 'C5'],
            array_column($states, 'code'),
        );
        self::assertSame(
            'Ventilation des opérations en opérations exonérées et en opérations soumises à l’impôt sur les résultats',
            $states[15]['title'],
        );
        self::assertSame(
            'Passage du résultat net comptable au résultat net fiscal',
            $states[16]['title'],
        );
    }

    public function test_returns_only_the_eleven_simplified_etic_forms_and_their_normal_equivalents(): void
    {
        $states = (new PcscEticTemplateRegistry)->forModel('simplified');

        self::assertCount(11, $states);
        self::assertSame(
            ['S1', 'S1.Bis', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8', 'S9', 'S10'],
            array_column($states, 'code'),
        );
        self::assertSame(
            ['B2', 'B2.Bis', 'B3', 'B5', 'B6', 'B7', 'B8', 'B11', 'B14', 'C1', 'C2'],
            array_column($states, 'normal_equivalent'),
        );
    }

    public function test_rejects_an_unknown_accounting_model(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported PCSC ETIC model.');

        (new PcscEticTemplateRegistry)->forModel('other');
    }
}
