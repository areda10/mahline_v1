# MAHLINE V1 — Domaine Delivery

- **Statut :** domaine créé — devis checkout initial implémenté ; décision V1 validée : une société de livraison globale, compte email dédié, picking/delivered et reçu COD global ; interface et workflow Delivery non démarrés.
- **Spécification :** [DELIVERY_V1_SPECIFICATION.md](../../../docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md)
- **Architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité

Delivery possède les transporteurs dans leur représentation opérationnelle, contrats de service et tarifs, devis logistiques, missions, affectations, expéditions/colis, suivi, preuves logistiques, incidents, retours physiques et litiges de transport.

Delivery ne possède pas le panier (Sales), les commandes/statuts commerciaux (Orders), les stocks/réservations (Inventory), les factures/paiements/commissions/reversements (Finance), les comptes généraux (Identity), ni les fichiers (Media).

## Workflow V1 — société de livraison globale unique

- Une seule société de livraison intervient pour toutes les coopératives.
- Chaque sous-commande marquée prête à l'envoi crée une mission visible dans l'espace transporteur.
- La société se connecte avec son compte email dédié, géré par Identity et limité à ses missions.
- Les lignes de commande/sous-commande sont cliquables.
- Le transporteur valide le picking à la prise en charge physique, puis delivered après remise au client.
- Les événements sont historisés et transmis à Orders ; Finance consomme les faits COD.
- Le reçu COD global par commande indique articles, livraison, total dû et montant encaissé. Il ne remplace pas la facture Finance.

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
- Cette implémentation est un tarif transitoire, pas encore une grille tarifaire de transporteur. Les contrats transporteurs, tarifs persistés, zones, missions, expéditions et interface Delivery restent à concevoir et tester.
- Sales consomme le contrat dans sa transaction de checkout ; Orders valide le devis non expiré, stocke le snapshot par sous-commande et agrège les montants au niveau de la commande.

Les décisions encore ouvertes de la spécification doivent être résolues avant la conception définitive des tables et transitions logistiques.
