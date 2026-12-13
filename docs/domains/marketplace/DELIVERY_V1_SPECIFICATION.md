# MAHLINE V1 — Spécification fonctionnelle et technique Delivery

- **Domaine :** Delivery
- **Version :** 0.3 — workflow opérationnel transporteur unique implémenté
- **Date :** 1 décembre 2026
- **Branche :** feature/Marketplace
- **Statut :** workflow opérationnel V1 de base implémenté sur `feature/Marketplace` (compte transporteur, mission, picking, delivered, contrôle COD exact et intégration Orders/Finance) ; preuves photo, retours, litiges et rendu PDF/archivage des reçus restent à livrer.
- **Références métier :** docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md (FR-005 à FR-009, FR-014), docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md.
- **Références architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

> Cette spécification distingue les éléments déjà implémentés des chantiers restant à arbitrer. Le workflow picking/delivered ne vaut pas clôture complète de Delivery V1.

## 1. Ownership et frontières

Delivery est un domaine autonome du monolithe modulaire. Il possède exclusivement :
- les sociétés/partenaires de livraison dans leur représentation opérationnelle Delivery ;
- les contrats opérationnels de service et grilles de tarifs de trajet ;
- les devis logistiques et leur contexte de calcul ;
- les missions, affectations transporteurs, expéditions et colis ;
- le suivi logistique, événements de transport, preuves de remise et de livraison ;
- les incidents logistiques, retours physiques, anomalies et dossiers de litige de transport.

Delivery ne possède pas :
- les commandes, sous-commandes, lignes et statuts commerciaux (Orders) ;
- les stocks, réservations, mouvements et décisions de remise en stock (Inventory) ;
- le panier et l'orchestration précommande (Sales) ;
- les factures, paiements, écritures, commissions et reversements marketplace (Finance) ;
- les comptes, sessions, rôles et permissions générales (Identity) ;
- les fichiers et traitements médias (Media) ;
- les notifications et journaux d'envoi (Communication).

**Frontière critique :** Delivery publie des faits logistiques. Orders reste seul responsable de traduire ces faits en transitions du cycle de vie commercial de la commande. Finance consomme les faits de collecte/livraison et les références COD sans modifier le workflow logistique ou commercial.

## 2. Périmètre V1 et règles validées

### 2.1 Société de livraison unique
- La V1 utilise **une seule société de livraison pour toute la plateforme MAHLINE**. Il n'existe pas de sélection concurrentielle entre plusieurs transporteurs, ni d'attribution au moins-disant.
- Cette société est le partenaire logistique global de MAHLINE. Elle intervient pour les sous-commandes prêtes à être expédiées de toutes les coopératives.
- Chaque mission reste rattachée à une sous-commande coopérative afin de préserver l'origine, le contenu, le tarif et l'historique logistique propres à cette expédition.
- Les tarifs, contrats, transferts et historiques financiers sont suivis pour cette société unique. Les tarifs réels doivent être fournis/validés ; aucune grille ne doit être inventée.
- L'administration de ce partenaire global et la modification de ses coordonnées/contrat relèvent du périmètre administratif autorisé, pas du compte opérationnel transporteur.

### 2.2 Tarification par trajet — FR-005
- Les tarifs sont établis selon le trajet entre la ville de départ et la ville de destination.
- La grille tarifaire doit être fournie par la société de livraison et enregistrée dans Delivery.
- Exemples communiqués pendant la découverte : Casablanca–Casablanca 30 DH, Casablanca–Rabat 40 DH, Casablanca–Tanger 70 DH. **Ces valeurs sont des exemples et ne constituent pas une grille réelle à intégrer.**
- La grille tarifaire réelle est attendue ; aucune valeur ou route manquante ne doit être inventée.
- Devise V1 : MAD, précision monétaire à deux décimales selon les règles transversales validées.
- Les dates d'effet et versions de tarifs doivent être conservées pour que le devis et le snapshot d'une commande restent explicables.

### 2.3 Panier multi-coopératives — FR-006
- Les frais de livraison sont calculés séparément pour chaque expédition : ville de départ de la coopérative → ville de destination du client.
- Le total des frais de livraison du panier est la somme des frais des expéditions concernées.
- Chaque sous-commande coopérative porte son propre périmètre d'expédition et le montant de livraison associé.
- La règle est celle du premier release et peut évoluer ultérieurement ; elle ne doit pas être codée comme une contrainte architecturale immuable.
- La manière de recalculer les frais lorsque l'une des sous-commandes est refusée/annulée ou lorsque toutes le sont reste à préciser.

