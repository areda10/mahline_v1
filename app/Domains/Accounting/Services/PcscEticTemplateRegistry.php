<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use InvalidArgumentException;

/**
 * Immutable catalogue of ETIC forms transcribed from PCSC Title II.
 *
 * This registry describes the official form structure only. It does not
 * populate disclosures, infer accounting values, or certify applicability.
 */
final class PcscEticTemplateRegistry
{
    /**
     * @var list<array{code:string,section:string,title:string,normal_equivalent:?string}>
     */
    private const NORMAL = [
        ['code' => 'A1', 'section' => 'A', 'title' => 'État des principales méthodes d’évaluation spécifiques à la coopérative', 'normal_equivalent' => null],
        ['code' => 'A2', 'section' => 'A', 'title' => 'État des dérogations', 'normal_equivalent' => null],
        ['code' => 'A3', 'section' => 'A', 'title' => 'État des changements de méthodes', 'normal_equivalent' => null],
        ['code' => 'B1', 'section' => 'B', 'title' => 'Détail des non-valeurs', 'normal_equivalent' => null],
        ['code' => 'B2', 'section' => 'B', 'title' => 'Tableau des immobilisations autres que financières', 'normal_equivalent' => null],
        ['code' => 'B2.Bis', 'section' => 'B', 'title' => 'Tableau des amortissements', 'normal_equivalent' => null],
        ['code' => 'B3', 'section' => 'B', 'title' => 'Tableau des plus ou moins-values sur cessions ou retraits d’immobilisations', 'normal_equivalent' => null],
        ['code' => 'B4', 'section' => 'B', 'title' => 'Tableau des titres de participation', 'normal_equivalent' => null],
        ['code' => 'B5', 'section' => 'B', 'title' => 'Tableau des provisions', 'normal_equivalent' => null],
        ['code' => 'B6', 'section' => 'B', 'title' => 'Tableau des créances', 'normal_equivalent' => null],
        ['code' => 'B7', 'section' => 'B', 'title' => 'Tableau des dettes', 'normal_equivalent' => null],
        ['code' => 'B8', 'section' => 'B', 'title' => 'Tableau des sûretés réelles données ou reçues', 'normal_equivalent' => null],
        ['code' => 'B9', 'section' => 'B', 'title' => 'Engagements financiers reçus ou donnés hors opérations de crédit-bail', 'normal_equivalent' => null],
        ['code' => 'B10', 'section' => 'B', 'title' => 'Tableau des biens en crédit-bail', 'normal_equivalent' => null],
        ['code' => 'B11', 'section' => 'B', 'title' => 'Détail des postes du CPC', 'normal_equivalent' => null],
        ['code' => 'B12', 'section' => 'B', 'title' => 'Ventilation des opérations en opérations exonérées et en opérations soumises à l’impôt sur les résultats', 'normal_equivalent' => null],
        ['code' => 'B12.Bis', 'section' => 'B', 'title' => 'Passage du résultat net comptable au résultat net fiscal', 'normal_equivalent' => null],
        ['code' => 'B13', 'section' => 'B', 'title' => 'Détermination du résultat courant après impôts', 'normal_equivalent' => null],
        ['code' => 'B14', 'section' => 'B', 'title' => 'Détail de la taxe sur la valeur ajoutée', 'normal_equivalent' => null],
        ['code' => 'C1', 'section' => 'C', 'title' => 'État de répartition du capital de la coopérative', 'normal_equivalent' => null],
        ['code' => 'C2', 'section' => 'C', 'title' => 'Tableau d’affectation des résultats de gestion intervenue au cours de l’exercice', 'normal_equivalent' => null],
        ['code' => 'C3', 'section' => 'C', 'title' => 'Résultats et autres éléments caractéristiques de la coopérative au cours des trois derniers exercices', 'normal_equivalent' => null],
        ['code' => 'C4', 'section' => 'C', 'title' => 'Tableau des opérations en devises comptabilisées pendant l’exercice', 'normal_equivalent' => null],
        ['code' => 'C5', 'section' => 'C', 'title' => 'Datation et événements postérieurs', 'normal_equivalent' => null],
    ];

    /**
     * @var list<array{code:string,section:string,title:string,normal_equivalent:?string}>
     */
    private const SIMPLIFIED = [
        ['code' => 'S1', 'section' => 'S', 'title' => 'Tableau des immobilisations', 'normal_equivalent' => 'B2'],
        ['code' => 'S1.Bis', 'section' => 'S', 'title' => 'Tableau des amortissements', 'normal_equivalent' => 'B2.Bis'],
        ['code' => 'S2', 'section' => 'S', 'title' => 'Tableau des plus ou moins-values sur cessions ou retraits d’immobilisations', 'normal_equivalent' => 'B3'],
        ['code' => 'S3', 'section' => 'S', 'title' => 'Tableau des provisions', 'normal_equivalent' => 'B5'],
        ['code' => 'S4', 'section' => 'S', 'title' => 'Tableau des créances', 'normal_equivalent' => 'B6'],
        ['code' => 'S5', 'section' => 'S', 'title' => 'Tableau des dettes', 'normal_equivalent' => 'B7'],
        ['code' => 'S6', 'section' => 'S', 'title' => 'Tableau des sûretés réelles données ou reçues', 'normal_equivalent' => 'B8'],
        ['code' => 'S7', 'section' => 'S', 'title' => 'Détail du poste du CPC', 'normal_equivalent' => 'B11'],
        ['code' => 'S8', 'section' => 'S', 'title' => 'Détail de la taxe sur la valeur ajoutée', 'normal_equivalent' => 'B14'],
        ['code' => 'S9', 'section' => 'S', 'title' => 'État de répartition du capital', 'normal_equivalent' => 'C1'],
        ['code' => 'S10', 'section' => 'S', 'title' => 'Tableau d’affectation des résultats intervenue au cours de l’exercice', 'normal_equivalent' => 'C2'],
    ];

    /**
     * @return list<array{code:string,section:string,title:string,normal_equivalent:?string}>
     */
    public function forModel(string $model): array
    {
        return match ($model) {
            'normal' => self::NORMAL,
            'simplified' => self::SIMPLIFIED,
            default => throw new InvalidArgumentException('Unsupported PCSC ETIC model.'),
        };
    }
}
