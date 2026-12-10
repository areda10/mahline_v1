# Delivery V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 18 fichiers PHP du domaine, migration, provider, événements, contrôleurs, vues et 5 tests Feature ; recette navigateur et supervision à poursuivre

## 1. Responsabilité

Delivery possède les transporteurs, missions, états de livraison, événements de suivi, collecte COD et affectation des missions. Orders conserve les statuts commerciaux de sous-commande ; Inventory conserve les réservations et mouvements physiques ; Finance possède les reçus COD et leur rapprochement.

## 2. Modèles et stockage

- DeliveryCarrier : transporteur, user_id unique, email de contact unique, is_global, is_active, soft delete.
- DeliveryMission : carrier_id nullable, cooperative_order_id unique, status, cod_expected_amount, cod_collected_amount, picked_at, delivered_at.
- DeliveryShipmentEvent : historique immuable par mission, event_type, acteur, metadata et occurred_at.

Une mission maximum est créée par sous-commande. Une mission sans transporteur peut exister avant la configuration du transporteur global. Les tables sont créées par la migration du domaine Delivery sous app/Domains/Delivery/Database/Migrations.

## 3. Devis de livraison V1

InitialFlatRateDeliveryQuoteProvider produit un devis par coopérative commandée :
- tarif configurable delivery.initial_fee_per_cooperative, 40.00 MAD par défaut ;
- montant strictement positif et deux décimales max ;
- référence ULID, issued_at et expires_at ;
- durée configurable delivery.quote_ttl_minutes, 30 minutes par défaut ;
- devise MAD et code INITIAL_FLAT_PER_COOPERATIVE.

Orders conserve le snapshot du devis dans chaque sous-commande. Le montant de livraison est par coopérative, pas un seul tarif global par panier.

## 4. Affectation automatique au transporteur global

V1 utilise une seule société/structure de livraison globale active :
- DeliveryCarrierManagementController est un workflow Root de création de la société et du compte transporteur via Identity DeliveryCarrierAccountProvisioner ;
- l'index unique is_global empêche plusieurs transporteurs globaux ;
- à la création du transporteur, les missions sans carrier_id lui sont affectées et les notifications sont envoyées ;
- quand une sous-commande passe ready_for_shipment, CreateDeliveryMission crée une mission unique et l'assigne au transporteur global actif s'il existe ;
- si le transporteur n'était pas encore configuré ou si l'événement a échoué, DeliveryMissionReconciliationService synchronise toutes les sous-commandes prêtes, sans doublon et sans réaffecter une mission déjà attribuée ;
- la notification est idempotente et n'est envoyée que si le compte transporteur est actif, vérifié par email, non verrouillé et doté du rôle delivery_carrier actif.

Le transporteur reçoit donc automatiquement toutes les missions éligibles ; V1 ne propose pas de sélection manuelle par coopérative ou par Root. La sélection de transporteur/zone reste V2.

## 5. Cycle de mission

États utilisés par le workflow V1 :
- awaiting_pickup : mission créée et assignée ;
- picking : transporteur a pris en charge la mission ;
- delivered : livraison confirmée et COD encaissé exactement ;
- cancelled : mission annulée avant prise en charge par un événement Orders.

DeliveryMissionService :
- markPicked : vérifie que le transporteur connecté est bien l'affectataire ; rejoue la consommation Inventory de façon idempotente (no-op pour les nouvelles commandes déjà consommées par Orders au passage ready_for_shipment, rattrapage des anciennes missions si leur réservation est encore active) ; passe la mission picking ; met la sous-commande Orders à shipped et écrit l'événement de suivi ;
- markDelivered : exige l'état picking et un montant collecté exactement égal au COD attendu ; stocke le montant et la date, écrit l'événement, marque la sous-commande Orders delivered ; le service publie le fait DeliveryCodCollected via DB::afterCommit ;
- markDeliveredByRoot : Root peut confirmer la livraison après confirmation téléphonique du transporteur, motif obligatoire, montant COD exact ; le service publie DeliveryCodCollected après commit.

