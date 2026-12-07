# Audit approfondi des espaces Customer, User, Cooperative Admin et Super Admin

- **Date :** 2 décembre 2026
- **Branche :** `feature/Marketplace`
- **Périmètre :** Customer, collaborateur `user`, `cooperative_admin`, `super_admin`
- **Statut :** audit statique des vues, layouts, routes et contrôleurs ciblés ; améliorations UI poussées ; validation navigateur et tests locaux encore nécessaires.

## 1. Résumé

Les parcours Customer et User disposent désormais d'une hiérarchie plus claire et d'une navigation adaptée aux écrans étroits. Les espaces `cooperative_admin` et `super_admin` conservent un layout back-office commun, mais leurs dashboards présentent maintenant des objectifs distincts : gestion opérationnelle de sa coopérative pour le premier, supervision du périmètre affecté pour le second.

Une incohérence de présentation a été corrigée : la page des notifications du rôle `user` utilisait le layout administrateur au lieu de son layout dédié.

**Point d'attention d'autorisation à traiter séparément :** la lecture de `UserPolicy` révèle un écart avec la règle produit précédemment définie. La méthode `create` n'autorise que `super_admin_root`, alors que la règle attendue réserve la création à `super_admin_root` et `super_admin`. La méthode `resendInvitation` accepte aussi `cooperative_admin` pour des comptes `user` en attente, alors que la règle attendue interdit à `cooperative_admin` de créer ou d'inviter des utilisateurs. Cette incohérence n'a pas été modifiée dans cet audit UI afin de ne pas changer silencieusement les autorisations ; elle doit être corrigée avec les tests de Policy correspondants.

## 2. Audit Customer

### Fichiers et parcours examinés

- `resources/views/layouts/customer.blade.php`
- `resources/views/customer/dashboard.blade.php`
- `resources/views/customer/orders/index.blade.php`
- `resources/views/customer/orders/show.blade.php`
- `resources/views/customer/profile/edit.blade.php`
- `resources/views/notifications/_bell.blade.php`
- `resources/views/notifications/index.blade.php`
- routes Customer, panier, commandes, profil et notifications de `routes/web.php`

### Constats et état

- Le dashboard sépare les achats, les documents financiers et les paramètres du compte.
- L'historique affiche les commandes du client ; le détail conserve une section distincte par sous-commande/cooperative. Aucun regroupement de toutes les commandes d'une coopérative dans un historique unique n'a été introduit.
- Le profil distingue les informations personnelles du carnet d'adresses. Les formulaires de modification, ajout, sélection d'adresse principale et suppression sont présents.
- La navigation client contient beaucoup de destinations, mais elle passe en défilement horizontal sur mobile.
- La cloche est un lien vers le centre de notifications ; l'aperçu au survol/focus n'est pas un menu tactile garanti sur mobile. L'accès au centre reste disponible par le lien.
- Les actions de commande et de profil pointent vers les routes Customer dédiées et protégées par le rôle `customer`.

## 3. Audit User (collaborateur)

### Fichiers et parcours examinés

- `resources/views/layouts/user.blade.php`
- `resources/views/user/dashboard.blade.php`
- `resources/views/identity/profile/edit.blade.php`
- `resources/views/orders/cooperative/index.blade.php`
- `resources/views/orders/cooperative/show.blade.php`
- `resources/views/notifications/index.blade.php`
- `app/Domains/Dashboard/Http/Controllers/UserDashboardController.php`
- `app/Domains/Orders/Http/Controllers/CooperativeOrderController.php`
- routes User, commandes, stock, profil, sécurité et notifications

### Constats et état

- Le layout dédié réduit le menu aux tâches du collaborateur : accueil, commandes à préparer, stock, notifications, profil et sécurité.
- Le dashboard n'invente pas de statistiques ; il met en avant les commandes confirmées à préparer et l'accès au stock.
- La liste des sous-commandes utilise une présentation mobile en cartes ; le détail conserve les informations de commande, d'articles, de livraison et l'historique.
- Les actions de préparation sont affichées selon le statut ; le collaborateur ne reçoit pas les formulaires de confirmation/refus ni les décisions administratives.
- Le profil utilise le layout dédié et conserve les formulaires de photo, informations personnelles et adresse personnelle.
- **Correction appliquée :** `notifications.index` choisit maintenant `layouts.user` pour le rôle `user`, et non `layouts.admin`.

## 4. Audit Cooperative Admin

### Fichiers et parcours examinés

