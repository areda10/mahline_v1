# Audit transversal Sales / Orders / Inventory / Delivery / Finance

- Date : 10 décembre 2026
- Branche : `feature/Marketplace`
- HEAD de référence au démarrage : `72e9e3842a58e544ed7f1c5afafbc1deb8f883bc`
- Statut : audit en cours — ne vaut pas validation de production.

## 1. Contrats vérifiés dans le code

- Sales possède le panier, vérifie les articles, l'adresse, la disponibilité et les devis avant de transmettre un DTO de checkout à Orders.
- Orders recharge le produit, la variante, le prix, l'unité et l'état de la coopérative côté serveur ; il construit une commande parent et ses sous-commandes dans une transaction.
- Inventory n'effectue pas de réservation à la création initiale de la commande. La réservation est déclenchée par le workflow de décision coopérative ; la consommation est liée à `ready_for_shipment`, pas à la prise en charge par le transporteur.
- Delivery crée une mission unique par sous-commande prête à expédier, et enregistre le COD collecté. Le transporteur ne doit pas déclencher une seconde consommation du stock.
- Finance émet une facture par sous-commande confirmée pour facturation et des reçus COD partiels/finalisés à partir des livraisons et décisions.

## 2. Correction appliquée

Le champ `acceptedInventoryFingerprint` était transmis de Sales à Orders mais n'était jamais lu par `OrderCreationService`. Le code documente explicitement que l'aperçu stock client est informatif et que la disponibilité est recalculée dans la transaction de création ; les coopératives devenues indisponibles sont exclues et les lignes correspondantes restent dans le panier.

Pour éviter de présenter ce fingerprint comme une garantie de stock ou comme une acceptation contractuelle, le paramètre inutilisé a été retiré du DTO `OrderCheckoutData`, du service adaptateur et de la signature de `OrderCreationService::createFromCheckout()`. Le contrôle de disponibilité transactionnel existant reste la source de vérité. Les scénarios de concurrence doivent toujours être exécutés sur MySQL.

## 3. Risques P0 encore ouverts

### 3.1 Événement Delivery COD après commit sans outbox durable

`DeliveryMissionService::scheduleCodReceiptEvent()` émet `DeliveryCodCollected` via `DB::afterCommit()`. Si le listener Finance échoue après le commit Delivery, la mission est déjà livrée et le montant COD enregistré, mais aucun message durable ne garantit la reprise de l'émission du reçu. Un nouvel appel Root peut rejouer le chemin dans certains cas, mais ce n'est pas un mécanisme de reprise opérationnelle garanti.

**Action requise :** créer un outbox Delivery/Finance idempotent, ou un registre de dispatch COD avec état, tentatives, prochaine disponibilité et commande de reprise supervisée. Tester panne après commit, replay, doublon et livraison simultanée.

### 3.2 Marqueur d'e-mail facture écrit avant l'enqueue

`EmailIssuedInvoiceToCustomer` insère d'abord `finance_invoice_email_dispatches`, puis appelle `Mail::queue(...)->afterCommit()`. Si l'enqueue échoue après insertion du marqueur, une nouvelle exécution voit le marqueur unique et ne retente pas l'envoi.

**Action requise :** transformer ce marqueur en état de dispatch récupérable (pending/queued/failed, tentatives, erreur et disponibilité) et fournir une commande/job de reprise. Tester explicitement l'échec du queue backend entre l'écriture du marqueur et la mise en file.

### 3.3 Fiscalité

Orders écrit actuellement `tax_rate=0` et `tax_amount=0` sur les lignes. Cela ne constitue pas un calcul de TVA. La politique fiscale, la numérotation et les mentions légales doivent être validées avant émission commerciale de factures.

## 4. Migrations MySQL contrôlées statiquement

Les migrations examinées utilisent des contraintes uniques utiles pour l'idempotence (checkout Orders, panier Sales, réservation Inventory, mission Delivery, facture par sous-commande, allocations COD). Les références inter-domaines sont en partie logiques plutôt que des clés étrangères, ce qui évite les cycles de migrations mais nécessite des tests d'intégrité applicative.

La migration Inventory initiale rendait `expires_at` non nullable ; la migration ultérieure `2026_11_21_000007_allow_persistent_order_reservations` le rend nullable, cohérent avec les réservations conservées jusqu'à l'expédition. Le rollback de cette migration remplace les valeurs nulles avant de rétablir NOT NULL.

**Non vérifié dans cette passe :** exécution réelle sur MySQL vierge, rollback complet, réexécution, contraintes/index générés, différences SQLite/MySQL et migrations après déploiement. Ces contrôles restent obligatoires.

## 5. Contrôles encore à terminer

- Vérifier les transitions complètes et l'ordre des verrous Sales → Orders → Inventory.
- Vérifier l'idempotence multi-connexion du checkout et des réservations.
- Auditer les permissions HTTP, Policies et notifications pour chaque rôle : `super_admin_root`, `super_admin`, `cooperative_admin`, `user`, `customer`, `delivery_carrier`.
- Vérifier le routage et les retries de toutes les notifications, les files et les événements après commit.
- Exécuter toutes les suites Unit, Feature et Framework sur MySQL propre.
- Valider les migrations vierges/rollback et une recette FR/AR/EN, RTL, mobile et desktop.

Aucun statut vert ni aptitude production n'est déclaré par ce rapport. Aucune fusion vers `main` n'est effectuée.


## 6. Correction supplémentaire — lecture Finance sans effet de bord

