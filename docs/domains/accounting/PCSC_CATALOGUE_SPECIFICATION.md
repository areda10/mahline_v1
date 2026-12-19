# MAHLINE — Spécification du catalogue PCSC

**Domaine :** Accounting  
**Branche cible :** `feature/Marketplace`  
**Statut :** spécification fonctionnelle et technique — aucun compte réglementaire importé  
**Prérequis de mise en production :** annexe PCSC officielle complète, collationnée et validée par un professionnel comptable marocain.

## 1. Objectif

Définir un référentiel de comptes PCSC versionné, réutilisable par chaque coopérative MAHLINE, sans figer prématurément des codes ou libellés issus d'une copie non officielle.

Le catalogue réglementaire doit être séparé :
- du plan de comptes activé pour une coopérative ;
- des comptes auxiliaires créés pour les membres, fournisseurs, clients, organismes coopérateurs et autres tiers ;
- des règles de génération automatique des écritures ;
- des mappings vers les états de synthèse.

## 2. Source réglementaire et statut documentaire

L'arrêté n° 441-01 du 26 février 2001 impose la tenue de la comptabilité conformément au document annexé intitulé « Plan comptable spécifique aux coopératives ».

Sources institutionnelles identifiées :
- ODCO — arrêté 441-01 : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- ODCO — page de téléchargement de l'arrêté : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/
- Loi n° 112-12, notamment articles 68 à 71 : https://www.odco.gov.ma/wp-content/uploads/2023/09/loi-n-112.12-relative-aux-cooperatives-VF.pdf

**Limite documentaire :** le fichier institutionnel accessible confirme l'arrêté mais ne permet pas, dans la copie consultée, de vérifier l'intégralité de l'annexe PCSC. Une copie complète hébergée par un tiers a été repérée comme support de travail, mais elle n'est pas une source officielle. Elle ne peut servir qu'à préparer une transcription à contrôler, jamais à certifier le catalogue.

## 3. Architecture du référentiel

Trois couches indépendantes sont requises.

### 3.1 Catalogue réglementaire versionné

Un catalogue représente une version publiée du PCSC :
- identifiant/version ;
- intitulé officiel ;
- date d'effet ;
- source documentaire et empreinte du fichier source ;
- statut : brouillon, en vérification, validé, publié, retiré ;
- auteur de la transcription et validateur ;
- date et preuve de validation.

Une version publiée est immuable. Une correction crée une nouvelle version ou un erratum traçable ; elle ne modifie jamais silencieusement un référentiel déjà utilisé par des exercices comptables.

### 3.2 Plan de comptes de la coopérative

Chaque coopérative active une version du catalogue pour un exercice donné. Elle peut :
- activer les comptes réglementaires pertinents ;
- créer des subdivisions auxiliaires autorisées ;
- désactiver l'utilisation d'un compte non mouvementable, sans supprimer sa définition ;
- conserver l'historique de la version appliquée à chaque exercice.

Les codes et intitulés réglementaires ne sont jamais renommés par une coopérative. Les subdivisions internes doivent rester identifiables comme subdivisions MAHLINE et ne pas être présentées comme des comptes PCSC officiels.

### 3.3 Comptes auxiliaires et dimensions

Les comptes auxiliaires ne remplacent pas les comptes PCSC. Ils détaillent les mouvements par tiers ou objet : membre, fournisseur, client, organisme coopérateur, banque, caisse, immobilisation, stock, etc.

La dimension coopérative issue du PCSC doit être portée sur les lignes comptables lorsque requise :
- `1` : membres ;
- `2` : organismes coopérateurs ;
- `3` : tiers / non-membres ;
- `0` : regroupement.

Le code `0` ne doit pas être utilisé comme substitut à une ventilation obligatoire. Les opérations dérogeant au principe d'exclusivisme doivent pouvoir être isolées pour produire les états distincts prévus par l'article 71 de la loi n° 112-12.

## 4. Fiche de compte — champs requis