- `resources/views/cooperative-admin/dashboard.blade.php`
- `resources/views/layouts/admin.blade.php`
- vues partagées `backoffice/cooperatives`, `backoffice/users`, `backoffice/products`, `backoffice/catalogs`, `backoffice/categories`, `backoffice/inventory`
- vues partagées de commandes et notifications
- `BackOfficeDashboardController`, `UserManagementController`, `UserPolicy` et groupes de routes `backoffice.*`

### Constats et état

- Le dashboard utilise les données filtrées par `Cooperative::visibleTo($user)` ; le périmètre d'affichage est donc déterminé côté serveur, pas par le menu.
- Le menu back-office est partagé avec `super_admin`, mais les destinations sont conditionnées par le rôle et les vues métier s'appuient sur les Policies.
- Le dashboard met maintenant en avant les commandes, la fiche de coopérative, la consultation des utilisateurs, l'inventaire et les factures lorsque la permission financière est accordée.
- La liste des utilisateurs ne présente pas de bouton de création dans cette vue. Les formulaires d'actions sur une fiche utilisent des directives `@can` pour ne montrer que les opérations autorisées.
- **Point d'autorisation à corriger :** `UserPolicy::resendInvitation` autorise actuellement un `cooperative_admin` à renvoyer l'invitation d'un compte `user` en attente. Cela ne correspond pas à la règle produit « pas de création ni d'invitation par cooperative_admin ».

## 5. Audit Super Admin

### Fichiers et parcours examinés

- `resources/views/super-admin/dashboard.blade.php`
- `resources/views/layouts/admin.blade.php`
- vues partagées `backoffice/cooperatives`, `backoffice/users`, `backoffice/products`, `backoffice/catalogs`, `backoffice/categories`, `backoffice/inventory`
- vues de commandes, finance et notifications liées aux routes `backoffice.*`
- `BackOfficeDashboardController`, `UserManagementController`, `UserPolicy` et groupes de routes `backoffice.*`

### Constats et état

- Le dashboard et les listes utilisent les coopératives retournées par `visibleTo($user)`, ce qui maintient le périmètre affecté au Super Admin.
- Le dashboard distingue maintenant explicitement la supervision des coopératives affectées de la gestion de sa propre coopérative.
- Les accès rapides donnent la priorité aux commandes, aux coopératives affectées, aux utilisateurs du périmètre, à l'inventaire et aux factures si autorisées.
- Le menu commun reste acceptable pour limiter la duplication, mais les vues partagées doivent continuer à utiliser les Policies pour chaque action.
- **Point d'autorisation à corriger :** `UserPolicy::create` est actuellement limité à `super_admin_root`. La règle produit attend que `super_admin` puisse également créer/inviter dans son périmètre, sans permettre à `cooperative_admin` de le faire.

## 6. Modifications effectuées dans cet audit

- `resources/views/notifications/index.blade.php` : sélection du layout dédiée au rôle `user` ; mise en page mobile du centre de notifications.
- `resources/views/layouts/admin.blade.php` : navigation administrateur défilante horizontalement sur les écrans étroits, sans supprimer les destinations.
- `resources/views/cooperative-admin/dashboard.blade.php` : accès rapides et libellés orientés gestion de sa coopérative.
- `resources/views/super-admin/dashboard.blade.php` : accès rapides et libellés orientés supervision des coopératives affectées.

Les améliorations Customer/User déjà présentes dans la première passe sont conservées.

## 7. Règles métier et sécurité à préserver

- Seul le rôle `customer` utilise le panier, le checkout, les adresses de livraison et l'historique d'achat.
- `user` prépare les sous-commandes confirmées et les marque prêtes à l'envoi ; il ne confirme/refuse pas.
- `cooperative_admin` agit uniquement sur sa coopérative et conserve la décision de confirmation/refus qui lui est attribuée.
- `super_admin` agit uniquement sur ses coopératives affectées et intervient selon les délais métier prévus.
- `super_admin_root` conserve le périmètre global.
- Les vues ne remplacent jamais les middlewares, Policies, Gates et contrôles des services métier.

## 8. Validation locale requise

Aucun test Laravel ni rendu navigateur n'a été exécuté depuis cette intervention GitHub.

Depuis Laragon, sur la branche `feature/Marketplace` :

```bash
git pull origin feature/Marketplace
php artisan optimize:clear
php artisan view:cache
php artisan view:clear
```

