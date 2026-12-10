# Orders V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des modèles, enums, services, événements, contrats, provider, migrations et 8 tests Feature ; QA complète des écrans et du flux Delivery à poursuivre

## 1. Responsabilité

Orders possède les commandes, sous-commandes coopératives, lignes commandées, snapshots commerciaux, états commerciaux, historique des transitions, propositions de modification (modèle), délais de réponse, annulation, holds de sécurité et orchestration de confirmation/réservation.

Sales possède les paniers et tentatives de checkout. Products possède les produits et variantes. Inventory possède les stocks et réservations physiques. Delivery possède les missions et preuves de livraison. Finance possède factures et paiements/COD. Orders conserve le statut commercial et les snapshots de commande.

## 2. Modèle de commande

- Order : commande client, référence, statut agrégé, devise, payment_method, sous-totaux, frais livraison, total, snapshot d'adresse, snapshot livraison, dates, clé/hash d'idempotence checkout et coopératives exclues par disponibilité.
- CooperativeOrder : sous-commande par coopérative, référence, statut, montants, snapshot du devis, deadline de réponse, alertes H+12/H+24, confirmation/refus, motifs et champs d'annulation de sécurité.
- OrderItem : ligne commerciale avec product_id/variant_id, snapshot produit, quantité, unité, prix, taux/montant de taxe, sous-total/total et état.
- OrderStatusHistory : historique polymorphique des transitions, acteur, rôle, motif, metadata et date.
- OrderSafetyHold : hold associé à une sous-commande, source, motif, statut, résolution et acteurs.
- OrderChangeProposal : modèle de proposition de modification, quantité de remplacement ou produit/variante de remplacement, statut et deadline client.

Les prix et totaux sont décimaux à deux chiffres ; la quantité est stockée DECIMAL:3 pour compatibilité, mais SalesCheckoutService exige des quantités entières positives. Les snapshots conservent l'état commercial au moment de l'achat ; les modifications ultérieures du catalogue ne doivent pas réécrire la commande passée.

## 3. Statuts

OrderStatus : awaiting_cooperatives, partially_confirmed, confirmed, partially_refused, refused, preparing, partially_shipped, shipped, completed, partially_cancelled, cancelled.

CooperativeOrderStatus : awaiting_cooperative, confirmed, refused, expired, preparing, ready_for_shipment, shipped, delivered, returned, cancelled.

OrderItemStatus : active, cancelled, replaced.

Le statut Order est agrégé à partir des sous-commandes par OrderStatusAggregationService ; il ne doit pas être arbitrairement édité. RootOrderStatusOverrideService n'autorise que l'annulation globale et la propage aux sous-commandes éligibles ; les autres statuts globaux sont calculés.

## 4. Checkout et création

OrderCreationService :
- prévisualise les articles et vérifie produits/variantes, coopératives actives et disponibilité Inventory ;
- n'expose pas au client les quantités physiques ou réservées ;
- crée un Order et une CooperativeOrder par coopérative ;
- stocke les snapshots d'adresse, livraison, produit, variante, prix et ligne ;
- protège la création par idempotency key + request hash ;
- conserve les coopératives exclues pour indisponibilité selon la réponse de checkout.

OrderCheckoutService implémente OrderCheckoutCreator et reçoit OrderCheckoutData de Sales. Le checkout n'effectue pas de réservation Inventory : il vérifie la disponibilité et enregistre la commande ; la réservation physique est créée au moment de la confirmation coopérative.

## 5. Décision coopérative et délais

CooperativeOrderResponseService :
- cooperative_admin de la coopérative confirme ou refuse sa sous-commande ; refus avec motif obligatoire ;
- super_admin affecté peut intervenir après l'expiration de la fenêtre de réponse ;
- super_admin_root peut intervenir dans son workflow d'administration ;
- toute décision administrative sur la coopérative exige un motif ;
- confirmation et réservation Inventory sont atomiques dans le workflow ;
- refus ne réserve pas de stock.

CooperativeOrderEscalationService ne modifie pas le statut de sous-commande :
- H+12 : notifie le super_admin affecté ;
- H+24 : escalade vers Root ;
- les timestamps empêchent les notifications répétées.

Le workflow de préparation est séparé : CooperativeOrderFulfillmentService fait confirmed → preparing → ready_for_shipment. Les transitions sont transactionnelles, vérifient le statut précédent et enregistrent l'historique.

## 6. Annulation, intervention Root et sécurité

CustomerOrderCancellationService permet au client propriétaire d'annuler une sous-commande uniquement tant qu'elle est awaiting_cooperative ; le motif est obligatoire. Une fois la coopérative décidée, le client ne peut pas utiliser ce parcours V1.

RootOrderStatusOverrideService autorise l'annulation globale motivée et traite les sous-commandes éligibles, réservations et notifications. Il n'offre pas de modification arbitraire du statut global.

OrderSafetyHoldService implémente OrderSafetyHoldManager :
- raiseHold : crée un hold sur la sous-commande depuis une source (ex. rapport Inventory) ;
- resolveHold : résolution motivée et auditée ;
- assertCanShip : empêche l'expédition si un hold actif existe ;
- assertSecurityReportCanReopen : bloque la réouverture de rapports liés à une sous-commande déjà expédiée/livrée/retournée selon V1.

Le listener HandleInventoryDomainEvent transforme la révocation d'une autorisation de vente en quarantaine en hold de sécurité sur les sous-commandes concernées. Inventory n'écrit pas le statut Orders.

## 7. Propositions de modification et retours

OrderChangeProposal, OrderChangeProposalStatus, OrderChangeProposalType et OrderItemStatus::REPLACED existent dans le code. Dans l'arbre courant, aucun service, contrôleur ou parcours client complet de proposition/acceptation/remplacement n'est présent dans Orders. La présence du modèle ne prouve pas la livraison du workflow. Les réductions, remplacements, refus client, retours et remboursements restent à traiter comme fonctionnalités V2 tant que les services/transactions/écrans ne sont pas livrés.

