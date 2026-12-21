# MAHLINE V1 — Domaine Sales

- **Statut :** socle panier et interfaces Customer V1 présents sur `feature/Marketplace` ; checkout multi-coopératives et exclusion par coopérative en cas de stock insuffisant implémentés ; tests checkout ciblés déclarés verts localement par l'utilisateur le 25 novembre 2026. Le profil Customer / carnet d'adresses reste en audit, avec deux écarts P0 documentés.
- **Spécification :** [SALES_V1_SPECIFICATION.md](../../../docs/domains/marketplace/SALES_V1_SPECIFICATION.md)
- **Architecture :** ADR-021 — monolithe modulaire à contrats explicites.

## Responsabilité

Sales possède le parcours précommande : panier invité/authentifié, lignes de panier, calcul du récapitulatif commercial et orchestration du checkout vers Orders. Les promotions, coupons et devis sont hors périmètre V1 et reportés à V2.

Sales ne possède ni le catalogue et les prix de référence (Products), ni le stock et les réservations (Inventory), ni les commandes après création (Orders), ni les expéditions (Delivery), ni les factures/paiements/commissions (Finance).

## Socle réalisé

- Persistance distincte des paniers invités et authentifiés.
- Jeton invité aléatoire dont seul le SHA-256 est conservé en base.
- Expiration du panier invité après 30 jours d'inactivité ; aucune expiration automatique du panier authentifié.
- Lignes historiques retirées/vidées conservées logiquement.
- Version optimiste du panier : les écritures exigent la version attendue.
- Fusion transactionnelle du panier invité vers le panier client, avec addition des lignes de même empreinte commerciale.
- Limite technique de 100 unités par ligne appliquée côté service.
- Lecture des données produit via le contrat public `CheckoutCatalog` ; aucun import de modèle Products.
- Contrôle du statut actif/non supprimé de la coopérative via `CooperativeStatusReader` à l'ajout et au rafraîchissement du panier.
- Rafraîchissement des produits/variantes existants : désactivation/suppression bloquante sans suppression de ligne ; réactivation reconnue automatiquement.
- Détection des hausses de prix et changements commerciaux, acceptation explicite via `sales.cart.items.accept-current` ; baisse de prix appliquée automatiquement.
- Checkout panier et commande directe orchestrés vers Orders avec clé d'idempotence, snapshot d'adresse et devis Delivery par coopérative.
- En cas de stock insuffisant dans une coopérative d'un panier multi-coopératives, toutes ses lignes sont exclues ensemble de la tentative ; les autres coopératives disponibles peuvent être commandées et les lignes exclues restent actives dans le panier.
- Les coopératives inactives, produits/variantes non vendables et changements commerciaux non acceptés continuent de bloquer le checkout global ; l'exclusion automatique est réservée à l'insuffisance de stock.
- Quantités de panier : entiers strictement positifs de 1 à 100 par ligne, pour toutes les unités (`kg`, `g`, `l`, `ml`, `u`). Le stockage historique `DECIMAL(15,3)` et la représentation `1.000` sont techniques ; aucune fraction (`1.5`, `1.0`, `1.000`) n'est acceptée par les endpoints ou le service.

## Limites actuelles

- Le contrat Products actuel ne donne pas encore l'état détaillé des produits supprimés/désactivés, les limites commerciales ni la version des caractéristiques commerciales. La synchronisation complète des lignes historiques reste donc à intégrer.
- Les contrats publics de snapshot d'adresse, de création de commande et de calcul de livraison doivent être stabilisés avant le checkout complet.
- Promotions, coupons et devis sont explicitement reportés à V2 ; ils ne bloquent pas le checkout V1.
- Contrôleur JSON et routes panier déclarés (`sales.cart.show`, `sales.cart.items.store`, `sales.cart.items.update`, `sales.cart.items.destroy`, `sales.cart.clear`). Les vues Customer sont présentes : catalogue, fiche produit, panier et confirmation checkout.
- Les limites commerciales par produit/variante et leur administration restent à intégrer dans Products ; les champs de limites ne sont pas encore exposés par son contrat checkout.

## Migrations et tests

