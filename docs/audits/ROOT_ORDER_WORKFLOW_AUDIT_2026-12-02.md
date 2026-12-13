# Audit et corrections — workflow Root des commandes

Date : 2026-12-02  
Branche : `feature/Marketplace`

## Objectif

Garantir que les interventions de `super_admin_root` respectent les workflows métier et les frontières entre Orders, Inventory, Delivery et Finance. Le Root dispose d'une autorité globale, mais ne doit pas pouvoir forcer un statut qui contourne les opérations physiques ou financières.

## Corrections appliquées

### Orders

- Les actions Root « Commencer la préparation » et « Marquer comme prête à l'envoi » passent maintenant par `CooperativeOrderFulfillmentService`.
- Le service de préparation autorise explicitement `super_admin_root` globalement et conserve l'autorisation limitée aux coopératives affectées pour `super_admin`, ainsi que la portée coopérative pour `cooperative_admin` et `user`.
- L'acteur Root est enregistré sous le rôle `super_admin_root` dans l'historique.
- Le motif saisi par Root est conservé dans l'historique des transitions de préparation.
- Le service générique de correction Root ne permet plus les décisions, l'expiration, la préparation ou l'expédition. Il est limité à l'annulation des sous-commandes admissibles.
- Le statut de la commande principale reste calculé depuis les sous-commandes ; Root peut uniquement demander l'annulation globale via le workflow dédié.
- L'annulation globale est refusée si une sous-commande est expédiée, livrée ou en retour, et si aucune sous-commande n'est encore annulable.

### Delivery et Inventory

- Le passage Root à « prête à l'envoi » émet le même événement `CooperativeOrderReadyForShipment` que le parcours coopérative.
- Le listener Delivery crée la mission de manière idempotente.
- Root ne peut confirmer une livraison que par `DeliveryMissionService::markDeliveredByRoot`, après saisie du montant COD exact.
- La confirmation Root consomme la réservation Inventory, marque la mission et la sous-commande comme livrées, et conserve un événement de livraison avec le motif Root.
- L'annulation Root d'une sous-commande libère la réservation active et publie `CooperativeOrderCancelled`. Delivery annule la mission encore en attente de prise en charge.
- L'écran Root affiche le transporteur, le statut de mission, les montants COD, les dates de prise en charge/livraison et les événements transporteur. Le formulaire de confirmation est masqué si la mission est absente.

### Finance

- Finance écoute désormais `CooperativeOrderCancelled`.
- Après validation de l'annulation, Finance relit le nombre de sous-commandes encore éligibles au parcours COD via `OrderDeliveryDetailsReader`, puis réévalue le reçu final.
- Cela permet de finaliser le reçu global lorsqu'une sous-commande a été livrée et encaissée et que les sous-commandes restantes sont ensuite annulées.
- Les reçus partiels et finaux restent créés de manière idempotente ; aucun reçu émis n'est modifié.

## Relations inter-domaines vérifiées

| Domaine émetteur | Contrat / événement | Domaine consommateur | Effet |
|---|---|---|---|
| Orders | `CooperativeOrderReadyForShipment` | Delivery | Création idempotente de mission |
| Orders | `CooperativeOrderCancelled` | Delivery | Annulation d'une mission en attente de prise en charge |
| Orders | `CooperativeOrderCancelled` | Finance | Réévaluation de la finalisation du reçu COD |
| Orders | `InventoryReservationManager` | Inventory | Réservation/libération pilotée par les services Orders |
| Delivery | `InventoryReservationManager` | Inventory | Consommation de la réservation au pickup ou à la confirmation Root |
| Delivery | `OrderDeliveryStatusUpdater` | Orders | Synchronisation des statuts expédié/livré |
| Delivery | `DeliveryCodCollected` | Finance | Création du reçu partiel et tentative de reçu final |
| Finance | `OrderDeliveryDetailsReader` | Orders | Lecture du snapshot de commande et du nombre de sous-commandes éligibles |

Aucun accès direct au modèle Inventory depuis le domaine Delivery n'a été ajouté. Finance utilise l'événement Orders et le contrat de lecture Orders, sans modifier les modèles Orders.

## Tests ajoutés

- `CooperativeOrderControllerTest::test_root_uses_the_orders_fulfillment_workflow_and_creates_delivery_mission`
- `CooperativeOrderControllerTest::test_root_delivery_confirmation_requires_exact_cod_and_is_idempotent_across_domains`
- `CooperativeOrderControllerTest::test_root_cancellation_releases_stock_and_cancels_pending_delivery_mission`
- `FinanceIssuanceTest::test_partial_cod_receipt_is_finalized_when_remaining_suborder_is_cancelled`

