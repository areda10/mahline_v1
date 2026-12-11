# MAHLINE V1 — Domaine Delivery

- **Statut :** workflow opérationnel V1 implémenté — devis checkout, transporteur global unique, missions par sous-commande, réconciliation, espace transporteur, picking/livraison, suivi Orders, consommation Inventory, événements COD vers Finance et bon de livraison PDF. Les rapprochements financiers avancés, preuves logistiques, retours/litiges et recette de bout en bout restent à certifier ou développer selon le périmètre.
- **Spécification :** [DELIVERY_V1_SPECIFICATION.md](../../../docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md)
- **Architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité

Delivery possède les transporteurs dans leur représentation opérationnelle, contrats de service et tarifs, devis logistiques, missions, affectations, expéditions/colis, suivi, preuves logistiques, incidents, retours physiques et litiges de transport.

Delivery ne possède pas le panier (Sales), les commandes/statuts commerciaux (Orders), les stocks/réservations (Inventory), les factures/paiements/commissions/reversements (Finance), les comptes généraux (Identity), ni les fichiers (Media).

## Workflow V1 — société de livraison globale unique

- Une seule société de livraison intervient pour toutes les coopératives.
- Chaque sous-commande marquée prête à l'envoi publie un événement Orders ; Delivery crée idempotemment une mission et l'affecte au transporteur global actif. Les missions en attente sont affectées lors de la configuration initiale du transporteur.
- La société se connecte avec son compte email dédié, géré par Identity et limité à ses missions.
- Les lignes de commande/sous-commande sont cliquables.
- Le transporteur valide le picking à la prise en charge physique, puis delivered après remise au client et encaissement COD exact du total de la sous-commande.
- Les événements Delivery sont horodatés avec l'acteur. Un contrat public Orders met à jour le statut commercial de la sous-commande et l'historique propre à celle-ci ; le statut global est recalculé et le client notifié.
- Delivery conserve le montant attendu et le montant réellement encaissé par mission. Finance produira le reçu COD global par commande (articles, livraison, total dû et montant encaissé) ; il ne remplace pas la facture Finance.

Les règles multi-transporteurs et attribution après 12 heures sont hors périmètre de la V1.
## Intégrations

- Orders : lecture des sous-commandes éligibles et publication des faits logistiques.
- Inventory : transmission des résultats d'inspection de retour ; Inventory décide du stock.
- Finance : publication des faits de collecte COD, livraison et retour ; reçu global COD et rapprochements financiers.
- Media : preuves photo par contrat public.
- Localization : villes/adresses et règles géographiques par contrat public.
- Communication : notifications par contrat public.

## État technique — devis checkout initial

- Contrat public `DeliveryQuoteProvider` : un devis par identifiant de coopérative distincte.
- Implémentation initiale `InitialFlatRateDeliveryQuoteProvider` : 40,00 MAD par expédition coopérative, valeur par défaut configurable via `MAHLINE_INITIAL_DELIVERY_FEE_PER_COOPERATIVE`.
- Durée de validité du devis configurable via `MAHLINE_DELIVERY_QUOTE_TTL_MINUTES` (30 minutes par défaut).
- Le devis porte une référence, la coopérative, le montant, la devise, le code tarifaire et les horodatages d'émission/expiration.
- Cette implémentation est un tarif transitoire, pas encore une grille tarifaire de transporteur. Les contrats transporteurs avancés, tarifs persistés et zones restent hors périmètre du workflow opérationnel V1 actuel.
- Sales consomme le contrat dans sa transaction de checkout ; Orders valide le devis non expiré, stocke le snapshot par sous-commande et agrège les montants au niveau de la commande.




> **Registre d'implémentation courant (2 décembre 2026) :** consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../../docs/IMPLEMENTATION_STATUS_2026-12-02.md) pour l'état consolidé du code, les limites V1/V2 et les validations restantes. Les spécifications historiques restent des décisions/contrats et ne valent pas preuve d'implémentation.


