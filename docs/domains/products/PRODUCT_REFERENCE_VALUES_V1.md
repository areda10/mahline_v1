# Valeur de référence des produits — V1

## Règle métier

La valeur de référence décrit le poids, le volume ou le format commercial d'un article. Elle est distincte de la quantité de stock et de la quantité commandée.

- Produit simple : la valeur de référence est portée par `products.reference_value`.
- Produit avec variantes : chaque variante porte sa propre valeur dans `product_variants.reference_value`. Le produit parent ne porte ni unité ni valeur de référence.
- L'unité reste portée par `unit_id` sur le produit simple ou sur chaque variante.

## Validation

| Unité | Valeur de référence |
|---|---|
| `kg` | Entier positif |
| `L` (`l`) | Entier positif |
| `u` | Entier positif |
| `g` | Valeur positive, jusqu'à 3 décimales |
| `ml` | Valeur positive, jusqu'à 3 décimales |

Exemples : `1 kg`, `500.5 g`, `250.125 ml`, `1 L`, `1 u`.

La valeur est stockée dans une colonne `DECIMAL(12,3)`. Les nouvelles créations exigent une valeur de référence. La migration laisse la colonne nullable pour préserver les enregistrements historiques ; les anciennes fiches peuvent donc nécessiter une mise à jour.

## Quantités et stock

La valeur de référence d'un produit ou d'une variante ne peut plus être modifiée après l'initialisation de son stock, selon le même garde-fou que l'unité. Les anciennes fiches dont la valeur est encore nulle peuvent être renseignées sans modifier une valeur commerciale déjà établie.\n\n## Règle d'affichage

La présentation des valeurs de référence et des quantités doit rester cohérente dans les écrans, le panier, le checkout, les commandes, les factures et les rapports PDF. Le helper commun `mahline_quantity()` applique le format selon le code unité :

- `kg`, `g`, `L` (`l`) et `ml` : exactement trois décimales, sans suppression des zéros finaux ;
- `u` : nombre entier, sans décimales ;
- les quantités de stock, de panier et de commande restent des nombres entiers d'articles commerciaux ; le format d'affichage dépend toutefois du code unité selon les règles ci-dessus.

Exemples d'affichage : `1.000 kg`, `500.500 g`, `250.125 ml`, `1.000 L`, `2 u`.

La valeur de référence ne modifie pas les règles de quantité :

- le stock reste une quantité entière d'articles commerciaux ;
- la quantité du panier et la quantité commandée restent entières ;
- une commande de 2 bouteilles de 500 ml correspond à une quantité de 2, et non de 1 000 ml.

## Panier, commande et facture

La valeur de référence est incluse dans le snapshot commercial du panier et de la ligne de commande. Elle participe à l'empreinte commerciale : une modification de contenance ou de poids après ajout au panier est ainsi détectée comme un changement commercial à faire accepter avant le checkout.

Les pages produit, panier, checkout, détail de commande coopérative, historique client et factures affichent la valeur de référence lorsqu'elle est disponible. Les libellés de stock, de comptage, de quarantaine et les rapports Inventory l'affichent également pour distinguer les formats.

## Implémentation

- Migration : `2026_12_05_000001_add_reference_value_to_products_and_variants`
- Validation centralisée : `ProductReferenceValue`
- Persistance : `ProductService` et `ProductVariantService`
- Snapshot checkout : `CheckoutProductData`, `SalesCartService`, `OrderCreationService`

Le test unitaire `tests/Unit/Core/Helpers/MahlineQuantityTest.php` couvre les trois décimales des unités de masse et de volume, l'affichage entier de `u` et le repli des unités inconnues. Les tests sont présents dans le dépôt ; leur exécution locale dans Laragon reste nécessaire avant de déclarer la fonctionnalité validée.