Parcours à contrôler :
1. Customer : connexion par `/customer/login`, dashboard, boutique, panier, commandes, détail par coopérative, profil, adresses, notifications, factures PDF et reçus.
2. User : connexion par `/authentication/login`, dashboard, commandes, début/fin de préparation, stock, profil, adresse, notifications et déconnexion.
3. Cooperative Admin : dashboard, fiche de coopérative, utilisateurs visibles, produits/catalogues, commandes à confirmer/refuser, inventaire, notifications et sécurité.
4. Super Admin : dashboard, seules coopératives affectées, utilisateurs du périmètre, commandes et décisions administratives après délai, inventaire, finance, notifications et sécurité.
5. Responsive : 320 px, 375 px, 768 px et desktop ; vérifier les tableaux, formulaires, menus, cloche, boutons et pagination.
6. Tests ciblés : Customer profile/orders, User profile, Orders cooperative controller/policies, Notifications, UserManagement/UserPolicy, puis suite complète.

### Correctif d'autorisation distinct à planifier

Avant de considérer les espaces administratifs comme finalisés, corriger et couvrir par tests :
- autoriser `super_admin` à créer et inviter des comptes selon son périmètre affecté ;
- refuser à `cooperative_admin` la création et le renvoi d'invitations ;
- conserver les contrôles d'accès sur les actions directes, pas seulement sur les boutons des vues.



## Réconciliation du périmètre — 2 décembre 2026

Les statuts de cette revue restent des constats statiques, pas une validation de sécurité. Les règles de gestion à préserver sont : Customer seul suit le parcours d'achat ; cooperative_admin ne crée ni n'invite des comptes ; Root et super_admin affecté disposent des capacités de gestion qui leur sont attribuées par leurs périmètres ; user reste limité à sa coopérative. Toute divergence entre le constat ancien « à corriger » et les routes/policies actuelles doit être vérifiée dans le code et les tests avant clôture. Les tests d'accès direct et d'isolation restent requis.


## 9. Mise à jour transversale — 5 décembre 2026

Cette section complète les constats du 2 décembre ; elle ne remplace pas les points d'autorisation encore ouverts ci-dessus.

### Corrections visibles et parcours concernés

- **Customer — profil :** les libellés du formulaire d'adresse utilisent les traductions disponibles et les champs saisis sont conservés après une erreur de validation.
- **Customer — commandes et facturation :** le nom du client est présenté dans les détails de commande et de facture à partir des données disponibles ; les tableaux Root et les missions Root ont également été harmonisés.
- **Customer — panier/checkout :** l'affichage des valeurs de référence suit l'unité commerciale et affiche des entiers positifs pour toutes les unités commerciales ; aucune décimale n'est autorisée pour g ou ml.
- **Notifications :** le centre et la cloche utilisent désormais les clés FR/EN/AR pour les libellés corrigés.
- **Sessions :** le composant commun d'avertissement sélectionne une route de prolongation selon le rôle. Customer et transporteur disposent d'endpoints dédiés, protégés par authentification, session active et rôle ; le endpoint Customer ajoute le contrôle du compte client.
- **Cooperative Admin / Super Admin :** les vues de commandes affichent le nom du client avec une solution de repli sur le prénom et le nom lorsque le nom d'affichage n'est pas renseigné.

### Contrôles qui restent nécessaires

- Les corrections de présentation ne remplacent pas les vérifications d'autorisation serveur. Le périmètre de gestion des users par cooperative_admin reste à arbitrer : la matrice/service/tests Framework autorisent la consultation et l'édition contact dans la coopérative, mais UserPolicy/tests Feature refusent l'annuaire et les fiches. La création/invitation reste interdite. Voir l'audit Identity courant.
- Exécuter les tests d'authentification/session, profil client, commandes, factures et notifications dans Laragon.
- Vérifier dans le navigateur les états vides, erreurs de validation, navigation clavier, affichage RTL et largeurs mobiles/tablettes.
- Ne pas déclarer tous les écrans Customer/User/Admin/Super Admin validés avant ces contrôles.

Référence consolidée : [`MAHLINE_VIEWS_AUDIT_2026-12-05.md`](MAHLINE_VIEWS_AUDIT_2026-12-05.md). Révision GitHub de cette passe : `9a129b2e7710f1227de0056bc8bb449a5b4b7652`.


## Synchronisation du site public — 7 décembre 2026

Le site public, le formulaire de contact et le storefront sont décrits dans `PUBLIC_STOREFRONT_V1_IMPLEMENTATION_AUDIT_2026-12-07.md`. Le formulaire contact est limité à 3 posts/10 minutes, avec honeypot et contrôle de durée ; l'email est envoyé au destinataire privé configuré. Les pages publiques FR/AR/EN, SEO canonical/hreflang et le RTL sont testés par StorefrontLocaleRoutingTest.
