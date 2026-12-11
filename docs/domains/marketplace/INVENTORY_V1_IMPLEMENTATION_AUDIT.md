# Inventory V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 78 fichiers PHP du domaine, des 8 migrations, des providers, contrats et 16 fichiers de tests ; audit UI approfondi et QA MySQL à poursuivre

## 1. Propriété du domaine

Inventory est propriétaire des stocks physiques, du ledger des mouvements, des réservations, des retours en quarantaine, des autorisations de vente en quarantaine, des sessions d'inventaire, des seuils/alertes, des rapports de sécurité, des messages outbox et des enregistrements d'idempotence.

Products reste propriétaire des produits, variantes, unités commerciales et valeurs de référence. Orders reste propriétaire des commandes et de leurs statuts commerciaux. Delivery possède les missions/livraisons. Sales possède panier et checkout. Inventory ne modifie pas les statuts Orders directement.

## 2. Unité de stock et valeurs physiques

Les quantités de stock, réservations, quarantaine, comptage, seuils et mouvements sont des nombres entiers de pièces. Le code interne convertit ces entiers en millièmes techniques pour les calculs et le stockage DECIMAL(…,3), mais la validation métier refuse les fractions.

- ledger canonique : unit_code = u ;
- stockable_type : product ou variant ;
- un stock correspond à un produit simple ou à une variante, jamais au parent d'un produit à variantes ;
- unités commerciales Products autorisées : kg, g, l, ml, u ;
- reference_value Products : entier positif pour toutes les unités, sans conversion de stock ;
- le contenu d'une bouteille 500 ml est 500 ml par pièce ; 200 bouteilles en stock = 200 pièces, pas 100 000 ml.

La migration 2026_12_06_000001_normalize_inventory_unit_codes_to_pieces normalise les codes historiques vers u sans convertir les quantités. legacy_unit_code conserve l'ancienne unité lorsque nécessaire. Le préflight AuditFractionalInventoryQuantities a examiné 32 colonnes de quantité ; l'utilisateur a confirmé localement l'absence de fractions avant migration.

## 3. Initialisation, réception et ajustement

InventoryStockService expose :
- initialize : initialise une seule fois le stock d'un produit/variante opérationnel ; quantité initiale entière, motif et idempotency key obligatoires ; crée le mouvement opening_balance ;
- receive : réception positive entière ; seuls purchase_receipt et production_entry sont acceptés ;
- adjust : ajustement signé non nul, entier, motif et idempotency key obligatoires ; produit un mouvement manuel IN/OUT.

Une seconde initialisation ne remet pas le stock à zéro. Un replay avec même clé et même payload retourne le résultat précédent ; même clé avec payload différent est un conflit. Les opérations verrouillent les lignes, utilisent transaction et audit, et publient inventory.stock.changed via outbox.

## 4. Ledger et historique

InventoryStock, InventoryMovement, InventoryReservation, InventoryReservationItem, InventoryQuarantine, InventoryQuarantineAuthorization, InventoryCountSession/Item, InventoryIdempotencyRecord et plusieurs historiques empêchent les suppressions directes. Les mouvements, éléments de réservation, opérations d'idempotence et comptages validés sont immuables.

Les soldes sont modifiés uniquement par les services Inventory. Les écrans ne doivent jamais faire un update direct de quantity_on_hand, quantity_reserved, quantity_quarantined ou des deltas de ledger.

## 5. Réservations et commandes

InventoryReservationService :
- reserveForSuborder : réserve la sous-commande complète, en transaction, lors de la confirmation coopérative ;
- consumeForSuborder : consomme la réservation au passage Orders `preparing → ready_for_shipment` ; Delivery ne fait qu'un replay idempotent au picking pour compatibilité avec les missions historiques ;
- releaseForSuborder : libère la réservation lorsque l'annulation/refus est autorisé ;
- restoreAfterSafetyCancellation : traite le retour de sécurité selon son workflow.