Le replay d'une livraison déjà enregistrée est idempotent uniquement si le montant est strictement identique au montant attendu et au montant collecté enregistré. Un écart est refusé.

Le COD attendu est le grand_total de la sous-commande, incluant ses articles et son devis de livraison. La devise est MAD.

## 6. Annulation de mission

CancelDeliveryMissionForCooperativeOrder écoute CooperativeOrderCancelled. La mission n'est annulée que si elle existe et reste awaiting_pickup. Une mission déjà prise en charge n'est pas silencieusement annulée par ce listener ; le workflow de sécurité/retour doit traiter ce cas séparément.

## 7. Liaisons inter-domaines

| Domaine | Contrat / événement | Rôle |
|---|---|---|
| Orders → Delivery | CooperativeOrderReadyForShipment | Créer une mission lorsque la sous-commande est prête |
| Orders → Delivery | CooperativeOrderCancelled | Annuler une mission non prise en charge |
| Delivery → Orders | OrderDeliveryStatusUpdater | Marquer shipped puis delivered, historique et agrégation |
| Orders → Delivery | ReadyForShipmentSuborderReader | Réconcilier les missions manquantes |
| Orders → Delivery | OrderDeliveryDetailsReader | Lire snapshots, client, coopérative et lignes sans faire d'Orders le propriétaire de mission |
| Orders → Inventory | InventoryReservationManager | Consommer la réservation avant création de mission, au passage ready_for_shipment |
| Delivery → Inventory | InventoryReservationManager | Rejouer idempotemment la consommation au picking pour les missions historiques ; aucune seconde sortie si déjà consommée |
| Delivery → Finance | DeliveryCodCollected | Émettre le fait d'encaissement COD après commit |
| Delivery → Identity | DeliveryCarrierAccountProvisioner | Créer le compte transporteur et lui attribuer le rôle |
| Delivery → Notifications | DeliveryMissionAssignedNotification | Alerter le transporteur de ses missions |

Le provider Delivery lie DeliveryQuoteProvider à InitialFlatRateDeliveryQuoteProvider, charge ses migrations et écoute les deux événements Orders.

## 8. Autorisations et workspace

Le transporteur ne peut lister/ouvrir/modifier que les missions dont carrier_id correspond à son DeliveryCarrier global actif. Le service revalide la correspondance user_id ↔ carrier_id avant mutation.

L'interface transporteur contient la liste filtrable (awaiting_pickup, picking, delivered), recherche par référence/coopérative/client, dates et détail mission. Actions disponibles : prise en charge et livraison avec montant encaissé. Root dispose d'un workspace des missions et d'un écran de configuration du transporteur global.

## 9. Tests présents

L'arbre contient 5 tests Feature Delivery :
- DeliveryNotificationRoutingTest ;
- DeliveryRootCodEventTest ;
- InitialFlatRateDeliveryQuoteProviderTest.

Les tests doivent couvrir l'affectation, la réconciliation, l'isolation carrier_id, les transitions, le montant COD exact et les événements Finance. L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 ; aucun résultat nouveau n'est affirmé pour cette cartographie.

## 10. Écarts et contrôles ouverts

1. Recetter le transporteur global, la création du compte Identity, la première connexion/changement de mot de passe et la notification.
2. Vérifier la réconciliation de toutes les missions prêtes quand le transporteur est créé après les premières commandes.
3. Vérifier l'idempotence de la notification et l'absence de double mission lors d'un événement rejoué.
4. Vérifier la consommation Inventory atomique dans Orders avant ready_for_shipment, le replay idempotent Delivery → Inventory pour les anciennes missions, puis Delivery → Orders shipped/delivered ; simuler un échec Finance après commit.
5. Vérifier la collecte COD exacte, les replays et la non-duplication du reçu Finance, y compris le parcours Root.
6. Vérifier qu'une mission déjà picking ne peut pas être annulée par un simple événement d'annulation Orders ; documenter le traitement V1/V2.
7. Confirmer le calendrier et l'exploitation de DeliveryMissionReconciliationService : l'index le déclenche actuellement en ouvrant le workspace transporteur ; la supervision hors connexion doit être examinée.
8. Vérifier le cas transporteur inactif/supprimé, utilisateur désactivé/verrouillé, email non vérifié et absence de carrier.
9. V1 n'inclut pas le choix d'un transporteur parmi plusieurs, géolocalisation, optimisation de tournée, preuve photo/signature, refus client, retour ou gestion d'échec de livraison.