Les migrations Sales sont chargées par `SalesServiceProvider`, enregistré dans `bootstrap/providers.php`. Les tests du domaine couvrent le jeton invité, l'expiration, les quantités métier entières (avec stockage SQL historique à trois décimales), les limites, la version, la fusion et la conservation logique. La suite complète doit encore être remise au vert.


## Interfaces Customer V1 — tranche écrans

Les vues Customer existantes et complétées sur `feature/Marketplace` sont :

- `storefront.products.index` : catalogue, filtres et tri ; ajout au panier depuis une carte pour les produits sans variantes ; accès à la fiche pour choisir une variante ; commande directe pour les produits simples depuis la carte.
- `storefront.products.show` : fiche produit, galerie, sélection de variante et quantité ; actions distinctes « Ajouter au panier » et « Commander directement ».
- `storefront.cart` : panier actif, regroupement visuel par coopérative, modification des quantités, retrait, acceptation explicite des changements commerciaux, vidage du panier et accès au checkout.
- `storefront.checkout` : récapitulatif serveur, groupes par coopérative, frais Delivery par coopérative, adresse de livraison, total MAD, confirmation COD et référence de commande.

### Séparation des parcours

- Le checkout direct crée un panier technique isolé, lié à un jeton opaque conservé en session ; il ne réutilise ni ne modifie le panier client.
- Le checkout panier utilise le panier authentifié et porte sur toutes ses lignes actives ; aucune ligne indisponible n'est silencieusement écartée.
- Les deux parcours partagent les validations serveur, le contrôle de disponibilité, le devis Delivery, le snapshot d'adresse, le paiement COD et la création idempotente dans Orders.
- Les actions d'achat sont réservées au rôle `customer`. Le panier invité reste disponible conformément à la règle du panier invité.

### État de vérification

Le changement de carte catalogue a été enregistré dans le dépôt. Les tests Laravel, Pint et le parcours navigateur n'ont pas été exécutés pendant cette intervention ; cette tranche ne doit donc pas être considérée comme validée par la suite de tests. Les contrats checkout inter-domaines et les tests HTTP/intégration restent à vérifier avant gel technique.


## Profil Customer et carnet d'adresses — état du code au 25 novembre 2026

Le profil est porté par Identity / Customer et Localization :

- `resources/views/customer/profile/edit.blade.php` : informations personnelles, adresse principale, carnet, changement d'e-mail.
- `CustomerProfileController` et `CustomerProfileService` : lecture / mise à jour du profil et journalisation.
- `CustomerEmailChangeService` : changement d'e-mail avec mot de passe actuel, lien à usage unique valable 30 minutes, puis révocation des sessions et tokens.
- `AddressService` : carnet d'adresses, limite Customer de cinq adresses actives, adresse principale, suppression logique et audit.
- `SalesCartController` + `storefront.checkout` : sélection d'une adresse enregistrée et ajout d'une adresse depuis le checkout.
- `CheckoutAddressSnapshotService` + `OrderCreationService` : validation de l'adresse et copie du snapshot dans la commande.

Écarts P0 connus :
1. Le formulaire PUT du profil exige actuellement rue, ville et région même lorsqu'un client souhaite modifier uniquement son prénom, son nom ou son téléphone.
2. Une adresse ajoutée depuis le checkout est enregistrée, mais n'est pas explicitement sélectionnée si une autre adresse principale existe déjà.

L'édition individuelle des adresses secondaires et l'upload d'une photo de profil ne sont pas présents dans l'interface Customer identifiée ; leur inclusion dans V1 reste à confirmer.

Voir [l'audit d'implémentation Customer V1](../../../docs/domains/marketplace/CUSTOMER_V1_IMPLEMENTATION_AUDIT.md) et [les règles du carnet Localization](../../../docs/domains/localization/ADDRESS_BOOK_V1.md).


> **Registre d'implémentation courant (2 décembre 2026) :** consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../../docs/IMPLEMENTATION_STATUS_2026-12-02.md) pour l'état consolidé du code, les limites V1/V2 et les validations restantes. Les spécifications historiques restent des décisions/contrats et ne valent pas preuve d'implémentation.


## État d'implémentation — 2 décembre 2026

Le code Sales comprend la boutique publique, panier client, aperçu du checkout, parcours de commande directe et parcours panier → commande, validation des produits/variantes et des adresses, devis de livraison, puis création de commande via le contrat public Orders. Le checkout ne réserve pas le stock : la réservation intervient à la confirmation de la sous-commande dans Orders/Inventory.

