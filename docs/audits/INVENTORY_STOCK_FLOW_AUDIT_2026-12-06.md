# Audit du flux de stock — MAHLINE V7.0 — 6 décembre 2026

## Périmètre et référence

Audit réalisé sur la branche `feature/Marketplace`, HEAD observé : `a6f56edc177d9cd6ce4ed329ecd47d168554a42f`.

Fichiers examinés :
- `InventoryWorkspaceController`, `InventoryStockController`, `InventoryStockService`, `InventoryStockQueryService`, `InventoryStockUnitChangeGuardService`.
- `InventoryCheckoutAvailabilityService`, `InventoryOrderAvailabilityService`, `InventoryReservationService`.
- `InventoryCountService`, `InventoryCountQueryService`, `InventoryQuarantineService`, `InventoryQuarantineQueryService`, `InventoryReportService`.
- `ProductService`, `ProductVariantService`, `InventoryStockableData`, `CheckoutProductData`, `InventoryCheckoutLineData`, `InventoryReservationLineData`, `OrderCreationService`, `SalesCheckoutService`.
- Migration `2026_11_21_000001_create_inventory_core_tables`.

Cet audit est une lecture statique du dépôt GitHub. Aucun test n'a été exécuté dans l'environnement Laragon de l'utilisateur.

## Règle métier validée

- Le stock est toujours compté en pièces physiques : unité Inventory canonique `u`.
- L'unité Products (`kg`, `g`, `l`, `ml`, `u`) et `reference_value` décrivent le contenu d'une pièce.
- Une quantité de stock, de panier, de commande, de réservation, de quarantaine ou de comptage correspond au nombre de pièces.
- Aucun calcul de stock ne doit multiplier ou diviser une quantité par `reference_value`.
- Les snapshots commerciaux de Sales/Orders conservent l'unité de contenu et la valeur de référence achetées.

## Constats

### 1. Initialisation

- L'écran exclut déjà les éléments possédant un enregistrement de stock, en utilisant la clé composite coopérative/type/identifiant. Correctif présent dans les commits `69560b9` et `a6f56ed`.
- Le schéma impose une unicité sur `(cooperative_id, stockable_type, stockable_id)` via `inventory_stockable_unique`. C'est une bonne protection contre deux soldes pour le même élément et la même coopérative.
- Le service initialise le solde et crée le mouvement d'ouverture, l'idempotence, l'audit et le message Outbox dans une transaction.
- Décision métier confirmée le 7 décembre : l'initialisation accepte zéro ou une quantité positive. Le parcours zéro puis première réception positive est autorisé ; une réception ultérieure reste strictement positive. Service, validation HTTP, formulaire et test Feature sont alignés.
- Le verrou `lockForUpdate` ne verrouille pas une ligne qui n'existe pas encore. L'index unique protège l'intégrité, mais le comportement applicatif d'une double initialisation simultanée doit être couvert par un test concurrent et, si nécessaire, convertir proprement la violation d'unicité en conflit métier.
- Le formulaire et le contrôleur demandent encore un `unit_code` commercial et acceptent les codes `kg/g/l/ml/u`.

### 2. Réception et ajustement

- `receive` ajoute une quantité entière positive, exige un motif et une clé d'idempotence, puis écrit un mouvement.
- La réception accepte actuellement `purchase_receipt`, `production_entry` **et** `manual_adjustment_in`. Cette dernière valeur mélange la réception et l'ajustement ; elle doit être retirée du parcours Réception.
- `adjust` prend actuellement un delta signé, exige un motif et crée un mouvement d'ajustement entrant/sortant. L'interface doit rendre le sens de l'opération explicite.
- Le parcours de comptage physique existe déjà : session, verrou de stock, comptage, justification des écarts, validation et mouvement d'ajustement. Il doit rester le parcours de référence lorsqu'on corrige le solde à partir d'un comptage physique.
- Réception et ajustement verrouillent le solde existant, empêchent les opérations pendant un comptage actif et vérifient le produit/variante.

### 3. Couplage incorrect entre unité commerciale et unité Inventory

