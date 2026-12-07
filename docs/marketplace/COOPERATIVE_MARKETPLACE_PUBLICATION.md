# Approbation Root de la visibilité des coopératives sur la marketplace

## Décision métier

Une coopérative n'est jamais publiée automatiquement. Le statut `active` est une condition préalable, pas une autorisation de visibilité. Seul un compte authentifié et autorisé portant le rôle `super_admin_root` peut publier ou retirer une coopérative.

Lorsqu'une coopérative passe à `inactive`, `suspended` ou `archived`, ou lorsqu'elle est supprimée, l'approbation est révoquée. Une réactivation ultérieure ne restaure pas automatiquement la visibilité : le Root doit approuver à nouveau.

## Données

Migration : `2026_12_04_180000_add_marketplace_publication_to_cooperatives.php`

- `marketplace_published_at` : date/heure de l'approbation, nullable.
- `marketplace_published_by` : ULID de l'utilisateur Root approbateur, nullable, FK vers `users` avec `nullOnDelete`.
- L'absence de date signifie « non publiée ».

## Interface et routes

- Page : `/root/back-office/cooperative-publications`
- Route GET : `root.backoffice.cooperative-publications.index`
- Route PATCH publication : `root.backoffice.cooperative-publications.publish`
- Route PATCH retrait : `root.backoffice.cooperative-publications.unpublish`
- Entrée de navigation : groupe « Management » de l'espace Root.

Les routes sont imbriquées dans le groupe `auth`, `EnsureActiveAuthenticationSession` et `role:super_admin_root`. Le contrôleur et le service réappliquent également le contrôle Root. Le service verrouille la coopérative pendant la transaction, refuse la publication si son statut n'est pas actif, rend les actions répétées idempotentes et écrit l'événement d'audit dans la même transaction.

## Audit métier

- `cooperatives.marketplace_published`
- `cooperatives.marketplace_unpublished`

Les événements enregistrent l'acteur, la coopérative, les anciennes/nouvelles métadonnées et le motif lorsqu'un retrait est automatique après changement de statut ou suppression.

## Périmètre public contrôlé

| Surface | Contrôle appliqué |
|---|---|
| `/fr/boutique`, `/ar/boutique`, `/en/boutique` | Produits actifs de coopératives actives et approuvées uniquement |
| Filtres coopératives | Coopératives actives et approuvées uniquement |
| Filtres catégories | Catégories globales ou catégories de coopératives actives et approuvées |
| Fiche produit directe `/{locale}/boutique/produits/{product}` | 404 si la coopérative n'est pas active/approuvée |
| Produits associés | Même règle que la fiche produit |
| Ajout au panier et panier existant | Le service Sales refuse l'ajout et marque les lignes existantes indisponibles après retrait de publication ; le motif est traduit en FR/AR/EN |
| Checkout classique et direct | La vérification serveur refuse la confirmation si la coopérative n'est plus approuvée ; une requête directe ne contourne pas la règle |
| Liens localisés/canonical/hreflang | Ne peuvent être rendus pour une fiche produit que si la requête produit a passé le contrôle de publication |

Aucune page publique autonome de profil de coopérative ni route sitemap dédiée n'a été ajoutée dans cette tranche. Audit complémentaire : `public/robots.txt` référence `https://mahline.com/sitemap.xml`, mais aucun fichier `public/sitemap.xml` ni route sitemap n'existe dans le dépôt actuel. Ce lien SEO est donc à traiter dans le chantier sitemap ; lorsqu'il sera créé, il devra réutiliser le même prédicat de publication et exclure les coopératives non approuvées. Les liens canonical/hreflang des fiches produits restent soumis au 404 des produits non publiés.

## Tests ajoutés

- Page Root de publication accessible et affichant les coopératives.
- Publication Root d'une coopérative active et traçabilité.
- Refus d'accès à `super_admin`.
- Refus de publier une coopérative inactive.
- Retrait manuel audité.
- Révocation automatique à la désactivation.
- Boutique et fiche produit directes masquant une coopérative non approuvée.
- Ajout au panier et confirmation checkout refusés après retrait de publication.
- Les paniers déjà ouverts conservent leur historique, mais leurs lignes deviennent indisponibles.

## Contrôles locaux à effectuer

Après récupération de `feature/Marketplace` :

```bash
php artisan migrate
php artisan test tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php
php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php
php artisan test tests/Feature/Domains/Sales/Services/SalesCartServiceTest.php
php artisan test tests/Feature/Domains/Sales/Services/SalesCheckoutServiceTest.php
php artisan test tests/Feature/Domains/Sales/Http/SalesCustomerCheckoutFlowsTest.php
vendor/bin/pint --test
php artisan route:list --name=cooperative-publications
php artisan route:list --name=sales.cart
```

Puis vérifier manuellement avec un compte `super_admin_root` : publication d'une coopérative active, visibilité de ses produits dans les trois langues, accès direct à une fiche produit, retrait de publication, puis désactivation/réactivation. Une coopérative réactivée doit rester masquée jusqu'à une nouvelle approbation.

**État :** implémentation committée sur `feature/Marketplace`. Les commandes de validation restent à exécuter dans l'environnement local MAHLINE ; aucun résultat de test local n'est présumé.


## Addendum — statut de validation — 7 décembre 2026

La suite complète `php artisan test` est rapportée verte par l'utilisateur. Cela ne certifie pas à lui seul la recette du cycle de publication complet : coopérative active, catalogue actif, produits publiés, visibilité des médias et disponibilité publique. Vérifier les transitions, l'isolation par coopérative et les états inactifs/suspendus dans le navigateur avant la release.


## Addendum — responsabilité et cycle de vie Cooperative — 7 décembre 2026

La spécification de publication doit être lue avec la cartographie complète du domaine dans docs/domains/cooperatives/COOPERATIVES_V1_IMPLEMENTATION_AUDIT.md. Le code propriétaire du cycle de vie est CooperativeService ; CooperativeMarketplacePublicationService ne fait que gérer l'approbation Root explicite. La transition d'une coopérative vers un statut autre que active retire automatiquement l'approbation, révoque les sessions/tokens des membres concernés et audite les opérations. La restauration d'une coopérative supprimée ne restaure ni les sessions/tokens ni la publication marketplace.

La règle est donc : statut active ET approbation Root explicite sont deux conditions séparées. La réactivation seule ne republie jamais la coopérative. Les contrôles d'accès aux pages publiques, fiches produit, panier et checkout doivent rester vérifiés dans les domaines propriétaires ; cette spécification ne remplace pas leurs contrats/services.
