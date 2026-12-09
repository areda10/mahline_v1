# Products V1 — audit d'implémentation

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie du code central, migrations, tests et vues ; audit complet des routes/vues et des contrats Inventory/Sales à poursuivre

## 1. Responsabilité

Products possède les fiches produits, les variantes, les unités commerciales, les prix, les valeurs de référence, le cycle de vie des produits/variantes et les données de lecture nécessaires au checkout et à l'inventaire. Il ne possède pas les catégories (Categories), catalogues (Catalog), stocks/réservations (Inventory), médias (Media), commandes (Orders) ni panier/checkout (Sales).

## 2. Modèles et relations

### Product

Table products : ULID, cooperative_id, product_type, name, slug, description, price, currency, unit_id nullable, reference_value nullable, is_active, translations JSON, audit columns, timestamps, soft delete. Le slug actif est unique par coopérative via active_slug calculé.

Relations : Cooperative, ProductUnit, variants, categories (category_product), catalogs (catalog_product), media, images, primaryImage et documents.

### ProductVariant

Table product_variants : appartient à un Product ; label, normalized_label, SKU nullable, price, unit_id, reference_value, attributes JSON, is_active, audit columns, timestamps et soft delete. Le label normalisé est unique parmi les variantes actives d'un produit via active_normalized_label.

### ProductUnit

Table product_units ; codes V1 autorisés par ProductUnit::V1_CODES : kg, g, l, ml, u. Les unités sont un référentiel partagé ; leur disponibilité est contrôlée par is_active. Le seed initial est ProductUnitSeeder.

## 3. Deux types de produits

- simple : le produit porte prix, unité commerciale et valeur de référence ; il ne doit pas porter de variantes.
- variant : le parent ne porte ni unité, ni prix de vente, ni valeur de référence ; il doit avoir au moins une variante à la création. Chaque variante porte son prix, son unité et sa valeur de référence.

La conversion d'un produit simple déjà doté d'une unité/stock en produit avec variantes ne se fait pas par une simple modification de product_type : le service refuse l'ajout de variantes à un parent portant une unité. Le transfert de stock éventuel doit être orchestré par Inventory.

## 4. Règle commerciale des unités et valeurs de référence

Unités commerciales autorisées : kg, g, l, ml, u.

La valeur de référence est un entier strictement positif pour toutes les unités, sans exception :
- 500 ml : référence 500 ;
- 250 g : référence 250 ;
- 1 kg : référence 1 ;
- 2 L : référence 2 ;
- pièce : référence entière.

ProductReferenceValue::normalize() accepte uniquement une chaîne de chiffres entiers positifs jusqu'à 9 chiffres et retourne une représentation à trois décimales (.000) pour la compatibilité de stockage. Les casts Eloquent DECIMAL(12,3) et la colonne SQL DECIMAL ne signifient pas que des fractions sont permises par les règles métier. 500.5 g et 250.5 ml sont invalides.

La valeur de référence décrit le contenu d'une pièce commerciale. Elle ne convertit pas les quantités de stock, de panier ou de commande. Les quantités de stock et de vente restent des nombres entiers de pièces. Inventory conserve son ledger canonique unit_code=u.

## 5. Prix

Les prix sont positifs, avec au maximum deux décimales. Le produit simple porte son prix ; le produit variant porte un prix par variante. Le code fixe la devise du produit à MAD lors de la création. Le format de stockage/affichage attendu est deux décimales, par exemple 20.00 MAD/DH. Les paramètres de taxe sont ailleurs (CooperativeSettings/Finance) et ne doivent pas être confondus avec le prix unitaire produit.

## 6. Règles d'immutabilité liées au stock

ProductService et ProductVariantService utilisent StockUnitChangeGuard :
- le changement d'unité commerciale reste autorisé même après initialisation du stock ; il ne convertit ni la quantité de pièces, ni les réservations, ni les mouvements ;
- la valeur de référence ne peut plus être modifiée après initialisation du stock correspondant ;
- le stock est exprimé en pièces et aucune conversion n'est appliquée lors d'un changement de contenu/unité ;
- la valeur de référence, elle, reste verrouillée après initialisation du stock ;
- les variantes sont des stockables indépendants.

La conversion produit simple → produit variant doit être traitée par le workflow Inventory de transfert atomique, pas par le formulaire Product.

## 7. Cycle de vie

