# Audit et ergonomie des espaces Customer et User

- **Date :** 2 décembre 2026
- **Branche :** `feature/Marketplace`
- **Périmètre :** vues Customer et rôle Identity `user` (collaborateur de coopérative)
- **Statut :** première passe UI réalisée ; validation navigateur et tests locaux encore nécessaires.

## 1. Constats de l'audit

### Customer

Fichiers examinés :
- `resources/views/layouts/customer.blade.php`
- `resources/views/customer/dashboard.blade.php`
- `resources/views/customer/orders/index.blade.php`
- `resources/views/customer/orders/show.blade.php`
- `resources/views/customer/profile/edit.blade.php`
- `resources/views/notifications/_bell.blade.php`

Constats :
- Les parcours métier et les liens de factures/reçus existaient déjà.
- Le layout regroupait beaucoup de liens dans l'en-tête ; sur petit écran, la navigation devenait dense.
- Le tableau de bord présentait les accès comme une succession de boutons, sans hiérarchie claire entre achats, documents et compte.
- Le suivi d'une commande et de ses sous-commandes était déjà séparé ; cette règle métier est conservée.
- La cloche de notifications existante est conservée, ainsi que le filtrage par utilisateur.
- Le profil sépare les informations personnelles du carnet d'adresses ; ce comportement est conservé.

### User (collaborateur de coopérative)

Fichiers examinés :
- `resources/views/user/dashboard.blade.php`
- `resources/views/identity/profile/edit.blade.php`
- `resources/views/orders/cooperative/index.blade.php`
- `resources/views/orders/cooperative/show.blade.php`
- `resources/views/layouts/admin.blade.php`
- `app/Domains/Dashboard/Http/Controllers/UserDashboardController.php`
- `app/Domains/Orders/Http/Controllers/CooperativeOrderController.php`
- routes correspondantes de `routes/web.php`

Constats :
- Le collaborateur utilisait le layout back-office partagé avec les administrateurs, donc une navigation trop chargée pour ses tâches.
- Son tableau de bord ne mettait pas assez en avant les deux tâches opérationnelles : préparer les commandes confirmées et consulter le stock.
- Les vues de liste/détail des sous-commandes étaient partagées avec les administrateurs ; la liste reposait sur un tableau peu adapté au mobile.
- Les routes autorisent déjà le rôle `user` à consulter les sous-commandes et à démarrer/terminer la préparation ; la confirmation/refus reste réservée à `cooperative_admin`, et les décisions administratives à `super_admin` / root selon les délais.

## 2. Changements réalisés

### Customer
- En-tête et navigation retravaillés pour petits écrans : liens regroupés dans une barre défilante horizontalement, zones tactiles plus confortables.
- Hiérarchie visuelle clarifiée dans le layout et les cartes.
- Tableau de bord restructuré autour de trois parcours : boutique/panier/commandes, documents financiers, compte/sécurité.
- Les liens existants et les routes métier n'ont pas été remplacés.
- Cloche de notifications et accès au profil conservés.

### User
- Nouveau layout dédié `resources/views/layouts/user.blade.php`, avec navigation limitée à Accueil, Commandes à préparer, Stock, Notifications, Profil et Sécurité.
- Tableau de bord recentré sur les tâches du collaborateur, sans afficher d'indicateurs non fournis par le contrôleur.
- Liste et détail des sous-commandes utilisent désormais le layout dédié pour le rôle `user`.
- La liste des commandes devient une présentation en cartes sur petit écran au lieu d'imposer le défilement horizontal d'un large tableau.
- Le profil du rôle `user` utilise aussi le layout dédié.

## 3. Règles d'accès préservées

Aucune Policy, permission, règle métier ou route d'écriture n'a été élargie par cette passe UI.

- Customer reste le seul rôle qui utilise le panier, le checkout et son historique d'achats.
- User peut consulter les sous-commandes de son périmètre, démarrer la préparation d'une sous-commande confirmée et la marquer prête à l'envoi.
- User ne peut pas confirmer/refuser une sous-commande, ni accéder aux fonctions de gestion des utilisateurs réservées aux rôles autorisés.
- Les contrôles serveur et Policies restent l'autorité ; masquer un lien dans une vue ne remplace jamais leur vérification.

## 4. Fichiers modifiés

- `resources/views/layouts/customer.blade.php`
- `resources/views/customer/dashboard.blade.php`
- `resources/views/layouts/user.blade.php` (nouveau)
- `resources/views/user/dashboard.blade.php`
- `resources/views/identity/profile/edit.blade.php`
- `resources/views/orders/cooperative/index.blade.php`
- `resources/views/orders/cooperative/show.blade.php`

## 5. Validation restante

Cette intervention a été faite via les fichiers de la branche GitHub. Les tests ne sont pas réputés exécutés.

À vérifier localement :
1. `php artisan optimize:clear`
2. `php artisan view:cache`
3. `php artisan view:clear`
4. Parcours Customer : connexion, dashboard, boutique, panier, commandes/détail, profil/adresses, notifications, factures PDF.
5. Parcours User : connexion, dashboard, boîte de commandes, détail, commencer préparation, marquer prête à l'envoi, stock, profil/photo/adresse, notifications et déconnexion.
6. Vérifier sur largeur mobile (320–480 px), tablette et desktop.
7. Exécuter les tests ciblés Orders, Identity profile, Notifications et la suite complète.

Les vues checkout, panier, authentification client, finance, storefront et les autres espaces administratifs ne sont pas déclarées auditées exhaustivement dans cette première passe.
