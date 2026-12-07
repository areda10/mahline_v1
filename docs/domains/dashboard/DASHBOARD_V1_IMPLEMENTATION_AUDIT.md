# Dashboard V1 — audit des espaces et indicateurs

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des contrôleurs et vues de tableau de bord ; audit complet des liens de navigation et QA navigateur à poursuivre

## 1. Périmètre réel

Le dossier app/Domains/Dashboard contient uniquement deux contrôleurs :
- BackOfficeDashboardController : espace super_admin et cooperative_admin ;
- UserDashboardController : espace user.

Les tableaux Root et Customer sont dans Identity :
- Identity/SuperAdminRoot/DashboardController ;
- Identity/Customer/CustomerDashboardController.

Le workspace delivery_carrier est servi par Delivery. Les vues sont réparties par rôle dans resources/views. Aucun DashboardServiceProvider ou StatisticsServiceProvider n'est enregistré dans bootstrap/providers.php.

## 2. Dashboard super_admin / cooperative_admin

BackOfficeDashboardController refuse les rôles autres que super_admin et cooperative_admin. Il résout les coopératives visibles via Cooperative::visibleTo et passe explicitement les IDs affectés au super_admin.

Indicateurs calculés :
- nombre de coopératives accessibles et répartition par CooperativeStatus ;
- nombre d'utilisateurs de ces coopératives et emails non vérifiés ;
- catalogues et catalogues actifs ;
- produits et produits actifs ;
- catégories globales + locales accessibles, total et actives.

La vue est choisie selon le rôle : super-admin.dashboard ou cooperative-admin.dashboard. Le périmètre est limité aux coopératives visibles ; il n'y a pas de métriques globales pour super_admin.

## 3. Dashboard Root

Identity/SuperAdminRoot/DashboardController est Root-only et calcule :
- coopératives et statuts ;
- utilisateurs par UserStatus et par rôle ;
- commandes parent et sous-commandes (comptées séparément) ;
- commandes/sous-commandes en attente ;
- commandes/sous-commandes livrées ;
- activité récente AuditEvent et acteurs correspondants ;
- indicateurs complémentaires par domaine et liens vers le workspace Root.

Le dashboard Root conserve la distinction entre une commande client parent et ses sous-commandes par coopérative. Les statuts de commandes parent sont agrégés ; les sous-commandes sont les unités opérationnelles.

## 4. Dashboard user

UserDashboardController refuse les rôles autres que user et charge la coopérative de l'utilisateur. La vue présente son compte, sa coopérative, son statut et les raccourcis de traitement des commandes selon ses permissions.

## 5. Dashboard customer

CustomerDashboardController rend une vue d'accueil customer avec des raccourcis vers :
- boutique ;
- panier ;
- commandes ;
- documents.

Le contrôleur ne calcule pas de statistiques commerciales complexes. Les routes sont protégées par les middlewares customer au niveau du routage.

## 6. Workspace carrier

Le workspace transporteur est possédé par Delivery, pas Dashboard. Il expose les missions du transporteur global affecté et ses actions de prise en charge/livraison. Voir DELIVERY_V1_IMPLEMENTATION_AUDIT.md.

## 7. Liaisons et données

Les contrôleurs Dashboard lisent directement les modèles des domaines :
- Cooperatives / CooperativeStatus ;
- Identity / UserStatus, User, Role ;
- Catalog / Catalog ;
- Categories / Category ;
- Products / Product ;
- Orders / Order, CooperativeOrder, OrderItem ;
- Audit / AuditEvent ;
- Delivery pour le workspace carrier.

Les tableaux sont des agrégations de lecture ; ils ne doivent pas écrire de statuts ni contourner les Policies des pages cibles. La présence d'un lien dans un dashboard n'accorde aucune permission sur la page cible.

## 8. Tests et vues

Le dépôt contient un test Feature dédié BackOfficeDashboardControllerTest. Les vues principales sont :
- super-admin-root/dashboard.blade.php ;
- super-admin/dashboard.blade.php ;
- cooperative-admin/dashboard.blade.php ;
- user/dashboard.blade.php ;
- customer/dashboard.blade.php ;
- delivery carrier views dans Delivery.

backoffice/dashboard.blade.php existe également, mais BackOfficeDashboardController ne la rend pas : il retourne super-admin.dashboard ou cooperative-admin.dashboard. Cette vue est un candidat legacy ; ne pas la supprimer avant scan des références et vérification des routes.

L'utilisateur a rapporté BackOfficeDashboardControllerTest vert le 7 décembre 2026. Aucun résultat nouveau n'est affirmé pour ce rapport.

## 9. Écarts et contrôles ouverts

1. Vérifier chaque raccourci par rôle, sa route, son middleware, son Policy et la destination exacte ; les liens ne doivent pas mener à 403 ou à une page inexistante.
2. Vérifier que les métriques super_admin excluent les coopératives non affectées et que les agrégations Root ne comptent pas plusieurs fois les commandes parent.
3. Vérifier que les compteurs de produits/catalogues/catégories suivent les statuts de publication lorsque le label de la métrique le promet.
4. Vérifier les requêtes et index pour les dashboards à forte volumétrie ; les agrégations sont actuellement calculées directement dans les contrôleurs.
5. Vérifier que les données de la vue legacy backoffice/dashboard.blade.php ne sont pas requises par une autre route.
6. Le dashboard Root contient deux actions d'entête qui pointent vers la même route de gestion super_admin avec le même filtre ; examiner si les deux libellés sont utiles ou redondants.
7. Aucun domaine Statistics ne fournit actuellement des services métier, projections, graphiques ou rapports autonomes ; les indicateurs sont calculés dans les contrôleurs Dashboard.

## 10. Références et épuration

- Ce rapport devient la cartographie du Dashboard.
- Les règles de chaque domaine restent dans les documents propriétaires.
- Les pages et missions transporteur restent dans Delivery.
- Les événements et journaux récents restent dans Audit.

Aucune donnée de dashboard ni donnée métier n'a été supprimée.
