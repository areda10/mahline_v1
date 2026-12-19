# Audit de collation — classe 6 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : scan PCSC transmis dans la conversation, images des pages du Titre IV
- Pages imprimées : 178 à 185 (pages numériques 169 à 176 du PDF)
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_6.csv`
- Lignes de nomenclature : 255
- État : **TRANSCRIPTION DU TITRE IV RECONSTRUITE — TITRE V ET MODÈLE SIMPLIFIÉ À COLlationner**

## 1. Familles relevées

- 61 — Charges d'exploitation : achats revendus, achats consommés, autres charges externes, impôts et taxes, charges de personnel, autres charges d'exploitation et dotations d'exploitation.
- 63 — Charges financières : intérêts, pertes de change, autres charges financières et dotations financières.
- 65 — Charges non courantes : valeurs nettes comptables des immobilisations cédées, subventions accordées, autres charges non courantes et dotations non courantes.
- 67 — Impôts sur les résultats.

Les comptes divisionnaires visibles dans le scan ont été conservés, notamment les subdivisions des achats, frais externes, personnel, amortissements et provisions.

## 2. Contrôles structurels automatisés

- Colonnes attendues : 11.
- Codes dupliqués : aucun.
- Parents absents : aucun.
- Lignes avec nombre de colonnes incorrect : 0.

## 3. Points à vérifier sur l'image avant validation

- Le scan/OCR présente une ambiguïté sur une subdivision des RRR du compte 6129 (lecture possible 61296) ; le CSV la transcrit 61296.
- La page imprimée 180 montre littéralement `61515 — Taxes locales` sous `6161`. Le CSV source conserve désormais `61515`. Le CGNC donne `61615 — Taxes locales` : ce code est enregistré uniquement comme rapprochement opérationnel externe, sans réécrire le code PCSC.
- Le groupe de comptes « 613/614 » est transcrit comme rubrique de regroupement commune, avec les subdivisions 6131 à 6137 et 6141 à 6149. Vérifier que le format d'import du référentiel accepte ce code composé ou le représenter comme regroupement non imputable.
- Les abréviations du scan (DEA, DEP, DE, DAE, DNC) sont désormais conservées littéralement dans les libellés source des comptes divisionnaires ; les développements sont séparés dans `pcsc_reconciliation_operational_mappings.csv`.

## 4. Limites

Ce travail reconstitue le Titre IV, pas le fonctionnement comptable. Il ne définit pas les règles de débit/crédit, les méthodes de valorisation des stocks, les calculs d'amortissement/provisions, la TVA, ni les schémas de clôture. Ces éléments doivent être tirés du Titre V et des textes réglementaires pertinents, sans extrapolation.

Le modèle simplifié doit être relevé dans sa propre table, avec ses propres codes et comptes de regroupement. Il ne doit pas être obtenu en tronquant les codes normaux.

## 5. Verdict

**Classe 6 : Titre IV reconstruit, mais classe NON VALIDÉE.** Il reste à collationner le Titre V, le modèle simplifié, les correspondances et les contrôles indépendants. Aucun seeder, migration ou moteur d'écriture ne doit être activé sur cette seule transcription.


## 6. Anomalie A22 — code imprimé 61515 / rapprochement CGNC 61615

La page imprimée 180 (PDF numérique 172) a été inspectée en haute résolution. Elle affiche `6161 — Impôts et taxes directs`, puis `61611`, `61612` et littéralement `61515 — Taxes locales`. Le code de la ligne est bien `61515`, et non `61615`.

Le CGNC consulté présente `61615 — Taxes locales` sous `6161`. Le Titre V du PCSC, page imprimée 269, mentionne le poste `616` sans détailler cette subdivision. La solution MAHLINE est donc :
- transcription PCSC : `61515` inchangé ;
- parent hiérarchique source : `6161`, selon l'indentation ;
- rapprochement CGNC / code opérationnel : `61615` ;
- libellé d'affichage : `[Code PCSC imprimé 61515] Taxes locales (rapprochement CGNC 61615)` ;
- statut : clôture sous réserve documentaire, car le rapprochement externe ne prouve pas un erratum officiel du PCSC.

Le mapping est conservé dans `data/pcsc_reconciliation_operational_mappings.csv` et l'anomalie A22 dans `data/pcsc_anomaly_register.csv`.


## 7. Anomalie A23 — abréviations source restaurées

Le contrôle visuel des pages imprimées 181 à 184 a confirmé que plusieurs libellés divisionnaires utilisent les abréviations `DEA`, `DEP`, `DE`, `DAE` et `DNC`. Les développements antérieurs dans le CSV étaient utiles comme explications, mais violaient la règle de transcription littérale. Les 33 libellés concernés ont été restaurés dans `pcsc_candidate_class_6.csv`; les développements restent disponibles séparément dans `pcsc_reconciliation_operational_mappings.csv`. Les lignes restent dans le fichier de contrôle individuel jusqu'à l'achèvement de la revue complète de classe 6.