La réservation est atomique : toutes les lignes de la sous-commande sont réservées ou aucune ne l'est. Les stocks sont verrouillés, les quantités disponibles sont calculées en pièces, et les clés d'idempotence empêchent les doubles réservations. La réservation n'est pas créée au checkout : le checkout pré-évalue la disponibilité ; la confirmation coopérative engage la réservation.

Les états de réservation sont active, consumed, released, expired et safety_returned. Les états commerciaux de commande restent dans Orders.

## 6. Quarantaine et retours

InventoryQuarantineService :
- receiveReturn : enregistre le retour en quarantaine sans le remettre dans le stock vendable ;
- inspect : clôt l'inspection en compliant ou non_compliant, avec motif ;
- authorizeSale : permet, avec motif et quantité bornée, de vendre une partie du stock en quarantaine ;
- revokeSale : révoque l'autorisation, libère les réservations affectées et émet un événement de domaine.

Les retours ne deviennent pas disponibles automatiquement. La quantité en quarantaine, la quantité autorisée, la quantité réservée sous autorisation et la quantité vendable restent des compartiments distincts.

Quand une autorisation de vente en quarantaine est révoquée après confirmation de sous-commandes, Inventory publie un InventoryDomainEvent. Orders/HandleInventoryDomainEvent consomme inventory.quarantine.authorization.revoked et lève un safety hold sur les sous-commandes concernées via OrderSafetyHoldManager. Orders garde la décision commerciale et l'état du hold.

## 7. Comptages physiques

InventoryCountService :
- createSession : crée une session pour une liste de stocks, triée/dédupliquée, avec idempotency key ;
- recordCount : enregistre les quantités réellement comptées et les événements de saisie ;
- validateSession : valide le comptage et applique les écarts via mouvements d'ajustement ;
- cancelSession : annule avec motif.

Les stocks impliqués sont verrouillés. Une session complétée/annulée et ses éléments validés deviennent immuables. Les écarts nécessitent une justification. Les comptages ne réécrivent pas directement l'historique : ils produisent des mouvements.

## 8. Seuils et alertes

InventoryThresholdService définit un seuil entier non négatif, avec motif et idempotency key. InventoryAlertEvaluator recalcule la disponibilité après sauvegarde du stock et gère les épisodes d'alerte. InventoryAlertEpisode conserve déclenchement et résolution ; InventoryThresholdHistory conserve les changements de seuil.

La disponibilité tient compte des réservations normales, quarantaines, autorisations et réservations de quarantaine, et d'une session de comptage active. Les alertes sont dispatchées via les contrats Identity/Notifications.

Le seuil et les épisodes existent en base et dans les services. La complétude du workspace UI et de l'historique d'épisodes doit être vérifiée séparément ; ne pas déclarer l'écran complet sur la seule présence des modèles.

## 9. Rapports de sécurité

InventorySecurityReportService permet de signaler un risque lié à une coopérative ou une sous-commande, avec catégorie, description, urgence et pièces justificatives. Les fichiers sont transmis à Media via PrivateMediaAttachmentUploader ; InventorySecurityReport implémente PrivateMediaAttachmentOwner.

Le rapport suit ses états et événements propres, réponse due/escalade, clôture et réouverture motivées. OrderSafetyHoldManager permet d'imposer un hold de sécurité à la sous-commande. Les commandes d'escalade et notifications sont séparées du cycle de commande.

Les pièces jointes sont privées ; seul le reporter autorisé peut les déposer pendant la fenêtre d'upload définie, et Root peut les consulter selon MediaPolicy.

## 10. Contrats, providers et liaisons

InventoryServiceProvider lie :
- InventoryStockManager → InventoryStockService ;
- InventoryReservationManager → InventoryReservationService ;
- InventoryOrderAvailabilityReader → InventoryOrderAvailabilityService ;
- InventoryCheckoutAvailabilityReader → InventoryCheckoutAvailabilityService ;
- InventoryQuarantineManager → InventoryQuarantineService ;
- InventoryCountManager → InventoryCountService ;
- InventoryThresholdManager → InventoryThresholdService ;
- InventorySecurityReportManager → InventorySecurityReportService ;
- Shared StockUnitChangeGuard → InventoryStockUnitChangeGuardService.