## 11. Références et épuration

- Ce rapport est la cartographie du code Delivery et des liaisons.
- DELIVERY_V1_SPECIFICATION.md reste la spécification fonctionnelle.
- DELIVERY_CARRIER_WORKSPACE.md reste l'audit ciblé du workspace transporteur.
- ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md reste le document transversal historique, à lire avec les références propriétaires Orders/Finance/Delivery.
- ORDERS_V1_IMPLEMENTATION_AUDIT.md décrit le statut commercial.
- INVENTORY_V1_IMPLEMENTATION_AUDIT.md décrit les réservations physiques.
- FINANCE_V1_IMPLEMENTATION_AUDIT.md décrira la réception du fait COD et le reçu.

Aucune mission, affectation ou donnée COD n'a été supprimée.


## 11. Correctifs livraison et COD — 7 décembre 2026

### COD carrier — événement manquant corrigé

Le contrôleur carrier dispatchait DeliveryCodCollected directement après DeliveryMissionService, alors que le service Root dispatchait lui-même après commit. La responsabilité de l'événement était donc différente selon le rôle et un appel direct au service carrier ne produisait aucun reçu Finance.

Correctif :
- DeliveryMissionService::markDelivered publie désormais DeliveryCodCollected via DB::afterCommit, comme le flux Root.
- Une répétition idempotente d'une mission déjà livrée republie le même événement si le montant exact correspond, sans dupliquer l'historique ni la transition.
- DeliveryMissionController ne construit plus le payload Finance et ne dispatch plus l'événement lui-même.
- Si le snapshot OrderDeliveryDetails est absent, la transaction de livraison échoue au lieu de marquer delivered sans déclencher Finance.
- Nouveau test DeliveryCarrierCodEventTest vérifie émission et replay ; DeliveryRootCodEventTest couvre le flux Root et le nouveau contrôleur Root.

### Action Root de confirmation livraison

Le service markDeliveredByRoot existait mais n'était pas exposé dans l'interface Root. Ajout :
- POST root/back-office/delivery-missions/{mission}/delivered ;
- validation du montant COD exact à 2 décimales et motif obligatoire ;
- formulaire Root dans le tableau global des missions pour awaiting_pickup/picking ;
- la confirmation Root consomme la réservation, met la sous-commande delivered, trace l'acteur/motif et déclenche COD après commit.

### Blocage sécurité

OrderDeliveryStatusUpdateService appelle maintenant OrderSafetyHoldManager::assertCanShip avant les transitions shipped/delivered. Comme le consommateur Delivery exécute ces transitions dans la même transaction que la consommation de réservation, un hold provoque le rollback de la consommation. ReadyForShipmentSuborderQueryService exclut les sous-commandes ayant un hold actif afin de ne pas créer/assigner de nouvelles missions pendant le blocage.

### Points ouverts

1. Le formulaire de création transporteur demande un mot de passe temporaire Root ; Identity marque must_change_password=true mais n'envoie pas de lien reset. La remise du secret est manuelle/hors bande ; envisager le flux ResetLink comme pour activation Root.
2. DeliveryMissionController::index exécute la réconciliation en lecture ; cela écrit/assigne des missions à chaque accès. À terme, déplacer le rattrapage dans une commande planifiée tout en conservant le mode recovery.
3. Aucun écran de remplacement/réaffectation transporteur n'est livré ; V1 reste un transporteur global unique.
4. Refus de livraison, retour, encaissement partiel, preuve photo/signature, géolocalisation et multi-transporteurs restent hors V1/V2.
5. Scheduler/queue et notifications transporteur doivent être testés en production.



