> **SNAPSHOT HISTORIQUE DU 6 DÉCEMBRE.** Les corrections décrites dans les addenda du 7 décembre prévalent. Pour l'état courant, voir docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md et docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md.

# Audit Produits / Variantes / Stock en pièces — 6 décembre 2026

## Décision métier confirmée

Toutes les quantités de stock sont des nombres entiers de pièces physiques (`u`), indépendamment de la quantité de contenu et de son unité commerciale (`kg`, `g`, `l`, `ml`, ou `u`).

Exemples :
- Flacon d'huile d'argan de 500 ml, stock 200 = 200 flacons.
- Sac de 25 kg, stock 40 = 40 sacs.
- Sachet de 500 g, stock 100 = 100 sachets.
- Bouteille de 1 L, stock 60 = 60 bouteilles.

L'unité commerciale et la valeur de référence décrivent le conditionnement d'une pièce. Elles ne sont pas l'unité du stock.

## État observé dans le code (branche feature/Marketplace)

### Products / Variantes
- `Product.unit_id` et `ProductVariant.unit_id` portent l'unité commerciale du conditionnement.
- `reference_value` porte la quantité de contenu par pièce et est validée comme entier strictement positif.
- Un produit simple porte son unité et sa valeur de référence ; un produit avec variantes porte ces données sur chaque variante.
- Les formulaires Produit et Variante présentent désormais « Unité de contenu / conditionnement » ; le texte précise que le stock est toujours compté en pièces.
- Les règles d'autorisation ProductPolicy protègent l'accès au produit ; elles ne définissent pas l'unité de stock. Leur périmètre d'accès doit être conservé.

### Inventory
- `InventoryStockService` vérifie actuellement que `inventory_stocks.unit_code` correspond à l'unité commerciale Products.
- Les quantités de stock sont validées comme entiers et transmises directement depuis les quantités de panier/commande ; aucun multiplicateur par `reference_value` n'est appliqué à la réservation. Leur sémantique opérationnelle est donc déjà le nombre de pièces, même si le code unité enregistré reste `kg`, `g`, `l`, `ml` ou `u`.
- `inventory_stocks`, mouvements, réservations et comptages conservent des colonnes décimales à trois chiffres pour compatibilité ; la règle métier doit rester entière.
- Les écrans et options d'Inventory présentent actuellement l'unité commerciale comme unité du stock.
- `InventoryStockQueryService` calculait `available_pieces` en divisant le stock disponible par `reference_value`, ce qui était incorrect puisque le checkout transmet directement le nombre d'articles. Le calcul a été corrigé : le nombre disponible est maintenant affiché directement en pièces, et l'unité présentée est `u`.
- La disponibilité en pièces reste : stock physique moins réservations normales et quarantaine, plus stock de quarantaine autorisé, moins réservations de quarantaine.

### Sales / Panier / Checkout / Orders
- Le panier valide déjà des quantités entières et limite chaque ligne à 100.
- `SalesCartService` conserve l'unité commerciale et la valeur de référence dans le snapshot commercial. Il faut garder cette information pour que le client sache quel conditionnement il achète.
- `OrderCreationService` transmet actuellement l'unité commerciale aux DTOs de disponibilité Inventory.
- `InventoryOrderAvailabilityService` compare actuellement l'unité de la ligne de commande à `inventory_stocks.unit_code`. Cette comparaison doit être remplacée par la règle d'unité de stock `u`, sans perdre l'unité commerciale du snapshot de commande.
- Les quantités du panier et de la commande doivent représenter des pièces ; les libellés doivent le dire explicitement (« pièces ») et afficher séparément le conditionnement (ex. « 500 ml »).
- Les empreintes commerciales et l'acceptation explicite des changements de prix/conditionnement doivent être préservées.

## Cause racine

Le modèle réutilise un seul champ d'unité pour deux concepts distincts :
1. unité de contenu/conditionnement portée par Products ;
2. unité de comptage physique portée par Inventory.

Ce couplage traverse le contrat Products → Inventory, les opérations de stock, les DTOs de disponibilité, les réservations et les écrans. Changer uniquement les libellés Blade ne corrigerait donc pas la logique métier.

## Plan de correction requis