Liaisons sortantes :
- Products : CheckoutCatalog pour résoudre stockables, unités et état ; StockUnitChangeGuard pour verrouiller uniquement la valeur de référence après stock ; l'unité commerciale peut changer sans conversion des pièces ;
- Orders : InventoryDomainEvent et InventoryOrderAvailabilityReader ; listener OrderSafetyHoldManager ;
- Sales : InventoryCheckoutAvailabilityReader pour pré-évaluer la disponibilité sans réserver ;
- Orders : InventoryReservationManager pour consommer atomiquement la réservation avant création de mission ; Delivery : replay idempotent pour les missions historiques et retour d'erreur si une ancienne réservation active reste verrouillée par un comptage ;
- Identity : ActorContextProvider, SuperAdminCooperativeAssignmentReader, dispatchers de notification et utilisateur authentifié ;
- Media : PrivateMediaAttachmentUploader pour les preuves des rapports de sécurité ;
- Audit : AuditWriter pour chaque mutation sensible.

Les migrations sont propres au domaine sous app/Domains/Inventory/Database/Migrations et chargées par InventoryServiceProvider. C'est différent des domaines Cooperatives/Localization/Products dont les migrations sont dans database/migrations ; ne pas uniformiser par déplacement de migrations déjà exécutées.

## 11. Permissions et périmètres

Les services reconstruisent ActorContext depuis actorId, vérifient l'autorisation et la permission d'action, puis bornent la coopérative :
- super_admin_root : toutes les coopératives ;
- super_admin : coopératives affectées ;
- cooperative_admin : sa coopérative ;
- user : seulement les opérations explicitement permises par les permissions seedées ;
- customer/delivery_carrier : pas d'accès de gestion Inventory.

Les contrôleurs HTTP et workspace doivent être vérifiés contre les permissions réellement seedées ; ne pas déduire l'autorisation du seul affichage des boutons.

## 12. Outbox, commandes et exploitation

InventoryOutboxMessage publie les événements après commit ; PublishInventoryOutbox gère les tentatives et erreurs. ExpireInventoryReservations traite les réservations expirées. ReconcileInventoryAlerts réconcilie les alertes. EscalateInventorySecurityReports escalade les rapports. AuditFractionalInventoryQuantities vérifie les fractions historiques.

Les tâches planifiées, workers, fréquence et supervision doivent être configurés sur l'environnement cible ; leur présence en code ne prouve pas leur planification effective.

## 13. Tests et concurrence

L'arbre contient 16 fichiers de tests Inventory, dont services stock, réservation, quarantaine, comptage, seuils, sécurité, disponibilité checkout/order, migrations, notifications, workspace, préflight et concurrency.

InventoryStockConcurrencyTest couvre plusieurs opérations concurrentes (réceptions distinctes, replay de clé, réception et ajustement). Il nécessite PCNTL et MySQL ; sur Windows/Laragon sans PCNTL, le test peut être conditionnellement ignoré. Un skip n'est pas un test exécuté. L'utilisateur a rapporté les tests Inventory et la suite complète verts le 7 décembre 2026 ; les derniers changements Products/Media exigent une nouvelle exécution ciblée.

## 14. Écarts et contrôles ouverts