## 14. Concordance complète du workflow — 7 décembre 2026

### Affectation et récupération

- V1 supporte une seule DeliveryCarrier `is_global = true`, liée à un compte Identity `delivery_carrier` ; la contrainte unique et le contrôleur Root empêchent la création d'une deuxième société globale.
- À ready_for_shipment, CreateDeliveryMission crée une mission unique par sous-commande, `awaiting_pickup`, avec COD attendu égal au total de la sous-commande. Si le transporteur global n'existe pas encore, carrier_id reste null.
- À la création du transporteur global, les missions sans carrier_id sont affectées et une notification est envoyée au compte actif/vérifié/déverrouillé. Le service de réconciliation récupère aussi les sous-commandes ready_for_shipment sans hold et crée/affecte les missions manquantes sans doublon ni réaffectation.
- `DeliveryMissionController::index` déclenche cette réconciliation pendant l'accès à la page : lecture non pure avec écriture/notifications. Dette technique déjà identifiée ; déplacer vers une commande planifiée tout en conservant un mécanisme de recovery.

### États et mouvement de stock

- Mission : awaiting_pickup → picking → delivered ; une mission peut être cancelled avant prise en charge par événement Orders. L'événement historique est conservé.
- À picking, Delivery consomme la réservation Inventory dans la même transaction, puis Orders passe la sous-commande à shipped. Un hold de sécurité actif provoque l'échec de transition et le rollback de la consommation.
- À delivered, le montant encaissé doit être exactement égal au COD attendu en MAD (2 décimales). Pas d'encaissement partiel ni d'écart autorisé en V1.
- La transition met à jour Orders et programme DeliveryCodCollected après commit. Le replay du même montant sur une mission déjà livrée réémet le fait pour reprise Finance sans dupliquer l'historique ; un montant différent est rejeté.
- Root peut confirmer la livraison d'une mission awaiting_pickup ou picking avec motif (3 caractères minimum), montant COD exact ; si la mission n'a pas encore été prise en charge, Root consomme aussi la réservation, renseigne picked_at/delivered_at, trace l'acteur et déclenche le même fait COD.

### Devis et facturation

- InitialFlatRateDeliveryQuoteProvider émet un devis distinct par coopérative ; valeur par défaut 40,00 MAD, config `delivery.initial_fee_per_cooperative`, durée 30 min par défaut, code tarif INITIAL_FLAT_PER_COOPERATIVE.
- Le devis expiré est refusé par assertUsable ; Orders conserve un snapshot immuable dans Order/CooperativeOrder.
- Delivery ne crée pas de facture ni de reçu : il émet DeliveryCodCollected après commit. Finance possède l'allocation du COD et les reçus partiels/finals.

### Permissions et interfaces

- Root seul crée le transporteur global via `root.backoffice.delivery-carrier.*`. L'activation du compte et le rôle delivery_carrier sont provisionnés via Identity.
- Le transporteur n'accède qu'aux missions rattachées à son propre DeliveryCarrier global actif ; missionFor filtre carrier_id, ULID seul insuffisant.
- Routes transporteur : index, détail, picking, delivered ; middleware auth, session active, rôle delivery_carrier. Actions picking/delivered sont throttled.
- Root a une action de confirmation livraison dans le tableau global, avec montant COD et motif.
- Pas d'interface de modification, désactivation ou remplacement du transporteur global ; pas d'affectation manuelle d'une mission à un autre transporteur.

### Couverture et écarts

- 18 fichiers PHP Delivery, 1 migration de domaine, 5 tests Feature dédiés, 6 vues/layouts de mission/carrier.
- Aucun test n'établit une vraie intégration transporteur externe ; le domaine est une orchestration interne avec saisie manuelle des étapes.
- Le formulaire Root exige un mot de passe temporaire et Identity force le changement à la première connexion ; contrairement à l'activation Root récente, aucun reset link automatique n'est envoyé ici. Le secret est remis hors bande.
- Pas de refus de livraison, retours, preuves photo/signature, géolocalisation, tarification par zone, multi-transporteurs, suivi externe, encaissement partiel ou rapprochement cash avancé.
- `DELIVERY_V1_IMPLEMENTATION_AUDIT.md` est la référence d'implémentation ; `DELIVERY_V1_SPECIFICATION.md` reste le contrat fonctionnel et `ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md` le workflow métier transversal. Ne pas dupliquer les détails techniques entre ces documents.