CooperativeOrderStatus::RETURNED existe comme valeur de statut, mais la présence de cette valeur ne constitue pas à elle seule un flux de retour livré.

## 8. Liaisons inter-domaines

| Domaine | Contrat / événement | Rôle |
|---|---|---|
| Sales | OrderCheckoutCreator / OrderCheckoutData | Sales transmet le panier validé, snapshot d'adresse, devis et idempotency key |
| Products | CheckoutCatalog / CheckoutProductData | résolution du produit/variante/prix/unité au checkout |
| Cooperatives | CooperativeStatusReader | vérification d'état actif et de périmètre |
| Inventory | InventoryCheckoutAvailabilityReader | pré-évaluation sans réservation au checkout |
| Inventory | InventoryReservationManager | réserver à confirmation, consommer/libérer selon les transitions |
| Inventory → Orders | InventoryDomainEvent | listener crée un safety hold après révocation d'autorisation de quarantaine |
| Delivery | ReadyForShipmentSuborderReader, OrderDeliveryDetailsReader, OrderDeliveryStatusUpdater | expose les sous-commandes prêtes, snapshots et mises à jour de livraison |
| Finance | CooperativeOrderConfirmedForInvoicing | déclenche l'émission de facture après confirmation |
| Finance | CooperativeOrderCancelled / CooperativeOrderDecisionRecorded | finalisation des reçus COD selon décisions/annulations |
| Identity | User, notifications | client, acteurs coopératifs, super_admin et Root |
| Audit | AuditWriter | traçabilité des décisions, annulations et holds |

Les modèles Order/CooperativeOrder exposent des relations vers les domaines consommateurs (ex. DeliveryMission) ; ces relations Eloquent directes sont un couplage du monolithe hybride à documenter, pas un transfert de propriété.

## 9. Notifications et migrations

OrdersServiceProvider lie OrderCheckoutCreator, ConfirmedCooperativeOrderInvoiceSnapshotReader, OrderDeliveryStatusUpdater, ReadyForShipmentSuborderReader, OrderDeliveryDetailsReader et OrderSafetyHoldManager. Il charge ses migrations et écoute InventoryDomainEvent.

Les migrations Orders sont sous app/Domains/Orders/Database/Migrations ; la création initiale des tables marketplace_orders reste dans database/migrations. Les migrations ajoutent checkout idempotency, safety holds, safety cancellation, snapshots de devis, payment_method et timestamps d'escalade.

Notifications présentes : CooperativeOrderWorkflowNotification, CustomerOrderCancelledNotification, CustomerOrderLifecycleNotification, OrderPreparationStartedNotification, OrderReadyForShipmentNotification.

## 10. Tests et interface

L'arbre contient 5 tests Feature Orders : contrôleur coopératif, historique client, réponse coopérative, checkout et création. Les vues incluent commandes client, sous-commandes coopératives et dashboard Root. L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 ; aucun nouveau résultat d'exécution n'est affirmé pour cette cartographie.

À vérifier en navigateur : client voit uniquement ses commandes, cooperative_admin voit uniquement les sous-commandes de sa coopérative, super_admin voit ses coopératives affectées, Root voit l'ensemble ; raccourcis, motifs obligatoires, délais, notifications, factures et holds.

## 11. Écarts et contrôles ouverts

1. Parcourir chaque route, Form Request, Policy, contrôleur et vue pour confirmer la matrice de rôle et l'absence d'accès croisé aux sous-commandes.
2. Vérifier que confirmation Orders et réservation Inventory sont dans la même transaction et que les notifications/events ne partent qu'après commit.
3. Vérifier la consommation Inventory à la livraison effective, libération sur refus/annulation et traitement d'une livraison partielle.
4. Vérifier les délais H+12/H+24 avec timezone, commandes planifiées et idempotence des escalades.
5. Vérifier le workflow des safety holds, en particulier l'empêchement de l'expédition et la résolution manuelle.
6. Vérifier que les snapshots produit/prix/adresse/devis/frais restent stables après modification des ressources sources.
7. Implémenter ou documenter comme V2 le cycle OrderChangeProposal et les retours/remplacements/remboursements ; ne pas annoncer ces fonctionnalités comme disponibles sur la seule présence des modèles/enums.
8. Confirmer la cohérence Finance/COD après annulation globale, refus coopératif et safety cancellation.
9. Vérifier les exports/PDF/invoices à travers le contrat Finance, sans dupliquer la logique de facture dans Orders.

## 12. Références et épuration

- Ce rapport est la cartographie du code Orders et de ses dépendances.
- ORDERS_V1_LIFECYCLE_AUDIT.md reste le document de cycle de vie ciblé.
- SALES_V1_SPECIFICATION.md et SALES_DEPENDENCY_AUDIT.md restent les références du panier/checkout.
- DELIVERY_V1_SPECIFICATION.md reste la référence de mission et livraison.
- FINANCE_V1_SPECIFICATION.md reste la référence facture/paiement/COD.

Les règles communes ne doivent plus être copiées en entier dans chaque document ; chaque domaine conserve son propre workflow et référence les contrats. Aucune commande, sous-commande, ligne ou historique n'a été supprimé.


## 13. Correctif d'agrégation après annulation de sécurité — 7 décembre 2026

### Défaut détecté

OrderSafetyHoldService possédait une deuxième implémentation privée de l'agrégation du statut parent. Cette version ne traitait que confirmed/refused/cancelled/expired et ignorait preparing, ready_for_shipment, shipped et delivered. Exemple : une commande parent partiellement expédiée avec une sous-commande SHIPPED et une autre PREPARING annulée pour sécurité était recalculée PARTIALLY_CANCELLED, alors que la sous-commande restante est déjà SHIPPED et que le statut parent correct est SHIPPED.