1. Test de concurrence double initialisation non encore établi dans le corpus identifié ; l'ajouter si absent.
2. Vérifier prévalidation du schéma de migration avant DDL et comparer les colonnes protégées par la migration aux 32 colonnes du préflight.
3. Exécuter migration vierge/rollback sur une base MySQL jetable ; ne jamais risquer la base mahline.
4. Vérifier les limites de transaction entre Inventory et Orders/Delivery, notamment la consommation effective au passage prêt à livrer, le replay historique au picking et les refus/annulations.
5. Vérifier l'outbox et les listeners après commit, les tentatives, les événements dupliqués et l'idempotence.
6. Vérifier la révocation d'une autorisation de quarantaine après réservation/confirmation, la création du hold et sa levée manuelle par Orders.
7. Vérifier que l'UI ne propose pas de réinitialisation, que les réceptions ne servent pas d'ajustement, et que chaque ajustement exige un motif.
8. Vérifier les tableaux, rapports PDF, filtres, photos et affichage des quantités en pièces ; tous les formats affichés doivent rester entiers.
9. Vérifier l'écran d'historique des seuils/épisodes et les notifications réelles.
10. Vérifier la politique d'expiration des réservations et le calendrier d'exécution des commandes.

## 15. Références et épuration

- Ce rapport est la cartographie d'implémentation et des liaisons Inventory.
- INVENTORY_V1_SPECIFICATION.md reste la référence fonctionnelle.
- INVENTORY_V1_TECHNICAL_DESIGN.md reste la référence technique des composants et transactions.
- INVENTORY_V1_DECISIONS_2026-11-21.md reste le registre de décisions.
- INVENTORY_V1_IMPLEMENTATION_TRACKER.md reste le suivi de livraison et des tests.
- PRODUCT_STOCK_PIECE_UNIT_AUDIT_2026-12-06.md reste le rapport ciblé sur l'unité physique pièce.

Les mêmes règles ne doivent plus être recopiées intégralement dans chaque document : utiliser les liens ci-dessus et ne conserver dans chaque document que son rôle spécifique. Aucune table, ligne de stock, réservation ou mouvement n'a été supprimé.


## Addendum — affichage et calcul centralisé des pièces — 7 décembre 2026

Les quantités en base restent DECIMAL(15,3) pour compatibilité, mais la règle métier et les contrôles imposent des nombres entiers de pièces. InventoryStock::availablePieces() calcule on_hand - reserved_normal - quarantined + quarantine_authorized - reserved_quarantine, retourne zéro pendant un comptage actif, et rejette une donnée fractionnaire. InventoryStockQueryService et les tableaux Produits Root/back-office réutilisent maintenant cette méthode ; les anciennes conversions milli et les formats à trois décimales ont été supprimés de ces vues.

Un test Framework couvre le calcul entier, le verrou de comptage et le rejet des fractions. Le dépôt contient maintenant 16 fichiers de tests Inventory dédiés. Exécution locale des nouveaux tests en attente.



### Couverture UI du calcul en pièces — 7 décembre 2026

Les tests Feature Products vérifient désormais l'affichage entier des disponibilités dans le tableau de produits pour cooperative_admin et super_admin_root. Le calcul est centralisé dans InventoryStock::availablePieces ; les tests Framework Inventory couvrent la formule, le verrou de comptage et le rejet d'une valeur fractionnaire.


## Addendum — calculs internes et sorties entières — 7 décembre 2026

Les colonnes Inventory restent DECIMAL(15,3) et les modèles utilisent des casts decimal:3 pour compatibilité. Les services Stock, Counts, Quarantine, Reservations, CheckoutAvailability, OrderAvailability et Threshold utilisent encore un calcul interne fixed-point en millièmes pour éviter les flottants ; leurs validations imposent que la quantité multipliée par 1000 soit divisible par 1000. Cela signifie que les valeurs métier acceptées sont des pièces entières uniquement ; aucun 0,5 pièce n'est accepté. Ce millième est une représentation interne héritée, pas une unité métier.

Le calcul de lecture commun est désormais InventoryStock::availablePieces(), qui vérifie explicitement les quantités entières, applique la formule de disponibilité et renvoie un int. Il est utilisé par InventoryStockQueryService, InventoryAlertEvaluator, InventoryReportService et les tableaux Produits Root/back-office. Le PDF Inventory utilise mahline_quantity avec unité u, qui affiche les valeurs DECIMAL x.000 comme des entiers.

