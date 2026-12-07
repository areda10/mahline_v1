# MAHLINE V1 — Spécification fonctionnelle Finance

- **Domaine :** Finance
- **Version :** 0.1 — consolidation initiale
- **Date :** 1 décembre 2026
- **Branche :** `feature/Marketplace`
- **Statut :** socle d'émission factures/reçus COD, téléchargement PDF et mise en file email implémenté ; encaissement COD exact contrôlé par Delivery et Finance ; archivage Media, suivi de livraison email, fiscalité, contrats et règlements restent à terminer.
- **Référence :** `ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md` et `FOUR_DOMAINS_TECHNICAL_DESIGN.md`.

## 1. Responsabilité et frontières

Finance possède :
- Invoicing : factures, lignes, numérotation, snapshots et rendu PDF à la demande ; une table de dispatch mémorise la mise en file initiale de l'email (elle ne constitue pas un historique de livraison SMTP) ;
- Payments : encaissements COD, sommes dues, allocations, remboursements et rapprochements ;
- Commissions : contrats financiers versionnés et calculs ;
- Settlements : transferts des sociétés de livraison vers MAHLINE et reversements MAHLINE vers coopératives ;
- Refunds : remboursements et écritures compensatoires.

Finance ne possède ni commandes/statuts commerciaux (Orders), ni missions et expéditions (Delivery), ni stocks (Inventory), ni comptes/permissions (Identity). Subscriptions/SaaS Billing demeure un domaine autonome.

## 2. Règles fonctionnelles consolidées

### 2.1 Facturation
- Chaque sous-commande coopérative validée génère une facture commerciale distincte, après confirmation de la coopérative et réservation effective du stock.
- Une facture est rattachée à une seule sous-commande et à une seule coopérative. Une commande parent multi-coopératives peut donc regrouper plusieurs factures.
- Le client consulte les factures regroupées sous la commande parent ; chaque coopérative ne voit que ses propres factures.
- La facture est émise après validation de la commande et réservation effective du stock.
- Une facture émise/validée est immuable.
- Une annulation conserve la facture et son statut dans l'historique.
- Une correction après facturation passe par l'annulation motivée de l'ancienne commande puis la création d'une nouvelle commande et d'une nouvelle facture ; aucune modification directe d'un document émis.
- Un numéro attribué n'est jamais réutilisé.
- Numérotation documentée : `FAC-AAAA-NNNNNN`, compteur annuel par coopérative.
- Contenu minimal : coopérative, client, numéro/date, commande, produits/variantes, quantités/unités, prix, fiscalité applicable, livraison, total, devise et conditions de paiement.
- Un PDF est rendu à partir du snapshot immuable de la facture et peut être téléchargé depuis les espaces client et back-office, avec les mêmes contrôles d'accès que la facture.
- À l'émission, le PDF est joint à un email mis en file vers l'adresse du compte client. Une clé unique par facture empêche de mettre plusieurs fois le même envoi initial en file.
- Le PDF n'est pas encore archivé dans Media ; l'état de livraison SMTP, les rebonds et le renvoi manuel restent à implémenter. La facture reste consultable et son PDF peut être regénéré depuis son snapshot.

**Décision validée :** une facture par sous-commande coopérative. La numérotation annuelle est indépendante par coopérative (`FAC-AAAA-NNNNNN`). La commande parent sert uniquement au regroupement de consultation côté client ; elle ne porte pas une facture consolidée.