ProductService prend en charge création, mise à jour, suppression logique, restauration, réactivation, résolution checkout et résolution d'options d'inventaire. ProductVariantService gère création, modification, activation/désactivation, suppression/restauration et unicité du label actif.

Les changements sont transactionnels et journalisés via AuditWriter lorsque l'acteur est fourni. Les produits/variantes inactifs ou supprimés restent lisibles pour certains contrôles historiques de panier/checkout, mais ne doivent pas être proposés comme disponibles à l'achat.

La création d'un produit vérifie les catégories disponibles dans le périmètre de la coopérative et les catalogues appartenant à cette même coopérative. Un produit créé sans catégorie active est désactivé.

## 8. Autorisations

ProductPolicy exige un compte autorisé et les permissions products.* :
- super_admin_root : toutes les coopératives ;
- super_admin : uniquement les coopératives affectées ;
- cooperative_admin : uniquement sa coopérative ;
- user : peut consulter les produits de sa coopérative si products.view, mais ne reçoit pas les permissions de gestion ;
- customer : pas de gestion back-office via ProductPolicy.

Les contrôleurs Root sont dans Identity/SuperAdminRoot ; les contrôleurs coopératifs sont dans Products. Les actions de variante héritent de l'autorisation update du produit parent et vérifient l'appartenance de la variante à ce produit.

## 9. Marketplace et checkout

ProductStorefrontController n'expose que les produits actifs appartenant à une coopérative active et approuvée marketplace. Les catégories affichées sont actives et globales ou appartiennent à une coopérative active/approuvée. Les fiches produit directes et produits associés appliquent la même règle de publication.

Le storefront ne présente un produit simple que si l'unité et le prix sont définis et qu'il n'a pas de variantes ; pour les produits avec variantes, il exige des variantes actives avec unité et prix disponible. Les contrôles de disponibilité au checkout restent réexécutés côté serveur via CheckoutCatalog/ProductService ; ne pas traiter la visibilité storefront comme une autorisation d'achat.

## 10. Liaisons inter-domaines

| Domaine | Liaison | Responsabilité |
|---|---|---|
| Cooperatives | cooperative_id / Cooperative | propriétaire du produit et portée d'accès |
| Categories | category_product / Category | classification et visibilité des produits |
| Catalog | catalog_product / Catalog | regroupement commercial |
| Media | relation polymorphique / Media | images principales, galeries, documents |
| Inventory | InventoryStockableData + StockUnitChangeGuard | résolution des stockables et protection de l'unité/référence |
| Sales / Orders | CheckoutCatalog + CheckoutProductData | résolution prix, variante, unité, état pour panier/checkout |
| Audit | AuditWriter | journalisation des opérations produit et variantes |

## 11. Tests et interface présents

L'arbre comprend des tests Feature pour contrôleurs, storefront, variantes, lifecycle, relations coopératives, unités, références, routes et vues ; des tests Framework pour modèles, factories, policy, repositories, sécurité, relations, services et seeder ; un test Unit dédié ProductReferenceValue.

Les vues back-office couvrent liste, création, édition, détail, images et variantes ; les vues Root sont dans super-admin-root/cooperatives/products ; le storefront possède index et show. L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 ; aucun résultat d'exécution nouveau n'est affirmé pour cette passe.

## 12. Écarts et contrôles ouverts

1. Vérifier sur MySQL vierge les migrations produits, variantes, unités, prix, product_type et reference_value, y compris colonnes calculées et index uniques.
2. Vérifier l'initialisation et le seed des cinq unités V1 et la cohérence de leurs labels/dimensions.
3. Vérifier les formulaires Root/back-office et toutes les vues de variante pour la règle de référence entière ; aucune validation client ne doit remplacer ProductReferenceValue côté serveur.
4. Vérifier que le changement d'unité conserve la quantité en pièces (ledger canonique u) et que seule la valeur de référence reste verrouillée après initialisation du stock.
5. Vérifier le transfert Inventory lors de toute conversion d'un produit simple en variantes ; ne pas inventer une conversion automatique par unité.
6. Vérifier que les produits désactivés faute de catégorie active ne sont pas réactivés automatiquement lors de la réactivation d'une catégorie.
7. Vérifier les surfaces Sales/Orders : panier ancien, changement prix/unité, variante inactive/supprimée, retrait de publication coopérative et checkout direct.
8. Vérifier le stockage privé des médias, les limites d'images, le choix de l'image principale et les documents selon docs/domains/products/PRODUCT_IMAGES_V1.md.
9. Les casts DECIMAL:3 sont une représentation de stockage historique ; garder les validations strictes entières et éviter de déduire les règles métier du type SQL.