Le contrôleur `FinanceDocumentController::invoices()` appelait auparavant `InvoiceReconciliationService::reconcileCustomer()` pendant une requête GET client. Cette méthode peut créer des factures manquantes ; une simple consultation de la liste déclenchait donc une écriture métier. L'appel de réconciliation a été retiré du contrôleur afin que la consultation soit strictement en lecture seule. Un test Feature vérifie que l'index client répond sans créer de facture. Le service de réconciliation reste disponible pour être déplacé vers une commande/job supervisé, qui devra être idempotent et traçable.

La reprise des e-mails facture et l'outbox COD restent des points ouverts ; cette correction ne les résout pas.


## 7. Correction Delivery — réconciliation hors requête GET

Le workspace transporteur appelait auparavant `DeliveryMissionReconciliationService::synchronize()` depuis `DeliveryMissionController::index()`. Une simple consultation de la liste pouvait donc créer/affecter des missions et déclencher des notifications. La réconciliation a été déplacée dans la commande `delivery:reconcile-missions`, enregistrée par le fournisseur Delivery et planifiée chaque minute avec `withoutOverlapping()`. Le listener `CooperativeOrderReadyForShipment` conserve l'affectation immédiate ; la commande sert de filet de reprise si l'événement ou la configuration du transporteur a manqué. Le GET transporteur est maintenant en lecture seule.

Un test Feature vérifie que la commande affecte une sous-commande prête au transporteur global. L'exécution effective du scheduler en production dépend toujours du cron Laravel configuré sur le VPS.


## 8. Vérification des événements, notifications et CI — 10/12/2026

### Événements et notifications vérifiés

- `CooperativeOrderReadyForShipment` déclenche `CreateDeliveryMission` ; la mission est créée une seule fois par sous-commande. Le notifier verrouille la mission et vérifie l'existence d'une notification DB portant le même identifiant de mission avant de notifier le transporteur : les événements répétés ne dupliquent donc pas la notification.
- La commande `delivery:reconcile-missions` répare les missions absentes ou sans transporteur, sans réaffecter une mission déjà engagée dans un autre état.
- `DeliveryCodCollected` est émis après commit. La livraison permet de rejouer le même montant COD exact si la mission est déjà livrée ; l'émission Finance utilise des reçus partiels/final et allocations idempotents. La reprise reste toutefois manuelle : aucun registre durable de dispatch COD ni commande de retry Finance n'est encore présent. Un échec du listener après commit doit être visible et rejouable par une opération supervisée.
- `EmailIssuedInvoiceToCustomer` insère une ligne unique dans `finance_invoice_email_dispatches` avant l'appel à `Mail::queue()`. Si la mise en file échoue après insertion, la ligne unique bloque toute nouvelle tentative. C'est un défaut de reprise confirmé par lecture du code, à corriger avec un état `pending/queued/failed`, compteur de tentatives, erreur/date de prochaine tentative et commande de retry. Ne pas considérer la ligne actuelle comme preuve que le mail a effectivement été mis en file.
- Le dispatch de notification DB facture est distinct et atomique dans une transaction avec son marqueur unique ; ce contrôle ne garantit pas l'envoi de l'e-mail.

### CI et correction du défaut constaté

Le workflow `MAHLINE PHP Quality` sur le commit `4e302515` a confirmé :
- Orders : 69 tests passés ;
- Delivery : 16 tests passés, dont le replay de l'événement COD ;
- Inventory : 66 tests passés ;
- Sales : 34 tests passés ;
- suite Feature complète : 800 tests passés et 1 échec.

L'échec unique était `FinanceIssuanceTest` : rendu direct de `finance.invoices.pdf` sans variable `logoDataUri`. Le template accédait à cette variable sans garde. Correction appliquée dans `resources/views/finance/invoices/pdf.blade.php` avec un test de disponibilité (`$logoDataUri ?? false`). Commit correctif : `cb7875dd5888e38f69b97441d8c6a7644069d5e2`. Le workflow de ce commit était encore en cours au moment de cette mise à jour ; aucun résultat vert n'est donc déclaré.

### Décision

Le correctif PDF est ciblé. Les retries Finance restent une dette technique prioritaire avant production : un événement après commit ou une mise en file ne doit pas dépendre d'une répétition manuelle d'une action métier.


## 9. Reprises Finance durables — implémentation ajoutée

### E-mails facture

La table finance_invoice_email_dispatches reçoit maintenant un état de dispatch, le destinataire, le compteur de tentatives, la prochaine disponibilité, la date de dernière mise en file, la date d'envoi et la dernière erreur. La migration est additive : l'historique des migrations déjà exécutées n'est pas réécrit.

Le listener crée un dispatch pending et déclenche SendInvoiceIssuedEmail, un job unique par dispatch. Le job envoie le Mailable, passe le dispatch à sent après succès et conserve les tentatives/erreurs en cas d'échec. La commande finance:retry-invoice-emails remet en file les dispatchs pending/failed ou sending restés bloqués, et elle est planifiée chaque minute. Les anciennes lignes, dont le statut réel d'envoi est inconnu, reçoivent legacy_unknown pour éviter un renvoi automatique potentiellement doublon ; elles nécessitent une réconciliation manuelle avant reprise.

Limite assumée : l'envoi SMTP est une livraison au moins une fois. Si le serveur SMTP accepte le message puis que le worker tombe avant d'enregistrer sent, une répétition peut produire un doublon. L'exactly-once n'est pas garanti par une base locale et SMTP seul.

