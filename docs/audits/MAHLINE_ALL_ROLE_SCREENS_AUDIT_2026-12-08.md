# MAHLINE — Audit exhaustif des écrans par rôle

- Date de démarrage : 8 décembre 2026
- Branche de référence : `feature/Marketplace`
- Référentiel : `areda10/mahline_v1`
- Inventaire Git au démarrage : 125 vues Blade sous `resources/views`, 3 fichiers de routes, 87 contrôleurs HTTP.
- Statut : **EN COURS — audit statique par lots, recette navigateur non effectuée**.
- Périmètre : tous les écrans accessibles par rôle, layouts, navigation, formulaires, actions, données affichées, états vides/erreurs, autorisations, liens, responsive et cohérence FR/AR/EN.

> Ce rapport ne certifie pas une page simplement parce que sa vue existe ou que sa route est déclarée. Chaque écran doit être rapproché de son contrôleur, de ses services, de ses Policies/Gates, des tests et de ses états métier. Aucun test Laravel ni navigateur Laragon n'a été exécuté par cette passe GitHub.

## 1. Méthode et critères de contrôle

Pour chaque écran et chaque action :
1. Identifier le rôle et le middleware de route.
2. Vérifier le contrôleur, les données injectées à Blade et les scopes.
3. Vérifier Policy/Gate/permission au niveau serveur, pas seulement les directives Blade.
4. Vérifier que les liens et formulaires pointent vers des routes existantes, avec la bonne méthode HTTP et les bons paramètres.
5. Vérifier les formulaires : validation, conservation de `old()`, erreurs, CSRF, confirmations des actions destructives et état après succès/échec.
6. Vérifier les listes : recherche, filtres, pagination, tri, état vide, données longues et périmètre multi-coopératives.
7. Vérifier les transitions métier : boutons affichés uniquement dans les états autorisés ; aucune transition V2 présentée comme disponible.
8. Vérifier les valeurs monétaires et les quantités selon les contrats V1.
9. Vérifier les langues FR/AR/EN, le RTL, les libellés, dates, formats et notifications.
10. Vérifier responsive, clavier, focus, labels, contraste et zones tactiles.
11. Rattacher chaque défaut à un test de régression et à la documentation propriétaire du domaine.

## 2. Matrice fonctionnelle des rôles — référence de travail

| Rôle | Écrans à couvrir | Frontière non négociable |
|---|---|---|
| `super_admin_root` | Dashboard et vue globale des commandes, coopératives et publications, comptes et affectations super_admin, catégories globales, catalogues/produits/variantes par coopérative, commandes et décisions Root, inventaire et sécurité stock, factures, COD, missions transporteur, création du compte livreur, incidents médias, sessions/appareils/jetons/verrouillages, adresse, mot de passe, notifications | Périmètre global. Les actions Root de cycle de vie doivent passer par les services canoniques et exiger les motifs/états prévus. |
| `super_admin` | Dashboard limité aux coopératives affectées, liste et gestion des coopératives du périmètre, annuaire utilisateurs du périmètre, création/invitation permise, affectations personnelles, catalogues/catégories/produits/variantes, commandes et décisions déléguées, inventaire, rapports de sécurité, factures si permission, profil/adresse/sécurité/notifications | Aucune donnée ou action hors des coopératives affectées. Pas de privilège Root ni de parcours d'achat client. |
| `cooperative_admin` | Dashboard de sa coopérative, fiche coopérative, catalogue/catégories/produits/variantes, utilisateurs de sa coopérative, commandes confirmer/refuser, inventaire/comptages/quarantaines/rapports selon permission, factures si permission, profil/adresse/sécurité/notifications | Uniquement sa coopérative. Peut consulter les comptes de rôle `user` de sa coopérative ; ne peut pas créer/inviter ni gérer les rôles/affectations. Les modifications des fiches sont limitées aux coordonnées autorisées. |
| `user` | Dashboard, commandes confirmées à préparer, préparation et passage prêt à expédier, lecture stock et actions de sécurité stock autorisées, profil/adresse/sécurité/notifications | Aucun parcours client, aucune décision confirmer/refuser, aucune gestion utilisateurs, aucune fonction manager non autorisée. |
| `customer` | Storefront localisé, catalogue et fiches produits, panier et checkout direct/panier, commandes/sous-commandes et annulation éligible, factures/PDF et reçus COD, profil/photo/adresses, mot de passe/appareils/sessions selon routes, notifications | Accès strict à ses propres données. Seul rôle autorisé à acheter, posséder panier et checkout. |
| `delivery_carrier` | Liste filtrée des missions, filtres/recherche, détail mission, prise en charge, confirmation livraison/COD, bon de livraison PDF, notifications, langue, mot de passe et avertissement de session | Ne voit que ses missions affectées. Prise en charge avant livraison ; montant COD exact ; aucune navigation back-office. |