## Addendum de concordance transactionnelle — 7 décembre 2026

### Modèle et affectation

- 18 fichiers PHP Delivery et 5 tests Feature dédiés.
- Une seule société de livraison globale active est supportée. DeliveryCarrier est lié à un compte Identity ; Root crée le carrier et le compte par DeliveryCarrierAccountProvisioner.
- Une mission unique est créée par sous-commande grâce à l'unicité cooperative_order_id. carrier_id peut être nul si la société n'est pas encore configurée.
- CreateDeliveryMission écoute CooperativeOrderReadyForShipment. Si le carrier existe, il assigne et notifie ; sinon la mission reste non assignée.
- DeliveryMissionReconciliationService rattrape les sous-commandes prêtes, sans hold actif, crée les missions manquantes ou assigne les missions sans carrier. Il ne réassigne pas une mission déjà attribuée.
- DeliveryMissionController::index déclenche la réconciliation, donc l'accès à la page a un effet d'écriture/notification. Ce n'est pas un simple GET pur ; déplacer à terme vers une commande planifiée tout en gardant un recovery explicite.

### Mouvement de stock, Orders et COD

- awaiting_pickup → picking consomme la réservation Inventory sous transaction et appelle OrderDeliveryStatusUpdater::markShipped.
- picking → delivered exige que le COD encaissé égale exactement le montant attendu, au centime près. Le service enregistre l'événement de livraison, met Orders à delivered et émet DeliveryCodCollected après commit.
- Un replay d'une mission déjà delivered n'accepte que le même montant exact ; il réémet le fait COD après commit pour permettre à Finance de reprendre un échec downstream sans dupliquer l'historique de livraison.
- Root peut confirmer une livraison depuis awaiting_pickup ou picking, avec motif d'au moins 3 caractères et COD exact ; si nécessaire, il consomme la réservation avec la même clé idempotente, puis met à jour Orders et émet le fait COD après commit.
- L'annulation d'une sous-commande ne marque une mission cancelled que si elle est encore awaiting_pickup ; une mission picking/delivered n'est pas réécrite.

### Devis

InitialFlatRateDeliveryQuoteProvider crée un devis par coopérative distincte, par défaut 40,00 MAD, tarif positif, expiration par défaut 30 minutes et code INITIAL_FLAT_PER_COOPERATIVE. Orders conserve le snapshot du devis ; Delivery ne crée pas de facture/reçu et ne possède pas le COD comptabilisé.

### Risques / limites

- Pas de multi-transporteurs, affectation manuelle, réaffectation, API externe, tracking, preuve photo/signature, géolocalisation, refus livraison, retour, COD partiel ou rapprochement cash.
- Le formulaire Root du carrier exige un mot de passe temporaire remis hors bande ; contrairement à l'activation Root des utilisateurs, aucun reset-link automatique n'est envoyé par ce flux.
- Les 5 tests dédiés ne couvrent pas un véritable prestataire externe. Vérifier le scheduler, notifications, comptes carrier, MySQL et parcours réel.
- Ce rapport est la référence technique Delivery. DELIVERY_V1_SPECIFICATION.md conserve les décisions fonctionnelles ; le document transversal d'invoicing/COD conserve uniquement le parcours métier. Les anciennes règles multi-transporteurs y sont historiques et remplacées pour V1 par le carrier global unique.


## Correctif de publication COD Root — 7 décembre 2026

Le parcours Root appelle DeliveryMissionService::markDeliveredByRoot, qui publie déjà DeliveryCodCollected via DB::afterCommit. Le contrôleur Orders ne republie plus cet événement après le retour du service. Une confirmation Root normale produit donc une seule publication COD ; le rejeu volontaire d'une mission déjà livrée conserve la republication idempotente du service pour permettre à Finance de reprendre un traitement échoué. Le test DeliveryRootCodEventTest vérifie exactement une publication sur le parcours HTTP Root.