### Correctif publié

- Suppression de l'agrégateur dupliqué dans OrderSafetyHoldService.
- Réutilisation de OrderStatusAggregationService::refresh après l'annulation sécurité.
- OrderStatusAggregationService accepte désormais un acteur User nullable ; null signifie acteur système, avec actor_id null et actor_role system dans l'historique.
- Une agrégation système ne déclenche pas de notification utilisateur « commande confirmée ».
- Nouveau test OrderSafetyHoldServiceTest : une commande parent PARTIALLY_SHIPPED avec sous-commandes SHIPPED + PREPARING devient SHIPPED après annulation sécurité de la seconde ; libération de réservation et historique système vérifiés.

Ce correctif centralise les règles de statut parent dans une seule méthode. Test local à exécuter.

## 14. Contrôles ouverts

1. Exécuter OrderSafetyHoldServiceTest et toute la suite Orders.
2. Vérifier que l'annulation sécurité n'est possible qu'avant expédition et libère la réservation de façon idempotente.
3. Vérifier que le contrôle active hold est exécuté dans la transaction Delivery qui prend en charge l'expédition.
4. Vérifier les transitions Root, notamment les effets sur Delivery et Inventory.
5. Vérifier les notifications déclenchées après commit, les événements prêts à expédier et la reprise après échec queue.
6. Confirmer les statuts globaux pour toutes les combinaisons de sous-commandes, y compris livré/expédié/préparation + refus/annulation/expiration.



## 15. Épuration des effets de cancellation — 7 décembre 2026

### Défauts corrigés

Les trois voies d'annulation (customer, Root, safety hold) n'utilisaient pas la même implémentation :
- Customer marquait les OrderItems actifs comme cancelled et recalculait les totaux parent.
- Root annulait la sous-commande sans annuler les OrderItems et sans recalculer les totaux parent.
- Safety hold faisait de même ; en plus, il n'émettait pas CooperativeOrderCancelled vers Finance et ne notifiait pas le customer.

Cela pouvait laisser des lignes affichées actives sous une sous-commande annulée, conserver un total parent incluant des lignes annulées et ne pas finaliser le reçu COD après une annulation de sécurité.

### Refactoring publié

- OrderItemCancellationService centralise le passage des lignes actives à CANCELLED avec cancelled_at, cancellation_reason et updated_by ; il exige une transaction active.
- OrderTotalsAggregationService centralise le recalcul des totaux parent à partir des sous-commandes non annulées/refusées/expirées, en arithmétique cents exacte ; il exige une transaction active.
- CustomerOrderCancellationService réutilise les deux services au lieu de garder son propre bloc de calcul.
- RootOrderStatusOverrideService annule maintenant les lignes actives, recalcule les totaux, agrège le statut et émet CooperativeOrderCancelled après commit vers Finance ; il notifie le customer.
- OrderSafetyHoldService annule aussi les lignes, recalcule les totaux, agrège le statut via OrderStatusAggregationService, émet CooperativeOrderCancelled après commit vers Finance et notifie le customer.
- RootOrderStatusOverrideService injecte maintenant OrderStatusAggregationService au lieu d'utiliser app() directement.

Tests ajoutés :
- RootOrderStatusOverrideServiceTest : annulation Root, lignes, totaux à zéro, événement Finance et notification customer.
- OrderSafetyHoldServiceTest : annulation sécurité d'une sous-commande, lignes annulées, totaux des sous-commandes restantes, statut parent SHIPPED, libération de réservation, événement Finance et notification customer.

Ces tests doivent être exécutés localement après pull.

## 16. Références canoniques

- OrderItemCancellationService : état des lignes annulées.
- OrderTotalsAggregationService : totaux parent recalculés.
- OrderStatusAggregationService : statut global.
- CooperativeOrderCancelled : clôture/ajustement Finance après commit.
- CustomerOrderLifecycleNotification : notification customer après commit.

Ne pas recopier ces calculs dans les contrôleurs ou d'autres services.


## Addendum Orders / Delivery — 7 décembre 2026

Les transitions shipped/delivered appellent OrderSafetyHoldManager::assertCanShip dans la transaction de livraison ; un hold actif bloque la transition et fait annuler la consommation de réservation. ReadyForShipmentSuborderQueryService exclut les sous-commandes avec hold actif lors de la réconciliation Delivery. Le test OrderDeliveryStatusUpdateServiceTest couvre le refus de transition.


## 14. Audit détaillé des workflows, permissions et liaisons — 7 décembre 2026

### Statuts métier réellement définis

- Order : awaiting_cooperatives, partially_confirmed, confirmed, partially_refused, refused, preparing, partially_shipped, shipped, completed, partially_cancelled, cancelled.
- CooperativeOrder : awaiting_cooperative, confirmed, refused, expired, preparing, ready_for_shipment, shipped, delivered, returned, cancelled.
- OrderItem : active, cancelled, replaced.
- OrderChangeProposal : pending_customer, accepted, refused, expired, cancelled ; types quantity_reduction et product_replacement.

La présence d'Enums et du modèle OrderChangeProposal ne signifie pas que les propositions de réduction/remplacement sont livrées : aucun service, contrôleur ou route de proposition/acceptation client n'a été identifié au HEAD audité. Les retours et le statut returned sont également des capacités candidates/V2, non un workflow V1 opérationnel.

### Décision coopérative et réservation

