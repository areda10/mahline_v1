# Audit de collation — classe 4 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : scan PCSC transmis dans la conversation
- Titre IV : pages imprimées 173 à 175
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_4.csv`
- État : **TRANSCRIPTION DU TITRE IV RECONSTRUITE — TITRE V À COLlationner**

## 1. Résultat

Le CSV contient 74 lignes, classe et nœuds hiérarchiques compris.

- 44 — Dettes du passif circulant : fournisseurs, clients créditeurs, personnel, organismes sociaux, État, coopérateurs créditeurs, autres créanciers et régularisation passif.
- 45 — Autres provisions pour risques et charges.
- 47 — Écarts de conversion passif des éléments circulants.

Les comptes 46, 48 et 49 ne sont pas créés car ils ne figurent pas dans la nomenclature détaillée observée pour cette classe.

## 2. Pagination

| Page imprimée | Contenu |
|---:|---|
| 173 | 441 à 444 |
| 174 | 445 à 449 |
| 175 | 450 et 470 |

Les subdivisions des comptes 4411, 4452 et 4454 sont conservées.

## 3. Points métier à préserver

- Les dettes fournisseurs et les avances reçues des clients sont séparées.
- Les comptes du personnel (443) et organismes sociaux (444) ne doivent pas être fusionnés.
- Les comptes de l'État (445) distinguent taxes, impôts sur résultats, collectivités, ODCO et TVA.
- Les comptes des coopérateurs créditeurs (446) doivent rester distincts des autres créanciers.
- Les provisions (45) et écarts de conversion passif (47) ne sont pas des dettes commerciales ordinaires.

## 4. Limites

La transcription est fondée sur le scan fourni. Le Titre V doit encore être collationné pour les règles de fonctionnement, notamment les dettes coopérateurs, les provisions et les écarts de conversion. Le modèle simplifié reste séparé et doit être vérifié indépendamment.

## 5. Verdict

**Titre IV : transcription reconstruite sur les pages 173–175. Classe 4 : NON VALIDÉE avant Titre V, modèle simplifié et contrôles indépendants.** Aucun seeder, migration ni automatisme d'écriture n'est autorisé.