### Événements COD

La livraison écrit désormais DeliveryCodCollected dans delivery_cod_event_outbox dans la transaction métier, puis tente l'émission après commit. En cas d'échec du listener Finance, l'outbox conserve l'événement, l'erreur et une prochaine date de tentative. delivery:publish-cod-outbox rejoue les événements échus et est planifiée chaque minute. Les reçus Finance restent idempotents par sous-commande/type et les notifications ne sont créées qu'à la première émission du reçu.

La publication et le marquage published sont exécutés dans une transaction commune lors de la reprise. Si le processus s'interrompt après un effet externe mais avant le marquage, un replay reste possible ; les handlers doivent donc rester idempotents.

### Tests ajoutés

- Test du job d'envoi de facture et du passage à sent.
- Test de la commande de reprise des dispatchs facture.
- Test de persistance et de publication de l'outbox COD.
- Vérification de l'outbox sur la livraison transporteur et la confirmation Root.

### Exploitation

Le VPS doit exécuter le scheduler Laravel chaque minute (php artisan schedule:run via cron) et un worker de queue persistant. Sans ces deux processus, les reprises automatiques ne sont pas exécutées. Les dispatchs legacy_unknown doivent être contrôlés manuellement ; ne pas les basculer aveuglément en pending.


## 10. Matrice d'accès — Inventory, Orders, Delivery et Finance — 10/12/2026

### Contrôles confirmés dans le code

| Rôle | Inventory | Orders / préparation | Delivery | Finance |
|---|---|---|---|---|
| `super_admin_root` | Accès global, mutations selon permissions | Décisions Root et supervision globale | Gestion globale des missions et confirmation Root | Toutes les factures |
| `super_admin` | Coopératives affectées, mutations selon permissions | Lecture et préparation dans les coopératives affectées ; substitution après échéance | Pas d'espace transporteur | Factures des coopératives affectées |
| `cooperative_admin` | Sa coopérative, mutations selon permissions | Confirmation/refus et préparation de sa coopérative | Pas d'espace transporteur | Factures de sa coopérative |
| `user` | Consultation stock, comptage physique et signalement sécurité ; pas de réception/ajustement/quarantaine/seuils | Lecture et préparation dans sa coopérative ; pas de décision de confirmation/refus | Aucun accès | Aucun accès |
| `customer` | Aucun accès back-office | Historique et annulation autorisée de ses propres commandes | Aucun accès | Ses propres factures et reçus |
| `delivery_carrier` | Aucun accès | Aucun accès back-office | Missions attribuées au transporteur global actif | Aucun accès |

### Cloisonnement et contrôles de service

- Inventory stock : `InventoryStockService` vérifie la permission spécifique puis le rôle et le périmètre ; un `user` ne peut pas initialiser, réceptionner ou ajuster le stock.
- Comptage : `InventoryCountService` distingue le compteur (`inventory.count.perform`) du gestionnaire (création, validation, annulation). Le comptage vérifie la session, l'article et le verrou du stock dans la transaction ; un identifiant d'article d'une autre session est refusé.
- Quarantaine et seuils : les services exigent leurs permissions dédiées et une portée Root / Super Admin affecté / Cooperative Admin de la coopérative. Le rôle `user` n'a pas ces permissions.
- Signalements sécurité : `user` ne consulte que ses propres signalements dans sa coopérative ; la gestion et les transitions d'état nécessitent les permissions manager. Les pièces jointes sont masquées aux gestionnaires non-Root.
- Orders : les sous-commandes sont filtrées par coopérative pour Super Admin, Cooperative Admin et User ; Root dispose du périmètre global. Les décisions coopératives sont réservées à Cooperative Admin ; la substitution est réservée à Root ou au Super Admin affecté, selon l'échéance.
- Delivery : le contrôleur et le service limitent chaque mission au transporteur global actif qui lui est affecté ; un autre compte transporteur ne peut ni la consulter ni la modifier.
- Finance : le contrôleur filtre les factures par client, coopérative affectée ou coopérative propre. Les reçus sont filtrés par `customer_id` et les routes back-office excluent User et Delivery Carrier.

### Limites et validations restantes

- Cette matrice est un audit statique ciblé des routes, contrôleurs, services et matrice `config/authorization.php`, pas une certification exhaustive de chaque endpoint de l'application.
- Les routes Inventory exposent certains chemins de mutation aux quatre rôles back-office ; le refus final est intentionnellement appliqué dans les services par permission et périmètre. Les tests d'intégration doivent continuer à vérifier les réponses 403 et l'absence d'écriture.
- Les tests Orders, Delivery, Inventory et Sales du workflow CI courant sont terminés avec succès. La suite Laravel Feature complète est encore en cours ; Unit, Framework et vérification finale du style ne sont pas encore terminés.
- Aucun changement de code n'a été nécessaire dans cette passe de matrice : les contrôles inspectés correspondent à la matrice de permissions et les cas de cloisonnement Inventory/Orders déjà présents dans les tests.


## 11. Audit des destinataires et liens de notifications — 10/12/2026

### Corrections appliquées

