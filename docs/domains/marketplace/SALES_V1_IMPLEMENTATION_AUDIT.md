# Sales V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 15 fichiers PHP du domaine, 5 migrations, services, contrats et 5 tests Feature ; QA complète de tous les parcours client à poursuivre

## 1. Responsabilité

Sales possède le panier invité/client, les lignes panier, les snapshots commerciaux, la synchronisation des changements de prix/produit, la fusion de panier, la version optimiste, les tentatives de checkout et l'orchestration du checkout client.

Sales ne possède pas les produits (Products), l'état des coopératives (Cooperatives), les stocks (Inventory), les adresses (Localization), les devis/missions (Delivery) ni les commandes (Orders).

## 2. Modèles et stockage

### SalesCart

- customer_id pour un panier client authentifié ;
- direct_checkout_customer_id pour le panier temporaire du parcours Commander direct ;
- guest_token_hash : hash du token invité, pas le token en clair ;
- version : version de concurrence optimiste ;
- last_activity_at, expires_at ;
- merged_into_cart_id pour empêcher le réemploi d'un panier invité fusionné.

Un seul panier client est créé par client via la contrainte unique customer_id. Un panier invité expire après 30 jours par défaut. Le panier direct est un panier invité lié à un customer et validé par son propriétaire.

### SalesCartItem

Chaque ligne contient product_id/variant_id, cooperative_id, unit_code, quantity, snapshots produit initial et courant, prix initial/courant/accepté, fingerprints commercial/prix/ligne, état, motif d'indisponibilité et removed_at.

Les snapshots permettent d'identifier une modification de prix, d'unité, de variante ou de contenu sans réécrire silencieusement le choix du client.

### SalesCheckoutAttempt

Conserve customer_id, cart_id, delivery_address_id, hash de clé d'idempotence, order_id, coopératives commandées/exclues et response_snapshot. Le token d'idempotence brut n'est pas stocké.

## 3. Parcours panier

SalesCartService expose :
- createGuestCart ;
- createDirectCheckoutCart ;
- getOrCreateCustomerCart ;
- findGuestCart ;
- refresh ;
- acceptCurrentChanges ;
- addItem ;
- changeQuantity ;
- removeItem ;
- clear ;
- mergeGuestCart.

Le panier invité est identifié par token aléatoire dont seul le SHA-256 est conservé. La fusion vers le panier client verrouille les deux paniers dans un ordre stable, déduplique les lignes sur leur empreinte commerciale et marque le panier invité comme fusionné.

Les mutations utilisent version attendue et lockForUpdate. Une version obsolète déclenche SalesCartVersionConflict ; le client doit rafraîchir l'état avant une nouvelle mutation.

## 4. Quantités, prix et changements commerciaux

Les quantités acceptées sont des entiers positifs, toutes unités confondues, de 1 à 100 par ligne. Le contrat JSON du panier expose un nombre entier (ex. `1`), jamais une chaîne décimale. Le stockage SQL historique DECIMAL(15,3) et les valeurs du type `1.000` restent une représentation interne de compatibilité ; `1.5` est refusé.

Les unités commerciales V1 sont kg, g, l, ml et u, mais le panier commande des pièces commerciales. Une ligne de 500 ml quantité 2 signifie deux contenants de 500 ml, pas 1 000 ml de stock.

Lors du refresh, Sales résout de nouveau le produit/variante, statut, unité, prix, devise et statut de publication de la coopérative :
- produit/variante supprimé ou inactif : ligne indisponible ;
- coopérative inactive, supprimée ou non approuvée : ligne indisponible ;
- changement de prix ou d'empreinte commerciale : le client doit accepter explicitement les nouvelles données ;
- la validation du panier n'autorise pas le checkout si la ligne n'est plus commandable.

Le prix accepté et le fingerprint permettent de détecter les modifications de prix ou de contenu après ajout au panier. Les valeurs de référence Products restent des entiers positifs ; elles ne sont pas converties en quantité de panier.

## 5. Checkout et commande

SalesCheckoutService expose preview() et confirm().

Preview :
- vérifie l'appartenance du panier au customer ou au propriétaire du checkout direct ;
- vérifie les quantités entières et les lignes actives ;
- revalide les produits/variantes et coopératives ;
- appelle InventoryCheckoutAvailabilityReader pour la disponibilité ;
- groupe les lignes par coopérative et isole les coopératives indisponibles ;
- obtient les devis de livraison par coopérative via DeliveryQuoteProvider ;
- calcule sous-total, frais de livraison et total.