1. Formaliser dans Products la distinction « unité de contenu » et « quantité de contenu par pièce ».
2. Faire retourner par Products une unité de stock canonique `u` à Inventory, tout en conservant unité commerciale et référence dans le DTO/snapshot.
3. Adapter initialize, receive, adjust, disponibilité, réservation, libération, consommation, quarantaine, comptage, seuils, rapports et historique pour l'unité canonique `u`.
4. Ajouter une migration de normalisation des codes d'unité des soldes, mouvements et réservations Inventory vers `u`. Les quantités historiques représentent déjà le nombre d'articles transmis au checkout ; ne pas multiplier/diviser les valeurs. Prévoir un précontrôle bloquant pour détecter toute valeur fractionnaire historique.
5. Garder dans Sales/Orders l'unité commerciale et la référence de conditionnement dans les snapshots, mais afficher et traiter les quantités commandées comme des pièces.
6. Mettre à jour formulaires, fiches produit, variantes, boutique, panier, checkout, commandes, factures, réception, inventaire physique et rapports.
7. Auditer les routes, contrôleurs, FormRequests/validations et ProductPolicy : conserver les scopes coopératifs et les permissions actuels ; adapter les validations seulement si elles mélangent quantité de contenu et quantité de pièces.
8. Ajouter des tests de non-régression : produit simple et variante en kg/g/l/ml/u, panier, fusion de lignes, checkout multi-coopératives, réservation, ajustement, quarantaine, inventaire physique, factures et historiques.

## État de livraison

Cet audit décrit le code observé et la correction nécessaire. Il ne déclare pas la refonte implémentée ni testée. Aucun changement de données historiques ne doit être exécuté avant que la migration de normalisation et ses tests soient présents. Toute implémentation reste sur `feature/Marketplace` ; aucune fusion vers `main`.


## Complément d'audit — fiche produit et accès des rôles

- La route back-office des produits est commune aux rôles autorisés, mais `ProductPolicy` autorisait la lecture uniquement à Root, super_admin affecté et cooperative_admin. Le rôle `user` était refusé même lorsque sa coopérative correspondait à celle du produit.
- La fiche `backoffice.products.show` utilisait uniquement le layout admin et n'avait pas de présentation unifiée de type carte commerciale. Les unités de produit/variante étaient encore libellées « unité de stock » dans les formulaires.
- Correction de la première tranche : autoriser explicitement `user` à consulter les produits de sa propre coopérative avec `products.view`, sans ouvrir create/update/delete/restore ; adapter la fiche à `layouts.user` pour ce rôle et conserver `layouts.admin` pour cooperative_admin ; afficher photo principale, conditionnement par pièce, prix, variantes et état du stock en pièces.
- Les stocks dont `unit_code` n'est pas encore `u` sont désormais affichés en pièces sur la fiche produit avec une mention du code historique à normaliser. La migration changera uniquement le code unité, après vérification que les quantités historiques sont entières.
- Les routes GET index/show sont exposées dans le groupe `super_admin, cooperative_admin, user` ; les routes create/store/edit/update/delete et variantes restent dans le groupe `super_admin, cooperative_admin`. Les contrôles d'accès coopératifs et policies restent appliqués.

### Reste à auditer / livrer avant clôture

- Vérifier en local avec `php artisan route:list --name=backoffice.products` que les GET index/show sont disponibles pour `user`, et que les routes d'écriture restent limitées à `super_admin, cooperative_admin`.
- Ajouter les tests de rendu de la fiche et de l'index dans le layout User et vérifier la photo principale avec un média réel.
- Finir l'audit des services et DTOs Products → Inventory, des commandes, du panier, des réceptions, des mouvements, des comptages, seuils, quarantaine, factures et rapports.
- Le calcul `available_pieces` a été corrigé dans `InventoryStockQueryService` ; un test de workspace couvre désormais un stock de 200 flacons de 500 ml affiché comme 200 pièces.
- Créer la migration de normalisation des codes unité vers `u` après inventaire des lignes ; vérifier l'absence de quantité fractionnaire et ne faire aucune conversion arithmétique.
- Ajouter tests dédiés pour user lecture seule, user hors coopérative refusé, cooperative_admin lecture et écriture autorisées selon permissions, photo principale, variantes, stock simple et variantes.
- Exécuter les tests ciblés, Pint et la suite complète en local Laragon avant de déclarer le lot terminé.


## Vérification du schéma et des migrations

### Products
- `2026_10_23_081620_create_products_table` crée l'identité, l'appartenance à la coopérative, le slug actif unique, les états et les colonnes d'audit.
- `2026_10_23_081643_create_product_variants_table` crée les variantes rattachées au produit, l'unicité du libellé actif et les champs d'audit.
- `2026_11_18_000005_create_product_units_and_attach_to_products` ajoute `product_units` et `unit_id` sur produit/variante : cette unité est à conserver comme unité de contenu.
- `2026_12_05_000001_add_reference_value_to_products_and_variants` ajoute `reference_value DECIMAL(12,3)` nullable. Les validations applicatives exigent un entier positif pour les nouvelles fiches ; les fiches historiques nulles doivent être identifiées et complétées explicitement, sans valeur inventée.
- Aucun nouveau champ de schéma Product n'est requis pour la fiche commune et l'affichage du conditionnement : les champs `unit_id` et `reference_value` existent déjà. La normalisation du stock relève du domaine Inventory, pas d'une conversion de ces données commerciales.

