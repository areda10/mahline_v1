# MAHLINE — Audit événement par événement des notifications — 2026-12-03

Branche : `feature/Marketplace`  
Référence de code : état de la branche après les corrections de cette campagne.  
Périmètre : Orders, Sales, Delivery, Finance, Inventory, Identity et centre Notifications.

## 1. Résultat général

Le centre commun est utilisable par les six rôles : `super_admin_root`, `super_admin`, `cooperative_admin`, `user`, `customer` et `delivery_carrier`.

Cette campagne corrige les destinations ambiguës des notifications rattachées à une sous-commande, ajoute les notifications manquantes de mission transporteur, facture et reçus COD, et renforce le filtrage de certains destinataires opérationnels.

## 2. Matrice événement → destinataires → canal → destination

| Domaine / événement | Déclencheur réel | Destinataire(s) | Canal | Destination |
|---|---|---|---|---|
| `order.created` | Création checkout effective, après commit | Client propriétaire | Database + Mail | Commande client |
| `order.awaiting_cooperative` | Création effective de chaque sous-commande | `cooperative_admin` et `user` actifs de la coopérative | Database | Détail de la sous-commande |
| `order.confirmed` | Agrégation parent vers CONFIRMED | Client propriétaire | Database + Mail | Commande client |
| `order.confirmed_for_preparation` | Confirmation d'une sous-commande | `user` actif de la coopérative | Database | Détail de la sous-commande |
| `order.cooperative_response_overdue` | Échéance de réponse H+12 | `super_admin` affectés à la coopérative | Database | Détail de la sous-commande |
| `order.cooperative_response_escalated_to_root` | Échéance H+24 | `super_admin_root` actifs | Database | Détail de la sous-commande |
| `order.preparation_started` | Transition effective de la sous-commande vers PREPARING | Client propriétaire | Database | Ancre de la sous-commande |
| `order.ready_for_shipment` | Transition effective vers READY_FOR_SHIPMENT | Client propriétaire | Database | Ancre de la sous-commande |
| `delivery.mission.assigned` | Création ou première affectation d'une mission | Compte transporteur affecté, actif et vérifié | Database | Mission de livraison |
| `order.shipped` | Prise en charge réelle par le transporteur | Client propriétaire | Database + Mail | Ancre de la sous-commande |
| `order.delivered` | Livraison réelle confirmée par transporteur ou Root | Client propriétaire | Database + Mail | Ancre de la sous-commande |
| `order.customer_cancelled` | Annulation client autorisée d'une sous-commande | Client propriétaire | Database + Mail | Ancre de la sous-commande |
| `order.suborder_cancelled` | Annulation administrative Root | Client propriétaire | Database + Mail | Ancre de la sous-commande |
| `finance.invoice.issued` | Émission effective d'une facture après confirmation | Client propriétaire | Database + Mail | Facture |
| `finance.cod_receipt.partial_issued` | Reçu partiel émis après encaissement COD exact | Client propriétaire | Database | Reçu partiel |
| `finance.cod_receipt.final_issued` | Reçu final émis lorsque toutes les sous-commandes comptabilisées sont livrées ou exclues par annulation | Client propriétaire | Database | Reçu final |
| `inventory.stock_alert.triggered` | Publication de l'événement Inventory outbox | `cooperative_admin`, `user` de la coopérative et `super_admin` affectés | Database | Module Inventaire |
| `inventory.security_report.*` | Création, escalade, clôture ou réouverture du signalement | Root, `cooperative_admin` de la coopérative et `super_admin` affectés | Database | Signalements de sécurité |
| `media.incident.*` | Ouverture, transition ou réouverture d'un incident MEDIA | `super_admin_root` actif, vérifié et non verrouillé | Mail | Incident MEDIA |
| `media.security.private_access_denied` | Seuil d'accès privé suspect atteint | `super_admin_root` actif, vérifié et non verrouillé | Mail | Incidents MEDIA |
| `device_trust_revoked` | Révocation d'un appareil de confiance | Propriétaire du compte | Database + Mail | Notification informative, sans lien sensible |
| Nouvelle connexion appareil | Première détection d'un appareil | Propriétaire du compte | Mail | E-mail de sécurité |
| Vérification/changement e-mail, invitation, réinitialisation | Workflow Identity correspondant | Utilisateur concerné | Mail | Lien sécurisé exclusivement dans l'e-mail |

## 3. Corrections appliquées

### 3.1 Delivery — affectation du transporteur

- Ajout de `DeliveryMissionAssignedNotification`.
- Ajout de `DeliveryMissionAssignmentNotifier`.
- Notification déclenchée uniquement lorsqu'une mission est créée ou lorsqu'une mission non affectée reçoit son premier transporteur.
- Couverture des trois points d'affectation présents : listener de création, réconciliation des missions prêtes et création du compte transporteur global.
- Aucun envoi à un autre transporteur, à un client ou à un compte inactif, non vérifié, verrouillé ou dépourvu du rôle `delivery_carrier`.