Cette matrice est une carte d'audit, pas une nouvelle attribution de permissions.

## 3. Inventaire des vues par espace

Inventaire relevé dans l'arbre Git au démarrage (125 vues) :

- Authentification commune : `auth/*`, changement forcé, invitation, réinitialisation.
- Root : `super-admin-root/*`, `layouts/root.blade.php`.
- Back-office partagé : `backoffice/*`, `layouts/admin.blade.php`.
- Coopérative : `cooperative-admin/dashboard.blade.php`.
- Membre : `user/dashboard.blade.php`, `layouts/user.blade.php`.
- Client : `customer/*`, `storefront/*`, `layouts/customer.blade.php`.
- Transporteur : `delivery/*`, `layouts/carrier.blade.php`.
- Commandes : `orders/cooperative/*`.
- Finance : `finance/*`.
- Inventaire : `backoffice/inventory/*`, `inventory/*`.
- Identité/sécurité : `identity/*`.
- Notifications : `notifications/*`.
- Layouts et composants transversaux : `layouts/*`, `components/*`.

Les vues PDF et e-mail sont auditées comme documents sortants séparés des écrans interactifs. Les vues partagées doivent être contrôlées avec chacun des rôles qui peut réellement atteindre leur route.

## 4. Constats confirmés dans la première passe

### 4.1 Gestion des utilisateurs — règle cooperative_admin actualisée

Le code actuel de `UserPolicy` autorise `viewAny` pour Root, super_admin et cooperative_admin si `users.view` est présent. `UserManagementController::index` applique ensuite les filtres de périmètre :
- cooperative_admin : uniquement les utilisateurs ayant le rôle `user` et le même `cooperative_id` ;
- super_admin : uniquement les utilisateurs rattachés à ses coopératives affectées ;
- Root : annuaire global hors comptes Root eux-mêmes dans cet écran.

La consultation d'une fiche passe par `Gate::authorize('view', $user)`. Pour cooperative_admin, la Policy limite la fiche à un compte interne du rôle `user` dans sa coopérative. La modification par cooperative_admin est limitée à l'e-mail et au téléphone ; elle ne peut pas modifier le prénom/nom, le rôle ou l'affectation. Il ne peut ni créer ni inviter. Le raccourci du menu coopératif est conditionné à `@can('viewAny', User::class)` et pointe vers `backoffice.users.index`.

**Conséquence documentaire :** les anciens paragraphes affirmant que cooperative_admin ne peut pas consulter l'annuaire sont obsolètes et doivent être remplacés par la règle ci-dessus. Les tests `UserPolicyTest` et `UserManagementControllerTest` sont les références de régression à exécuter localement.

### 4.2 Notifications transporteur

La route du centre de notifications autorise explicitement les six rôles, dont `delivery_carrier`. Le layout transporteur actuel inclut `notifications._bell`. Les anciennes descriptions qui omettent la cloche transporteur sont incomplètes.

### 4.3 Espaces volontairement limités ou incomplets

- Root : le compte propose adresse, mot de passe, notifications et sécurité centrale ; aucun formulaire complet de profil personnel avec photo/prénom/nom/téléphone n'a été identifié dans l'espace Root.
- Transporteur : le layout propose missions, notifications et mot de passe ; aucune page autonome de profil personnel, de sessions/appareils ou d'historique de sécurité dédié au transporteur n'a été identifiée. La session courante est toutefois protégée et son avertissement est inclus.
- Statistics : les KPI présents dans les dashboards ne prouvent pas l'existence d'un module autonome de statistiques, rapports historiques ou exports.

Ces points sont des limites fonctionnelles à arbitrer, pas automatiquement des bugs.

### 4.4 Gestion des utilisateurs — filtres de rôle incohérents

Le filtre « Rôle » de `backoffice.users.index` proposait auparavant tous les rôles actifs, alors que le résultat était déjà restreint par rôle et périmètre. Pour cooperative_admin, seul le rôle `user` est consultable ; pour super_admin, le rôle `super_admin_root` est exclu de cet annuaire. Ces options pouvaient donc produire des recherches vides sans expliquer la raison.