Confirm :
- exige une clé d'idempotence valide (100 caractères max) ;
- verrouille le panier et ses lignes ;
- rejoue la réponse sauvegardée si la clé a déjà été utilisée avec le même panier et la même adresse ;
- refuse la réutilisation de la clé avec un autre panier/adresse ;
- relit disponibilité, adresse et devis avant création ;
- appelle OrderCheckoutCreator avec OrderCheckoutData ;
- persiste la tentative et le snapshot de réponse.

Sales ne crée pas de réservation Inventory au checkout. La confirmation coopérative dans Orders crée la réservation physique.

## 6. Checkout standard et direct

- Checkout standard : panier invité fusionné ou panier authentifié du customer ; adresse choisie dans le carnet personnel.
- Commander direct : Sales crée un panier temporaire lié au customer, ajoute le produit/variante, puis utilise le même preview/confirm et les mêmes contrôles serveur.
- Les rôles coopératifs ne doivent pas entrer dans le parcours d'achat ; les routes checkout sont customer-only.
- Les coopératives sans stock suffisant peuvent être exclues du checkout, tandis que les autres coopératives disponibles peuvent poursuivre, selon le résultat de preview.

## 7. Liaisons inter-domaines

| Domaine | Contrat | Rôle |
|---|---|---|
| Products | CheckoutCatalog / CheckoutProductData | Résolution actuelle du produit, variante, prix, unité et statut |
| Cooperatives | CooperativeStatusReader | Vérifier active, supprimée et publiée marketplace |
| Inventory | InventoryCheckoutAvailabilityReader | Pré-évaluer disponibilité sans réserver |
| Localization | CheckoutAddressReader | Vérifier propriété et charger l'adresse du customer |
| Delivery | DeliveryQuoteProvider | Calculer/snapshoter le coût de livraison par coopérative |
| Orders | OrderCheckoutCreator / OrderCheckoutData | Créer commande et sous-commandes à partir du checkout confirmé |
| Identity | customer authentifié | propriétaire du panier, adresses et commandes |

La séparation Sales/Orders est réelle : Sales orchestre le parcours panier/checkout, Orders crée et possède les commandes. Les montants et snapshots passent par DTO/contrats plutôt que par mutation directe des tables Orders.

## 8. Routes et interface

SalesCartController expose les mutations panier ; SalesCartPageController rend la page storefront/cart. Le parcours client utilise l'interface boutique et les actions de quantité/suppression/acceptation des changements. Les endpoints de checkout doivent rester protégés par le rôle customer et par la propriété de la ressource, y compris pour les paniers directs.

## 9. Tests présents

L'arbre contient 5 tests Feature Sales :
- SalesCheckoutConcurrencyTest ;
- SalesCustomerCheckoutFlowsTest ;
- SalesCartServiceTest ;
- SalesCheckoutServiceTest ;
- StorefrontCartPageTest.

La concurrence checkout utilise un test spécifique ; sa capacité d'exécution doit être vérifiée sur l'environnement cible. L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 ; aucun résultat nouveau n'est affirmé pour cette cartographie.

## 10. Écarts et contrôles ouverts

1. Recetter le parcours invité → authentification → fusion → panier client et vérifier les cas de doublons, expiration et token invalide.
2. Recetter Commander direct depuis carte produit et fiche, y compris variante, token direct, route localisée et expiration.
3. Vérifier toutes les routes Sales pour customer-only et la propriété du panier ; un ULID connu ne doit pas suffire.
4. Vérifier les changements de prix/unité/variante et le blocage tant que le client n'a pas accepté les nouveaux termes.
5. Vérifier l'idempotence après timeout/retry, même clé autre panier/adresse, deux clés concurrentes et deux confirmations du même panier.
6. Vérifier les exclusions de coopératives sans stock, le comportement si toutes sont exclues et l'affichage des raisons au client.
7. Vérifier le snapshot d'adresse et le devis de livraison restent stables après checkout.
8. Vérifier les quantités entières dans tous les formulaires, endpoints, JSON, PDF et lignes de commande ; le cast DECIMAL:3 ne doit pas réintroduire de fractions.
9. Confirmer que le checkout n'écrit jamais dans InventoryReservation et que seule la confirmation Orders réserve.
10. Vérifier le nettoyage des paniers expirés et des tentatives de checkout selon les tâches planifiées ; leur présence en base ne prouve pas qu'une purge existe.

## 11. Références et épuration