### 2.4 Parcours de mission avec transporteur unique
1. La coopérative prépare sa sous-commande.
2. Elle la marque « prête à l'envoi » ; Orders consomme alors atomiquement la réservation Inventory et déduit le stock physique.
3. Delivery crée ou active une mission rattachée à cette sous-commande pour l'unique société de livraison configurée.
4. La société de livraison consulte ses missions dans son espace MAHLINE et ouvre chaque commande/sous-commande depuis une ligne cliquable.
5. Le transporteur valide la prise en charge (*picking*) au moment où il récupère physiquement le colis auprès de la coopérative.
6. Le transporteur valide « livré » (*delivered*) après remise effective au client et enregistre le montant COD effectivement encaissé.
7. Chaque transition est horodatée, attribuée au compte transporteur et conservée dans l'historique logistique. Delivery demande à Orders, via son contrat public, d'enregistrer les statuts commerciaux SHIPPED/DELIVERED ; Orders reste propriétaire de ces statuts.
8. Le transporteur collecte auprès du client le total dû (articles + livraison) selon le snapshot de la commande.

La V1 ne comporte ni délai d'offres de 12 heures, ni acceptation concurrente, ni attribution automatique au tarif le moins cher. Une mission prête à l'envoi est directement visible par l'unique société configurée.

### 2.5 Accès dédié de la société de livraison
- La société de livraison dispose d'un espace de connexion MAHLINE dédié et d'un compte opérationnel utilisant une adresse email propre à cette société.
- Le compte est géré par Identity et lié au partenaire Carrier de Delivery ; les identifiants, sessions, vérifications d'email et politiques d'accès restent sous la responsabilité d'Identity.
- Le compte transporteur utilise le rôle Identity `delivery_carrier` et les permissions `delivery.missions.view` / `delivery.missions.update`, sans droits de client, de coopérative ou d'administration générale. Identity provisionne le compte via un contrat dédié ; Delivery conserve l'identifiant logique du compte.
- L'espace transporteur affiche uniquement les missions attribuées à la société globale : liste des missions, détails nécessaires au picking/livraison, informations client strictement nécessaires, montant COD et historique de ses propres actions.
- Les lignes commande/sous-commande sont cliquables et ouvrent le détail autorisé.
- Le transporteur ne voit pas les paniers, adresses secondaires, profils complets, autres données personnelles ou fonctions back-office non nécessaires à la livraison.
- L'accès est journalisé et protégé par session active, policies, vérification d'affectation et limitation des tentatives sensibles.

### 2.6 Preuves photographiques — FR-009
- Avant la remise initiale : la coopérative prend des photos du colis avant remise au transporteur.
- À la prise en charge : le transporteur prend ses propres photos du colis.
- Pendant un retour : le transporteur photographie le colis au moment de la prise en charge du retour.
- À la réception du retour : la coopérative prend ses propres photos et effectue le contrôle.
- Le nombre de photos dépend de l'étape et de l'état du colis ; un minimum d'une photo est obligatoire pour chaque étape concernée.
- MAHLINE bloque le passage à l'étape suivante tant que le nombre requis pour l'étape n'est pas atteint.
- La matrice précise étape × acteur × nombre de photos est encore à définir.
- Les fichiers sont stockés et contrôlés par Media via son contrat public ; Delivery conserve le lien métier, l'étape, l'auteur et les métadonnées nécessaires. Aucun stockage privé parallèle ne doit être créé dans Delivery.

### 2.7 Refus à la livraison, retour et responsabilité des frais — FR-009
- Pour le COD, le client peut annuler tant que la coopérative n'a pas confirmé la sous-commande.
- Après confirmation de la coopérative, cette fenêtre d'annulation COD est terminée.
- Après remise physique du colis au transporteur, la commande ne peut plus être annulée par le parcours d'annulation ordinaire.
- Le client peut refuser le colis au moment de la livraison ; ce refus déclenche une procédure de retour.
- La responsabilité des frais de transport retour dépend du motif :
  - erreur imputable à la coopérative : frais retour à la charge de la coopérative ;
  - produit endommagé pendant le transport : frais retour à la charge du transporteur ;
  - changement d'avis du client alors que le produit est conforme et intact : frais retour à la charge du client.