Ces tests couvrent les transitions Root, les événements Delivery, la libération/consommation du stock, le contrôle COD exact, l'idempotence et la finalisation Finance après annulation.


### Décision Root immédiate ou à H+24

- Le Root peut désormais confirmer ou refuser toute sous-commande encore au statut `AWAITING_COOPERATIVE`, sans attendre H+24.
- H+24 reste le seuil d'escalade et de notification ; il n'est plus une condition d'autorisation pour Root.
- La décision Root exige toujours un motif et passe par `CooperativeOrderResponseService::decideOnBehalf` : confirmation = réservation Inventory + événements/notifications habituels ; refus = motif, historique et agrégation Orders.
- Le menu Root expose maintenant un accès direct « Commandes à valider » filtré sur les sous-commandes en attente.
- La page de détail présente les actions Root de confirmation/refus dès qu'une sous-commande est en attente, que l'on soit avant ou après H+24.
- Le test qui interdisait la décision Root avant H+24 a été inversé pour vérifier qu'une décision anticipée est acceptée. Le test H+24 reste en place pour vérifier que l'intervention reste possible après l'escalade.

## Périmètre des transitions Root — V1 validé

| Statut actuel | Action Root autorisée en V1 | Workflow exécuté |
|---|---|---|
| `AWAITING_COOPERATIVE` | Confirmer ou refuser | `CooperativeOrderResponseService::decideOnBehalf` ; réservation Inventory à la confirmation, motif/historique et notifications |
| `CONFIRMED` | Démarrer la préparation | `CooperativeOrderFulfillmentService::startPreparation` ; historique et notification client |
| `PREPARING` | Marquer prête à l'envoi | `CooperativeOrderFulfillmentService::markReadyForShipment` ; événement Orders puis création idempotente de mission Delivery |
| `READY_FOR_SHIPMENT` | Annuler avant prise en charge, ou confirmer exceptionnellement la livraison si mission existante | Annulation : libération stock + annulation mission en attente. Livraison : mission Delivery, consommation stock, statut Orders et reçu COD Finance |
| `SHIPPED` | Confirmer exceptionnellement la livraison après confirmation du transporteur et COD exact | Workflow Delivery + Inventory + Orders + Finance ; aucune modification manuelle du statut expédié |
| `DELIVERED` | Aucune nouvelle transition V1 | Statut final ; répétition de la même confirmation de livraison idempotente |
| `REFUSED`, `EXPIRED`, `CANCELLED` | Aucune nouvelle transition | États terminaux pour le workflow V1 |

Les statuts `SHIPPED` (pilotage direct Root), `RETURNED` et les remboursements ne sont pas des actions Root V1. Le transporteur reste seul responsable du passage normal à `SHIPPED` et `DELIVERED`. Le Root peut uniquement confirmer exceptionnellement une livraison après appel au transporteur, avec le montant COD exact. Le statut de la commande principale demeure une agrégation des sous-commandes ; aucune action Root ne le force directement.

Le test de workflow Root vérifie aussi explicitement le rejet des tentatives de forçage `SHIPPED`, `RETURNED` et `EXPIRED`, ainsi que le caractère obligatoire du motif.

## Vérification locale requise

Les fichiers et relations ont été relus après les modifications via la branche GitHub. L'exécution de PHP/PHPUnit sur l'environnement Laragon de l'utilisateur n'est pas disponible depuis cette session ; **aucun test n'est déclaré passé ici**.

À exécuter localement depuis `C:\\laragon\\www\\Mahline_v1` :

```bash
php artisan test tests/Feature/Domains/Orders/CooperativeOrderControllerTest.php
php artisan test tests/Feature/Domains/Finance/FinanceIssuanceTest.php
php artisan test
vendor/bin/pint --test
```

Vérifier ensuite manuellement le parcours Root : décision H+24 → préparation → prête à l'envoi → mission Delivery → confirmation transporteur + montant COD exact → reçu Finance ; puis tester l'annulation avant pickup et vérifier mission annulée + stock libéré.


## Mise à jour documentaire — 2 décembre 2026

L'état d'implémentation a évolué depuis la rédaction de cet audit. Pour distinguer les fonctions présentes, les limites V1/V2 et les validations locales restantes, consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../IMPLEMENTATION_STATUS_2026-12-02.md). Les constats datés restent historiques lorsqu'ils décrivent explicitement une révision antérieure.