- `Products` renvoie actuellement l'unité commerciale dans `InventoryStockableData::unitCode`.
- `InventoryStockService::initialize` exige que le code transmis corresponde à l'unité Products et enregistre ce code dans `inventory_stocks.unit_code`.
- `receive` et `adjust` comparent encore l'unité Products courante au code enregistré dans le stock.
- `OrderCreationService` et `SalesCheckoutService` transmettent l'unité commerciale aux DTOs Inventory.
- `InventoryCheckoutAvailabilityService`, `InventoryOrderAvailabilityService` et `InventoryReservationService` comparent cette unité commerciale au code unité du stock.
- Les services de comptage et de quarantaine valident également leurs quantités à partir du code enregistré sur le stock.
- `InventoryStockQueryService` affiche déjà `u` et calcule directement les pièces disponibles, mais ce correctif d'affichage ne délie pas encore les services d'écriture et de réservation.
- Les réservations conservent un `unit_code` venant de la ligne de commande. Ce champ doit devenir l'unité Inventory `u`; l'unité commerciale reste dans le snapshot Order.

**Conséquence :** les soldes sont opérationnellement des nombres de pièces, mais leur code unité et les contrôles de cohérence restent liés au conditionnement commercial. Un changement d'unité de contenu avec stock existant peut rendre les réceptions et ajustements ultérieurs incompatibles avec le code historique du solde.

### 4. Modification d'unité du produit avec stock existant

- `ProductService` et `ProductVariantService` mettent à jour `unit_id`. La garde existante protège le changement effectif de `reference_value` lorsqu'un stock existe, mais elle ne constitue pas une stratégie de migration de l'unité Inventory.
- Même si le changement d'unité commerciale est accepté côté Products, `InventoryStockService` peut ensuite rejeter réception/ajustement parce que l'unité commerciale actuelle ne correspond plus à `inventory_stocks.unit_code`.
- La correction doit donc séparer définitivement l'unité de contenu Products de l'unité de comptage Inventory. Ne pas supprimer aveuglément les gardes de référence : la modification de `reference_value` reste une décision métier distincte et protégée.

### 5. Historique, réservations, comptages et quarantaine

- Les tables `inventory_stocks`, `inventory_movements` et `inventory_reservation_items` portent un `unit_code`.
- Les autres quantités de comptage, quarantaine, autorisations, allocations, seuils et rapports sont rattachées au stock et doivent hériter de son unité canonique.
- Les colonnes quantitatives sont en `DECIMAL(15,3)`, tandis que les opérations applicatives actuelles exigent des quantités entières de pièces. Il faut conserver la précision SQL pour compatibilité, mais refuser toute quantité fractionnaire lors du précontrôle de normalisation.
- Les journaux de mouvement, snapshots de balance, clés d'idempotence, audits et messages Outbox doivent rester cohérents et immuables.

### 6. Sécurité et périmètres

- Les opérations de stock vérifient les permissions Inventory et le périmètre coopératif.
- `super_admin_root` conserve le périmètre global ; `super_admin` reste limité aux coopératives affectées ; `cooperative_admin` reste limité à sa coopérative.
- Les rôles et permissions ne doivent pas être élargis dans cette refonte.

## Architecture cible

1. Products expose séparément les données commerciales (unité de contenu et valeur de référence) et l'identité du stockable.
2. Inventory utilise exclusivement `u` pour initialisation, réception, ajustement, disponibilité checkout, réservation, consommation, libération, quarantaine, comptage, seuils, alertes, rapports et historique.
3. Les DTOs traversant Products → Inventory ne doivent plus réutiliser l'unité commerciale comme unité de stock. Les snapshots Sales/Orders restent commerciaux.
4. Le formulaire Initialiser ne demande plus une unité de stock sélectionnable : l'unité est fixée à `u`. Le libellé de produit peut afficher séparément son conditionnement (ex. `500 ml par pièce`).
5. Réception et ajustement sont des opérations distinctes. Réception ajoute des pièces ; l'ajustement manuel corrige un écart avec motif ; le comptage physique garde son workflow de validation.
6. Une migration dédiée normalise uniquement les codes d'unité Inventory vers `u` dans stocks, mouvements et lignes de réservation. Elle ne change aucune quantité, aucun delta, aucun snapshot commercial.
7. La migration doit commencer par un précontrôle bloquant couvrant toutes les colonnes de quantité/delta/seuil concernées. Si une valeur fractionnaire est détectée, arrêt avec rapport précis ; aucun arrondi automatique. La stratégie de retour arrière doit préserver les anciens codes par ligne, ou la migration doit être explicitement irréversible après sauvegarde/validation.
8. Les modifications d'unité commerciale ne changent jamais les quantités Inventory. La protection de `reference_value` est traitée séparément.