Le refactoring des services d'écriture internes (remplacer leurs conversions milli par des opérations int et supprimer les helpers dupliqués) reste une étape séparée, après validation des flux de réservation, quarantaine, comptage, idempotence et concurrency. Ne pas modifier la précision SQL ni les hashes d'idempotence sans tests de compatibilité.



## Addendum — évolution du contrat Products/Inventory — 7 décembre 2026

Le contrat partagé `StockUnitChangeGuard` expose `hasStockRecord()` ; il n'interdit pas en lui-même le changement d'unité. Products l'utilise désormais pour maintenir l'immutabilité de `reference_value` après stock. Le changement de `unit_id` est autorisé pour produit simple et variante, sans convertir les soldes : Inventory reste en pièces canoniques `u`. L'initialisation accepte encore `u` ou l'ancienne unité commerciale correspondante pour compatibilité d'appel, mais écrit toujours `unit_code = u`.


## Addendum — contrôle de divulgation des quantités et pièces jointes privées — 7 décembre 2026

### Quantités visibles par le rôle user

Décision métier confirmée : le rôle `user` d'une coopérative peut consulter les quantités réellement disponibles de son propre périmètre, notamment `available_quantity` et `available_pieces`, dans le workspace HTML et les endpoints JSON index/show. La visibilité reste strictement limitée à sa coopérative. Les seuils de gestion (`low_stock_threshold`) restent réservés aux rôles autorisés à gérer les seuils ; le rôle `user` ne reçoit pas cette donnée. Les quantités publiques du catalogue restent distinctes et ne doivent pas être exposées.

Le masquage précédent des quantités pour `user` est annulé. Un test Feature vérifie la lecture des deux champs de disponibilité, le masquage du seuil de gestion et l'affichage de la quantité en pièces dans le workspace.

### Pièces jointes des signalements de sécurité

`InventorySecurityReport` implémente concrètement `PrivateMediaAttachmentOwner`. Le reporter peut uploader une pièce jointe `incident_attachment` pendant l'état technique draft ; MediaPolicy exige que l'identifiant du reporter et la coopérative courante correspondent au propriétaire. Le service passe le rapport à open dans la même transaction. La politique Media autorise actuellement la lecture de ces pièces uniquement au Root. Le reporter peut consulter son signalement, mais pas télécharger ses pièces jointes ; les managers de la coopérative consultent les métadonnées du rapport, sans accès aux fichiers. Cette restriction est confirmée par un test MediaPolicy dédié et doit être traitée comme une décision de confidentialité, pas comme un accès reporter livré.


### Matrice de tests — lacunes restantes après cette passe

Les 15 fichiers de tests Feature présents couvrent les services principaux, les permissions, les workflows de stock, les réservations, la quarantaine, les comptages, les alertes, les signalements, la normalisation et la concurrence PCNTL. Les tests ciblés couvrent désormais la visibilité des quantités disponibles pour `user` dans son périmètre JSON/HTML, le masquage des seuils de gestion, et la politique de lecture/upload des pièces jointes privées Inventory.

Il reste à ajouter ou à confirmer explicitement des tests de commandes Console pour :
- expiration des seules réservations temporaires et conservation des réservations dont expires_at est null ;
- publication outbox avec listener qui échoue, rollback de la transaction de publication, attempts, last_error et nouvelle tentative après cinq minutes ;
- réconciliation des épisodes d'alertes après modification externe ou incident d'exécution ;
- escalade idempotente des signalements urgents et absence de levée automatique du safety hold.

La présence des commandes et de leurs entrées Scheduler est vérifiée ; elle ne remplace pas ces tests ni la preuve que cron/Windows Task Scheduler déclenche effectivement schedule:run en production.


### États de disponibilité — décision métier confirmée

