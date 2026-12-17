<?php

declare(strict_types=1);

namespace Tests\\Unit\\Domains\\Accounting;

use PHPUnit\\Framework\\TestCase;
use RuntimeException;

final class PcscReferenceIntegrityTest extends TestCase
{
    private function rows(string $relativePath): array
    {
        $path = dirname(__DIR__, 4).'/'.$relativePath;
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open PCSC reference file: '.$relativePath);
        }

        try {
            $headers = fgetcsv($handle);
            $rows = [];

            while (($values = fgetcsv($handle)) !== false) {
                if ($values === [null]) {
                    continue;
                }

                $rows[] = array_combine($headers, array_pad($values, count($headers), null));
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    public function test_normal_model_contains_operating_subsidy_accounts_7161_and_7168(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_7.csv');
        $codes = array_column($rows, 'code');

        self::assertContains('7161', $codes);
        self::assertContains('7168', $codes);
    }

    public function test_simplified_7108_mapping_is_pending_and_not_loaded_without_source_row(): void
    {
        $sourceRows = $this->rows('docs/domains/accounting/data/pcsc_class_7_simplified_title_iv.csv');
        $mappingRows = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $codes = array_column($sourceRows, 'code');

        $mapping = array_values(array_filter(
            $mappingRows,
            static fn (array $row): bool => $row['model'] === 'simplified'
                && $row['class_code'] === '7'
                && $row['source_code'] === '7108'
        ));

        self::assertNotContains('7106', $codes);
        self::assertNotContains('7108', $codes, '7108 must not be activated until the Titre IV transcription is reconciled.');
        self::assertCount(1, $mapping);
        self::assertSame('7108', $mapping[0]['operational_code']);
        self::assertSame('approved_esg_mapping_pending_source_reconciliation', $mapping[0]['mapping_type']);
    }

    public function test_7106_is_not_referenced_by_the_operating_rules(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $ruleText = implode("\\n", array_map(
            static fn (array $row): string => implode(' ', $row),
            $rows
        ));

        self::assertStringNotContainsString('7106', $ruleText);
        self::assertStringContainsString('7108', $ruleText);
    }

    public function test_715_is_not_part_of_the_operational_ebe_ibe_formula(): void
    {
        $calculator = new \\App\\Domains\\Accounting\\Services\\PcscEsgCalculator();
        $normal = $calculator->calculateEbeIbe('normal', '100.00', [
            '7161' => '10.00',
            '7151' => '900.00',
        ]);
        $simplified = $calculator->calculateEbeIbe('simplified', '100.00', [
            '7108' => '10.00',
            '7151' => '900.00',
        ]);

        self::assertSame('110.00', $normal['ebe_ibe']);
        self::assertSame('110.00', $simplified['ebe_ibe']);
    }
}
