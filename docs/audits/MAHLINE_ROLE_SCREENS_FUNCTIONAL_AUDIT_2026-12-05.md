# MAHLINE — Audit fonctionnel des écrans par rôle

- Date : 5 décembre 2026
- Branche auditée : `feature/Marketplace`
- HEAD au démarrage de l'audit : `92c2017dda5546cb9cc1db2664b1f3f704775497`
- Méthode : inventaire Git des vues Blade, contrôleurs HTTP, routes nommées, layouts, policies et tests Feature existants.
- Limite : audit statique du dépôt GitHub. Aucune navigation dans le navigateur Laragon ni exécution PHPUnit/Pint depuis cet audit.

## 1. Résultat global

Les espaces principaux sont présents et reliés pour les rôles Root, super_admin, cooperative_admin, user, customer et delivery_carrier. Les parcours les plus complets sont Customer (boutique, panier, checkout, commandes, factures/reçus), cooperative_admin (coopérative, catalogue, opérations, profil) et user (préparation, stock, profil).

Un défaut réel de navigation a été trouvé puis corrigé : le tableau de bord cooperative_admin proposait un lien vers l'annuaire des utilisateurs, alors que `UserPolicy::viewAny` réserve cette consultation à Root et super_admin. La route répond donc 403 pour cooperative_admin. Le lien a été retiré et un test de régression ajouté.

## 2. Matrice des espaces

| Rôle | Écrans présents et reliés | Limites / éléments absents |
|---|---|---|
| `super_admin_root` | Dashboard global, statistiques commandes, coopératives, utilisateurs, affectations super_admin, catégories globales, catalogues/produits, commandes, inventaire, suivi global Delivery, reçus COD, factures, sécurité, notifications, adresse personnelle | Pas d'écran complet de profil personnel avec photo et informations modifiables ; l'espace compte expose surtout l'adresse et la sécurité. |
| `super_admin` | Dashboard affectations, coopératives assignées, utilisateurs dans le périmètre, inventaire, commandes, factures si permission, catalogue contextuel, sécurité, notifications | Pas d'accès global Root ; pas de parcours client ; aucun écran distinct de statistiques consolidées complet. |
| `cooperative_admin` | Dashboard coopératif, fiche coopérative, catalogues/catégories/produits/variantes, commandes, inventaire, factures si permission, profil personnel (photo, prénom, nom, téléphone, adresse), sécurité, notifications | La gestion/consultation des fiches personnelles des autres utilisateurs est interdite par décision métier. Le raccourci erroné vers l'annuaire a été supprimé. |
| `user` | Dashboard personnel, commandes à préparer, espace stock, signalement sécurité inventaire selon permission, profil personnel (photo, prénom, nom, téléphone, adresse), sécurité, notifications | Pas de gestion de stock réservée aux managers ; pas de finance, gestion utilisateurs ou parcours client. L'espace stock est conditionné aux permissions métier. |
| `customer` | Boutique, fiche produit, panier, checkout direct et panier, commandes et sous-commandes, annulation éligible, profil/photo/adresses, factures et PDF, reçus COD, notifications | Préférences de notifications et gestion/révocation individuelle des sessions client reportées V2 ; PDF des reçus COD non livré ; pas de paiement en ligne/moyens de paiement en V1. |
| `delivery_carrier` | Liste des missions avec statuts/filtres, détail mission, prise en charge, livraison et saisie COD, notifications, changement mot de passe | Pas de page profil personnel/photo/adresse ; pas de tableau de bord distinct ni d'historique personnel de sécurité au-delà du mot de passe/session active. |

## 3. Contrôle des layouts et de la navigation

- `layouts.root` : menu global de gestion, activité, finance/livraison et compte ; cloche de notifications ; déconnexion POST.
- `layouts.admin` : menus distincts selon super_admin et cooperative_admin ; liens catalogue contextuels conditionnés aux Gates ; finance conditionnée à `finance.invoices.view`.
- `layouts.user` : dashboard, commandes à préparer, stock, profil, mot de passe, sessions/appareils, notifications et déconnexion.
- `layouts.customer` : achats, panier, commandes, finance, profil/adresses, sécurité, notifications et déconnexion.
- `layouts.carrier` : missions, sécurité, notifications et déconnexion.
- Les pages de profil cooperative_admin/user intègrent photo privée, informations personnelles et adresse ; le changement d'e-mail conserve un workflow séparé.
- Les vues Finance sélectionnent le layout correspondant au rôle et le contrôleur applique le scope client / coopérative assignée / Root.
- Les notifications sont accessibles par une route commune avec rôle explicite et sont lues via la relation de l'utilisateur connecté.

## 4. Anomalie trouvée et correction appliquée

### Lien annuaire interdit depuis le dashboard cooperative_admin

**Fichiers concernés :**
- `resources/views/cooperative-admin/dashboard.blade.php`
- `app/Domains/Identity/Authorization/Policies/UserPolicy.php`
- `app/Domains/Identity/UserManagement/Http/Controllers/UserManagementController.php`

**Cause racine :**
- Le dashboard affichait un lien vers `backoffice.users.index`.
- Le contrôleur appelle `Gate::authorize('viewAny', User::class)`.
- `UserPolicy::viewAny` n'autorise que `super_admin_root` et `super_admin`, avec la permission `users.view`.
- Les tests Feature confirment que cooperative_admin ne peut pas consulter l'annuaire ni les détails d'autres utilisateurs, même dans sa propre coopérative.

