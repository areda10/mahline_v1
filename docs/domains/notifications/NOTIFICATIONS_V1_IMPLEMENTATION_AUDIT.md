# Notifications V1 — audit du centre et du routage

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie du centre, routes, vues, dispatchers, événements et 2 tests Feature ; audit exhaustif de chaque classe Notification émettrice à poursuivre

## 1. Architecture réellement présente

Le dossier app/Domains/Notifications ne contient qu'un contrôleur HTTP NotificationCenterController. Il n'existe pas de NotificationsServiceProvider, modèle métier Notification dédié, dispatcher universel ni table Notifications propriétaire. Le stockage utilise le système Laravel database notifications sur le modèle User d'Identity.

Le routage des notifications est distribué par domaine :
- Orders : cycle de vie client et notifications de sous-commande ;
- Delivery : affectation mission transporteur ;
- Finance : facture et reçus COD ;
- Identity : sécurité/authentification, invitations et dispatchers Inventory ;
- Inventory : émet InventoryDomainEvent, consommé par les listeners Identity ;
- Notifications : centre commun, lecture et redirection.

Le domaine Notifications est donc un centre transversal, pas un moteur central d'événements.

## 2. Centre utilisateur et confidentialité

NotificationCenterController :
- index : liste uniquement Auth::user()->notifications(), pagination 20 et unread count ;
- open : retrouve uniquement une notification appartenant à l'utilisateur authentifié, marque comme lue et redirige vers sa destination ;
- markRead : marque uniquement une notification du compte courant ;
- markAllRead : met à jour uniquement unreadNotifications() du compte courant.

Les tests vérifient qu'un utilisateur ne peut ni lire ni marquer comme lue la notification d'un autre compte.

Le contrôleur reconstruit les anciennes destinations Orders qui ne contenaient que order_id/cooperative_order_id en lien vers la sous-commande exacte. Les redirections acceptent les URLs relatives, l'hôte courant, localhost, 127.0.0.1, ::1 et les IP privées utilisées par les anciens environnements internes ; les hôtes publics externes et les chemins non locaux sont rejetés vers le centre de notifications. Ce comportement LAN est couvert par un test et doit être conservé uniquement pour les liens historiques internes.

## 3. Rôles et interface

Le centre est accessible aux six rôles :
- super_admin_root ;
- super_admin ;
- cooperative_admin ;
- user ;
- customer ;
- delivery_carrier.

Le middleware des routes notifications autorise explicitement ces six rôles. Les layouts root, admin, user, customer et carrier incluent notifications._bell. La cloche affiche le nombre de notifications non lues et les cinq notifications récentes. La page du centre choisit le layout correspondant, y compris layouts.carrier.

## 4. Routage Inventory depuis Identity

IdentityServiceProvider lie :
- InventoryAlertNotificationDispatcher → InventoryStockAlertNotificationDispatcher ;
- InventorySecurityReportNotificationDispatcher → InventorySecurityReportNotificationDispatcher.

Il écoute InventoryDomainEvent via :
- DispatchInventoryStockAlert ;
- DispatchInventorySecurityReportNotification.

Alertes de stock : destinataires actifs, email vérifié, non verrouillés ; cooperative_admin et user de la coopérative, plus super_admin affectés à cette coopérative.

Rapports de sécurité : destinataires Root actifs, cooperative_admin de la coopérative et super_admin affectés ; les notifications concernent created, escalated, closed et reopened.

Les notifications sont envoyées via database. Le domaine Inventory ne dépend pas directement des classes Notification Identity ; il utilise les contrats dispatcher partagés.

## 5. Événements par domaine

Les événements suivants sont présents dans les implémentations auditées :
- Orders : order.created, awaiting_cooperative, confirmed, preparation_started, ready_for_shipment, shipped, delivered, customer_cancelled, cooperative_response_overdue, escalated_to_root ;
- Delivery : delivery.mission.assigned au transporteur global actif et vérifié ;
- Finance : finance.invoice.issued, finance.cod_receipt.partial_issued, finance.cod_receipt.final_issued ;
- Inventory : inventory.stock_alert.triggered et inventory.security_report.created/escalated/closed/reopened ;
- Identity : nouveaux appareils, révocation confiance appareil, invitations, vérification et changement email, réinitialisation de mot de passe et sécurité de session.