- À la création, chaque CooperativeOrder reçoit response_deadline_at = created_at + 12 h.
- cooperative_admin de la coopérative propriétaire peut confirmer/refuser avant échéance ; refus avec motif obligatoire. Le rôle user est en lecture seulement.
- super_admin affecté peut décider au nom de la coopérative seulement après H+12, avec motif. super_admin_root peut intervenir immédiatement, avec motif.
- L'escalade planifiée `orders:escalate-overdue-cooperative-orders` tourne chaque minute : notification au super_admin affecté à H+12 puis Root à H+24 ; elle ne change pas le statut.
- Confirmation : Orders réserve atomiquement toutes les lignes via InventoryReservationManager, avec `retainUntilFulfillment: true`. Une réservation partielle n'est pas conservée ; en cas d'insuffisance, la sous-commande reste awaiting_cooperative.
- Préparation : confirmed → preparing → ready_for_shipment. Les contrôles de périmètre autorisent Root, super_admin affecté et cooperative_admin selon la méthode ; user ne réalise pas ces mutations.
- Les états parent sont agrégés depuis les sous-commandes par OrderStatusAggregationService, pas définis librement par le client ou les contrôleurs.

### Annulation, hold de sécurité et Root

- Le client annule uniquement une sous-commande awaiting_cooperative, avec motif ; après décision coopérative, annulation client refusée.
- Root ne peut pas imposer arbitrairement un statut parent : seule l'annulation globale est propagée aux sous-commandes encore annulables ; les sous-commandes shipped/delivered/returned ne sont pas réécrites.
- Root peut annuler une sous-commande via le workflow Root ; confirmer/refuser en attente ; lancer préparation ; déclarer prête à expédier ; marquer livrée seulement via DeliveryMissionService avec montant COD collecté et motif. Les autres transitions ne sont pas disponibles.
- Un hold actif empêche l'expédition dans la même transaction Delivery. Résolution autorisée pour Root, super_admin affecté et cooperative_admin propriétaire, sous permission `orders.safety_holds.resolve`, décision resume/cancel et motif. Après shipped/delivered/returned, la résolution est refusée.
- La révocation d'une autorisation de vente en quarantaine émet InventoryDomainEvent ; HandleInventoryDomainEvent demande à Orders de lever un hold sur les sous-commandes confirmées/en préparation/prêtes.
- L'annulation de sécurité libère la réservation, annule les lignes actives, recalcule les totaux, agrège le statut parent, journalise et notifie ; Finance reçoit CooperativeOrderCancelled après commit.

### Livraison, Finance et snapshots

- Orders expose ReadyForShipmentSuborderReader qui ne retourne que ready_for_shipment sans hold actif ; Delivery crée les missions et met à jour shipped/delivered via contrats.
- Root marque livré par la mission Delivery, après saisie du montant collecté ; Delivery émet DeliveryCodCollected, relayé à Finance.
- ConfirmedCooperativeOrderInvoiceSnapshotReader donne à Finance un snapshot de la sous-commande confirmée, des lignes, prix, adresse et livraison ; Finance ne lit pas directement le panier.
- Le snapshot adresse et le snapshot devis restent figés dans Order/CooperativeOrder. Les changements ultérieurs du carnet client ou du tarif Delivery ne réécrivent pas les commandes historiques.
- `OrderCreationService` initialise actuellement `tax_rate = 0.000` et `tax_amount = 0.00` sur chaque OrderItem. Aucun calcul ou ventilation TVA n'est effectué par Orders au HEAD audité ; vérifier le traitement TTC/TVA avec Finance avant la facturation de production.

### Tests, migrations et dette documentaire

- 56 fichiers PHP Orders, 6 migrations chargées depuis le provider et 8 tests Feature dédiés (controllers customer/cooperative, checkout, creation, response, delivery status, safety holds et Root override).
- Les migrations de base Order/CooperativeOrder/OrderItem et leurs relations sont sous database/migrations ; les six migrations d'évolution sont sous app/Domains/Orders/Database/Migrations.
- `ORDERS_V1_LIFECYCLE_AUDIT.md` reste un rapport ciblé sur annulation et flux Sales→Finance ; ce document est la référence technique globale Orders. Ne pas dupliquer les détails du lifecycle ici.
- Le code de commande, les contrôleurs et les vues ne fournissent pas de CRUD pour OrderChangeProposal ; garder ce workflow dans la roadmap V2.


## Addendum de vérification transactionnelle et événementielle — 7 décembre 2026

### Création et idempotence

- OrderCheckoutService implémente OrderCheckoutCreator et délègue à OrderCreationService.
- OrderCreationService recharge chaque produit/variante via CheckoutCatalog, contrôle coopérative et disponibilité Inventory, exige une adresse snapshot et un devis par coopérative, puis crée Order, CooperativeOrder et OrderItem dans une transaction.
- La clé d'idempotence est conservée sur Order avec un hash du contenu de requête. Même clé et même payload renvoient la commande existante ; même clé et payload différent sont rejetés.
- Les notifications client et membres opérationnels sont envoyées après la fin de la transaction de création.

### Transitions et notifications

- CooperativeOrderFulfillmentService verrouille la sous-commande, écrit l'historique et agrège le statut parent. L'événement CooperativeOrderReadyForShipment et les notifications de préparation/prêt à expédier sont déclenchés via DB::afterCommit.
- CooperativeOrderConfirmedForInvoicing est émis après confirmation et réservation réussie ; Finance consomme un snapshot, pas les modèles de panier.
- CooperativeOrderCancelled est utilisé pour propager l'annulation vers Finance après commit.
- OrdersServiceProvider lie les six contrats publics Orders et écoute InventoryDomainEvent pour traiter la révocation d'autorisation de vente en quarantaine.

### Points métier non livrés malgré les structures

- OrderChangeProposal, ses enums et son statut RETURNED existent, mais aucune route/service de proposition/acceptation de réduction ou remplacement, ni workflow de retour n'a été identifié.
- Les taux/valeurs TVA sur OrderItem sont initialisés à zéro ; Orders n'effectue pas de calcul TVA. Le traitement TVA TTC et la facturation doivent être confirmés avec Finance avant production.
- Les six migrations évolutives sont chargées depuis app/Domains/Orders/Database/Migrations ; les migrations de base Order/CooperativeOrder/OrderItem restent sous database/migrations.