- Si le produit retourné est endommagé/invendable :
  - dommage pendant le transport retour : responsabilité transporteur ;
  - défaut préexistant avant expédition : responsabilité coopérative ;
  - détérioration causée par le client après réception : responsabilité client.
- Les règles ci-dessus déterminent la responsabilité de principe, mais le mode de calcul, de facturation et de recouvrement des frais reste à définir par Finance/contrats.

### 2.8 Contrôle de retour et anomalies
- À réception du colis retourné, la coopérative effectue un contrôle complet avec photos, vérification des quantités, de l'état et de la conformité du produit.
- Le contrôle et la décision sont effectués **produit par produit**.
- Les produits conformes sont acceptés ; un produit conforme ne doit pas être bloqué uniquement parce qu'un autre produit du colis est non conforme.
- Chaque produit non conforme déclenche une anomalie traçable liée à la commande, au colis et au produit concerné.
- L'analyse détermine si le dommage existait avant expédition, s'est produit pendant le transport ou est imputable au client après réception.
- La coopérative et le transporteur fournissent les preuves relevant de leurs étapes ; MAHLINE centralise l'enquête et applique la décision.
- Un désaccord sur la responsabilité place le dossier en litige ; une intervention humaine est obligatoire avant toute décision finale.

### 2.9 Gouvernance des litiges et contestations
- Le super_admin responsable de la coopérative concernée est l'autorité normale de décision.
- Un super_admin non affecté ne peut ni consulter ni trancher le dossier.
- Si aucun super_admin n'est affecté à la coopérative, le litige reste en attente jusqu'à désignation.
- Si le responsable est impliqué ou conteste la décision, le super_admin_root reprend prioritairement le dossier ; s'il ne peut intervenir, un autre super_admin affecté et non impliqué peut être désigné.
- Le client peut déposer une contestation et des preuves dans les **48 heures suivant la notification** de la décision.
- Une seule contestation client est autorisée pour un même litige.
- Le client peut ajouter des preuves jusqu'à l'ouverture effective du dossier par le responsable désigné ; cette ouverture marque le début officiel du réexamen et ferme les ajouts.
- Le super_admin_root peut annuler une ouverture accidentelle, avec justification et audit. Cette annulation peut être répétée sans limite prédéfinie ; chaque annulation réactive l'ajout de preuves jusqu'à la prochaine ouverture. Aucune notification dédiée n'est envoyée lors de cette réactivation.
- Le réviseur peut confirmer, modifier ou annuler la décision initiale selon les preuves et circonstances.
- La décision après réexamen est définitive ; aucune seconde contestation n'est possible.
- Le super_admin_root décide au cas par cas si l'exécution de la décision initiale doit être suspendue pendant le réexamen.
- La décision définitive est notifiée au client, à la coopérative, au transporteur impliqué et au super_admin responsable, dans leur espace MAHLINE et par e-mail ; le contenu indique le résultat et un résumé du motif, sans exposer automatiquement le dossier complet.
- L'échec d'e-mail ne bloque pas la notification in-app. Les tentatives automatiques suivent 5 min, 15 min, 30 min, 1 h puis toutes les 2 h, jusqu'à 10 tentatives. Après 10 échecs, l'envoi automatique s'arrête et le super_admin_root est alerté. Il peut relancer, corriger l'adresse/le destinataire, clôturer après vérification ou faire un e-mail de test. Le test n'est considéré réussi que si la réception effective en boîte est confirmée ; sinon, vérification manuelle root avant reprise.
- L'historique complet de ces incidents de notification est conservé ; sa consultation et son export complet sont réservés au super_admin_root et journalisés.