## État d'implémentation — 2 décembre 2026

Delivery comprend les sociétés de livraison, les missions par sous-commande, l'espace transporteur, les listes de missions par étape, le picking, le suivi et la confirmation de livraison. La livraison COD vérifie le montant exact attendu et communique avec Orders, Inventory et Finance via les contrats/événements prévus. Root peut exceptionnellement confirmer une livraison uniquement sur une mission existante avec motif et montant réellement collecté exact ; le parcours normal reste piloté par le transporteur.

Les preuves photographiques, retours, litiges et gestion avancée des incidents ne sont pas déclarés livrés V1. Tests MySQL et navigateur à exécuter. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`.



## Rectification du statut initial — 2 décembre 2026

La première ligne de statut en tête de ce README est historique sur deux points : le reçu COD partiel/final est désormais émis par Finance et les événements Delivery/Finance sont raccordés. Le rendu PDF des reçus COD, l'archivage Media, le suivi des emails et les rapprochements restent à réaliser. La facture PDF ne doit pas être confondue avec le reçu COD PDF. Référence : docs/IMPLEMENTATION_STATUS_2026-12-02.md et docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md.


## Synchronisation du statut — 7 décembre 2026

La description d'en-tête est un instantané initial. Le workflow V1 documenté comprend l'affectation automatique des missions éligibles au transporteur global, la préparation/picking, les transitions de livraison et le contrôle du montant COD exact avec les intégrations Orders/Finance. Le socle Finance de reçus COD partiels et finaux, de PDF téléchargeable et de mise en file email est décrit dans `app/Domains/Finance/README.md` ; ne pas le requalifier comme totalement absent. Restent notamment à certifier ou développer selon le périmètre : preuve photo avancée, retours/litiges, rapprochement des transferts, contrats financiers, archivage média et recette de bout en bout. Les tests ciblés Orders/Sales et la suite complète sont rapportés verts par l'utilisateur le 7 décembre 2026 ; aucune recette navigateur de bout en bout n'est certifiée par cette mention.


## Référence d'implémentation — 7 décembre 2026

Voir docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md pour le modèle, l'affectation automatique, la réconciliation, les transitions, le COD et les contrats Orders/Inventory/Finance/Identity. Ce README reste le point d'entrée du code Delivery.


## Bon de livraison transporteur — 7 décembre 2026

Le transporteur peut télécharger un bon de livraison PDF pour une mission qui lui est affectée et dont le statut est `delivered`. Le document reprend les informations de la sous-commande uniquement : client/adresse, références des articles, quantités en pièces, prix unitaires et totaux, sous-total, frais de livraison, total et COD encaissé. Le PDF est distinct de la facture officielle Finance ; le rôle `delivery_carrier` ne reçoit aucun accès aux factures. L'accès est filtré par le transporteur global actif connecté et par le statut de mission terminée.


## Vérification opérationnelle complémentaire — 8 décembre 2026

L'affectation initiale et la réconciliation des missions sans transporteur sont limitées au statut `awaiting_pickup`. Les missions annulées, en cours de prise en charge ou livrées ne sont pas réaffectées ni renotifiées par le mécanisme de rattrapage. Les tests correspondants sont `DeliveryCarrierManagementTest` et `DeliveryMissionReconciliationTest`. Leur exécution CI reste à confirmer.


## Frontière Inventory / Delivery — 10 décembre 2026

La réservation de stock est consommée par Orders au passage de la sous-commande vers `ready_for_shipment`. Delivery ne consomme ni ne libère le stock au picking ou à la livraison : le transporteur enregistre uniquement la prise en charge physique, puis la remise au client et le montant COD exact. La confirmation exceptionnelle par Root suit la même séparation. Un comptage physique ou un verrou Inventory ne doit donc pas bloquer une prise en charge d'une mission déjà créée et prête à être expédiée. Tests ciblés : `DeliveryCarrierCodEventTest` et `DeliveryRootCodEventTest`.