Le présent audit reste la référence technique Orders. ORDERS_V1_LIFECYCLE_AUDIT.md conserve les détails historiques de l'annulation et des ajustements de totaux ; les statuts, liaisons et workflow complet ne doivent pas être dupliqués dans ce document ciblé.


## Rectification du comptage — snapshot courant 7 décembre 2026

L'arbre Git récursif courant contient 56 fichiers PHP sous app/Domains/Orders (et non 54 comme indiqué dans le snapshot précédent), 6 migrations de domaine et 8 fichiers de tests Feature. Les deux fichiers supplémentaires sont OrderAvailabilityController et OrderAvailabilityQueryService ; ils servent le contrôle de disponibilité et ne changent pas la propriété du cycle de vie commercial.

## Liaison Delivery — audit transversal du 7 décembre 2026

Orders reste propriétaire des statuts commerciaux. Le contrat `OrderDeliveryStatusUpdater` est lié à `OrderDeliveryStatusUpdateService` dans `OrdersServiceProvider`. Delivery appelle ce contrat au picking (`ready_for_shipment → shipped`) et à la livraison (`shipped → delivered`) ; le parcours Root dédié permet `ready_for_shipment` ou `shipped → delivered` avec motif.

Chaque transition verrouille la sous-commande, vérifie le hold de sécurité via `OrderSafetyHoldManager`, écrit `OrderStatusHistory`, recalcule le statut parent et programme la notification client après commit. Le statut global n'est donc pas modifié directement par Delivery.

Orders publie `CooperativeOrderReadyForShipment` après commit. Delivery lit les sous-commandes prêtes via `ReadyForShipmentSuborderReader` et les détails figés via `OrderDeliveryDetailsReader`. Le COD et les articles utilisés pour le bon de livraison sont lus depuis les snapshots de sous-commande, sans recalcul à partir du catalogue courant.

Le flux d'annulation Root publie `CooperativeOrderCancelled` après commit, après libération/restauration Inventory et recalcul du total parent. Delivery ne passe à `cancelled` que les missions encore `awaiting_pickup`. Le workflow Root bloque l'annulation d'une commande parent lorsqu'une sous-commande est déjà expédiée, livrée ou en retour.

Limites à conserver dans la roadmap : le reçu COD et son rapprochement relèvent de Finance ; la mission et son état physique relèvent de Delivery ; les réservations/mouvements relèvent d'Inventory. Un échec Finance après commit de livraison ne doit pas faire revenir le statut Orders ; la reprise repose aujourd'hui sur le replay idempotent du fait COD, pas sur un outbox durable.



## 17. Relecture technique complémentaire — 8 décembre 2026

### Contrôles confirmés dans le code

- `OrderCreationService::quantityToMilli()` accepte uniquement une entrée de type entier ou une chaîne de chiffres entiers positifs. Toute notation décimale est rejetée, y compris `2.0` et `2.000`. Le stockage SQL DECIMAL(15,3) peut matérialiser `2` sous la forme `2.000`, mais cette représentation n'est jamais une entrée autorisée.
- Les prix, unités, variantes et propriétaires sont relus depuis le contrat Products ; le client ne peut pas imposer un prix ou une unité via le payload.
- Les devis livraison sont contrôlés (référence, devise MAD, montant positif, expiration) et un devis est exigé pour chaque coopérative effectivement retenue.
- La création multi-coopératives, les lignes, snapshots, historiques et clé/hash d'idempotence sont persistés dans une transaction. Les notifications de création sont envoyées après la transaction et uniquement lors de la première création ; un replay idempotent ne renvoie pas les notifications.
- La confirmation coopérative verrouille la sous-commande, réserve toutes les lignes actives avec Inventory dans la même transaction, puis enregistre la décision et l'historique. Une insuffisance ou un conflit Inventory empêche la confirmation.
- Le refus coopératif est motivé ; il n'effectue pas de réservation. Le rôle `user` ne peut pas confirmer/refuser.
- Le super_admin affecté ne peut décider qu'après l'échéance effective ; Root peut décider immédiatement. La prolongation reste bornée à H+24 depuis la création.
- La préparation est limitée aux transitions confirmed → preparing → ready_for_shipment. Les notifications client et l'événement Delivery sont enregistrés après commit.
- Les transitions carrier shipped/delivered contrôlent un hold actif dans la transaction et s'appuient sur la validation de mission/affectation effectuée par Delivery avant l'appel du contrat Orders.
- Les annulations client, Root et safety réutilisent les services canoniques de mise à jour des lignes, de recalcul des totaux et d'agrégation du statut parent. Root ne peut pas annuler une commande parent contenant une sous-commande déjà expédiée/livrée/en retour.
- Les lectures client sont filtrées par customer_id ; le back-office coopératif est filtré par coopérative ; le super_admin est limité à ses affectations ; Root a la portée globale.
- Les propositions de réduction/remplacement et les retours ne sont toujours pas des workflows livrés : les modèles et enums ne suffisent pas à annoncer leur disponibilité.

### Points de vigilance à clarifier ou tester