### 2.10 Reçu global COD remis au client — décision validée
- À la livraison, la société de livraison remet au client un **reçu global de paiement COD** rattaché à la commande parent.
- Le reçu distingue obligatoirement : montant des articles, frais de livraison, total dû, montant effectivement encaissé, devise, référence de commande et date/heure de remise.
- Pour une commande multi-coopératives, le reçu global consolide les montants des sous-commandes de cette même commande ; les frais de livraison restent également consultables par sous-commande dans le détail.
- Le reçu est une preuve d'encaissement/remise et ne remplace pas la facture commerciale/fiscale émise par Finance. Les documents et écritures comptables restent la responsabilité de Finance.
- Le reçu est immuable après émission ; une correction passe par une annulation motivée et un nouveau document référencé, sans écraser l'original.
- Le reçu est conservé dans MAHLINE et consultable/téléchargeable par le client propriétaire. La société de livraison peut consulter les reçus de ses propres missions ; les accès back-office suivent les permissions Finance.
- La génération du reçu et la déclaration du montant encaissé doivent être idempotentes et rapprochables avec les événements de livraison et les transferts COD.

## 3. Modèle technique — état d'implémentation

Les tables `delivery_carriers`, `delivery_missions` et `delivery_shipment_events` sont créées dans `app/Domains/Delivery/Database/Migrations`. Les identifiants Identity/Orders sont conservés comme références logiques ; les détails de commande sont fournis par le contrat Orders `OrderDeliveryDetailsReader`.

- `DeliveryCarrier` : partenaire global unique, état opérationnel, e-mail de contact et identifiant logique vers le compte Identity dédié.
- CarrierCooperativeAgreement : non requis pour le transporteur global unique en V1 ; à réintroduire uniquement si le modèle multi-transporteurs revient dans une version ultérieure.
- CarrierRateCard / CarrierRouteRate : version de grille, ville origine, ville destination, prix MAD, dates d'effet.
- DeliveryQuote / DeliveryQuoteLine : périmètre d'expédition, route, transporteur/grille, prix, devise, validité, empreinte et référence de commande après conversion.
- `DeliveryMission` : identifiant logique de sous-commande, transporteur global assigné, état `awaiting_pickup` / `picking` / `delivered`, montant COD attendu/encaissé et horodatages.
- CarrierOffer / CarrierAcceptance : hors périmètre V1 à un transporteur unique.
- Shipment / ShipmentParcel : expédition par sous-commande et colis éventuels ; la granularité définitive colis/sous-commande reste à valider.
- `DeliveryShipmentEvent` : journal append-only des faits `picking` / `delivered`, acteur logique, montant COD déclaré et horodatage.
- DeliveryEvidence : références Media, étape, acteur, horodatage et contrôle de complétude.
- CodReceipt / CodReceiptLine : reçu global immuable par commande parent, ventilation articles/livraison et montant encaissé ; à concevoir avec Finance.
- DeliveryIncident, ReturnCase, ReturnItemInspection, ProductAnomaly, DeliveryDispute, DisputeAppeal, DisputeEvidence : incidents, retours physiques, contrôles produit, litiges et contestations.

Les références vers Orders et Identity sont des IDs logiques/DTOs. Delivery ne déclare pas de relation Eloquent vers leurs modèles privés. Orders expose `OrderDeliveryDetailsReader` et `OrderDeliveryStatusUpdater` ; Orders émet `CooperativeOrderReadyForShipment` après commit.

## 4. Contrats publics et événements attendus

### 4.1 Contrats publics consommés par Delivery
- Orders : `OrderDeliveryDetailsReader` fournit les informations minimales d'une mission ; `OrderDeliveryStatusUpdater` permet à Delivery de demander les transitions SHIPPED/DELIVERED. Orders émet `CooperativeOrderReadyForShipment` avec identifiant, statut et montant COD.
- Cooperatives : statut et informations opérationnelles de la coopérative propriétaire ; adresse d'expédition via Localization.
- Localization : résolution ville/zone d'origine et destination ; aucun parsing libre de l'adresse dans Delivery.
- Media : créer/lier et vérifier les pièces privées ; les contrôles antivirus/type/taille sont assurés par Media.
- Identity : contexte d'acteur et permissions générales pour l'accès transporteur, coopérative et back-office.

### 4.2 Contrats exposés par Delivery
- DeliveryQuoteProvider : devis pour une expédition/route donnée, avec montant MAD, version de tarif, contexte, validité et empreinte.
- `DeliveryMissionService` : validation transactionnelle du picking, de la livraison et de l'encaissement COD par mission.
- ShipmentAssignmentReader : attribution et statut d'affectation pour une sous-commande.
- DeliveryEvidenceReader : statut de complétude des preuves, sans exposer les fichiers bruts sans autorisation.
- ReturnInspectionOutcomeReader : résultat par produit d'un contrôle de retour pour orchestration Inventory/Orders.
- Les contrats définitifs sont versionnés selon ADR-017 ; aucune interface n'est créée avant validation de la forme exacte des DTO.

