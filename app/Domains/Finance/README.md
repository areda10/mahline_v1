# MAHLINE V1 — Domaine Finance

- **Statut :** socle V1 implémenté — émission idempotente, PDF téléchargeable et email avec pièce jointe PDF pour chaque facture, reçus COD partiels/final — archivage Media, fiscalité, contrats, rapprochements et reversements à poursuivre.
- **Spécification :** [FINANCE_V1_SPECIFICATION.md](../../../docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md)
- **Règles de référence :** [ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md](../../../docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md)
- **Architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité

Finance possède la facturation (une facture par sous-commande coopérative), les reçus COD partiels puis finaux consolidés par commande parent, les paiements/encaissements, remboursements, commissions, rapprochements, allocations et reversements transporteurs/coopératives.

Finance ne possède ni les commandes et leurs statuts (Orders), ni les missions et expéditions (Delivery), ni le stock (Inventory), ni les comptes et autorisations générales (Identity). Subscriptions/SaaS Billing reste autonome.

## Flux COD

Le transporteur collecte le paiement auprès du client puis reverse les fonds à MAHLINE. Finance rapproche les sommes reçues, les affecte aux commandes et calcule les commissions et reversements dus aux coopératives. Delivery publie les faits logistiques ; Finance reste propriétaire des écritures et soldes.

## État technique

Le socle Finance comprend les tables de séquences, factures/lignes, reçus COD/ventilations, les modèles immuables, les services d'émission idempotente et les listeners des événements publics Orders/Delivery. La facture est émise après confirmation et réservation effective du stock, avec une séquence annuelle propre à la coopérative (`FAC-AAAA-NNNNNN`). Delivery ne valide qu'un encaissement COD exact ; Finance revérifie l'égalité avant d'émettre le reçu partiel. Le reçu final consolide les ventilations partielles lorsque le nombre attendu de sous-commandes livrables est atteint. Les espaces client et back-office disposent des routes de consultation et de téléchargement PDF des factures ; le client consulte également ses reçus. À l'émission, Finance adresse automatiquement la facture PDF au courriel du compte client via la file Laravel. Le téléchargement est soumis au même filtrage d'accès que la consultation.

Restent à terminer : archivage PDF via Media privé, suivi des tentatives et rebonds email, facturation/consultation plus avancée, permissions dédiées, contrats versionnés, calcul des commissions, transferts transporteur, reversements coopératives, remboursements, ledger et rapprochements. Aucun calcul fiscal nouveau n'est inventé : les valeurs de taxes existantes sont conservées dans les snapshots, le régime HT/TTC et les arrondis restent à arbitrer.


> **Registre d'implémentation courant (2 décembre 2026) :** consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../../docs/IMPLEMENTATION_STATUS_2026-12-02.md) pour l'état consolidé du code, les limites V1/V2 et les validations restantes. Les spécifications historiques restent des décisions/contrats et ne valent pas preuve d'implémentation.


## État d'implémentation — 2 décembre 2026

Le code Finance comprend les factures immuables par sous-commande, numérotation annuelle par coopérative, lignes et snapshots, consultation client/back-office, génération et téléchargement PDF A4 des factures, mise en file d'un email avec PDF joint, ainsi que les reçus COD partiels et finaux idempotents liés aux sous-commandes livrées/encaissées. Le contrôle du COD exact est assuré dans le flux Delivery puis revérifié côté Finance.

Restent à livrer : PDF/téléchargement des reçus, archivage Media, suivi SMTP/rebonds/renvoi, contrats versionnés, commissions, transferts transporteur, reversements coopératives, remboursements, ledger et rapprochements. Fiscalité HT/TTC et arrondis restent à arbitrer. Tests à exécuter localement. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`.


## Synchronisation V1 — 7 décembre 2026

Le socle V1 comprend les factures par sous-commande, PDF téléchargeable et email initial mis en file, ainsi que les reçus COD partiels/final selon les flux documentés. Cela ne signifie pas que Finance dispose d'une comptabilité complète ni d'un rapprochement bancaire/transporteur industrialisé. Les commissions contractuelles, transferts, reversements, remboursements, ledger comptable, rapprochements, archivage Media et suivi des rebonds email restent à développer ou certifier selon les décisions de périmètre. Les tests Orders/Sales et la suite complète `php artisan test` sont rapportés verts par l'utilisateur ; ils ne valident pas à eux seuls l'ensemble des opérations Finance.


## Référence d'implémentation — 7 décembre 2026

Voir docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md pour les modèles immuables, séquences facture, reçus COD, dispatches, accès documents et contrats Orders/Delivery. Ce README reste le point d'entrée du domaine.


## Remises COD globales périodiques — première couche de domaine

Le registre de remise transporteur est amorcé dans `CarrierCodRemittance`, `CarrierCodRemittanceAllocation` et `CarrierCodRemittanceService`.

- Le transporteur connecté déclare une remise globale pour une période, avec montant déclaré, référence de transfert et notes.
- Un utilisateur d'administration autorisé doit ensuite confirmer le montant réellement reçu ; la confirmation est irréversible au niveau du modèle.
- À la confirmation, les missions livrées du transporteur ayant un reçu COD partiel émis sont rapprochées par date de livraison croissante, puis ULID croissant.
- Les affectations sont enregistrées par mission et immuables. Les transactions verrouillent la remise, le transporteur et les missions afin de sérialiser les confirmations concurrentes.
- Si le montant reçu dépasse les créances COD encore ouvertes, le reliquat est conservé dans `unapplied_amount`, sans solder artificiellement une mission.
- Les sommes sont calculées en centimes entiers ; aucun calcul monétaire en flottants n'est utilisé.

**Limites et décisions de cette première couche :**

- Le service et le stockage sont présents ; un premier fichier de tests d'intégration couvre le FIFO, les montants partiels, les excédents non affectés, le rejeu de confirmation et le contrôle de propriété du transporteur. Ces tests ont été ajoutés mais ne sont pas encore exécutés/validés dans l'environnement MySQL local.
- Le filtre sur le reçu de type partial est intentionnel : chaque livraison émet d'abord un reçu partiel par sous-commande ; le reçu final est une consolidation des mêmes ventilations, pas une nouvelle preuve d'encaissement. Il ne faut donc pas additionner les deux types de reçus.
- period_start et period_end décrivent la période déclarée, mais le FIFO actuel porte sur toutes les créances COD ouvertes du transporteur, y compris les plus anciennes antérieures au début de cette période. Cette règle permet d'apurer les arriérés en priorité et doit être conservée comme règle métier explicite.
- Les contrôleurs, routes, politiques/autorisations d'administration, écrans transporteur/back-office, justificatifs bancaires, relevés de soldes et rapprochement bancaire restent à intégrer. À ce stade, aucune route n'expose la confirmation ; le service ne constitue pas à lui seul une frontière d'autorisation.
- Avant mise en production, compléter les tests MySQL (notamment concurrence), faire tourner Pint et les suites Finance/Delivery, puis auditer l'ensemble des permissions et des vues.