1. `OrderCheckoutData::acceptedInventoryFingerprint` est transmis à `OrderCreationService::createFromCheckout()`, mais le paramètre `$acceptedInventoryFingerprint` n'est pas consommé. Le comportement actuel est cohérent avec la règle documentée selon laquelle le stock est recalculé au dernier moment et le preview est informatif ; le contrat conserve néanmoins un paramètre sans effet qui devra être supprimé ou réellement exploité après décision fonctionnelle explicite.
2. Corrigé le 8 décembre : `OrderAvailabilityQueryService` filtre maintenant explicitement `OrderItemStatus::ACTIVE` avant de construire les lignes de disponibilité. Les lignes annulées ne sont donc plus présentées au client comme indisponibles. Un test ciblé reste à ajouter pour verrouiller cette régression.
3. Les notifications et événements Finance déclenchés pendant la transaction de décision sont synchrones au niveau du dispatch. Les écritures Finance observées utilisent la même transaction DB et les envois mail sont after-commit ; ajouter néanmoins un test de rollback de la décision pour garantir qu'aucune facture, reçu COD ou notification ne subsiste si la transaction Orders échoue.
4. L'idempotence checkout est protégée par une contrainte unique et une lecture verrouillée. La concurrence de deux premières requêtes simultanées portant la même clé (aucune ligne encore existante) mérite un test multi-connexion : le second insert peut rencontrer la contrainte unique plutôt que retourner le résultat du premier.
5. Vérifier par tests les combinaisons de statuts parent (livré + refusé, expédié + annulé, préparation + expiré, toutes annulées) et les notifications de transition, en particulier lors d'une annulation Root globale composée de plusieurs sous-commandes.
6. Le cas sans destinataire éligible a été corrigé le 8 décembre : les timestamps et l'historique d'escalade ne sont enregistrés que si au moins un destinataire actif, vérifié et autorisé existe. Le scheduler retente donc automatiquement à l'exécution suivante.

### Portée et validation

Cette relecture est une analyse statique du HEAD de `feature/Marketplace`. Les 8 tests Feature Orders présents dans l'arbre ont été recensés, mais aucun test PHPUnit n'a été exécuté par cette session. Les tests ciblés, les scénarios de concurrence, le navigateur et les flux réels de queue/cron restent à valider localement.


## 18. Correctif d'escalade sans destinataire — 8 décembre 2026

### Défaut corrigé

`CooperativeOrderEscalationService` marquait `super_admin_notified_at` et `root_escalated_at` même lorsque la collection de destinataires éligibles était vide. Une fois ces timestamps renseignés, le scheduler ne retentait plus l'envoi si un administrateur était activé ou déverrouillé ultérieurement.

### Correction publiée sur feature/Marketplace

- Les notifications H+12 et H+24, les timestamps et l'historique ne sont désormais enregistrés que si la collection des destinataires n'est pas vide.
- En l'absence de destinataire, la sous-commande reste éligible au prochain passage de `orders:escalate-overdue-cooperative-orders`.
- Test ajouté dans `CooperativeOrderResponseServiceTest` : premier passage sans destinataire éligible, activation ultérieure du super_admin affecté et de Root, puis vérification des deux notifications et timestamps.
- Commits : `487846731dbcb5b9c885b10f7cca0f69029d9d8c` (correction), `48a93e9e190b26185ea0537c22ed7d81f47fc2ef` (test), `72bd90e67f347c584cb5449b1bdb1bcd0b36f2fc` (formatage).

Le test doit être exécuté localement ; aucune exécution PHPUnit n'est revendiquée par cette session.


## 19. Règle stricte des quantités — 8 décembre 2026

### Règle métier

Toute quantité reçue à la frontière Sales/Orders doit être un entier positif sans notation décimale. Sont refusés aussi bien les fractions que les représentations décimales à fraction nulle (`1.0`, `1.000`) et les valeurs PHP de type float (`1.0`). Les chaînes d'entiers (`"1"`) et entiers (`1`) sont acceptés.

### Correctifs publiés

- Orders : le parseur partagé par la prévisualisation du stock et la création de commande n'accepte plus que les entiers positifs sans séparateur décimal.
- Sales : le service panier refuse les chaînes décimales et les floats même si leur valeur mathématique est entière.
- Sales → Orders : le checkout valide d'abord la représentation persistée du panier, puis transmet à Orders une chaîne canonique entière (`"2"`) au lieu de la représentation SQL (`"2.000"`).
- DTO `OrderCheckoutData` : le contrat documente maintenant `string|int`, sans float.
- Tests Orders : refus de `1.0`, `1.000`, `1.250`, `1.0` float et `1.25` float, pour preview et création.
- Tests Sales : refus des valeurs décimales et floats directement au niveau du service panier ; les scénarios Orders utilisent des quantités entières.

### Compatibilité de stockage

Les colonnes DECIMAL(15,3) existantes ne sont pas modifiées dans cette correction. Les valeurs persistées telles que `2.000` sont uniquement le format imposé par le type SQL ; avant le passage vers Orders, Sales les normalise après validation en entier. Elles ne constituent pas une autorisation de saisir ou transmettre des décimales.

Les commits de code et tests sont sur `feature/Marketplace` : `6a5027b6ae81140f434af6f2961ec57a02ec39cf`, `aabe91dc9fea002e94287812443a9c938bf4c6d9`, `b7bc1ea78bd7121d669d9fd89b6dd44d39342322`, `51bec544ecc2a48791cfeae15db5e88bbff95482`, `32e226cb38cf2a4580629b3a2f9b678f242179c7`, `8130f847621919b1218ff40a4eff9499608bd57c`, `61b114fc3c6235c5180f5d5c0abb54a5a35fd339`.


## 20. Disponibilité et lignes annulées — 8 décembre 2026

`OrderAvailabilityQueryService` charge les lignes d'une sous-commande mais ne filtrait pas les lignes dont le statut était `cancelled`. Ces lignes pouvaient apparaître comme indisponibles dans la réponse de disponibilité alors qu'elles ne font plus partie de la commande active.

Le service filtre désormais `OrderItemStatus::ACTIVE` avant de comparer les lignes avec le lecteur Inventory. Correctif publié sur `feature/Marketplace` : `e6558d4d86abf265d1768efb886c65c3c62d0133`. Un test de non-régression dédié reste à ajouter et à exécuter.


## 21. Audit approfondi du flux et des contrats — 8 décembre 2026

