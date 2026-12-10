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