Les canaux ne sont pas uniformes : database seul pour la majorité des alertes internes ; certaines notifications client Orders utilisent Database + Mail ; les factures utilisent Database + Mail ; les reçus COD sont Database. Le détail exact du déclencheur et du destinataire reste dans les audits du domaine émetteur.

## 6. Tests

Le dépôt contient 2 tests Feature dédiés :
- NotificationCenterTest : isolation par utilisateur, cloche, unread count, lecture, read-all, destinations historiques, redirections, rôle transporteur ;
- InternalNotificationCenterTest : accès et lecture par les six rôles, confidentialité entre comptes.

Les tests de routage métier supplémentaires se trouvent dans DeliveryNotificationRoutingTest et InventoryNotificationRoutingTest, ainsi que dans les suites Orders et Finance. L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 ; aucun résultat nouveau n'est affirmé pour ce rapport.

## 7. Limites et écarts ouverts

1. Les préférences par type/canal, désabonnement, digest, push mobile et SMS ne sont pas implémentés dans le centre.
2. Il n'existe pas de politique centrale de rétention/purge des notifications ; la table Laravel peut croître indéfiniment.
3. Les dispatchers Inventory sont codés dans Identity : cela respecte les contrats, mais il faut garder le périmètre Identity explicite et éviter de créer un deuxième dispatcher concurrent dans Notifications.
4. Les titres/messages de plusieurs notifications Inventory sont des chaînes françaises codées en dur ; harmoniser les traductions fr/ar/en dans le domaine émetteur/Identity.
5. Vérifier l'idempotence des événements et l'envoi email/queue, notamment Finance où une ligne de dispatch peut empêcher une reprise automatique après panne.
6. Vérifier le lien de destination de chaque notification par rôle et par événement ; le centre ne doit jamais accepter un hôte public arbitraire.
7. Le nombre de requêtes de la cloche (unread count + cinq dernières notifications) doit être surveillé sur les layouts à forte fréquentation.
8. Le dossier Notifications n'a pas de provider ; ne pas le décrire comme un domaine avec services métier ou dispatchers qu'il ne contient pas.

## 8. Références et épuration

- Ce rapport devient la cartographie du centre Notifications et du routage transversal.
- docs/domains/notifications/CUSTOMER_NOTIFICATION_EVENT_AUDIT.md reste l'audit ciblé des événements client, mais son addendum du 7 décembre prévaut sur les anciennes conclusions Delivery.
- docs/audits/NOTIFICATIONS_EVENT_ROUTING_AUDIT_2026-12-03.md reste la matrice détaillée datée ; lire son addendum pour les événements récents.
- docs/audits/NOTIFICATIONS_ALL_ROLES_AUDIT_2026-12-03.md reste la recette transversale des six rôles.
- Les notifications individuelles et leurs contenus restent documentés dans leurs domaines propriétaires.

Aucune notification utilisateur n'a été supprimée.


## 9. Concordance du centre et sécurité de redirection — 7 décembre 2026

### Routes et propriété des données

- Le groupe `notifications.*` exige auth, session d'authentification active et l'un des six rôles : super_admin_root, super_admin, cooperative_admin, user, customer, delivery_carrier.
- Les routes sont index, open, markRead et markAllRead. Toutes les requêtes sont scoppées par `Auth::user()->notifications()` ou `unreadNotifications()` ; aucun ID de notification n'est consulté globalement.
- Le stockage est Laravel database notifications dans la relation User d'Identity. Le domaine Notifications n'a ni modèle, ni migration, ni provider, ni moteur d'envoi propre.
- Les layouts Root, admin, user, customer et carrier incluent `notifications._bell`. La cloche exécute deux requêtes (unread count + cinq notifications récentes) à chaque rendu authentifié.

### Sécurité du lien