## Plan de correction et tests

### Lot B — Initialisation
- Imposer `u` dans le service et le contrôleur.
- Enlever le choix d'unité de stock de l'interface et afficher le conditionnement à titre informatif.
- Garantir un conflit métier lisible en cas de double initialisation concurrente.
- Tests : produit simple/variante, zéro/pièces, coopératives isolées, idempotence, double requête concurrente, élément déjà initialisé exclu.

### Lot C — Réception et ajustement
- Retirer `manual_adjustment_in` du type accepté par la réception.
- Unifier les opérations sur `u`, sans comparer avec l'unité commerciale courante.
- Vérifier les soldes réservés, quarantaine et verrou de comptage avant toute correction.
- Tests : réception positive, refus zéro/négatif/fractionnaire, ajustement positif/négatif, motif obligatoire, idempotence, concurrence et protection du stock réservé.

### Lot D — Réservations, comptages et quarantaine
- Adapter les DTOs, validations et comparaisons à `u`.
- Garder les snapshots commerciaux Orders intacts.
- Tester checkout, réservation, consommation, libération, retours/quarantaine, comptage physique, seuils, alertes et rapports.

### Lot E — Migration et écrans
- Ajouter précontrôle, normalisation sans conversion arithmétique et stratégie de rollback documentée.
- Mettre à jour les tableaux, formulaires, détails et historiques pour afficher les pièces et le conditionnement séparément.
- Auditer les liens, permissions et périmètres de chaque rôle.


## Mise à jour — Lot B, première tranche (6 décembre 2026)

Les premiers changements du flux d'initialisation sont publiés sur `feature/Marketplace`.

- Le formulaire d'initialisation n'offre plus de sélecteur d'unité : il envoie `u` et précise que le stock compte des articles physiques.
- Le service crée désormais les nouveaux soldes et leurs mouvements d'ouverture avec `unit_code = u`.
- Pour compatibilité transitoire, le service accepte encore les appels historiques qui transmettent l'unité Products ; ils créent malgré tout un solde en `u`. Les appels qui transmettent `u` sont également acceptés.
- Les réceptions et ajustements acceptent un stock en `u` même si l'unité commerciale du produit a changé. Les soldes historiques avec une unité commerciale restent temporairement acceptés.
- Le checkout, la disponibilité de commande et la réservation acceptent les nouveaux soldes en `u`. Les lignes de réservation enregistrent l'unité réelle du stock, donc `u` pour les nouveaux soldes.
- Une violation d'unicité pendant l'initialisation est convertie en conflit métier ; si la requête concurrente est un rejeu strictement identique avec la même clé d'idempotence, le solde existant est retourné.
- Les tests couvrent désormais une initialisation en `u`, la réception après changement de l'unité commerciale, l'absence de double initialisation séquentielle et le maintien du journal en `u`.

**Limites de cette tranche :**
- Aucun ancien stock n'a été migré ; le précontrôle n'est pas une migration.
- Les contrôles de concurrence restent à valider sur MySQL/Laragon avec des processus séparés. Le test séquentiel ne remplace pas un test de concurrence réel.
- Le retrait de `manual_adjustment_in` du parcours de réception appartient au Lot C.
- Les adaptations des parcours de comptage/quarantaine et l'audit complet des DTOs restent à finaliser avant clôture du Lot B.
- Les tests de la tranche n'ont pas été exécutés par l'assistant ; validation locale requise.


## Mise à jour — Lot C, séparation réception / ajustement (6 décembre 2026)

La tranche suivante du Lot C est publiée sur `feature/Marketplace`.

