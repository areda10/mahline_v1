# Audit transversal des notifications — tous les rôles — 2026-12-03

## Périmètre audité

Audit du centre commun de notifications et de son intégration dans les espaces MAHLINE :
- `super_admin_root`
- `super_admin`
- `cooperative_admin`
- `user`
- `customer`
- `delivery_carrier`

Fichiers examinés : contrôleur du centre, déclaration des routes, vue du centre, composant de cloche, cinq layouts partagés par les six rôles, notifications de préparation et de disponibilité, service de préparation des sous-commandes et tests concernés.

## Matrice des espaces

| Rôle | Layout de l’espace | Cloche présente | Accès au centre |
|---|---|---:|---|
| `super_admin_root` | `layouts.root` | Oui | Oui |
| `super_admin` | `layouts.admin` | Oui | Oui |
| `cooperative_admin` | `layouts.admin` | Oui | Oui |
| `user` | `layouts.user` | Oui | Oui |
| `customer` | `layouts.customer` | Oui | Oui |
| `delivery_carrier` | `layouts.carrier` | Oui | Oui après correction |

Les cinq layouts vérifiés incluent `notifications._bell`. La cloche affiche les cinq notifications récentes du compte authentifié et le nombre de notifications non lues.

## Anomalies confirmées et corrections

### 1. Rôle transporteur absent des routes du centre

**Constat :** le layout `layouts.carrier` affichait la cloche, mais le middleware des routes `notifications.*` n'autorisait que les cinq autres rôles. Le transporteur pouvait donc voir l'entrée du centre sans pouvoir l'utiliser.

**Correction :** ajout de `delivery_carrier` au middleware commun des routes `index`, `open`, `read` et `read-all`.

### 2. Mauvais layout pour la page du centre transporteur

**Constat :** `notifications.index` sélectionnait le layout client, root, user ou admin, mais jamais le layout transporteur.

**Correction :** sélection explicite de `layouts.carrier` lorsque le compte possède le rôle `delivery_carrier`. Les autres correspondances de rôle sont conservées.

### 3. Notifications de préparation et de disponibilité sans ciblage de sous-commande

**Constat :** les notifications récentes contiennent `event=order.ready_for_shipment` ou `event=order.preparation_started`, avec `order_id` et `cooperative_order_id`. Les anciennes notifications de ces événements pouvaient encore stocker une URL vers la commande parent sans fragment de sous-commande.

**Correction :** à l'ouverture, le contrôleur reconstruit le lien canonique `customer.orders.show` avec l'ancre `#cooperative-order-{id}` à partir des identifiants persistés. La même règle est appliquée aux notifications « préparation commencée » et « prête à être livrée ». Cette compatibilité corrige également les notifications déjà enregistrées ; il n'est pas nécessaire de recréer l'événement pour obtenir la bonne destination.

### 4. Isolation des notifications

**Constat vérifié :** index, ouverture, marquage individuel et marquage global passent par les relations `notifications()` / `unreadNotifications()` du compte authentifié. Un compte ne peut donc pas consulter ou marquer les notifications d'un autre compte en substituant un UUID.

**Mesure conservée :** l'ouverture continue d'exiger une notification appartenant au compte courant. Les destinations absolues sont ramenées à un chemin local et les domaines externes restent refusés. Les hôtes locaux historiques et IP privées restent acceptés pour les installations locales/LAN.

## Fonctionnement commun conservé

- La cloche affiche le compteur non lu et un aperçu limité aux cinq notifications les plus récentes.
- Le centre pagine les notifications par 20.
- L'ouverture marque la notification comme lue.
- Le compte peut marquer une notification ou toutes ses notifications comme lues.
- Les liens du menu et du centre passent par `notifications.open`, et non directement par l'URL persistée.
- Les middlewares `auth` et `EnsureActiveAuthenticationSession` restent obligatoires.
- Les routes ne donnent aucun accès à un autre compte ; l'ajout du transporteur à la liste des rôles ne modifie pas les règles d'accès aux ressources métier.

## Tests de régression ajoutés

Dans `tests/Feature/Domains/Notifications/NotificationCenterTest.php` :
- anciennes notifications « préparation commencée » et « prête à être livrée » : redirection vers la bonne sous-commande ;
- présence de `delivery_carrier` dans le middleware du centre ;
- impossibilité d'ouvrir la notification d'un autre compte.

Dans `tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php` :
- nouvelle notification de début de préparation : événement, identifiants parent/sous-commande, référence et URL ciblée ;
- notification « prête à être livrée » : lien vers l'ancre de la sous-commande exacte.

Les tests déjà présents couvrent également :
- isolation de la liste et du compteur de cloche ;
- isolation du marquage individuel et global ;
- normalisation des anciennes URL localhost et IP LAN ;
- rejet d'une destination externe non fiable ;
- marquage comme lu à l'ouverture.

