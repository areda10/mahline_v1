# MAHLINE — Audit exhaustif des écrans par rôle

- Date de démarrage : 8 décembre 2026
- Branche de référence : `feature/Marketplace`
- Référentiel : `areda10/mahline_v1`
- Inventaire Git actualisé au 9 décembre 2026 : 130 vues Blade sous `resources/views`, 3 fichiers de routes, 63 contrôleurs HTTP, 247 fichiers de tests (`Feature`, `Framework`, `Unit`).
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

### 4.7 Espace client — parcours et cloisonnement

Les routes de l'espace client sont protégées par `auth`, session active, rôle `customer` et `EnsureCustomerAccount`. Le parcours comprend boutique localisée, fiche produit, panier, checkout direct/panier, commandes, annulation éligible, factures/reçus, profil, photo, adresses, changement d'e-mail, appareils et mot de passe. Le checkout récupère un aperçu serveur, exige une adresse client, confirme avec une clé d'idempotence et réaffiche les exclusions de coopératives ; la page ne fait pas confiance au total affiché côté navigateur. Le profil adresse passe par les services de cycle de vie d'adresses qui reçoivent l'identité du client comme propriétaire et acteur.

À contrôler en recette : JS désactivé/échec réseau, erreurs JSON non standard, double clic de confirmation, panier devenu indisponible, changement d'adresse pendant checkout, adresse supprimée entre aperçu et confirmation, affichage RTL et format des valeurs de référence entières pour les cinq unités (`kg`, `g`, `L`, `ml`, `u`). Le parcours client ne doit jamais apparaître dans les menus back-office.

### 4.8 Espace transporteur — périmètre des missions et COD

Le contrôleur de missions recherche systématiquement le transporteur actif associé à l'utilisateur, puis filtre les listes, compteurs, détails, PDF et mutations par son `carrier_id`. Le PDF n'est accessible qu'au transporteur propriétaire d'une mission livrée. Les actions sont séquencées : `awaiting_pickup` vers `picking`, puis `delivered`. Le montant encaissé doit correspondre exactement au COD attendu ; une nouvelle requête de livraison sur une mission déjà livrée est acceptée uniquement pour rejouer l'émission idempotente du reçu au même montant.

Le bouton « Relancer le reçu » n'est donc pas une seconde livraison : il réutilise volontairement le service idempotent de collecte COD. La page de détail doit garder le montant en lecture seule et afficher clairement l'état livré. Recette restante : panne du listener Finance après commit, rejeu, montant altéré, mission d'un autre transporteur, transporteur désactivé et PDF privé.

Limite produit constatée : l'espace transporteur n'a pas de page profil autonome ni d'accès visible à la gestion de sessions/appareils ; seules missions, langue, notifications et mot de passe sont présents dans le layout. À arbitrer selon le périmètre V1 attendu.

### 4.9 Espace membre `user` — préparation et inventaire

Le dashboard membre est séparé du back-office administrateur. Le layout donne accès à la préparation des commandes, aux produits en lecture, au stock, aux signalements de sécurité, au profil personnel, au mot de passe, aux sessions/appareils et aux notifications. Le contrôleur du dashboard vérifie explicitement le rôle `user`.

Les services Inventory relisent l'identité et les permissions côté serveur : le stock est limité à la coopérative du membre ; les signalements visibles par le membre sont limités à ceux qu'il a lui-même créés dans cette coopérative ; les actions de fermeture/réouverture exigent les permissions manager. Les actions de gestion de stock, quarantaines et seuils sont exposées selon les permissions injectées dans la vue et revalidées par les services. La visibilité des boutons ne constitue pas l'unique protection.

Recette restante : vérifier le cas d'un membre sans permission `inventory.security_reports.view_own`, un membre avec signalement, un membre essayant d'ouvrir le signalement d'un autre et les accès par URL directe.

### 4.10 Espace administrateur — navigation et permissions

Le layout administrateur distingue `super_admin`, `cooperative_admin` et `user`. Les liens catalogue sont conditionnés par les Policies ; la facturation par `finance.invoices.view` ; l'annuaire coopératif par `UserPolicy::viewAny`. Les routes de gestion sont séparées des routes de consultation produits du personnel. Les routes commandes distinguent la décision cooperative_admin, la décision déléguée super_admin et la préparation réservée aux rôles concernés.

Points de recette importants :
- super_admin : tous les écrans doivent rester dans les coopératives affectées, y compris les fiches, exports, produits, inventaire, factures, signalements et détails de commandes ;
- cooperative_admin : une seule coopérative ; l'annuaire est limité aux comptes `user` de cette coopérative ; aucun bouton de création/invitation, changement de rôle ou d'affectation ;
- user : aucune route de confirmation/refus, de gestion d'utilisateur ou de gestion de coopérative ne doit être accessible même en URL directe.

### 4.11 Administration Root — écrans détaillés relus

Première revue des vues Root :
- `users/index` : recherche/liste, actions d'activation, archivage, restauration et affectations super_admin ; actions conditionnées par Policies.
- `users/show` : invitation, réinitialisation mot de passe, états du compte, adresse, sessions et jetons API ; actions conditionnées par Gates/Policies.
- `cooperatives/index/show` : liste, création, modification, transitions de statut et suppression logique ; les formulaires de mutation incluent CSRF et méthodes HTTP explicites.
- `cooperative-publications/index` : filtre et publication/dépublication avec confirmation.
- `delivery-missions` : suivi des missions et confirmation Root avec motif.
- `cod-receipts` : suivi des reçus COD et accès au module factures.
- `categories/index` : gestion des catégories globales avec confirmation de suppression.

Aucun défaut de route/formulaire n'a été confirmé sur ce lot statique. Cela ne remplace pas les tests d'autorisation serveur, les scénarios de concurrence ni la recette visuelle. La suppression des catégories globales doit notamment être vérifiée sur les catégories locales liées, conformément au comportement métier attendu.

### 4.12 Identité, sécurité, notifications et Finance — première passe

- Profil personnel interne : formulaires séparés pour photo, coordonnées et adresse ; les routes de profil sont limitées à `super_admin`, `cooperative_admin` et `user`, tandis que Root utilise sa route d'adresse dédiée.
- Sessions : écran de consultation, déconnexion globale et révocation d'une session ; le contrôleur doit conserver le scope du propriétaire, sauf opérations Root explicitement autorisées.
- Notifications : le centre et la cloche sont accessibles aux six rôles ; lecture individuelle, lecture globale et ouverture d'une notification sont des actions distinctes. La recette doit contrôler que les URL contenues dans les notifications ne permettent pas de redirection externe ou d'accès à un écran hors périmètre.
- Finance client : factures et reçus passent par les routes customer protégées ; Finance back-office est réservé à Root/super_admin/cooperative_admin avec `finance.invoices.view`. Les vues de reçus réutilisent le layout client, tandis que les factures back-office sont partagées par les administrateurs autorisés.
- Le parcours Finance reste fonctionnellement limité aux documents visibles : présence d'un écran de facture/reçu ne prouve ni rapprochement COD, ni comptabilité générale, ni paiement en ligne, ni remboursement.

Recette restante : vérifier le scope du document par client/cooperative/affectation super_admin, téléchargement PDF privé, historique de paiement, erreurs de génération, permissions sans lien de menu, et navigation correcte depuis chaque rôle.

### 4.13 Centre de notifications — cloisonnement et redirections

Les routes du centre de notifications couvrent explicitement les six rôles. Le contrôleur utilise toujours la relation `notifications()` de l'utilisateur authentifié pour lister, ouvrir, marquer une notification ou tout marquer comme lu : les identifiants d'un autre compte ne donnent pas accès à ses notifications. Le contrôleur refuse les destinations externes et les chemins relatifs ambigus ; les anciennes URL localhost/IP privées sont ramenées sur l'hôte courant. Les notifications de cycle de vie de sous-commande reconstruisent un lien profond vers l'identifiant exact de la sous-commande. Le layout commun affiche une cloche et un aperçu des cinq dernières notifications.

Tests existants relus dans `NotificationCenterTest` : isolation de la liste, du compteur, du marquage individuel/global, refus d'une notification étrangère, redirection locale, rejet d'un hôte externe, lien profond de sous-commande et présence du rôle transporteur dans le middleware. Cette lecture du code et des tests ne signifie pas que ces tests ont été exécutés pendant cet audit.