1. **Escalade commandes H+24 — lien Root incorrect.** La notification `CooperativeOrderWorkflowNotification` utilisait toujours `backoffice.orders.cooperative.show`. Cette route est réservée à Super Admin / Cooperative Admin / User et n'est pas accessible à `super_admin_root`. Le lien est maintenant calculé selon le destinataire : `root.backoffice.orders.cooperative.show` pour Root, route back-office standard pour les autres. Le test d'escalade vérifie désormais les deux URLs.
2. **Annulation client — filtre de destinataires incomplet.** `CustomerOrderCancellationService` notifiait tous les comptes portant le rôle Cooperative Admin de la coopérative, y compris les comptes inactifs, non vérifiés ou verrouillés, et sans vérifier l'état actif de la coopérative / du rôle. Le filtre exige maintenant un utilisateur actif, e-mail vérifié, non verrouillé, rattaché à une coopérative active et au rôle Cooperative Admin actif. Le test vérifie l'envoi au compte éligible et l'exclusion des trois profils non éligibles.

### Routage contrôlé sans changement

- Mission Delivery : uniquement le compte utilisateur du transporteur affecté, actif, vérifié, non verrouillé et portant le rôle Delivery Carrier actif ; notification database idempotente par identifiant de mission.
- Alertes de seuil Inventory : administrateur coopératif et utilisateurs actifs de la coopérative active, ainsi que Super Admin affecté ; les clients, Root, comptes inactifs, non vérifiés et verrouillés sont exclus conformément aux tests existants.
- Signalements sécurité Inventory : Root, Cooperative Admin de la coopérative et Super Admin affecté ; les utilisateurs standards et clients ne reçoivent pas les alertes manager.
- Factures et reçus COD : notifications client dirigées vers le compte client de la facture / commande, avec marqueur unique d'émission de notification.
- Préparation / prêt à expédier : notifications client rattachées à la sous-commande exacte, avec ancre dans le détail de commande. L'agrégat parent évite une notification de préparation redondante.
- Escalade H+12 : Super Admin affecté uniquement ; H+24 : Root actif. En l'absence de destinataire éligible, les marqueurs d'escalade ne sont pas renseignés afin que la commande puisse retenter.

### CI

Le workflow du commit `9e9f69545bc6a7cf02587282244910deb792c6db` vient de démarrer. À la dernière lecture, le job était encore à l'initialisation des conteneurs ; aucun résultat de test sur ces deux corrections n'est donc disponible. Les suites des commits précédents avaient été annulées par les pushes successifs et ne constituent pas une validation de ce dernier état.

## 12. Revue complémentaire — notifications de cycle de vie des commandes — 10/12/2026

### Parcours vérifiés

- **Commande créée :** `OrderCreationService::createFromCheckout()` valide et commit la commande, puis appelle `Notification::send()` pour `CustomerOrderLifecycleNotification`. La notification implémente `ShouldQueue` et utilise `afterCommit()`. Le dispatch est donc post-transaction ; une panne du backend de queue à ce moment peut laisser une commande créée sans notification client. En cas de répétition du checkout avec la même clé d'idempotence, le chemin existant retourne la commande et `$created` reste faux : la notification initiale n'est pas automatiquement rejouée.
- **Commande confirmée :** `OrderStatusAggregationService::refresh()` crée la notification `order.confirmed` lorsque l'agrégat passe à CONFIRMED et que l'acteur est présent. Cette émission est faite dans le contexte transactionnel appelant ; `afterCommit()` protège contre l'envoi avant commit, mais ne constitue pas un registre durable de reprise si la mise en file échoue après commit.
- **Préparation / prêt à expédier :** `CooperativeOrderFulfillmentService` déclenche les notifications client dans des callbacks `DB::afterCommit()`. Elles sont rattachées à la sous-commande, ce qui évite les ambiguïtés multi-coopératives, mais il n'existe pas de registre durable de dispatch pour reprendre un échec de queue.
- **Annulation client :** le changement d'état est commité avant les notifications client et Cooperative Admin. Les destinataires Cooperative Admin sont maintenant filtrés sur l'état actif, l'e-mail vérifié, l'absence de verrou d'urgence, la coopérative active et le rôle actif. Le dispatch reste néanmoins sans outbox de reprise.

### Conclusion technique

Le routage, le périmètre des destinataires et le moment d'émission après commit sont vérifiés, mais **la reprise durable des notifications de cycle de vie Orders n'est pas implémentée**. Un `ShouldQueue` + `afterCommit()` évite une notification prématurée ; il ne garantit pas qu'une notification sera mise en file si Redis/DB queue ou le processus PHP est indisponible juste après le commit.

Ne pas ajouter un simple retry aveugle autour de `Notification::send()` : la notification combine database et mail, et une reprise après succès partiel peut dupliquer un canal ou empêcher l'autre canal d'être envoyé. La correction sûre doit suivre un outbox transactionnel avec une identité stable par événement et un suivi **par canal** (database / mail), un worker idempotent et une commande de reprise. Prévoir des tests de panne avant enqueue, après enqueue, après succès database et avant/après succès mail ; préciser la garantie SMTP au moins une fois et la possibilité résiduelle de doublon.

**État : risque confirmé par inspection du code, correction différée volontairement** afin de ne pas introduire une reprise partielle qui pourrait perdre ou dupliquer des notifications. C'est le prochain chantier technique Orders prioritaire.

### CI — commit `380d8d4588c31b5b8efa6608e2f15cf5bc5b8190`

Au dernier contrôle du workflow `48486001181` :
- formatage PHP des fichiers modifiés : terminé avec succès ;
- intégration Orders : terminée avec succès ;
- intégration Delivery : terminée avec succès ;
- intégration Inventory : terminée avec succès ;
- intégration Sales : terminée avec succès ;
- suite Laravel Feature complète : encore en cours ;
- Unit, Framework et vérification finale du style : en attente.