## 13. Références et épuration

- Ce rapport est la cartographie d'implémentation Products.
- docs/domains/products/PRODUCT_REFERENCE_VALUES_V1.md reste la référence de la règle métier des valeurs de référence.
- docs/domains/products/PRODUCT_IMAGES_V1.md reste la référence des médias produit.
- Les règles de stock, de panier, de checkout et de publication restent dans Inventory, Sales, Orders et Cooperatives.

Aucun code, migration, produit ou variante n'a été supprimé dans cette passe.


## 14. Concordance des unités et affichage du stock — 7 décembre 2026

Les unités commerciales V1 sont kg, g, l (affiché L), ml et u. ProductReferenceValue impose une valeur de référence entière strictement positive pour toutes ces unités ; DECIMAL(12,3) et le cast decimal:3 ne sont que des représentations de stockage historiques. Un produit simple porte unit_id/reference_value/price ; un produit de type variant porte ces champs uniquement sur ses variantes, le parent ne portant ni unité ni prix.

Le stock est une quantité physique de pièces, indépendamment du contenu commercial de chaque pièce. ProductService et ProductVariantService autorisent le changement de unit_id même après initialisation du stock, sans convertir le stock, les réservations ou les mouvements. La valeur de référence reste verrouillée après initialisation.

Les deux écrans de produits (back-office coopératif et Root) utilisent désormais InventoryStock::availablePieces() et affichent des entiers. InventoryStockQueryService utilise la même méthode pour available_quantity/available_pieces et compare les seuils comme des nombres de pièces entiers. La méthode refuse les valeurs fractionnaires au lieu de les arrondir/tronquer. Test ajouté : tests/Framework/Domains/Inventory/Models/InventoryStockAvailabilityTest.php.



### Vérification des tableaux de stock — 7 décembre 2026

Deux tests Feature supplémentaires vérifient les deux interfaces Produits : back-office coopératif et Root. Avec une quantité en main de 200 pièces, réservations/quarantaine prises en compte, les deux contrôleurs doivent transmettre la chaîne entière 193 au tableau ; aucune décimale ni conversion millième ne doit apparaître. Ces tests doivent être exécutés localement après pull.


## 15. Correction de cohérence unité commerciale / stock — 7 décembre 2026

L'audit a trouvé une contradiction entre les tests ProductInventoryUnitGuardTest (qui attendent qu'un changement d'unité soit permis sans conversion) et les services ProductService/ProductVariantService (qui le refusaient). Le besoin métier établi est de permettre de modifier l'unité commerciale de contenu tout en conservant les quantités physiques en pièces.

Correctif publié sur feature/Marketplace : suppression du blocage unit_id dans ProductService et ProductVariantService. Le contrôle de StockUnitChangeGuard reste actif pour empêcher la modification de reference_value après initialisation du stock. Les tests ont été alignés sur unit_code = u pour respecter le ledger Inventory canonique. Aucun calcul de conversion n'est effectué.

État des tests : les tests ciblés existent mais doivent être exécutés localement après pull ; aucun résultat d'exécution n'est revendiqué pour ces commits.


## Addendum de revue des services et du storefront — 7 décembre 2026

### Structure réelle des produits

- 16 fichiers PHP dans app/Domains/Products et 27 fichiers de tests dédiés (12 Feature, 14 Framework, 1 Unit).
- Un produit est créé soit `simple`, soit `variant`. Le type est définitif. Un produit simple porte prix, unité commerciale et valeur de référence ; un parent de type variant ne porte ni prix ni unité ni référence. Chaque variante porte son propre prix, unité et valeur de référence.
- Un produit variant doit être créé avec au moins une variante. La conversion ultérieure d'un produit simple en produit variant n'est pas un simple changement de type : si le produit simple porte un stock, le transfert doit être traité par Inventory avant toute création de variantes.
- Les unités V1 sont kg, g, l (affiché L), ml et u. ProductReferenceValue valide strictement un entier positif (1 à 9 chiffres) pour les cinq unités ; le cast DECIMAL(12,3) ne change pas cette règle.
- Le changement de unit_id est permis sans convertir le stock en pièces, les réservations ou les mouvements. La valeur de référence est protégée après initialisation du stock par StockUnitChangeGuard. Pour un produit variant, l'unité se trouve sur la variante, jamais sur le parent.
- Les variantes actives d'un même produit ont des libellés normalisés uniques. L'index unique sur active_normalized_label protège les écritures concurrentes. Les variantes inactives ou supprimées logiquement ne réservent pas le libellé.