- La réception accepte désormais uniquement `purchase_receipt` et `production_entry`.
- Le type `manual_adjustment_in` a été retiré du contrôleur et du formulaire de réception.
- L'ajustement signé reste la seule voie pour les corrections manuelles : delta positif = `manual_adjustment_in`, delta négatif = `manual_adjustment_out`.
- Les services de réception et d'ajustement ne comparent plus le code unité du stock à l'unité commerciale actuelle du produit. Ils valident l'article dans la coopérative, son caractère opérationnel, l'unité de stock stockée (unité historique autorisée durant la transition), le verrouillage par comptage, les réservations et la non-négativité du stock.
- Les mouvements conservent le code unité réel du solde. Les nouveaux soldes restent en `u`.
- L'audit distingue maintenant `inventory.stock.received` de `inventory.stock.adjusted`.
- Des tests couvrent le rejet d'une correction dans le parcours réception et l'ajustement positif/négatif après changement d'unité commerciale.

Le comptage physique existant reste le parcours privilégié pour régulariser les écarts d'un inventaire compté. Aucun ajustement automatique n'est déclenché par un changement d'unité commerciale.

**Validation requise :** les tests n'ont pas été exécutés dans Laragon. Les tests de service et la suite Inventory doivent être lancés localement avant clôture de ce lot. Aucune migration de données historiques n'a été effectuée.


## Mise à jour — Lot D, harmonisation des comptages, quarantaines et seuils (6 décembre 2026)

Une première tranche du Lot D est publiée sur `feature/Marketplace`.

- Le comptage physique valide désormais les quantités comme des nombres entiers de pièces, sans dépendre du code unité historique enregistré sur le solde.
- Les mouvements créés par validation d'un comptage portent `unit_code = u`, y compris lorsque le solde historique porte encore `kg/g/l/ml`. Le solde historique lui-même n'est pas modifié.
- La réception d'un retour en quarantaine et l'autorisation de vente conditionnelle valident aussi des quantités entières de pièces, sans utiliser l'unité commerciale ni le code unité historique comme unité de calcul.
- Les nouveaux mouvements de quarantaine portent `unit_code = u`. Les vues de comptage, quarantaine et rapports exposent également `u`.
- Le seuil de stock bas reste un nombre entier de pièces ; son message d'erreur explicite désormais cette règle. Un test couvre le rejet d'un seuil fractionnaire.
- L'évaluateur d'alertes calcule déjà la disponibilité, le seuil et les épisodes sur les quantités numériques sans conversion par unité commerciale. Les épisodes et messages Outbox restent inchangés et ne portent pas de conversion d'unité.
- Le workspace stock calcule maintenant l'état `Stock faible` à partir du seuil enregistré et de la disponibilité réelle, sans dépendre de l'ancien `unit_code`. Les seuils sont chargés en lot pour éviter une requête supplémentaire par ligne.

- Décision métier confirmée le 7 décembre : états exclusifs sur la disponibilité nette — zéro = `Rupture de stock` et `0 pièces en stock` ; de 1 au seuil inclus = `Stock faible` avec le nombre de pièces ; au-dessus du seuil = `En stock` avec le nombre de pièces. Le seuil est inclus dans `Stock faible`, la rupture est prioritaire, et l'épisode d'alerte faible est clôturé lorsque le disponible atteint zéro.
- Le formulaire de seuil est désormais indépendant des droits de réception/ajustement : un rôle autorisé à gérer les seuils voit son formulaire même s'il ne peut pas effectuer les autres opérations. Le libellé indique explicitement « pièces ».
- Le routage du workspace reste limité aux rôles back-office authentifiés ; l'autorisation réelle des actions reste contrôlée par les services avec permissions et périmètre coopératif.

**Limites restantes :**
- Les codes historiques des lignes `inventory_stocks`, des mouvements plus anciens et des réservations ne sont pas migrés. Aucune quantité ni aucun snapshot n'a été modifié.
- La vérification locale Laragon des tests ajoutés et de la suite Inventory reste nécessaire.
- La migration de normalisation vers `u`, son précontrôle bloquant et sa stratégie de rollback restent réservés au Lot E.
- Aucun écran séparé de liste/historique des alertes n'a été identifié dans le workspace actuel : le tableau de stock expose désormais l'état calculé « Stock faible », tandis que les événements d'alerte sont persistés dans l'Outbox. La consultation détaillée des épisodes et de leur historique reste une évolution UI distincte, non ajoutée dans cette tranche.