## Limites de cet audit

Cet audit couvre le centre commun, ses routes, ses vues/layouts et le parcours de notification de préparation client concerné par l'incident. Il ne constitue pas encore une certification exhaustive de chaque producteur métier (tous les événements, listeners, tâches planifiées et règles de destinataires dans Orders, Sales, Delivery, Finance, Identity et Inventory). Ces producteurs nécessitent une matrice événement-par-événement avec leurs tests d'intégration dédiés ; aucune absence de notification métier n'est déclarée corrigée sans cette vérification.

## Vérification locale à exécuter

```bash
git pull origin feature/Marketplace
php artisan optimize:clear
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
php artisan test tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php
php artisan test
```

Ne pas fusionner dans `main`. Les tests doivent être exécutés localement sur la branche `feature/Marketplace`.


## Complément d'audit événementiel — 3 décembre 2026

Le périmètre événement par événement a ensuite été approfondi et les corrections métier associées sont documentées dans :

- `docs/audits/NOTIFICATIONS_EVENT_ROUTING_AUDIT_2026-12-03.md`

Ce complément couvre les producteurs et consommateurs réels de Orders, Delivery, Finance, Inventory et Identity, les destinataires par rôle, les canaux, les destinations, l'idempotence et les tests ajoutés. Il remplace la limite de périmètre signalée dans la première version de cet audit.


## Addendum — validation de la suite — 7 décembre 2026

L'utilisateur rapporte la suite complète `php artisan test` verte sur Laragon. Cet audit reste une photographie statique datée du 3 décembre : elle décrit les six espaces et les routes observées à cette date, mais ne certifie pas à elle seule que chaque événement, canal email, destinataire, lien profond et comportement d'idempotence a été rejoué manuellement. La recette navigateur et les vérifications de délivrabilité email restent distinctes.


## Addendum de concordance — 7 décembre 2026

Le centre des six rôles est toujours présent. Le détail actuel des routes, redirections, dispatchers et événements est centralisé dans docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md. Les tests couvrent l'isolation des notifications, les six rôles et les destinations historiques ; les canaux et déclencheurs métier restent distribués entre Orders, Delivery, Finance et Identity.


## Addendum — intitulé commun du centre Notifications — 9 décembre 2026

### Diagnostic

Le centre `resources/views/notifications/index.blade.php` et la cloche partagée `resources/views/notifications/_bell.blade.php` utilisent tous deux `notifications.page_title`. Cette clé était traduite en français par « Mes notifications », alors que l'intitulé fonctionnel attendu pour le centre du compte est « Notifications du compte ». Les layouts Root, admin, user, customer et carrier incluent tous la cloche partagée : une correction de cette clé couvre donc l'ensemble des interfaces internes concernées sans modifier chaque layout.

### Correction

- FR : « Notifications du compte ».
- EN : « Account notifications ».
- AR : « إشعارات الحساب ».
- Ajout d'un test Feature vérifiant l'intitulé dans le centre et la cloche pour les trois locales.

Les routes, les six rôles autorisés, les contrôles d'appartenance des notifications et les actions de lecture restent inchangés.

### Vérification

```bash
php artisan test tests/Feature/Domains/Notifications/InternalNotificationCenterTest.php
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
```

Tests non exécutés dans Laragon depuis cette intervention.


## Addendum — correction du test de langue du centre — 9 décembre 2026

### Cause confirmée

Le test `test_account_notification_title_is_shared_by_center_and_bell_in_all_locales` changeait uniquement `app()->setLocale($locale)` avant une requête HTTP authentifiée. Or le middleware global `App\Support\Http\Middleware\ApplyUserLocale` donne explicitement la priorité à la préférence `users.locale` du compte connecté. La factory `UserFactory` crée les utilisateurs avec `locale = fr`. Les requêtes censées vérifier l'anglais et l'arabe étaient donc rendues en français, d'où l'échec sur « Account notifications ».

### Correction

- Le test met désormais à jour `users.locale` pour chaque itération FR/EN/AR avant d'appeler `notifications.index`.
- La requête HTTP traverse toujours le vrai middleware ; aucune désactivation ni modification de la priorité linguistique n'a été introduite.
- Le centre et la cloche continuent d'utiliser la même clé `notifications.page_title`, ce qui couvre les six rôles via les cinq layouts partagés.
- Aucun changement des permissions, routes, données ou règles métier.

### Vérification locale

```bash
php artisan test tests/Feature/Domains/Notifications/InternalNotificationCenterTest.php
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
```

Tests non exécutés depuis cette intervention GitHub ; confirmer dans Laragon sur `feature/Marketplace`.