### Lifecycle, autorisations et publication

- ProductPolicy autorise Root, super_admin affecté et cooperative_admin dans son périmètre pour les opérations autorisées. Le rôle user peut consulter les produits de sa coopérative mais ne peut pas les modifier ; customer n'accède pas au back-office produits.
- La réactivation d'un produit exige au moins une catégorie active globale ou de sa coopérative. La restauration d'un produit supprimé ne restaure pas automatiquement ses variantes ; elle laisse le produit inactif si aucune catégorie active n'est associée.
- Le storefront ne montre que les produits actifs d'une coopérative active et approuvée Root (`marketplace_published_at` non nul), avec unité et prix valides, et soit un produit simple sans variantes, soit au moins une variante active vendable. Les catégories affichées doivent être actives.
- Le service ProductService est aussi le port CheckoutCatalog. Il résout les produits/variantes y compris supprimés/inactifs pour que Sales puisse invalider proprement un ancien panier ; cette lecture historique n'est pas une autorisation de vendre le produit.
- Les relations Catalog, Categories, Media et Inventory sont utilisées en lecture/association ; Product reste propriétaire du produit et de ses variantes.

### Données et migrations

- Les tables produits/variantes ont ULID, soft delete, colonnes audit et slug actif unique par coopérative ; product_variants possède active_normalized_label unique par produit.
- ProductUnit est un référentiel de cinq unités, attaché au produit simple ou à chaque variante.
- La migration 2026_11_25_000001 déplace les anciens prix/unités parents vers les variantes avant de remettre price/unit_id du parent à NULL. Son down() ne restaure volontairement pas les anciennes données : les prix et unités variantes peuvent désormais différer.
- La migration 2026_12_05_000001 ajoute reference_value en DECIMAL(12,3) ; ProductReferenceValue impose les entiers et normalise la représentation en .000.

### Nettoyage et contrôles ouverts

Le présent audit est la référence unique de l'implémentation Products. PRODUCT_REFERENCE_VALUES_V1.md conserve la règle entière et le modèle de stock en pièces ; PRODUCT_IMAGES_V1.md conserve uniquement la galerie et la visibilité des médias. Les détails Inventory, Catalog, Categories, Sales et Orders ne sont pas recopiés ici.

Points restant à valider : tests Products après les derniers correctifs, tests MySQL des index calculés et unicités concurrentes, transfert Inventory lors de conversion simple→variantes, QA des vues Root/back-office/storefront et cohérence complète des snapshots checkout.


## Addendum — audit croisé Products / Inventory / Root — 7 décembre 2026

### Vérifications de code et liaisons

Le parcours Products a été relu sur les 16 fichiers PHP du domaine, les 27 fichiers de tests dédiés, les migrations produits/variantes/unités/prix/traductions/références, les routes et les vues coopératives/Root/storefront. Les contrats observés sont :
- Products fournit `CheckoutCatalog` à Sales et les données de résolution de stock à Inventory via `InventoryStockableData`.
- Products consomme `StockUnitChangeGuard` de Shared pour protéger la valeur de référence après initialisation du stock.
- Products lit Categories, Catalog, Cooperatives et Media ; ces domaines restent propriétaires de leurs données.
- Sales reçoit des snapshots de résolution et ne devient pas propriétaire des fiches ou variantes.
- Le storefront impose coopérative active et publiée par Root, produit actif, unité/prix valides et variante active vendable si le produit est à variantes. Un catalogue actif n'est pas exigé.

### Correctifs réalisés dans cette passe