### 21.1 Flux fonctionnel vérifié dans le code

1. **Sales → Orders** : `OrderCheckoutCreator` reçoit le DTO `OrderCheckoutData`. `OrderCheckoutService` recharge le client puis délègue à `OrderCreationService`.
2. **Orders → Products / Cooperatives** : chaque produit/variante, prix, unité, devise, état produit et coopérative est re-résolu côté serveur. Les prix et unités transmis par le client ne deviennent pas la source de vérité.
3. **Orders → Inventory (pré-checkout)** : `InventoryCheckoutAvailabilityReader` fournit une prévisualisation ; aucune réservation physique n'est créée à la commande.
4. **Création** : Orders persiste commande parent, sous-commandes, lignes, snapshots et historique dans une transaction ; la clé d'idempotence et le hash empêchent la réutilisation d'une clé avec un payload différent.
5. **Décision coopérative** : `CooperativeOrderResponseService` verrouille la sous-commande, vérifie le périmètre et le délai, puis réserve toutes les lignes actives avec Inventory dans la transaction. Le refus ne réserve rien.
6. **Finance** : l'événement `CooperativeOrderConfirmedForInvoicing` est déclenché à la confirmation ; `CooperativeOrderDecisionRecorded` transmet le nombre de sous-commandes encore éligibles au calcul COD.
7. **Préparation → Delivery** : `CooperativeOrderFulfillmentService` impose confirmed → preparing → ready_for_shipment ; l'événement ready est émis après commit. Delivery récupère les sous-commandes prêtes par contrat.
8. **Transport** : Delivery valide mission et transporteur puis appelle `OrderDeliveryStatusUpdater`. Orders vérifie le hold de sécurité dans la transaction avant shipped/delivered et agrège le statut parent.
9. **Annulation** : le client ne peut annuler qu'une sous-commande encore en attente. Root et les holds de sécurité annulent via les services Orders, mettent à jour les lignes/totaux, libèrent ou restaurent les réservations selon leur état.
10. **Consultation** : l'historique client filtre par customer_id ; le backoffice coopératif filtre par coopérative ou affectation super_admin ; Root dispose du périmètre global.

### 21.2 Constats techniques confirmés

- **Contrat mort / paramètre sans effet** : `OrderCheckoutData::acceptedInventoryFingerprint` est transmis par `OrderCheckoutService` à `OrderCreationService::createFromCheckout()`, mais le paramètre n'est jamais lu. Le stock est recalculé en transaction et le commentaire du service précise que la prévisualisation est informative. Il faut décider explicitement de supprimer ce champ/paramètre des contrats et appelants, ou de définir une règle métier qui l'utilise ; ne pas laisser croire qu'il protège actuellement le checkout.
- **Concurrence d'idempotence à tester** : le chemin séquentiel replay est couvert, mais deux transactions concurrentes qui créent simultanément la même clé peuvent se heurter à la contrainte unique au lieu de relire la commande gagnante. Ajouter un test multi-connexion et, si le moteur le confirme, traiter l'exception de doublon par relecture + comparaison du hash.
- **Événements Finance dans la transaction Orders** : les événements de décision et de confirmation de facture sont dispatchés avant la sortie de la transaction de réponse. Les listeners synchrones peuvent donc participer à la transaction DB commune ; le rollback protège la cohérence locale, mais un effet externe non transactionnel ne doit pas être exécuté par ces listeners. Vérifier chaque listener Finance et documenter les garanties exactes.
- **Durabilité COD** : l'événement de collecte COD est déclenché après commit côté Delivery. Sans outbox durable, une panne de listener après commit ne garantit pas une nouvelle tentative automatique si aucun replay métier ne survient. Cette limite doit rester visible dans la préparation production.
- **Notifications** : les notifications client du cycle de vie déclarent `afterCommit()`. Les notifications d'annulation client et les notifications coopératives sont dispatchées après le retour de la transaction, ce qui évite une émission avant commit, mais leur échec peut encore faire échouer la réponse HTTP alors que l'annulation est déjà persistée. Une outbox ou une stratégie de reprise est préférable pour les notifications critiques.
- **Agrégation parent** : `OrderStatusAggregationService` est le point central utilisé par les services de décision, préparation, livraison et sécurité. Les combinaisons mixtes de statuts doivent rester couvertes explicitement, notamment shipped + cancelled/refused/expired, delivered + refused, et toutes les lignes annulées.
- **Disponibilité** : `OrderAvailabilityQueryService` filtre maintenant les lignes `OrderItemStatus::ACTIVE` avant de les comparer aux données Inventory. Ajouter/maintenir une régression spécifique avec une ligne annulée et une ligne active dans la même sous-commande.
- **Modèles et fonctionnalités futures** : `OrderChangeProposal`, `REPLACED` et `RETURNED` sont des structures/états, pas un workflow V1 complet. Les écrans et services ne doivent pas exposer un parcours de remplacement/retour non livré.
- **Couplage Eloquent** : `CooperativeOrder` référence directement `DeliveryMission`. C'est tolérable dans le monolithe actuel, mais cela inverse une frontière de domaine ; préférer les contrats/queries Delivery dans les nouveaux flux et éviter d'ajouter d'autres relations croisées.

### 21.3 Vérifications à terminer avant clôture de l'audit

- Exécuter tous les tests Orders après synchronisation locale ; les résultats ne sont pas exécutés depuis cet audit GitHub.
- Ajouter la régression availability lignes annulées.
- Ajouter un test de concurrence idempotence avec deux connexions si le moteur de test le permet.
- Vérifier les listeners Finance et Delivery, leurs transactions, exceptions et politiques de retry.
- Contrôler toutes les routes Orders et les permissions middleware, puis tous les formulaires et vues des rôles customer, cooperative_admin, user, super_admin et super_admin_root.
- Couvrir la matrice complète d'agrégation parent et les annulations concurrentes avec confirmation/préparation.
- Décider du sort du paramètre `acceptedInventoryFingerprint` et retirer tout contrat devenu inutile après vérification de tous ses appelants.