### 3.2 Delivery → Finance — encaissement COD

Le flux transporteur existant publie `DeliveryCodCollected` après livraison et montant exact. Finance émet le reçu partiel, puis le reçu final lorsque les conditions de rapprochement sont satisfaites.

Correction Root : `DeliveryMissionService::markDeliveredByRoot` publie désormais le même événement après commit. Le rejeu d'une confirmation Root déjà livrée republie l'événement de façon idempotente afin de permettre la reprise si un listener Finance a échoué après le commit. Les reçus et notifications ne sont pas dupliqués grâce à `firstOrCreate` et à l'état `wasRecentlyCreated`.

Ajout de `CodReceiptIssuedNotification` : le client reçoit une notification Database pour chaque reçu partiel nouvellement créé et pour le reçu final nouvellement créé.

### 3.3 Finance — émission de facture

Ajout de `InvoiceIssuedNotification` Database, en complément de l'e-mail de facture existant. La table `finance_invoice_notification_dispatches` porte une contrainte unique sur `invoice_id` : une facture ne déclenche qu'une notification de cloche, même si l'événement est rejoué.

La réconciliation silencieuse d'une ancienne facture à l'ouverture de l'espace Finance n'est pas transformée en événement d'émission : elle ne génère pas de notification artificielle.

### 3.4 Orders — ciblage exact et doublon de préparation

- Les notifications `order.shipped` et `order.delivered` transmettent désormais l'identifiant et la référence de la sous-commande.
- Les notifications d'annulation client et Root pointent vers l'ancre exacte.
- Le contrôleur d'ouverture reconstruit aussi le lien exact pour les anciennes notifications qui contiennent déjà `order_id` et `cooperative_order_id`.
- Suppression de la notification parent `order.preparing` émise par l'agrégateur : le service de fulfillment émet déjà `order.preparation_started` par sous-commande. Cette suppression évite une notification ambiguë en double sur les commandes multi-coopératives.
- La notification envoyée à l'utilisateur chargé de préparer la commande exclut désormais les comptes inactifs, non vérifiés, verrouillés, les coopératives inactives et les rôles désactivés.

Les anciennes notifications de livraison qui ne contiennent aucun `cooperative_order_id` ne permettent pas de déterminer avec certitude la sous-commande historique. Elles restent donc sur la page parent plutôt que de deviner un identifiant.

### 3.5 Media / Identity — alertes de sécurité et révocation d'appareil

Les alertes MEDIA sont envoyées par e-mail uniquement aux comptes Root. Le routage a été renforcé pour exclure les comptes inactifs, non vérifiés, verrouillés ou dont le rôle Root est désactivé. Les empreintes d'acteur et d'adresse IP restent utilisées pour l'alerte d'accès privé ; aucun secret brut n'est ajouté à la notification.



`DeviceTrustRevokedNotification` utilisait déjà Database + Mail, mais son payload Database ne contenait ni titre ni message. La cloche affichait donc une notification peu explicite. Le payload contient maintenant un titre et un message informatifs, sans exposer de lien de sécurité ou de jeton.

Les liens de vérification d'e-mail, d'invitation et de réinitialisation de mot de passe restent exclusivement dans le canal Mail.

### 3.6 Escalades Orders — hygiène des destinataires

Les escalades H+12 et H+24 filtrent désormais les comptes actifs, vérifiés, non verrouillés, avec rôle actif. Le routage reste :
- H+12 : administrateurs supérieurs affectés à la coopérative ;
- H+24 : Root.

## 4. Matrice par rôle

| Rôle | Notifications métier pertinentes |
|---|---|
| `super_admin_root` | Escalades H+24 ; signalements de sécurité Inventory ; centre commun |
| `super_admin` | Escalades H+12 pour les coopératives affectées ; alertes de stock et sécurité Inventory pour les coopératives affectées ; centre commun |
| `cooperative_admin` | Nouvelle sous-commande à valider ; alertes de stock et sécurité de sa coopérative ; centre commun |
| `user` | Nouvelle sous-commande ; sous-commande confirmée à préparer ; alertes de stock de sa coopérative ; centre commun |
| `customer` | Cycle de vie de ses commandes/sous-commandes ; factures ; reçus COD ; sécurité de son propre compte ; centre commun |
| `delivery_carrier` | Nouvelle mission qui lui est affectée ; sécurité de son propre compte ; centre commun |

Les rôles ne reçoivent pas les notifications des autres parcours par simple appartenance au centre commun. L'accès au centre ne donne aucun droit supplémentaire sur les commandes, factures, stocks ou missions.

## 5. Contrôles de sécurité et d'idempotence