Correction appliquée : `UserManagementController::index` fournit désormais uniquement les rôles visibles par l'acteur (cooperative_admin : `user` uniquement ; super_admin : rôles actifs hors `super_admin_root`). Une assertion a été ajoutée au test Feature de listing cooperative_admin pour vérifier l'absence des options customer et super_admin_root.

Commits :
- `f41d8c6594d22123e2581225ba159db776122df8` — filtre des rôles selon le périmètre visible.
- `af3c58ee73cbff1af698dcefc04ceaf9bccf4609` — test Feature.

Le test doit encore être exécuté dans Laragon.

### 4.5 Dashboard Root — ancre de raccourci des commandes en attente

La carte « Commandes en attente » pointait vers `#pending-cooperative-orders`, identifiant absent de la page des statistiques de commandes. Le raccourci arrivait donc en haut de page au lieu du centre de suivi. Correction : le lien cible maintenant la section existante `#order-lifecycle`. Une assertion a été ajoutée à `BackOfficeDashboardControllerTest`.

Commits :
- `30b7818c59e3203d8e8b7d51985aaa123bd007dc` — correction du lien.
- `2df172411d3b01618515e2c6a4d286b18167a5f1` — test de navigation.

Le test doit encore être exécuté dans Laragon.

### 4.6 Vues legacy

`resources/views/backoffice/dashboard.blade.php` est recensée comme template legacy : le contrôleur BackOfficeDashboard actuel rend les vues `super-admin.dashboard` ou `cooperative-admin.dashboard`. Ne pas supprimer le template avant recherche exhaustive des références.

## 5. État des contrôles

| Lot | État au 8 décembre | Reste à faire |
|---|---|---|
| Inventaire des vues | Fait : 125 vues recensées | Relier individuellement chaque vue à route, contrôleur et rôle |
| Routes et groupes de rôles | Première passe faite sur `routes/web.php` | Contrôler les noms, méthodes, paramètres et middlewares de chaque action |
| Dashboards et layouts | Première passe partielle | Examiner chaque raccourci et chaque état responsive |
| Gestion utilisateurs | Code Policy/Controller/menu relu | Exécuter les tests et vérifier les parcours navigateur des trois rôles |
| Storefront / Customer | Cartographie connue | Revue individuelle de chaque page et du parcours complet |
| Catalog / Products / Categories | Cartographie connue | Revue de chaque index/show/create/edit, formulaires, variantes et publication |
| Orders / Delivery | Cartographie connue et quelques pages relues | Revue de chaque état/action et scénarios croisés |
| Inventory | Cartographie connue | Revue de chaque workspace, comptage, quarantaine, seuil, rapport et permission |
| Finance | Cartographie connue | Revue de chaque liste/détail/PDF et scope par rôle |
| Identity / Security | Cartographie connue | Revue des formulaires, sessions, appareils, jetons, verrouillages et erreurs |
| Notifications | Routes et layouts partiellement relus | Vérifier routage, contenu, lien cible, lecture, pagination et langues |
| FR/AR/EN et RTL | Non certifié | Recette écran par écran |
| Responsive / accessibilité | Non certifié | Recette 320/375/430/768/1024/1440 px, clavier et lecteur d'écran |
| Tests | Aucun résultat nouveau revendiqué | Exécuter tests ciblés puis suite complète dans Laragon/MySQL |

## 6. Ordre des prochaines passes

1. Terminer les layouts et dashboards des six rôles ; supprimer les liens morts, doublons et accès 403 depuis l'interface.
2. Root : administration coopératives/utilisateurs/affectations/catalogue/commandes/finance/livraison/sécurité.
3. super_admin et cooperative_admin : périmètres, catalogue, utilisateurs, commandes, inventaire et finance.
4. user : préparation, stock, sécurité et self-service.
5. customer : boutique, panier, checkout, commandes, documents, profil et sécurité.
6. delivery_carrier : missions, transitions, COD, PDF et notifications.
7. Vues partagées, traductions, RTL, responsive, états d'erreur/vides et documents PDF/e-mails.
8. Ajouter les tests de régression pour chaque anomalie confirmée, mettre à jour les audits propriétaires et consolider les anciennes documentations contradictoires.

## 7. Critère de clôture

Un écran est « audité » seulement lorsque sa route, son contrôleur, son scope, ses Policies/Gates, ses données Blade, ses actions, ses états, ses traductions et son rendu sont vérifiés. Un rôle est « validé » lorsque tous ses écrans et parcours critiques ont passé les tests et la recette manuelle. L'audit global reste **EN COURS** jusqu'à validation des six rôles.

Aucun changement n'est envoyé vers `main`.
