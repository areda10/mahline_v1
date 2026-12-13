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

## Décision complémentaire — stock comptabilisé en pièces (6 décembre 2026)

La règle de référence MAHLINE est désormais explicite : **tout stock est comptabilisé en pièces physiques (`u`)**, quelle que soit l'unité de contenu du conditionnement.

- `unit_id` sur un produit simple ou une variante décrit l'unité de contenu : `kg`, `g`, `l`, `ml` ou `u`.
- `reference_value` décrit la quantité de contenu dans une pièce : par exemple `500` avec l'unité `ml` signifie un flacon de 500 ml.
- La quantité Inventory est toujours un nombre entier de pièces. Les quantités physiques, réservées, disponibles, en quarantaine, les mouvements et les comptages sont exprimés en `u`.
- Le panier et la commande comptent les pièces commandées. L'unité de contenu et la référence restent dans le snapshot commercial afin d'identifier précisément le conditionnement vendu.
- Exemple : 200 pièces d'un produit « Huile d'argan — 500 ml » représentent 200 flacons de 500 ml. Le stock n'est ni 200 ml ni 100 000 ml.

Cette règle remplace toute interprétation antérieure où `inventory_stocks.unit_code` devait être égal à l'unité commerciale du produit. La normalisation technique des soldes et journaux Inventory existants doit être effectuée par migration dédiée, sans conversion arithmétique des quantités entières historiques.

Les libellés des formulaires et écrans doivent distinguer « Unité de contenu » et « Quantité en stock (pièces) ». Aucun écran ne doit présenter `kg`, `g`, `l` ou `ml` comme unité de comptage du stock.

## Addendum rectificatif — valeurs de référence entières — 7 décembre 2026

**Correction faisant foi : toutes les valeurs de référence des cinq unités V1 sont des entiers strictement positifs.** Cela inclut g et ml. L'addendum précédent qui autorisait les décimales pour ces deux unités était erroné et est annulé.

| Unité commerciale | Valeur de référence autorisée |
|---|---|
| kg | Entier positif |
| g | Entier positif |
| L / l | Entier positif |
| ml | Entier positif |
| u | Entier positif |

Exemples : 500 g, 250 ml, 1 kg, 1 L, 2 u. Exemples invalides : 500.5 g et 250.5 ml.

Cette règle est directement confirmée par app/Domains/Products/Services/ProductReferenceValue.php : la validation applique l'expression régulière entière ^[0-9]{1,9}$ et rejette toute décimale, quelle que soit l'unité. Le stockage SQL historique en DECIMAL ne change pas la règle métier ; la valeur normalisée est persistée avec une représentation .000.

Les quantités physiques de stock, panier, commande, réservation, mouvement, comptage et quarantaine restent elles aussi des entiers de pièces. Le grand livre Inventory utilise l'unité canonique u. Il n'y a aucune conversion arithmétique entre quantité de pièces et valeur de référence.


## Décision — changement d'unité commerciale après stock — 7 décembre 2026

L'unité commerciale décrit le contenu d'une pièce et peut être modifiée même après initialisation du stock, pour un produit simple comme pour une variante. Le stock est un nombre de pièces ; le changement d'unité ne convertit ni la quantité en main, ni les réservations, ni les mouvements. Le ledger Inventory conserve l'unité canonique u.

La valeur de référence reste distincte et verrouillée après initialisation du stock. Une modification de contenance/poids nécessite un workflow métier séparé si elle doit être autorisée ultérieurement ; elle n'est pas impliquée automatiquement par le changement d'unité.

Les services ProductService et ProductVariantService ont été corrigés sur feature/Marketplace pour retirer le blocage unit_id tout en gardant le garde-fou reference_value. Le test ProductInventoryUnitGuardTest vérifie que le stock reste inchangé et utilise unit_code = u. Exécution locale des tests ciblés en attente.

Rapport de code complet : docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md.


## Synchronisation avec ProductReferenceValue — 7 décembre 2026

La règle normative est celle du code `ProductReferenceValue::normalize()` : seules les chaînes/chiffres correspondant à `^[0-9]{1,9}$` et strictement supérieurs à zéro sont acceptés, pour kg, g, l, ml et u. La valeur persistée est représentée sous forme `.000` en raison du type SQL historique DECIMAL(12,3). Les casts Eloquent `decimal:3` et les zéros décimaux n'autorisent aucune fraction métier.

Le prix reste distinct de la référence : prix monétaire à deux décimales ; valeur de référence entière. Les quantités de stock et de panier sont des pièces entières. Modifier l'unité commerciale ne convertit pas le stock ; modifier la valeur de référence après initialisation reste interdit par StockUnitChangeGuard. Pour un produit avec variantes, chaque variante possède sa propre unité/référence/prix ; le parent ne porte pas ces champs.


## Addendum — changement d'unité sans modification de référence — 7 décembre 2026

Les services Products conservent désormais la valeur de référence existante lorsqu'une mise à jour ne transmet que `unit_id`. Le changement d'unité ne déclenche pas de recalcul ni de conversion de la valeur de référence. Si une valeur de référence est explicitement fournie, elle reste validée comme entier positif et demeure immuable après initialisation du stock. Les tests Feature Products couvrent le changement d'unité après stock sans renvoyer la référence.


## Confirmation métier et audit source — 10 décembre 2026

La règle ci-dessus est la règle unique en vigueur : `g` et `ml` sont également des unités à référence entière. Aucun cas particulier décimal n'est autorisé pour ces unités.

Contrôles source vérifiés sur `feature/Marketplace` :
- `ProductReferenceValue::normalize()` accepte uniquement une chaîne entière positive (1 à 9 chiffres) pour les cinq codes d'unité ;
- `ProductController` valide la référence par la règle HTTP `integer`, pour les produits simples comme pour chaque variante créée ;
- `ProductVariantController` applique également `integer|min:1|max:999999999` ;
- `ProductService` et `ProductVariantService` repassent par le normaliseur métier avant persistance ;
- les formulaires Blade utilisent `type="number"`, `min="1"` et `step="1"`.

La colonne SQL et les casts `decimal:3` restent une contrainte de compatibilité historique. La valeur persistée `.000` est une représentation technique et ne doit jamais être interprétée comme une autorisation de saisie décimale. Les tests de référence Products couvrent le rejet des fractions pour les cinq unités ; les tests HTTP doivent rester exécutés dans l'environnement local avant de déclarer la validation globale terminée.
