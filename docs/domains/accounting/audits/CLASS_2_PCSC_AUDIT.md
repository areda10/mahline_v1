# Audit documentaire — Classe 2 PCSC (actif immobilisé)

**Projet :** MAHLINE — Accounting  
**Branche :** `feature/Marketplace`  
**Date de l'audit :** 16 décembre 2026  
**Fichier audité :** `docs/domains/accounting/data/pcsc_candidate_class_2.csv`  
**Statut :** transcription candidate contrôlée structurellement ; validation réglementaire finale en attente.

## 1. Sources et limites

### Source normative institutionnelle

L'ODCO publie l'arrêté n° 441-01 du 26 février 2001. Son article premier impose aux coopératives de tenir leur comptabilité conformément au document annexé à l'original de l'arrêté, dénommé « Plan comptable spécifique aux coopératives ».

Lien institutionnel :
https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf

La copie institutionnelle consultée confirme le texte de l'arrêté, mais l'extraction disponible ne donne pas l'annexe complète du PCSC.

### Copie de travail complète

La transcription candidate a été réalisée à partir d'une copie PDF complète de 297 pages hébergée sur un site tiers :
https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

Dans cette copie, le plan des comptes modèle normal situe la classe 2 aux pages imprimées 161 à 166. Cette copie est une source secondaire : elle ne permet pas de certifier seule l'exactitude réglementaire du catalogue.

## 2. Périmètre intégré

Le CSV contient **154 lignes de référentiel**, incluant :
- classe 2 et rubriques ;
- immobilisations en non-valeurs ;
- immobilisations incorporelles ;
- immobilisations corporelles ;
- immobilisations financières ;
- écarts de conversion actif ;
- amortissements ;
- provisions pour dépréciation.

Les lignes incluent le code, le libellé, le parent, le niveau, le type de compte, le modèle normal, la page imprimée, la source et le statut de validation.

Les comptes et subdivisions identifiés couvrent les pages imprimées 161 à 166 du document de travail.

## 3. Résultats de l'audit structurel

Contrôles effectués après mise à jour du CSV :

| Contrôle | Résultat |
|---|---:|
| Lignes de données | 154 |
| Nombre de codes distincts | 154 |
| Doublons de codes | 0 |
| Parents manquants | 0 |
| Lignes avec 11 colonnes CSV | 154 |
| Lignes issues de la copie secondaire | 154 |
| Compte 2510 présent | Non |
| Compte 2511 présent | Oui |

Le fichier a également été corrigé pour protéger les libellés contenant des virgules : les champs sont maintenant correctement entourés de guillemets CSV. Un contrôle de parsing a été relancé après correction.

Ces résultats prouvent la cohérence technique de la transcription CSV et de sa hiérarchie déclarée. Ils ne prouvent pas l'exactitude juridique des libellés ni l'exhaustivité par rapport à l'exemplaire officiel.

## 4. Corrections et constats importants

### 4.1 Code 2510 : non confirmé / à ne pas utiliser

La copie PCSC de travail fait apparaître :
- poste 251 : Titres de participations ;
- compte 2511 : Titres de participation à des organismes coopératifs ;
- compte 2515 : Autres titres de participation.

Le code **2510 n'apparaît pas** dans la liste des comptes détaillés de cette copie. La description fournie par l'utilisateur — parts souscrites auprès d'unions de coopératives ou d'organismes coopératifs — correspond au libellé du compte **2511**, pas à un compte 2510.

Décision : 2510 est exclu du catalogue candidat ; 2511 est inscrit avec un statut de source secondaire non validée.

### 4.2 Codes 231 à 235 : postes, pas comptes mouvementables

Dans la nomenclature détaillée, 231, 232, 233, 234 et 235 sont des postes de niveau 3. Les comptes détaillés figurent en dessous :
- 2311, 2312, 2313, 2314, 2316, 2318 ;
- 2321, 2323, 2325, 2327, 2328 ;
- 2331, 2332, 2333, 2338 ;
- 2340 ;
- 2351, 2352, 2355, 2356, 2358.