### 4.3 Événements publics émis par Delivery
Exemples de faits versionnés, minimisés et publiés après commit :
- delivery.quote_issued.v1, delivery.quote_expired.v1 ;
- delivery.mission_ready.v1, delivery.carrier_accepted.v1, delivery.carrier_assigned.v1 ;
- delivery.shipment_handed_over.v1, delivery.shipment_picked_up.v1, delivery.shipment_in_transit.v1, delivery.shipment_delivered.v1 ;
- delivery.delivery_refused.v1, delivery.return_started.v1, delivery.return_received.v1 ;
- delivery.product_anomaly_opened.v1, delivery.dispute_opened.v1, delivery.dispute_decided.v1.

Ce sont des noms candidats, pas des événements existants. Les événements critiques doivent utiliser Outbox ; la consommation est idempotente. Orders reçoit les faits et décide lui-même de toute transition commerciale. Inventory consomme les faits explicitement retenus pour sortie/retour ; Finance consomme les faits de livraison et de collecte COD.

## 5. Intégrations et règles transactionnelles — état actuel
- Sales demande un devis Delivery pour chaque expédition coopérative avant de présenter un total final incluant livraison. Sales ne calcule jamais les tarifs.
- Orders crée une sous-commande par coopérative et conserve son snapshot de montant/frais de livraison ; Delivery ne crée pas la commande.
- La coopérative signale la sous-commande prête ; Orders émet l'événement après commit et Delivery crée idempotemment une mission affectée à l'unique transporteur actif. Aucun système d'offres n'existe en V1.
- Le picking et le delivered sont atomiques, protégés par verrou de mission, contrôle du statut courant et contrainte d'unicité d'une mission par sous-commande.
- Lors de la configuration du transporteur, les missions sans transporteur sont affectées à ce compte global.
- Le fait exact de consommation de la réservation Inventory (confirmation, remise physique ou événement de départ) reste à arbitrer. Delivery ne modifie jamais directement Inventory.
- La réception d'un retour doit produire un résultat de contrôle par produit. Inventory reste seul autorisé à réintégrer une quantité acceptée ou à placer une quantité refusée en quarantaine.
- Finance reçoit des événements de livraison et d'encaissement COD ; Delivery ne tient pas le grand livre, ne calcule pas les commissions et ne réalise aucun reversement.
- Les appels aux transporteurs, e-mails et autres effets externes ne sont pas exécutés à l'intérieur d'une transaction DB ; ils passent par jobs/outbox et mécanismes de reprise.

## 6. Routes et accès — implémentation actuelle

Routes présentes : `delivery.missions.index`, `delivery.missions.show`, `delivery.missions.picking`, `delivery.missions.delivered` ; configuration root `root.backoffice.delivery-carrier.create/store`.
- Espace coopérative : backoffice.cooperatives.delivery.* — préparation logistique, consultation de mission, dépôt des preuves coopérative et inspection de retour.
- Espace transporteur : carrier.delivery.* — missions proposées/attribuées, acceptation, collecte, événements, photos et preuve de livraison/retour.
- Espace client : delivery.tracking.* — suivi de ses propres expéditions, événements autorisés, refus à livraison et informations de retour.
- Espace root : root.backoffice.delivery.* — gouvernance globale, litiges, incidents et accès administratif selon permission.
- Espace super_admin : backoffice.delivery.* — litiges et incidents dans le périmètre des coopératives affectées.

Middleware commun :
- authentification et session active via Identity ;
- permission générale et rôle de l'espace concerné ;
- throttling sur acceptations, mises à jour de suivi, dépôts de preuves et contestations ;
- middleware carrier-specific seulement après décision sur le modèle de compte/role transporteur.

