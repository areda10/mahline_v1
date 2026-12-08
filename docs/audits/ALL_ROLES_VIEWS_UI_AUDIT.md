# Audit global des vues et intégration UI friendly — MAHLINE

- **Date :** 2 décembre 2026
- **Branche :** `feature/Marketplace`
- **Périmètre :** tous les espaces utilisateurs et vues transversales de `resources/views`
- **Statut :** inventaire complet de l'arborescence Blade ; revue des layouts, dashboards et parcours centraux ; harmonisation responsive des shells ; contrôle navigateur et tests locaux à exécuter.

## 1. Rôles couverts

| Rôle | Espace UI | Layout |
|---|---|---|
| `customer` | Boutique, panier, checkout, commandes, documents, profil | `layouts.customer` / `layouts.storefront` |
| `user` | Préparation des sous-commandes, stock, profil, sécurité | `layouts.user` |
| `cooperative_admin` | Pilotage de sa coopérative, commandes, utilisateurs, catalogue, stock, finance selon permission | `layouts.admin` |
| `super_admin` | Supervision des coopératives affectées et opérations déléguées | `layouts.admin` |
| `super_admin_root` | Administration globale, sécurité centrale, transporteur, commandes | `layouts.root` |
| `delivery_carrier` | Missions, picking, livraison et encaissement COD | `layouts.carrier` (nouveau) |

Le visiteur non connecté utilise le storefront et les pages d'authentification. Les vues PDF et e-mail ont un rendu dédié et ne sont pas des pages de navigation interactives.

## 2. Inventaire des vues

L'arborescence `resources/views` contient les ensembles suivants :

- `auth/` : connexion professionnelle, acceptation d'invitation, changement forcé, oubli et réinitialisation du mot de passe.
- `customer/` : inscription/vérification, dashboard, commandes, détail et profil.
- `storefront/` : catalogue public, détail produit, panier et checkout.
- `user/` et `cooperative-admin/` : dashboards par rôle.
- `super-admin/` et `super-admin-root/` : dashboards et administration centrale.
- `delivery/` : configuration du transporteur et missions de livraison.
- `backoffice/` : coopératives, utilisateurs, produits, variantes, catalogues, catégories et inventaire.
- `orders/` : liste et détail des sous-commandes coopératives.
- `finance/` : factures, PDF, reçus et e-mails.
- `identity/` : profil, adresses, mot de passe, sessions, appareils, jetons et verrouillages.
- `notifications/` : cloche et centre de notifications.
- `inventory/` : rapports PDF.
- `layouts/` : shells administrateur, root, client, collaborateur et storefront.

Les vues partagées sont conservées lorsqu'elles représentent le même parcours métier. Le layout et les actions visibles varient selon le rôle ; les Policies côté serveur restent obligatoires.

## 3. Résultats de la revue UI

### Layouts et navigation

- `layouts.customer` : navigation client adaptée aux petits écrans, profil/avatar et cloche conservés ; les liens boutique, panier, commandes, factures, reçus, profil et sécurité restent accessibles.
- `layouts.user` : navigation dédiée au collaborateur, recentrée sur commandes à préparer, stock, notifications, profil et sécurité.
- `layouts.admin` : menu conditionné par le rôle, navigation horizontale tactile sur petit écran, formulaires et tableaux contraints à la largeur disponible.
- `layouts.root` : navigation root défilante horizontalement sur mobile, formulaires et tableaux de dashboard adaptés aux petits écrans.
- `layouts.storefront` : grille de produits responsive et navigation publique adaptée aux écrans étroits.
- `layouts.carrier` : nouveau layout autonome, navigation Missions/Sécurité/Déconnexion, cartes, boutons tactiles, formulaires et tableaux responsives.

### Dashboards

- Customer : accès organisés entre achats, documents financiers et compte.
- User : priorisation des commandes à préparer et du stock.
- Cooperative Admin : accès rapides aux commandes, à sa coopérative, aux utilisateurs, à l'inventaire et aux factures autorisées.
- Super Admin : supervision explicitement limitée aux coopératives affectées.
- Super Admin Root : tableau de bord global, coopératives, utilisateurs, catégories globales, commandes, inventaire et sécurité.
- Delivery Carrier : boîte de missions avec accès au picking, aux informations de livraison et à la confirmation de l'encaissement COD exact.

### Vues métier partagées

- Les listes longues restent dans des conteneurs à défilement horizontal au lieu de casser la largeur de l'écran.
- Les tableaux placés directement dans les cartes des layouts Admin et Root sont également scrollables sur mobile.
- Les formulaires utilisent des champs fluides, une largeur minimale nulle, des zones tactiles adaptées et une seule colonne sur petit écran.
- Les vues de commandes User conservent une présentation mobile en cartes déjà mise en place.
- Le centre de notifications utilise le layout propre au rôle `user`; la cloche reste un lien vers le centre, avec aperçu clavier/souris et accès direct mobile.