**Statut de cet audit au 8 décembre :** flux principal et dépendances métier cartographiés ; les points ci-dessus sont des contrôles ouverts, pas des fonctionnalités déclarées terminées. Les limites V2 (remplacement, retours, remboursements, avoirs) restent hors V1.


## 22. Correctif du snapshot Delivery/COD — 8 décembre 2026

### Défaut confirmé
`OrderDeliveryDetailsQueryService` chargeait toutes les lignes d'une sous-commande, y compris celles dont le statut est `cancelled` ou `replaced`. Ce DTO alimente les détails transmis à Delivery et le snapshot d'allocation du reçu COD dans Finance. Une ligne inactive pouvait donc réapparaître dans le détail logistique/financier même si elle n'est plus une ligne active de commande.

### Correction publiée
- Le chargement Eloquent des lignes est désormais filtré sur `OrderItemStatus::ACTIVE`.
- Ajout de `OrderDeliveryDetailsQueryServiceTest::test_delivery_snapshot_contains_only_active_order_items`, qui crée une ligne active et une ligne annulée et vérifie que seule la ligne active est transmise.
- Commits : correctif `915b0ac3b2abcb93b0a4e37f771ec4fafe55c64d`, test `e8183b2610a932ac924ca631155a87bee3f94eaf`.
- Test non exécuté depuis cet audit ; à lancer localement avant validation.

### Point de concurrence supplémentaire
`CustomerOrderCancellationService` et `CooperativeOrderResponseService` verrouillent la sous-commande puis la commande parent. `RootOrderStatusOverrideService::updateOrder` verrouille d'abord la commande parent puis ses sous-commandes. Cette différence d'ordre peut provoquer un deadlock sous concurrence entre annulation client/décision coopérative et annulation globale Root. Les transactions Laravel retentent jusqu'à trois fois, mais il faut harmoniser l'ordre des verrous et ajouter un test multi-connexion plutôt que dépendre uniquement des retries.


## 23. Correction critique du contrat Sales → Orders — 8 décembre 2026

### Défaut confirmé
`SalesCartItem.quantity` est casté en `decimal:3`. Le contrôle métier Sales accepte une valeur persistée comme `2.000` car elle représente un nombre entier historique. Or `OrderCreationService` applique désormais le contrat strict d'entrée `string|int` sans notation décimale. `SalesCheckoutService` transmettait encore `(string) $item->quantity`, donc `"2.000"` : le parcours checkout réel pouvait échouer à la frontière Orders alors que le panier était valide.

### Correction publiée
- Juste avant l'appel à `OrderCheckoutCreator`, Sales transmet maintenant `(string) (int) $item->quantity`, soit `"2"`.
- La valeur persistée en DECIMAL reste compatible côté Sales ; la frontière inter-domaines est canonisée en entier, sans accepter de quantité fractionnaire.
- Commit : `31ac3d7545b123d491963e881365f9fb295122e0`.
- Le test d'intégration existant `SalesCheckoutServiceTest::test_confirmation_creates_partial_order_for_stock_available_cooperatives_and_preserves_excluded_lines` exerce le parcours Sales réel → Orders et doit être exécuté après synchronisation.

**Priorité haute :** exécuter ce test et les suites Sales/Orders ensemble avant de considérer le contrat quantité validé.

## 24. Harmonisation des verrous Root — 8 décembre 2026

### Défaut de concurrence confirmé
Les workflows client et coopératif verrouillent la sous-commande avant la commande parent. L'annulation globale Root verrouillait auparavant la commande parent puis les sous-commandes : cette inversion créait un risque de deadlock lorsque deux transactions concurrentes se croisaient.

### Correction publiée
- `RootOrderStatusOverrideService::updateOrder` verrouille maintenant toutes les sous-commandes de la commande dans un ordre stable (`id` croissant), puis verrouille la commande parent.
- L'ordre d'acquisition devient cohérent avec les workflows client et coopératif : sous-commande(s) → commande parent.
- Commit : `6816eb67cbce5cbd6a582d079c83b1bab914d528`.
- Le test existant `RootOrderStatusOverrideServiceTest::test_root_cancellation_updates_active_lines_totals_and_finance_lifecycle` couvre l'annulation Root, les lignes, les totaux, l'événement Finance et la notification. Il doit être exécuté après synchronisation.

**Limite de validation :** la correction élimine l'inversion identifiée par lecture des chemins transactionnels ; un test multi-connexion MySQL sous concurrence reste nécessaire pour démontrer le comportement réel en charge. Les retries transactionnels ne remplacent pas ce test.



## 25. Plafond monétaire des commandes — 10 décembre 2026

Les colonnes `orders`, `cooperative_orders`, `order_items` et Finance utilisent des montants `DECIMAL(14, 2)`, soit un plafond de `999 999 999 999.99 MAD`. Le prix Produits est limité à `DECIMAL(12, 2)`, mais le produit prix × quantité peut dépasser la capacité des colonnes de commande même si chaque donnée source est valide.

`OrderCreationService` vérifie maintenant en centimes entiers les lignes, sous-totaux par coopérative, cumul de livraison, sous-total global et total final avant toute insertion. Un dépassement déclenche une `ValidationException` contrôlée et annule la transaction, au lieu de laisser MySQL produire une erreur numérique. Le test `OrderCreationServiceTest::test_checkout_rejects_amount_above_decimal_storage_limit_before_persistence` vérifie l'absence de commande, sous-commande et ligne après rejet.

Tests à exécuter localement : suites Orders et Sales, puis Pint. Les commits du correctif ne constituent pas une preuve d'exécution PHPUnit locale.