Aucune validation globale n'est déclarée tant que ces étapes ne sont pas terminées.

## 13. Outbox transactionnel des notifications client Orders — implémentation ajoutée

### Couverture

Une table additive `customer_order_notification_outbox` enregistre chaque destinataire et chaque canal séparément. Les événements suivants sont désormais persistés dans la transaction métier qui réalise la transition :
- `order.created` : database + mail ;
- `order.confirmed` : database + mail ;
- `order.preparation_started` : database ;
- `order.ready_for_shipment` : database ;
- `order.customer_cancelled`, `order.shipped` et `order.delivered` : database + mail.

La clé de dispatch est déterministe par destinataire, événement, sujet (commande ou sous-commande) et canal. Les insertions répétées sont ignorées par la contrainte unique. Le checkout idempotent n'a donc plus besoin de recréer la notification : l'événement initial est enregistré atomiquement avec la commande. L'audit de `OrderDeliveryStatusUpdateService` a aussi révélé les événements `order.shipped` et `order.delivered`, qui ont été ajoutés à la même reprise durable.

### Publication et reprise

- `orders:publish-customer-notification-outbox` sélectionne les lignes dues et les met en file.
- `DeliverCustomerOrderNotification` traite un canal par job, avec un identifiant de notification stable pour éviter les doublons de notification database lors d'un replay.
- Les erreurs passent en `failed`, avec message et prochaine disponibilité ; les jobs en cours ou en file depuis plus de dix minutes peuvent être récupérés par le publisher.
- La commande est planifiée chaque minute dans `routes/console.php` et enregistrée par `OrdersServiceProvider`.
- La préparation et le prêt à expédier restent database-only, comme avant ; création, confirmation, annulation, prise en charge transporteur et livraison gardent les canaux database + mail. Les deux transitions de livraison (transporteur et confirmation Root) écrivent désormais leurs dispatchs dans la transaction métier.

### Tests ajoutés

`CustomerOrderNotificationOutboxTest` couvre l'idempotence des enregistrements, la séparation des canaux, le canal database-only de la préparation, la mise en file et la livraison d'un canal sans marquer l'autre comme envoyé.

### Limites et conditions d'exploitation

- La livraison e-mail est au moins une fois : si SMTP accepte le message puis que le worker tombe avant le marquage `sent`, un replay peut envoyer un doublon. Le système ne promet pas l'exactly-once SMTP.
- Les notifications opérationnelles adressées aux Cooperative Admin / User lors de la création et de l'annulation restent des notifications database synchrones, mais elles sont désormais écrites dans la même transaction que la création/annulation métier. Une erreur d'écriture annule donc aussi la transaction métier : pas de commande validée silencieusement sans notification. Elles ne disposent toutefois pas d'une reprise asynchrone indépendante.
- Les notifications de décision coopérative et d'escalade H+12/H+24 restent synchrones dans leur transaction métier ; les horodatages d'escalade ne sont validés que si les notifications database sont écrites. Cela garantit l'atomicité DB, mais pas une file de reprise autonome.
- L'annulation d'une sous-commande par Root utilise maintenant l'outbox client avec les canaux database + mail (order.suborder_cancelled) au lieu d'un envoi direct après commit.
- Le VPS doit exécuter le scheduler Laravel chaque minute et un worker de queue persistant. Sans worker, les lignes restent visibles dans l'outbox et sont réémises, mais ne sont pas livrées.
- Cette implémentation est committée mais **pas encore validée par CI**. Les migrations, tests et code style doivent passer sur le workflow courant avant de considérer la correction comme acceptée.


## 14. Audit complémentaire des notifications opérationnelles — 10 décembre 2026

### Corrections
- OrderCreationService : les notifications order.awaiting_cooperative destinées aux administrateurs et utilisateurs de chaque coopérative sont maintenant écrites dans la transaction du checkout. Le drapeau local $created et l'envoi après commit ont été supprimés ; le retour idempotent d'un checkout existant ne renvoie pas ces alertes.
- CustomerOrderCancellationService : les notifications order.cancelled_by_customer aux administrateurs actifs, vérifiés, non verrouillés et rattachés à une coopérative active sont maintenant écrites dans la transaction d'annulation.
  Le service recharge également les relations order/cooperative avant de retourner la sous-commande, afin de conserver le contrat de données de son retour.
- RootOrderStatusOverrideService : la notification client order.suborder_cancelled est maintenant enregistrée dans l'outbox, avec deux lignes indépendantes database/mail, au lieu d'un notify() après commit.
- DeliverCustomerOrderNotification prend en charge cet événement Root ; le test dédié vérifie que les deux canaux sont livrés séparément et marqués sent.

### Garanties restantes / limites
- Les notifications opérationnelles database synchrones sont atomiques avec la transition métier, mais elles ne sont pas asynchrones et ne disposent pas de retry autonome. Une panne DB provoque le rollback de la transition ; le client/opérateur doit alors pouvoir réessayer l'action.
- Les événements clients de l'outbox restent soumis à la limite SMTP au moins une fois décrite plus haut.
- Les tests locaux annoncés par l'utilisateur sont verts pour les deux suites précédentes, mais les nouvelles corrections de cette section doivent encore être exécutées localement et validées par CI.


## 15. Localisation des notifications client Orders — 10 décembre 2026

L'audit a révélé que plusieurs événements du job d'outbox passaient des phrases françaises littérales à CustomerOrderLifecycleNotification. Comme cette classe résout les textes avec la locale du destinataire, les littéraux n'étaient pas traduits en anglais ni en arabe.