- Ce rapport est la cartographie du code Sales et de ses contrats.
- SALES_V1_SPECIFICATION.md reste la spécification fonctionnelle du panier et checkout.
- SALES_DEPENDENCY_AUDIT.md reste le rapport ciblé sur les dépendances Sales.
- ORDERS_V1_IMPLEMENTATION_AUDIT.md décrit le domaine propriétaire des commandes.
- INVENTORY_V1_IMPLEMENTATION_AUDIT.md décrit la disponibilité et la réservation physique.
- DELIVERY_V1_SPECIFICATION.md décrit les devis et la livraison.

Les règles de stock, de commande, d'adresse et de livraison ne doivent pas être recopiées intégralement dans les documents Sales. Aucune ligne de panier, commande ou tentative n'a été supprimée.


## 12. Correctif de sécurité direct checkout — 7 décembre 2026

### Défaut détecté

Dans checkoutPreview et checkoutConfirm, le contrôleur appelait SalesCartManager::refresh(cartId) avant que SalesCheckoutService::findCheckoutCart ne vérifie le propriétaire du panier direct. Un autre customer qui connaissait l'ULID d'un panier direct pouvait donc provoquer une actualisation des snapshots/prix du panier d'autrui avant de recevoir 404. L'ULID n'est pas un secret d'autorisation.

### Correctif publié

- SalesCartManager expose maintenant refreshDirectCheckoutCart(cartId, customerId).
- SalesCartService verrouille le panier puis vérifie customer_id null, direct_checkout_customer_id correspondant, merged_into_cart_id null et expiration non dépassée avant toute actualisation des lignes.
- Les deux actions controller (preview et confirm) utilisent cette méthode pour les paniers directs.
- Les contrôles d'appartenance restent également dans SalesCheckoutService::findCheckoutCart et dans la page directe.
- Le test SalesCustomerCheckoutFlowsTest change le prix du produit, tente preview et confirm avec un autre customer, vérifie 404 et prouve que current_unit_price n'a pas été modifié. Le prix est ensuite restauré pour poursuivre le test nominal.

Ce correctif ne change pas les droits de checkout ; il empêche une mutation de panier avant autorisation. Test à exécuter localement.

## 13. Nettoyage et points ouverts

- Les quantités panier restent des entiers JSON de 1 à 100 par ligne. Le stockage SQL historique DECIMAL(15,3) peut conserver le format interne `x.000`, mais l'API sérialise un entier JSON et n'expose jamais ce format décimal ; aucune fraction n'est acceptée.
- Le panier guest utilise un token aléatoire 64 caractères dont seul SHA-256 est stocké ; cookie HttpOnly, SameSite=Lax, Secure selon config session, durée 30 jours.
- Le panier customer est isolé du panier direct ; la fusion guest/customer utilise verrous ordonnés et empreinte commerciale.
- Le checkout idempotent stocke hash de clé et snapshot de réponse dans SalesCheckoutAttempt ; une clé rejouée avec autre panier/adresse est rejetée.
- Aucun job de purge des paniers expirés ou SalesCheckoutAttempt n'est identifié dans routes/console.php ; la politique de rétention et de nettoyage reste à décider.
- Les méthodes service acceptent des identifiants de panier et contrôlent la propriété dans les parcours checkout ; conserver ce contrôle avant toute mutation dans les futurs endpoints.
- Sales ne réserve jamais Inventory ; la réservation appartient au workflow Orders à confirmation coopérative.



## 14. Concordance approfondie des parcours et invariants — 7 décembre 2026

### Panier

- Panier invité : token aléatoire de 64 caractères, seul son SHA-256 est stocké ; cookie `mahline_sales_cart`, HttpOnly, SameSite=Lax, Secure selon la configuration de session, durée 30 jours.
- Panier authentifié : un panier par customer, contrainte unique customer_id. À l'authentification, le panier invité non expiré est fusionné sous verrouillage ordonné ; les doublons sont agrégés par empreinte commerciale, puis le panier invité est marqué merged.
- Panier direct : panier temporaire séparé, customer_id nul et direct_checkout_customer_id propriétaire ; il ne fusionne pas avec le panier customer. L'ULID n'est jamais une preuve d'autorisation ; la propriété et l'expiration sont vérifiées avant mutation/refresh.
- Version optimiste : chaque mutation exige expected_version et verrouille le panier ; conflit retourne SalesCartVersionConflict avec version courante.
- Quantité de ligne : entier strictement positif de 1 à 100 pour toutes les unités commerciales ; l'API JSON renvoie un nombre entier. DECIMAL(15,3) et le format stocké `x.000` ne sont qu'une représentation SQL interne.

### Synchronisation des changements commerciaux

