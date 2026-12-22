# Audit ciblé — Calculateur PCSC EBE/IBE et concordance des comptes sources

Date : 22 décembre 2026  
Branche : `feature/Marketplace`  
Fichiers audités :
- `app/Domains/Accounting/Services/PcscEsgCalculator.php`
- `docs/domains/accounting/data/pcsc_candidate_class_6.csv`
- `docs/domains/accounting/data/pcsc_class_6_simplified_title_iv.csv`
- `docs/domains/accounting/data/pcsc_candidate_class_7.csv`
- `docs/domains/accounting/data/pcsc_class_7_simplified_title_iv.csv`
- `docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv`

## Résultat de collation

### Subventions d'exploitation (classe 7)

**Modèle normal** — liste du calculateur vérifiée contre le catalogue source :
- 7161, compte principal
- 71612, 71613, 71618, subdivisions
- 7168, compte principal des exercices antérieurs

**Modèle simplifié** — liste du calculateur vérifiée contre le Titre IV simplifié :
- 7161, 7162, 7163, 7166, 7168

Les libellés et codes source sont conservés dans les CSV PCSC. Le calculateur n'invente pas de compte de saisie.

### Taxes et charges de personnel (classe 6)

**Normal :**
- Taxes : 6161, 61611, 61612, 61515, 6165, 6167, 61671, 61673, 61678, 6168
- Personnel : 6171 et subdivisions présentes, 6174 et subdivisions présentes, 6176 et subdivisions présentes, 6178

**Simplifié :**
- Taxes : 6161, 6165, 6167, 6168 (comptes principaux simplifiés)
- Personnel : 6171, 6174, 6176, 6177, 6178

La distinction 61715 normal / 6177 simplifié est préservée. Le code source normal 61515 « Taxes locales » est inclus seulement dans le modèle normal, conformément à sa présence sous 6161 dans la transcription. Le rapprochement CGNC 61615 reste exclu des comptes PCSC et du calcul.

## Agrégats et prévention du double comptage

- 718 (autres produits d'exploitation) est exclu de l'EBE/IBE et n'est pas traité comme subvention.
- 7108 est une agrégation de présentation 716 + 718, pas un compte Titre IV imputable. Il n'est pas inclus dans les préfixes de comptes retenus par le calculateur.
- 715 est exclu.
- Les comptes parent et descendants fournis simultanément sont rejetés pour prévenir le double comptage.
- Les codes non autorisés sous les préfixes ciblés sont rejetés; les préfixes servent au contrôle de portée, pas à autoriser arbitrairement un compte.
- Le calcul reste pur : aucune écriture comptable n'est créée ni postée.

## Verdict

**Collation des listes du calculateur EBE/IBE : cohérente avec les transcriptions source actuellement présentes au dépôt.** Aucun changement du calculateur n'est requis par cet audit ciblé.

Cela ne certifie pas les états PCSC réglementaires ni le référentiel global : le CPC, bilan, tableau de financement et ETIC exigent toujours des mappings explicites validés, la résolution des anomalies encore ouvertes et une revue indépendante par un professionnel.