Il ne faut donc pas configurer les postes 231–235 comme comptes de saisie si le PCSC détaillé est retenu.

### 4.3 Libellés incomplets fournis initialement

Le PCSC de travail donne notamment :
- 233 : « Installations techniques, matériel et outillage » ;
- 235 : « Mobilier, matériel de bureau et aménagements divers ».

La description initiale de l'utilisateur était raccourcie. Le CSV a retenu la formulation plus complète de la copie de travail.

### 4.4 Compte 2511

Le compte 2511 est libellé « Titres de participation à des organismes coopératifs ». Il répond à la précision métier communiquée concernant les participations auprès d'organismes coopératifs. La qualification exacte des titres détenus et leur classement doivent être validés sur pièces par le comptable de la coopérative.

### 4.5 Anomalie d'extraction à contrôler : 24813

La copie textuelle fait apparaître le code 24813 sans libellé exploitable, entre 24811 et 24818. Le CSV conserve cette entrée comme `A_CONTROLER`, sans inventer d'intitulé.

Action requise : vérifier la page image correspondante dans l'exemplaire complet officiel ou demander une copie lisible à l'ODCO/CNC avant toute publication.

### 4.6 Rubriques combinées

La source présente les regroupements « 24/25. Immobilisations financières » et « 294/295. Provisions pour dépréciation des immobilisations financières ». Ces libellés combinés sont conservés comme nœuds documentaires de hiérarchie. Ils ne doivent pas être interprétés comme des comptes mouvementables.

### 4.7 Amortissements et provisions

La classe comprend les comptes 28 d'amortissements et 29 de provisions pour dépréciation. Ils doivent être traités comme comptes correcteurs de valeur, et non comme immobilisations positives ordinaires.

La nature débit/crédit, les modalités de calcul, les durées et les règles d'amortissement ne sont pas déduites du seul intitulé du compte. Elles relèvent des règles d'évaluation du PCSC et de leur validation comptable.

## 5. Écarts entre cadre comptable et plan détaillé

Le cadre comptable synthétique mentionne certains postes de façon agrégée ou sous une numérotation qui diffère du plan détaillé. Pour l'implémentation, la hiérarchie et les comptes de saisie doivent être fondés sur le chapitre « Plan de comptes — modèle normal », et non sur une simple transposition du tableau de cadre comptable.

La rubrique combinée 24/25, l'absence d'un compte 2510 dans le détail et l'utilisation du compte 2511 doivent être respectées dans le catalogue candidat.

## 6. Décisions pour MAHLINE

1. Conserver le modèle normal comme base de transcription candidate.
2. Garder les codes comme chaînes de caractères.
3. Interdire la saisie sur les postes/rubriques.
4. Ne pas générer automatiquement la nature débit/crédit à partir du seul préfixe.
5. Identifier les comptes correcteurs (28 et 29) par une propriété comptable explicitement validée.
6. Ne pas activer les subdivisions 24813 tant que le libellé n'est pas contrôlé.
7. Ne pas importer cette classe dans un seeder de production.
8. Ne pas créer de règles automatiques d'amortissement ou d'acquisition à partir de cette seule transcription.

## 7. Verdict

<blockquote>
**Audit structurel : satisfaisant sur les contrôles automatisés du CSV.** Les 154 lignes sont parseables, les codes sont uniques et tous les parents référencés existent.
</blockquote>

<blockquote>
**Audit réglementaire : non finalisé.** La source complète utilisée est une copie secondaire. Le compte 24813 reste illisible dans l'extraction textuelle et doit être vérifié visuellement. Une collation avec l'annexe officielle du PCSC et une validation par un professionnel comptable marocain restent obligatoires.
</blockquote>

Aucune migration, aucun seeder de production, aucune écriture comptable et aucune modification de la branche `main` ne sont inclus dans cette livraison.