## Bon de livraison PDF — 7 décembre 2026

Le workspace transporteur expose un PDF opérationnel distinct de la facture Finance. Le téléchargement est disponible uniquement pour une mission au statut `delivered`, affectée au `DeliveryCarrier` actif lié à l'utilisateur connecté. La requête filtre simultanément par `carrier_id`, identifiant de mission et statut ; un ULID d'une autre mission ou une mission non effectuée ne suffit pas.

Le document est construit à partir du lecteur contractuel Orders `OrderDeliveryDetailsReader` et du snapshot immuable des lignes : références/SKU et valeur de référence, variante, quantité en pièces, prix unitaire, total de ligne, coordonnées client/adresse, sous-total articles, frais de livraison et total de la sous-commande. Il affiche aussi le COD encaissé et la date de livraison. Dompdf désactive le chargement distant ; la réponse est privée, non mise en cache et marquée `nosniff`.

Ce bon n'est pas une facture, ne donne aucun accès Finance au rôle `delivery_carrier` et ne permet pas de télécharger le PDF d'une commande entière regroupant d'autres coopératives. Chaque mission correspond à une sous-commande ; son bon ne contient que les articles et le tarif de livraison de cette sous-commande.

## Audit transversal Delivery ↔ Orders ↔ Inventory ↔ Finance — 7 décembre 2026

### Vérifications de contrats et responsabilités

- Orders publie `CooperativeOrderReadyForShipment` après commit de la transition `preparing → ready_for_shipment`. Delivery crée une mission idempotente par sous-commande ; le lecteur de réconciliation exclut les holds de sécurité actifs.
- Delivery ne modifie pas directement les statuts commerciaux : `OrderDeliveryStatusUpdater` est lié dans `OrdersServiceProvider` à `OrderDeliveryStatusUpdateService`. Ce service vérifie le statut attendu, le hold de sécurité, écrit l'historique Orders, recalcule la commande parent et notifie le client après commit.
- Inventory expose `InventoryReservationManager`. Le transporteur ne peut consommer que via Delivery après vérification de son affectation active ; Inventory conserve l'autorisation de consommation et l'écriture des mouvements.
- Finance écoute le fait Delivery `DeliveryCodCollected` via `FinanceServiceProvider`. Delivery ne crée ni reçu ni facture ; Finance vérifie à nouveau l'égalité attendu/encaissé, crée le reçu partiel et ses allocations, puis verrouille la commande parent avant de tenter le reçu final.
- L'annulation Root d'une sous-commande libère une réservation active ou restaure le stock d'une réservation consommée en annulation de sécurité, recalcule les totaux parent, puis publie `CooperativeOrderCancelled` après commit. Le listener Delivery n'annule que la mission encore `awaiting_pickup`. Le workflow Root interdit l'annulation globale si une sous-commande est déjà `shipped`, `delivered` ou `returned`.

### Points de vigilance confirmés

1. `DeliveryMissionController::index` appelle `DeliveryMissionReconciliationService::synchronize` : le GET de la page peut créer/affecter des missions et envoyer des notifications. Le rattrapage est idempotent, mais cette responsabilité devrait être déplacée vers une commande planifiée ou un job, en conservant un mécanisme manuel de récupération.
2. `DeliveryCodCollected` est dispatché avec `DB::afterCommit`, puis Finance traite le listener de façon synchrone. Le replay du endpoint de livraison peut republier le fait après un échec Finance, et les reçus sont idempotents. Il n'existe toutefois pas de garantie de reprise automatique durable si aucun nouvel appel/replay n'est effectué : un outbox COD avec statut et retry supervisé reste recommandé.
3. `DeliveryMissionService::markDeliveredByRoot` peut confirmer une mission depuis `awaiting_pickup` ou `picking`, consommer la réservation si nécessaire et tracer le motif. Le contrat Orders Root accepte les statuts commerciaux `ready_for_shipment` ou `shipped`, et contrôle les holds ; les opérations sont dans la transaction Delivery afin qu'un refus Orders annule également la consommation Inventory.
4. Le parcours carrier exige `picking` avant `delivered` ; il n'existe pas de collecte partielle. Les missions déjà prises en charge ne sont pas annulées par le listener générique Orders ; les retours/annulations physiques restent un workflow dédié non livré.