## État

- Lot A : audit statique réalisé et documenté.
- Lot B : initialisation en pièces implémentée ; validation locale de la suite Inventory confirmée par l'utilisateur.
- Lot C : séparation réception / ajustement implémentée ; suite Inventory confirmée verte par l'utilisateur.
- Lot D : comptages, quarantaines, seuils et rapports harmonisés ; suite Inventory confirmée verte par l'utilisateur.
- Lot E : migration des unités exécutée et vérifiée sur la base locale ; audit des intégrations checkout/réservation/commandes en cours.
- La migration a modifié uniquement les codes unité et ajouté les sauvegardes historiques ; les quantités n'ont pas été converties.
- Les tests locaux sont exécutés par l'utilisateur dans Laragon ; les résultats confirmés sont consignés ci-dessous.
- Toutes les modifications suivantes restent sur `feature/Marketplace`, sans fusion vers `main`.


## Mise à jour — précontrôle de données (6 décembre 2026)

Le précontrôle en lecture seule est maintenant ajouté sur `feature/Marketplace`.

- Commande : `php artisan inventory:audit-fractional-quantities`.
- Elle inspecte par lots les colonnes quantitatives présentes dans les tables de stock, mouvements, réservations, quarantaine, autorisations, allocations, comptages, événements de comptage, seuils et épisodes d'alerte.
- Chaque valeur fractionnaire détectée est rapportée avec table, colonne, identifiant de ligne et valeur.
- La commande retourne un code d'échec si au moins une valeur fractionnaire existe ; elle ne met à jour, ne supprime et n'arrondit aucune donnée.
- Options : `--chunk=500` et `--report-limit=100`.
- Tests ajoutés : échec sur une valeur fractionnaire avec vérification de conservation de la valeur et du code unité ; succès lorsque les quantités sont entières.
- Enregistrement effectué dans `InventoryServiceProvider`.

**Validation locale encore requise :**

```bash
php artisan test tests/Feature/Domains/Inventory/InventoryFractionalQuantityPreflightTest.php
php artisan inventory:audit-fractional-quantities
```

Le précontrôle ne déclenche toujours aucune migration et ne normalise pas les codes unité. La suite doit être exécutée localement dans Laragon avant de préparer la migration.


## Mise à jour — Lot E, migration réversible des unités (6 décembre 2026)

La migration de normalisation est ajoutée sur `feature/Marketplace` :

- Migration : `2026_12_06_000001_normalize_inventory_unit_codes_to_pieces`.
- Tables normalisées : `inventory_stocks`, `inventory_movements`, `inventory_reservation_items`.
- Avant la normalisation, le code historique exact est conservé dans `legacy_unit_code` pour chaque ligne concernée.
- Le code actif devient `u`. Les quantités, deltas, snapshots JSON de balance, commandes, références commerciales, audits et messages Outbox ne sont pas modifiés.
- Le rollback restaure les codes historiques depuis `legacy_unit_code`, puis supprime cette colonne. Les lignes créées après la migration, dont la sauvegarde est nulle, restent en `u`.
- La migration effectue elle-même un contrôle bloquant des colonnes quantitatives et des codes unité pris en charge avant toute modification. Elle refuse les quantités fractionnaires et les codes inconnus.
- Un test dédié couvre la normalisation, l'absence de conversion des quantités, le rollback et l'arrêt avant modification en présence d'une quantité fractionnaire.

**Validation locale confirmée par l'utilisateur :** migration enregistrée dans `migrations` (batch 12), trois colonnes `legacy_unit_code` présentes, et `unit_code = u` sur les 3 stocks, 11 mouvements et 7 lignes de réservation contrôlés. Les anciennes unités `l` et `kg` sont conservées dans les colonnes historiques. Le précontrôle avait confirmé 32 colonnes sans quantité fractionnaire. Suites exécutées après migration : Inventory 41 passed (195 assertions), Orders 59 passed (396 assertions), Sales 32 passed (193 assertions), 1 skipped.