- Le fingerprint commercial inclut product, variante, coopérative, unit_code/label, reference_value, libellé et attributs de variante.
- Un changement commercial ou une hausse de prix bloque la ligne jusqu'à acceptation explicite du client ; une baisse de prix est automatiquement appliquée au prix accepté.
- Une ligne supprimée/inactive, variante absente/inactive, produit passé en variantes ou coopérative inactive/non publiée est marquée indisponible ; la ligne n'est pas effacée silencieusement.
- `acceptCurrentChanges` vérifie la version, revalide le snapshot et fusionne les lignes devenues identiques sans dépasser le maximum de 100.

### Checkout

- Les pages et endpoints d'achat sont customer-only. Les rôles coopératifs ne peuvent pas entrer dans le parcours.
- Checkout standard : `resolveCart()` vérifie le rôle, fusionne le panier invité si nécessaire et rafraîchit les lignes avant la page, preview ou confirmation.
- Checkout direct : panier isolé et propriétaire vérifié avant refresh ; le rendu de page ne rafraîchit pas les snapshots, le preview/confirm effectue ce refresh après contrôle d'appartenance.
- Preview : revalide produit/coopérative et demande à Inventory une disponibilité consultative ; aucun stock n'est réservé. Les coopératives sans stock suffisant peuvent être exclues tandis que les autres continuent.
- Confirm : transaction, verrouillage panier/lignes, clé d'idempotence (hash SHA-256), adresse snapshot via Localization, nouveau devis Delivery par coopérative, OrderCheckoutCreator, vérification des sous-commandes créées, marquage `ordered` des lignes incluses et conservation des lignes exclues dans le panier.
- Même clé rejouée avec même panier/adresse retourne le snapshot de réponse ; réutilisation sur un autre panier ou une autre adresse est rejetée. Une confirmation ne réserve pas Inventory ; la réservation arrive à la confirmation coopérative dans Orders.

### Répartition des responsabilités et limites

- Sales possède le panier, les snapshots commerciaux, les versions et l'idempotence de checkout ; Orders possède la commande et les statuts ; Inventory possède le stock/réservation ; Localization possède l'adresse source ; Delivery fournit le devis.
- Aucune tâche de purge des paniers expirés ou SalesCheckoutAttempt n'a été identifiée dans routes/console.php. Les données de panier et tentatives nécessitent une politique de rétention documentée et un job dédié si exigé.
- Les casts DECIMAL et conversions fixed-point milli sont techniques ; les validations du panier, du checkout et des commandes exigent des pièces entières.

### Dédoublonnage documentaire

- SALES_V1_IMPLEMENTATION_AUDIT.md est la référence unique d'implémentation.
- SALES_V1_SPECIFICATION.md reste la spécification fonctionnelle, sans recopier la liste des classes et routes.
- SALES_DEPENDENCY_AUDIT.md est conservé comme photographie de dépendances historique ; la carte inter-domaines actuelle est `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`.
- Les règles Inventory, Orders, Localization et Delivery restent dans leurs domaines propriétaires.


## 8 décembre 2026 — entrée quantité strictement entière

Les endpoints et le service panier refusent les chaînes décimales (`1.0`, `1.000`, `1.5`) ainsi que les floats, y compris `1.0`. Les anciennes valeurs SQL DECIMAL(15,3) de type `1.000` restent un détail de stockage uniquement : après validation de cette représentation héritée, `SalesCheckoutService` transmet désormais à Orders la chaîne entière canonique `1`. Le contrat Orders refuse toute notation décimale. Tests de non-régression ajoutés ; exécution PHPUnit locale à confirmer.

## 21 décembre 2026 — contrat JSON du panier en entier strict

Le contrôleur SalesCartController sérialise désormais `quantity` comme un entier JSON, après validation métier stricte. Le format SQL hérité `DECIMAL(15,3)` peut continuer à stocker `1.000`, mais il reste interne et n'est plus renvoyé au client sous forme de chaîne décimale. Le test storefront couvre l'ajout effectif d'un produit (réponse JSON `quantity: 1`, persistance interne compatible) et le rejet d'une quantité fractionnaire (`1.5`).


## Audit complémentaire — exactitude monétaire du checkout — 10 décembre 2026

### Défaut identifié

Le calcul du preview utilisait des conversions en `float` pour multiplier le prix unitaire par la quantité, additionner les sous-totaux de coopératives et calculer les frais de livraison. Pour des montants élevés autorisés par le schéma, la précision binaire flottante pouvait perdre un centime (par exemple un prix de `999999999999.99` multiplié par 99 unités).

### Correction publiée

`SalesCheckoutService` calcule désormais les montants en centimes entiers :
- parsing décimal strict vers centimes entiers ;
- multiplication des centimes par la quantité entière ;
- addition des sous-totaux et frais de livraison en entiers ;
- formatage final en deux décimales sans conversion en float.