### Couverture des tests — inventaire exact

Les fichiers Feature Delivery présents dans l'arbre avant les ajouts du 8 décembre étaient : `DeliveryCarrierCodEventTest`, `DeliveryMissionPdfTest`, `DeliveryNotificationRoutingTest`, `DeliveryRootCodEventTest` et `InitialFlatRateDeliveryQuoteProviderTest`. Deux tests supplémentaires ont ensuite été ajoutés : `DeliveryCarrierManagementTest` et `DeliveryMissionReconciliationTest`. Les deux tests PDF et la suite Delivery ont été rapportés verts par l'utilisateur pour la correction Cache-Control ; les autres résultats ne sont pas présumés.

### Conclusion d'audit

Aucun défaut bloquant supplémentaire n'est confirmé par cette lecture statique des contrats. Les principaux travaux restants sont la reprise COD durable (outbox), la sortie des écritures du GET de réconciliation, l'activation transporteur sans mot de passe temporaire remis hors bande, et les workflows de retour/preuve/litige. Les tests d'intégration MySQL, les files et la recette navigateur réelle restent à exécuter.



## Vérification opérationnelle complémentaire — 8 décembre 2026

### Affectation initiale et réconciliation

L'audit a identifié deux chemins d'affectation des missions sans transporteur : la configuration initiale du transporteur global et le service de réconciliation. Les deux chemins doivent rester strictement limités aux missions `awaiting_pickup`.

- `DeliveryCarrierManagementController::store` filtre désormais les missions orphelines sur `status = awaiting_pickup` avant affectation initiale. Les missions `cancelled`, `picking` et `delivered` ne sont pas réaffectées.
- `DeliveryMissionReconciliationService::synchronize` n'affecte et ne notifie plus une mission existante qui a quitté `awaiting_pickup`, même si le lecteur Orders la retourne encore comme prête à l'expédition.
- Tests ajoutés : `DeliveryCarrierManagementTest` couvre l'affectation initiale ; `DeliveryMissionReconciliationTest` couvre l'absence de réactivation d'une mission annulée.

### Stabilisation du test de concurrence Inventory

Le test MySQL `InventoryStockConcurrencyTest` supprimait manuellement la coopérative créée par la factory, mais la factory crée aussi une adresse liée à cette coopérative avec une contrainte `RESTRICT`. Le nettoyage supprime maintenant d'abord les adresses de cette coopérative. Ce correctif concerne le teardown de test, pas le comportement métier.

### Validation restante

Les commits de correction sont poussés sur `feature/Marketplace`. Les tests locaux ne sont pas exécutés depuis cet environnement ; attendre les workflows GitHub pour certifier le résultat. La recette Delivery complète doit encore couvrir le navigateur, les comptes transporteur, les files de notifications et la reprise COD durable.

## Correction du cycle Inventory → Orders → Delivery — 9 décembre 2026

L'audit du picking a révélé un défaut d'architecture : le stock était réservé à la confirmation coopérative, mais sa consommation physique (`quantity_on_hand` et mouvement SALE) était reportée au clic du transporteur sur « Valider le picking ». Ce clic était donc couplé à Inventory et échouait si une session de comptage avait verrouillé le stock entre-temps.