## Mise à jour — audit des intégrations après migration (7 décembre 2026)

L'utilisateur a confirmé l'exécution de la migration sur sa base Laragon et les résultats suivants :

- `inventory_stocks` : 3 lignes, toutes en `u`; sauvegardes historiques : `l` (1), `kg` (2).
- `inventory_movements` : 11 lignes, toutes en `u`; sauvegardes historiques : `l` (6), `kg` (5).
- `inventory_reservation_items` : 7 lignes, toutes en `u`; sauvegardes historiques : `l` (4), `kg` (3).
- Précontrôle : 32 colonnes contrôlées, aucune quantité fractionnaire détectée.
- Suites locales après migration : Inventory 41 passed (195 assertions), Orders 59 passed (396 assertions), Sales 32 passed (193 assertions), 1 skipped.

### Correctifs complémentaires publiés

- `InventoryReservationService` exige maintenant que le solde verrouillé utilise l'unité canonique `u`; il ne compare plus le solde à l'unité commerciale de la ligne.
- `InventoryCheckoutAvailabilityService` calcule la disponibilité uniquement à partir des quantités physiques et du solde en `u`. L'unité commerciale ne conditionne plus l'accès au stock.
- `InventoryOrderAvailabilityService` exige `u` dans le chemin de disponibilité sans réservation, tout en conservant l'unité commerciale de l'article dans le résultat destiné à l'affichage.
- Les tests checkout et disponibilité de commande couvrent maintenant un produit commercialisé en `kg` avec un registre de stock en `u`.

**Validation requise après ces derniers correctifs :** exécuter les deux tests ciblés puis la suite Inventory, Orders et Sales. Ces derniers changements n'ont pas encore été exécutés dans l'environnement Laragon de l'utilisateur.

## Mise à jour — contrôle strict des mutations de stock après migration (7 décembre 2026)

L'audit du code de réception et d'ajustement a identifié une tolérance résiduelle : après migration, `InventoryStockService::mutateExistingStock()` acceptait encore les codes historiques `kg/g/l/ml`. Comme les registres ont été normalisés et vérifiés en `u`, cette tolérance pouvait laisser écrire de nouveaux mouvements avec une unité non canonique si une ancienne ligne était réintroduite ou si une donnée était incohérente.

Correctif publié sur `feature/Marketplace` :
- Les opérations de réception et d'ajustement exigent désormais strictement `inventory_stocks.unit_code = u`.
- Toute ligne de stock non canonique déclenche un conflit métier avant modification du solde, création d'un mouvement, audit ou message Outbox.
- La compatibilité des anciennes unités reste uniquement dans la validation des paramètres d'initialisation historiques ; le service persiste toujours le stock initial et son mouvement en `u`.
- La réception reste limitée à `purchase_receipt` et `production_entry`.
- L'ajustement conserve le delta signé, le motif obligatoire et la protection contre une disponibilité normale négative.
- Un test couvre le refus des réceptions et ajustements sur un registre historique `kg`, et vérifie l'absence de mutation et de mouvement.

Commits :
- `06ce4bb5ee9b8e03cc101eb0c023c609596e9c02` — garde stricte de l'unité canonique.
- `feda92cef6d94803aed42a1242881d10689d9362` — test de non-régression.

**Validation Laragon requise :** exécuter `php artisan test tests/Feature/Domains/Inventory/InventoryStockServiceTest.php`, puis la suite Inventory complète. Les résultats ne sont pas encore confirmés.

## Audit idempotence et concurrence — réception / ajustement (7 décembre 2026)

Contrôles du code :
- La mutation charge le registre par coopérative + type + identifiant, puis utilise `lockForUpdate()` dans une transaction avec trois tentatives Laravel.
- Le solde, le mouvement immuable, le reçu d'idempotence, l'audit et le message Outbox sont écrits dans la même transaction.
- La contrainte unique `inventory_stockable_unique` protège l'existence d'un seul registre par article et coopérative.
- La contrainte unique `inventory_idempotency_subject_operation_unique` protège la clé par sujet et opération.
- Une répétition avec la même clé et le même hash retourne le registre sans créer un nouveau mouvement.
- Une réutilisation de la clé avec un payload différent lève `InventoryReservationConflict`.
- Le modèle `InventoryIdempotencyRecord` est immuable ; les mouvements sont également immuables.
- Les mouvements de réception/ajustement stockent l'acteur, le type d'acteur, le motif, l'unité `u`, le delta et les soldes avant/après.