Les trois états sont désormais validés et implémentés sur la disponibilité nette : zéro = « Rupture de stock » avec « 0 pièces en stock » ; disponibilité strictement positive et inférieure ou égale au seuil = « Stock faible » avec le nombre de pièces ; disponibilité supérieure au seuil = « En stock » avec le nombre de pièces. Le seuil est inclus dans le niveau faible et la rupture est prioritaire. Le test workspace vérifie le cas exact disponibilité = seuil et le cas zéro. InventoryAlertEvaluator clôt l'épisode « low_stock » lorsque la disponibilité tombe à zéro, pour ne garder que l'épisode « out_of_stock » actif.


### Initialisation à zéro ou positive — décision métier confirmée

L'initialisation du registre accepte une quantité entière égale à zéro ou strictement positive. Les deux parcours sont valides : créer le suivi à zéro puis effectuer la première réception, ou initialiser directement avec le stock physique déjà présent. Une réception ultérieure doit toujours être strictement positive. Le service autorise zéro uniquement pour `initialize`; `receive` conserve son contrôle strictement positif. Le formulaire et la validation HTTP acceptent zéro pour l'initialisation.

Un test Feature couvre le parcours initialisation à zéro puis première réception positive ; les tests existants couvrent l'initialisation positive et les réceptions.

### Autorisation des réservations — correctif de frontière

Le contrôle de service ne laisse plus passer le rôle `customer` sans permission pour `reserveForSuborder` ou `releaseForSuborder`. Les seules réservations V1 sont déclenchées par Orders à la confirmation coopérative ; la consommation reste réservée au workflow Delivery validant le carrier. Un test Feature vérifie les refus customer sur création et libération. Les chemins système d'expiration (`actorId = null`) restent autorisés par le service interne planifié.

## Liaison Delivery — audit transversal du 7 décembre 2026

Inventory expose `InventoryReservationManager` comme contrat consommé par Orders et Delivery. Orders crée la réservation lors de la confirmation de la sous-commande et la conserve jusqu'à fulfillment. Delivery appelle `consumeForSuborder` à la prise en charge physique (`awaiting_pickup → picking`) ; le parcours exceptionnel Root peut consommer au moment de la confirmation de livraison si le picking n'a pas été enregistré.

La consommation est idempotente par clé liée à la sous-commande et sérialisée par verrou sur la réservation et les stocks. Le contrat vérifie l'acteur ; les rôles `delivery_carrier` sont autorisés pour la consommation parce que Delivery a déjà vérifié le lien transporteur actif ↔ utilisateur ↔ mission. Inventory reste indépendant de Delivery et ne possède ni mission ni statut de commande.

Les transitions Delivery et Orders sont exécutées dans la même transaction applicative : si Orders refuse une transition (notamment hold de sécurité actif), la consommation Inventory est rollbackée. L'annulation Root libère une réservation active ; si elle intervient après consommation dans le workflow de sécurité autorisé, Inventory exécute la restauration dédiée. Le workflow Root interdit toutefois l'annulation ordinaire d'une sous-commande déjà expédiée/livrée.

Les quantités de commande et de stock restent des nombres entiers de pièces métier (`u`). Le service conserve une représentation interne millième pour compatibilité des colonnes décimales, mais `normalizeLines` refuse toute quantité non entière (valeur interne non divisible par 1000) et le ledger doit utiliser l'unité canonique `u`. Ne pas interpréter les colonnes DECIMAL ou les chaînes `0.000` comme une autorisation de stock fractionnaire.

Point de vigilance : les retours physiques et la remise en stock après livraison ne sont pas un workflow V1 complet ; ils nécessitent une inspection/autorisation Inventory dédiée et ne doivent pas être simulés par une simple annulation de mission.



## Errata — validation locale du 8 décembre 2026

Le test `InventoryQuarantineServiceTest::test_consuming_a_quarantine_sale_decrements_the_quarantine_batch_and_authorization` référençait une variable `$customer` inexistante comme acteur de réservation. La réservation est une opération de gestion Inventory, non une action client : le test utilise désormais le `$admin` coopératif déjà créé dans le scénario. Le correctif est publié sur `feature/Marketplace` dans le commit `89da047783b192eeaaecd53f7d6c8b2cbe050529`. L'utilisateur confirme que `InventoryQuarantineServiceTest` et la suite Feature Inventory sont vertes après ce correctif.