### 2.2 Encaissement COD et flux financiers
- Le client remet le total de commande à la société de livraison lors de la remise.
- La société de livraison conserve la part de frais de livraison due selon son contrat.
- La société transfère à MAHLINE le solde dû.
- MAHLINE applique ensuite la commission contractuelle et reverse le solde à la coopérative.
- Le modèle V1 est COD ; aucun paiement carte/en ligne n'est présumé.
- Le transporteur encaisse exactement le montant attendu. Delivery refuse la transition « livrée » si le montant soumis diffère, et Finance revérifie l'égalité avant toute émission de reçu. Aucun encaissement partiel ou excédentaire n'est enregistré comme collecte normale.
- Delivery conserve le montant COD attendu et le montant effectivement encaissé par mission/sous-commande, avec les horodatages et l'acteur transporteur.
- Le transporteur doit encaisser exactement le montant COD attendu. La validation de livraison COD est refusée si le montant soumis diffère, même d'un centime ; aucun reçu financier normal ne peut être émis pour un écart.
- Finance émet des reçus COD partiels immuables par sous-commande livrée et encaissée, puis un reçu final consolidé par commande parent lorsque toutes les sous-commandes éligibles sont résolues. Le reçu final reprend les ventilations des sous-commandes effectivement livrées ; les sous-commandes refusées, expirées ou annulées ne bloquent pas sa clôture.
- Pour une commande multi-coopératives, Finance autorise des reçus partiels : chaque sous-commande livrée et encaissée peut donner lieu à un reçu partiel immuable, rattaché à la commande parent et ventilé par sous-commande.
- Lorsque toutes les sous-commandes éligibles de la commande parent sont résolues (livrées ou sorties du périmètre par refus, expiration ou annulation), Finance émet un reçu final consolidé à partir des sous-commandes effectivement livrées et encaissées. Il reprend les ventilations des reçus partiels et ne remplace ni ne modifie les reçus déjà émis.
- L'émission est idempotente par événement de livraison/encaissement et par périmètre de reçu ; aucun double reçu ne doit être créé lors d'une reprise d'événement.
- Le reçu est consultable dans l'espace client. La génération PDF, le téléchargement et l'archivage Media des reçus ne sont pas encore implémentés.

### 2.3 Contrats et commissions
- Contrat MAHLINE–coopérative et contrat MAHLINE–transporteur indépendants, datés et historisés.
- Formules possibles : pourcentage du total payé par le client, pourcentage des produits hors livraison, ou montant fixe par tranche.
- Le taux de 5 % est un exemple de scénario et n'est pas un taux universel.
- Chaque calcul conserve la version du contrat, l'assiette, la formule, le montant, les arrondis et la date d'effet.

### 2.4 Transferts et reversements
- Transfert transporteur → MAHLINE tous les 7 jours sur calendrier ancré au 1er du mois (exemples : 7, 14, 21, 28).
- Reversement MAHLINE → coopérative chaque semaine selon le contrat applicable.
- Chaque lot est rapproché des commandes, encaissements, contrats, transporteurs et coopératives.
- Les sommes non transférées restent identifiées comme créances/sommes dues.

### 2.5 Accès
- Client : ses propres factures et états de paiement.
- cooperative_admin : documents et mouvements de sa coopérative.
- super_admin : coopératives affectées.
- super_admin_root : portée globale.
- Les permissions de consultation ne donnent pas les droits de créer un contrat, valider un rapprochement, émettre un remboursement ou exécuter un reversement.

## 3. Modèle cible à concevoir

Candidats à valider au schéma :
- Invoice, InvoiceLine, InvoiceNumberSequence, InvoiceEmailDispatch ;
- PaymentCollection, PaymentAllocation ;
- PartnerContract, PartnerContractVersion ;
- CommissionCalculation ;
- CarrierRemittance, RemittanceAllocation ;
- CooperativePayout, PayoutAllocation ;
- Refund, FinancialLedgerEntry.

Les références vers Orders, Delivery et Cooperatives sont logiques par défaut. Les snapshots financiers sont conservés ; les modèles Finance ne font pas de relations Eloquent vers les modèles privés des domaines voisins.

## 4. Contrats et événements attendus

Finance consomme les faits publics validés :
- commande confirmée et réservation effective ;
- commande préparée, expédiée, livrée/remise et COD encaissé ;
- annulation, retour accepté, remboursement ou litige.

Finance expose des contrats de consultation financière contrôlée et publie ses propres événements : facture émise/annulée, encaissement rapproché, commission calculée, reversement exécuté, remboursement enregistré.

Les événements critiques utilisent l'Outbox et l'idempotence. Finance ne change jamais le statut d'une commande et ne déclenche pas une transition Orders par accès direct.

## 5. Sécurité, intégrité et audit