## 4. Changements de cette passe globale

- Création de `resources/views/layouts/carrier.blade.php`.
- Bascule de `delivery/missions/index.blade.php` et `delivery/missions/show.blade.php` vers le layout transporteur dédié.
- Navigation Root horizontalement défilante sur mobile et ajustements des tableaux de dashboard.
- Ajustements des tableaux directement contenus dans les cartes du layout Admin.
- Conservation des adaptations déjà réalisées sur Customer, User, Cooperative Admin et Super Admin.
- Les routes métier ne sont pas remplacées par des routes inventées et aucun accès n'est accordé par la seule présentation UI.

## 5. Règles d'accès à ne jamais affaiblir

- Seul `customer` utilise panier, checkout, adresses de livraison et historique d'achat.
- `user` peut préparer les sous-commandes confirmées et les marquer prêtes à l'envoi ; il ne confirme/refuse pas.
- `cooperative_admin` reste limité à sa coopérative.
- `super_admin` reste limité aux coopératives qui lui sont affectées.
- `super_admin_root` conserve le périmètre global.
- `delivery_carrier` ne voit que ses missions et ne confirme la livraison qu'après le picking ; le montant COD attendu est encaissé exactement.
- Masquer un bouton dans Blade n'est jamais un contrôle d'accès : middleware, Policy, Gate et service métier restent l'autorité.

### Règles Identity de création et d'invitation

Le flux de création et d'invitation est désormais câblé de bout en bout :
- `super_admin_root` conserve la création globale, y compris des comptes `super_admin`, `cooperative_admin` et `user`.
- `super_admin` reçoit `users.create` et `users.invite`, peut créer des comptes `cooperative_admin` et `user`, et envoyer/renvoyer leurs invitations uniquement dans ses coopératives affectées.
- La liste des coopératives du formulaire est limitée par `Cooperative::visibleTo()`.
- La liste `backoffice.users.index` affiche l'action « Créer un utilisateur » uniquement lorsque la Policy `create` l'autorise.
- `CreateUserRequest` valide l'affectation dans `super_admin_cooperative`; `UserManagementService` répète le contrôle dans la transaction avant la création, en verrouillant l'affectation.
- `cooperative_admin` ne peut ni créer ni inviter, même si une permission lui est attribuée manuellement.
- Un nouveau compte reste obligatoirement `pending`; l'invitation d'activation est envoyée par le service dédié.

Les tests Policy et Feature couvrent la création, l'invitation, le périmètre affecté et le refus hors périmètre. L'exécution locale de ces tests reste à confirmer.

## 6. Vérifications locales indispensables

Les fichiers ont été modifiés sur GitHub. Aucun rendu Blade, test Laravel, test navigateur ou test responsive réel n'a été exécuté dans l'environnement Laragon depuis cette intervention.

Après récupération :

```bash
git pull origin feature/Marketplace
php artisan optimize:clear
php artisan view:cache
php artisan view:clear
php artisan route:list
```

Parcours à vérifier :
1. Customer : connexion dédiée, inscription/vérification, boutique, variantes, ajout direct, panier multi-coopératives, checkout, commandes, facture PDF, reçu, profil/adresses, notifications et déconnexion.
2. User : connexion, dashboard, commandes confirmées, commencer préparation, marquer prête à l'envoi, stock, profil/photo/adresse, notifications, sécurité et déconnexion.
3. Cooperative Admin : dashboard, sa coopérative, commandes confirmer/refuser avec motif, utilisateurs consultables, catalogue/produits/variantes, stock, finance autorisée, profil, notifications et sécurité.
4. Super Admin : seules coopératives affectées, utilisateurs dans le périmètre, actions administratives selon les délais, commandes, stock, finance autorisée et sécurité.
5. Super Admin Root : accès global, utilisateurs (y compris customer), coopératives, produits, catégories, commandes, configuration du transporteur, audit et sécurité.
6. Delivery Carrier : connexion professionnelle, missions assignées, détail de sous-commande, picking, encaissement COD exact, confirmation de livraison et déconnexion.
7. Pages publiques : storefront, filtres, catégories, coopératives, fiches produits et formulaires d'inscription/connexion.
8. Finance : consultation et téléchargement privé des PDF, affichage des reçus, mails.
9. Identité : profil, adresse, changement de mot de passe, sessions, appareils de confiance, jetons et avertissement de session.

Tailles d'écran : 320, 375, 430, 768, 1024 et desktop. Contrôler aussi clavier/focus, labels, erreurs de validation, états vides, pagination, longues valeurs, RTL arabe et zoom navigateur.

Tests à exécuter : suites Feature Identity, Customer, Orders, Delivery, Finance, Inventory, Notifications, puis `php artisan test` complet et `vendor/bin/pint --test`.

## 7. Statut