La revue complémentaire des frontières Products/Sales/Orders/Delivery confirme :
- Products fournit l'unité commerciale et la valeur de référence ; Inventory n'en déduit aucune conversion de stock et conserve le ledger en pièces `u`.
- Sales refuse les quantités de panier fractionnaires et applique une limite de 100 pièces par ligne ; le checkout relit le catalogue et la disponibilité Inventory avant création de commande.
- Orders demeure propriétaire des statuts commerciaux et appelle Inventory via `InventoryReservationManager` pour réserver, consommer, libérer ou restaurer le stock.
- Delivery ne peut consommer qu'après validation de l'affectation active du transporteur à la mission ; Inventory ne dépend pas directement du modèle Delivery.
- Les commandes Inventory d'expiration et de publication outbox sont bien enregistrées dans `routes/console.php` avec exécution périodique.

Aucun nouveau défaut bloquant n'a été confirmé par cette revue statique. Les lacunes de tests Console listées ci-dessus restent ouvertes ; la présence d'un scheduler ne prouve pas le fonctionnement du planificateur système en production.

## Synchronisation du moment de consommation avec le picking Delivery — 9 décembre 2026

La réservation est créée à la confirmation de la sous-commande, mais la sortie physique du stock est désormais comptabilisée au passage `preparing → ready_for_shipment`, dans la transaction Orders. Le transporteur rejoue une consommation idempotente au picking : si la réservation est déjà consommée (cas normal après ce correctif), aucune écriture ni aucun mouvement supplémentaire n'est créé. Ce chemin conserve uniquement la régularisation des missions historiques dont la réservation est encore active. Un comptage démarré après le passage prêt à livrer porte donc sur le stock restant après sortie des articles préparés ; le picking ultérieur peut être enregistré sans toucher au stock verrouillé.

Un comptage actif avant le passage prêt à livrer continue de bloquer la consommation : le système ne doit pas modifier le stock pendant qu'un comptage physique est en cours. Les annulations de sécurité libèrent une réservation encore active ou restaurent une réservation déjà consommée via `cancelForSafety`.


## Audit complémentaire — retours en quarantaine et exhaustivité PDF — 10 décembre 2026

Deux corrections de cohérence ont été intégrées sur feature/Marketplace :

- InventoryQuarantineService::receiveReturn() vérifie désormais, sous verrou de la ligne de stock, qu'une source (stock_id, source_type, source_id) n'a pas déjà été reçue. Une répétition avec une nouvelle clé d'idempotence est un conflit métier contrôlé, et non une erreur SQL 500. Le test de non-double-réception vérifie que la quantité physique, la quantité en quarantaine et le nombre de dossiers restent inchangés après le conflit.
- InventoryReportService calcule les totaux des quatre historiques plafonnés (mouvements 5 000, alertes 1 000, sessions de comptage 100, quarantaines 1 000). Le PDF français, anglais et arabe affiche un avertissement lorsqu'une section est tronquée, avec le nombre de lignes affichées et le total disponible. Les plafonds sont conservés pour éviter une génération PDF non bornée ; l'absence d'avertissement n'est pas une preuve de rétention historique.

La règle de valeur de référence est également synchronisée avec la règle métier confirmée : décimales autorisées pour g/ml, entiers pour kg/L/u ; les quantités de stock et de panier restent des entiers de pièces.

Validation locale requise après synchronisation :
- php artisan test tests/Feature/Domains/Inventory/InventoryQuarantineServiceTest.php
- php artisan test tests/Feature/Domains/Inventory/InventoryReportServiceTest.php
- php artisan test tests/Feature/Domains/Inventory
- vendor/bin/pint --test app/Domains/Inventory tests/Feature/Domains/Inventory