Policies possédées par Delivery :
- DeliveryMissionPolicy, ShipmentPolicy, DeliveryEvidencePolicy, ReturnCasePolicy, DeliveryDisputePolicy, CarrierPolicy.
- Chaque Policy vérifie la mission/expédition, la coopérative, l'affectation, le transporteur attribué, le client propriétaire et l'étape courante.
- Le transporteur n'accède qu'aux missions attribuées à sa société ; il ne peut pas choisir un carrier_id dans la requête.
- cooperative_admin ne gère que ses sous-commandes/retours ; super_admin ne traite que les coopératives affectées ; super_admin_root a la portée globale.
- Le traitement d'un litige respecte l'impartialité : un responsable impliqué ne peut pas instruire son propre dossier.
- Les accès aux preuves sont contrôlés par Delivery Policy puis Media ; connaître un identifiant Media n'accorde aucun droit.

## 7. Dépendances orientées

| Consommateur | Fournisseur | Surface attendue | Finalité |
|---|---|---|---|
| Sales | Delivery | DeliveryQuoteProvider | Devis par sous-commande/expédition |
| Delivery | Orders | ReadySubOrderReader + événements commandes | Snapshot et readiness |
| Delivery | Cooperatives | statut/identité opérationnelle | Éligibilité et préparation |
| Delivery | Localization | résolution d'adresse/ville | Tarification trajet et livraison |
| Delivery | Identity | contexte d'acteur/permission | Authentification et rôles |
| Delivery | Media | contrats médias privés | Photos/preuves |
| Orders | Delivery | événements publics | Mise à jour du cycle commercial par Orders |
| Inventory | Delivery | événements/contrats de sortie et retour | Consommer/libérer/réintégrer stock après arbitrage |
| Finance | Delivery | événements collecte COD/livraison/retour | Fonds, frais, responsabilité et rapprochement |
| Communication | Delivery | événements métier | Notifications aux destinataires |

Aucune dépendance Delivery → Finance n'est requise pour exécuter une expédition ; Finance consomme les faits de Delivery. Aucune dépendance circulaire Orders ↔ Delivery par appels de services privés n'est autorisée.

## 8. Sécurité et confidentialité
- Le transporteur reçoit le minimum d'informations nécessaires à la collecte et à la livraison.
- Les coordonnées client, adresse et contenu du colis ne sont visibles que pour les acteurs affectés à cette mission et pendant la période nécessaire.
- Les photos de preuve sont privées ; les autorisations de lecture sont évaluées par étape, acteur et mission.
- Les preuves de litige ne sont pas transmises automatiquement dans les notifications ; les résumés sont adaptés au rôle.
- Toutes les acceptations, attributions, transitions, consultations sensibles, dépôts de preuves, décisions et exports sont audités.
- Aucun jeton, mot de passe, secret ou donnée sensible non nécessaire ne doit apparaître dans les logs ou événements.

## 9. Tests obligatoires et couverture ajoutée
- Grilles tarifaires versionnées, trajets absents, devise MAD, arrondis et snapshots.
- Somme des frais par expédition pour un panier multi-coopératives.
- Isolation entre missions, coopératives, transporteurs et clients (test Feature ajouté dans `CooperativeOrderControllerTest`).
- Création idempotente d'une mission par sous-commande ; affectation au transporteur global unique.
- Concurrence sur picking/delivered, montant COD réellement encaissé et isolation de l'accès transporteur.
- Preuves obligatoires avant transitions, types/taille/antivirus via Media, accès interdit aux non-participants.
- Refus client, retour, frais selon responsabilité et contrôles produit par produit.
- Anomalies, litiges, conflit d'intérêts, absence de super_admin affecté, contestation 48 h, une contestation unique, fenêtre de dépôt des preuves et décision définitive.
- Échecs e-mail, 10 tentatives, temporisation, arrêt, alerte root et reprise manuelle.
- Contrats/événements Orders, Identity et Finance ; absence de mutations directes dans les domaines fournisseurs.
- Routes, middleware, Policies, permissions, audit et tests d'architecture inter-domaines.