- Les notifications de commande sont adressées au client propriétaire de la commande.
- Les notifications Inventory sont limitées à la coopérative concernée et aux affectations explicites.
- Les notifications de mission sont adressées au seul compte transporteur affecté.
- Les reçus COD et factures sont adressés au client enregistré sur le document.
- Les dispatches de factures sont uniques par facture ; reçus et notifications sont conditionnés à la création effective du document.
- Les événements COD sont publiés après commit ; leur rejeu ne duplique pas les reçus.
- Les routes du centre exigent toujours authentification et session active ; chaque utilisateur ne voit et n'ouvre que ses propres notifications.
- Les liens vers les commandes précisent la sous-commande lorsque l'événement est propre à une sous-commande.
- Les liens de sécurité contenant des jetons ne sont pas copiés dans le centre Database.

## 6. Tests de régression ajoutés ou adaptés

- `tests/Feature/Domains/Delivery/DeliveryNotificationRoutingTest.php` : destinataire transporteur, canal Database, mission, destination exacte et idempotence.
- `tests/Feature/Domains/Delivery/DeliveryRootCodEventTest.php` : publication COD après commit sur confirmation Root et rejeu sans nouvelle transition physique.
- `tests/Feature/Domains/Finance/FinanceIssuanceTest.php` : notifications partielles/finales COD, notification facture, idempotence et routes des documents.
- `tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php` : ciblage exact de la sous-commande et absence de notification parent en double pendant la préparation.
- `tests/Feature/Domains/Orders/Services/CooperativeOrderResponseServiceTest.php` : exclusion des comptes inactifs, non vérifiés et verrouillés pour les notifications de préparation ; filtrage des escalades H+12/H+24 par affectation et état du compte.
- `tests/Feature/Domains/Notifications/NotificationCenterTest.php` : redirection des notifications historiques vers la bonne sous-commande et isolation du centre.
- `tests/Feature/Domains/Notifications/InternalNotificationCenterTest.php` : accès au centre et marquage lu pour les six rôles.
- `tests/Feature/Domains/Inventory/InventoryNotificationRoutingTest.php` : routage existant des alertes de stock et de sécurité, avec exclusions de rôles et comptes.
- `tests/Framework/Domains/Media/Services/MediaIncidentServiceTest.php` : exclusions des comptes Root inactifs, non vérifiés et verrouillés.
- `tests/Framework/Domains/Identity/Authentication/Services/DeviceTrustServiceTest.php` : contenu Database visible pour la révocation d'appareil.

## 7. Points restant à arbitrer ou à couvrir

- Les notifications de prise en charge/livraison ne sont pas envoyées aux comptes `cooperative_admin` ou `user` : le suivi opérationnel reste visible dans les commandes, tandis que les événements de livraison client sont notifiés au propriétaire. Si la coopérative doit recevoir un accusé de livraison, il faudra définir explicitement le destinataire et le besoin métier.
- Aucun événement de remboursement ou de reversement n'est notifié : ces workflows ne font pas partie de la V1 auditée.
- Les notifications d'e-mail de sécurité restent séparées du centre, à l'exception de la révocation d'appareil qui a déjà un événement Database sans lien sensible.
- Les notifications de Root/Super Admin sur les missions de livraison et les reçus COD ne sont pas ajoutées : Root dispose des écrans de supervision dédiés et les documents restent consultables selon les autorisations Finance existantes.
- Les notifications historiques qui n'ont pas d'identifiant de sous-commande ne peuvent pas être réparées par inférence.

## 8. Vérification locale requise

Les tests n'ont pas été exécutés dans l'environnement Laragon du développeur pendant cette intervention.

```bash
git pull origin feature/Marketplace
php artisan optimize:clear

php artisan test tests/Feature/Domains/Delivery/DeliveryNotificationRoutingTest.php
php artisan test tests/Feature/Domains/Finance/FinanceIssuanceTest.php
php artisan test tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php
php artisan test tests/Feature/Domains/Orders/Services/CooperativeOrderResponseServiceTest.php
php artisan test tests/Feature/Domains/Notifications/NotificationCenterTest.php
php artisan test tests/Feature/Domains/Inventory/InventoryNotificationRoutingTest.php

php vendor/bin/pint --test
php artisan test
```

Aucun merge dans `main`.


## Addendum — statut de validation — 7 décembre 2026

La suite complète `php artisan test` est rapportée verte par l'utilisateur sur Laragon. Cette validation automatise les assertions présentes dans le dépôt ; elle ne prouve pas la délivrabilité SMTP réelle, l'absence de rebonds, la délivrance en production, ni la recette visuelle de tous les liens de notification. Ces contrôles restent dans la checklist de release.


## Addendum de synchronisation — 7 décembre 2026

La matrice du 3 décembre reste un instantané événementiel. Les événements Delivery, Finance et Inventory actuels sont décrits dans docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md : mission transporteur assignée, facture émise, reçus COD partiel/final, alertes stock et rapports de sécurité. La classe NotificationCenterController est un centre Laravel database notifications ; les dispatchers Inventory sont enregistrés par IdentityServiceProvider, pas par un NotificationsServiceProvider.