- Les factures émises et écritures financières sont append-only/immuables ; corrections par annulation ou écriture compensatoire.
- Numérotation atomique, non réutilisable, protégée contre les émissions concurrentes.
- Idempotence des événements COD, transferts, allocations et reversements.
- Transactions et verrouillage pour éviter doubles allocations et doubles paiements.
- Audit obligatoire des actions sensibles, avec acteur, périmètre, motif et références non secrètes.
- Aucune donnée bancaire ou personnelle superflue dans les événements/statistiques/logs.
- À terme, les PDF archivés devront être servis via le contrat Media privé et les autorisations Finance ; le téléchargement actuel des factures applique directement le filtrage d'accès du contrôleur Finance.

## 6. Routes et autorisations

Routes existantes :
- client : routes `customer.finance.*` pour l'index, le détail et le téléchargement PDF des factures, ainsi que la consultation des reçus ;
- back-office : routes `backoffice.finance.invoices.*` pour l'index, le détail et le téléchargement PDF.

Le client est filtré par son identifiant. Le back-office applique le périmètre root global, super_admin affecté et cooperative_admin de sa coopérative. Les routes back-office utilisent `finance.invoices.view`. Les écrans de contrats, reversements, remboursements et rapprochements ne sont pas encore livrés.

## 7. Tests requis

- Immutabilité facture/PDF et annulation sans réutilisation de numéro.
- Numérotation concurrente multi-coopérative et changement d'année.
- Idempotence encaissement, transfert, allocation et reversement.
- Calcul des commissions selon version du contrat, assiette, seuils et dates d'effet.
- Encaissement exact obligatoire ; refus transactionnel si le montant diffère ; absence de reçu COD en cas d'échec.
- Droits root / super_admin affecté / non affecté / cooperative_admin / client propriétaire.
- Fuites inter-coopératives, autorisation PDF, Audit et reprise d'envoi.
- Tests MySQL transactionnels et suite complète.

## 8. Décisions restant à arbitrer

1. Facturation : décision validée — une facture par sous-commande coopérative (implémentation de base réalisée).
2. Régime fiscal, taux, HT/TTC, arrondis et règles d'application.
3. Règles précises de traitement des transferts incomplets, écarts, contestations et preuves.
4. Cycle de remboursement et lien avec retours physiques Delivery/Inventory.
5. Définition des contrats en vigueur lorsqu'une version change avec des commandes déjà engagées.
6. Reçus COD : décision validée — reçus partiels par sous-commande livrée, puis reçu final consolidé lorsque toutes les sous-commandes éligibles sont résolues (implémentation de base réalisée).
7. Procédure opérationnelle de gestion d'un incident empêchant l'encaissement exact (sans valider une collecte COD avec écart).

Décision reçus COD : reçus partiels par sous-commande livrée/encaissée, puis reçu final consolidé lorsque toutes les sous-commandes éligibles sont résolues. Les reçus partiels restent immuables et sont conservés avec le reçu final.

État réellement présent dans le code : factures immuables par sous-commande, numérotation annuelle par coopérative, lignes/snapshots, reçus COD partiels et finaux idempotents, contrôle du montant COD exact, consultation client/back-office, génération PDF A4 à la demande pour les factures et email de facture avec PDF joint mis en file à l'émission. Le dispatch initial est dédoublonné par facture. Ne sont pas encore livrés : PDF/téléchargement des reçus, archivage privé Media, suivi SMTP/rebonds et renvoi manuel, contrats versionnés, commissions, transferts transporteur, reversements coopératives, remboursements, ledger et rapprochements. Fiscalité HT/TTC, taux et arrondis restent à arbitrer.


## 9. Synchronisation implémentation — 2 décembre 2026

Cette section précise l'état du code par rapport à la cible de ce document.

### Livré / raccordé
- Facturation par sous-commande coopérative, avec snapshots et numérotation annuelle par coopérative.
- Consultation des factures par le Customer et dans le back-office selon le périmètre autorisé.
- Génération/téléchargement PDF des factures et envoi de facture avec PDF joint mis en file à l'émission.
- Reçus COD partiels par sous-commande et reçu final consolidé lorsque les sous-commandes éligibles sont résolues.
- Contrôle du montant COD exact et idempotence des événements d'encaissement.
- L'annulation d'une sous-commande éligible réévalue la finalisation du reçu COD consolidé.