## 10. Décisions ouvertes bloquantes avant gel
1. Grille tarifaire réelle et contrat transporteur, après le tarif initial provisoire de 40 MAD par expédition.
2. Cycle de vie administratif du compte transporteur (modification, désactivation et remplacement) et politique de rotation des identifiants.
3. Granularité mission/expédition/colis : un colis ou plusieurs par sous-commande, regroupement et expéditions fractionnées.
4. Statuts logistiques complémentaires, transitions, acteurs, preuves exigées et gestion des événements hors ordre.
5. Échec de collecte, absence du client, livraison impossible, encaissement COD incomplet, perte du colis et nouvelle tentative.
6. Matrice photo étape × acteur × nombre minimum/maximum, formats et règles de conservation.
7. Application et calcul des frais de retour, justificatifs, recouvrement et effets financiers pour chaque motif.
8. Moment exact de consommation/libération de stock et articulation avec les réservations Inventory.
9. Résultat d'inspection produit par produit, délai de contrôle, critères d'acceptation et traitement des anomalies.
10. Effets opérationnels et financiers des décisions de litige, critères de suspension et délais de traitement.
11. FR-014 : périmètre de livraison nationale et internationale du premier release.
12. API transporteurs post-release : sécurité, idempotence, mapping des statuts et gestion des divergences.

## 11. Critères de gel et de clôture

Le domaine ne peut être déclaré gelé qu'après :
- arbitrage des points bloquants qui touchent le schéma, les transitions, les permissions ou les calculs ;
- validation des contrats publics et de leur version ;
- audit du code réel Orders, Inventory, Localization, Identity, Media et Communication ;
- migrations additives, modèles, services, routes, Policies, middleware, événements/jobs et tests ;
- tests MySQL transactionnels/concurrents, tests d'architecture, Pint et suite complète verte ;
- audit final des références, imports, routes, policies, middleware, permissions, événements et documentation.

Le workflow Delivery de base et la publication de l'événement d'encaissement COD vers Finance sont implémentés. Finance émet les reçus COD partiels et le reçu final consolidé ; Delivery ne possède pas ces documents. La spécification reste ouverte pour les preuves photo, retours, litiges et la gestion opérationnelle des incidents de collecte.


### 2.3.1 Tarif initial provisoire — 40 DH par expédition coopérative (décision utilisateur du 23 novembre 2026)

**Statut : VALIDÉ pour le tarif initial V1 ; tarif futur configurable par société de livraison.**

- Le tarif actuellement appliqué est fixé à **40,00 MAD pour chaque expédition d'une coopérative vers le client**.
- L'unité de facturation est l'expédition / la sous-commande coopérative, et non la commande principale, l'article, la ligne ou la quantité.
- Tous les articles d'une même sous-commande coopérative expédiés ensemble vers le même client partagent un seul frais de 40,00 MAD.
- Une commande principale multi-coopératives additionne un frais par coopérative expéditrice : une coopérative = 40,00 MAD ; deux coopératives = 80,00 MAD ; trois coopératives = 120,00 MAD.
- Le total de livraison de la commande principale est la somme exacte des frais de livraison des sous-commandes qui la composent.
- Chaque sous-commande conserve son propre montant de livraison ; le total de la commande principale doit correspondre à la somme de ses sous-totaux produits et de ses frais de livraison.
- Le montant de 40,00 MAD est une valeur initiale provisoire et ne doit pas être codée comme une constante métier définitive.
- Lorsque les contrats et grilles des sociétés de livraison seront configurés, Delivery calculera le montant applicable à chaque expédition selon la société/les conditions tarifaires retenues et le trajet. Sales ne calcule ni ne choisit lui-même le tarif.
- Le tarif appliqué, sa devise, sa source (tarif initial ou grille/version de société de livraison), son contexte et son horodatage doivent être conservés dans le devis puis dans le snapshot immuable de la commande.
- Une modification future de la grille tarifaire ne doit pas modifier rétroactivement les devis acceptés ni les commandes déjà créées.
- Les exemples tarifaires de la section 2.2 (30/40/70 DH par trajet) restent des exemples de découverte et ne remplacent pas cette décision de tarif initial à 40,00 MAD par expédition.

**Exemples de calcul :**

| Expéditions vers le même client | Frais |
|---|---:|
| 1 coopérative, plusieurs articles | 40,00 MAD |
| 2 coopératives | 80,00 MAD |
| 3 coopératives | 120,00 MAD |



## Mise à jour d'implémentation — 2 décembre 2026

### Fonctions raccordées
- Espace société de livraison avec séparation des commandes à traiter, en cours de livraison et déjà livrées, ainsi que filtres associés.
- Création d'une mission Delivery lorsque la sous-commande passe par le workflow autorisé « prête à l'expédition ».
- Raccordement de la mission aux transitions Orders et à la publication de l'événement d'encaissement COD vers Finance.
- Confirmation Root exceptionnelle sur une mission existante : motif obligatoire, montant COD exact, traitement idempotent et opérations Inventory/Finance associées.
- Annulation d'une sous-commande éligible : traitement de la mission en attente et libération des réservations selon le workflow métier.

