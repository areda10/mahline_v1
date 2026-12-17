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

**État de l'intégration HTTP et limites restantes :**

- Les routes transporteur sont sous le rôle `delivery_carrier`. Le transporteur ne peut consulter et déclarer que les remises rattachées à son compte actif et à l'unique transporteur global.
- L'écran transporteur permet la déclaration périodique (période, montant déclaré, référence de virement, notes) et la consultation de l'historique.
- L'écran de rapprochement est réservé à `super_admin_root` et à la permission `finance.carrier_cod_remittances.confirm`. Cette permission est ajoutée au seeder et à la matrice du rôle Root uniquement ; la confirmation est également vérifiée dans le contrôleur.
- Les tests d'intégration couvrent le FIFO, les montants partiels, les écarts déclaré/reçu, les excédents non affectés, le rejeu, les dates invalides, l'isolation transporteur et l'accès Root. Ils sont ajoutés mais leur exécution complète sur MySQL et Pint reste à valider.
- Le filtre sur le reçu de type partial est intentionnel : chaque livraison émet d'abord un reçu partiel par sous-commande ; le reçu final est une consolidation des mêmes ventilations, pas une nouvelle preuve d'encaissement. Il ne faut donc pas additionner les deux types de reçus.
- `period_start` et `period_end` décrivent la période déclarée, mais le FIFO porte sur toutes les créances COD ouvertes du transporteur, y compris les plus anciennes antérieures au début de cette période, afin d'apurer les arriérés en priorité.
- Restent à développer : dépôt et vérification des justificatifs bancaires, relevé agrégé des soldes dus par transporteur, historique de rapprochement exportable et mécanisme contrôlé de correction/contre-passation. Les remises et allocations confirmées restent immuables.
- Avant mise en production, compléter les tests de concurrence, faire tourner Pint et les suites Finance/Delivery, puis auditer l'ensemble des permissions et des vues.