Test ajouté :
- `InventoryStockServiceTest::test_receipt_idempotency_replay_does_not_duplicate_stock_and_rejects_key_reuse_with_new_payload`
- Vérifie la répétition sans double entrée, l'unicité du reçu d'idempotence, puis le refus d'une même clé avec une quantité/motif différents.

Limite de validation :
- Le verrou `lockForUpdate()` est adapté à MySQL/InnoDB, mais SQLite ne reproduit pas fidèlement cette concurrence. Les tests fonctionnels usuels ne prouvent donc pas l'absence de perte de mise à jour en concurrence réelle.
- Un test multi-processus ciblant MySQL reste nécessaire pour prouver deux réceptions simultanées sur le même stock, ainsi que le cas réception contre ajustement. Ne pas déclarer la concurrence validée avant cette exécution sur la base MySQL de test.
- Vérifier également que l'environnement PHPUnit utilise bien une base MySQL dédiée et isolée avant d'exécuter le test multi-processus.

Commit test : `9ba0da4599d07755c964d35bc9c424c0cce6037d`.

- Test complémentaire : `InventoryStockServiceTest::test_adjustment_idempotency_replay_does_not_apply_the_delta_twice`. Il vérifie le rejeu d'un ajustement négatif, l'absence de double décrément, l'unicité de l'enregistrement et le refus d'une réutilisation de clé avec un delta/motif différents.
- La couverture d'idempotence porte désormais sur les deux opérations de mutation : réception et ajustement. Les scénarios de concurrence multi-processus MySQL restent à exécuter séparément ; ils ne sont pas réputés validés par les tests fonctionnels transactionnels.

- Tests de sécurité ajoutés dans `InventoryStockServiceTest` : un `cooperative_admin` ne peut pas recevoir du stock dans une autre coopérative ; un rôle `user` sans permission Inventory ne peut pas effectuer une réception. Les deux scénarios vérifient que le solde et l'historique des mouvements restent inchangés après le refus.


## Mise à jour — test multi-processus de concurrence MySQL (7 décembre 2026)

Un test dédié a été ajouté sur `feature/Marketplace` :
- Fichier : `tests/Feature/Domains/Inventory/Concurrency/InventoryStockConcurrencyTest.php`.
- Il crée deux processus PHP indépendants, chacun avec une connexion MySQL distincte.
- Le processus parent verrouille la ligne du stock avant de libérer les deux workers, afin de les faire se présenter simultanément sur le même registre.
- Scénario 1 : deux réceptions distinctes de 3 pièces sur un solde initial de 5 ; le solde attendu est 11 et les deux mouvements doivent exister.
- Scénario 2 : deux réceptions simultanées avec la même clé et le même payload ; une seule réception doit être appliquée et un seul reçu d'idempotence doit exister.
- Scénario 3 : une réception de 3 et un ajustement de -2 simultanés ; le solde attendu après les deux opérations est 15.
- Le test vérifie également que tous les mouvements utilisent l'unité canonique `u`.

Le test est explicitement ignoré lorsque `pcntl_fork` ou le pilote MySQL ne sont pas disponibles. Un statut « skipped » sous Windows/Laragon ne constitue pas une validation de concurrence. Il doit être exécuté sous Linux/WSL ou CI Linux avec une base MySQL dédiée, isolée de la base locale de développement et de toute base de production. La validation reste en attente du résultat réel de cette exécution.

Commit du test : `37906542085292476a870cf5ed5c01222d0cb5c6`. Correctif de nettoyage du fixture : `af96d28ad5dc85e910cdb030145fe315539d8270`.


### Durcissement identifié pendant la préparation du test concurrent