| Champ | Règle |
|---|---|
| `catalog_version_id` | Version PCSC source obligatoire |
| `code` | Code réglementaire exact, conservé comme chaîne |
| `label_official_fr` | Libellé officiel exact |
| `label_official_ar` | Null tant qu'une traduction officielle/validée n'existe pas |
| `class_code` | Classe de rattachement |
| `parent_code` | Code parent exact, null pour une racine |
| `hierarchy_level` | Niveau dérivé/validé selon la structure PCSC |
| `account_kind` | Classe, rubrique, poste, compte principal, divisionnaire ou sous-compte |
| `normal_balance` | Débit, crédit ou mixte, uniquement après validation |
| `is_postable` | Compte autorisé à recevoir une écriture |
| `is_collective` | Compte collectif nécessitant un auxiliaire |
| `auxiliary_type` | Type de tiers/auxiliaire requis, si applicable |
| `operation_split_required` | Indique si la ventilation coopérative est obligatoire |
| `statement_mappings` | Références vers BL, CPC, ESG, TF et ETIC |
| `accounting_notes` | Règles d'utilisation validées |
| `source_page` | Page précise de l'annexe |
| `validation_status` | Non vérifié, transcrit, contrôlé, validé |
| `source_hash` | Empreinte de la source importée |

Les codes sont des chaînes afin de préserver les zéros initiaux et les formats de longueur variable. La hiérarchie ne doit pas être calculée uniquement par découpage arbitraire du code : elle doit être transcrite et contrôlée depuis la structure officielle.

## 5. Structure de données cible