Les tests ciblés et scénarios navigateur restent à exécuter localement. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`.



## Rectification du statut Customer — 2 décembre 2026

Le statut initial mentionnant deux écarts P0 du profil/carnet d'adresses est historique. Le découplage des données personnelles et du carnet d'adresses, la modification individuelle des adresses secondaires et la sélection automatique d'une adresse ajoutée au checkout sont maintenant documentés comme corrigés dans le code. Les parcours achat direct et panier → checkout sont présents. Les tests ciblés doivent être rejoués localement ; leur présence ne vaut pas résultat vert.


## Synchronisation V1 — 7 décembre 2026

Les tests `tests/Feature/Domains/Sales` et `tests/Feature/Domains/Orders`, ainsi que la suite complète `php artisan test`, sont rapportés verts par l'utilisateur le 7 décembre 2026. Le checkout crée la commande après validation de disponibilité sans réserver le stock ; la réservation est effectuée à la confirmation coopérative par Orders/Inventory. Les promotions, coupons et devis restent reportés à V2 conformément au périmètre validé. Les parcours navigateur et la recette multi-coopératives restent à effectuer.


## Référence d'implémentation — 7 décembre 2026

Voir docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md pour le code actuel du panier, des snapshots commerciaux, de la fusion guest/customer, de la concurrence optimiste, des tentatives de checkout et des contrats. Ce README conserve les instructions locales du domaine.


## Rectification — quantités entières — 10 décembre 2026

La règle normative du domaine Sales est une quantité entière de pièces, comprise entre 1 et 100 par ligne, quelle que soit l'unité commerciale du produit (`kg`, `g`, `l`, `ml`, `u`). Les anciennes formulations de précision à trois décimales sont annulées.

- Les endpoints `addItem` et `updateItem` valident `integer|min:1|max:100`.
- `SalesCartService::quantityToMilli()` refuse les fractions et les floats ; les millièmes sont une représentation technique de l'entier.
- Les anciennes lignes stockées sous la forme `1.000` sont acceptées uniquement comme représentation SQL historique lors des lectures/fusions.
- `SalesCheckoutService` valide les lignes avant preview et confirmation et transmet à Orders une quantité entière canonique.
- Les tests couvrent les cinq unités, le rejet des fractions y compris `1.0`, la fusion de paniers et le rejet d'une ancienne ligne fractionnaire au checkout.

La règle de référence Products reste distincte : `reference_value` est également un entier positif pour les cinq unités. Les prix restent monétaires à deux décimales. Aucune conversion de contenu (g/ml/kg/L) en quantité de pièces n'est effectuée.


## Correction du parcours panier invité — 21 décembre 2026

Le test HTTP storefront récupère la valeur déchiffrée avec `getCookie('mahline_sales_cart')`, puis la rejoue avec `withCookie()`. Cette méthode simule le navigateur et chiffre la valeur pour le middleware `EncryptCookies` de la requête suivante. `withUnencryptedCookie()` était incorrect : le middleware rejetait le jeton en clair et le contrôleur créait un second panier. Le test vérifie que l'identifiant du panier reste identique entre GET et POST, que la ligne est persistée dans ce panier et que la quantité JSON est l'entier `1`.

Le test de rejet de `1.5` vérifie le statut HTTP 422 et la présence de `errors.quantity` dans la réponse, sans dépendre de l'helper d'assertion qui échouait lui-même sur cette réponse. Aucun changement du mécanisme de cookie en production n'est requis : le défaut était dans la préparation du cookie par le test.


### Rectification du test de cookie — 21 décembre 2026

Une première correction utilisait `withUnencryptedCookie()` après lecture de la valeur déchiffrée. Ce rejeu était incorrect : le middleware `EncryptCookies` tente de déchiffrer les cookies entrants et écarte un jeton fourni en clair. La correction définitive utilise `withCookie()` avec la valeur déchiffrée du cookie de réponse, ce qui reproduit le chiffrement du navigateur avant le passage dans le middleware. Les deux scénarios storefront (ajout et rejet fractionnaire) utilisent désormais ce même mécanisme.