Correction sur `feature/Marketplace` :
- la réservation reste créée à la confirmation de la sous-commande ;
- la réservation est consommée dans la même transaction que le passage `preparing → ready_for_shipment` ; si le stock ou le comptage bloque cette opération, le statut reste `preparing` et une erreur métier localisée est affichée ;
- la création de mission reste déclenchée après commit du statut prêt à livrer ;
- le picking transporteur rejoue la consommation avec une clé idempotente : sur les nouvelles commandes déjà consommées à l'étape précédente, c'est un no-op sans nouveau mouvement ; ce garde-fou ne consomme réellement que les anciennes missions dont la réservation était encore active ; le picking enregistre ensuite la récupération physique et le passage commercial à `shipped` ;
- la confirmation Root directe conserve un appel idempotent de compatibilité : si la réservation a déjà été consommée au passage prêt à livrer, aucune seconde sortie n'est enregistrée ;
- l'annulation de sécurité distingue maintenant une réservation active (libération) d'une réservation consommée (retour de stock), sans contourner un verrou de comptage.

Les écrans Orders partagés par cooperative_admin, super_admin, super_admin_root et user expliquent désormais que la sortie de stock intervient au passage prêt à livrer. Les écrans de liste et détail Delivery indiquent que le picking ne déduit pas le stock une seconde fois. Les rapports et mouvements Inventory reflètent automatiquement la sortie à la date de préparation terminée.

Tests de régression ajoutés/mis à jour : `CooperativeOrderFulfillmentServiceTest` vérifie la consommation avant le statut prêt à livrer ; `DeliveryCarrierCodEventTest` vérifie que le picking ne rappelle pas la consommation même si un comptage est actif ; `OrderSafetyHoldServiceTest` vérifie le recours à la réconciliation stock dédiée aux annulations de sécurité.

Attention aux anciennes sous-commandes déjà `ready_for_shipment` avant ce correctif : leur réservation peut encore être active. Il faut terminer tout comptage qui verrouille ces stocks, puis faire régulariser ces réservations avant la prise en charge. Le nouveau workflow évite cette situation pour les commandes qui passent désormais par la transition canonique.

Tests Laravel et recette navigateur Laragon non exécutés depuis l'environnement GitHub ; ils restent à lancer localement.


## Rectification de la frontière Inventory / Delivery — 10 décembre 2026

Cet addendum remplace les passages antérieurs du présent audit qui indiquaient que Delivery rejouait la consommation Inventory au picking ou lors d'une confirmation Root.

- La seule consommation canonique de la réservation est effectuée par Orders pendant la transition transactionnelle `preparing → ready_for_shipment`, avant la publication de `CooperativeOrderReadyForShipment` et la création/affectation de la mission.
- Delivery ne doit plus appeler `InventoryReservationManager::consumeForSuborder` ni au picking du transporteur, ni lors de la confirmation Root. Delivery ne réserve, ne consomme et ne libère aucun stock.
- Le picking enregistre uniquement la prise en charge physique, l'événement de mission et la transition Orders vers `shipped`. La confirmation de livraison enregistre la remise au client, le montant COD exact et le fait `DeliveryCodCollected` après commit.
- Un comptage physique ou un verrou Inventory ne bloque donc pas la prise en charge d'une mission déjà créée en état `awaiting_pickup`. Les blocages de stock doivent être traités avant que Orders n'autorise le passage à `ready_for_shipment`.
- Les anciens passages décrivant une consommation idempotente de compatibilité par Delivery sont obsolètes. Les tests `DeliveryCarrierCodEventTest` et `DeliveryRootCodEventTest` vérifient maintenant l'absence d'appel à `consumeForSuborder` dans ces transitions.

L'affectation reste limitée aux missions `awaiting_pickup`. Le listener de création et le notifier refusent désormais de notifier une mission déjà annulée ou ayant quitté cet état, y compris lorsqu'un événement ReadyForShipment est rejoué. Le test `DeliveryMissionReconciliationTest::test_replayed_ready_event_does_not_notify_a_cancelled_mission` couvre ce cas.

La validation complète du lot reste conditionnée au workflow GitHub Actions déclenché sur `feature/Marketplace`. Le précédent workflow avait échoué dans quatre tests de `CooperativeOrderControllerTest` (trois 404 sur les transitions prêt à l'envoi et un statut de réservation attendu obsolète) ; ces échecs Orders sont distincts des corrections Delivery et doivent être résolus séparément.