Correction : les événements order.confirmed, order.shipped, order.delivered et order.suborder_cancelled utilisent maintenant des clés du catalogue notifications dans les trois langues (fr, en, ar). Un test de régression vérifie les quatre titres en anglais et le titre d'annulation Root en arabe.

La validation locale de cette nouvelle suite doit être exécutée après récupération du dernier commit ; la CI précédente ne couvre pas encore ce commit précis.


## 16. Verrouillage concurrent de l'outbox client Orders — 10 décembre 2026

### Défaut confirmé dans la version précédente
Le job acceptait une ligne déjà `sending`, ce qui permettait à une redélivrance de queue de lancer une deuxième émission. Les écritures finales ne vérifiaient pas le propriétaire de la tentative : un worker ancien pouvait marquer `sent` ou `failed` après la reprise par un worker plus récent. Le publisher récupérait aussi les lignes `sending` sur la seule ancienneté de `updated_at`, sans distinguer un worker encore actif.

### Correction
- Migration additive `2026_12_10_000004_add_lease_to_customer_order_notification_outbox` : ajout nullable de `lease_token` et `lease_expires_at`, avec index d'état/expiration. Les dispatch keys, ULID, événements et lignes par canal restent inchangés.
- Un job ne peut acquérir qu'une ligne `queued`. La prise de propriété est atomique et attribue un UUID unique avec expiration à 180 secondes. Une ligne `sending` n'est jamais reprise directement par un job redélivré.
- Les écritures `sent` et `failed` vérifient simultanément l'identifiant et le token propriétaire. Un worker dont le lease a été remplacé ne peut donc pas modifier l'état de la nouvelle tentative.
- Le publisher ne récupère une ligne `sending` qu'après expiration de `lease_expires_at`. La réservation par mise à jour conditionnelle protège également contre deux publishers concurrents.
- Une exception applicative libère uniquement le lease courant, passe la ligne en `failed`, conserve l'erreur et programme une reprise progressive (60/300/900 secondes). Un arrêt brutal du processus laisse le lease expirer naturellement.
- Le job déclare un timeout de 60 secondes. Pour la connexion database par défaut, `retry_after` reste à 90 secondes et le lease à 180 secondes ; le worker de production doit être lancé avec `--timeout=60`. Vérifier aussi la configuration Supervisor/systemd et l'activation de pcntl sur le VPS.

### Tests de régression ajoutés
- Une ligne `sending` avec lease actif n'est pas reprise par un second job.
- Le publisher ignore une ligne `sending` même si son `updated_at` est ancien, tant que le lease n'a pas expiré.
- Le publisher récupère une ligne dont le lease est expiré et efface l'ancien propriétaire.
- Une exception de transport libère le lease courant, conserve l'erreur et rend la ligne réessayable.

### Limites de garantie et validation de production
Le token clôture la possibilité pour un ancien worker de modifier l'état de la nouvelle tentative, mais ne peut pas annuler un effet externe déjà accepté. En particulier, si SMTP accepte un e-mail puis que le processus s'arrête avant le marquage `sent`, une reprise peut produire un doublon : l'e-mail reste au moins une fois, pas exactly-once.

Les tests SQLite/Feature vérifient les transitions et les gardes de propriété, mais ne prouvent pas à eux seuls l'exclusion concurrente MySQL. La validation de charge doit inclure deux connexions MySQL indépendantes et deux publishers/jobs concurrents. Les tests locaux et CI doivent être exécutés sur ce commit avant validation finale.


## 17. Verrouillage concurrent des e-mails de facture Finance — 10 décembre 2026

### Défaut confirmé
Le job `SendInvoiceIssuedEmail` acceptait une ligne `sending` sans vérifier qu'elle appartenait à sa tentative. Le publisher considérait une ligne `sending` réessayable dès que `last_enqueued_at` avait plus de quinze minutes, même si un worker était encore actif. Le marquage `sent` et le callback `failed()` n'étaient pas protégés par un propriétaire de tentative.

### Correction appliquée
- Migration additive `2026_12_10_000002_add_lease_to_finance_invoice_email_dispatches` : colonnes nullable `lease_token` et `lease_expires_at`, index composé.
- Le job ne revendique que `pending` ou `failed`; il refuse `sending`. La réservation attribue un UUID et un lease de 180 secondes.
- Les écritures de destinataire, de succès et d'échec sont conditionnées par l'identifiant, l'état `sending` et le token courant.
- Le publisher ignore les leases actifs et ne remet en file `sending` qu'après expiration du lease. La mise à jour conditionnelle évite la double réservation par deux publishers.
- Timeout du job : 60 secondes ; `retry_after` database existant : 90 secondes ; lease : 180 secondes. Le worker de production doit conserver `--timeout=60`.
- Le callback terminal `failed()` ne modifie plus la ligne sans token de propriété ; le job libère lui-même uniquement son lease.

### Tests ajoutés
- Job redélivré face à un lease actif : aucun e-mail envoyé et aucun changement d'état.
- Publisher face à un lease actif ancien : aucune remise en file.
- Publisher face à un lease expiré : libération du token précédent et remise en file.

### Garantie et limite
Le mécanisme garantit l'exclusion des revendications simultanées et empêche un ancien worker de modifier l'état d'une tentative plus récente. Il ne garantit pas l'envoi SMTP exactly-once : si le serveur SMTP accepte l'e-mail puis que le worker s'arrête avant le marquage `sent`, une reprise peut envoyer un doublon. Le transport reste au moins une fois.


