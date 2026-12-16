# Audit de transcription candidate — classes 3 à 7 du PCSC

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Date : 16 décembre 2026
- Statut : **candidats partiels — non validés réglementairement**
- Modèle visé : normal, à confirmer sur l'annexe officielle

## 1. Sources et méthode

Les comptes détaillés ci-dessous ont été structurés à partir des éléments communiqués par l'utilisateur. Ils sont enregistrés comme candidats et non comme transcription certifiée. Une copie secondaire du PCSC de 297 pages sert de support de comparaison, mais ne remplace pas l'annexe officielle.

L'arrêté n° 441-01 impose l'application du document annexé intitulé PCSC. L'extrait officiel accessible confirme l'obligation, mais ne fournit pas à lui seul l'annexe complète exploitable pour la collation ligne par ligne.

Sources :
- Arrêté ODCO n° 441-01 : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- Bulletin officiel n° 4888 : https://www.sgg.gov.ma/BO/bo_fr/2001/bo_4888_fr.pdf#page=37
- Copie secondaire de travail : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf
- Structure du modèle simplifié : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf#page=148

## 2. Fichiers intégrés

| Classe | Fichier | Lignes candidates (classe incluse) |
|---|---|---:|
| 3 | `data/pcsc_candidate_class_3.csv` | 15 |
| 4 | `data/pcsc_candidate_class_4.csv` | 12 |
| 5 | `data/pcsc_candidate_class_5.csv` | 9 |
| 6 | `data/pcsc_candidate_class_6.csv` | 8 |
| 7 | `data/pcsc_candidate_class_7.csv` | 6 |

Chaque ligne porte le statut `NON_VALIDE_A_COLLATIONNER`, le type de source `user_input_secondary_copy_candidate` et une note lorsqu'un point exige un contrôle. Les subdivisions adhérents/non-adhérents sont indiquées comme dimensions de ventilation à confirmer ; elles ne sont pas artificiellement transformées en codes de comptes.

## 3. Résultats de comparaison et réserves

### Classe 3 — actif circulant hors trésorerie

Les comptes 3411, 3413, 3421, 3461, 3463 et 3467 sont intégrés comme candidats. Les stocks 311, 312 et 315 ont été enregistrés selon la proposition communiquée, mais les libellés et la structure exacte des comptes de stocks doivent être relus dans le modèle normal. La table générale du modèle simplifié présente une structure de stocks différente ; elle ne doit pas être utilisée pour compléter le modèle normal.

La mention de subdivisions spécifiques aux coopératives d'habitat (terrains à lotir, constructions en cours) reste une règle sectorielle à documenter : aucun code ni libellé additionnel n'a été inventé.

### Classe 4 — passif circulant hors trésorerie

Les comptes 4461, 4462, 4463, 4465 et 4468 apparaissent dans l'extrait de la copie secondaire avec des intitulés correspondant globalement aux indications communiquées. Le libellé 4465 est « Coopérateurs - Ristournes à payer ». Ce compte ne doit pas être assimilé à un dividende commercial : son traitement dépend du droit coopératif, des statuts, des comptes annuels et des décisions valablement prises.

Les comptes 4411 et 4421 et leurs ventilations adhérents/non-adhérents restent à collationner au niveau des sous-comptes exacts.

### Classe 5 — trésorerie

Les comptes 5141, 5161 et 5541 sont intégrés à titre candidat. Leur hiérarchie exacte et les éventuels comptes voisins de chèques, virements, régies, autres comptes financiers, découverts et provisions de trésorerie ne sont pas couverts par la liste communiquée. La classe 5 est donc très partielle.

### Classe 6 — charges

Les postes 611, 612, 613, 614, 617 et 618 sont intégrés. Les intitulés et ventilations par type de coopérateur doivent être confrontés au PCSC normal. La copie de travail fait apparaître dans les états CPC les postes 611, 612, 613/614, 617 et 618, avec des colonnes séparant coopérateurs, organismes coopératifs et autres. Cette présentation d'état ne prouve pas à elle seule que chaque ventilation est un sous-compte du grand livre.

### Classe 7 — produits

Les postes 711, 712, 716 et 718 sont intégrés comme candidats. Le compte 716 « Subventions d'exploitation » est courant dans le PCGE marocain, mais cette correspondance externe ne prouve pas à elle seule son libellé, ses subdivisions ni sa place exacte dans le PCSC. La nomenclature PCSC doit être vérifiée indépendamment. Les droits d'adhésion et cotisations annuelles sont conservés comme éléments à classer, sans créer de comptes supplémentaires.

## 4. Modèle normal et modèle simplifié

Le document de travail distingue deux modèles. La table générale du modèle simplifié présente des intitulés et regroupements différents, notamment pour les classes 3, 5, 6 et 7. Les CSV créés ici sont marqués « normal » uniquement comme hypothèse de travail correspondant à la demande ; ils ne doivent pas être utilisés pour le modèle simplifié.

Avant publication, il faut :
- transcrire séparément le modèle normal et le modèle simplifié ;
- identifier les comptes regroupés ou omis dans le modèle simplifié ;
- contrôler les seuils/critères d'accès au modèle simplifié dans les textes applicables ;
- éviter de copier les subdivisions du PCGE ou d'autres plans sectoriels dans le PCSC.

## 5. Contrôles structurels

Les fichiers ont été récupérés depuis GitHub et contrôlés : chacun contient 11 colonnes par ligne, les codes sont uniques dans chaque classe et aucun parent déclaré n'est manquant. Les résultats sont : classe 3 = 15 lignes, classe 4 = 12, classe 5 = 9, classe 6 = 8, classe 7 = 6. Ces contrôles structurels ne démontrent pas l'exhaustivité, la fidélité à l'annexe officielle, la cohérence complète des niveaux ni l'absence de toute anomalie sémantique.

## 6. Verdict

**NON VALIDÉ — TRANSCRIPTION CANDIDATE PARTIELLE.**

Les classes 3 à 7 ont des fichiers candidats partiels dans le dépôt, mais ne sont pas des nomenclatures exhaustives. Les classes 0 et 8 disposent maintenant de fichiers candidats; la classe 9 dispose d'un cadre analytique indicatif configurable. Les classes 0 à 8 restent à collationner et les classes 1 et 2 restent également non certifiées. Aucune activation en production, migration, seeder ou génération automatique d'écritures n'est autorisée à partir de ces données.

La validation finale nécessite l'annexe officielle complète, la collation page par page et la revue d'un professionnel comptable marocain.
