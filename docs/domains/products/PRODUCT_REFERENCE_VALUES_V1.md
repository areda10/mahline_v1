# Valeur de référence des produits — V1

## Règle métier

La valeur de référence décrit le poids, le volume ou le format commercial d'un article. Elle est distincte de la quantité de stock et de la quantité commandée.

- Produit simple : la valeur de référence est portée par `products.reference_value`.
- Produit avec variantes : chaque variante porte sa propre valeur dans `product_variants.reference_value`. Le produit parent ne porte ni unité ni valeur de référence.
- L'unité reste portée par `unit_id` sur le produit simple ou sur chaque variante.

## Validation des valeurs de référence

Toutes les unités V1 acceptent exclusivement une valeur entière strictement positive :

| Unité | Valeur de référence |
|---|---|
| `kg` | Entier positif |
| `g` | Entier positif |
| `l` (`L`) | Entier positif |
| `ml` | Entier positif |
| `u` | Entier positif |

Exemples valides : `1 kg`, `500 g`, `250 ml`, `1 L`, `2 u`.

Exemples invalides : `1.5 kg`, `500.5 g`, `250.125 ml`, `0.5 L`, `2.5 u`.

La colonne de persistance peut conserver son type décimal historique (`DECIMAL(12,3)`) pour compatibilité avec les données et migrations existantes ; cela ne signifie pas que les fractions sont autorisées. La validation métier rejette toute valeur non entière, sans arrondi silencieux. Les nouvelles créations exigent une valeur de référence. La migration laisse la colonne nullable pour préserver les enregistrements historiques ; les anciennes fiches peuvent donc nécessiter une mise à jour.

## Quantités de stock, panier et commande

Toutes les quantités sont des nombres entiers positifs ou nuls selon l'opération :

- stock physique, réservé, disponible et en quarantaine : entiers ;
- quantité du panier : entier ;
- quantité commandée : entier ;
- mouvements et comptages Inventory : entiers.

Aucune fraction n'est acceptée, quelle que soit l'unité (`kg`, `g`, `l`, `ml`, `u`). Aucune conversion automatique d'unité n'est effectuée. Une commande de 2 bouteilles de 500 ml correspond à une quantité de 2 articles, et non à 1 000 ml.

La valeur de référence d'un produit ou d'une variante ne peut plus être modifiée après l'initialisation de son stock, selon le même garde-fou que l'unité. Les anciennes fiches dont la valeur est encore nulle peuvent être renseignées sans modifier une valeur commerciale déjà établie.

## Règle d'affichage

Les valeurs de référence et les quantités sont affichées comme des nombres entiers, sans décimales et sans zéros décimaux, dans tous les écrans et documents : catalogue, fiche produit, panier, checkout, commandes, factures, reçus, vues Inventory et rapports PDF.

Exemples d'affichage : `1 kg`, `500 g`, `250 ml`, `1 L`, `2 u`.

Le formatage ne doit pas arrondir une fraction pour la faire paraître entière : une donnée fractionnaire historique doit être signalée et corrigée explicitement, pas masquée par l'affichage.

## Panier, commande et facture

La valeur de référence est incluse dans le snapshot commercial du panier et de la ligne de commande. Elle participe à l'empreinte commerciale : une modification de contenance ou de poids après ajout au panier est ainsi détectée comme un changement commercial à faire accepter avant le checkout.

Les pages produit, panier, checkout, détail de commande coopérative, historique client et factures affichent la valeur de référence lorsqu'elle est disponible. Les libellés de stock, de comptage, de quarantaine et les rapports Inventory l'affichent également pour distinguer les formats.

## Implémentation et alignement requis

- Migration : `2026_12_05_000001_add_reference_value_to_products_and_variants`.
- Validation centralisée : `ProductReferenceValue`.
- Persistance : `ProductService` et `ProductVariantService`.
- Snapshot checkout : `CheckoutProductData`, `SalesCartService`, `OrderCreationService`.
- `ProductReferenceValue` rejette les entrées non entières pour les cinq unités et normalise uniquement la représentation SQL en `.000`.
- Les contrôleurs produits/variantes appliquent une validation entière ; les formulaires utilisent `min=1` et `step=1`.
- `mahline_quantity()` et les scripts du panier/checkout affichent les entiers sans décimales. Une ancienne valeur fractionnaire reste visible sans arrondi silencieux.
- Les vues PDF de facture et de rapport Inventory réutilisent le helper commun. Les tests unitaires et de parcours ont été adaptés ; leur exécution locale dans Laragon reste nécessaire.