### Non livré / ne pas présenter comme disponible
- Ledger financier complet et rapprochements.
- Contrats versionnés de commission, calculs de commission et reversements aux coopératives.
- Transferts périodiques des transporteurs vers MAHLINE et preuves/rapprochements associés.
- Remboursements et workflow de retours (retours V2).
- PDF/téléchargement des reçus COD, archivage des documents via Media privé, suivi des rebonds SMTP et renvoi manuel.
- Gestion complète des moyens de paiement en ligne ; le parcours V1 reste COD.

La présence des factures et reçus COD ne signifie donc pas que le domaine Finance complet décrit dans les sections 2 à 8 est terminé. Les migrations, tests transactionnels, sécurité et intégration doivent être validés localement après les derniers changements.


## Addendum de synchronisation — 7 décembre 2026

Le socle implémenté et décrit comprend les factures par sous-commande, le rendu/téléchargement PDF, la mise en file de l'email initial et les reçus COD partiels/final. Le contrôle du montant COD exact est partagé avec Delivery. Cela ne constitue pas une comptabilité générale complète ni un système de rapprochement et reversement industrialisé.

Restent à développer ou certifier selon le périmètre : contrats de commission versionnés, rapprochement des sommes collectées/transférées, reversements aux coopératives, remboursements et écritures compensatoires, ledger comptable, archivage documentaire Media, suivi SMTP/rebonds/renvois et conformité fiscale. La suite complète `php artisan test` est rapportée verte par l'utilisateur le 7 décembre ; ce résultat ne prouve pas que les fonctionnalités absentes de ce périmètre sont implémentées.


## Addendum — périmètre V1 et immutabilité — 7 décembre 2026

Finance V1 couvre les factures émises après confirmation coopérative et réservation Inventory, les PDF, notifications/email et reçus COD partiels/finals après livraison. Les factures/lignes et reçus/allocations sont immuables. Il n'existe pas de comptabilité générale, journal double entrée, paiement en ligne, reversement coopérative, remboursement ou avoir complet dans les services audités. Voir docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md.


## État réel au 7 décembre 2026

Finance V1 émet une facture par sous-commande confirmée, un reçu COD partiel par sous-commande livrée et un reçu final après toutes les sous-commandes attendues (hors refusées/annulées/expirées). Les factures PDF sont disponibles aux clients et rôles coopératifs autorisés ; les reçus COD sont actuellement en pages HTML client, sans PDF dédié. Les factures et reçus émis sont immuables. Aucun journal comptable, paiement en ligne, remboursement, avoir ou reversement coopérative n'est livré. La TVA n'est pas recalculée par Finance : Orders transmet actuellement tax_rate=0 et tax_amount=0. Voir `FINANCE_V1_IMPLEMENTATION_AUDIT.md` pour l'implémentation et les contrôles ouverts.


## Addendum — cohérence des quantités facture et localisation email

Les lignes de facture affichent maintenant une quantité physique en pièces, et la référence commerciale séparément (ex. 2 pièces, référence 500 ml). L'email facture utilise customer_locale du snapshot et les traductions fr/ar/en. La TVA reste à zéro dans Orders/Finance.


## Synchronisation avec le code Finance — 7 décembre 2026

État courant : facture immuable par sous-commande confirmée, séquence annuelle par coopérative, PDF facture, email initial avec PDF et notifications ; reçu COD partiel par sous-commande livrée, reçu final consolidé après résolution de toutes les sous-commandes attendues, allocations immuables et notification. Les reçus COD n'ont pas de PDF/téléchargement dédié.

Orders transmet tax_rate=0 et tax_amount=0 ; Finance ne calcule pas la TVA. Finance n'est pas un logiciel comptable complet : aucun ledger double entrée, rapprochement bancaire/COD, commission, reversement, remboursement, avoir ou paiement en ligne. L'archivage privé via Media et le suivi des rebonds/renvois email restent absents.

Le listener IssueInvoiceForConfirmedSuborder n'est pas enregistré ; EmailIssuedInvoiceToCustomer est le listener actif et couvre l'émission facture/email. La suppression du premier reste conditionnée à une recherche de références sur la branche.