### Vérification finale du propriétaire avant effet de bord
Lors du contrôle croisé Orders/Finance, un dernier intervalle de concurrence a été identifié : le lease pouvait expirer après le chargement des données mais avant l'appel au transport. Les deux jobs vérifient désormais que le token est toujours propriétaire et que le lease n'est pas expiré immédiatement avant l'envoi. Cette vérification réduit la fenêtre de course ; elle ne peut toutefois pas annuler un e-mail déjà accepté par SMTP.


### Relecture du correctif Finance et seconde correction
La relecture des fichiers après commit a identifié un défaut dans le chemin de récupération d'un lease Finance expiré : le publisher passait la ligne à `failed` sans ramener `available_at` à l'instant courant. Le job remis en file pouvait donc refuser de la traiter si l'ancienne date de disponibilité était encore future. Correction : la récupération d'un lease expiré positionne désormais `available_at = now()`. Le test de reprise vérifie cette éligibilité immédiate.

La relecture a également renforcé les deux jobs Orders/Finance : le passage à `sent` exige maintenant un token propriétaire et un lease encore valide au moment de l'écriture finale. Cela évite qu'une tentative arrivée à expiration écrive un succès tardif après avoir perdu son droit de propriété.

Validation restant nécessaire : exécuter localement les suites Finance et Orders sur MySQL, puis tester deux workers/publishers concurrents sur deux connexions indépendantes. La CI des commits précédents a été annulée ou a échoué ; les exécutions des derniers commits sont encore en cours et ne constituent pas une validation verte.