Recette restante : vérifier les textes longs et les charges utiles historiques sans titre/message, navigation clavier du panneau de cloche (le panneau s'ouvre au survol et au focus), affichage mobile/RTL et les destinations des événements de chaque domaine.

### 4.14 Sécurité personnelle — sessions et appareils

Les vues de sessions et d'appareils relues sont `identity/security/sessions/index.blade.php` et `identity/security/devices/index.blade.php`. Les contrôleurs interrogent les sessions actives de l'utilisateur ou ses propres appareils. La révocation d'une session vérifie son propriétaire ; la révocation de l'appareil passe par `DeviceTrustService::revoke($user, $device)`. La vue Root utilise des routes Root distinctes ; les autres rôles back-office utilisent les routes communes. Les tests de sessions couvrent notamment l'isolation entre comptes, la révocation unitaire, la déconnexion du navigateur courant et le masquage des sessions dépassant le délai d'inactivité sans les révoquer.

Point de cohérence à valider : le transporteur dispose d'une route d'extension de session mais n'est pas inclus dans le groupe commun de gestion des sessions/appareils. La page de sessions commune ne doit donc pas être présentée comme accessible au transporteur. Le client dispose de sa page appareils, mais pas de cette même page de liste des sessions ; son accès appareil est séparé. Cette asymétrie doit être confirmée comme choix V1 ou complétée.

Recette restante : révocation de l'appareil courant, remplacement lorsque cinq appareils sont déjà de confiance, appareil appartenant à un autre utilisateur, et vérification que les liens des layouts ne pointent pas vers une route indisponible pour le rôle courant.

### 4.15 Factures, reçus et PDF — périmètres et lacune de localisation

Le contrôleur Finance scope les factures par client propriétaire, coopérative affectée du super_admin, coopérative du cooperative_admin, ou globalement pour Root. Les détails et PDF réappliquent ce scope avant de charger les lignes. Les reçus COD sont filtrés par `customer_id` et chargent leurs allocations. Le PDF est généré avec les ressources distantes désactivées et renvoyé avec `Cache-Control: private, no-store` et `X-Content-Type-Options: nosniff`.

**Défaut confirmé et corrigé dans cette passe :** le PDF fixait la langue française et contenait des libellés codés en dur. Le template utilise désormais les clés Finance FR/AR/EN, `lang` et `dir` dynamiques, et les alignements RTL. `InvoicePdfService::renderHtml()` reçoit une locale explicite, la restaure après rendu et `render()` l'utilise ; le contrôleur transmet la locale de la requête et le mail transmet `customer_locale` du snapshot. Les désignations de produits restent celles de l'instantané émis, tandis que les libellés du document suivent la langue du destinataire.

**Point d'architecture à surveiller :** `FinanceDocumentController::invoices()` appelle `InvoiceReconciliationService::reconcileCustomer()` pendant une requête GET de consultation. Ce service peut émettre les factures manquantes à partir des sous-commandes confirmées. Le comportement est intentionnel comme rattrapage, mais la lecture de la liste a donc un effet d'écriture ; il faut couvrir l'idempotence, les appels concurrents et les erreurs d'émission, et envisager à terme une commande/queue de réconciliation dédiée.

Recette restante : vérifier l'isolement des factures et reçus entre clients/coops, le PDF d'une facture hors périmètre (404), les longues désignations, la pagination et les trois langues. La présence d'une facture/reçu ne signifie pas que le grand livre, la TVA calculée, les remboursements ou le rapprochement bancaire/COD sont implémentés.

### 4.16 Profil personnel et carnet d'adresses — formulaires

Les vues client et back-office ont été rapprochées de leurs contrôleurs. Le client ne modifie pas son e-mail directement : la vue le rend en lecture seule et renvoie vers le processus distinct de vérification. La photo est envoyée avec multipart, limitée côté contrôleur à 5 Mo et aux types JPG/JPEG/PNG/WebP ; les médias sont servis via la route privée. Les actions de création, modification, choix de l'adresse principale et suppression transmettent l'identité du client comme propriétaire et acteur au contrat Localization, qui doit vérifier l'appartenance de l'adresse. Les adresses personnelles des utilisateurs back-office sont enregistrées pour l'utilisateur authentifié ; l'édition d'adresse d'un autre compte refuse explicitement cooperative_admin.

**Lacune de localisation confirmée :** les vues `identity/profile/address.blade.php`, `identity/profile/edit.blade.php` et plusieurs libellés du formulaire de changement de mot de passe contiennent des textes français en dur. Le formulaire d'adresse fixe le pays à « Maroc », conformément à la portée V1, mais ni les libellés ni les messages ne sont adaptés à la langue sélectionnée. La localisation complète des écrans de profil back-office n'est donc pas démontrée. La vue client `customer/profile/edit.blade.php` utilise en revanche les clés `customer.*` pour ses principaux libellés.

Recette restante : tenter de modifier/supprimer une adresse appartenant à un autre client, définir une adresse principale, supprimer l'adresse principale, soumettre une région invalide, réessayer après erreur de validation, remplacer/supprimer une photo, vérifier les en-têtes privés du média et contrôler les textes FR/AR/EN avec RTL. Pour les formulaires inline du carnet d'adresses, vérifier également que les erreurs de validation sont clairement rattachées à la carte concernée.

### 4.17 Jetons API — portée et exposition du secret

Le contrôleur charge les jetons du propriétaire authentifié, crée un jeton pour ce même propriétaire et révoque via `ApiTokenService` avec contrôle du propriétaire. Le secret en clair est flashé uniquement après création et le message indique qu'il ne sera plus affiché. Les suppressions de jetons utilisent POST + méthode DELETE et confirmation dans la vue.

Recette restante : vérifier que le secret n'est jamais réaffiché après actualisation, qu'un jeton d'un autre compte retourne 404, que les permissions proposées varient selon le rôle, que la limite de jetons est appliquée au serveur et que la révocation de tous les jetons n'interrompt pas les sessions Web. L'écran est distinct du parcours utilisateur final ; son exposition à chaque rôle doit être vérifiée sur les groupes de routes réels.

### 4.18 Référence commerciale produit — règle normative vérifiée

Le contrôle croisé du code, des tests et de `docs/domains/products/PRODUCT_REFERENCE_VALUES_V1.md` confirme la règle normative la plus récente : les cinq unités V1 (`kg`, `g`, `l/L`, `ml`, `u`) acceptent uniquement une valeur de référence entière strictement positive. La colonne SQL `DECIMAL(12,3)` conserve une représentation technique en `.000`, sans autoriser de fraction métier. Les formulaires produits/variantes et leurs contrôleurs sont donc cohérents sur ce point ; le premier signalement d'une prétendue anomalie décimale était erroné et a été annulé. Ne pas modifier cette règle sans décision métier explicite plus récente que l'addendum du 7 décembre 2026.

### 4.19 Espace Inventory — mauvais layout de la session de comptage

Défaut confirmé : `backoffice/inventory/count-sessions/show.blade.php` étendait systématiquement `layouts.admin`, alors que le groupe de routes `backoffice/inventory` accepte aussi `super_admin_root` et `user`. Le même espace Inventory utilise déjà un layout conditionnel pour son écran principal. Un membre pouvait donc afficher la session de comptage dans le shell administrateur au lieu de son espace de travail, et Root dans le shell back-office ordinaire.

Correction appliquée : la vue de session choisit désormais `layouts.root` pour Root, `layouts.user` pour le membre, et `layouts.admin` pour les administrateurs de coopérative/super_admin. Une assertion Feature vérifie le shell `user` sur l'espace de comptage.

Commits :
- `9bc355c6a2623669e309178d07fbaab6eb020509` — correction du layout.
- `c7eee0b9b0607c4ac8a34634167e59605af36fa0` — test Feature.

Test à exécuter dans Laragon : `php artisan test tests/Feature/Domains/Inventory/InventoryCountQueryServiceTest.php`.

### 4.20 Produit avec variantes — consigne d'unité obsolète dans l'écran Root

Défaut confirmé dans `resources/views/super-admin-root/cooperatives/products/variants/_form.blade.php` : le texte indiquait que l'unité ne pouvait plus être changée après initialisation du stock. Cette consigne contredisait la décision Products du 7 décembre et le service `ProductVariantService`, qui autorisent le changement d'unité commerciale après stock sans conversion des quantités en pièces. La valeur de référence, elle, reste verrouillée après initialisation.

Correction : le texte Root explique maintenant que l'unité peut être changée, que les quantités restent en pièces sans conversion et que la valeur de référence reste verrouillée. Une assertion a été ajoutée au test Root du formulaire d'édition de variante.

Commits :
- `53e1071a33a10525793503a5cd48c97648c3ebf5` — correction du texte.
- `335d472edf79857fe909995bcf1de28727cc4b74` — assertion Feature.

### 4.21 Formulaires produits — visibilité du verrouillage de la valeur de référence

Les services Products refusent une modification de `reference_value` dès qu'un enregistrement de stock existe, tandis que le changement de l'unité commerciale reste autorisé sans conversion des quantités de pièces. Les formulaires back-office et Root laissaient la valeur de référence éditable sans expliquer cette règle. Cela exposait l'utilisateur à une erreur de validation tardive.

Amélioration UX appliquée : les formulaires simple produit et variante expliquent maintenant que la valeur de référence reste modifiable avant initialisation du stock, puis devient verrouillée. La consigne d'unité reste distincte : l'unité commerciale peut être modifiée après stock, sans conversion des pièces. Cette amélioration n'ajoute pas de nouvelle règle serveur ; le verrouillage demeure appliqué par les services Products.

Commits :
- `f79f063b56060932b3f102fd7fe4a3d6970ba490` — formulaire produit back-office.
- `e6aee43f5cca1f6e53303f957bfab86b053a9e99` — formulaire produit Root.
- `1909566f8a10e8bd487f0d466fd9f9d1cd13edba` — formulaire variante back-office.

### 4.22 Incidents médias — API présente, écran Root absent

L'arbre `resources/views` ne contient aucune vue dédiée à la gestion des incidents médias. Pourtant, `layouts/root.blade.php` affiche un lien « Incidents médias » vers `media.incidents.index`. La route pointe vers `MediaIncidentController::index()`, qui renvoie une réponse JSON paginée, pas une page HTML. Les routes de détail, transition, réouverture, pièces jointes et export sont également des endpoints JSON/CSV sans interface Blade identifiée.

Conclusion : le workflow serveur d'incidents existe, mais l'écran d'exploitation Root n'est pas livré dans l'interface actuelle. Le clic du menu expose une réponse JSON brute au lieu d'un écran de gestion. Il faut développer une interface Root list/detail avec recherche/filtre, affectation si prévue, transition de statut, motif de résolution/réouverture, pièces jointes privées et export. Les contrôles d'autorisation/audit de `MediaIncidentService` doivent rester au serveur ; ne pas remplacer le workflow par de simples changements d'état côté navigateur.

Statut : **lacune fonctionnelle d'interface confirmée — à planifier avant validation V1 si le traitement des incidents médias fait partie du périmètre V1**. Aucune correction de route n'a été faite dans cette passe afin de ne pas masquer une fonction métier attendue.

### 4.23 Carnet d'adresses client — conservation des saisies après erreur

Défaut confirmé : les formulaires d'édition inline de plusieurs adresses partageaient les mêmes noms de champs, mais réaffichaient toujours les valeurs de la base. Après une erreur de validation, le client voyait le résumé d'erreur mais perdait les valeurs saisies dans la carte concernée. Réutiliser simplement `old('street')` dans chaque carte aurait été incorrect, car la même valeur aurait été réinjectée dans toutes les adresses.

Correction : chaque formulaire d'édition transmet désormais un identifiant caché `_address_form_id`. La vue ne réinjecte les anciennes valeurs que dans la carte correspondant à cet identifiant ; les autres cartes gardent leurs propres valeurs. Le formulaire d'ajout continue d'utiliser ses propres anciennes valeurs sans contaminer les cartes d'édition ; après une erreur d'édition, la carte concernée reste ouverte et affiche l'erreur du champ.

Un test Feature couvre la soumission d'une région invalide, la conservation de la rue saisie dans la bonne carte et l'absence de modification des deux adresses persistées.

Commits :
- `163e7398cfe8b450254ddbddeac8ae48b0405d8f` — conservation ciblée des valeurs dans la vue.
- `00ef88f3eb1f7ecb2ffa23cf5123ac16efe7ef29` — ajout du test.
- `bedf01c7aaa1ee78f160ead865478032547791be` — ajustement de l'assertion.
- `a275111eb8865f9a0d1c92133be050c8c7adc058` — isolation du formulaire d'ajout.
- `1b8831bf9fb23a66e013607be6008022fe560b12` — réouverture de la carte et erreur de champ.
- `b7ac1821dbc59b0796e7e40b9ff0b9c5d35530d3` — assertion sur la carte ouverte.

Test à exécuter : `php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php`.

### 4.24 Fiche produit publique — titre non localisé

Défaut confirmé : la fiche storefront utilisait `localized_name` dans les métadonnées et le fil d'Ariane, mais affichait encore `$product->name` dans son titre principal. Le nom de la coopérative dans le bloc inférieur utilisait également le champ source, alors que le haut de la fiche utilisait déjà `localized_name`.

Correction : les deux libellés visibles utilisent désormais `localized_name`. Un test Feature ouvre une fiche en anglais avec une traduction produit et vérifie le titre H1 rendu.

Commits :
- `a87982b397acf8eb8667604614581fcf6c2b11c0` — correction de la fiche.
- `43abb6be0c423fb8699e7aa536dc197776bead5b` — test de régression.

Test à exécuter : `php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php`.

### 4.25 Historique client — libellés non localisés dans le détail de commande

Défaut confirmé : la fiche détail de commande utilisait les traductions pour la plupart des champs, mais gardait « Référence » et « Total de cette coopérative » en français en dur. Les clients anglophones et arabophones voyaient donc des libellés mélangés.

Correction : ajout des clés `customer.reference` et `customer.cooperative_total` en FR/EN/AR, puis remplacement des textes fixes dans la vue. Un test Feature vérifie les libellés anglais et l'absence du libellé français.

Commits : `86b980f9cf553bdd369ecfb65a997a782b109c93` (FR), `0e119f413e3935782490aec90faeb51e78f13787` (EN), `e2f6521b9c2adf63928e0093675a7a1d08fe93c5` (AR), `bbc2adef5865a0c2d1b156c63ca85b48a5fdfd48` (vue), `29b101915ced934335c1a6f86f9b6469e8bc8036` (test).

Test à exécuter : `php artisan test tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php`.

Correction PDF localisée :
- `008b4124d034038d5b6b96d61d9eb1af899bb9ca` — template PDF FR/AR/EN + RTL.
- `8366aeb807ed2a5d2576f7e7f8e7fd06a2d51a62` — contrat de rendu avec locale explicite et restauration de la locale précédente.
- `d609ad4b3e612f1be23a53200e660e80fdc9e1f1` — locale de la requête pour le téléchargement.
- `b43cee2ec0ff977e2fdd3debbff946857d35b418` — locale client du snapshot pour la pièce jointe e-mail.
- `79f2beb1dbb1f31518da89665ed0946b159184ba`, `68c65e4b443b12cfcc0c3f4f8d377c7cba3c0629`, `c2df96547fe67183b1333521dbbbfbc3299a6b5f` — dictionnaires FR/EN/AR.
- `fb98659261e8b66154c5399daa1648bc67cff201` — test du HTML anglais et arabe, du RTL et de la restauration de locale.
- `e3f15905af89eaff0befa82d468287e7b750971f` — génération PDF effective dans les trois locales.

Test à exécuter : `php artisan test tests/Feature/Domains/Finance/FinanceIssuanceTest.php` et `php artisan test tests/Feature/Domains/Finance/FinanceDocumentAccessTest.php`.

### 4.26 Dashboard cooperative_admin — message de périmètre utilisateurs clarifié

La matrice de permissions `config/authorization.php` attribue déjà `users.view` et `users.update` à `cooperative_admin`, sans `users.create` ni `users.invite`. Le lien du répertoire utilisateur est affiché lorsque la permission est présente ; le contrôleur conserve le filtrage à la coopérative propre et au rôle `user`.

Le tableau de bord affichait toutefois « La gestion des comptes utilisateurs n’est pas disponible dans cet espace », ce qui contredisait l'accès de consultation nouvellement autorisé. Le texte indique maintenant que la consultation des utilisateurs de la coopérative est possible, tandis que création et invitations restent réservées aux administrateurs habilités.

Un test vérifie explicitement la matrice : `users.view` et `users.update` autorisés, `users.create` et `users.invite` absents.

Commits :
- `f28312b3cd0846b12c099b01d2be66f109048dfd` — texte du dashboard.
- `e51fc5ee67f96e2bacfcbaee50d4315e43523161` — test de la matrice.

### 4.27 Root — configuration du transporteur global non localisée

La page `delivery/carrier/create.blade.php` était entièrement rédigée en français en dur, alors que le layout Root expose le sélecteur de langue et applique `ApplyUserLocale`. Les écrans de création et de consultation du transporteur n'étaient donc pas cohérents avec la langue choisie.

Correction : ajout des libellés FR/EN/AR dans `lang/*/delivery.php` et remplacement des textes de la page par les clés de traduction. Un test Feature crée un Root en locale anglaise et vérifie les principaux libellés du formulaire.

Commits :
- `efc984a007d6f5758b3b0633b3c99957bc260168`, `c5ce3457dbabbc96d28f0b3cefce9acbab1aa058`, `060bcaeef5e0770a56ef8125b037b538eeaa6ac4` — traductions principales.
- `53707644e70b07ac401a719ec77431d7c4a3fe42`, `aab6f9d7e88e2510ed0cd293b60271fec34d0c72`, `3db571a5cde6e0448be5e84e95b5b923f821e046` — libellé de connexion professionnelle FR/EN/AR.
- `1db6d45f84916e85e706f63b50ab461e1eff00ae`, `fb2fd324d115cf8b0d8b35db16cfbe95996a301d` — page Root localisée.
- `26cd2a15d1b66299dab47a631393aa5448d65653` — test Feature.
- `bb68052e7983d7410ebdd5722590d3ff753b6c8a`, `843c83c8a1bfcc5e090f52a3a09f44c0761b1cc1`, `c208b75d66399dada20bfdf53547dc0ee37912fc` — clarification des textes d'aide et du lien de connexion.

Test à exécuter : `php artisan test tests/Feature/Domains/Delivery/DeliveryCarrierManagementTest.php`.

### 4.28 Back-office Root — vérification de la localisation des vues

Rectification après relecture directe des fichiers sur la branche courante : le premier comptage des appels de traduction était erroné (résultats incomplets/stales). Les vues Root sélectionnées contiennent déjà un volume significatif de clés de traduction :
- `users/index` : 59 appels ; `users/show` : 100 ;
- `cooperatives/index` : 17 ; `cooperatives/show` : 27 ;
- `cooperative-publications/index` : 31 ;
- `delivery-missions` : 56 ; `cod-receipts` : 22 ;
- `categories/index` : 14 ; `orders-dashboard` : 90.

Un contrôle des libellés HTML/ARIA statiques de ces vues n'a pas relevé de texte français codé en dur dans les pages listées. Les catégories globales et leur formulaire ont aussi été explicitement localisés (section 4.38), tout comme le dashboard Root et sa navigation (sections 4.30 et 4.32). La page de configuration du transporteur et son layout sont traités en section 4.27 et complément.

Le point restant n'est donc pas une absence générale de traductions dans les vues Root : il faut continuer à vérifier les valeurs métier dynamiques (noms de coopératives, noms de produits, statuts et champs sans modèle de traduction), les états d'erreur et la recette visuelle RTL. Le modèle Catalogue ne porte toujours pas de traductions pour son nom/description.

### 4.29 Back-office super_admin / cooperative_admin — contenu dynamique localisé

Rectification après relecture individuelle des fichiers : les vues `backoffice/catalogs/index/show`, `categories/index` et `cooperatives/index/show` contenaient déjà des clés de traduction pour leurs libellés fixes. Le premier comptage automatisé des vues était erroné et ne doit pas être utilisé comme preuve d'absence de traductions.

Le défaut réel concernait les valeurs métier dynamiques :
- Catégories : nom, description, parent et nom de coopérative affichés depuis les champs source ;
- Coopératives : nom et statut affichés sans localisation ;
- Catalogue : nom de coopérative et nom des produits associés ;
- Produits : noms/descriptions et catégories dans les listes et fiches.

Corrections réalisées : catégories et coopératives utilisent maintenant `localized_name` / `localized_description`, les statuts utilisent les clés FR/EN/AR, le nom coopératif est localisé dans la liste Catalogue et les produits associés affichent `localized_name`. Les modèles Catalogue n'exposent pas encore de champs/traductions localisés pour leur propre nom/description ; ces valeurs restent donc dans leur langue source. Les formulaires/états/actions des vues Catalogues et Catégories utilisent déjà les dictionnaires `catalogue.*`.

Tests ajoutés pour le rendu anglais de la liste Catégories et de la liste Coopératives. Les tests Catalogue vérifient le nom produit localisé et les actions Back/Edit.

Commits :
- `99f1ffe9f2dd1546645d2811db4628eaee02be47` — contenu catégorie localisé.
- `a792b7435fe83838c9e567e0518033222c0a4efb`, `b486453db5ce4f5131ad9903a6a96f2c894ef3db` — contenu coopérative localisé.
- `0d0c32783a0c72406434033db5008a42a65120d5`, `11345ba1a8cd8a60f778a13132f759938904df49`, `0af4ac316d6192a00c4a0c8f9d24151ad60964f8` — vues Catalogue.
- `30d2a414566a7856a1e7265af74f1951e78edc39` — test Catégories.
- `0a96f219dc54abdde8ff454a12d2909258a099c5` — test liste Coopératives, `9a9f41a1bf8180a0f3c6b66acd34a09f628c2f0b` — slug CSS stable, `d62e41a677ec66ca3ca044c9e7f0dded220902b1` — test détail Coopérative. `299efe374336f5ede9aed1afd5c162379fbffbb1` — derniers libellés d'identification, `1c37bcf84b67ed88215766096cef88ada2998ded` — test FR/EN de ces libellés.
- `b2b2d463d19c98e6a558b6397464a77be600c065` — test Catalogue.

Tests à exécuter : `php artisan test tests/Feature/Domains/Categories/Http/Controllers/CategoryControllerTest.php`, `php artisan test tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php`, `php artisan test tests/Feature/Domains/Catalog/Http/Controllers/CatalogControllerTest.php`.

### 4.30 Layout Root — navigation partiellement non localisée

Le layout Root lui-même conservait de nombreux libellés français en dur dans la navigation latérale, les catégories de menu, les liens rapides, les textes accessibles et le pied de page. Le sélecteur de langue modifiait donc la langue des vues compatibles sans traduire la structure principale du back-office.

Correction : création des dictionnaires `lang/fr/root.php`, `lang/en/root.php` et `lang/ar/root.php`, puis remplacement des libellés statiques du layout par des clés `root.*`. Les intitulés des modules sont maintenant localisés dans la navigation et les textes accessibles. Les vues Root métier restent à localiser séparément (section 4.28).

Un test Feature passe le compte Root en anglais et vérifie les catégories et liens principaux de la navigation.

Commits : `e873e7b5bff981af43b71e51f3e8850b7a47def0`, `bf10458cd7e27cf7c6d893ea24c4a6bff2f3abc9`, `7f882d1763249b60a03ba16e418f086459de5814` (dictionnaires), `7392c5f976b73a0250ee74a2ef6631c992d6c284` (layout), `4ef6a8d1c79268d1384e448de67db04327208269` (test).

Test à exécuter : `php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php`.

### 4.31 Layouts partagés `user` et back-office — libellés de navigation

Deux layouts partagés avaient encore des libellés français en dur :
- `layouts/user.blade.php` : titre par défaut, espace de travail, catégories de navigation, rôle affiché dans le compte et libellés accessibles ;
- `layouts/admin.blade.php` : rôle affiché, menu compte, profil/mot de passe, recherche, raccourci utilisateurs coopératif et quelques liens de navigation.

Corrections : dictionnaires `lang/*/user.php` FR/EN/AR, puis remplacement des libellés du layout membre ; ajout des clés de navigation FR/EN/AR et remplacement des libellés statiques du layout back-office. Le Root a son dictionnaire et sa navigation localisée séparément (section 4.30).

Tests : locale anglaise sur le layout membre, puis locale anglaise sur le layout partagé back-office.

Commits :
- `f73c29fc1704dff9823052f492d5449a4cf73212`, `2ae5a18ab60524ef8e42f3cacc308553785db819`, `f7e74bfe5c07755d30dc0ba0f7b2c8831812a7f4` — dictionnaires membre.
- `c2ccc3c0a6da0dacddaa006372afdbbbfeb3e9bb` — layout membre.
- `8c4042ec7a8fc19c1e5e036ac96f7f478e8fadc3` — test membre.
- `8789fe14bc5a9e015a39f448eeaa022a86430611`, `87b75791c4166b0af0f00670259c54507d72366d`, `10c76ee89d339d2c80cd9e6794384563e943684e` — clés navigation FR/EN/AR.
- `265e8659ed14035c2acd0b02b7e003be6ddd4d32` — layout back-office.
- `ecfcfd0d963e294c5155421323a7384e857fd7c6` — test back-office.

Test à exécuter : `php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php`.

### 4.32 Dashboard Root — contenu localisé FR/EN/AR

Le dashboard Root avait initialement zéro appel de traduction, même après la localisation de son layout. Ses indicateurs, raccourcis, titres de panneaux, états vides et colonnes d'activité restaient en français.

Correction : ajout des clés de contenu dans les trois dictionnaires `root.php` et remplacement des textes fixes de `super-admin-root/dashboard.blade.php`. Les valeurs dynamiques de statut et de rôle utilisent maintenant des clés dédiées FR/EN/AR ; tout nouvel état ou rôle devra ajouter sa traduction correspondante. Le test Root anglais couvre maintenant le layout et plusieurs libellés du dashboard.

Commits : `a4b7726d7ed1c3afe0f9b4058ccc11258575abe0` (FR), `551b2a50d7d0cc51ffb106e53c5acd9b330f4009` (EN), `83a794db2a0d69ba01766ce8f01d34c35712e302` (AR), `dced0479ad7b27f02ec54b7a8f906ee3cffd35bd` (vue), `965836a294f3291b5b25784f6f1cd310af7e162d`, `2cabefa2dd72346346a7e4f202d56d4e54fa4fef`, `bc039299309c6cf6c3c4d2323a9fd6ac6259de03` (traductions des statuts/rôles), `23a0b4c3ab3f910a3ee79525fa3ea987d4749d43` (vue), `72c4b50b145e7ec8e7bc9840ddf8921fcc7719d0` (test navigation/contenu), `e2e37e7a43577613b83cd208ee087381200c10f1` (test statuts/rôles localisés).

### 4.33 Dashboard collaborateur — contenu et statut localisés

Le layout membre était localisé après la passe précédente, mais `user/dashboard.blade.php` conservait encore des libellés français en dur (espace opérationnel, raccourcis, informations du compte) et affichait le code brut du statut de compte.

Correction : ajout de clés FR/EN/AR dans `lang/*/dashboard.php`, remplacement des libellés statiques et traduction du statut à partir de sa valeur d'énumération. Un test Feature vérifie le dashboard membre en anglais, y compris son statut. Le contrôle des dictionnaires a également révélé six clés dupliquées dans chacun des trois fichiers dashboard ; les doublons ont été retirés, et la parité des clés FR/EN/AR est maintenant vérifiée.

Commits : `eefd6e40992bfcc09ec06c039d2cd0053ad38847`, `5e12f1f793fa5450baa2f0d5fac7d4faeab89a67`, `52ec41a87494e51cb94b97815106ecd04e5d7e0d` (dictionnaires), `063155d19c871095bdf935c309e1e5a821b55cf3` (vue), `233834119ed0c5c92da59b7c8e0b941bb00a27e9` (test), `cf4a8f202c9dc926dc87ede8dd27eb80f5449eb2`, `bbcfff38bd9133696447513d6455bc8524035e3d`, `e33b183c9e3122b99922bd94e52915e05033b5dc` (suppression des doublons FR/EN/AR).

### 4.34 Dashboard cooperative_admin — raccourcis et statut localisés

Le dashboard cooperative_admin utilisait déjà de nombreuses clés `dashboard.*`, mais conservait encore l'intitulé des indicateurs, les raccourcis vers catalogues/produits/catégories et le statut de coopérative en français ou en code brut.

Correction : ajout des clés FR/EN/AR nécessaires, traduction du statut coopératif par valeur et remplacement des libellés des raccourcis et affichage du nom coopératif via `localized_name`. Le texte de périmètre utilisateurs reste cohérent avec la consultation autorisée et la création/invitation restreinte (section 4.26). Un test Feature vérifie le dashboard en anglais.

Commits : `1354b92e2d2ebc638d942ef65d2b5ecb3a21fe17`, `39d3692dd0dbf0412ed8e7524d28167c8403b3ec`, `ec0661a3434fabf0d4f9bc9391673775f9c84d13` (dictionnaires), `2a3a7a2f408e3c97ef4e8a58466f3306f4b296d9` (vue), `75fb5a79e2b2f1cfafb682c673a2e8c9a2fb1a65` (test), `f386f4c0d7a896aceb03c55e85d3d64a59b8a476` (test de nom coopératif localisé), `cee09a1b5ef7a535b35d262e11ad3eb01b51d961`, `e4089a009236e7cd3aa3a02e40bf4d00c85117a1`, `aebc2f7b0c53c8bcbedf7baf3204bb4b8f58b500` (message de périmètre FR/EN/AR), `96b0c2bb33e0a8759dfe13e1cdd1105224ce61e8` (vue), `6dc6a4486e6dd4c5743fafc0d78042f63b32e3d4` (test).

### 4.35 Catalogue PDF et libellés de variantes — incohérences corrigées

Le PDF catalogue utilisait `lang="fr"`, des libellés français codés en dur et les noms/descriptions source des produits, même lorsque l'utilisateur avait choisi EN/AR. Le service ne recevait pas la locale.

Corrections :
- `CatalogPdfService::renderHtml()` accepte une locale explicite, applique cette locale pendant le rendu puis restaure la précédente ; `generate()` génère le PDF depuis ce HTML.
- Le contrôleur transmet la locale du compte ; le template utilise `lang`, `dir`, des libellés FR/EN/AR, une date localisée et une mise en page RTL.
- Les noms et descriptions produits utilisent `localized_name` et `localized_description`. Le nom/description du catalogue et les libellés de variantes restent dans leur langue source car le modèle Catalogue/Variant n'a pas de contenu traduit dans le schéma actuel.
- Les clés dupliquées `catalogue.prod_variant` et `catalogue.prod_delete_confirm` ont été supprimées. La clé distincte `prod_variant_column` représente le libellé d'une variante, tandis que `prod_variant` reste « produit avec variantes ».
- Le formulaire produit Root contenait une expression Blade imbriquée sous forme de chaîne qui affichait les directives au lieu du libellé traduit ; elle utilise maintenant une expression Blade normale.

Tests ajoutés : rendu HTML anglais/arabe, direction RTL, restauration de locale, génération PDF dans les trois langues, distinction entre type produit et colonne variante, et libellé du formulaire Root.

Commits de test et de correction UI :
- `043df892cf2142794dbe06e755afa3835a26e4cb` — colonne variante back-office.
- `fe07aa54f87352ccaf80d544ae256ce614ad2279` — expression Blade du formulaire Root.
- `39d1469082667d5efa4147b6d1e2d03b37569b5a` — test du type produit/colonne variante.
- `fcaa9febe4bd54b04e2523a4bad5f6e943fcc1be` — test du formulaire Root.

Tests à exécuter : `php artisan test tests/Framework/Domains/Catalog/Services/CatalogPdfServiceTest.php`, `php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php`, `php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`.
### 4.36 Dashboard super_admin — noms et statuts de coopératives

Le dashboard super_admin localisait ses libellés fixes, mais affichait encore le nom source et le code brut du statut des coopératives affectées. Les statuts de répartition utilisaient aussi un `ucfirst` sur la valeur technique.

Correction : affichage de `localized_name` et traduction du statut via les clés FR/EN/AR `dashboard.status_*`. Un test crée une coopérative avec un nom anglais et vérifie que le dashboard anglais n'affiche plus le nom source français.

Commits : `645ea5bfe22585ca308d6970c1dc53f7c327c9ca` (vue), `cd0e84c71a9275aeb6c080251a3d89a8da919f6c` (test).

### 4.37 Listes et fiches produits — contenu métier localisé

Le contrôle des écrans catalogue produits a révélé que les listes et fiches back-office/Root affichaient encore `name`, `description`, le nom de coopérative ou les noms de catégories source, alors que ces modèles exposent `localized_name` et `localized_description`. La liste back-office contenait également les actions « Voir »/« Modifier » en dur et le libellé « pièce(s) ».

Correction : listes et fiches produit back-office/Root utilisent maintenant les noms/descriptions localisés, les catégories utilisent `localized_name`, les noms de coopérative sont localisés et les libellés des actions/quantités utilisent les dictionnaires. Le catalogue reste affiché dans sa langue source car son modèle n'expose pas de contenu traduit. Le test back-office vérifie les noms anglais du produit, de la coopérative et de la catégorie.

Commits :
- `579e713ee4fcce5aedae324e4bc9ef635bff7149` — liste produits back-office.
- `61daec45b57bcd6d562d1a46081835a3505478fa` — fiche produit back-office.
- `c68c852717fed44e04915e533ea838625e27446f` — libellé de suppression.
- `d47b5a18578b1df59f0a6ea4398206d6be00d7c7` — liste produits Root.
- `bf48c396ecca5cee30444a5c50d71c8e7d083ce9` — fiche produit Root.
- `a7460c9f51b5148c23a6078afebc158e8690f532` — test de liste localisée.

Test à exécuter : `php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php`.
### 4.38 Catégories globales Root — index et formulaires localisés

La page Root des catégories globales utilisait déjà quelques clés `catalogue.*`, mais conservait en dur le titre, les colonnes, les statuts, les actions et le texte de confirmation. Le formulaire partagé gardait aussi des libellés français (slug facultatif, description, racine, ordre d'affichage et boutons).

Correction : ajout des clés FR/EN/AR, affichage de `localized_name` / `localized_description` pour les catégories et leurs parents, et localisation de l'index, du formulaire partagé, de la création et de l'édition. Un test vérifie l'index anglais ; un autre vérifie les champs et actions du formulaire anglais.

Commits : `1807963084e08c00dedf773d468f94e448b0a30f`, `ad92c541ab6723ac8083e8e9d43ba15da0045e4a`, `619b01d7082c5af05f3abc8050c838432514a8ea` (traductions index), `23c7444cebda53ba31b6cfe06869deee59bd3377` (index), `c2802cbf803bfa79c1b325f91a447ff96964f800` (test index), `d9ddc0d6b7f164eca7dcd70e9ccb0a968042e025`, `762cc5883c9fe221552de478b2d3e32300c22237`, `4131f71c6696e6386859efa9aa56328f67386ef2` (traductions formulaire), `6973ea0111985e68f8f8a5b7d604825423e926dd`, `031b4195970b5d7f4ccc27ae5fe430f179e8b085`, `50694da8d6c97561557062166822ea7e9a0479b1` (formulaires), `4b6b0a05a53df962b60b6e05886b92c4a9a844c7` (test formulaire).

Tests à exécuter : `php artisan test tests/Feature/Domains/Categories/Http/Controllers/GlobalCategoryControllerTest.php`.
### 4.39 Dashboard commandes Root — libellés accessibles

Le dashboard des commandes Root était déjà largement traduit, mais ses deux graphiques exposaient des libellés ARIA en français en dur. Ajout des clés FR/EN/AR `operations.status_counters` et `operations.parent_order_status_counters`, puis remplacement des attributs accessibles.

Test navigateur/route dédié à ajouter lors de la recette Root ; la correction porte uniquement sur les libellés accessibles des deux graphiques.

### 4.40 Formulaires, fiches et listes produits — compléments FR/EN/AR

La seconde passe des écrans produits a relevé des libellés français résiduels dans les formulaires de création/édition, les zones de suppression, les états de stock non initialisé, les listes Root et la section images. Les unités de contenu provenaient du champ `product_units.label`, stocké en français et réutilisé tel quel dans toutes les langues.

Corrections apportées :
- clés FR/EN/AR pour les libellés de type produit, variantes, prix, suppression, état de stock et limites d'images ;
- suppression des clés catalogue dupliquées ; séparation des libellés « produit avec variantes » et « variante », ainsi que « supprimer » et « supprimer le produit » ;
- ajout de `ProductUnit::localized_label` pour les codes V1 kg/g/l/ml/u, puis utilisation dans les formulaires, fiches et sélecteurs de variantes ;
- noms de catégories et de coopératives localisés dans les fiches/listes ; noms de catalogues conservés dans leur langue source, car `Catalog` n'a pas de champ `translations` ni d'accesseur localisé ;
- libellés du compteur et des formats d'images localisés ; texte alternatif basé sur le nom produit localisé.

Tests ajoutés/étendus : affichage du formulaire back-office FR, libellés du formulaire Root, fiche produit sans stock initialisé, zone images, et accès à `localized_label` en FR/EN/AR. Ces tests ont été ajoutés au dépôt mais **n'ont pas été exécutés ici**.

Commits principaux :
- dictionnaires FR/EN/AR : `ba5deb4e55355c909781217876c9a046baacb738`, `163c05fcc00c39b7a9899d5dddf6b86c56149a5a`, `984e6bfbd14ed968b67078c07997d36bc87a4ff7`, `7371f932bb496651ffed9c0713e70f5acaa66bf6`, `1e96108ae0b5721ea3a0d1092914deb32bf13a3d`, `820dd648c6a3da724529106ae84fd1f153461d92`, `1e6c7306ae4d0dcdd84e066ba6337e54d69de802`, `770e6a1a6bc5bf22179c8e1cf966b2348f3c15e1`, `e2a001d095fa1dd77e227b75814556488115a13d`, `bc2572c112e26d687865069b10b55bf414789018`, `e5a091a10ae492e975858ad627cf2c212b3637a8`, `09d7b90ae036019b87b978cd72de38c271ca3e37`.
- modèle unités : `6d19f8d3773719996c2e931b73691ca935174847`.
- écrans : `ec8ddf964c2d3de0e9775240e4e7a37a2796c840`, `bab64d6d63ebb974528982d054286034600ace18`, `53868d3da4ecb905507638e1a1d80b7f5c5d02df`, `bfc9429ef75d54909eb414bbad82d3fc310cd10a`, `fd56680e7018df478899a3c013869923fe84dd6a`, `535a2336b7df45284176202e8edcad88d4104f27`, `a1ed546b5f8e5e53b2476e19e761fe6da9823ef4`, `8b24ce41db7ad7997c5cd4af1ff55e178b3df6e3`, `22e5b291434d09aee589f7331b8ec6fe0ce6fa39`, `4271e97cefea56faeafdb10555859c98e2863a36`, `5ce63b13317b1193de2c77ca7577eaf7e9e069ef`, `a48a3b9513d504edbd21e2bc8e3c9c914600de6d`.
- tests : `44b03d1e3bff83ef5daf6d5707099c7006918807`, `b9922d7d266c49d7457465d60a53013ce17c69f5`, `79c1729e160a9f7acdd5287a7c5a2e3a02e92eae`, `30a347f762bb2b8c798115d4eb777c89dbaf2e65`, `aaf4187d1c131a97e3eae59955a6e69d5f86ebe3`.

Tests à exécuter :
```bash
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php artisan test tests/Framework/Domains/Catalog/Services/CatalogPdfServiceTest.php
```

### 4.41 Finance — détail facture, PDF et reçus client

Nouvelle passe sur les vues Finance : index et filtres de factures, détail, PDF, liste/détail des reçus COD, e-mail d'émission et écran Root de reçus COD. Les filtres, colonnes, états, détails des reçus et PDF utilisent déjà les clés FR/EN/AR. Les contrôles d'accès existants restent cohérents avec les tests : facture client limitée au propriétaire, cooperative_admin limitée à sa coopérative, super_admin limité à ses coopératives affectées, Root global ; les reçus client sont filtrés par customer_id.

Deux textes résiduels ont été corrigés dans le détail facture : « Client » et « Référence » ; le PDF facture utilisait encore « Client » en fallback lorsque le nom du client est absent. Ils utilisent maintenant les clés finance déjà disponibles (pdf_customer, pdf_reference). Aucun changement métier ou de périmètre d'accès.

Un test Feature vérifie le libellé client anglais sur la page détail. Les dictionnaires Finance contiennent 77 clés chacun, sans doublon et avec parité FR/EN/AR (contrôle statique).

Commits : `87fff09731108b7a5504e15d5c6124dc1ded7eac` (détail facture), `a68ad1dc4c8bf3f1dbf30deecf11bc04ca4ef892` (fallback PDF), `b5ca91ae8a5335a5572aa0faabcde8049d449178`, `28277d45c3dbf53638c238d59b92722be6c25f71` (test, locale explicite).

Test à exécuter : `php artisan test tests/Feature/Domains/Finance/FinanceDocumentAccessTest.php`. Le PDF multi-langues est déjà couvert dans `FinanceIssuanceTest` et doit être rejoué avec ce lot.

### 4.42 Identity / Security — sessions, appareils, jetons et déverrouillage

Passe détaillée sur les écrans Root de déverrouillage, les appareils de confiance, les sessions actives et les jetons API. Les formulaires et actions restent protégés par les routes/middlewares existants ; les confirmations et erreurs utilisent les clés Identity. Les écrans profil, adresse, changement de mot de passe et réinitialisation n'ont pas révélé de texte utilisateur en dur dans la passe statique ciblée.

Défauts UI corrigés : avertissement Root sur l'impact global du compteur IP partagé encore en français ; « Appareil inconnu » et « cet appareil » codés en dur ; dates d'activité, révocation, attente, connexion et utilisation formatées sans locale ; durée « 90 jours » codée en dur dans la page des jetons. Les dates utilisent maintenant le format traduit selon la locale active et les textes ont des clés FR/EN/AR.

Tests ajoutés : avertissement de déverrouillage en anglais et durée de validité API en anglais. Contrôle statique des dictionnaires : 195 clés par langue, sans doublon et avec parité FR/EN/AR. Aucun test n'a été exécuté ici.

Commits : `53ce7be18be12ca17346abdac70aa4a92e70e862`, `a17f23209fa2d8bcc9e6f0e4962ee1fafb6679e7`, `72643ef18e6b5e7cdcba0a2b374ae4fd2f4837fa` (clés), `c0519a09c82b967f01fb2ac3354bbd6c1c7f36bc`, `6188dbd491cd641bc3b845f200befaebbf849c7b`, `0b8cb09953fafb42f19246e7444c75d55f714226`, `94805af493a36b26b5306b6cd2e7ee8db9c81a18` (vues), `defb3d0f7f3780e5cc21dab684d8742f353e6394`, `fd80757147d6c9aaed01fd5dd5c664da40e9bcbd`, `3c1ec78c599ea2991692dd0b2caf512679107071`, `ac6e447fa71a6293af94a4976fe6145b7d6bd5b5` (tests, locale explicite).

Tests à exécuter : `php artisan test tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationLockoutControllerTest.php` et `php artisan test tests/Feature/Domains/Identity/Authentication/Http/Controllers/ApiTokenManagementControllerTest.php`.

### 4.43 Notifications — libellés de payload et dates localisés

Lecture du centre de notifications, de la cloche et de plusieurs notifications métier. Le centre limite les notifications au propriétaire connecté ; l'ouverture valide l'hôte et reconstruit certains liens historiques de sous-commandes. Les libellés génériques de la cloche et du centre sont localisés.

Défauts corrigés : les messages de mission attribuée (Delivery), d'alerte de stock et de signalement de sécurité (Inventory), ainsi que de révocation d'appareil (Identity), étaient enregistrés en français même pour des destinataires EN/AR. Ces classes utilisent maintenant les dictionnaires selon la locale du destinataire. Les messages flash « notification lue » et « tout lire » sont traduits ; les dates du centre et de la cloche utilisent la locale active.

Tests ajoutés/étendus : notification mission Delivery en anglais, notifications Inventory stock/sécurité en anglais, notification de révocation d'appareil en anglais. Dictionnaires Notifications : 67 clés par langue, sans doublon et avec parité FR/EN/AR.

Limite à conserver : les notifications déjà enregistrées gardent leur payload historique ; elles ne sont pas réécrites lors d'un changement de langue. Les notifications dont le titre/message sont injectés au constructeur (notamment certains flux Orders) demandent encore une vérification de la locale au point d'émission, et les messages historiques ne sont pas automatiquement retraduits.

Commits : `5dc4040bc9383391942f1eab2807e00dc0c4d608`, `94b21a2086e91697ae526beee9ffee4320a1cdde`, `6b5677fd8e7210ab20a42683ba0c710368cafe8c`, `44c3a9d3da783d0d730c4bd887ea4e909ad5d0e3`, `88c7bc77d598359b2b902d710a63620db6faa41b`, `3e5172aa3e38aae56bbb7d7e28c583ec6e554533` (dictionnaires), `78407798c9d341bd0c819bb73a8c60bcf5805a4b`, `89bd8540c0fc7456c2d6d6eb465f5fc84a1a90c9`, `3d324a4b0f63299f0b59167a28494389096d030a`, `ef31e4d2786c76ecd989021c81ab0732721b117e`, `4baa922d851c9f91940aef0b40f6ed8b4a6251e3`, `b740c1a19420493d925c971896f7476e22778047`, `17bd775fdd5e643d3a0473427083f7c708430704` (implémentation), `63bd7845f2fe12123048955f898c46f437bd11b7`, `1ed8a1b900a9485f41f72608a87789714cac09e0`, `ef4d82bb87ae2ca8b6f24862f8c63d88757a5cf8`, `5a1da8f44c82db6537d661671ebef10435340e02` (tests).

Tests à exécuter : `php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php`, `php artisan test tests/Feature/Domains/Delivery/DeliveryNotificationRoutingTest.php`, `php artisan test tests/Feature/Domains/Inventory/InventoryNotificationRoutingTest.php`, `php artisan test tests/Framework/Domains/Identity/Authentication/Services/DeviceTrustServiceTest.php`.

### 4.44 Inbox commandes cooperative_admin / super_admin — filtres localisés

La liste commune des sous-commandes affichait encore les libellés des filtres « Commande », « Client », « Coopérative », « Statut » et les deux bornes d'échéance en français, malgré les clés `operations.*` disponibles. Le filtre coopérative affichait aussi le nom source au lieu de `localized_name`.

Correction : réutilisation des clés `operations.order`, `customer`, `cooperative`, `status`, `deadline_from`, `deadline_until` et `response_deadline`, puis affichage du nom coopératif localisé. Le contrôle statique des dictionnaires Operations donne 344 clés dans chaque langue, sans doublon et avec parité FR/EN/AR.

Test ajouté : ouverture de l'inbox en anglais avec vérification des libellés et du nom anglais de la coopérative. Test non exécuté ici.

Commits : `5051fafa29b5f72563b32fe01cdce309bed712ca`, `24f32693905689526a1e81622bcc5455bbdf8707`, `55e28c3922332d3184f9cdef0d5c8c915b3f4899` (clé échéance), `9a620cf67361ffca3da9294f085376b324fb62eb` (vue), `bdfae8202750e0c3a77010689b73d05ab1f66875` (test).

Test à exécuter : `php artisan test tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php`.

### 4.45 Orders — titres et messages de workflow selon la locale du destinataire

Le contrôle des appels aux notifications Orders a confirmé un défaut transversal : `OrderCreationService`, `CooperativeOrderResponseService`, `CustomerOrderCancellationService` et `CooperativeOrderEscalationService` injectaient des phrases françaises dans `CustomerOrderLifecycleNotification` et `CooperativeOrderWorkflowNotification`. Les payloads de la cloche et du centre restaient donc en français pour les comptes EN/AR.

Correction : ajout des clés FR/EN/AR pour création de commande, attente de validation, préparation, annulation client, retard de réponse et escalade Root. Les deux classes de notification résolvent désormais les clés via `Lang::get` dans la locale du destinataire pour la base et, pour la notification client, pour l'e-mail. Les services transmettent les clés de traduction et non plus des phrases françaises. Les anciennes notifications déjà enregistrées restent inchangées.

Tests ajoutés/étendus : checkout client et membre opérationnel en anglais, confirmation de préparation en anglais, escalade vers super_admin et Root en anglais. Les cas d'annulation client utilisent maintenant les clés localisées mais restent à couvrir par un test dédié.

Commits : `51cc904f04b6d32b42fc7a1a94e60508fd187164`, `e644bffc0faca583c1658ae0155bb1c902115fca`, `e4a20e40e2e89c88a18a0af87d2907abece24bd5` (traductions), `7ecc831e12926d524d2eeaea641532b12f6f77d8`, `3398a1b45907f80b7cffdb49102c54c68f987dbb` (classes), `d5d3f0a7bf3a758b3f6392b43dcb04dc70719a37`, `2c89693253de9a0c0209781463670ba8dc516465`, `b6ec254a170cf698ba43c0fea737960bc089d8e6`, `1a1d692ba6c755184546434ca4f029dee943ee92` (services), `2aa36607e6c529685cf26c3e23fe375becd0610d`, `7e51d1a8c653b35735c4ffb808c6776535e6186b`, `321099fb287d7cebb88139d416549e5c78a3e857` (tests).

Tests à exécuter : `php artisan test tests/Feature/Domains/Orders/Services/OrderCreationServiceTest.php`, `php artisan test tests/Feature/Domains/Orders/Services/CooperativeOrderResponseServiceTest.php`, `php artisan test tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php`.

### 4.46 Catalogue PDF — libellés FR/EN/AR et direction RTL

Le téléchargement PDF du catalogue utilisait auparavant une page HTML déclarée en français, avec les libellés de date, variantes, catalogue vide et pied de page en dur. Le service ne recevait pas la locale de la requête.

Correction : le contrôleur transmet la locale validée (FR/EN/AR), le service applique temporairement cette locale pendant le rendu puis restaure celle de l'application, et le template expose `lang`/direction RTL. Les produits utilisent désormais `localized_name` et `localized_description`. Les dictionnaires catalogue ont été vérifiés : 325 clés par langue, sans doublon.

Tests ajoutés : génération PDF pour les trois locales et vérification HTML de la langue, des libellés, du contenu produit et de la restauration de la locale. Exécution locale non vérifiée dans cette session.

### 4.47 PDF catalogue Root — alignement de sécurité

La première correction du PDF catalogue avait transmis la locale et ajouté `private, no-store` au contrôleur coopératif, mais le contrôleur Root utilisait encore l'ancienne signature sans locale et n'empêchait pas la mise en cache. Les deux endpoints utilisent maintenant la locale active et renvoient `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`. Un test Feature Root vérifie le téléchargement PDF et ses en-têtes.

### 4.48 Écrans produits — correction de libellés et de Blade

La vue produit de back-office référence désormais une clé dédiée `prod_variant_column` pour l'en-tête de colonne, distincte du type « Produit avec variantes ». Le formulaire produit Root a été corrigé : une expression Blade imbriquait des directives de traduction comme texte dans une expression ternaire, ce qui empêchait le rendu de la bonne valeur. Les clés catalogue dupliquées `prod_variant` et `prod_delete_confirm` ont été supprimées dans les trois langues.

Un test Feature vérifie l'affichage séparé du type et de l'en-tête de variante. À exécuter sur l'environnement local.

### 4.49 Formulaires produit — catégories localisées

Les formulaires de création/édition de produit des rôles back-office et Root affichaient le nom brut des catégories alors que le modèle `Category` fournit `localized_name`. Les deux formulaires utilisent maintenant cette propriété. Deux tests Feature vérifient l'option catégorie en anglais dans les formulaires coopératif et Root.

Limite restante : le modèle `Catalog` ne porte pas actuellement de contenu traduit ; les noms de catalogues restent donc dans leur langue source. La traduction du contenu des catalogues doit être traitée comme une évolution distincte (modèle, validation, formulaire, listes et PDF), pas comme une simple substitution de vue.

### 4.50 Contrôles complémentaires — profil client, notifications, sécurité et facturation

Passe de revue statique complémentaire :
- Profil client : l'autorisation du formulaire personnel est portée par `UpdateCustomerProfileRequest`; les adresses passent par le gestionnaire de cycle de vie avec l'identifiant du client comme propriétaire et acteur.
- Notifications : lecture et ouverture sont toujours interrogées via la relation du compte connecté ; les URLs externes non fiables sont rejetées et les anciennes notifications de sous-commandes reconstruisent le lien exact.
- Sessions : révocation personnelle recherche la session active appartenant au compte ; la révocation Root d'une session tierce est explicitement séparée.
- Appareils de confiance : les opérations de révocation vérifient le propriétaire dans le service, même si le modèle est résolu par route.
- Factures : filtrage client, coopérative, affectations du super_admin et Root global vérifiés dans le contrôleur ; les PDF sont privés/no-store et les tests d'accès dédiés existent.
- Reçus COD : détail et liste filtrés sur le customer_id connecté ; deux tests Feature ajoutés pour vérifier la liste et le 404 d'un reçu appartenant à un autre client. La vue détail est lisible et localisée, mais aucun téléchargement PDF du reçu n'est exposé à ce stade : à arbitrer comme complément fonctionnel V1/V1.1.

Cette passe statique n'établit pas le bon fonctionnement de tous les navigateurs, emails, files de traitement, ni l'ensemble des scénarios concurrents. Les tests Feature concernés et la recette FR/AR/EN restent à exécuter.

### 4.35 Corrections issues des tests remontés — droits utilisateurs et formulaires produits

Trois échecs locaux ont été remontés et reproduits par inspection des sources sur la branche :

1. **Périmètre cooperative_admin** : la policy autorisait encore `update` sur les comptes `user` de sa coopérative, alors que la règle validée pour ce rôle est la consultation de l'annuaire uniquement. La branche d'autorisation a été retirée. Les tests de policy existants vérifient maintenant le refus d'édition des profils internes, y compris dans la coopérative propre. Le rôle conserve `viewAny` et `view` sur les utilisateurs de son périmètre.
2. **Formulaire produit** : le sélecteur d'unité était obligatoire côté validation serveur mais sans indicateur visuel ni attribut HTML `required`. Le label affiche maintenant l'astérisque et les sélecteurs unité simple/variante sont obligatoires dans le navigateur. Le test de vue vérifie l'attribut.
3. **Descriptions traduites** : les listes produits conditionnaient l'affichage de la description sur la présence de la description source, ce qui masquait une traduction valide quand le champ source était vide. Le test vérifiant « Natural mountain honey » a révélé ce défaut. Les vues backoffice et Root conditionnent désormais l'affichage sur `localized_description`.

Commits correctifs : `7a2c6a591e42b6f855110829d02d3ed06f57b6dd` (policy), `74f043fed98e31c4722425c44e485ccf63f33b19` (formulaire), `252324460790da21fba1a7446fc5e1157d793e73` et `731665683efabd10917dcbbd52e8f5324beefed0` (listes), `847e25b8feb86dbdb268ab707e954fefad6d12ac` (test HTML).

**Validation locale encore requise** : les trois tests signalés n'ont pas été exécutés depuis cet environnement après les corrections. Leur statut est donc « correction publiée, test à relancer », pas « vert ».

## 5. État des contrôles

| Lot | État de l'audit statique | Restant avant validation |
|---|---|---|
| Inventaire des vues | 125 vues recensées et espaces des six rôles cartographiés ; contrôles détaillés par lots | Relier les vues restantes à chaque action et recette navigateur complète |
| Routes et groupes de rôles | Routes web/api/console, middlewares et layouts comparés en première passe ; plusieurs liens/actions vérifiés | Vérifier chaque lien direct, méthode, paramètre, permission et cas 403/404 |
| Dashboards et layouts | Root, super_admin, cooperative_admin, user, customer, carrier relus ; navigation Root et layouts user/back-office/carrier localisés, dashboards Root et collaborateur FR/EN/AR ; corrections sur ancre Root, layout comptage Inventory et message users cooperative_admin | Recette responsive et navigation clavier de tous les layouts |
| Gestion utilisateurs | Policy, controller, scope par rôle et menus relus ; filtre de rôle et raccourci coopératif contrôlés | Exécuter les tests Identity/UserManagement et vérifier les six rôles en navigateur |
| Storefront / Customer | Boutique, fiche produit, panier, checkout, commandes, profil et adresses relus ; corrections de titre localisé, libellés et conservation des saisies | Tests ciblés, parcours réseau/double clic et recette mobile/RTL |
| Catalog / Products / Categories | Formulaires produits/variantes, stock, unités localisées kg/g/l/ml/u, listes/fiches, images et PDF catalogue contrôlés ; clés catalogue FR/EN/AR sans doublons et parité vérifiée | Évaluer l'ajout de traductions au modèle Catalogue, puis exécuter les tests ciblés et recette complète des formulaires/exports |
| Orders / Delivery | Inbox cooperative_admin/super_admin, historique client, transitions, missions, COD et PDF relus ; filtres de commandes localisés | Recette de toutes les transitions, rejouabilité COD, tests multi-comptes et payloads de notification Orders |
| Inventory | Workspace, comptages, stock, seuils, quarantaines et rapports relus ; layout comptage corrigé pour user/Root | Exécuter tests Inventory et vérifier chaque permission/état en navigateur |
| Finance | Scopes facture/reçu vérifiés ; détail facture et PDF FR/EN/AR localisés, RTL et libellés résiduels corrigés | Exécuter tests Finance, vérifier PDF visuellement et couvrir réconciliation concurrente |
| Identity / Security | Profil/adresses, sessions, appareils, jetons et déverrouillage revus en détail ; dates et textes résiduels localisés | Exécuter tests ciblés, vérifier mobile/RTL, formulaires d'erreurs et accès directs par rôle |
| Notifications | Centre/cloche, redirections sûres, dates et payloads Delivery/Inventory/Identity/Orders localisés à l'émission ; scopes utilisateur contrôlés | Ajouter test dédié annulation client, traiter les payloads historiques et recette focus/clavier/mobile/destinations par domaine |
| Interface Root incidents médias | API serveur présente, écran de gestion absent et lien menu vers JSON identifié | Développer la vraie interface Root liste/détail/actions |
| FR/AR/EN et RTL | Layouts et dashboards des six rôles, PDF facture/catalogue et plusieurs vues Root/back-office localisés ; contenu Catalogue non traduisible dans le schéma actuel | Vérifier les valeurs métier dynamiques restantes, localiser les champs Catalogue non traduisibles si le périmètre V1 le requiert et faire la recette complète de chaque rôle |
| Responsive / accessibilité | Non certifié | Recette 320/375/430/768/1024/1440 px, clavier, focus et lecteur d'écran |
| Tests | Aucun résultat nouveau revendiqué ; tests de régression ajoutés mais non exécutés ici | Exécuter les commandes ciblées puis la suite complète dans Laragon/MySQL |

## 6. Ordre des prochaines passes

1. Terminer les écrans Root manquants : créer l'interface de gestion des incidents médias et localiser les écrans Root encore en français.
2. Localiser les vues Catalogs, Categories et Cooperatives du back-office partagé pour super_admin et cooperative_admin.
3. Continuer le contrôle individuel des formulaires/actions restants, notamment confirmations destructives, états vides/erreurs, PDF/exports et liens directs.
4. Exécuter dans Laragon les tests ciblés associés aux corrections de cette passe, corriger toute régression, puis lancer les suites Unit, Feature et Framework sur MySQL propre.
5. Faire la recette manuelle des six rôles en FR/AR/EN, y compris RTL, mobile, responsive, clavier, focus et permissions hors périmètre.
6. Consolider les documentations propriétaires des domaines à partir du code réel et supprimer les consignes contradictoires ou obsolètes.

## 7. Critère de clôture

Un écran est « audité » seulement lorsque sa route, son contrôleur, son scope, ses Policies/Gates, ses données Blade, ses actions, ses états, ses traductions et son rendu sont vérifiés. Un rôle est « validé » lorsque tous ses écrans et parcours critiques ont passé les tests et la recette manuelle. L'audit global reste **EN COURS** : plusieurs dettes de localisation et une interface Root manquante sont encore identifiées, et aucune recette navigateur complète n'a été effectuée.

Aucun changement n'est envoyé vers `main`.

Complément transporteur : le layout `layouts/carrier.blade.php` conservait aussi « Espace livraison » et « LIVRAISON » en français dans le titre par défaut et le bandeau. Ces libellés utilisent désormais les clés FR/EN/AR. Un test vérifie le bandeau du transporteur en anglais.

Commits : `d571ef7d780e37b4566b2a5819e20e614dd2d463`, `0b3fcfce2714ea4572a77d6f3173128b677805db`, `231857316d0b4c01fb7f9c78e2a5cd2983a93dfe` (traductions), `ed339cbc577ad2b7aec06f0953aac8138f8230b6` (layout), `f92d0d3fc6d10abadbb2072d35379ad235e46469` (test).

## 8. Compléments de revue ajoutés après la synthèse

### 8.1 Cloche de notifications — aperçu partiellement non localisé

Le centre de notifications utilisait déjà les dictionnaires FR/EN/AR, mais son aperçu partagé (`notifications/_bell.blade.php`) conservait un aria-label de conteneur, le titre « Notifications récentes » et le texte d'état vide en français. Le panneau était aussi ancré à droite en CSS, ce qui n'est pas adapté à l'interface RTL.

Correction : ajout de `notifications.recent` et `notifications.empty_preview` dans les trois langues, libellé accessible traduit, et ancrage CSS `inset-inline-end`. Un test rend le composant en anglais et arabe et vérifie les libellés ainsi que l'ancrage logique.

Commits : `5f13ddeec8f8ec8b6dd2acf3e494519dce967dd9`, `ddf4bce22b7a47cc9f707186da0753a7cee9d86b`, `8ea270e498e5b11cea95a127944092aa0cb9e3a3` (traductions), `e0a7e10da3c6d1870d39c04d910b6693b0720828` (vue), `4d959015f9c9e1b882d7ed02602d6d6a198f30cd` (test).

Test à exécuter : `php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php`.

### 8.2 Espace client — libellé e-mail résiduel dans le tableau de bord

Le contrôle des vues Client (connexion, inscription, vérification, tableau de bord, commandes, détail, profil) montre une localisation déjà largement fondée sur `customer.*`. Un libellé restait toutefois codé en dur dans le tableau de bord : « E-mail ».

Correction : remplacement par `customer.email`, clé déjà présente dans les trois dictionnaires. Test Feature ajouté : en locale anglaise, le dashboard doit afficher « Email address » et ne plus afficher le libellé français.

Commit vue : `20d534f84c61946519ed79a173ce051130d66135`. Commit test : `e806e692a18ea6e42f63720cc6e2327266cf3fed`.

Test à exécuter : `php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php`.

### 8.3 Identité — écran de changement de mot de passe traduit

Défaut confirmé : `identity/password/change.blade.php` affichait en français le titre, les consignes, les champs, l'avertissement de mot de passe temporaire et les actions, malgré le sélecteur de langue disponible dans les layouts de rôles.

Correction : ajout de clés `identity.*` en FR/EN/AR et remplacement des libellés fixes par ces clés. Le comportement de sécurité, les routes et les validations ne sont pas modifiés.

Commits dictionnaires : `0c075ea2782008a49e33fb1eeb2c2ef8ac958c01`, `66be50a651a40600272890c82e656a986c49df1c`, `f123d9a892cea017333f02e3de2bddbfe1a1c413`. Vue : `aa7671deae081f5c8a78a2e754d9192d1b08c9d2`.

À exécuter : `php artisan test tests/Feature/Domains/Identity/Password/Http/Controllers/ForcedPasswordChangeControllerTest.php`.

### 8.4 Identité — dette de localisation des écrans de sécurité

Le premier contrôle statique des vues suivantes relève des libellés français codés en dur et aucun appel de traduction :
- `identity/security/api-tokens/index.blade.php` ;
- `identity/security/devices/index.blade.php` ;
- `identity/security/lockouts/index.blade.php` ;
- `identity/security/sessions/index.blade.php` ;
- `identity/security/session-warning.blade.php`.

Ces écrans sont partagés par plusieurs rôles, et certains contiennent des confirmations destructives ou des informations de sécurité. Statut : **P1 confirmé**. À traiter avec priorité sur les libellés de confirmation, l'accessibilité, les états vides, les tableaux et la direction RTL ; vérifier que la locale du mail/notification est cohérente avec celle de l'utilisateur.

### 8.5 Super Admin — tableau de bord exécutif non localisé

Défaut confirmé : contrairement aux dashboards Root, cooperative_admin, user et customer, le dashboard `super-admin/dashboard.blade.php` était quasi entièrement codé en français. Seul le titre de page utilisait une clé `dashboard.*`. Les indicateurs, raccourcis, tableau des coopératives affectées, états vides et libellés d'accès ne suivaient donc pas la locale du compte.

Correction : ajout des clés FR/EN/AR au dictionnaire `dashboard.php` et remplacement des libellés de la vue. Le périmètre métier, les liens et les contrôles `@can` restent inchangés. Test Feature ajouté pour vérifier le rendu anglais et l'absence du titre français.

Commits : `b765a3bb28355e5fb8b9621bcea170f3ff9d7dbd`, `c3f48f996b975cc83386ff7fcf13ff8a71dbf10e`, `f40b1ca400c4347aba32e93a6825747d1fda2ac4` (dictionnaires), `ed9671257d66f7d499641f5bb4bfa96eba1a4e10` (vue), `d18e1e80d15b52280ac1c049b25c68e7c54be047` (test).

Test à exécuter : `php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php`.

### 8.6 Audit formulaires, tableaux et filtres — contrôle transversal ciblé

Contrôle statique complémentaire des écrans métier Root, Super Admin, Cooperative Admin, User, Customer et Delivery, avec lecture des formulaires partagés et des vues Finance/Inventory.

Constats vérifiés :
- Les formulaires produit principal et variantes affichent des erreurs @error sur les champs structurants (type, nom, prix, unité, valeur de référence, variantes, catégories, catalogues et activation). Les règles métier de quantité/unité doivent rester cohérentes avec les contraintes du domaine ; le rendu responsive est principalement hérité du CSS partagé.
- Les formulaires Catégories Root et back-office affichent les erreurs de validation mais la localisation des vues Root est absente et celle du back-office reste partielle.
- Le formulaire Coopérative back-office utilise des tableaux d'édition et possède un traitement mobile dédié sous 640 px ; il faut conserver la vérification visuelle des cellules et actions sur 320/375 px.
- La page Customer Profile contient plusieurs formulaires imbriqués dans les cartes d'adresses et des formulaires d'actions distincts. La structure et le focus clavier doivent être vérifiés en navigateur, notamment les boutons de suppression et changement d'e-mail.
- Le détail d'une mission transporteur comporte plusieurs formulaires d'action et une table d'articles ; le contrôle mobile ne peut pas être certifié sur la seule présence de table-wrap.
- Les reçus Finance disposent d'une transformation de tableau en cartes sur mobile ; la page Factures avait déjà cette transformation, mais plusieurs data-label étaient codés en français.

Corrections de cette passe :
- orders/cooperative/index.blade.php : correction du fallback response_deadline_at qui affichait une expression Blade littérale lorsque la date était absente.
- tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php : ajout d'un test de non-régression pour la date limite absente.
- finance/invoices/index.blade.php : remplacement des libellés de colonnes et des cartes mobiles codés en français par les clés finance.* existantes (FR/EN/AR).
- inventory/reports/pdf.blade.php : correction de trois fallbacks de nom de produit qui contenaient une expression de traduction littérale.

Commits :
- 50af4c0d7a5e80bb3d85d104bcdbb52fe71a56e8 — fallback de date des commandes.
- b03d1c1e65f6d20c947fa1e8b4bc494014fa01d6 — dialogue d'expiration de session adapté aux petits écrans.
- 2a18dc28e4a0186237179115b8f8f42b93c788dd — test de régression du fallback de date.
- 56dd35e6c8c2a8ec87f697fea133f81a983d8d63 — libellés des tableaux/cartes de factures localisés.
- 2cd08102e92829c857e2c8447787d01dd3c6bde4 — fallbacks du PDF inventaire corrigés.

### 8.7 Responsive — état réel et écarts restant à fermer

Le partial layouts/partials/responsive-ui.blade.php définit déjà des garde-fous globaux : largeur minimale de viewport 320 px, grilles de formulaires en une colonne sous 680 px, boutons tactiles de 44 px, conteneurs de tableaux défilants, focus visible, réduction des animations et espacements fluides. Il contient toutefois plusieurs couches CSS successives qui redéfinissent certaines règles de tableaux, largeurs minimales et boutons. Une consolidation est recommandée pour réduire les conflits de cascade.

Les traitements mobiles ne sont pas uniformes :
- Factures et reçus transforment explicitement leurs lignes en cartes ;
- commandes coopératives transforment la liste en cartes avec data-label ;
- plusieurs listes Root et back-office reposent encore sur le défilement horizontal générique ;
- certains tableaux de gestion comportent de nombreuses actions par ligne, ce qui rend leur usage tactile dense ;
- les vues PDF ne sont pas des interfaces responsive : leur contrôle porte sur la mise en page imprimée, les coupures et la lisibilité.

Écart Root confirmé : super-admin-root/users/index.blade.php possède huit colonnes, des actions multiples par utilisateur et des confirmations inline ; il ne dispose pas d'une présentation mobile en cartes. Les filtres ne sont pas regroupés dans une grille explicitement dédiée et les textes/confirmations restent codés en français. La table est défilable via le wrapper, mais le confort d'utilisation mobile n'est pas validé.

Écarts PDF confirmés :
- inventory/reports/pdf.blade.php : libellés techniques encore présents (types, statuts, sessions, seuils) et plusieurs dates ne sont pas formatées avec la locale du document ; les trois fallbacks Blade littéraux sont corrigés, mais la localisation métier du PDF reste à faire.
- delivery/missions/pdf.blade.php : libellés fixes en français (mission, livraison effectuée, référence, contenance/valeur) et formatage date à harmoniser avec la locale.
- backoffice/catalogs/pdf.blade.php : correction effectuée depuis cette première observation ; date, libellés FR/EN/AR et direction RTL sont maintenant gérés, avec en-têtes privés/no-store sur les deux endpoints Root et back-office.
- finance/invoices/pdf.blade.php : base de localisation FR/EN/AR et direction RTL déjà présente ; contrôle visuel des tableaux longs, totaux, logo et pagination encore nécessaire.

Statut : audit statique transversal avancé, mais pas terminé ni certifié responsive. Il reste à parcourir les formulaires et listes non couverts, achever la localisation des vues Root/Categories/Cooperatives et des PDF inventaire/livraison, ajouter les tests de rendu/validation/états vides, puis faire une recette navigateur réelle à 320, 360, 375, 390, 430, 768, 1024 et 1440 px pour chaque rôle et chaque langue.

### 8.8 Root — reçus COD localisés et adaptés au mobile

Le tableau des encaissements COD était entièrement en français, ses libellés étaient fixes, et il utilisait uniquement le défilement horizontal générique. Les filtres et l'état vide n'étaient pas localisés.

Correction : ajout des clés root.* FR/EN/AR, remplacement des textes fixes, formatage de la date selon la locale et transformation du tableau en cartes sur les écrans de moins de 680 px. Les filtres utilisent une grille fluide et leurs actions passent en colonne sur mobile. Les données et permissions restent inchangées.

Commits : e5513eababf639eef2d99dd62b7470a84ebaf540 (FR), 13af4874e6646a6c9bbdfa33deb1c5edf569dfb5 (EN), 9cbdf4d133d56f57c8256fde59c859b8a9cb2e4f (AR), 262c348da9b755696757f4cc6c814c64e8f6dae8 (vue).

Test automatisé de rendu multi-locale et test navigateur mobile : à ajouter/exécuter ; aucune validation runtime n'est revendiquée.

### 8.9 Root — liste des utilisateurs : filtres et tableau mobile

La liste Root des utilisateurs présentait huit colonnes et plusieurs formulaires d'action par ligne, avec un simple défilement horizontal. Les filtres n'avaient pas de grille responsive dédiée et les actions pouvaient devenir difficiles à toucher sur téléphone.

Correction : ajout d'une grille fluide pour les filtres, d'une présentation en cartes sous 680 px, de libellés de cellules pour les lecteurs d'écran et de boutons d'action pleine largeur sur petit écran. Le tableau desktop conserve ses colonnes. Le contenu de la page reste à localiser dans une passe distincte ; cette correction porte sur la structure responsive.

Commits : 6c495b36d8e69c3792d88f2fe4bf45c0cdbaf2b2 (vue), 3beb4353abe0eeea20dfe18790f15cc4fe72516b (assertions de rendu).

Test à exécuter : php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php.

### 8.10 Root et transporteur — tableaux de missions en cartes sur mobile

Le suivi global Root des missions de livraison affichait onze colonnes dans un tableau défilant. La liste transporteur affichait sept colonnes et dépendait également du défilement horizontal générique. Les deux vues sont maintenant structurées pour devenir des cartes sous 680 px, avec data-label localisés pour identifier chaque valeur ; les filtres Root restent dans la grille responsive partagée, et les actions de confirmation Root occupent la largeur disponible sur mobile.

Commits : d7084851217e49c5169a2ab15b163c958527c32b (Root), 90b695b67f53bf8da7c214557dba515d6567529a (transporteur).

Tests de rendu responsive dédiés et recette navigateur : restant à faire. La conversion CSS ne remplace pas une vérification réelle des détails déroulants, du formulaire de confirmation COD et de la navigation au clavier.

### 8.11 Root — formulaire de confirmation de livraison : erreurs de validation visibles

Le formulaire Root de confirmation de livraison COD exige un montant encaissé et un motif, mais ne rendait pas les erreurs Laravel à proximité des champs et ne conservait pas les anciennes valeurs après validation. Correction : affichage des erreurs avec role=alert et aria-describedby propre à chaque mission, conservation de old() pour le montant et le motif. Le tableau responsive conserve les libellés par cellule.

Le test DeliveryRootCodEventTest couvre maintenant le rendu du tableau et vérifie qu'un motif vide déclenche l'erreur de validation avant l'exécution du service de livraison.

Commits : 38aec773ec30b048f2e64818c6a0dd3b728558eb (vue), 4fc6d7de880585446f290420d2865e2de19858f4 (test).

Test à exécuter : php artisan test tests/Feature/Domains/Delivery/DeliveryRootCodEventTest.php.

### 8.12 PDF livraison et inventaire — localisation complémentaire

Le bon de livraison utilisait déjà un dictionnaire delivery.pdf.* pour l'essentiel du document, mais conservait le bandeau LOGISTIQUE, le libellé Client et des dates non localisées. Correction : ajout des clés FR/EN/AR pour ces deux libellés, direction RTL explicite pour l'arabe et dates formatées selon la locale du document.

Le rapport PDF d'inventaire avait des valeurs de statut et de remplacement françaises fournies par InventoryReportService, en plus de quelques en-têtes codés en dur et de dates non localisées. Correction : clés FR/EN/AR pour les statuts de stock, les types produit/variante et les libellés de remplacement ; traduction des statuts de session de comptage ; libellés Session/Stock/Seuil et dates localisés dans la vue.

Commits livraison : 7bffa11775f9066bcc8de9d234643a3c3b35ea03 (FR), a7bbe83d8d883b483a9903ef9f4de7807fa9b3f1 (EN), 134841ce57a3bdd3a5dd7831c2272bbb12363bb0 (AR), 039ad46797b84f16cdab85fe59804099aae01fc4 (vue).

Commits inventaire : 3323fba4e5a4a12e418210f654c752b5ce1a50f0 (FR), 424c779369ed55d23605c597a11396ae7e742471 (EN), cf8bdea00f919478d96c48fcdc4d6609751a7f29 (AR), dec2e7f449fa63883adf93401ac905330650ff3a (service), dc3b03caa88afadb6ae70e506d09b83d58676b31 (fallbacks), a478720f16f898116609eb571856aa1de46e1630 (vue).

Restant : certains codes de mouvement, d'alerte et de quarantaine proviennent encore de valeurs métier non traduites ; contrôle visuel des PDF A4 paysage, longues tables, coupures, pied de page, signature et rendu RTL à effectuer. Les PDF catalogue et facture gardent leur base de traduction, mais nécessitent encore une recette visuelle multi-page.

Complément PDF inventaire : les types de mouvements sont désormais traduits à partir de la liste de valeurs de InventoryMovementType dans les dictionnaires FR/EN/AR ; le rapport n'affiche plus directement les identifiants techniques des mouvements.

Commits : cdc2c47bb1d6028237ab6c76b0b5beccaac8c86f (FR), 6a1146d94e7f4b54ff34d71fe7d82cad49228741 (EN), 087da8cdf0349d95b6728e05bd52dea9ed7f017f (AR), a169ccf2192d5fcded97000db64cb346c2aca9d6 (vue).

### 8.13 Typographie et zones tactiles — ajustement mobile partagé

Le système responsive partagé définissait déjà une base de texte de tableau à 13 px et des boutons compacts de tableau à 40 px sur mobile, malgré une cible tactile générale de 44 px. Ajustement : texte de tableau à 14 px sous 680 px et boutons compacts à 44 px avec taille de texte 14 px. Les contrôles de saisie restent à 16 px sur mobile pour éviter le zoom automatique des navigateurs mobiles ; les titres et espacements de cartes restent fluides via clamp().

Commit : bd029d8dfd67a3c595e1be2085af8a57ae825199.


## 5. Mise à jour de l'audit des pages — reprise au HEAD du 9 décembre 2026

### Inventaire vérifié
- Branche : `feature/Marketplace`.
- HEAD de départ de cette reprise : `8d3b0cc830aa3c80518ad011df1e5ab883665f37`.
- Vues Blade présentes dans l'arbre Git : **128** (le relevé initial de 125 est dépassé).
- Fichiers de routes : `routes/web.php`, `routes/api.php`, `routes/console.php`.
- Les 128 vues incluent les pages interactives, layouts, composants, emails et rendus PDF ; elles ne correspondent donc pas à 128 écrans accessibles directement.
- La relecture des vues Identity confirme que les libellés statiques du profil et de l'adresse utilisent déjà `identity.*`. L'affirmation historique de la section 4.16 selon laquelle ces vues garderaient des textes français en dur est trop générale et doit être lue avec cette rectification.

### Défaut corrigé dans cette reprise — noms des régions marocaines
Les écrans `identity/profile/address.blade.php` et `identity/profile/edit.blade.php` présentaient les valeurs brutes de `MoroccanRegion::values()`. La validation et la persistance doivent conserver les libellés canoniques français, mais leur affichage ne doit pas imposer le français aux comptes EN/AR.

Correction :
- ajout de `identity.region_names` dans les dictionnaires FR/EN/AR ;
- traduction des douze noms de régions à l'affichage dans les deux formulaires d'adresse ;
- conservation inchangée des valeurs d'option HTML, de la validation `MoroccanRegion::values()` et des données stockées ;
- ajout d'un test Feature qui contrôle les libellés anglais et arabes et l'absence de fuite des libellés d'une autre langue.

Fichiers :
- `lang/fr/identity.php`, `lang/en/identity.php`, `lang/ar/identity.php`
- `resources/views/identity/profile/address.blade.php`
- `resources/views/identity/profile/edit.blade.php`
- `tests/Feature/Domains/Identity/Users/PersonalAddressControllerTest.php`

Commits de cette correction :
- `4b58ec1` — dictionnaire FR ;
- `db48527` — dictionnaire EN ;
- `4cf1874` — dictionnaire AR ;
- `62d8bd1` — formulaire d'adresse ;
- `4082da3` — formulaire profil ;
- `d154b98` — test Feature ; `9ac3716` et `b1fa35d` — conservation des valeurs canoniques dans les attributs HTML des options ; `58c7c07` et `ee43f76` — assertions sur la valeur canonique soumise et sur le libellé visible localisé.

Test à exécuter dans Laragon :
```bash
php artisan test tests/Feature/Domains/Identity/Users/PersonalAddressControllerTest.php
```

### État de cette reprise
Cette correction est poussée sur `feature/Marketplace`. Elle ne clôt pas l'audit global : les tests ne sont pas exécutés dans l'environnement Laragon depuis cette session et la recette navigateur n'a pas été réalisée. Les contrôles restants doivent être clôturés par lots avec une preuve route + contrôleur + Policy/service + vue + test, en particulier les écrans Root incidents médias (lien actuel vers endpoints JSON), les écrans profil/sécurité selon rôle, les flux de documents Finance, les pages de comptage Inventory et les formulaires multi-coopératives.


## 6. Régression de traduction des catégories — Root et coopératives

### Diagnostic du défaut `Honey`
- La vue partagée `super-admin-root/cooperatives/products/_form.blade.php` affichait déjà `$category->localized_name` : le rendu produit n'était pas codé en dur en français.
- Le trait `HasLocalizedContent` donne priorité à la préférence `locale` du compte authentifié, puis à la locale de route, puis à la locale applicative.
- Le test Root créait un utilisateur avec la locale par défaut (fr), puis appelait `app()->setLocale('en')`. La préférence enregistrée du Root reprenait la priorité pendant la requête ; le libellé attendu `Honey` ne pouvait donc pas apparaître.
- Il s'agissait d'un décalage entre le contexte de test et la règle réelle de préférence linguistique du compte, pas d'un défaut du contrôleur de création du produit.

### Corrections et contrôles ajoutés
1. Le test Root définit maintenant explicitement le compte en anglais avant la requête.
2. Le test du formulaire produit coopératif utilise lui aussi la préférence linguistique du compte plutôt qu'un changement isolé de `app()->setLocale()`.
3. Un test Root couvre le rendu des catégories en arabe dans les formulaires de création **et** de modification de produit.
4. Les formulaires de catégorie Root coopérative et cooperative_admin affichaient encore les catégories parentes via `$parent->name`. Ils utilisent désormais `$parent->localized_name`.
5. Tests ajoutés pour les noms des catégories parentes dans les formulaires Root coopérative et cooperative_admin.

Fichiers modifiés :
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`
- `tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php`
- `resources/views/super-admin-root/cooperatives/categories/_form.blade.php`
- `resources/views/backoffice/categories/_form.blade.php`
- `tests/Feature/Domains/Categories/Http/Controllers/RootCooperativeCategoryControllerTest.php`
- `tests/Feature/Domains/Categories/Http/Controllers/CategoryControllerTest.php`

Tests ciblés à exécuter dans Laragon :
```bash
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Categories/Http/Controllers/RootCooperativeCategoryControllerTest.php
php artisan test tests/Feature/Domains/Categories/Http/Controllers/CategoryControllerTest.php
```

Le rendu des listes de catégories, des listes de produits et des pages boutique utilise déjà `localized_name` / `localized_description` dans les vues auditées. Les champs d'édition du nom et de la description source restent volontairement liés au contenu source ; les traductions éditables sont gérées séparément lorsque le formulaire les expose.


## 7. Régression des formulaires de variantes et prérequis de catégorie — 2026-12-09

### Diagnostic

- Le formulaire Root `resources/views/super-admin-root/cooperatives/products/variants/_form.blade.php` et le formulaire coopérative `resources/views/backoffice/products/variants/_form.blade.php` utilisent tous deux la traduction `catalogue.variant_unit_change`. Cette aide indique que l'unité et la valeur de référence sont verrouillées après initialisation du stock, conformément à `ProductVariantService::update()` et au garde de stock partagé. Le test Root attendait un ancien texte contradictoire (« Vous pouvez modifier… ») : l'attente a été remplacée par la traduction canonique.
- La création de produit exige `category_ids` dans les deux contrôleurs de création (Root et Backoffice). Le test Root des traductions arabe/anglais omettait cette catégorie : la validation redirigeait sans créer le produit, puis `firstOrFail()` levait `ModelNotFoundException`. Le test crée maintenant une catégorie locale active et l'envoie dans la requête.

### Périmètre vérifié

- Formulaires de variantes Root et coopérative : même clé de traduction pour l'avertissement de verrouillage.
- Contrôleurs Root et coopérative : règles de validation de catégorie obligatoires cohérentes.
- Service partagé `ProductVariantService` : refuse le changement d'unité et de valeur de référence lorsqu'un enregistrement de stock existe ; les quantités restent en pièces.

### Fichiers modifiés

- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Products/ProductVariantManagementTest.php
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
```

Les tests n'ont pas été exécutés dans l'environnement GitHub de cette intervention ; leur résultat doit être confirmé dans Laragon.


## 8. Produit parent avec variantes supprimées — 2026-12-09

### Diagnostic

Le test `ProductVariantManagementTest::test_variant_parent_remains_editable_when_all_variants_are_soft_deleted` construisait un produit parent sans catégorie. Or `ProductService::update()` impose qu'un produit actif conserve au moins une catégorie active, même si la modification ne porte que sur son nom. La redirection de validation faisait échouer l'assertion de destination. Le garde métier est intentionnel : il ne faut pas le retirer pour faire passer le test.

### Correction et couverture des rôles

- Le test Backoffice attache désormais une catégorie locale active au produit parent avant de supprimer sa variante.
- Un test équivalent Root a été ajouté : création d'un produit avec variantes, attachement à une catégorie active, suppression logique de la variante, puis modification du parent via la route Root.
- Les deux contrôleurs (Backoffice coopérative et Root) délèguent la mise à jour au même `ProductService`. Aucun changement de règle métier ou de contrôleur n'est requis.

### Fichiers modifiés

- `tests/Feature/Domains/Products/ProductVariantManagementTest.php`
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Products/ProductVariantManagementTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
```

Tests non exécutés dans l'environnement GitHub de cette intervention ; confirmer le résultat dans Laragon.


## 9. Titre de modification des utilisateurs — 2026-12-09

### Diagnostic

Le test Root attendait « Modifier un utilisateur », alors que la clé commune `user_management.edit_title` affichait « Modifier la fiche utilisateur ». Les deux vues d'édition (Root et Backoffice coopérative) consomment cette même clé ; la divergence provenait donc du libellé partagé, pas du contrôleur, de la route ou des permissions.

### Correction et couverture

- Harmonisation du titre FR sur « Modifier un utilisateur ».
- Traductions correspondantes EN (« Edit a user ») et AR (« تعديل مستخدم »).
- Le test Root vérifie le titre demandé ; le test Backoffice vérifie également ce même titre pour éviter une régression entre les deux périmètres.
- Le bouton « Modifier la fiche » de la fiche utilisateur reste distinct et inchangé : il utilise la clé `user_management.edit_profile`.

### Fichiers modifiés

- `lang/fr/user_management.php`
- `lang/en/user_management.php`
- `lang/ar/user_management.php`
- `tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
```

Tests non exécutés dans Laragon depuis cette intervention ; confirmer leur résultat localement.


## 11. Profil interne — libellé de l'adresse personnelle — 2026-12-09

### Diagnostic depuis la source

Le test `UserProfileControllerTest::test_cooperative_admin_and_user_can_view_their_own_profile_and_address_form` attend le libellé de section « Adresse personnelle ». La vue commune `resources/views/identity/profile/edit.blade.php` réutilisait `identity.personal_address`, dont le libellé canonique est « Mon adresse personnelle » car il sert aussi de titre à l'écran autonome `identity/profile/address.blade.php`. Modifier cette clé globale aurait donc cassé le titre de la page autonome et son test `PersonalAddressControllerTest`.

### Correction

- La section d'adresse du profil utilise maintenant une clé dédiée `identity.personal_address_section`.
- Le titre de l'écran autonome conserve `identity.personal_address` (« Mon adresse personnelle »).
- Les dictionnaires FR/EN/AR définissent la nouvelle clé ; aucune règle d'adresse, route, validation ou permission n'a été modifiée.
- Le bouton reste traduit via `identity.save_address` (« Enregistrer mon adresse »).

### Fichiers modifiés

- `resources/views/identity/profile/edit.blade.php`
- `lang/fr/identity.php`
- `lang/en/identity.php`
- `lang/ar/identity.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Identity/Users/UserProfileControllerTest.php
php artisan test tests/Feature/Domains/Identity/Users/PersonalAddressControllerTest.php
```

Tests non exécutés dans l'environnement Laragon depuis cette intervention ; confirmer localement.


## 10. Liste des utilisateurs Root — assertions de traduction — 2026-12-09

### Diagnostic depuis la source

Les quatre échecs ne venaient pas d'une omission des données dans le contrôleur Root. La méthode `SuperAdminRoot\\Http\\Controllers\\UserManagementController::index()` applique explicitement une requête sans exclusion de rôle : elle inclut les comptes clients, les comptes Root, les rôles inactifs et les statuts non actifs. La vue `super-admin-root.users.index` affiche les libellés à partir des clés de traduction.

Le fichier `phpunit.xml` force `APP_LOCALE=fr`. Les assertions testaient pourtant des valeurs qui ne correspondent pas à cette locale :
- `Actions` au lieu de la valeur traduite de `user_management.action` (`Action`) dans l'attribut responsive `data-label` ;
- `Suspended` au lieu de `identity.statuses.suspended` (`Suspendu`) ;
- `Super Admin Root` au lieu de `identity.roles.super_admin_root` (`Super administrateur Root`) ;
- `Activer + valider email` au lieu de `user_management.root_activate_verify` (`Activer + valider l’e-mail`).

### Correction et contrôle des écrans

- Les assertions Root utilisent maintenant les clés de traduction, y compris le rôle Client, afin de rester correctes quelle que soit la langue de test.
- La vue Root conserve ses libellés localisés pour le tableau et les attributs `data-label`.
- La vue Backoffice coopérative utilise également les mêmes clés pour les rôles, statuts et intitulés de colonnes ; elle n'a pas besoin d'une modification de contrôleur ou de règle métier.
- Les droits de gestion des comptes Root restent distincts de leur visibilité dans la liste.

### Fichiers modifiés

- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
```

Tests non exécutés dans Laragon depuis cette intervention ; confirmer les résultats dans l'environnement local.


## 12. Inventory — routes des signalements de sécurité — 2026-12-09

### Diagnostic depuis la source

L'écran de création est déclaré sous `/cooperatives/{cooperativeId}/inventory/security-reports/create`, tandis que le contrôleur reçoit l'identifiant ULID sous forme de chaîne et vérifie ensuite le périmètre. Les routes de création et de détail utilisaient une expression régulière ULID personnalisée. Cette validation manuelle était redondante et pouvait diverger du format reconnu par Laravel.

### Correction

- Remplacement des contraintes régulières manuelles par `whereUlid('cooperativeId')` et `whereUlid('reportId')`, le validateur de route Laravel canonique.
- Conservation du middleware d'authentification, de session active et de rôles autorisés.
- Conservation du contrôle de permission `inventory.security_reports.create` et du contrôle de périmètre dans le contrôleur.
- Ajout d'une assertion sur le format de l'identifiant dans le test de création Root.
- Les vues liste, création et détail utilisent les noms de routes cohérents ; aucune modification de leur action ou de leurs règles métier n'est nécessaire.

### Fichiers modifiés

- `routes/web.php`
- `tests/Feature/Domains/Inventory/InventorySecurityReportScreensTest.php`

### Vérification locale demandée

```bash
php artisan route:clear
php artisan route:list --name=inventory.security-reports
php artisan test tests/Feature/Domains/Inventory/InventorySecurityReportScreensTest.php
php artisan test tests/Feature/Domains/Inventory/InventorySecurityReportServiceTest.php
```

Tests non exécutés dans Laragon depuis cette intervention. Si le 404 persiste, relever l'URL générée et l'exception Laravel complète : le contrôleur renvoie aussi 404 si la coopérative n'est pas trouvée, ce que seul le test exécuté permettra de départager avec certitude.


## 13. Inventory — libellés de l'espace de stock — 2026-12-09

### Diagnostic depuis la source

Le template `resources/views/backoffice/inventory/index.blade.php` appelle `operations.initialize_stock` pour le raccourci, le titre du formulaire et son bouton, mais cette clé était absente des trois fichiers de langue. Laravel affichait donc la clé brute au lieu de « Initialiser un stock », ce qui rendait l'action illisible et faisait échouer l'assertion Feature Root.

Le libellé partagé `operations.product_variant` était défini en français comme « Produit / variante », alors que le tableau et les formulaires doivent présenter explicitement les deux types de stockables sous le libellé attendu « Produit ou variante ».

### Correction

- Ajout de `operations.initialize_stock` en français, anglais et arabe.
- Harmonisation de `operations.product_variant` en français (« Produit ou variante »), anglais (« Product or variant ») et arabe (« المنتج أو المتغير »).
- Conservation du contrôle `canInitializeStock`, des permissions `inventory.stock.initialize`, des scopes Root/Super Admin/coopérative et des règles métier de sélection.
- Les assertions existantes de `InventoryWorkspaceTest` couvrent les deux libellés corrigés ; aucun affaiblissement des tests ni de l'autorisation n'est requis.

### Fichiers modifiés

- `lang/fr/operations.php`
- `lang/en/operations.php`
- `lang/ar/operations.php`

### Vérification locale demandée

```bash
php artisan test tests/Feature/Domains/Inventory/InventoryWorkspaceTest.php
php artisan test tests/Feature/Domains/Inventory
```

Tests non exécutés dans Laragon depuis cette intervention ; confirmer les résultats dans l'environnement local.


## 14. Notifications — intitulé partagé du centre et de la cloche — 2026-12-09

### Diagnostic et correction

Le test `InternalNotificationCenterTest` attendait « Notifications du compte », tandis que la clé partagée `notifications.page_title` affichait « Mes notifications ». Cette même clé est utilisée par la page du centre et les attributs accessibles de la cloche. Les layouts Root, admin, user, customer et carrier incluent `notifications._bell`; le changement centralisé couvre donc ces interfaces sans divergences par rôle.

Traductions harmonisées :
- FR : « Notifications du compte » ;
- EN : « Account notifications » ;
- AR : « إشعارات الحساب ».

Un test de régression vérifie la présence du libellé dans le centre et la cloche dans les trois langues. Aucune permission, route, isolation de données ou règle métier n'a été modifiée.

### Vérification locale

```bash
php artisan test tests/Feature/Domains/Notifications/InternalNotificationCenterTest.php
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
```

Tests non exécutés dans Laragon depuis cette intervention.


## 15. Products / Inventory — cohérence du changement d'unité — 9 décembre 2026

### Défauts confirmés

- `ProductService::update()` impose une catégorie active pour toute modification d'un produit actif. Les tests d'unité/référence qui omettaient cette association échouaient avant d'atteindre le contrôle `reference_value`.
- `ProductVariantService::update()` contenait un garde supplémentaire interdisant `unit_id` après initialisation du stock, contrairement au contrat Products documenté et au ledger Inventory en pièces. Le test de changement d'unité de variante échouait donc sur une règle incohérente.

### Correction transversale

- `ProductVariantService` autorise maintenant le changement d'unité commerciale de la variante, sans convertir le stock : `quantity_on_hand`, réservations et mouvements restent des quantités entières de pièces (`unit_code = u`).
- Le garde sur `reference_value` reste strict : la valeur de référence ne peut pas changer après initialisation du stock.
- Les fixtures des tests de mise à jour des produits simples associent désormais une catégorie active au produit, conformément au prérequis de publication existant.
- Root, super_admin et cooperative_admin utilisent les mêmes services ; cette correction s'applique à leurs formulaires sans changer leurs permissions ni leurs scopes.

### Tests à exécuter

```bash
php artisan test tests/Feature/Domains/Products/ProductInventoryUnitGuardTest.php
php artisan test tests/Feature/Domains/Products/ProductVariantManagementTest.php
php artisan test tests/Feature/Domains/Products/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
```


## 14. Vitrine publique dédiée par coopérative — 2026-12-09

- Added a localized public storefront page for each active, marketplace-published cooperative.
- The Products section is scoped to the current cooperative and reuses existing product detail pages, cards, cart and checkout flows.
- The Categories section only lists active global/cooperative categories containing visible products from that cooperative; category navigation remains scoped to that cooperative.
- The About section displays the localized cooperative introduction, phone, primary address and a Google Maps link using coordinates when available.
- The hero uses the cooperative gallery's first `cooperative_photo`, with the cooperative logo as fallback.
- Added FR/AR/EN translations, RTL-compatible responsive presentation, and public introduction fields in Root and cooperative back-office forms.
- Cooperative publication and product orderability rules are enforced server-side; inactive/unpublished cooperatives return 404 and cross-cooperative products are excluded.
- Added feature tests in `ProductStorefrontTest` for product isolation, category isolation/filtering and about/contact/map content.
- See `docs/domains/cooperatives/COOPERATIVE_PUBLIC_STOREFRONT_V1.md` for routes, rules and verification commands.


## 15. Raccourcis de gestion de la vitrine par rôle — 2026-12-09

- `cooperative_admin`: raccourci du tableau de bord vers le formulaire de sa propre coopérative, sans étape de sélection.
- `super_admin`: raccourci vers la liste de ses coopératives affectées ; chaque ligne propose une action directe vers le formulaire de la vitrine.
- `super_admin_root`: raccourci vers le répertoire global des coopératives ; chaque ligne propose une action directe vers le formulaire de la vitrine.
- Les libellés sont localisés FR/AR/EN et les autorisations existantes restent appliquées par les policies/services.
- Test de présence des raccourcis ajouté à `BackOfficeDashboardControllerTest`.
- Détails : `docs/domains/cooperatives/COOPERATIVE_PUBLIC_STOREFRONT_V1.md`.


## 16. Test des raccourcis de vitrine — alignement sur les traductions — 2026-12-09

Le libellé « Gérer une vitrine coopérative » est réservé au raccourci du super_admin, qui choisit ensuite une coopérative affectée. Le cooperative_admin dispose d'une clé distincte (`dashboard.manage_own_storefront`) affichant « Gérer la vitrine de la coopérative », car son raccourci ouvre directement la fiche de sa propre coopérative. Cette séparation évite qu'une correction de libellé pour un rôle modifie involontairement l'interface d'un autre rôle.

Les parcours, le périmètre des coopératives affectées et les policies restent inchangés.

Test ciblé :

```bash
php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php
```

Test non exécuté dans Laragon depuis cette intervention ; confirmer le résultat localement.


## 17. Accès direct à la vitrine publique par rôle

- `super_admin_root` : l'index Root des coopératives affiche **Voir la vitrine** pour chaque coopérative active et publiée.
- `super_admin` : l'index des coopératives affectées affiche le même accès uniquement dans son périmètre.
- `cooperative_admin` : le tableau des coopératives accessibles sur son tableau de bord affiche l'accès à la vitrine de sa coopérative. L'index commun reprend également le bouton.
- Le lien réutilise `storefront.cooperatives.show` et la langue active. Les coopératives inactives ou non publiées affichent « Vitrine non publiée » plutôt qu'un lien menant à une page publique indisponible.
- Aucun droit de publication, de modification ou d'accès à une autre coopérative n'est ajouté.


## 18. Réconciliation de l'audit avec le code courant — 9 décembre 2026

### Inventaire vérifié sur `feature/Marketplace`

- 130 vues Blade sous `resources/views`.
- 3 fichiers de routes (`web.php`, `api.php`, `console.php`).
- 63 contrôleurs HTTP.
- 247 fichiers de tests : 100 Feature, 144 Framework et 3 Unit.
- Les espaces présents dans l'arborescence sont : Auth, Back-office, Root, Super Admin, Cooperative Admin, User, Customer, Delivery Carrier, Storefront public, Finance, Orders, Inventory, Identity/Security et Notifications.

Cet inventaire décrit les fichiers actuels du dépôt, pas 130 écrans tous certifiés. Les vues PDF, e-mail, composants et layouts sont comptés dans les 130 fichiers, mais ne sont pas des écrans de navigation autonomes.

### Contrôle croisé des shells et des frontières de routes

| Espace | Shell / routes | Frontière à préserver |
|---|---|---|
| Root | `layouts.root`, groupe `root.backoffice.*` réservé à `super_admin_root` | Accès global ; mutations administratives Root et décisions de cycle de vie avec motif |
| Super Admin | `layouts.admin`, groupe `backoffice.*` réservé à `super_admin,cooperative_admin`, contrôles Policy/service | Coopératives affectées uniquement |
| Cooperative Admin | `layouts.admin`, mêmes routes partagées mais scope Policy/service propre | Sa coopérative ; consultation des utilisateurs `user` internes ; aucune création/invitation |
| User | `layouts.user`, routes de préparation et d'inventaire | Sa coopérative ; préparation uniquement, pas de décision de confirmation/refus |
| Customer | `layouts.customer`, routes `customer.*` et checkout sous middleware Customer | Ses données et achats uniquement ; panier/checkout réservés à Customer |
| Delivery Carrier | `layouts.carrier`, routes `delivery.*` | Missions attribuées au transporteur connecté ; séquence picking puis delivered ; COD exact |

Les routes de commandes restent séparées par rôle : décisions cooperative_admin, décisions déléguées super_admin, préparation user/super_admin/cooperative_admin et décisions Root ont des endpoints distincts. La visibilité Blade n'est jamais considérée comme une autorisation serveur.

### Réconciliation d'un constat de localisation devenu obsolète

Le constat de la section 4.16 signalait des textes français en dur dans les formulaires de profil et d'adresse. Le contrôle du code courant montre que `identity/profile/edit.blade.php` et `identity/profile/address.blade.php` utilisent maintenant les clés `identity.*`, notamment pour les titres, champs, régions, pays et actions. Les trois dictionnaires `lang/fr/identity.php`, `lang/en/identity.php` et `lang/ar/identity.php` contiennent les clés correspondantes.

**Statut actualisé :** la lacune de traduction signalée dans cette ancienne section n'est plus confirmée sur ces deux vues. Il reste à vérifier en recette le rendu RTL réel, les messages de validation provenant des Requests et les formats région/date dans les trois langues. Ne pas réintroduire une correction de traduction en dur sur ces vues.

### Lacunes fonctionnelles visibles à arbitrer — non assimilées à des bugs

- Root dispose d'une adresse personnelle et d'une sécurité centrale, mais aucun formulaire autonome de profil personnel/photo n'a été identifié dans son espace.
- Le transporteur dispose des missions, notifications et changement de mot de passe ; aucun écran autonome de profil, liste de sessions ou gestion des appareils n'est exposé dans son shell actuel.
- Customer dispose de la gestion des appareils et de l'extension de session, mais pas du même écran de liste/révocation de sessions que les rôles back-office.
- Les KPI des dashboards ne constituent pas un module autonome de statistiques historiques ou d'exports.

Ces écarts doivent être validés comme décisions de périmètre V1 avant toute création de route ou de menu.

### État réel de la passe

- Inventaire des vues, shells et groupes de routes : contrôlé statiquement.
- Matrice des rôles et frontières : rapprochée des middlewares, routes et règles documentées.
- Domaines métiers : les sections précédentes de ce rapport recensent les lots contrôlés et les corrections déjà apportées.
- **Non certifié :** rendu navigateur réel, parcours complets sur données réelles, clavier/focus/lecteur d'écran, responsive sur appareils physiques et exécution locale de la suite Laravel. Ces vérifications nécessitent l'environnement Laragon du projet.

### Prochaine séquence d'audit

1. Root : parcourir chaque liste, fiche, formulaire et action globale, puis vérifier les URL directes et les motifs de décision.
2. Super Admin : rejouer les mêmes écrans avec deux coopératives affectées et une non affectée ; vérifier chaque détail, filtre, PDF et mutation.
3. Cooperative Admin : vérifier le cloisonnement strict, l'annuaire des seuls utilisateurs `user`, les formulaires de vitrine et les décisions de commandes.
4. User : vérifier les commandes préparables, stock, comptages et signalements personnels ; tenter les routes manager directement.
5. Customer : dérouler boutique, variante, panier multi-coopératives, checkout, annulation, documents, profil et adresses.
6. Delivery Carrier : vérifier l'isolation des missions, picking, confirmation COD, rejeu idempotent et PDF.
7. Pour chaque lot : consigner défaut, cause racine, fichiers corrigés, test de régression et commande de vérification ; ne clôturer qu'après résultat local.


## 19. Audit Root — navigation vers les catalogues par coopérative — 9 décembre 2026

### Écran contrôlé

`super-admin-root/cooperatives/index.blade.php`, accessible depuis l'entrée « Catalogues et produits » du menu Root.

### Cause racine

Le menu Root pointait vers la liste globale des coopératives. Ce choix correspond à la structure des routes : les catalogues sont imbriqués sous `root.backoffice.cooperatives.catalogs.*` et nécessitent obligatoirement l'identifiant de la coopérative. Cependant, la liste Root ne proposait pas d'action directe « Catalogues » par ligne. L'utilisateur arrivait donc à l'index des coopératives sans chemin évident vers le catalogue, alors que la fiche détaillée de la coopérative exposait déjà ce lien.

### Correction appliquée

- Ajout d'un lien « Catalogues » par coopérative dans la liste Root.
- Le lien est affiché uniquement si la policy `CatalogPolicy::viewAny` autorise `catalogs.view` ; le contrôleur continue ensuite de vérifier le rôle Root, la permission et l'accès à la coopérative.
- Aucun accès global non-scopé n'est créé ; chaque destination contient l'ULID de la coopérative sélectionnée.
- Ajout d'un test couvrant l'affichage du lien avec permission et son absence sans permission.

### Fichiers modifiés

- `resources/views/super-admin-root/cooperatives/index.blade.php`
- `tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php`

### Vérification locale

```bash
php artisan test tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php
php artisan test tests/Feature/Domains/Catalog/Http/Controllers/RootCatalogControllerTest.php
```

Tests non exécutés depuis cette intervention : ils doivent être lancés dans Laragon. Le contrôle statique confirme que la liste, la fiche, les routes imbriquées, les contrôleurs Root et la policy utilisent le même périmètre coopérative.


## 20. Audit Root — actions visibles sans permission — 9 décembre 2026

### Défauts confirmés

Deux vues affichaient des actions de mutation même lorsque le compte Root ne disposait que du droit de consultation :

- `super-admin-root/categories/index.blade.php` affichait systématiquement « Créer », « Modifier » et « Supprimer ». Pourtant `GlobalCategoryController` protège séparément les routes avec `categories.create`, `categories.update` et `categories.delete`.
- `super-admin-root/users/index.blade.php` affichait systématiquement « Créer un utilisateur », alors que `UserManagementController::create()` vérifie `users.create`.

La protection serveur empêchait déjà une mutation non autorisée : il s'agissait d'une incohérence d'interface, pas d'un contournement d'autorisation.

### Correction

- Les actions de catégories globales sont maintenant enveloppées dans `@can('create')`, `@can('update')` et `@can('delete')` avec les mêmes sujets que les contrôleurs.
- Le raccourci de création utilisateur Root est maintenant affiché uniquement si `UserPolicy::create` l'autorise.
- Ajout de tests de non-affichage pour un Root en lecture seule.
- Les contrôleurs, policies et permissions effectives restent inchangés.

### Fichiers modifiés

- `resources/views/super-admin-root/categories/index.blade.php`
- `resources/views/super-admin-root/users/index.blade.php`
- `tests/Feature/Domains/Categories/Http/Controllers/RootCooperativeCategoryControllerTest.php`
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php`

### Vérification locale

```bash
php artisan test tests/Feature/Domains/Categories/Http/Controllers/RootCooperativeCategoryControllerTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php
```

Tests non exécutés depuis cette intervention ; vérifier dans Laragon.

## 21. Contrat des valeurs de référence et des quantités panier — 9 décembre 2026

### Règle métier confirmée

Pour toutes les unités V1 (`kg`, `g`, `l`, `ml`, `u`), la valeur de référence est un entier strictement positif. La quantité panier est également un nombre entier strictement positif, borné par la règle V1 de 1 à 100 pièces.

### Résultat du contrôle de source

Le contrôle croisé a confirmé que les contraintes étaient déjà présentes dans les sources :
- Formulaire Root produit simple : `min="1"`, `max="999999999"`, `step="1"`.
- Formulaire Root création initiale des variantes : mêmes contraintes.
- Formulaire Root édition d'une variante : mêmes contraintes.
- Formulaires back-office partagés produit et variante : mêmes contraintes.
- Panier dynamique : champ numérique `min="1"`, `max="100"`, `step="1"` ; boutons +/− bornés entre 1 et 100.
- API panier : règles `integer|min:1|max:100` pour ajout et modification.
- Checkout direct : règle serveur `integer|min:1|max:100`.
- Création Root produit simple et variantes : validation entière et positive, puis normalisation métier via `ProductReferenceValue`.
- `ProductReferenceValue` rejette les décimales pour les cinq unités V1 et stocke une représentation décimale à trois zéros uniquement pour compatibilité de schéma.

Aucun changement de règle métier n'était nécessaire : les attributs et validations étaient déjà conformes. Le risque constaté était l'absence d'assertions Feature ciblant précisément les attributs HTML des formulaires Root et du champ généré par JavaScript dans le panier.

### Renforcement de la non-régression

Tests ajoutés :
- Le formulaire Root du produit simple et le formulaire Root d'édition de variante doivent rendre `min=1`, `max=999999999`, `step=1`.
- La création Root d'un produit avec variante rejette une référence fractionnaire.
- La page panier doit rendre le champ quantité avec `min=1`, `max=100`, `step=1`.
- Les tests unitaires existants couvrent les cinq unités : acceptation des entiers positifs, rejet des fractions, des valeurs nulles/négatives et des unités inconnues.

Fichiers de tests :
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`
- `tests/Feature/Domains/Sales/StorefrontCartPageTest.php`
- `tests/Unit/Domains/Products/ProductReferenceValueTest.php` (couverture existante conservée)

### Vérifications Laragon

```bash
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php artisan test tests/Feature/Domains/Sales/StorefrontCartPageTest.php
php artisan test tests/Feature/Domains/Sales/Services/SalesCartServiceTest.php
php artisan test tests/Unit/Domains/Products/ProductReferenceValueTest.php
```

Ces commandes n'ont pas été exécutées dans l'environnement Laragon pendant l'audit GitHub.


## 22. Ré-audit Root — liens d'action conditionnés par les permissions — 9 décembre 2026

### Défauts confirmés à partir des contrôleurs

Deux fiches Root exposaient des liens vers des écrans dont les contrôleurs vérifient une permission dédiée :

1. `super-admin-root/cooperatives/show.blade.php` affichait sans condition les accès Catégories, Catalogues et Produits. Les contrôleurs correspondants exigent respectivement `categories.view`, `catalogs.view` et `products.view` via leurs Policies/Gates. Un Root ayant seulement `cooperatives.view` voyait donc des liens conduisant à une réponse 403.
2. `super-admin-root/users/show.blade.php` affichait le lien « Modifier le profil » pour les comptes gérés, sans vérifier `UserPolicy::update`, alors que `UserManagementController::edit` et `update` autorisent l'accès via `Gate::authorize('update', $user)`.

### Corrections appliquées

- Les liens Catégories, Catalogues et Produits sont maintenant affichés uniquement si le `viewAny` de la ressource correspondante est autorisé.
- Le lien de modification d'un utilisateur est maintenant conditionné par `@can('update', $user)`. Les exclusions métier existantes pour les comptes Root et Customer sont conservées.
- Les contrôles d'autorisation côté serveur n'ont pas été modifiés ni affaiblis.

### Tests de régression ajoutés

- `CooperativeControllerTest` : un Root avec uniquement `cooperatives.view` consulte la fiche mais ne voit aucun lien vers catégories, catalogues ou produits.
- `UserManagementControllerTest` : un Root avec uniquement `users.view` consulte une fiche utilisateur mais ne voit pas le lien d'édition.
- `ProductControllerTest` : contraintes HTML entières Root et rejet d'une référence fractionnaire pour une variante.
- `StorefrontCartPageTest` : contrainte entière du champ de quantité généré dans le panier.

### Ré-audit après correction

Le contrôle statique des vues Root et de leurs routes confirme les principes suivants :
- les routes Root sont dans le groupe protégé par authentification, session active et rôle `super_admin_root` ;
- les listes et fiches coopératives, utilisateurs, catégories, catalogues et produits passent par les Gates/Policies correspondants ;
- les actions de mutation visibles dans les listes catégories globales et utilisateurs sont désormais conditionnées aux permissions ;
- les actions de variantes sur la fiche produit restent conditionnées aux Policies `update`, `delete` et `restore` ;
- les publications, missions de livraison, reçus COD et opérations de compte disposent de contrôleurs Root dédiés et de routes sous le middleware Root ;
- les formulaires de décision/mutation doivent encore être testés en navigateur avec les permissions réelles, les états métier et les erreurs de validation.

### Fichiers modifiés dans ce lot

- `resources/views/super-admin-root/cooperatives/show.blade.php`
- `resources/views/super-admin-root/users/show.blade.php`
- `tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php`
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php`
- `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php`
- `tests/Feature/Domains/Sales/StorefrontCartPageTest.php`

### Statut de clôture

**Audit statique Root : lot de navigation, permissions et produits/quantités corrigé et ré-audité.** La clôture globale de recette Root reste conditionnée à l'exécution des tests dans Laragon et à la vérification navigateur des écrans Root, notamment commandes, inventaire, facturation, sécurité, publications et opérations de livraison. Aucun résultat de test local n'est revendiqué ici.

## 23. Audit des écrans cooperative_admin — 9 décembre 2026

### Périmètre contrôlé depuis les sources

Audit statique du rôle `cooperative_admin`, de ses routes et des vues partagées qu'il utilise :

- Tableau de bord coopératif : indicateurs, raccourcis, fiche de la coopérative et vitrine publique.
- Navigation `layouts.admin` : catalogue, utilisateurs, opérations, inventaire, commandes, factures et compte personnel.
- Coopérative : liste, fiche, édition des coordonnées, adresse, introductions FR/AR/EN et galerie publique.
- Utilisateurs : liste filtrée sur les comptes `user` de la coopérative, fiche, modification des coordonnées, adresse et actions de cycle de vie.
- Produits : liste, filtres actifs/inactifs, fiche, variantes, images et liens vers les catalogues.
- Catalogues : liste, fiche, association des produits et PDF.
- Catégories : liste et formulaires, avec contrôle particulier des catégories globales.
- Inventaire : stocks, initialisation, mouvements, seuils, comptages, quarantaines et signalements de sécurité.
- Commandes : boîte de réception, détail, décision coopérative, préparation et passage « prête à expédier ».
- Factures : liste, détail et PDF.
- Sécurité et compte : profil, adresse, sessions, appareils de confiance, jetons API, mot de passe et notifications.

### Défauts confirmés et corrections appliquées

1. **Tableau de bord — liens non conditionnés aux permissions**
   - Les cartes Catalogue, Produits et Catégories étaient des liens directs même si l'utilisateur ne possédait pas la permission de consultation correspondante.
   - Les raccourcis vers les produits, l'inventaire et la fiche coopérative pouvaient également être affichés sans vérifier le droit associé.
   - Correction : les cartes et raccourcis sont maintenant conditionnés par les Policies/Gates `viewAny`, `view`, `update` ou la permission `inventory.stock.view`. En l'absence du droit, les indicateurs restent informatifs sans lien interdit.
   - Le raccourci de consultation de l'annuaire utilisateurs reste conditionné par `UserPolicy::viewAny`.

2. **Navigation latérale — destinations sans droit**
   - Le lien vers la fiche coopérative était affiché sans vérifier `cooperatives.view`.
   - Le lien Inventaire était affiché sans vérifier `inventory.stock.view`.
   - Correction : masquage de ces destinations lorsque la permission manque. La boîte de réception des commandes reste disponible au rôle coopératif, avec filtrage serveur sur sa propre coopérative.

3. **Fiche produit — liens vers les catalogues**
   - La fiche produit pouvait afficher des liens vers des catalogues sans vérifier `CatalogPolicy::view`.
   - Correction : chaque lien catalogue est désormais conditionné par `@can('view', $catalog)`.

4. **Fiche catalogue — liens vers les produits**
   - La fiche catalogue pouvait afficher un lien de détail vers un produit sans vérifier `ProductPolicy::view`.
   - Correction : le nom du produit reste lisible, mais le lien de navigation n'est rendu que si la consultation du produit est autorisée.

### Contrôles source confirmés

- Les routes back-office communes sont protégées par authentification, session MAHLINE active et middleware de rôle.
- Les écrans coopératifs résolvent la coopérative puis appliquent `CooperativePolicy::view`; les opérations produits/catalogues/catégories utilisent leurs Policies et contrôles de portée.
- `CooperativeOrderController::visibleSuborders()` limite les commandes du rôle `cooperative_admin` à son `cooperative_id`. Les décisions coopératives et les transitions de préparation passent par les services métier.
- `FinanceDocumentController::scopeInvoices()` limite les factures du rôle à son `cooperative_id`.
- `UserManagementController::index()` limite l'annuaire coopératif aux comptes ayant le rôle `user` et au `cooperative_id` de l'acteur. La Policy n'autorise pas la création, l'invitation, la suppression ou la gestion des statuts par le rôle coopératif.
- `UserManagementController::update()` n'accepte que l'e-mail et le téléphone pour le rôle coopératif. Le formulaire partagé masque déjà les champs prénom/nom pour ce rôle.
- Le formulaire coopérative partagé masque déjà les champs d'identité et légaux pour le rôle coopératif ; l'API refuse également ces attributs. Le rôle peut modifier les coordonnées, l'adresse et les introductions de vitrine autorisées.
- L'inventaire et les signalements s'appuient sur des services qui reçoivent l'identifiant de l'acteur et appliquent leur propre périmètre. Les écrans ne constituent pas la seule barrière d'accès.
- Les factures et notifications sont chargées dans un périmètre utilisateur/coopérative côté serveur.

### Tests de non-régression ajoutés ou renforcés

- `BackOfficeDashboardControllerTest` : les liens du tableau de bord et de la navigation sont absents lorsque le rôle n'a aucune des permissions correspondantes ; les destinations autorisées restent présentes dans les tests avec permissions explicites.
- `ProductViewsTest` : la fiche produit ne rend pas de lien catalogue sans `catalogs.view`.
- `CatalogViewsTest` : la fiche catalogue ne rend pas de lien produit sans `products.view`.

### Fichiers modifiés dans ce lot

- `resources/views/cooperative-admin/dashboard.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/backoffice/products/show.blade.php`
- `resources/views/backoffice/catalogs/show.blade.php`
- `tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php`
- `tests/Feature/Domains/Products/Views/ProductViewsTest.php`
- `tests/Feature/Domains/Catalog/Views/CatalogViewsTest.php`

### Vérifications à exécuter dans Laragon

```bash
php artisan view:clear
php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php
php artisan test tests/Feature/Domains/Cooperatives/Http/Controllers/CooperativeControllerTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Feature/Domains/Products/Views/ProductViewsTest.php
php artisan test tests/Feature/Domains/Catalog/Views/CatalogViewsTest.php
php artisan test tests/Feature/Domains/Inventory
php artisan test tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php
php artisan test tests/Feature/Domains/Finance
```

Les tests et le parcours navigateur n'ont pas été exécutés dans l'environnement Laragon pendant cette intervention. Cet audit est une revue statique des routes, vues, contrôleurs, policies et services disponibles sur la branche ; il ne doit pas être présenté comme une recette fonctionnelle exécutée.


## 24. Audit des écrans user, customer et delivery_carrier — 9 décembre 2026

### Périmètre contrôlé

- **user** : tableau de bord, layout/sidebar, raccourcis, profil personnel, sécurité, sessions/appareils, notifications, accès aux commandes de préparation, stock et rapports de sécurité.
- **customer** : connexion, inscription, vérification e-mail, tableau de bord, historique et détail des commandes, annulation d'une sous-commande, profil, photo privée, adresses, changement d'e-mail, sécurité, factures et reçus.
- **delivery_carrier** : layout, liste/filtrage des missions, détail, prise en charge, confirmation COD, historique, bon PDF et configuration initiale Root.
- Contrôles backend associés : routes/middlewares, contrôleurs, FormRequests, services, règles d'appartenance et permissions.

### Corrections effectuées

1. **Espace user — raccourcis non filtrés par permission**
   - Le tableau de bord et la barre latérale affichaient systématiquement les liens Stock et Rapports de sécurité, même si les permissions correspondantes avaient été retirées.
   - Les liens Stock sont maintenant conditionnés par `inventory.stock.view`.
   - Les liens Rapports de sécurité sont maintenant conditionnés par `inventory.security_reports.view_own`.
   - Le lien Produits de la barre latérale reste conditionné par `products.view`. Les raccourcis Profil, Sécurité et Notifications restent disponibles dans le périmètre du rôle.

2. **Espace delivery_carrier — erreurs de transition invisibles**
   - Le service de livraison peut renvoyer une erreur de validation sous la clé `mission` lorsqu'une mission a changé d'état entre l'affichage et la soumission.
   - La vue détail n'affichait pas cette erreur près des formulaires de prise en charge/livraison.
   - Les erreurs `mission` sont maintenant rendues avec `role="alert"`; l'erreur COD conserve également son affichage accessible.

### Vérifications de sécurité source

- Les routes Customer privées utilisent `auth`, session active, `role:customer` et `EnsureCustomerAccount`. Ce middleware refuse explicitement les comptes combinant customer et un rôle interne.
- Les adresses client passent par `UserAddressLifecycleManager` avec l'identifiant du client comme propriétaire et acteur ; les opérations sur une adresse étrangère sont rejetées. Le changement d'e-mail utilise un flux dédié et le mot de passe courant.
- L'historique et le détail des commandes filtrent par `orders.customer_id`. Le détail d'une commande étrangère retourne 404. L'annulation vérifie à nouveau le propriétaire et l'état `awaiting_cooperative` sous verrou transactionnel.
- Les factures et reçus client sont filtrés par `customer_id`; les PDF de facture utilisent le même périmètre.
- Le contrôleur Delivery ne charge une mission que si son `carrier_id` appartient au transporteur global actif lié à l'utilisateur connecté. Le service revérifie cette appartenance avant chaque transition ; le COD doit correspondre exactement au montant attendu.
- La réconciliation des missions évite de réactiver les missions annulées ou déjà passées dans un autre état. Le notifier d'affectation vérifie aussi l'existence d'une notification avant d'en créer une autre.
- Aucun défaut confirmé d'accès inter-client ou inter-transporteur n'a été identifié dans les chemins source examinés.

### Fichiers modifiés

- `resources/views/user/dashboard.blade.php`
- `resources/views/layouts/user.blade.php`
- `resources/views/delivery/missions/show.blade.php`
- `docs/audits/MAHLINE_ALL_ROLE_SCREENS_AUDIT_2026-12-08.md`

### Limites et recette locale

Cet audit est une revue statique de la branche GitHub. Les tests PHPUnit, le rendu navigateur réel et les parcours multi-comptes n'ont pas été exécutés dans Laragon pendant cette intervention. La correction des liens ne remplace pas les contrôles d'accès des routes et services.

Commandes de recette ciblées :

```bash
php artisan view:clear
php artisan test tests/Feature/Domains/Identity/Customer
php artisan test tests/Feature/Domains/Identity/Users
php artisan test tests/Feature/Domains/Delivery
php artisan test tests/Feature/Domains/Orders
php artisan test tests/Feature/Domains/Finance
```


## 24. Intégration des domaines et raccourcis par rôle — 9 décembre 2026

Revue complémentaire de la matrice des domaines, des dashboards et des layouts Root, Super Admin, Cooperative Admin, User, Customer et Delivery à partir de `config/authorization.php`, `routes/web.php`, des contrôleurs de dashboard et des vues de navigation.

### Défauts confirmés et corrections

- **Cooperative Admin — Inventaire / sécurité stock :** le rôle possède `inventory.security_reports.view` et la route d'index du domaine est intégrée au back-office, mais le menu Opérations n'exposait pas le raccourci. Ajout du raccourci conditionné à cette permission dans le menu Opérations de `resources/views/layouts/admin.blade.php` et dans le dashboard `resources/views/cooperative-admin/dashboard.blade.php`.
- **User — Produits :** le rôle possède `products.view` et le layout membre proposait déjà l'accès aux produits, mais le bloc « Accès rapide » du dashboard ne le proposait pas. Ajout du raccourci avec contrôle simultané de l'affectation coopérative et de la permission.
- **User — Signalements de sécurité stock :** le dashboard affichait déjà le raccourci dans la zone de travail, mais pas dans le bloc secondaire « Accès rapide ». Ajout de ce raccourci conditionné à `inventory.security_reports.view_own`.

### Vérification de la matrice par rôle

- **Root :** dashboard et navigation couvrent coopératives/publications, identités, catégories globales, commandes, inventaire/sécurité, finance/COD, missions/livreurs, incidents médias, sécurité des accès et notifications. Les liens sont dédiés à l'espace Root.
- **Super Admin :** navigation couvre coopératives affectées, utilisateurs, commandes, inventaire/sécurité, factures selon permission, catalogue/catégories/produits lorsqu'une coopérative de contexte est fournie, profil et sécurité. Les données restent soumises aux affectations serveur.
- **Cooperative Admin :** navigation couvre sa coopérative, catalogue/catégories/produits, annuaire des utilisateurs autorisés, commandes, inventaire/sécurité stock, factures selon permission, profil et sécurité. Le raccourci de rapports de sécurité a été ajouté.
- **User :** navigation couvre préparation des commandes, produits en lecture, stock, signalements personnels, profil, sessions/appareils et notifications. Les raccourcis dashboard Produits et Signalements ont été complétés.
- **Customer :** navigation couvre boutique, panier, commandes, factures/reçus, profil/adresses, sécurité, appareils et notifications. Les routes privées sont protégées par le middleware client et les contrôles de propriété.
- **Delivery Carrier :** navigation couvre missions, notifications, langue, mot de passe et déconnexion. Les listes, détails, transitions et PDF sont filtrés sur le transporteur affecté. Aucun lien vers les fonctions back-office de gestion de stock/commandes n'est exposé.

### Limites fonctionnelles identifiées, non transformées en fausses fonctionnalités

- Le transporteur n'a pas de page profil autonome ni de route d'index des sessions/appareils dédiée dans le groupe de routes transporteur. Les ajouter nécessiterait une décision produit et des routes/contrôleurs/policies propres ; aucun lien fictif n'a été ajouté.
- Le Super Admin ne voit les raccourcis catalogue/catégories/produits que lorsqu'un contexte coopérative est disponible. Le périmètre multi-coopératives reste piloté par les filtres et contrôles serveur.
- Les KPI de dashboard ne constituent pas à eux seuls un module de reporting autonome.

### Tests de régression ajoutés / renforcés

- Le test du dashboard Cooperative Admin vérifie le raccourci rapports de sécurité avec la permission correspondante.
- Un test vérifie que le dashboard User expose les liens Produits et Signalements uniquement lorsque les permissions existent.

Les changements ont été faits sur `feature/Marketplace`. Tests Laravel et recette navigateur restent à exécuter dans Laragon ; cet audit GitHub demeure une revue statique des sources.


## 25. Contexte coopératif du Super Admin — 9 décembre 2026

### Comportement implémenté
- Le dashboard Super Admin affiche la liste déroulante des seules coopératives affectées au compte, avec un bouton de confirmation.
- La sélection est enregistrée dans la session sous `backoffice.selected_cooperative_id` ; elle reste disponible pendant la navigation et peut être changée depuis le sélecteur de l'en-tête.
- Le menu latéral affiche le contexte actif et les raccourcis autorisés vers Catalogues, Catégories et Produits.
- Le dashboard confirme le nom et le statut de la coopérative active et expose les mêmes raccourcis conditionnés par les policies.
- Les libellés sont traduits en français, anglais et arabe.

### Contrôles d'accès
- La route de sélection est réservée au rôle `super_admin` et protégée par authentification, session active et limitation de débit.
- Le contrôleur résout la coopérative via la relation d'affectation du Super Admin ; un identifiant forgé ou une affectation révoquée ne peut pas être sélectionné.
- Le contexte devenu invalide est supprimé de la session lorsqu'il n'appartient plus à la liste des coopératives visibles.
- Le contexte est limité à la session courante ; aucune sélection n'est imposée à la prochaine connexion.

### Vérifications automatisées ajoutées
- Sélection possible d'une coopérative affectée et conservation du contexte en session.
- Refus (404) d'une coopérative non affectée.
- Refus (403) de la sélection par un rôle autre que Super Admin.
- Présence des sélecteurs du dashboard et de l'en-tête et du raccourci catalogue contextualisé.

**À exécuter dans l'environnement Laragon :**

```bash
php artisan view:clear
php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php
php artisan route:list --name=backoffice.cooperative-context.select
```

## 26. Audit transversal des écrans d'authentification et de changement de langue — 9 décembre 2026

### Cause racine
- La page `resources/views/auth/login.blade.php` rendait la question et le lien d'inscription client directement avec les traductions PHP, alors que le sélecteur actualisait aussi les éléments `data-i18n` côté JavaScript. Ces deux mécanismes n'étaient pas reliés : le formulaire changeait de langue, mais ce bloc restait dans la langue du rendu initial.
- Les pages client (connexion, inscription, vérification) utilisent le composant `layouts.partials.language-select` avec des URL localisées ; leur rendu serveur et leurs liens sont cohérents.
- Les écrans de récupération de mot de passe étaient moins homogènes : le sélecteur n'était affiché que sur les routes client, et le retour depuis la récupération interne utilisait la route de connexion non localisée.

### Corrections
- Le bloc « client » de la connexion générale utilise maintenant les clés `data-i18n` `customerPrompt` et `customerRegister`, avec les dictionnaires FR/EN/AR dans `resources/js/app.js`. Le lien est régénéré par Laravel après rechargement avec la locale sélectionnée.
- Les écrans `auth/forgot-password` et `auth/reset-password` proposent maintenant le sélecteur de langue pour les parcours internes et clients.
- La locale est conservée dans les URL de soumission de récupération/réinitialisation et dans le lien de retour vers la connexion localisée.
- Les écrans d'invitation et de changement de mot de passe forcé conservent leur mécanisme de sélection existant ; le changement de langue du back-office authentifié continue d'utiliser la préférence de compte.

### Couverture de tests ajoutée
- Connexion générale : vérification du bloc client et du lien en français, anglais et arabe.
- Parcours client : vérification du rendu de connexion, inscription, avis de vérification, mot de passe oublié et réinitialisation dans les trois langues.

### Fichiers concernés
- `resources/js/app.js`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationControllerTest.php`
- `tests/Feature/Domains/Identity/Customer/CustomerRegistrationTest.php`

### Recette locale
```bash
php artisan view:clear
php artisan optimize:clear
npm run build
php artisan test tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationControllerTest.php
php artisan test tests/Feature/Domains/Identity/Customer/CustomerRegistrationTest.php
```

Les contrôles ci-dessus sont des tests à exécuter dans Laragon ; aucun résultat d'exécution n'est revendiqué dans cet audit de sources.

## 27. Logo MAHLINE intégré dans tous les PDF de facture — 9 décembre 2026

- Cause : le modèle de facture transmettait à Dompdf un chemin disque local. La résolution du chemin peut différer selon l'environnement Windows/Laragon et le chroot Dompdf, même avec le chargement distant désactivé.
- Correction : `InvoicePdfService` lit le JPEG local et l'intègre au HTML comme data URI base64. Aucun chargement réseau n'est activé.
- Couverture : les téléchargements de factures client/back-office et les pièces PDF jointes aux e-mails utilisent le même service ; la correction s'applique donc à toutes ces factures.
- Test ajouté : contrôle le logo embarqué dans le HTML et la génération d'un PDF valide.
- Vérification locale requise : `php artisan test tests/Feature/Domains/Finance/FinanceDocumentAccessTest.php`.

## 28. Harmonisation des libellés arabes du bloc client sur la connexion — 9 décembre 2026

- Cause confirmée par le test : les clés serveur `identity.login_customer_prompt` et `identity.login_customer_register` dans `lang/ar/identity.php` utilisaient « عميل », alors que le dictionnaire JavaScript et le test de régression utilisent « زبون ». Le HTML initial rendu par Laravel ne pouvait donc pas contenir le texte attendu avant exécution du JavaScript.
- Correction : harmonisation des deux clés arabes sur « هل أنت زبون؟ » et « إنشاء حساب زبون ». Les dictionnaires FR/EN et le JavaScript FR/AR/EN sont déjà cohérents ; aucune modification inutile de ces textes n'est requise.
- Portée : les deux clés sont utilisées par le rendu serveur du formulaire de connexion général ; le correctif est centralisé dans le fichier de langue et s'applique à chaque rendu de cette page, quel que soit le navigateur.
- Test renforcé : vérifie les deux libellés attendus et l'absence des anciennes variantes « عميل ».
- À exécuter dans Laragon : `php artisan optimize:clear && php artisan test tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationControllerTest.php`.


## 29. Suivi visuel des commandes pour les rôles opérationnels — 9 décembre 2026

- La page de détail d'une sous-commande utilisée par `cooperative_admin`, `super_admin`, `super_admin_root` et `user` intègre désormais une frise de progression commune, alignée sur celle du customer.
- Les étapes représentées sont : commande validée, préparation, prête à expédier, expédiée et livrée. L'étape active est mise en évidence ; les étapes déjà franchies sont cochées et affichent leur date lorsqu'un historique existe.
- Une commande en attente de validation affiche explicitement l'attente de décision. Les états refusé, expiré, retourné ou annulé utilisent un état visuel distinct avec le motif lorsqu'il est disponible.
- Le composant est partagé dans `resources/views/orders/cooperative/_visual-progress.blade.php` et inclus dans `resources/views/orders/cooperative/show.blade.php`. Il ne modifie ni les politiques, ni les routes, ni les transitions métier.
- Couverture ajoutée dans `tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php` pour la vue Root, la vue User et les vues cooperative_admin / super_admin.
- Vérification locale à exécuter : `php artisan view:clear && php artisan test tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php`.


## 30. Livraison — conflit de réservation pendant un inventaire physique — 9 décembre 2026

- Incident observé sur `POST /delivery/missions/{missionId}/picking` : `DeliveryMissionService::markPicked()` appelle `InventoryReservationManager::consumeForSuborder()`. Le service Inventory verrouille correctement la consommation lorsqu'un stock possède un `active_count_session_id`, puis lève `InventoryReservationConflict`.
- Le défaut était à la frontière HTTP : cette exception métier n'était pas convertie en retour utilisateur et provoquait une réponse 500.
- Correction : le contrôleur transporteur et le contrôleur Root interceptent explicitement `InventoryReservationConflict`, journalisent l'exception, redirigent vers l'écran de mission/board et exposent une erreur de validation localisée FR/EN/AR. La page Root affiche aussi l'erreur dans la ligne de mission.
- La protection Inventory n'est pas désactivée : aucune consommation de stock, transition de mission ou création d'événement de picking n'est effectuée lorsque l'inventaire physique bloque le stock. Le transporteur doit attendre la clôture/régularisation de l'inventaire puis réessayer.
- Couverture ajoutée : refus contrôlé de prise en charge transporteur et refus contrôlé de confirmation Root lorsque le gestionnaire de réservation lève le conflit.
- Vérification locale : `php artisan view:clear && php artisan test tests/Feature/Domains/Delivery/DeliveryCarrierCodEventTest.php tests/Feature/Domains/Delivery/DeliveryRootCodEventTest.php`.

## 31. Réception de stock — réponse HTTP non JSON — 9 décembre 2026

- Symptôme : la réception de stock depuis l'espace Inventaire affichait `JSON.parse: unexpected character at line 1 column 1`.
- Cause immédiate confirmée dans `resources/views/backoffice/inventory/index.blade.php` : le gestionnaire AJAX de réception appelait systématiquement `response.json()`, sans vérifier si la réponse HTTP était une redirection HTML (notamment après expiration de session) ou une page d'erreur non JSON. L'erreur de parsing masquait alors la réponse réelle du serveur.
- Correction : détection des réponses redirigées et navigation vers leur URL finale ; lecture du corps texte puis parsing JSON contrôlé ; message localisé si le serveur renvoie une réponse non JSON ou un statut 419. Aucun changement à la validation métier des quantités entières ni aux services de stock.
- Traductions ajoutées en FR/EN/AR dans `lang/*/operations.php`.
- Vérification locale : vider les caches puis refaire une réception de 10 pièces. Si une erreur serveur non JSON subsiste, consulter `storage/logs/laravel.log` pour identifier l'exception HTTP sous-jacente ; le parse error ne la masquera plus.

## 32. Extension de la correction JSON à tous les écrans Inventaire — 9 décembre 2026

- Audit complémentaire des vues Inventaire et de leurs contrôleurs : `backoffice/inventory/index`, espace de session de comptage, listes/détails/création des rapports de sécurité, ainsi que les endpoints Stock, Count, Quarantine, Threshold et SecurityReport.
- Défaut étendu : la page principale contenait encore plusieurs appels directs à `response.json()` (initialisation, décision de signalement, création de signalement, quarantaine et création de session de comptage). La page de comptage physique avait le même risque.
- Correction : fonctions de lecture JSON communes à tous les formulaires AJAX de chaque vue ; gestion des redirections HTML, des réponses vides, des statuts 419 et des réponses non JSON. Les erreurs de validation JSON continuent d'afficher les messages Laravel.
- Les pages de rapport de sécurité sans JavaScript AJAX et le rapport PDF utilisent leurs réponses HTML/PDF normales ; aucune conversion artificielle en JSON n'a été ajoutée.
- Tests renforcés : `InventoryWorkspaceTest` vérifie le gestionnaire de réponse de l'espace principal ; `InventoryCountServiceTest` vérifie celui du workspace de comptage et l'absence d'appel direct à `response.json()`.
- Commandes locales : `php artisan optimize:clear`, puis `php artisan test tests/Feature/Domains/Inventory/InventoryWorkspaceTest.php` et `php artisan test tests/Feature/Domains/Inventory/InventoryCountServiceTest.php`.


## 33. Réception et mutations de stock — conflit d'inventaire physique traité en HTTP 409 — 9 décembre 2026

- Cause racine confirmée par le journal Laravel : `InventoryStockService::mutateExistingStock()` lève `InventoryReservationConflict` lorsque le stock est verrouillé par une session d'inventaire physique active. `InventoryStockController::receive()` ne capturait pas cette exception, ce qui transformait un conflit métier attendu en HTTP 500 HTML.
- Correction : les endpoints d'initialisation, de réception et d'ajustement capturent `InventoryReservationConflict`, journalisent l'exception et renvoient un JSON HTTP 409 avec un message localisé FR/EN/AR. L'espace Inventaire AJAX peut alors afficher le message au lieu d'une erreur de parsing ou d'une page HTML.
- La règle métier est conservée : aucun mouvement ni changement de quantité n'est autorisé tant que le comptage physique verrouille le stock. Il faut terminer/régulariser la session de comptage puis réessayer.
- Test de régression ajouté dans `InventoryWorkspaceTest` : une réception de 10 pièces bloquée par l'exception retourne HTTP 409 et le message métier attendu.
- Vérification locale dans Laragon :
  ```bash
php artisan optimize:clear
php artisan test tests/Feature/Domains/Inventory/InventoryWorkspaceTest.php
php artisan test tests/Feature/Domains/Inventory/InventoryStockServiceTest.php
```
- Les tests n'ont pas été exécutés dans l'environnement Laragon pendant cette correction.


## 33. Liste des inventaires physiques — affichage des produits (9 décembre 2026)

- La colonne « Coopérative » a été retirée de la liste « Inventaires physiques » de l'espace Inventaire.
- Elle est remplacée par « Produits / variantes » : chaque session affiche les noms des produits et variantes inclus dans le comptage.
- La requête de liste charge les articles et leurs stocks, puis réutilise la résolution de nom du catalogue. Les noms sont dédupliqués lorsqu'un même produit apparaît plusieurs fois.
- La page de détail d'une session conserve son contexte de coopérative et le détail ligne par ligne ; seule la liste récapitulative demandée est modifiée.
- Test de régression : `InventoryCountServiceTest::test_count_session_listing_is_scoped_and_does_not_expose_counted_quantities` vérifie les noms de produits et l'absence du nom de coopérative dans les données de liste.

Vérification locale :
```bash
php artisan view:clear
php artisan test tests/Feature/Domains/Inventory/InventoryCountServiceTest.php
```


### Correctif complémentaire — rendu de la liste des inventaires physiques

- Une ancienne cellule Blade référençait encore `$session['cooperative_name']`, alors que le contrat de données de `InventoryCountQueryService::sessionsForCooperative()` avait été remplacé par `product_names`. Cette désynchronisation provoquait l’exception « Undefined array key cooperative_name » sur `GET /backoffice/inventory`.
- La ligne de la liste utilise désormais `product_names` (avec une protection si la liste est vide), affiche un identifiant court de session, puis le statut, les compteurs, la date et l’action.
- La coopérative n’est plus affichée dans cette liste récapitulative. Son contexte reste disponible dans les pages de détail et les autres opérations où il est nécessaire.
- Contrôle source : le tableau « Inventaires physiques » ne lit plus `cooperative_name`; les autres références à cette clé concernent les stocks, rapports et formulaires distincts, dont le contrat de données reste inchangé.


## 34. Inventaire physique — modes complet et partiel pour les trois rôles administrateurs (9 décembre 2026)

- L'espace partagé backoffice.inventory.index propose désormais deux actions de création pour chaque coopérative visible : « Créer un inventaire complet » et « Créer un inventaire partiel ».
- Inventaire partiel : seules les lignes cochées dans la liste sont transmises au service.
- Inventaire complet : le navigateur ne transmet pas de liste de stocks. Le service charge et verrouille côté serveur toutes les lignes de stock de la coopérative ciblée, puis crée un article de comptage et un instantané théorique pour chacune.
- Le périmètre est conservé côté service : cooperative_admin reste limité à sa coopérative, super_admin à ses affectations et super_admin_root au périmètre global. Le stock d'une autre coopérative n'est jamais inclus dans une session.
- Si une ligne du périmètre complet est déjà verrouillée par une autre session, la création complète échoue explicitement. Le service ne saute pas silencieusement cette ligne, car cela donnerait une fausse impression d'inventaire exhaustif.
- La création complète et l'initialisation d'un nouveau stock se synchronisent par verrouillage de la ligne coopérative. Si l'inventaire complet démarre en premier, toute nouvelle initialisation est refusée jusqu'à la clôture ou l'annulation de la session ; si l'initialisation démarre en premier, sa nouvelle ligne est incluse dans le périmètre complet. Les rejouements idempotents d'une initialisation déjà réalisée restent acceptés.
- Un conflit de verrouillage pendant la création d'une session est renvoyé au navigateur en HTTP 409 avec le message localisé, et une coopérative sans ligne de stock reçoit une réponse HTTP 422 contrôlée.
- Ajout du champ persistant inventory_type (full / partial) sur inventory_count_sessions. Les sessions antérieures sont migrées avec la valeur partial, correspondant à leur ancien fonctionnement par sélection explicite.
- La liste des inventaires et la page de détail affichent le type. Les libellés sont localisés en français, anglais et arabe.
- La saisie, les écarts, la validation partielle, la régularisation et la libération des verrous réutilisent le cycle existant sans le contourner.

### Fichiers principaux
- app/Domains/Inventory/Database/Migrations/2026_12_09_000001_add_inventory_type_to_count_sessions.php
- app/Domains/Inventory/Contracts/InventoryCountManager.php
- app/Domains/Inventory/Models/InventoryCountSession.php
- app/Domains/Inventory/Services/Counts/InventoryCountService.php
- app/Domains/Inventory/Services/Counts/InventoryCountQueryService.php
- app/Domains/Inventory/Http/Controllers/InventoryCountController.php
- resources/views/backoffice/inventory/index.blade.php
- resources/views/backoffice/inventory/count-sessions/show.blade.php
- lang/fr/operations.php, lang/en/operations.php, lang/ar/operations.php

### Couverture ajoutée
- Création complète couvrant toutes les lignes de stock de la coopérative sans inclure les stocks d'une autre coopérative.
- Refus d'un inventaire complet lorsqu'une ligne est déjà verrouillée par une autre session.
- Affichage du type dans les données de liste.
- Création complète via l'écran partagé pour cooperative_admin, super_admin affecté et super_admin_root.

### Vérifications locales à exécuter dans Laragon
```bash
php artisan optimize:clear
php artisan migrate
php artisan view:clear
php artisan test tests/Feature/Domains/Inventory/InventoryCountServiceTest.php
php artisan test tests/Feature/Domains/Inventory/InventoryWorkspaceTest.php
```

Les tests n'ont pas été exécutés depuis cet environnement GitHub ; leur résultat doit être confirmé dans Laragon.


## 35. Inventaire physique — afficher le nom des participants (9 décembre 2026)

- Dans le détail d'une session de comptage, la colonne Participant affiche désormais le nom d'affichage du compte utilisateur au lieu de son ULID.
- Résolution du nom : `display_name`, puis prénom + nom, puis adresse e-mail en dernier recours ; un libellé localisé est utilisé si le compte n'est plus disponible.
- La relation participant-utilisateur est chargée en eager loading pour éviter une requête par participant.
- Le rôle et la date de participation restent affichés. L'identifiant technique n'est plus envoyé dans le DTO de la page de détail.
- Couverture ajoutée dans `InventoryCountServiceTest` pour vérifier le nom et l'absence de `user_id` dans le DTO.