L'analyse du scénario « même clé simultanée » a mis en évidence un risque sous MySQL/InnoDB en isolation `REPEATABLE READ` : la résolution du produit peut établir l'instantané de lecture avant l'attente sur le verrou du stock. Une lecture ordinaire ultérieure du reçu d'idempotence pourrait alors ne pas voir le reçu validé par le premier worker.

Correctif publié : les lectures de `existingOperation()` et `existingInitializationOperation()` utilisent maintenant `lockForUpdate()`, donc une lecture courante InnoDB, après le verrou du registre. Cela garantit que le second worker examine l'état d'idempotence validé par le premier avant de muter le solde. Le test multi-processus ajouté couvre explicitement ce cas. La correction reste à valider par exécution réelle sur MySQL ; le test ignoré sous Windows ne suffit pas.

Commit du correctif : `c4bd7339dc9fcad1f0705f138336a384d9c9ff63`.


## Errata et statut consolidé — 7 décembre 2026

Cette section prévaut sur les mentions historiques « à migrer », « tests à relancer » ou « concurrence en attente » figurant dans les comptes rendus intermédiaires ci-dessus.

### État confirmé après les derniers correctifs

- La migration `2026_12_06_000001_normalize_inventory_unit_codes_to_pieces` est exécutée sur la base locale et enregistrée dans la table `migrations`.
- Les colonnes `unit_code` de `inventory_stocks`, `inventory_movements` et `inventory_reservation_items` sont normalisées à `u`. Les anciens codes sont conservés par ligne dans `legacy_unit_code`. Aucune quantité, aucun delta et aucun snapshot commercial n'a été converti.
- Le précontrôle a examiné 32 colonnes quantitatives et n'a détecté aucune quantité fractionnaire.
- Les contrôles de disponibilité checkout, de disponibilité de commande, de réservation, de réception et d'ajustement exigent désormais le registre canonique en pièces ; les unités commerciales restent distinctes dans les produits et snapshots de commande.
- Les réceptions et ajustements sont protégés par idempotence, verrouillage transactionnel, contrôle de permission et périmètre coopératif. Les lectures de reçus d'idempotence sont des lectures courantes verrouillées sous MySQL.
- L'utilisateur confirme verts : `InventoryStockServiceTest.php`, `Concurrency/InventoryStockConcurrencyTest.php` et l'ensemble `tests/Feature/Domains/Inventory`.
- Le test concurrent couvre les scénarios de deux réceptions distinctes, même clé/payload simultanés, et réception concurrente avec ajustement. Cette validation ne certifie pas d'autres scénarios de concurrence, notamment la double initialisation simultanée, qui reste à couvrir séparément.

### Points encore ouverts avant release

- Exécuter les suites Orders et Sales après les derniers correctifs Inventory, puis la suite complète `php artisan test`.
- Exécuter `vendor/bin/pint --test`.
- Vérifier la migration et son rollback sur une base MySQL de test jetable, ainsi qu'une installation vierge complète.
- Ajouter/valider un scénario multi-processus de double initialisation si cette garantie doit être incluse dans le périmètre de certification V1.
- Vérifier les écrans, permissions, exports et rapports dans le navigateur ; l'exécution des tests de service ne vaut pas recette UI.

La validation des tests ci-dessus est rapportée par l'utilisateur depuis son environnement local. L'assistant n'a pas exécuté PHPUnit dans Laragon.


## Addendum de clôture croisée — 7 décembre 2026

Ce document reste un audit ciblé historique du flux stock. Pour l'état courant du domaine, utiliser `docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md`.

La migration de normalisation canonique est désormais présente sous le domaine Inventory : elle vérifie les fractions dans toutes les colonnes quantitatives concernées, conserve les anciens codes dans `legacy_unit_code`, normalise uniquement les codes de stock vers `u` et ne convertit aucune quantité. Le changement d'unité commerciale Products ne modifie pas le nombre de pièces ; la valeur de référence demeure protégée après initialisation du stock.

La revue du 7 décembre confirme que le rôle `user` peut consulter les quantités disponibles dans son périmètre coopératif ; seuls les seuils de gestion restent masqués. Les descriptions des permissions sont alignées sur le flux confirmation/consommation réel et la confidentialité Root-only des pièces jointes de signalement est documentée.