### Synchronisation du retry Laravel et de `available_at`
La relecture a également détecté une course possible : Laravel peut redélivrer le job selon son `backoff` alors que le timestamp `available_at` enregistré par le job précédent est encore légèrement dans le futur (précision d'horloge/seconde). Le job aurait alors terminé sans traiter la ligne, laissant le publisher appliquer son délai de ré-enqueue. La vérification `available_at` a donc été retirée du job Finance : le publisher reste responsable de ne dispatcher que les lignes dues, tandis qu'une redélivrance déjà planifiée par Laravel est autorisée à réclamer la ligne. Un test de régression couvre ce décalage d'une seconde.

### Correction MySQL — vérification du lease sans compteur de lignes modifiées
Le test de reprise a révélé que le job passait bien la ligne à `sending` et attribuait un token, mais quittait ensuite `handle()` sans envoyer le mail. La cause était l'utilisation du nombre de lignes modifiées par un `UPDATE` comme preuve de propriété du lease. Sur MySQL, si `recipient_email` et `updated_at` conservent la même valeur (colonne timestamp à la seconde), le résultat peut être zéro même si la ligne correspond au token courant.

Correction dans `SendInvoiceIssuedEmail` :
- l'écriture du destinataire n'est plus interprétée via son compteur de lignes affectées ;
- la propriété du lease est vérifiée explicitement par `exists()`, avec l'identifiant, l'état `sending`, le token et une expiration encore future ;
- le marquage final `sent` exige également que le lease soit encore valide.

Le test de régression `queued_retry_can_claim_failed_dispatch_when_database_backoff_timestamp_is_ahead_by_a_second` reproduit le scénario MySQL où les dates sont identiques à la seconde. Validation locale MySQL et exécution des suites Finance/Orders encore nécessaires après récupération du commit.


## 18. Revue complémentaire des flux Delivery / Inventory — 10 décembre 2026

### Delivery — points vérifiés

- `delivery:reconcile-missions` est planifiée chaque minute. Le service ne réaffecte pas une mission ayant quitté `awaiting_pickup` ; la contrainte unique sur `cooperative_order_id` empêche la création de deux missions pour une même sous-commande.
- Le listener `CreateDeliveryMission` et la réconciliation utilisent le même notifier. Celui-ci verrouille la mission, vérifie le transporteur actif/vérifié/non verrouillé et contrôle l'existence d'une notification database pour cette mission avant d'en créer une nouvelle.
- L'annulation d'une mission ne s'applique qu'à l'état `awaiting_pickup`, avec un événement d'historique ; une mission déjà engagée dans le parcours transporteur n'est pas annulée silencieusement.
- Le COD est écrit dans `delivery_cod_event_outbox` dans la transaction de livraison. L'émission immédiate intervient après commit ; en cas d'échec, la ligne reste pending avec erreur et prochaine disponibilité. La commande `delivery:publish-cod-outbox` reprend les événements échus.
- Le handler Finance crée les reçus partiels/final et allocations avec des clés métier idempotentes. Le replay du COD ne doit donc pas créer un deuxième reçu pour la même sous-commande.

### Inventory — points vérifiés

- Les mutations de réservation produisent les messages outbox dans la transaction métier ; le publisher prend une ligne avec verrou, émet l'événement, puis marque la ligne publiée dans la même transaction.
- L'évaluateur d'alertes verrouille le stock et gère les épisodes actifs de rupture / seuil bas ; les transitions de déclenchement et de levée créent chacune un message outbox.
- La commande de réconciliation parcourt les stocks par chunks et évalue chaque solde dans une transaction.
- L'expiration automatique cible les réservations temporaires actives échues ; les réservations persistantes conservées jusqu'à l'exécution ne sont pas sélectionnées si leur échéance est nulle.
- Les événements d'alertes et de signalements sont routés par les dispatchers Identity, qui appliquent les filtres de rôle, statut, vérification, verrou d'urgence et périmètre coopératif.

### Correction appliquée

Dans `PublishInventoryOutbox`, l'exception de publication était enregistrée dans `last_error` et la ligne était reprogrammée à +5 minutes, mais l'exception n'était pas transmise au logger Laravel. Ajout de `report($exception)` après l'enregistrement de l'échec pour rendre l'incident visible dans les journaux et systèmes de monitoring.

Commit : `377f2c5dfa59fd0552d2a1302b5dcb1a1c2a7843` — `Log Inventory outbox publication failures`.

### Validation locale à effectuer

Les deux suites précédentes Finance et Orders sont confirmées vertes par l'utilisateur. Le nouveau correctif Inventory n'a pas encore été exécuté localement. Après récupération du commit, exécuter :

```bash
php artisan test tests/Feature/Domains/Inventory
php artisan test tests/Feature/Domains/Delivery
php artisan test tests/Feature/Domains/Finance/FinanceIssuanceTest.php
php artisan test tests/Feature/Domains/Orders/CustomerOrderNotificationOutboxTest.php
```

Cette revue statique ne remplace pas les tests MySQL multi-connexions ni la vérification de fonctionnement réel du scheduler et des workers sur le VPS. Aucun statut production n'est déclaré.


## 19. Rejeu COD Delivery — suppression d'une réémission après publication — 10 décembre 2026

La revue du chemin idempotent `markDelivered()` a révélé que `scheduleCodReceiptEvent()` appelait `insertOrIgnore()`, puis enregistrait systématiquement un callback `afterCommit`. Lorsqu'une mission était déjà livrée et que son outbox existait en état `published`, l'insertion était ignorée mais le callback émettait tout de même une nouvelle fois `DeliveryCodCollected`. Les reçus Finance étaient protégés par leurs clés métier, mais l'événement était réémis inutilement hors du mécanisme de reprise.

Correction : le callback immédiat n'est maintenant enregistré que si `insertOrIgnore()` confirme la création d'une nouvelle ligne. Si la ligne existe déjà (pending ou published), le publisher planifié reste responsable de toute reprise. Le test transporteur vérifie qu'un second appel idempotent sur une mission livrée n'émet pas un second événement et que l'outbox conserve une seule ligne publiée.

Commits :
- `e6fb023485ea0dbacd50099dca65fdcb0f7116d2` — `Prevent duplicate COD event dispatch on delivery replay`
- `42d234af90cd4473eca9aef21e732f2d9ddb5088` — `Assert COD outbox replay does not redispatch published event`

Validation locale requise après récupération du dernier commit : `php artisan test tests/Feature/Domains/Delivery/DeliveryCarrierCodEventTest.php`, puis la suite Delivery complète. Le test n'a pas encore été exécuté sur l'environnement local de l'utilisateur.

### Vérification du rejeu COD par Root

Le test `DeliveryRootCodEventTest::test_root_delivery_confirmation_publishes_cod_event_after_commit` attendait encore deux émissions de `DeliveryCodCollected` après deux appels identiques à `markDeliveredByRoot()`. Cette attente était incompatible avec la règle d'idempotence appliquée au service : la première confirmation crée l'unique ligne outbox et émet l'événement après commit ; le second appel retrouve cette ligne (déjà publiée) et ne doit pas contourner l'outbox par une émission directe.

Le test Root est maintenant aligné sur le test transporteur : une seule émission, une seule ligne outbox, état `published`, une tentative. Les reprises d'un événement qui reste `pending` ou redevient éligible après échec appartiennent au publisher planifié, pas au rejeu de la commande Root.

Commit de test : `e76d60c9deac7ee23b878240a49320b7a89c2469` — `Align Root COD replay test with idempotent outbox`.

Validation locale requise : exécuter le test Root ciblé, puis les deux suites Delivery complètes. Ce changement corrige le contrat de test ; il ne constitue pas une preuve d'exécution locale ni de CI verte.


## 20. Capacité monétaire des snapshots Sales → Orders → Finance — 10 décembre 2026

La lecture des migrations confirme deux capacités distinctes : `products.price DECIMAL(12,2)` (maximum `9 999 999 999.99`) et les montants de commande/facture/reçu en `DECIMAL(14,2)` (maximum `999 999 999 999.99`). Le test initial de calcul exact avait choisi un prix supérieur au maximum Produits ; le fixture a été corrigé pour rester dans le schéma réel.

Un risque réel subsistait au niveau du total : un prix Produits valide multiplié par une quantité entière et augmenté des frais de livraison pouvait excéder le maximum Orders/Finance. Les services Sales et Orders rejettent désormais explicitement les montants non persistables en centimes entiers avant retour du preview ou écriture transactionnelle. Deux tests de non-régression couvrent le rejet côté Sales et côté Orders.

Finance consomme le snapshot confirmé de la sous-commande et ne recalcule pas les montants de lignes ; l'émission de facture copie les montants et lignes confirmés. Le reçu COD additionne ses allocations en unités mineures entières. Les contrôles de cohérence métier entre snapshot et allocations restent un axe de test complémentaire ; aucun défaut Finance supplémentaire n'est confirmé par cette revue statique.

Validation locale requise :
```bash
php artisan test tests/Feature/Domains/Sales
php artisan test tests/Feature/Domains/Orders
php artisan test tests/Feature/Domains/Finance
vendor/bin/pint --test app/Domains/Sales app/Domains/Orders tests/Feature/Domains/Sales tests/Feature/Domains/Orders
```
