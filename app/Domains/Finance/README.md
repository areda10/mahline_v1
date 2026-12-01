# MAHLINE V1 — Domaine Finance

- **Statut :** domaine créé — facture par sous-commande coopérative validée — fiscalité et rapprochements à arbitrer — implémentation non démarrée.
- **Spécification :** [FINANCE_V1_SPECIFICATION.md](../../../docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md)
- **Règles de référence :** [ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md](../../../docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md)
- **Architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité

Finance possède la facturation (une facture par sous-commande coopérative), les reçus COD partiels puis finaux consolidés par commande parent, les paiements/encaissements, remboursements, commissions, rapprochements, allocations et reversements transporteurs/coopératives.

Finance ne possède ni les commandes et leurs statuts (Orders), ni les missions et expéditions (Delivery), ni le stock (Inventory), ni les comptes et autorisations générales (Identity). Subscriptions/SaaS Billing reste autonome.

## Flux COD

Le transporteur collecte le paiement auprès du client puis reverse les fonds à MAHLINE. Finance rapproche les sommes reçues, les affecte aux commandes et calcule les commissions et reversements dus aux coopératives. Delivery publie les faits logistiques ; Finance reste propriétaire des écritures et soldes.

## État technique

Le contrôle d'égalité du montant COD est appliqué par Delivery avant la transition vers « livrée ». Aucun modèle, migration, service, route ou provider Finance vide n'est créé artificiellement. La granularité de facture est validée : une facture par sous-commande et par coopérative, avec numérotation annuelle propre à chaque coopérative. La règle COD est validée : le transporteur encaisse exactement le montant attendu ; Delivery refuse toute validation avec écart. La fiscalité et les autres invariants comptables restent à arbitrer avant les migrations Finance.
