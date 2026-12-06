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
- Le formulaire Produit appelle encore ce champ « Unité de stock » : libellé métier incorrect à remplacer par « Unité de contenu / conditionnement ».
- Le formulaire Variante présente le même libellé incorrect.
- Les règles d'autorisation ProductPolicy protègent l'accès au produit ; elles ne définissent pas l'unité de stock. Leur périmètre d'accès doit être conservé.

### Inventory
- `InventoryStockService` vérifie actuellement que `inventory_stocks.unit_code` correspond à l'unité commerciale Products.
- Le stock est déjà validé en quantités entières (les fractions sont rejetées), mais son code unité est encore `kg`, `g`, `l`, `ml` ou `u` selon le produit.
- `inventory_stocks`, mouvements, réservations et comptages conservent des colonnes décimales à trois chiffres pour compatibilité ; la règle métier doit rester entière.
- Les écrans et options d'Inventory présentent actuellement l'unité commerciale comme unité du stock.
- La disponibilité doit rester un nombre de pièces : stock physique moins réservations et quarantaine, plus stock de quarantaine autorisé, moins réservations de quarantaine.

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
4. Ajouter une migration de normalisation des codes d'unité des soldes, mouvements, réservations et autres journaux Inventory existants vers `u`. Les quantités historiques sont déjà contraintes à l'entier ; ne pas multiplier/diviser les valeurs.
5. Garder dans Sales/Orders l'unité commerciale et la référence de conditionnement dans les snapshots, mais afficher et traiter les quantités commandées comme des pièces.
6. Mettre à jour formulaires, fiches produit, variantes, boutique, panier, checkout, commandes, factures, réception, inventaire physique et rapports.
7. Auditer les routes, contrôleurs, FormRequests/validations et ProductPolicy : conserver les scopes coopératifs et les permissions actuels ; adapter les validations seulement si elles mélangent quantité de contenu et quantité de pièces.
8. Ajouter des tests de non-régression : produit simple et variante en kg/g/l/ml/u, panier, fusion de lignes, checkout multi-coopératives, réservation, ajustement, quarantaine, inventaire physique, factures et historiques.

## État de livraison

Cet audit décrit le code observé et la correction nécessaire. Il ne déclare pas la refonte implémentée ni testée. Aucun changement de données historiques ne doit être exécuté avant que la migration de normalisation et ses tests soient présents. Toute implémentation reste sur `feature/Marketplace` ; aucune fusion vers `main`.
