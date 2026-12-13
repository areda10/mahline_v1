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


## 11. Revue des raccourcis et nettoyage UI — 7 décembre 2026

### Cartographie par espace

- Root : DashboardController dans Identity/SuperAdminRoot, métriques globales et sous-page Orders. Liens vers coopératives, utilisateurs/affectations, commandes, inventaire, sécurité, notifications et paramètres accessibles.
- super_admin : BackOfficeDashboardController, données limitées aux coopératives affectées ; liens vers coopératives, utilisateurs, commandes, inventaire, rapports de sécurité, notifications, factures, catalogues, catégories, produits et profil.
- cooperative_admin : même contrôleur avec périmètre `cooperative_id`; liens vers sa fiche, catalogues, produits, catégories, inventaire, commandes et factures. La vue indique explicitement que la gestion des comptes utilisateurs n'est pas disponible.
- user : UserDashboardController, espace personnel et liens vers commandes, inventaire, rapports de sécurité, notifications, profil, mot de passe, sessions et appareils. Le rôle user a bien accès aux routes de lecture/gestion des rapports de sécurité dans routes/web.php ; les droits réels restent contrôlés par InventorySecurityReportManager.
- customer : CustomerDashboardController dans Identity, liens vers boutique, panier, commandes, factures, reçus COD, profil, sécurité et notifications.
- delivery_carrier : pas de contrôleur Dashboard dédié ; le workspace est la liste des missions Delivery et le layout carrier.

### Contrôles et nettoyage

- BackOfficeDashboardControllerTest contient 16 méthodes de test ; il couvre les accès Root/super_admin/cooperative_admin/user, les frontières de rôles, plusieurs raccourcis, le profil et les statistiques Root.
- Les métriques Root distinguent commandes parent et sous-commandes, comptent les commandes entièrement livrées séparément des sous-commandes livrées et affichent huit activités Audit récentes.
- Les métriques super_admin utilisent les IDs explicitement affectés ; elles n'exposent pas les coopératives globales. cooperative_admin est borné à sa coopérative.
- `resources/views/backoffice/dashboard.blade.php` est un template legacy ; BackOfficeDashboardController retourne `super-admin.dashboard` ou `cooperative-admin.dashboard`. Il n'est pas supprimé avant scan complet des références.
- Nettoyage réalisé : deux boutons Root d'entête conduisaient exactement à la même route `root.backoffice.users.index?role=super_admin`. Ils sont consolidés en une seule action « Gérer les super administrateurs et leurs affectations », avec assertion de test.
- Les cartes purement informatives ne sont pas transformées artificiellement en liens. Les actions affichées sont des liens/formulaires ; les permissions et scopes restent à valider dans les tests de chaque domaine.

### Limites

- Dashboard ne possède que 2 contrôleurs PHP et 1 fichier de test dédié ; Root/Customer sont dans Identity et Carrier dans Delivery.
- Les agrégations sont écrites directement dans les contrôleurs et effectuent plusieurs requêtes ; pas de read model/cache Statistics.
- CustomerDashboardController et le workspace carrier n'ont pas de tests dédiés dans le sous-arbre Dashboard.
- Aucun service Statistics, KPI historique, graphique temporel, export ni projection analytique n'existe au HEAD audité.


## Addendum de revue des contrôleurs et responsabilités — 7 décembre 2026

- 2 fichiers PHP sous Dashboard, 1 test Feature dédié contenant 16 méthodes de test.
- Le dashboard Root et le dashboard Customer sont possédés par Identity ; le workspace carrier est possédé par Delivery. Ne pas déplacer ces contrôleurs dans Dashboard uniquement pour uniformiser les dossiers.
- BackOfficeDashboardController calcule directement les compteurs de super_admin et cooperative_admin ; les IDs de coopératives affectées sont explicitement fournis à Cooperative::visibleTo. Le user a un écran distinct sans agrégations statistiques.
- Root distingue orders parent et cooperative_orders ; une commande parent reste comptée une fois malgré plusieurs sous-commandes. Les huit dernières activités proviennent d'Audit.
- Le dashboard n'écrit aucun statut métier. Les cartes de synthèse ne sont pas toutes des liens ; seuls les raccourcis d'action doivent naviguer vers des routes réellement autorisées.
- `resources/views/backoffice/dashboard.blade.php` reste un template legacy non rendu par le contrôleur actuel. Il ne doit pas être supprimé avant une recherche de références Blade/routes/tests et une comparaison visuelle.
- Les deux boutons Root redondants vers le même filtre super_admin ont été consolidés en une seule action ; ne pas réintroduire un second raccourci identique.
- Statistics ne possède aucun PHP, test, provider ni read model. Les métriques actuelles sont des requêtes synchrones dans les contrôleurs ; les KPI historiques, graphiques, exports et projections sont à développer.



## Addendum de liaison Statistics — 7 décembre 2026

Les agrégations décrites dans ce rapport restent des lectures synchrones des contrôleurs Dashboard/Identity. Elles ne sont pas des projections historiques du domaine Statistics. Le rapport propriétaire Statistics confirme l'absence de code, de routes, de provider, de migrations et de tests dédiés ; aucun transfert de responsabilité n'est effectué dans ce lot.