- `open()` marque la notification comme lue, puis parse la destination. Il accepte un chemin relatif, l'hôte courant, localhost/loopback et les IP privées historiques ; il refuse les hôtes publics externes, chemins vides, schémas non locaux et chemins `//`, puis redirige vers le centre.
- Les anciens événements de sous-commande Orders sont reconstruits en lien profond `customer.orders.show#cooperative-order-{ULID}` à partir de order_id + cooperative_order_id, afin d'éviter une destination ambiguë.
- Cette compatibilité IP privée est une exception historique, pas une politique générale pour de nouveaux émetteurs. Les nouvelles notifications doivent utiliser des routes internes relatives.

### Routage par émetteur

- Orders : notifications client créées/confirmées (Database + Mail), transitions de sous-commande préparation/prête/expédiée/livrée/annulée, escalades et décisions ; notifications opérationnelles cooperative_admin/user distinctes.
- Delivery : delivery.mission.assigned au compte transporteur global, Database uniquement.
- Finance : facture émise Database + Mail, reçu COD partiel/final Database.
- Inventory : alertes de stock et rapports de sécurité Database via contrats dispatcher fournis par Identity.
- Identity : invitations, sécurité, vérification/changement email, reset password et appareils ; les liens de vérification/reset restent en Mail, non dans la cloche.

### Limites

- 1 contrôleur PHP dans app/Domains/Notifications, 2 tests Feature dédiés ; les tests émetteurs sont comptés dans Orders, Delivery, Finance et Identity.
- Aucun filtre utilisateur, préférence de canal, désabonnement, digest, SMS, push mobile ou politique de purge/rétention centralisée.
- Le payload de notification reste hétérogène (title/message/body/url/domain/event) car chaque domaine l'émet ; le centre a des fallbacks mais aucune version de schéma centralisée.
- L'absence de provider est volontaire au HEAD ; ne pas créer un second dispatcher central sans besoin fonctionnel et contrat partagé.

### Références et dédoublonnage

`NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md` est la référence actuelle du centre et du routage transversal. `CUSTOMER_NOTIFICATION_EVENT_AUDIT.md` est conservé comme audit historique des notifications client du 26 novembre ; ses sections Delivery/Finance « non implémenté » ne sont plus valides. Les événements individuels restent dans les audits de leurs domaines propriétaires.


## Addendum de synchronisation — 7 décembre 2026

Le contrôleur Notifications ne fait que l'interface du centre : index paginé 20, open, markRead et markAllRead. Toutes les opérations sont scoppées à l'utilisateur authentifié. Six rôles sont admis par le middleware et leurs layouts portent la cloche. Les producteurs restent distribués dans Identity, Orders, Delivery, Finance et Inventory ; aucun provider/dispatcher universel n'existe ni ne doit être dupliqué.

Le lien historique de sous-commande est reconstruit vers le fragment exact. Les liens nouveaux doivent rester relatifs ; l'exception aux IP privées/localhost ne concerne que les notifications historiques. Aucun préférentiel de canal, digest, SMS/push, désabonnement ou purge centrale n'est implémenté. Le centre ne versionne pas le schéma hétérogène des payloads.


## Addendum — frontière entre notifications Mail Identity et centre Notifications — 7 décembre 2026

Les e-mails de changement d'adresse Customer et de réinitialisation de mot de passe sont des notifications Laravel Mail détenues par Identity. Ils ne sont pas des entrées du centre database Notifications et ne doivent pas être décrits comme apparaissant dans la cloche.

- `CustomerEmailChangeNotification` : lien de vérification envoyé à la nouvelle adresse.
- `CustomerEmailChangedNotification` : avertissement envoyé à l'ancienne adresse après confirmation.
- `PasswordResetLinkNotification` : lien individuel de réinitialisation envoyé au titulaire.

Le centre Notifications reste fondé sur `User::notifications()` et les payloads database émis par les domaines. Les notifications Inventory routées par Identity utilisent Database via les dispatchers contractuels partagés ; ce flux est distinct des notifications Mail Identity.

Le statut « envoyé » dépend du transport Mail configuré et ne peut être prouvé par la seule présence d'une classe Notification ou par les tests avec Notification::fake(). La recette du transport réel doit rester un contrôle de déploiement.
