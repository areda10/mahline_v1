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
- La ligne des taxes locales semble être lue 61615 ; le CSV retient 61615.
- Le groupe de comptes « 613/614 » est transcrit comme rubrique de regroupement commune, avec les subdivisions 6131 à 6137 et 6141 à 6149. Vérifier que le format d'import du référentiel accepte ce code composé ou le représenter comme regroupement non imputable.
- Les abréviations du scan (DEA, DEP, DAE, DNC) ont été développées dans les libellés. Comparer les libellés exacts de l'annexe avant certification.

## 4. Limites

Ce travail reconstitue le Titre IV, pas le fonctionnement comptable. Il ne définit pas les règles de débit/crédit, les méthodes de valorisation des stocks, les calculs d'amortissement/provisions, la TVA, ni les schémas de clôture. Ces éléments doivent être tirés du Titre V et des textes réglementaires pertinents, sans extrapolation.

Le modèle simplifié doit être relevé dans sa propre table, avec ses propres codes et comptes de regroupement. Il ne doit pas être obtenu en tronquant les codes normaux.

## 5. Verdict

**Classe 6 : Titre IV reconstruit, mais classe NON VALIDÉE.** Il reste à collationner le Titre V, le modèle simplifié, les correspondances et les contrôles indépendants. Aucun seeder, migration ou moteur d'écriture ne doit être activé sur cette seule transcription.