### Limites de périmètre
- Le transporteur reste responsable du flux standard d'expédition et de livraison ; Root n'a pas de bouton de forçage libre des statuts.
- Le Root ne force pas directement SHIPPED en V1 ; RETURNED et le workflow de retour sont V2.
- Les intégrations API transporteurs, preuve photo avancée, litiges, retours et rapprochements financiers transporteur ne doivent pas être considérés comme livrés.
- Le tarif initial de 40 MAD par expédition coopérative reste la règle de départ validée ; il ne constitue pas un contrat tarifaire versionné complet.

Les tests d'intégration inter-domaines, MySQL/concurrence, suite complète et Pint doivent être exécutés localement après les derniers commits. Voir docs/IMPLEMENTATION_STATUS_2026-12-02.md.


## Addendum de synchronisation — 7 décembre 2026

Le workflow de base V1 couvre le compte transporteur, l'affectation des missions éligibles, les étapes opérationnelles de préparation/livraison et le contrôle du montant COD exact avec les domaines Orders et Finance. Le socle Finance de reçus COD partiels/final et de PDFs est documenté dans la spécification Finance ; l'archivage Media, la preuve photo avancée, les retours/litiges et les rapprochements des transferts ne doivent pas être considérés comme livrés sans preuve dédiée.

L'utilisateur rapporte verts les tests Orders/Sales et la suite complète `php artisan test` le 7 décembre 2026. La recette réelle du transporteur, la cohérence d'une livraison partielle/multi-coopérative et les transitions Inventory/Orders/Delivery en navigateur restent à effectuer.


## Addendum — affectation et COD — 7 décembre 2026

Le code V1 n'offre qu'un transporteur global actif. Toutes les missions prêtes lui sont affectées automatiquement, y compris par réconciliation lorsque le transporteur est créé après les commandes. Le transporteur ne sélectionne pas les missions et ne peut agir que sur celles dont carrier_id lui appartient.

La prise en charge consomme la réservation Inventory et marque la sous-commande shipped. La livraison exige que le montant COD encaissé soit exactement égal au total attendu de la sous-commande ; le reçu Finance est déclenché après commit. Le Root peut confirmer une livraison par téléphone avec motif obligatoire. Voir docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md.


## Addendum COD / Root

Le flux carrier et Root publie désormais le même événement DeliveryCodCollected depuis DeliveryMissionService après commit ; le contrôleur ne déclenche plus Finance directement. La mission déjà livrée peut rejouer l'événement avec le même montant exact pour réparer un échec downstream. Root dispose maintenant d'un formulaire et d'une route pour confirmer une livraison COD avec motif.


## Synchronisation code — 7 décembre 2026

Le workflow V1 livré est : un transporteur global unique, mission créée/affectée automatiquement pour chaque sous-commande prête, prise en charge qui consomme la réservation et passe Orders à shipped, livraison COD exacte qui passe Orders à delivered et émet DeliveryCodCollected après commit. Le tarif est 40 MAD par coopérative par défaut, configurable et snapshoté. Le détail d'implémentation et les limites (réconciliation déclenchée à l'ouverture de l'index, absence de multi-transporteurs/retours/preuves) sont dans `DELIVERY_V1_IMPLEMENTATION_AUDIT.md`.


## Rectification de périmètre — 7 décembre 2026

La V1 réellement implémentée utilise un seul transporteur global, affectation automatique de toutes les sous-commandes ready_for_shipment et réconciliation des missions manquantes. Il n'existe pas de choix client/Root entre plusieurs transporteurs, ni de réaffectation manuelle. Les anciennes décisions multi-transporteurs sont historiques et remplacées.

La prise en charge consomme la réservation Inventory et passe Orders à shipped. La livraison n'est validée que si le COD encaissé est exactement égal au COD attendu ; DeliveryCodCollected est émis après commit et peut être rejoué avec le même montant exact. Le Root peut confirmer une livraison avec motif et montant exact via DeliveryMissionService. Les retours, refus à la livraison, preuve photo/signature, géolocalisation et COD partiel restent hors V1.
