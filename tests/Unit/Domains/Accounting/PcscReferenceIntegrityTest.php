<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscEsgCalculator;
use PHPUnit\Framework\TestCase;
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
            if ($headers === false || $headers === [null]) {
                throw new RuntimeException('PCSC reference file has no CSV header: '.$relativePath);
            }

            $rows = [];
            $recordNumber = 1;

            while (($values = fgetcsv($handle)) !== false) {
                $recordNumber++;

                if ($values === [null]) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    throw new RuntimeException(sprintf(
                        'Malformed PCSC CSV row in %s at record %d: expected exactly %d columns, got %d. Check missing fields, trailing delimiters, or unquoted commas.',
                        $relativePath,
                        $recordNumber,
                        count($headers),
                        count($values),
                    ));
                }

                $rows[] = array_combine($headers, $values);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    public function test_class_6_normal_and_simplified_catalogues_preserve_their_distinct_source_structures(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_6.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_6_simplified_title_iv.csv');

        self::assertCount(255, $normal);
        self::assertCount(76, $simplified);

        $normalByCode = [];
        foreach ($normal as $row) {
            $normalByCode[$row['code']] = $row;
            self::assertStringStartsWith('VERIFIED_VISUALLY_', $row['validation_status']);
        }

        $simplifiedByCode = [];
        foreach ($simplified as $row) {
            $simplifiedByCode[$row['code']] = $row;
            self::assertSame('VERIFIED_VISUALLY_TITLE_IV_SIMPLIFIED_ROW_COLLATION', $row['validation_status']);
        }

        self::assertSame('Achats de matières premières A', $normalByCode['61211']['label_fr']);
        self::assertSame('Achats de matières premières B', $normalByCode['61212']['label_fr']);
        self::assertSame('VNA des immobilisations incorporelles cédées', $normalByCode['6512']['label_fr']);
        self::assertSame('613/614', $normalByCode['6137']['parent_code']);
        self::assertSame('613/614', $normalByCode['6131']['parent_code']);
        self::assertSame('613/614', $normalByCode['6141']['parent_code']);
        self::assertSame('Taxes locales', $normalByCode['61515']['label_fr']);
        self::assertSame('6161', $normalByCode['61515']['parent_code']);
        self::assertNotContains('61615', array_keys($normalByCode), '61615 is a CGNC crosswalk, not a PCSC source account.');

        self::assertSame('Rémunération du Directeur', $simplifiedByCode['6177']['label_fr']);
        self::assertArrayHasKey('6183', $simplifiedByCode);
        self::assertArrayHasKey('6187', $simplifiedByCode);
        self::assertSame('613/614', $simplifiedByCode['6137']['parent_code']);
        self::assertSame('613/614', $simplifiedByCode['6141']['parent_code']);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(194, array_diff($normalCodes, $simplifiedCodes));
        self::assertCount(15, array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }

        self::assertEqualsCanonicalizing(['6111', '6114', '6125'], $labelDifferences);
        self::assertSame([], $parentDifferences, 'Normal and simplified models both retain the printed 613/614 parent grouping.');
    }

    public function test_class_1_normal_legacy_candidate_is_superseded_and_pending_list_is_empty(): void
    {
        $catalogue = $this->rows('docs/domains/accounting/data/pcsc_class_1_normal_title_v.csv');
        $byCode = [];
        foreach ($catalogue as $row) {
            $byCode[$row['code']] = $row;
        }

        self::assertCount(75, $catalogue);
        self::assertSame("primes d'apport", $byCode['1123']['label_fr']);
        self::assertSame('Réserves statutaires ou contractuelles', $byCode['1151']['label_fr']);

        $pending = $this->rows('docs/domains/accounting/audits/PCSC_EXPLICIT_UNVALIDATED_ROWS.csv');
        self::assertSame([], $pending);

        $legacy = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_1.csv');
        self::assertCount(19, $legacy);
        self::assertSame(
            ['SUPERSEDED_NOT_AUTHORITATIVE'],
            array_values(array_unique(array_column($legacy, 'validation_status'))),
        );
    }

    public function test_number_preservation_register_matches_all_titre_iv_source_catalogues_without_header_rows(): void
    {
        $register = $this->rows('docs/domains/accounting/data/pcsc_number_preservation_register.csv');

        self::assertCount(1254, $register);
        self::assertSame([], array_filter($register, static fn (array $row): bool => $row['code_literal'] === 'code'));

        $catalogues = [
            ['normal', '1', 'pcsc_class_1_normal_title_v.csv'],
            ['simplified', '1', 'pcsc_class_1_simplified_title_iv.csv'],
            ['normal', '2', 'pcsc_candidate_class_2.csv'],
            ['simplified', '2', 'pcsc_class_2_simplified_title_iv.csv'],
            ['normal', '3', 'pcsc_candidate_class_3.csv'],
            ['simplified', '3', 'pcsc_class_3_simplified_title_iv.csv'],
            ['normal', '4', 'pcsc_candidate_class_4.csv'],
            ['simplified', '4', 'pcsc_class_4_simplified_title_iv.csv'],
            ['normal', '5', 'pcsc_candidate_class_5.csv'],
            ['simplified', '5', 'pcsc_class_5_simplified_title_iv.csv'],
            ['normal', '6', 'pcsc_candidate_class_6.csv'],
            ['simplified', '6', 'pcsc_class_6_simplified_title_iv.csv'],
            ['normal', '7', 'pcsc_candidate_class_7.csv'],
            ['simplified', '7', 'pcsc_class_7_simplified_title_iv.csv'],
            ['normal', '8', 'pcsc_candidate_class_8.csv'],
            ['simplified', '8', 'pcsc_class_8_simplified_title_iv.csv'],
        ];

        foreach ($catalogues as [$model, $classCode, $file]) {
            $sourceRows = $this->rows('docs/domains/accounting/data/'.$file);
            $occurrences = array_values(array_filter(
                $register,
                static fn (array $row): bool => $row['model'] === $model
                    && $row['class_code'] === $classCode
                    && $row['source_file'] === $file,
            ));

            self::assertCount(count($sourceRows), $occurrences, $model.'/'.$classCode.' occurrence count must match '.$file);

            $expected = array_map(static fn (array $row): array => [
                $row['code'], $row['label_fr'], $row['parent_code'], $row['hierarchy_level'],
                $row['account_kind'], $row['source_printed_page'], $row['validation_status'],
            ], $sourceRows);
            $actual = array_map(static fn (array $row): array => [
                $row['code_literal'], $row['label_literal'], $row['parent_literal'], $row['level_literal'],
                $row['kind_literal'], $row['page_literal'], $row['source_status'],
            ], $occurrences);
            sort($expected);
            sort($actual);

            self::assertSame($expected, $actual, $model.'/'.$classCode.' occurrence register must mirror '.$file);
        }
    }

    public function test_class_6_title_v_operating_rules_are_visually_verified_but_require_accountant_approval(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classSixRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R6-'),
        ));

        self::assertCount(14, $classSixRules);
        foreach ($classSixRules as $rule) {
            self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rule['validation_status']);
            self::assertStringNotContainsString('283', $rule['title_v_printed_pages']);
        }

        $nonCurrentRule = array_values(array_filter(
            $classSixRules,
            static fn (array $rule): bool => $rule['rule_id'] === 'R6-13',
        ))[0];

        self::assertStringContainsString('dédits', $nonCurrentRule['operating_rule']);
        self::assertStringContainsString('lots', $nonCurrentRule['operating_rule']);
    }

    public function test_class_6_and_class_7_anomaly_register_has_well_formed_closed_records(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv');
        $byId = array_column($rows, null, 'anomaly_id');

        self::assertSame('CLOSED_SOURCE_GROUP_PARENT_RESTORED', $byId['PCSC-A15']['status']);
        self::assertSame('CLOSED_TRANSCRIPTION_LITERAL_CORRECTIONS', $byId['PCSC-A24']['status']);
        self::assertSame('CLOSED_USER_ARBITRATION_GROUPING_2026-12-22', $byId['PCSC-A25']['status']);
        self::assertSame('CLOSED_TRANSCRIPTION_LITERAL_CORRECTIONS', $byId['PCSC-A26']['status']);
        self::assertSame('CLOSED_USER_ARBITRATION_DOCUMENTARY_ONLY_2026-12-22', $byId['PCSC-A27']['status']);
    }

    public function test_class_5_treasury_accounts_keep_5141_and_5146_distinct(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_5.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_5_simplified_title_iv.csv');

        self::assertCount(33, $normal);
        self::assertCount(24, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');
        self::assertSame('Banques (soldes débiteurs)', $normalByCode['5141']['label_fr']);
        self::assertSame('Chèques postaux', $normalByCode['5146']['label_fr']);
        self::assertArrayHasKey('5141', $simplifiedByCode);
        self::assertArrayHasKey('5146', $simplifiedByCode);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(9, array_diff($normalCodes, $simplifiedCodes));
        self::assertSame([], array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }
        self::assertCount(2, $labelDifferences);
        self::assertSame([], $parentDifferences);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_NO_SOURCE_ANOMALY', $anomalies['PCSC-A08']['status']);
    }

    public function test_class_5_title_v_rules_are_visually_collated(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classFiveRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R5-'),
        ));

        self::assertCount(6, $classFiveRules);
        foreach ($classFiveRules as $rule) {
            self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rule['validation_status']);
        }
    }

    public function test_class_4_normal_and_simplified_codes_preserve_4464_4465_and_447x_448x(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_4.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_4_simplified_title_iv.csv');

        self::assertCount(74, $normal);
        self::assertCount(34, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');
        self::assertSame('172', $normalByCode['4']['source_printed_page']);
        self::assertSame('201', $simplifiedByCode['4']['source_printed_page']);
        self::assertStringContainsString('opérations faites en commun', $normalByCode['4464']['label_fr']);
        self::assertStringContainsString('ristournes à payer', $normalByCode['4465']['label_fr']);

        self::assertArrayHasKey('4481', $normalByCode);
        self::assertArrayNotHasKey('4472', $normalByCode);
        self::assertArrayHasKey('4472', $simplifiedByCode);
        self::assertArrayHasKey('4475', $simplifiedByCode);
        self::assertArrayNotHasKey('4481', $simplifiedByCode);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(52, array_diff($normalCodes, $simplifiedCodes));
        self::assertCount(12, array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }
        self::assertCount(7, $labelDifferences);
        self::assertSame([], $parentDifferences);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_NO_SOURCE_ANOMALY', $anomalies['PCSC-A06']['status']);
        self::assertSame('CLOSED_MODEL_SPECIFIC_CODES_CONFIRMED', $anomalies['PCSC-A07']['status']);
    }

    public function test_class_4_title_v_rules_are_visually_collated_and_4461_legal_review_remains(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classFourRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R4-'),
        ));

        self::assertCount(14, $classFourRules);
        $rulesById = array_column($classFourRules, null, 'rule_id');
        self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rulesById['R4-05']['validation_status']);
        self::assertSame('VERIFIED_VISUALLY_BLOCKED_LEGAL_REVIEW', $rulesById['R4-11']['validation_status']);
        self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rulesById['R4-14']['validation_status']);
    }

    public function test_class_3_catalogues_preserve_348_source_heading_and_virtual_347_parent(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_3.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_3_simplified_title_iv.csv');

        self::assertCount(130, $normal);
        self::assertCount(53, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');
        self::assertSame('348', $simplifiedByCode['3471']['parent_code']);
        self::assertSame('348', $simplifiedByCode['3473']['parent_code']);
        self::assertSame('348', $simplifiedByCode['3478']['parent_code']);
        self::assertSame('348', $simplifiedByCode['348']['code']);
        self::assertSame('200', $simplifiedByCode['3471']['source_printed_page']);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(98, array_diff($normalCodes, $simplifiedCodes));
        self::assertCount(21, array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }
        self::assertCount(4, $labelDifferences);
        self::assertSame([], $parentDifferences);

        $mappings = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $virtualParent = array_values(array_filter(
            $mappings,
            static fn (array $row): bool => $row['model'] === 'simplified'
                && $row['class_code'] === '3'
                && $row['source_code'] === '347'
                && $row['mapping_type'] === 'mapping_virtual_parent',
        ));
        self::assertCount(1, $virtualParent);
        self::assertSame('348', $virtualParent[0]['source_parent_code']);
        self::assertSame('347', $virtualParent[0]['operational_code']);
        self::assertSame('34', $virtualParent[0]['operational_parent_code']);
        $childMapping = array_values(array_filter(
            $mappings,
            static fn (array $row): bool => $row['model'] === 'simplified'
                && $row['class_code'] === '3'
                && $row['source_code'] === '3471',
        ));
        self::assertCount(1, $childMapping);
        self::assertSame('347', $childMapping[0]['operational_parent_code']);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_USER_ARBITRATION_SYNTHESIS_GROUP_2026-12-22', $anomalies['PCSC-A13']['status']);
    }

    public function test_class_3_title_v_rules_are_visually_collated(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classThreeRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R3-'),
        ));

        self::assertCount(11, $classThreeRules);
        foreach ($classThreeRules as $rule) {
            self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rule['validation_status']);
        }
    }

    public function test_class_2_catalogues_preserve_blank_24813_source_and_operational_crosswalk(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_2.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_2_simplified_title_iv.csv');

        self::assertCount(154, $normal);
        self::assertCount(49, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');
        self::assertSame('', $normalByCode['24813']['label_fr']);
        self::assertSame('2481', $normalByCode['24813']['parent_code']);
        self::assertSame('163', $normalByCode['24813']['source_printed_page']);
        self::assertSame('VERIFIED_VISUALLY_TITLE_IV_NORMAL_PAGES_161_166', $normalByCode['24813']['validation_status']);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(128, array_diff($normalCodes, $simplifiedCodes));
        self::assertCount(23, array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }
        self::assertCount(9, $labelDifferences);
        self::assertSame([], $parentDifferences);

        $mappings = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $findMapping = static fn (string $code): array => array_values(array_filter(
            $mappings,
            static fn (array $row): bool => $row['model'] === 'normal'
                && $row['class_code'] === '2'
                && $row['source_code'] === $code,
        ));
        $mapping24813 = $findMapping('24813');
        self::assertCount(1, $mapping24813);
        self::assertSame('', $mapping24813[0]['source_label_fr']);
        self::assertStringContainsString('[Libellé restitué d\'après le CGNC — omis au BO n° 4888]', $mapping24813[0]['display_label_fr']);
        self::assertStringContainsString("Bons d'équipement", $mapping24813[0]['operational_label_fr']);

        $mapping2515 = $findMapping('2515');
        $mapping2518 = array_values(array_filter($mappings, static fn (array $row): bool => $row['model'] === 'normal_and_simplified' && $row['class_code'] === '2' && $row['source_code'] === '2518'));
        self::assertCount(1, $mapping2515);
        self::assertCount(1, $mapping2518);
        self::assertStringContainsString('hors participations coopératives classées 2511', $mapping2515[0]['operational_label_fr']);
        self::assertSame('2518 — référence à vérifier, non imputable', $mapping2518[0]['operational_label_fr']);
        self::assertStringContainsString('n\'apparaît pas dans les transcriptions Titre IV classe 2 actuelles', $mapping2518[0]['notes']);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_USER_ARBITRATION_WITH_EXTERNAL_DISPLAY_NOTE_2026-12-22', $anomalies['PCSC-A03']['status']);
        self::assertSame('OPEN_USER_SOURCE_DISCREPANCY_PENDING_VISUAL_RECOLLATION', $anomalies['PCSC-A29']['status']);
        $classTwo2518Mappings = array_values(array_filter($mappings, static fn (array $row): bool => $row['class_code'] === '2' && $row['source_code'] === '2518'));
        self::assertCount(1, $classTwo2518Mappings, 'Unverified 2518 must remain a single documentary reference, not an active mapping.');
        self::assertSame('normal_and_simplified', $classTwo2518Mappings[0]['model']);
        self::assertSame('', $classTwo2518Mappings[0]['operational_code']);
        self::assertSame('documentary_reference_pending_visual_source_check', $classTwo2518Mappings[0]['mapping_type']);
    }

    public function test_class_2_title_v_rules_are_visually_verified_with_legal_blockers_preserved(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classTwoRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R2-'),
        ));

        self::assertCount(26, $classTwoRules);
        $rulesById = array_column($classTwoRules, null, 'rule_id');
        self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rulesById['R2-01']['validation_status']);
        self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rulesById['R2-02']['validation_status']);
        self::assertSame('BLOCKED_LEGAL_REVIEW', $rulesById['R2-04']['validation_status']);
        self::assertSame('VERIFIED_VISUALLY_BLOCKED_LEGAL_REVIEW', $rulesById['R2-13']['validation_status']);
        self::assertSame('BLOCKED_LEGAL_REVIEW', $rulesById['R2-15']['validation_status']);
        self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rulesById['R2-26']['validation_status']);
    }

    public function test_class_1_source_pages_a01_and_duplicate_1169_arbitration_are_preserved(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_class_1_normal_title_v.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_1_simplified_title_iv.csv');

        self::assertCount(75, $normal);
        self::assertCount(34, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        self::assertArrayHasKey('1158', $normalByCode);
        self::assertArrayNotHasKey('1155', $normalByCode);
        self::assertSame('158', $normalByCode['1158']['source_printed_page']);
        self::assertSame(['158', '159', '160'], array_values(array_unique(array_column($normal, 'source_printed_page'))));

        $duplicates = array_values(array_filter(
            $simplified,
            static fn (array $row): bool => $row['code'] === '1169',
        ));
        self::assertCount(2, $duplicates);
        self::assertStringContainsString('Excédents', $duplicates[0]['label_fr']);
        self::assertStringContainsString('Déficits', $duplicates[1]['label_fr']);
        self::assertSame('SOURCE_CODE_DUPLICATE_PRESERVED_ARBITRATED', $duplicates[0]['validation_status']);
        self::assertSame('SOURCE_CODE_DUPLICATE_PRESERVED_ARBITRATED', $duplicates[1]['validation_status']);

        $occurrences = $this->rows('docs/domains/accounting/data/pcsc_number_preservation_register.csv');
        $occurrencesById = array_column($occurrences, null, 'source_occurrence_id');
        self::assertSame('1169', $occurrencesById['TIV-S-C01-0013']['code_literal']);
        self::assertSame('1169', $occurrencesById['TIV-S-C01-0015']['code_literal']);
        self::assertSame('DUP-SIMPLIFIED-C01-1169', $occurrencesById['TIV-S-C01-0013']['duplicate_group_id']);
        self::assertSame('DUP-SIMPLIFIED-C01-1169', $occurrencesById['TIV-S-C01-0015']['duplicate_group_id']);

        $mappings = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $deficitMapping = array_values(array_filter(
            $mappings,
            static fn (array $row): bool => $row['model'] === 'simplified'
                && $row['class_code'] === '1'
                && $row['source_code'] === '1169',
        ));
        self::assertCount(1, $deficitMapping);
        self::assertStringContainsString('Report à nouveau débiteur', $deficitMapping[0]['operational_label_fr']);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_USER_ARBITRATION_2026-12-22', $anomalies['PCSC-A01']['status']);
        self::assertSame('158;218', $anomalies['PCSC-A01']['source_printed_pages']);
        self::assertSame('218', $anomalies['PCSC-A01']['page_titre_v']);
        self::assertSame('CLOSED_USER_ARBITRATION_2026-12-22', $anomalies['PCSC-A02']['status']);
        self::assertSame('CLOSED_ALIAS_OF_A02', $anomalies['PCSC-A21']['status']);

        $reserve = $this->rows('docs/domains/accounting/data/pcsc_class_1_reserve_reconciliation.csv');
        self::assertSame('218', $reserve[0]['page_titre_v']);
        self::assertStringContainsString('prose', $reserve[0]['label_reference_titre_v']);
    }

    public function test_class_1_title_v_rules_are_visually_collated(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classOneRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R1-'),
        ));

        self::assertCount(9, $classOneRules);
        foreach ($classOneRules as $rule) {
            self::assertSame('VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL', $rule['validation_status']);
            self::assertStringNotContainsString('225', $rule['title_v_printed_pages']);
        }
    }

    public function test_class_7_catalogues_preserve_literal_normal_and_simplified_source_codes(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_7.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_7_simplified_title_iv.csv');

        self::assertCount(160, $normal);
        self::assertCount(51, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');

        self::assertArrayHasKey('71967', $normalByCode);
        self::assertSame('TCE. charges du personnel', $normalByCode['71967']['label_fr']);
        self::assertArrayNotHasKey('71977', $normalByCode);
        self::assertSame('7197', $normalByCode['71967']['parent_code']);
        self::assertSame('PC des immobilisations incorporelles', $normalByCode['7512']['label_fr']);
        self::assertSame("RAE de l'immobilisation en non valeurs", $normalByCode['75911']['label_fr']);
        self::assertSame("RNC sur provisions pour dépréciation de l'actif immobilisé", $normalByCode['75962']['label_fr']);

        self::assertArrayHasKey('7037', $simplifiedByCode);
        self::assertArrayNotHasKey('7307', $simplifiedByCode);
        self::assertSame('730', $simplifiedByCode['7037']['parent_code']);
        self::assertSame('Produits financiers divers', $simplifiedByCode['7037']['label_fr']);
        self::assertSame('SOURCE_CODE_VISUALLY_CONFIRMED_ANOMALY_PARENT_PREFIX_MISMATCH', $simplifiedByCode['7037']['validation_status']);

        $normalCodes = array_keys($normalByCode);
        $simplifiedCodes = array_keys($simplifiedByCode);
        self::assertCount(125, array_diff($normalCodes, $simplifiedCodes));
        self::assertCount(16, array_diff($simplifiedCodes, $normalCodes));

        $sharedCodes = array_intersect($normalCodes, $simplifiedCodes);
        $labelDifferences = [];
        $parentDifferences = [];
        foreach ($sharedCodes as $code) {
            if ($normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr']) {
                $labelDifferences[] = $code;
            }
            if ($normalByCode[$code]['parent_code'] !== $simplifiedByCode[$code]['parent_code']) {
                $parentDifferences[] = $code;
            }
        }

        self::assertCount(12, $labelDifferences);
        self::assertSame([], $parentDifferences);
    }

    public function test_class_7_title_v_rules_and_source_variants_are_visually_verified(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classSevenRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R7-'),
        ));

        self::assertCount(15, $classSevenRules);
        foreach ($classSevenRules as $rule) {
            self::assertStringNotContainsString('294', $rule['title_v_printed_pages']);
            self::assertContains($rule['validation_status'], [
                'VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL',
                'USER_ARBITRATION_APPROVED_ESG_MAPPING',
                'USER_ARBITRATION_APPROVED_EXCLUDED_FROM_OFFICIAL_CATALOG',
                'USER_ARBITRATION_APPROVED_OPERATIONAL_MAPPING',
            ]);
        }

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_TRANSCRIPTION_LITERAL_CORRECTIONS', $anomalies['PCSC-A26']['status']);
        self::assertSame('CLOSED_USER_ARBITRATION_DOCUMENTARY_ONLY_2026-12-22', $anomalies['PCSC-A27']['status']);

        $mappings = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $pcMapping = array_values(array_filter(
            $mappings,
            static fn (array $row): bool => $row['model'] === 'normal'
                && $row['class_code'] === '7'
                && $row['source_code'] === '7512',
        ));
        self::assertCount(1, $pcMapping);
        self::assertSame('PC des immobilisations incorporelles', $pcMapping[0]['source_label_fr']);
        self::assertStringContainsString('Produits des cessions', $pcMapping[0]['operational_label_fr']);
    }

    public function test_class_8_normal_and_simplified_catalogues_keep_identical_codes_and_817_variant(): void
    {
        $normal = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_8.csv');
        $simplified = $this->rows('docs/domains/accounting/data/pcsc_class_8_simplified_title_iv.csv');

        self::assertCount(26, $normal);
        self::assertCount(26, $simplified);

        $normalByCode = array_column($normal, null, 'code');
        $simplifiedByCode = array_column($simplified, null, 'code');
        self::assertEqualsCanonicalizing(array_keys($normalByCode), array_keys($simplifiedByCode));

        foreach (array_keys($normalByCode) as $code) {
            self::assertSame($normalByCode[$code]['parent_code'], $simplifiedByCode[$code]['parent_code']);
        }

        $labelDifferences = array_values(array_filter(
            array_keys($normalByCode),
            static fn (string $code): bool => $normalByCode[$code]['label_fr'] !== $simplifiedByCode[$code]['label_fr'],
        ));
        self::assertSame([817], $labelDifferences);

        self::assertSame("EXCEDENT BRUT D'EXPLOITATION", $normalByCode['817']['label_fr']);
        self::assertSame("EXCEDENT BRUT D'EXPLOITATION OU INSUFFISANCE BRUTE D'EXPLOITATION", $simplifiedByCode['817']['label_fr']);
        self::assertArrayHasKey('8171', $normalByCode);
        self::assertArrayHasKey('8179', $normalByCode);
        self::assertArrayHasKey('8171', $simplifiedByCode);
        self::assertArrayHasKey('8179', $simplifiedByCode);
    }

    public function test_class_8_title_v_rules_preserve_optional_result_accounts_and_closing_order(): void
    {
        $rules = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $classEightRules = array_values(array_filter(
            $rules,
            static fn (array $row): bool => str_starts_with($row['rule_id'], 'R8-'),
        ));

        self::assertCount(10, $classEightRules);
        foreach ($classEightRules as $rule) {
            self::assertStringNotContainsString('297', $rule['title_v_printed_pages']);
            self::assertContains($rule['validation_status'], [
                'VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL',
                'USER_ARBITRATION_APPROVED_ESG_MAPPING',
            ]);
        }

        $rulesById = array_column($classEightRules, null, 'rule_id');
        self::assertStringContainsString('Ne jamais déduire 611 deux fois', $rulesById['R8-05']['operating_rule']);
        self::assertStringContainsString('715 est exclu', $rulesById['R8-06']['operating_rule']);
        self::assertStringContainsString('1191', $rulesById['R8-10']['operating_rule']);
        self::assertStringContainsString('1199', $rulesById['R8-10']['operating_rule']);
    }

    public function test_class_8_anomaly_a28_is_closed_and_no_normal_rows_remain_pending(): void
    {
        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        self::assertSame('CLOSED_TRANSCRIPTION_LITERAL_CORRECTIONS', $anomalies['PCSC-A28']['status']);

        $pending = $this->rows('docs/domains/accounting/audits/PCSC_EXPLICIT_UNVALIDATED_ROWS.csv');
        self::assertNotContains(
            'docs/domains/accounting/data/pcsc_candidate_class_8.csv',
            array_column($pending, 'source_file'),
        );
    }

    public function test_normal_model_contains_operating_subsidy_accounts_7161_and_7168(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_candidate_class_7.csv');
        $codes = array_column($rows, 'code');

        self::assertContains('7161', $codes);
        self::assertContains('7168', $codes);
    }

    public function test_simplified_7108_is_presentation_aggregation_only_and_not_postable(): void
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
        self::assertContains('716', $codes);
        self::assertContains('718', $codes);
        self::assertNotContains('7108', $codes, '7108 is a reporting aggregation, not a replacement for the source posts.');
        self::assertCount(1, $mapping);
        self::assertSame('7108', $mapping[0]['operational_code']);
        self::assertSame('presentation_aggregation_only_not_postable', $mapping[0]['mapping_type']);
        self::assertSame('USER_ARBITRATION_APPROVED_2026-12-17', $mapping[0]['source_status']);
        self::assertSame('', $mapping[0]['source_printed_page']);
        self::assertStringContainsString('716 + 718', $mapping[0]['operational_label_fr']);
        self::assertStringContainsString('non postable', strtolower($mapping[0]['operational_label_fr']));
    }

    public function test_7106_is_not_referenced_by_the_operating_rules(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_account_operating_rules.csv');
        $ruleText = implode("\n", array_map(
            static fn (array $row): string => implode(' ', $row),
            $rows
        ));

        self::assertStringNotContainsString('7106', $ruleText);
        self::assertStringContainsString('718', $ruleText);
        self::assertStringNotContainsString('7106', $ruleText);
    }

    public function test_approved_operational_mappings_preserve_distinct_accounts_and_exclusions(): void
    {
        $rows = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $find = static function (string $model, string $sourceCode) use ($rows): array {
            foreach ($rows as $row) {
                if ($row['model'] === $model && $row['source_code'] === $sourceCode) {
                    return $row;
                }
            }

            throw new RuntimeException('Missing operational mapping '.$model.'/'.$sourceCode);
        };

        self::assertSame('7307', $find('simplified', '7037')['operational_code']);
        self::assertSame('730', $find('simplified', '7037')['operational_parent_code']);
        self::assertSame('', $find('normal_and_simplified', '7123')['operational_code']);
        self::assertSame('7577', $find('normal', '7551')['operational_code']);
        self::assertSame('7578', $find('normal', '7578')['operational_code']);
        self::assertSame('7507', $find('simplified', '7507')['operational_code']);
        self::assertStringContainsString('hors participations coopératives classées 2511', $find('normal', '2515')['operational_label_fr']);
        self::assertSame('', $find('normal_and_simplified', '2518')['operational_code']);
    }

    public function test_715_is_not_part_of_the_operational_ebe_ibe_formula(): void
    {
        $calculator = new PcscEsgCalculator;
        $normal = $calculator->calculateEbeIbe('normal', '100.00', [
            '7161' => '10.00',
            '7151' => '900.00',
        ]);
        $simplified = $calculator->calculateEbeIbe('simplified', '100.00', [
            '7161' => '10.00',
            '7181' => '900.00',
            '7151' => '900.00',
        ]);

        self::assertSame('110.00', $normal['ebe_ibe']);
        self::assertSame('110.00', $simplified['ebe_ibe']);
    }

    public function test_user_arbitrated_pcsc_anomalies_are_kept_separate_from_source_transcription(): void
    {
        $mappings = $this->rows('docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv');
        $byKey = [];
        foreach ($mappings as $mapping) {
            $byKey[$mapping['model'].'|'.$mapping['class_code'].'|'.$mapping['source_code']] = $mapping;
        }

        self::assertSame('1158', $byKey['normal|1|1158']['operational_code']);
        self::assertSame('approved_official_title_iv_postable_account', $byKey['normal|1|1158']['mapping_type']);
        self::assertSame('', $byKey['normal_and_simplified|1|1155']['operational_code']);
        self::assertSame('documentary_reference_not_postable', $byKey['normal_and_simplified|1|1155']['mapping_type']);

        self::assertSame('1169', $byKey['simplified|1|1169']['operational_code']);
        self::assertStringContainsString('Report à nouveau débiteur', $byKey['simplified|1|1169']['operational_label_fr']);

        self::assertSame('', $byKey['normal|2|24813']['source_label_fr']);
        self::assertStringContainsString('omis au BO', $byKey['normal|2|24813']['display_label_fr']);
        self::assertSame('347', $byKey['simplified|3|347']['operational_code']);
        self::assertSame('34', $byKey['simplified|3|347']['operational_parent_code']);
        self::assertSame('mapping_virtual_parent', $byKey['simplified|3|347']['mapping_type']);
        self::assertSame('', $byKey['simplified|3|347']['poste_synthese_bilan']);
        foreach (['3471', '3473', '3475', '34751', '34753', '34754', '34755', '34756', '3478'] as $code) {
            self::assertSame('348', $byKey['simplified|3|'.$code]['poste_synthese_bilan'], $code.' must aggregate to balance-sheet item 348');
        }

        self::assertStringContainsString('coopératives', $byKey['normal|2|2511']['operational_label_fr']);
        self::assertSame('Autres titres de participation', $byKey['normal|2|2515']['operational_label_fr']);
        self::assertSame('USER_ARBITRATION_SOURCE_RECHECK_2026-12-22', $byKey['normal|2|2515']['source_status']);
        self::assertSame('', $byKey['normal_and_simplified|2|2518']['operational_code']);
        self::assertSame('documentary_reference_pending_visual_source_check', $byKey['normal_and_simplified|2|2518']['mapping_type']);
        self::assertSame('USER_ARBITRATION_SOURCE_DISCREPANCY_2026-12-22', $byKey['normal_and_simplified|2|2518']['source_status']);

        self::assertSame('61515', $byKey['normal|6|61515']['source_code']);
        self::assertSame('61515', $byKey['normal|6|61515']['operational_code']);
        self::assertSame('approved_source_account_with_external_crosswalk', $byKey['normal|6|61515']['mapping_type']);
        self::assertStringContainsString('CGNC 61615', $byKey['normal|6|61515']['display_label_fr']);
        self::assertSame('non_postable_source_group', $byKey['normal_and_simplified|6|613/614']['mapping_type']);

        self::assertSame('7307', $byKey['simplified|7|7037']['operational_code']);
        self::assertStringContainsString('alias de recherche source 7037', $byKey['simplified|7|7037']['display_label_fr']);
        self::assertSame('7577', $byKey['normal|7|7551']['operational_code']);
        self::assertSame('7123 — référence documentaire uniquement, non chargée', $byKey['normal_and_simplified|7|7123']['display_label_fr']);

        $anomalies = array_column(
            $this->rows('docs/domains/accounting/data/pcsc_anomaly_register.csv'),
            null,
            'anomaly_id',
        );
        foreach (['PCSC-A01', 'PCSC-A02', 'PCSC-A03', 'PCSC-A13', 'PCSC-A22', 'PCSC-A25', 'PCSC-A27'] as $id) {
            self::assertStringStartsWith('CLOSED_USER_ARBITRATION', $anomalies[$id]['status'], $id);
        }
        self::assertSame('OPEN_USER_SOURCE_DISCREPANCY_PENDING_VISUAL_RECOLLATION', $anomalies['PCSC-A29']['status']);
        self::assertStringContainsString('poste_synthese=\'348\'', $anomalies['PCSC-A13']['operational_treatment']);
        self::assertStringContainsString('utiliser 7577', $anomalies['PCSC-A27']['operational_treatment']);
    }
}