Un test Feature couvre le cas limite : `999999999999.99 × 99 = 98999999999999.01 MAD`, puis ajoute `40.00 MAD` de livraison pour un total exact de `99000000000039.01 MAD`.

Cette correction porte sur le calcul du preview Sales. Les contrats de création de commande et le calcul des montants persistés dans Orders restent à auditer séparément ; ne pas extrapoler cette correction à l'ensemble du domaine Finance/Orders.


## Complément — plafond monétaire avant persistance — 10 décembre 2026

La migration Produits définit `products.price` en `DECIMAL(12, 2)` (maximum unitaire : `9 999 999 999.99 MAD`). Les montants Orders et Finance sont stockés en `DECIMAL(14, 2)` (maximum : `999 999 999 999.99 MAD`). Le premier test de précision monétaire utilisait une valeur unitaire hors capacité de la colonne Products ; son fixture a été ramené à la limite réelle de `DECIMAL(12, 2)`.

La revue a ensuite mis en évidence un cas distinct : un prix unitaire valide multiplié par 100 pièces, auquel s'ajoutent les frais de livraison, peut dépasser le plafond de persistance des commandes. Sales refuse maintenant le preview si une ligne, le sous-total, la livraison ou le total dépasse `DECIMAL(14, 2)`. Le test `test_preview_rejects_grand_total_above_order_storage_limit` couvre ce cas.

Le test de précision exact conserve désormais un prix unitaire valide de `9999999999.99 MAD` multiplié par 99 pièces ; le résultat attendu est `989999999999.01 MAD`, livraison comprise dans le total final selon le devis.


## 21 décembre 2026 — correction du test HTTP de panier invité

### Cause racine

Le scénario storefront récupérait `mahline_sales_cart` avec `getCookie(..., false)`, donc avec la valeur chiffrée du cookie de réponse, puis la transmettait à `withUnencryptedCookie()`. Le middleware recevait ainsi le ciphertext comme s'il s'agissait du jeton invité en clair. `SalesCartService::findGuestCart()` calcule le SHA-256 du jeton reçu ; il ne pouvait donc pas retrouver le panier initial et créait un nouveau panier. La persistance de la ligne fonctionnait, mais le test comparait son `cart_id` au mauvais panier.

### Correction et couverture

- `withUnencryptedCookie()` a été identifié comme incorrect pour ce scénario : il envoyait un jeton en clair que `EncryptCookies` ne pouvait pas déchiffrer. La correction définitive utilise `withCookie()`.
- Le test récupère la valeur déchiffrée avec `getCookie('mahline_sales_cart')`, puis utilise `withCookie()` pour simuler le navigateur qui rechiffre cette valeur avant l'envoi. Le middleware `EncryptCookies` peut alors retrouver le jeton invité en clair côté contrôleur.
- Le POST vérifie explicitement que `data.id` est identique à l'identifiant du panier obtenu au GET, puis vérifie la ligne persistée sous ce même `cart_id`.
- Le test fractionnaire vérifie HTTP 422 et la structure `errors.quantity` sans appeler `assertJsonValidationErrors()`, dont l'exécution échouait elle-même dans cet environnement de test.
- Le contrôleur conserve la validation `integer|min:1|max:100`, le service conserve la validation métier stricte et la base conserve son `DECIMAL(15,3)` historique. Aucun changement de comportement du cookie en production ni de schéma SQL n'est nécessaire.

### Portée de l'audit

La revue croisée du contrôleur, du contrat `SalesCartManager`, du service `SalesCartService`, des modèles panier/lignes et des tests Sales confirme la séparation suivante : cookie = jeton invité en clair côté client ; base = SHA-256 uniquement ; JSON = quantité entière ; stockage historique = chaîne DECIMAL à trois décimales. Les tests locaux PHPUnit et le parcours navigateur doivent être rejoués après synchronisation ; cette correction n'est pas déclarée verte avant confirmation.


## 21 décembre 2026 — rectification du rejeu du cookie invité

La correction initiale du test avait encore une erreur : `withUnencryptedCookie()` ne simule pas un navigateur pour un cookie géré par `EncryptCookies`. La valeur lue par `getCookie()` est déchiffrée ; elle doit être repassée par `withCookie()` afin d'être chiffrée pour la requête suivante. Les deux tests storefront concernés ont été corrigés. Le code de production (`resolveCart`, `findGuestCart`, stockage du hash) reste inchangé : la régression était exclusivement dans la simulation HTTP du cookie.