- Structure et rôles inventoriés.
- Layouts des rôles harmonisés et responsive.
- Espace transporteur désormais séparé de l'administration Root.
- Règles d'accès conservées ; écart UserPolicy documenté pour correction dédiée.
- Validation fonctionnelle réelle et tests locaux encore en attente.


## Addendum de correction — permissions Identity et état de recette — 7 décembre 2026

La matrice et les parcours ci-dessus sont un inventaire UI daté du 2 décembre. Les permissions réelles doivent être lues dans `UserPolicy`, les middleware et les services Identity, et non déduites de la présence d'un lien Blade.

### Correction de la gestion des utilisateurs

- `super_admin_root` peut consulter l'annuaire global et gérer les comptes dans le périmètre Root selon ses permissions.
- `super_admin` peut consulter l'annuaire dans le périmètre qui lui est affecté et, si la permission et le scope sont présents, créer/inviter les comptes autorisés dans ce périmètre.
- `cooperative_admin` ne peut pas consulter l'annuaire ni les fiches personnelles des autres utilisateurs ; il ne peut ni créer ni inviter. Le contrôle `UserPolicy::viewAny()` ne l'autorise pas, et `view()` le refuse explicitement.
- `cooperative_admin`, `super_admin` et `user` peuvent consulter/modifier uniquement leur propre profil via les capacités self-service prévues. `super_admin_root` n'utilise pas cet espace de profil interne.
- Les contrôles serveur restent obligatoires même si un lien ou une action est masqué dans Blade.

Les mentions antérieures « cooperative_admin : utilisateurs consultables » ou tout lien vers un annuaire depuis son dashboard sont supersédées par cette règle et par les tests de régression correspondants.

### État de validation

L'utilisateur rapporte que la suite complète `php artisan test` est verte le 7 décembre 2026. Cela ne transforme pas cet audit statique en recette navigateur : le rendu réel, les liens, les états vides, les erreurs, la navigation clavier, les tailles mobiles, le RTL arabe et les documents PDF/e-mails restent à vérifier dans Laragon.

## Addendum — périmètre du profil personnel — 7 décembre 2026

La règle d'accès au profil personnel est actualisée : super_admin, cooperative_admin et user peuvent accéder au self-service de leur propre compte ; super_admin_root n'utilise pas cette route. Le contrôle d'accès est effectué côté serveur par la route et UserPolicy et ne permet pas à un rôle de modifier le profil d'un autre compte.

La suite complète php artisan test a été rapportée verte par l'utilisateur le 7 décembre 2026. Cet état ne constitue pas une recette navigateur complète de toutes les vues, ni une validation des e-mails sortants ou du rendu PDF sur l'environnement cible.


## Addendum — couverture des espaces et actions — 7 décembre 2026

Les espaces Root, super_admin, cooperative_admin, user, customer et delivery_carrier sont cartographiés dans docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md et les rapports propriétaires. Les actions de profil personnel sont désormais cohérentes pour super_admin, cooperative_admin et user ; super_admin_root reste exclu du self-service. Les raccourcis de dashboard restent à recetter route par route, notamment les actions Root redondantes vers le même filtre super_admin.


## Rectification — périmètre cooperative_admin / utilisateurs — 7 décembre 2026

Le présent audit UI ne doit pas trancher le conflit d'accès users : config/authorization.php et UserManagementService/tests Framework accordent lecture/édition de contact limitée dans la coopérative ; UserPolicy et tests Feature refusent annuaire/fiches. cooperative_admin ne peut pas créer/inviter dans les deux versions. Cette règle est en attente d'arbitrage dans docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md. Les vues et liens ne doivent pas être modifiés avant cette décision.

## Rectification des droits cooperative_admin / annuaire utilisateurs — 8 décembre 2026

Cette rectification remplace toutes les affirmations antérieures de ce document selon lesquelles cooperative_admin ne peut pas consulter l'annuaire ou les fiches des utilisateurs de sa coopérative.

Le code courant de `UserPolicy` et `UserManagementController` établit la règle suivante :
- `viewAny` est accordé à `super_admin_root`, `super_admin` et `cooperative_admin` si la permission `users.view` est présente.
- cooperative_admin ne voit dans la liste que les comptes ayant le rôle `user` et le `cooperative_id` de sa propre coopérative.
- cooperative_admin ne peut ouvrir que les fiches de ces utilisateurs de sa coopérative.
- cooperative_admin ne peut pas créer/inviter, changer le rôle ou l'affectation ; la modification autorisée de la fiche est limitée aux coordonnées e-mail et téléphone.
- Le raccourci « Voir les utilisateurs de ma coopérative » est conditionné par `@can('viewAny', User::class)`.
- Les tests à utiliser comme référence sont `UserPolicyTest` et `UserManagementControllerTest`, notamment les cas de cloisonnement entre coopératives.

Les paragraphes historiques contraires dans ce document sont supersédés. La recette locale de ces écrans et l'exécution des tests ciblés restent nécessaires avant validation.
