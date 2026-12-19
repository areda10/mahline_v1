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

La copie de travail complète de 302 pages permet désormais la collation visuelle ; son origine institutionnelle reste à confirmer auprès de l'ODCO/CNC.

### Copie de travail complète

La transcription candidate a été réalisée à partir d'une copie PDF complète de 302 pages hébergée sur un site tiers :
PDF de travail transmis dans la conversation ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`

Dans cette copie, le plan des comptes modèle normal situe la classe 2 aux pages imprimées 161 à 166. Cette copie de travail est complète et son empreinte est vérifiée, mais elle ne remplace pas une copie institutionnelle authentifiée ni l'approbation comptable indépendante.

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


## 8. Collation directe avec le PDF transmis — Titre V

Une lecture visuelle/OCR des pages imprimées 212 à 235 (pages numériques 216 à 239 environ selon le scan) apporte les règles suivantes, à considérer comme transcription de travail à collationner :

- Les immobilisations sont destinées à rester durablement dans la coopérative ; le document indique en principe une durée supérieure à 12 mois. Les biens du cycle d'exploitation en sont exclus.
- Les immobilisations entièrement amorties, hors non-valeurs, restent au bilan tant qu'elles subsistent dans la coopérative.
- En cas de cession, disparition ou destruction, la valeur d'entrée et les amortissements/provisions correspondants sont retirés simultanément.
- Les immobilisations reçues gratuitement sont comptabilisées à leur valeur actuelle à la date du transfert de propriété ; le texte renvoie au crédit du compte 1311.
- Les frais préliminaires 2111/2112/2113/2114/2116/2117/2118 ont des définitions distinctes. Pour 2112, le texte décrit le passage initial par les charges, puis le transfert via les comptes de transferts de charges.
- Les frais d'acquisition immobilisés au compte 2121 sont limités aux droits de mutation, honoraires/commissions et frais d'actes ; transport, installation et montage sont inclus dans la valeur d'entrée de l'immobilisation concernée, pas dans 2121.
- Le compte 2210 est réservé aux dépenses de recherche appliquée et développement réalisées pour le propre compte de la coopérative. L'immobilisation est exceptionnelle et soumise à des conditions cumulatives de projet individualisé, coût distinctement établi, réussite technique et rentabilité commerciale/financière.
- Les immobilisations corporelles sont débitées à leur entrée dans le patrimoine pour la valeur d'apport, le coût d'acquisition ou le coût de production. Les sorties appellent le retrait de la valeur d'entrée et des amortissements, avec renvoi aux comptes 6513, 7513 et 3481/trésorerie.
- Le texte distingue les prêts au personnel coopérateur/non coopérateur et les prêts aux coopérateurs selon qu'ils agissent comme salariés (2411) ou adhérents (2415).
- Le texte du Titre V page imprimée 235 utilise 2518 pour les autres titres de participation, alors que le Titre IV page imprimée 164 utilise 2515 : anomalie bloquante, non résolue.
- Les écarts de conversion 2710/2720 sont calculés à la clôture sur la base du dernier cours connu ; les écritures sont contre-passées à l'ouverture de l'exercice suivant.
- Les amortissements des non-valeurs sont à apurer le plus tôt possible et, en principe, dans un délai maximal de cinq exercices ; les primes de remboursement des obligations suivent les modalités décrites dans le texte.
- Les frais de recherche et développement immobilisés doivent en principe être amortis en cinq exercices au maximum, sauf exception justifiée dans l'ETIC ; l'échec du projet entraîne la sortie immédiate des dépenses correspondantes selon le texte.
- Les immobilisations corporelles sont amorties selon des taux fixés par la coopérative selon l'expérience et les usages ; le texte donne des indications spécifiques pour les terrains de gisement, plantations et cheptel.
- Les provisions pour dépréciation sont constituées lorsque la perte de valeur n'est pas irréversible. Le texte distingue les dotations d'exploitation (6194), financières (6392) et non courantes (6596), puis les reprises (7194, 7392, 7596).

Ces éléments sont des règles documentaires extraites du Titre V, pas encore des règles d'écriture automatisables. Avant implémentation, chaque règle doit être reliée à une ligne de compte validée, à un type d'événement, à une pièce justificative et à un test d'intégration. Les pages ultérieures du Titre V consacrées à la classe 2 doivent encore être collationnées pour fermer le périmètre.

## 9. Nouvelle anomalie de nomenclature — compte 2515/2518

| Source | Page imprimée | Code | Libellé |
|---|---:|---:|---|
| Titre IV — plan de comptes modèle normal | 164 | 2515 | Autres titres de participation |
| Titre V — fonctionnement des comptes | 235 | 2518 | Autres titres de participation |

Le code du Titre IV doit gouverner la transcription de la nomenclature tant que l'anomalie n'est pas résolue ; le Titre V doit gouverner la documentation du fonctionnement sans masquer la divergence. Ne pas créer les deux comptes comme s'ils étaient tous deux normatifs, ne pas renommer automatiquement 2515 en 2518, et ne pas générer d'écriture sur ce poste avant arbitrage documentaire.

## 10. Statut après collation du PDF transmis

- **Titre IV classe 2 :** pages imprimées 161 à 166 lues visuellement ; transcription candidate existante à comparer ligne par ligne. Le libellé de 24813 demeure illisible/absent dans la page consultée.
- **Titre V classe 2 :** principes et fonctionnement partiellement relevés des pages imprimées 212 à 235 ; le reste de la section doit encore être parcouru.
- **Modèle simplifié :** le cadre comptable imprimé page 155 est un tableau de situation, pas une nomenclature détaillée autonome. Les règles du Titre V indiquent de respecter la codification simplifiée et de se reporter au modèle normal pour le contenu des comptes de regroupement.
- **Verdict :** classe 2 toujours NON VALIDÉE ; anomalie 2515/2518 bloquante, et collation exhaustive du Titre V encore nécessaire.


## 9. Correction qualité CSV — compte 24813

Le contrôle strict du parsing a détecté une largeur de ligne incorrecte pour 24813, provoquée par une virgule non échappée dans la note. La ligne a été réparée et vérifiée :
- `label_fr` reste vide, conformément au scan PCSC ;
- `source_printed_page=163` ;
- statut `SOURCE_LABEL_EMPTY_CROSSWALK_SEPARATE` ;
- le libellé d'affichage « Bons d'équipement » reste exclusivement dans `pcsc_reconciliation_operational_mappings.csv`.

Après correction, les 154 lignes de ce CSV ont exactement 11 colonnes. Cette correction résout un défaut de format et renforce la séparation source/rapprochement ; elle ne vaut pas validation réglementaire de la classe 2.
