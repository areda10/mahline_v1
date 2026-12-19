# Audit de collation — classe 6 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : PDF de travail complet transmis dans la conversation, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Pages imprimées : 177 à 184 (pages numériques 169 à 176 du PDF)
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_6.csv`
- Lignes de nomenclature : 255
- État : **TITRE IV NORMAL + TITRE IV SIMPLIFIÉ + TITRE V ET RAPPROCHEMENT COLLATIONNÉS — TESTS TECHNIQUES ET APPROBATION COMPTABLE EN ATTENTE**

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

## 3. Contrôles et corrections de transcription

- La page imprimée 178 confirme le code 61296 — RRR obtenus sur achats de travaux, études et prestations de services.
- La page imprimée 180 montre littéralement `61515 — Taxes locales` sous `6161`. Le CSV source conserve désormais `61515`. Le CGNC donne `61615 — Taxes locales` : ce code est enregistré uniquement comme rapprochement opérationnel externe, sans réécrire le code PCSC.
- Le groupe `613/614` est imprimé explicitement comme regroupement commun à la page 178. Les lignes 6131–6137 et 6141–6149 sont ses subdivisions ; leurs comptes divisionnaires restent rattachés à leur compte parent. L'ancienne correction A15 qui rattachait directement 6137 et 6141–6149 à 61 était erronée : elle a été rectifiée après réinspection haute résolution des pages 178–180.
- Les abréviations du scan (DEA, DEP, DE, DAE, DNC) sont désormais conservées littéralement dans les libellés source des comptes divisionnaires ; les développements sont séparés dans `pcsc_reconciliation_operational_mappings.csv`.

## 4. Limites

Le Titre V de la classe 6 a été collationné visuellement sur les pages imprimées 268–282 ; les règles R6-01 à R6-14 sont tracées dans pcsc_account_operating_rules.csv. Le modèle simplifié a été relevé séparément (76 lignes, pages 204–206) et le rapprochement fonctionnel normal/simplifié est documenté dans PCSC_RECONCILIATION_NORMAL_SIMPLIFIED_CLASSES_1_8.md. Les variantes 6137/6143 sont préservées sous A25. Les règles demeurent soumises à approbation comptable indépendante.

## 5. Verdict intermédiaire

**Périmètre documentaire classe 6 : complet.** Les 255 lignes du modèle normal, les 76 lignes du modèle simplifié, les 14 règles de fonctionnement du Titre V et le rapprochement intermodèles sont collationnés. La clôture technique reste conditionnée aux tests automatisés, à la vérification du catalogue importé et à l'approbation d'un professionnel comptable. Aucun chart ne doit être publié avant ces étapes.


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

Le contrôle visuel des pages imprimées 181 à 184 a confirmé que plusieurs libellés divisionnaires utilisent les abréviations `DEA`, `DEP`, `DE`, `DAE` et `DNC`. Les développements antérieurs dans le CSV étaient utiles comme explications, mais violaient la règle de transcription littérale. Les 33 libellés concernés ont été restaurés dans `pcsc_candidate_class_6.csv`; les développements restent disponibles séparément dans `pcsc_reconciliation_operational_mappings.csv`. Les 33 lignes sont désormais collationnées visuellement et retirées du registre des lignes non vérifiées ; les développements restent séparés dans les mappings opérationnels.


## 8. Anomalie A24 — corrections de transcription littérale après collation complète

La collation des pages imprimées 177 à 184 a identifié des développements ou normalisations non présents dans la source. Les corrections suivantes sont appliquées à la transcription :
- 61211, 61212, 61221 et 61222 : retrait de « groupe » et des parenthèses ; les libellés source se terminent par A ou B.
- 61251 et 61341 : restauration des points de suspension imprimés.
- 6137 : retrait de la virgule non imprimée entre « brevets » et « marques ».
- 6512, 6513, 6514 et 6518 : restauration de l'abréviation source VNA (avec le point imprimé sur 6518) ; développements conservés uniquement dans les mappings opérationnels.
- 6584 : conservation de l'espacement imprimé dans « ( non courants) ».
- 65942 : conservation de la graphie imprimée « plus - values ».

Les corrections sont des rectifications de la transcription MAHLINE, pas des modifications du PCSC. Les libellés développés ne remplacent jamais les libellés bruts.


## 9. Graphie littérale des intitulés en capitales

La comparaison des titres de rubriques et postes sur les pages 177, 180, 182, 183 et 184 a conduit à retirer des accents ajoutés lors de la normalisation typographique : notamment MATIERES, FINANCIERES, IMPOTS, INTERETS, CEDEES et ACCORDEES. La transcription suit la graphie visible du scan, même lorsque les capitales sont dépourvues d'accents. La même règle est appliquée au modèle simplifié (pages 204–206), y compris à « Etudes » et au libellé de 6137 sans virgule.