### Inventory — tables à normaliser dans une migration dédiée
- `inventory_stocks.unit_code` : passer à l'unité canonique `u`, sans modifier les soldes.
- `inventory_movements.unit_code` : passer à `u`, sans modifier les deltas ni les balances JSON.
- `inventory_reservation_items.unit_code` : passer à `u`, sans modifier les quantités réservées.
- Les tables `inventory_quarantines`, `inventory_quarantine_authorizations`, `inventory_reservation_allocations`, `inventory_count_items`, `inventory_count_item_events`, `inventory_stock_thresholds`, `inventory_threshold_histories` et `inventory_alert_episodes` stockent des quantités rattachées à un `stock_id` sans unité autonome ; leur sémantique devient pièces via le stock parent.
- Les colonnes `DECIMAL(15,3)` sont conservées pour compatibilité, mais un précontrôle doit bloquer la migration si une quantité, un delta ou un seuil contient une fraction. Ne jamais arrondir silencieusement.
- **Aucune division par `reference_value` ne doit être effectuée** : le flux checkout transmet déjà `quantity` directement à Inventory et les réservations comptent les articles. Correction confirmée au HEAD du 7 décembre : InventoryStockQueryService ne divise plus par reference_value. Il convertit uniquement l'échelle technique milli en nombre de pièces (`available / 1000`) et affiche reference_value séparément dans le libellé produit. Aucune conversion contenu → stock n'est appliquée.
- Les snapshots commerciaux Orders gardent `unit` et `reference_value` (ex. 500 ml) ; seuls les codes d'unité du ledger Inventory deviennent `u`.
 
### Sécurité et routes
- `ProductPolicy` : user lit uniquement les produits de sa coopérative avec `products.view`. Les opérations d'écriture restent interdites à user ; cooperative_admin et super_admin restent soumis à leurs permissions et périmètres.
- `routes/web.php` : GET index/show produits sont dans le groupe de rôles `super_admin, cooperative_admin, user`; les routes create/store/edit/update/delete, réactivation, restauration et gestion des variantes restent dans le groupe `super_admin, cooperative_admin`.
- La fiche réutilise `MediaPolicy.view` pour la photo principale ; user peut voir les images des produits de sa coopérative, sans téléversement ni modification.

### Vérification de la première tranche
- Tests ajoutés dans `ProductViewsTest` : index/fiche user en lecture seule, interdiction create/edit, refus d'un produit d'une autre coopérative.
- Test ajouté dans `InventoryWorkspaceTest` : 200 articles d'un conditionnement 500 ml doivent être présentés comme 200 pièces, sans division par 500.
- Test ajouté dans `ProductAuthorizationTest` : user autorisé à voir un produit de sa propre coopérative.
- Ces tests sont ajoutés au dépôt, mais n'ont pas été exécutés dans l'environnement Laragon de l'utilisateur.

## Rectification documentaire — précision de reference_value — 7 décembre 2026

La règle du code actuel est confirmée par ProductReferenceValue::normalize() : toutes les valeurs de référence sont des entiers strictement positifs, y compris pour g et ml. Les décimales sont rejetées par validation ; le type SQL DECIMAL(12,3) est conservé pour compatibilité et la normalisation stocke une représentation avec .000. Les quantités de stock restent des entiers de pièces avec unité canonique u.

Les anciennes phrases de cet audit qui disent « valeur de référence validée comme entier » sont correctes ; toute documentation contradictoire autorisant les fractions g/ml doit être corrigée.


## Addendum — verrouillage du changement d'unité — 7 décembre 2026

Un défaut a été trouvé dans ProductService et ProductVariantService : l'ancien garde bloquait la modification de reference_value après stock, mais ne bloquait pas systématiquement le changement de unit_id lorsque la valeur numérique restait identique. Le code a été corrigé : toute modification de unit_id après existence d'un enregistrement InventoryStock est refusée, séparément de la règle de modification de reference_value. Des tests de service ont été ajoutés pour les produits simples et les variantes. Résultats locaux en attente après récupération de la branche.


## Addendum de vérification du calcul des pièces — 7 décembre 2026

Le passage historique qui signalait une division de available par reference_value est obsolète au HEAD actuel. Le code app/Domains/Inventory/Services/Stock/InventoryStockQueryService.php calcule les pièces à partir de la quantité interne en millièmes (`available / 1000`) et affiche la valeur de référence comme contenu par pièce, sans division par reference_value. Le rapport d'audit actuel est docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md.


## Addendum calcul centralisé — 7 décembre 2026

InventoryStock::availablePieces() centralise le calcul de disponibilité en pièces entières. InventoryStockQueryService et les tableaux Produits back-office/Root réutilisent cette méthode ; les anciennes conversions milli/affichage décimal ont été retirées. Les tests vérifient la formule (200 en main, réservations/quarantaine = 193 disponibles), le comptage actif et le rejet des fractions.