**Correction :**
- Suppression du raccourci « Consulter les utilisateurs » dans le dashboard cooperative_admin.
- Ajout d'un test `test_cooperative_admin_dashboard_does_not_link_to_forbidden_user_directory` dans `BackOfficeDashboardControllerTest`.

Commits :
- `2b8334fb16beb8605f9930448c9953658d3350a6` — correction de la vue.
- `dc4fa4cbfc6b41b5bab7398e0b1a42fc18be6e43` — test de régression.

Le test ajouté après la dernière confirmation utilisateur doit encore être exécuté localement.

## 5. Contrôles d'accès examinés

- Dashboard back-office partagé : réservé à `super_admin` et `cooperative_admin` ; le contrôleur refuse les autres rôles.
- Dashboard `user` : réservé à `user`.
- Dashboard Root et routes Root : middleware de rôle `super_admin_root`.
- Profil interne : routes limitées à `cooperative_admin,user`, puis vérification de propriété via `UserPolicy`.
- Adresse : le contrôleur délègue à `AddressService`, qui passe par `UserAddressOwnerGateway` et `AddressPolicy`.
- Annuaire : Gate `viewAny` puis scope par rôle/coopératives ; cooperative_admin n'a pas le droit de consultation des fiches personnelles.
- Finance : factures limitées au client propriétaire, au Root global, au super_admin sur ses coopératives assignées et au cooperative_admin sur sa coopérative ; les reçus client sont limités au `customer_id` connecté.
- Commandes : les requêtes sont limitées à Root global, super_admin affecté ou coopérative de l'acteur ; les transitions passent par les services Orders/Inventory/Delivery.
- Inventaire : les données sont récupérées par les services métier et les actions de gestion sont transmises à la vue selon les permissions ; le rôle user n'est pas promu manager.
- Notifications : liste, ouverture, lecture individuelle et lecture globale utilisent exclusivement les notifications du compte connecté.
- Livraison transporteur : les missions sont requêtées avec le `carrier_id` associé au compte connecté.

## 6. Écrans / lots restant à décider ou développer

Priorité fonctionnelle, sans remettre en cause les parcours déjà présents :

1. **Profil Root complet** : décider si Root doit disposer du même self-service (photo, prénom, nom, téléphone) que cooperative_admin/user. Aujourd'hui l'espace Root expose l'adresse personnelle et les écrans de sécurité, pas le formulaire complet.
2. **Profil transporteur** : décider si le transporteur doit modifier ses informations personnelles, sa photo et son adresse. Aujourd'hui l'espace carrier est volontairement centré sur les missions et le mot de passe.
3. **Statistics** : la spécification existe, mais aucun espace autonome de KPI/statistiques n'est recensé dans les vues/controllers. Les statistiques actuelles sont des indicateurs de dashboard, pas un module Statistics complet.
4. **Journal d'audit consultable** : le domaine possède un contrôleur de lecture JSON et le dashboard Root montre une activité récente simplifiée ; aucun écran Blade dédié de recherche/filtrage du journal d'audit n'a été identifié.
5. **Recette responsive et accessibilité** : le CSS est présent, mais les largeurs 360/390/768/1024/1440 px, le clavier seul, le focus, les menus tactiles et les contrastes doivent être contrôlés dans un navigateur réel.

Ces points sont des absences constatées dans l'inventaire du dépôt ; les profils Root/carrier et l'interface d'audit nécessitent une décision de périmètre avant développement. Statistics reste à traiter selon le registre V1 et sa spécification.

## 7. Vérifications locales

L'utilisateur confirme que les tests précédemment demandés sur profils, adresses et notifications sont verts. Cette confirmation ne couvre pas le nouveau test dashboard ci-dessus.

À exécuter après synchronisation :

```powershell
git pull origin feature/Marketplace

php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Feature/Domains/Identity/Users/UserProfileControllerTest.php
php artisan test tests/Feature/Domains/Identity/Users/PersonalAddressControllerTest.php
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
php artisan test tests/Feature/Domains/Notifications/InternalNotificationCenterTest.php
php vendor/bin/pint --test
```

La suite complète et le parcours navigateur par rôle restent à valider avant release. Aucun merge vers `main` n'a été effectué.


## Addendum — accès au profil super_admin — 7 décembre 2026

La matrice et le contrôle de routes ci-dessus décrivent l'état observé le 5 décembre. Depuis, l'accès au profil personnel interne a été aligné sur la règle suivante : `super_admin`, `cooperative_admin` et `user` peuvent modifier leur propre profil ; `super_admin_root` n'utilise pas cet espace. La Policy vérifie toujours que l'acteur est le propriétaire de la fiche. Cette correction ne donne pas à un super_admin un accès aux fiches personnelles hors de son périmètre.

Validation communiquée par l'utilisateur le 7 décembre 2026 : `BackOfficeDashboardControllerTest`, `UserProfileControllerTest` et la suite complète `php artisan test` sont verts. La recette navigateur de tous les rôles reste distincte et n'est pas certifiée par ces tests.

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