Tables proposées (noms indicatifs, à aligner sur les conventions Laravel du dépôt lors de l'implémentation) :

### `accounting_chart_versions`
Version du référentiel, source, dates d'effet, statut de validation et empreinte documentaire.

### `accounting_accounts`
Définitions des comptes réglementaires par version : code, libellé, parent, niveau, nature, caractère mouvementable et référence de page.

Contrainte : unicité de `(catalog_version_id, source_occurrence_id)` dans la couche de transcription. Le code PCSC seul n'est pas une clé unique tant que les doublons source ne sont pas arbitrés. Dans le catalogue opérationnel activable, une définition par code ne peut être publiée qu'après arbitrage documenté des occurrences en doublon.

### `accounting_cooperative_charts`
Activation d'une version du catalogue pour une coopérative et un exercice. Contrainte d'unicité empêchant plusieurs plans actifs concurrents pour le même périmètre.

### `accounting_cooperative_accounts`
Activation locale d'un compte et éventuelles subdivisions internes. Les codes réglementaires restent inchangés ; les codes internes doivent être explicitement identifiés comme tels.

### `accounting_auxiliary_accounts`
Tiers auxiliaires rattachés à un compte collectif : type de tiers, identifiant de domaine source, libellé et statut. Les identifiants source doivent être uniques dans le périmètre de la coopérative et du type d'auxiliaire.

### `accounting_account_statement_mappings`
Mapping versionné vers les lignes/rubriques des états PCSC. Pas de mapping implicite basé uniquement sur le préfixe du compte.

### `accounting_operation_categories`
Référentiel des dimensions de ventilation coopérative (codes PCSC 0/1/2/3), libellés, règles d'éligibilité et statut.

## 6. Règles de validation à appliquer à l'import

Un import ne peut passer au statut « validé » que si :

1. chaque compte possède un code et un libellé exacts ;
2. chaque compte non racine possède un parent existant ;
3. aucun cycle n'existe dans la hiérarchie ;
4. chaque occurrence source possède un identifiant technique unique ; les codes peuvent se répéter dans la transcription si le document source les répète ; toute répétition est signalée et inscrite au registre des anomalies ;
5. la classe et le niveau correspondent à la structure de l'annexe ;
6. les comptes mouvementables/non mouvementables sont confirmés ;
7. la nature débit/crédit est issue d'une règle documentée et non d'une supposition ;
8. les mappings aux états sont contrôlés ;
9. les comptes nécessitant un auxiliaire ou une ventilation sont identifiés ;
10. chaque ligne importée est reliée à une page de la source ;
11. un second contrôle indépendant compare la transcription à la source ;
12. le nombre de pages, les sections et les comptes sont réconciliés avec le document complet.

Les erreurs bloquantes doivent empêcher la publication du catalogue. Un import partiel ne doit jamais être activé pour la comptabilité de production.

## 7. Règles de ventilation coopérative

La ventilation des opérations ne doit pas être un simple filtre d'affichage.

À la validation d'une écriture :
- le code de catégorie doit être autorisé ;
- le type de tiers doit être cohérent avec la catégorie choisie ;
- une opération membre ne peut pas être classée arbitrairement comme opération de tiers ;
- les opérations relevant de l'exclusivisme et celles qui y dérogent doivent pouvoir être isolées ;
- la ventilation doit être conservée dans les lignes postées et dans les agrégats des états ;
- une ligne agrégée ne doit pas effacer le détail auxiliaire obligatoire.

Le modèle devra permettre de faire évoluer les règles de qualification après validation comptable, sans réécrire les écritures historiques.

## 8. Mapping vers les états de synthèse

Le catalogue doit prévoir des mappings explicites et versionnés vers :
- Bilan (BL) ;
- Compte de produits et charges (CPC) ;
- État des soldes de gestion (ESG), modèle normal ;
- Tableau de financement (TF) ;
- État des informations complémentaires (ETIC).

Le modèle simplifié décrit dans le PCSC ne comprend pas l'ESG. Son activation reste désactivée tant que les critères réglementaires applicables ne sont pas confirmés. Les opérations dérogeant au principe d'exclusivisme doivent produire les états distincts exigés par la loi.

## 9. Décisions de conception déjà retenues

- Le catalogue réglementaire est versionné et immuable après publication.
- Le plan d'une coopérative est isolé par tenant.
- Les subdivisions internes ne modifient jamais le code officiel.
- Les auxiliaires sont séparés du catalogue.
- Les dimensions coopératives sont stockées sur les lignes comptables.
- Les mappings d'états sont explicites, versionnés et testables.
- Aucun code ou libellé issu de la copie tierce ne sera publié en production sans collation officielle.
- Aucun moteur de génération d'écritures ne sera construit avant validation du catalogue et des règles d'imputation.

## 10. Séquence de réalisation

### Étape 1 — sécuriser la source
Obtenir auprès de l'ODCO/CNC l'annexe PCSC complète et confirmer qu'elle correspond au texte annexé à l'arrêté 441-01.

### Étape 2 — transcription contrôlée
Transcrire les classes, comptes, subdivisions, libellés, règles et modèles d'états dans un format source lisible (CSV/JSON), avec page source et statut de validation pour chaque entrée.

### Étape 3 — revue comptable
Faire contrôler la transcription, les natures de solde, les comptes mouvementables, les auxiliaires, les ventilations et les mappings par un professionnel marocain.

### Étape 4 — implémentation
Créer les migrations, modèles, contraintes, service d'import idempotent, tests de hiérarchie, tests de versionnement et tests d'isolation coopérative.

### Étape 5 — intégration métier
Seulement après validation, définir les mappings depuis Treasury, Finance, Sales, Inventory et Membership vers les comptes PCSC, avec événements idempotents et règles documentées.

## 11. Critères d'acceptation

- Une version publiée ne peut pas être modifiée.
- Une coopérative ne peut pas utiliser un compte d'une version non activée pour son exercice.
- Deux coopératives ne partagent ni activation de compte ni auxiliaire.
- Les codes officiels restent exacts et uniques dans une version.
- Toute subdivision interne est clairement distinguée d'un compte réglementaire.
- Une écriture ne peut pas utiliser un compte parent non mouvementable.
- Les dimensions obligatoires sont contrôlées au posting.
- Les mappings d'états sont déterministes et couverts par tests.
- L'import est idempotent et fournit un rapport d'écarts.
- Aucun catalogue incomplet/non validé ne peut être activé en production.

## 12. Réserves

Cette spécification est une architecture logicielle, pas une certification de conformité comptable ou fiscale. Les règles détaillées d'imputation, la TVA, les comptes de parts sociales, les stocks, la production, les subventions, les ristournes, les réserves et les opérations Marketplace devront être validées avec les textes applicables et un professionnel comptable marocain.


## 13. Résultat de la vérification documentaire complémentaire

Recherche effectuée le 16 décembre 2026 :

- La page institutionnelle du ministère des Finances consacrée aux normes adoptées par le CNC mentionne explicitement le « Plan comptable des Coopératives », adopté le 17 janvier 2001 et mis en vigueur par l'arrêté n° 441-01 du 26 février 2001.
- Le Bulletin officiel n° 4888 du 5 avril 2001 confirme l'article premier de l'arrêté : la comptabilité des coopératives doit être tenue conformément au document annexé à l'original de l'arrêté, dénommé PCSC.
- La page ODCO de téléchargement présente un fichier unique de 266 Ko. La consultation web de cette page ne permet pas de confirmer que le fichier téléchargeable contient les 297 pages de l'annexe complète ; le lien du fichier n'a pas pu être inspecté dans cette session.
- Une copie de travail complète de **302 pages** a été transmise dans la conversation et vérifiée par comptage des pages et empreinte SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`. Elle reprend le titre PCSC, l'arrêté 441-01 et la structure du plan ; elle permet la collation page par page. Son origine institutionnelle n'est toutefois pas établie dans cette session : elle reste une copie de travail non certifiée.

Références de vérification :
- Ministère des Finances, page « Normes adoptées par le CNC » : https://www.finances.gov.ma/fr/Nos-metiers/Pages/cnc-normes.aspx
- Bulletin officiel n° 4888 : https://www.sgg.gov.ma/BO/bo_fr/2001/bo_4888_fr.pdf#page=37
- ODCO, page de téléchargement de l'arrêté : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/
- Copie de travail tierce (297 pages, non officielle) : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

### Conséquence pour le projet

La copie de travail complète de 302 pages permet désormais la collation détaillée. Cela ne suffit pas à autoriser la publication d'un catalogue réglementaire : il faut encore confirmer sa conformité à l'annexe officielle auprès de l'ODCO ou du CNC.

**Décision :** poursuivre la collation avec le PDF de travail 302 pages, en conservant le statut « SOURCE DE TRAVAIL — ORIGINE OFFICIELLE À CONFIRMER ». Aucun seeder de production ni activation de plan ne sera généré avant la comparaison à la source officielle et l'approbation comptable.


## 11. Politique obligatoire de conservation et de signalement des doublons

La transcription PCSC est une reproduction fidèle du document : **un doublon source est conservé, jamais supprimé, fusionné ou renuméroté**.

Pour chaque occurrence, conserver au minimum : `source_occurrence_id` stable, code littéral, libellé littéral, modèle, titre/section, page imprimée, position dans la page et référence de preuve visuelle. La clé d'identité de la transcription est `source_occurrence_id`, et non `(model, code)`.

Chaque occurrence d'un groupe répété doit porter explicitement la mention **DOUBLON**, avec le ou les identifiants des autres occurrences. Le registre d'anomalies doit préciser le groupe, les pages, les modèles, les libellés et l'état d'arbitrage. Un doublon entre Titre IV et Titre V ou entre modèles doit également être signalé, sans supposer qu'il s'agit nécessairement du même compte opérationnel.

Le rapprochement comptable est une couche distincte. Tant que le sens des occurrences n'est pas arbitré par écrit, aucun mapping, regroupement de solde ou posting automatique ne doit être déduit du seul code. Le catalogue opérationnel ne publie qu'une définition utilisable par code après arbitrage explicite, tout en conservant toutes les occurrences historiques dans la couche source.

Cette règle prévaut sur toute règle générique d'unicité de code mentionnée ailleurs dans cette spécification.