1. **Unité modifiée sans renvoyer la référence** : ProductService et ProductVariantService n'exigeaient une nouvelle valeur de référence dès que l'unité changeait. Les services ne normalisent désormais la référence que lorsqu'elle est explicitement fournie. Un changement d'unité seul conserve la référence existante ; le garde-fou interdit toujours sa modification après stock.
2. **Tests contradictoires** : deux tests Framework conservaient l'ancienne règle « unité immuable après stock », alors que la règle validée autorise le changement sans conversion. Ils vérifient maintenant l'autorisation du changement et la conservation de la référence.
3. **Calcul de stock sur la fiche back-office** : ProductController::show reproduisait la formule de disponibilité avec des flottants. Il délègue maintenant à `InventoryStock::availablePieces()` et conserve un indicateur de quantité historique à vérifier si la méthode rejette une ligne fractionnaire. Les tableaux Root/back-office et la fiche utilisent ainsi la même formule propriétaire Inventory.
4. **Traductions de contenu dans Root** : le formulaire et le contrôleur Root n'acceptaient pas les traductions ar/en alors que le back-office coopératif les gérait et que Product possède le champ JSON. Root peut maintenant créer/modifier ces traductions avec les mêmes règles de validation. Les libellés Root distinguent désormais unité de contenu et quantité de stock.

### Limites conservées

- La migration conserve `DECIMAL(12,3)` et les casts decimal:3 pour compatibilité ; la règle métier reste entière positive pour kg, g, L, ml et u.
- Les colonnes calculées et index d'unicité doivent encore être validés sur MySQL réel, notamment les collisions concurrentes de slug et de libellé de variante.
- Le transfert simple → variantes avec stock reste un workflow Inventory séparé ; le service refuse la conversion implicite.
- La QA navigateur des espaces Root, cooperative_admin, user et storefront, ainsi que la recette Media/VPS, restent à effectuer.
- Les tests Products et Pint doivent être exécutés localement après pull ; aucun résultat d'exécution locale n'est affirmé dans cet addendum.

Le présent rapport demeure la référence technique Products. Les règles de référence restent dans `PRODUCT_REFERENCE_VALUES_V1.md`, la galerie dans `PRODUCT_IMAGES_V1.md`, et les règles de stock dans l'audit Inventory.


### Point de frontière — pivots Categories et Catalog

ProductService valide puis synchronise directement les relations `category_product` et `catalog_product` pendant la création/mise à jour d'un produit. Categories::CategoryService modifie également `category_product` lors de la suppression de branches ; Catalog::CatalogService gère `catalog_product` via addProduct/removeProduct. Les données des pivots sont documentées comme appartenant à Categories et Catalog, mais aucun contrat public dédié ne porte actuellement les synchronisations déclenchées depuis le formulaire Product. Le fonctionnement et les contrôles d'appartenance sont testés ; la contractisation de ces mutations réciproques reste une dette d'architecture à traiter sans casser les formulaires existants ni les événements Audit.


## Addendum — correction du garde d'unité des variantes — 9 décembre 2026

### Diagnostic

Le test `ProductInventoryUnitGuardTest` confirmait le contrat commercial : changer l'unité de contenu d'une pièce ne convertit pas le stock, car le ledger Inventory reste exprimé en pièces (`unit_code = u`). `ProductService` respectait déjà ce contrat pour les produits simples, mais `ProductVariantService::update()` conservait un blocage `unit_id` après création d'un stock. Ce garde isolé contredisait le contrat documenté et la couverture attendue des variantes.

Deux échecs de tests produit simple étaient par ailleurs masqués par le prérequis normal de `ProductService::update()` : un produit actif doit être associé à au moins une catégorie active avant toute modification. Les fixtures concernées ne créaient pas cette association.

### Corrections

- Retrait du blocage de changement de `unit_id` après stock dans `ProductVariantService` ; la modification n'effectue aucune conversion des pièces, réservations ou mouvements.
- Conservation du garde `StockUnitChangeGuard` sur `reference_value` pour les produits simples et les variantes : la valeur de référence reste immuable après initialisation du stock.
- Ajout d'une catégorie active associée aux produits simples dans les tests qui appellent `ProductService::update()`, afin d'atteindre le garde de référence au lieu d'échouer sur le prérequis de catégorie.
- Les parcours Root, super_admin et cooperative_admin utilisent les services Products communs ; aucune duplication de logique par rôle n'est nécessaire.

### Vérification locale

```bash
php artisan test tests/Feature/Domains/Products/ProductInventoryUnitGuardTest.php
php artisan test tests/Feature/Domains/Products/ProductVariantManagementTest.php
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
```

Tests non exécutés depuis cette intervention GitHub ; confirmer dans Laragon après pull.
