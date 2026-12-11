# Audit technique — cycle de vie Orders V1

- **Branche :** `feature/Marketplace`
- **Révision auditée :** `6914b140c8a402c350d24f2e7e6d139c32660cc2` (base de l'audit statique initial ; complété depuis)
- **Périmètre :** Sales → Orders → Inventory → Delivery → Finance
- **Statut :** audit ciblé historique du cycle d'annulation client et des transitions Sales→Orders→Inventory→Delivery→Finance ; référence technique globale actuelle : `ORDERS_V1_IMPLEMENTATION_AUDIT.md`.

## 1. Décisions fonctionnelles appliquées

- Le client peut annuler une sous-commande uniquement tant que son statut est `awaiting_cooperative`.
- Dès qu'une coopérative, un `super_admin` affecté ou le `super_admin_root` a confirmé/refusé, l'annulation client est interdite.
- Le motif client est obligatoire.
- En multi-coopératives, l'annulation cible une sous-commande ; les autres sous-commandes continuent leur propre cycle.
- Les frais de livraison et les totaux de la commande globale sont recalculés à partir des sous-commandes restantes ; les snapshots des sous-commandes annulées ne sont pas réécrits.
- La sous-commande annulée et ses lignes actives sont conservées et historisées ; aucune suppression physique.
- L'annulation avant décision ne libère pas de réservation Inventory : aucune réservation ne doit exister avant confirmation.

## 2. Audit fichier par fichier

### Orders

| Fichier | Responsabilité vérifiée | Résultat / écart |
|---|---|---|
| `app/Domains/Orders/Models/Order.php` | Commande globale, totaux, adresse et snapshots, statut, annulation | Modèle présent ; champs globaux d'annulation déjà disponibles. |
| `app/Domains/Orders/Models/CooperativeOrder.php` | Sous-commande par coopérative, échéances, décisions | Modèle présent ; statuts et horodatages d'escalade présents. |
| `app/Domains/Orders/Models/OrderItem.php` | Lignes et snapshots historiques | Modèle présent ; annulation logique des lignes prise en charge. |
| `app/Domains/Orders/Models/OrderStatusHistory.php` | Historique append-only des transitions | Supporte motif, acteur, rôle, métadonnées et date. |
| `app/Domains/Orders/Services/OrderCreationService.php` | Création multi-coopératives | Crée la commande globale et les sous-commandes ; pas de réservation au checkout ; stock revalidé dans la transaction. |
| `app/Domains/Orders/Services/OrderCheckoutService.php` | Adaptateur du contrat checkout | Implémente `OrderCheckoutCreator` et délègue à OrderCreationService. |
| `app/Domains/Orders/Services/CooperativeOrderResponseService.php` | Confirmation/refus, substitution, réservation | Réserve toutes les lignes avant confirmation ; refus et décisions administratives motivés ; verrouillage transactionnel. |
| `app/Domains/Orders/Services/CooperativeOrderEscalationService.php` | Alertes H+12/H+24 | Notifications idempotentes et journalisées ; ne modifie pas le statut en attente. |
| `app/Domains/Orders/Services/CooperativeOrderFulfillmentService.php` | Préparation et prêt à expédier | Transitions sous-commande confirmée → préparation → prête ; appelle désormais l'agrégateur global. Aucune transition transport/livraison V1 n'est encore raccordée. |
| `app/Domains/Orders/Services/OrderSafetyHoldService.php` | Blocage de sécurité et annulation administrative | Distinct de l'annulation client ; libération/restauration Inventory selon décision de sécurité. |\n| `app/Domains/Orders/Services/OrderStatusAggregationService.php` | Agrégation commande globale | Centralise les statuts préparation, expédition partielle/totale et livraison complète ; appelé après décision, annulation client et transition de préparation. |
| `app/Domains/Orders/Http/Controllers/CooperativeOrderController.php` | Inbox et actions coopératives/admin | Scopes par rôle et coopérative ; routes distinctes pour root. |
| `app/Domains/Orders/Http/Controllers/CustomerOrderHistoryController.php` | Historique client | Liste et détail limités au propriétaire ; endpoint d'annulation client ajouté. |
| `app/Domains/Orders/Notifications/CooperativeOrderWorkflowNotification.php` | Notifications workflow | Canal base de données pour notifications coopératives. |
| `app/Domains/Orders/Notifications/CustomerOrderCancelledNotification.php` | Confirmation d'annulation au client | Notification base de données + email en file d'attente. |
| `app/Domains/Orders/Providers/OrdersServiceProvider.php` | Binding contrats et événements | Enregistre le contrat checkout et écoute l'événement Inventory de sécurité. |
| `routes/web.php` | Frontières HTTP | Routes customer protégées par auth, session active, rôle customer et contrôle de compte ; route POST d'annulation ajoutée. |
| `resources/views/customer/orders/show.blade.php` | Présentation client | Formulaire de motif affiché uniquement pour une sous-commande en attente. |
| `tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php` | Isolation client et annulation | Tests d'annulation ajoutés ; exécution locale encore requise. |

### Sales → Orders

| Fichier | Liaison | Résultat |
|---|---|---|
| `app/Domains/Sales/Services/SalesCheckoutService.php` | Consomme `OrderCheckoutCreator`, `OrderCheckoutData`, Inventory, Delivery, Products, Cooperatives et Localization via contrats | Dépendances explicites par interfaces/DTO ; ne crée pas directement de modèles Orders. |
| `app/Domains/Orders/Contracts/OrderCheckoutCreator.php` | Contrat consommé par Sales | Frontière publique présente. |
| `app/Domains/Orders/DTOs/OrderCheckoutData.php` | DTO du checkout | Données transmises au domaine Orders sans exposer ses modèles internes. |
| `app/Domains/Orders/Providers/OrdersServiceProvider.php` | Binding `OrderCheckoutCreator → OrderCheckoutService` | Liaison présente. |
| `app/Domains/Orders/Services/OrderCheckoutService.php` | Adaptateur vers OrderCreationService | Liaison présente. |

### Orders ↔ Inventory

| Fichier | Liaison | Résultat |
|---|---|---|
| `app/Domains/Inventory/Contracts/InventoryReservationManager.php` | API publique de réservation/consommation/libération | Contrat présent ; références Orders sous forme d'identifiants logiques. |
| `app/Domains/Inventory/Services/Reservations/InventoryReservationService.php` | Implémentation de réservation | Ne dépend pas des modèles privés Orders ; verrouille les stocks, contrôle l'idempotence et réserve toutes les lignes ou échoue. |
| `app/Domains/Inventory/Providers/InventoryServiceProvider.php` | Binding du contrat Inventory | Binding présent. |
| `app/Domains/Orders/Services/CooperativeOrderResponseService.php` | Appel Inventory à la confirmation | Orders appelle le contrat Inventory dans sa transaction de confirmation. |
| `app/Domains/Orders/Listeners/HandleInventoryDomainEvent.php` | Consommation d'événement Inventory | Écoute les révocations d'autorisation de quarantaine et demande un blocage de sécurité Orders via contrat partagé. |

### Sales → Delivery

| Fichier | Liaison | Résultat |
|---|---|---|
| `app/Domains/Delivery/Contracts/DeliveryQuoteProvider.php` | Contrat public de devis | Présent. |
| `app/Domains/Delivery/Providers/DeliveryServiceProvider.php` | Binding du devis | Présent. |
| `app/Domains/Sales/Services/SalesCheckoutService.php` | Devis au checkout | Intégration présente ; le devis n'est pas une expédition ni une mission de transport. |

### Finance

| Fichier | Responsabilité | Résultat |
|---|---|---|
| `app/Domains/Finance/README.md` | État du domaine | Domaine documentaire uniquement ; pas de modèle, migration, service, route ou test Finance V1 identifié dans l'arbre audité. |
| `docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md` | Spécification | COD, facturation, commissions, transferts et reversements décrits ; implémentation absente. |
| `docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md` | Règles financières de référence | Une facture unique par commande globale est en tension avec la numérotation et les droits par coopérative. Arbitrage nécessaire avant schéma. |

## 3. Implémentation ajoutée pour l'annulation client

Fichiers ajoutés/modifiés :
- `app/Domains/Orders/Services/CustomerOrderCancellationService.php`
- `app/Domains/Orders/Notifications/CustomerOrderCancelledNotification.php`
- `app/Domains/Orders/Http/Controllers/CustomerOrderHistoryController.php`
- `routes/web.php`
- `resources/views/customer/orders/show.blade.php`
- `tests/Feature/Domains/Orders/CustomerOrderHistoryTest.php`

Le service verrouille la sous-commande puis la commande globale, dans le même ordre que le flux de décision coopératif, afin de sérialiser une confirmation et une annulation concurrentes. Il vérifie le propriétaire client et le statut encore en attente, annule logiquement les lignes, écrit l'historique, recalcule les montants restants en centimes entiers et notifie le client ainsi que les administrateurs de la coopérative.

## 4. Écarts bloquants avant clôture Orders V1

1. **Transport/livraison :** le domaine Delivery ne pilote pas encore les transitions `SHIPPED` / `DELIVERED`. L'agrégateur est prêt à recalculer ces états dès que les événements de livraison V1 seront raccordés.
2. **Finance V1 absent :** factures et encaissements COD non implémentés.
3. **Facture :** choisir entre facture unique globale avec allocations/sections coopératives, ou facture par sous-commande. Le choix impacte numérotation, permissions, PDF et annulation.
4. **Delivery :** mission transporteur, acceptation, collecte, preuve de remise et événement de livraison non implémentés ; ces transitions ne doivent pas être simulées dans Orders.
5. **Tests :** les tests ajoutés à CustomerOrderHistoryTest doivent être exécutés localement ; ensuite tests Orders ciblés, suite complète et Pint.

## 5. Hors V1 confirmé

- Propositions de réduction/remplacement et réponse client : V2.
- Refus à la livraison et retours : V2.
- Remboursements : V2.


## 6. Règle d'agrégation validée et implémentée

Règle validée par l'utilisateur le 25 novembre 2026 :

- `PREPARING` : au moins une sous-commande est en préparation ou prête à expédier, tant qu'aucune sous-commande active n'est expédiée.
- `PARTIALLY_SHIPPED` : au moins une sous-commande active est expédiée/livrée, mais pas toutes.
- `SHIPPED` : toutes les sous-commandes exécutables sont expédiées ou livrées.
- `COMPLETED` : toutes les sous-commandes exécutables sont livrées.
- Les sous-commandes refusées et annulées sont exclues du calcul de progression logistique.
- L'agrégateur est centralisé dans `OrderStatusAggregationService` et appelé après les décisions coopératives/administratives, l'annulation client et les transitions de préparation.
- Les transitions réelles `SHIPPED` et `DELIVERED` restent à fournir par le domaine Delivery ; aucun faux événement de livraison n'est créé par Orders.

Un test Feature couvre les étapes préparation, expédition partielle, expédition complète et livraison complète. Son exécution locale est requise avant validation finale.


## 7. Rectification de l'état du code — 2 décembre 2026

Cet audit initial contient des constats désormais obsolètes. Depuis sa révision initiale, les intégrations Orders ↔ Inventory, Orders ↔ Delivery et Orders ↔ Finance ont été développées. Les missions Delivery par sous-commande, le picking, la confirmation de livraison, l'encaissement COD exact, les factures et reçus COD sont présents dans la branche. Les écrans et routes Root existent également.

Le Root peut intervenir immédiatement sur une sous-commande en attente avec motif obligatoire. L'annulation Root cible uniquement la sous-commande affichée. Le panneau « Intervention administrative » est placé avant « Intervention Root — sous-commande ». La confirmation Root passe par le service de décision Orders ; la préparation et le prêt à expédier utilisent le workflow de fulfillment ; la confirmation exceptionnelle de livraison requiert une mission existante et le montant COD exact.

La transition directe Root vers `SHIPPED`, les retours (`RETURNED`) et les remboursements sont hors V1. Le statut de la commande parent est agrégé depuis ses sous-commandes.

Les sections antérieures décrivant Finance comme absent, Delivery comme non raccordé ou les routes/vues comme absentes doivent être lues comme photographie de l'audit initial, et non comme état actuel. État courant : `docs/IMPLEMENTATION_STATUS_2026-12-02.md`. Tests et contrôles locaux restent à exécuter.


## Rectification de l'état du code — 2 décembre 2026

Cet audit initial contient des constats désormais historiques. Orders ↔ Inventory, Orders ↔ Delivery et Orders ↔ Finance sont maintenant raccordés dans la branche. Les missions Delivery par sous-commande, picking, confirmation de livraison, COD exact, factures et reçus COD sont présents. Les routes et vues Root existent.

Root peut intervenir immédiatement sur une sous-commande en attente avec motif obligatoire. L'annulation Root cible uniquement la sous-commande affichée. Le panneau « Intervention administrative » précède « Intervention Root — sous-commande ». La confirmation Root passe par le service de décision Orders ; préparation et prêt à expédier utilisent le fulfillment ; la confirmation exceptionnelle de livraison requiert une mission existante et le montant COD exact.

La transition Root directe vers `SHIPPED`, les retours (`RETURNED`) et remboursements sont hors V1. Le statut parent est agrégé depuis les sous-commandes. Les anciens constats indiquant Finance absent, Delivery non raccordé ou routes/vues absentes décrivent l'audit initial uniquement. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`. Tests locaux à exécuter.


## Addendum de concordance avec le code — 7 décembre 2026

La cartographie actuelle est publiée dans docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md. Précisions : l'annulation par le client est permise uniquement tant que la sous-commande est awaiting_cooperative ; après décision coopérative, le workflow client V1 refuse l'annulation. OrderChangeProposal existe comme modèle/enums mais aucun service, contrôleur ou parcours client complet n'est livré dans le domaine courant. Le statut RETURNED existe sans constituer à lui seul un workflow de retour. Les remplacements, retours et remboursements restent V2 jusqu'à implémentation complète.


## Addendum lifecycle — agrégation canonique

L'annulation de sécurité réutilise désormais OrderStatusAggregationService ; le deuxième calcul partiel de statut parent a été supprimé. Le service d'agrégation accepte un acteur null pour les transitions système et écrit actor_role=system. Voir le test OrderSafetyHoldServiceTest.


## Addendum cancellation — effets cohérents

Les annulations Customer, Root et Safety utilisent maintenant OrderItemCancellationService et OrderTotalsAggregationService. Les lignes actives sont annulées avec motif et acteur ; les totaux parent sont recalculés sur les sous-commandes restantes. Root et Safety émettent CooperativeOrderCancelled après commit pour Finance et notifient le customer.


## Synchronisation avec l'audit Orders courant — 7 décembre 2026

Ce document conserve le détail de l'annulation client et des correctifs de totaux/holds. Pour l'inventaire complet des 54 fichiers PHP, des 8 tests Feature, des statuts, permissions Root/H+12/H+24, de la livraison et des propositions de changement non implémentées, consulter `ORDERS_V1_IMPLEMENTATION_AUDIT.md`. Les propositions de réduction/remplacement restent non livrées malgré le modèle et les enums.


## Synchronisation avec le code Orders courant — 7 décembre 2026

Les anciens paragraphes qui indiquent que Delivery et Finance ne sont pas raccordés sont des snapshots historiques et sont remplacés par l'audit technique courant. Les transitions Delivery shipped/delivered, missions, COD, factures et reçus sont raccordés. Les statuts RETURNED et OrderChangeProposal ne constituent pas un workflow V1 : propositions réduction/remplacement, retours et remboursements restent non livrés. La référence complète est ORDERS_V1_IMPLEMENTATION_AUDIT.md.

## Correction du moment de sortie de stock — 9 décembre 2026

La transition canonique `preparing → ready_for_shipment` consomme désormais la réservation Inventory avant de publier `CooperativeOrderReadyForShipment`. La création de mission Delivery intervient après commit. Si la consommation échoue (stock compté/verrouillé ou réservation non valide), la transaction annule la transition et la sous-commande reste en préparation. Le picking transporteur ne crée plus de deuxième sortie de stock : il rejoue une consommation idempotente, sans mouvement si la réservation a déjà été consommée au passage prêt à livrer. Le mécanisme ne consomme réellement que les anciennes missions dont la réservation est encore active, puis confirme le transfert physique et passe la sous-commande à `shipped`. La confirmation directe Root reste idempotente pour les anciennes missions.

La résolution d'un hold de sécurité utilise `InventoryReservationManager::cancelForSafety` afin de libérer les réservations actives ou restaurer le stock déjà consommé. Cela évite qu'un passage au statut prêt à livrer laisse une annulation de sécurité sans retour de stock.
