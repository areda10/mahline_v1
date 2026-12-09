# MAHLINE V1 — Règles fonctionnelles Commandes, Facturation, Paiements et Livraison

> Statut : Delivery de base et socle Finance (factures, reçus COD, consultations, téléchargement PDF et mise en file email) implémentés sur `feature/Marketplace` ; archivage Media, suivi email, contrats et rapprochements restent à livrer.
>
> Périmètre : règles métier de référence. Le code est implémenté progressivement après audit technique ; les éléments restant à livrer sont explicitement indiqués.

## 1. Notifications client

Les événements suivants déclenchent automatiquement une notification au client :
1. Commande créée.
2. Commande validée.
3. Commande annulée, avec son motif.
4. Commande en préparation.
5. Commande expédiée.
6. Commande livrée, après confirmation du transporteur.

Canaux validés : notification dans l'espace MAHLINE et email. Les SMS sont hors périmètre V1.

## 2. Facturation

### 2.1 Relation commande / facture
- Chaque sous-commande coopérative validée génère sa propre facture commerciale, après confirmation de la coopérative et réservation effective du stock.
- Une facture est liée à une seule sous-commande et à une seule coopérative ; une commande parent multi-coopératives peut donc regrouper plusieurs factures.
- Le client consulte ses factures regroupées sous la commande parent, tandis que chaque coopérative accède uniquement à ses propres factures.
- Une facture émise/validée est immuable.
- Une annulation conserve la facture dans l'historique avec son statut approprié.
- Toute correction d'une commande déjà facturée passe par l'annulation motivée de l'ancienne commande puis la création d'une nouvelle commande et d'une nouvelle facture. Aucune modification directe de l'ancienne commande ou facture.
- Un numéro de facture déjà attribué n'est jamais réutilisé, même après annulation.

### 2.2 Numérotation
- Numérotation indépendante par coopérative, appliquée à ses factures de sous-commandes.
- Format : `FAC-AAAA-NNNNNN` (exemple : `FAC-2026-000001`).
- Le compteur recommence à 000001 chaque année pour chaque coopérative.
- L'historique doit garantir qu'aucun numéro attribué ne soit réutilisé.

### 2.3 Contenu minimal
- Identité et coordonnées de la coopérative.
- Identité et coordonnées du client.
- Numéro et date de facture.
- Référence de la commande.
- Désignation des produits et variantes.
- Quantités et unités de mesure.
- Prix unitaires HT, TVA et total TTC, selon le régime fiscal applicable.
- Frais de livraison.
- Total général, devise et conditions de paiement.

### 2.4 PDF et accès
- Le PDF de facture est généré à la demande au format A4 depuis le snapshot immuable avec Dompdf, puis téléchargeable dans les espaces client et back-office selon le même filtrage d'accès que la facture.
- À l'émission, le PDF est joint à un email mis en file vers l'adresse du compte client.
- Une contrainte unique par facture évite de remettre en file l'envoi initial lors d'une répétition de l'événement d'émission. Le dispatch conserve l'horodatage de mise en file, pas le résultat SMTP.
- L'archivage privé Media, le suivi de livraison/rebonds et le renvoi manuel restent à implémenter. Le PDF peut être régénéré depuis le snapshot tant que l'archivage n'existe pas.
- Le client consulte et télécharge ses propres factures.
- Le `cooperative_admin` consulte les factures de sa coopérative.
- Le `super_admin` consulte les factures des coopératives qui lui sont assignées.
- Le `super_admin_root` dispose d'un accès global.
- Le PDF est envoyé automatiquement au client par email à l'émission.
- À ce stade, seule la date de mise en file est conservée pour l'envoi initial. Le destinataire est l'adresse email du compte client au moment de la mise en file. Le résultat SMTP, les rebonds et les tentatives de renvoi ne sont pas encore tracés.

## 3. Paiements et contrats

### 3.1 Acteurs et circuit d'encaissement
Les acteurs du circuit sont le client, la société de livraison, MAHLINE et la coopérative.
1. Le client remet le montant total (produits + livraison) à la société de livraison à la remise de la commande.
2. La société de livraison conserve les frais de livraison qui lui reviennent selon son contrat.
3. La société de livraison transfère à MAHLINE le solde encaissé qui lui est dû.
4. À réception des fonds, MAHLINE applique la rémunération/commission prévue au contrat avec la coopérative.
5. MAHLINE reverse à la coopérative le solde qui lui revient.

**Précision de priorité :** cette règle contractuelle, confirmée ensuite, remplace l'hypothèse antérieure selon laquelle MAHLINE réglerait séparément les frais de livraison à la société. La société conserve directement sa part de livraison selon son contrat avant le transfert du solde à MAHLINE.

### 3.2 Modalités contractuelles configurables
Les modalités financières ne sont pas universelles : elles dépendent des contrats conclus avec chaque coopérative et chaque société de livraison. Le taux de 5 % évoqué pendant la découverte est un exemple validé pour le scénario discuté, pas un taux global imposé à tous les partenaires.

Les contrats peuvent définir notamment :
1. Un pourcentage appliqué au montant total payé par le client (produits + livraison).
2. Un pourcentage appliqué au montant des produits uniquement (hors livraison).
3. Un montant fixe déterminé selon une tranche/échelle du montant de la commande.

Les règles doivent être configurables et traçables par contrat. Chaque calcul doit pouvoir être expliqué à partir du contrat applicable et de sa version/date d'effet.

### 3.3 Deux contrats indépendants
- Contrat MAHLINE ↔ Coopérative : commission/rémunération de MAHLINE, base de calcul et conditions/calendrier de reversement.
- Contrat MAHLINE ↔ Société de livraison : tarifs et frais de livraison, modalités de collecte, conservation de la part livraison et transfert des fonds à MAHLINE.
- Les conditions des deux contrats sont indépendantes, datées et historisées.

### 3.4 Calendrier de transfert société de livraison → MAHLINE
- Transfert périodique tous les 7 jours, selon un calendrier ancré au début de chaque mois.
- Exemple de dates de transfert : 7, 14, 21 et 28 du mois.
- Chaque transfert est rapproché des commandes et encaissements concernés.
- Les montants non encore transférés restent identifiés comme sommes dues.

### 3.5 Reversement MAHLINE → coopérative
- Reversement prévu chaque semaine, selon les modalités du contrat MAHLINE ↔ Coopérative.
- Le reversement est effectué après réception des fonds transférés par la société de livraison et calcul de la part contractuelle de MAHLINE.
- Les paiements, commissions, retenues, transferts et reversements doivent être traçables et rapprochables par commande, contrat, société de livraison et coopérative.

## 4. Société de livraison unique et attribution des missions

### 4.1 Partenaire global
- Pour la V1, MAHLINE utilise une seule société de livraison globale, commune à toutes les coopératives.
- Chaque sous-commande prête à l'envoi génère une mission pour cette société. Aucun appel d'offres, délai d'acceptation de 12 heures ou choix du transporteur le moins cher n'est appliqué.
- La société dispose d'un compte MAHLINE dédié, avec email de connexion propre, géré par Identity et limité à son périmètre Delivery.
- La société voit uniquement ses missions et les informations strictement nécessaires à la prise en charge et à la remise au client.
- La liste des missions et les lignes commande/sous-commande sont cliquables pour ouvrir le détail autorisé.

### 4.2 Picking, livraison et preuve COD
1. La coopérative valide, prépare et marque la sous-commande prête à l'envoi.
2. La mission devient visible dans l'espace de la société de livraison.
3. Dès que la coopérative marque la sous-commande prête à livrer, Orders consomme atomiquement la réservation et déduit le stock physique avant de créer la mission. Le livreur ouvre ensuite la mission et valide le picking lors de la prise en charge physique ; cette confirmation ne crée aucune seconde sortie de stock.
4. Après remise effective au client, il valide delivered en confirmant le montant COD exact attendu affiché dans la mission. Tout montant différent est refusé ; aucune transition « livrée » ni aucun reçu normal ne sont émis avec un écart.
5. Les actions, dates, heures et acteurs sont historisés par Delivery. Delivery demande à Orders, via son contrat public, d'actualiser le suivi commercial ; Orders conserve l'historique de la sous-commande et notifie le client. Après encaissement exact, Delivery publie un événement métier consommé par Finance pour émettre le reçu partiel idempotent.
6. Le client règle le total des articles et de la livraison à la société de livraison.

### 4.3 Reçu global de paiement COD — choix B validé
- Pour une commande parent multi-coopératives, un reçu partiel peut être émis pour chaque sous-commande livrée et encaissée. Il identifie la commande parent, la sous-commande, les articles, les frais de livraison, le montant dû et le montant réellement encaissé.
- Lorsque toutes les sous-commandes éligibles de la commande parent sont résolues, Finance émet un reçu final consolidé des sous-commandes effectivement livrées/encaissées. Les sous-commandes refusées, expirées ou annulées ne bloquent pas la clôture ; les reçus partiels déjà émis restent inchangés.
- Les reçus partiels et le reçu final sont des documents distincts et immuables ; le reçu final ne remplace ni ne modifie les reçus partiels. L'archivage Media n'est pas encore livré.
- L'émission est idempotente afin qu'une répétition d'événement ne génère pas de doublon.
- Ces reçus prouvent les encaissements COD ; ils ne remplacent pas les factures commerciales/fiscales de Finance.
- Le socle d'émission des reçus partiels et finaux est implémenté dans Finance. Leur génération PDF, leur téléchargement et leur archivage privé restent à livrer.
- Le client consulte/télécharge uniquement ses propres reçus.
- Finance reste propriétaire de la comptabilisation, des rapprochements, de la part transporteur et des transferts vers MAHLINE.

### 4.4 Ancienne règle multi-transporteurs
Les règles antérieures de sélection entre plusieurs sociétés, de délai de 12 heures, de première acceptation et d'attribution automatique au tarif minimal sont remplacées pour la V1 par le partenaire global unique. Elles ne doivent pas être implémentées.

## 5. Points restant à préciser / livrer

- PDF/téléchargement des reçus et archivage privé des factures et reçus via Media (à livrer). Le PDF et le téléchargement des factures sont déjà implémentés.
- Matrice des preuves photographiques, retours physiques, contrôles produit par produit et litiges Delivery (à livrer après validation de leurs règles techniques).
- Parcours d'incident lorsqu'un livreur ne peut pas encaisser le montant exact : la validation COD normale est refusée ; le traitement opérationnel et l'audit de l'incident restent à spécifier.
- Définition précise des pièces justificatives et du rapprochement des transferts financiers.
- Gestion des écarts, litiges, remboursements et retours dans le circuit de paiement.
- Paramètres contractuels détaillés : devise, assiette, tranches, arrondis, taxes, plafonds/planchers, dates d'effet, échéances et traitement des commandes en cours lors d'un changement de contrat.

## 6. Consigne de mise en œuvre
Ce document consigne les décisions fonctionnelles validées et l'état d'implémentation. Pour les chantiers restants :
- auditer l'architecture, les modèles, relations, routes, policies, services, interfaces et tests existants ;
- identifier les écarts et les dépendances avec Identity, Cooperatives, Products, Orders, Inventory, Media, Invoicing et les futurs domaines Payments/Delivery ;
- faire valider les règles encore ouvertes ;
- proposer ensuite une implémentation incrémentale avec tests.


## 7. Spécification Delivery consolidée (20 novembre 2026)

Les règles Delivery déjà validées dans ce document et dans le registre fonctionnel sont consolidées dans `DELIVERY_V1_SPECIFICATION.md`. Les chantiers non encore implémentés comprennent notamment les preuves photographiques, les retours et les litiges. L'émission des reçus COD partiels et finaux est désormais prise en charge par Finance ; leur rendu PDF et leur archivage restent à livrer. Ce document ne remplace pas le registre de décisions `FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md`.


## Rectification de l'état du code Delivery — 7 décembre 2026

Le code courant n'expose qu'une société de livraison globale unique. Les règles antérieures de sélection multi-transporteurs, première acceptation ou choix du tarif le moins cher sont remplacées pour V1. Les missions sont créées automatiquement par sous-commande prête, puis affectées au carrier global. Le passage Orders à `ready_for_shipment` consomme la réservation Inventory ; le picking est une confirmation logistique avec replay idempotent uniquement pour les anciennes missions ; la livraison exige COD exact ; le fait est transmis à Finance après commit. Les preuves photo/signature, retours, refus à livraison et rapprochements avancés restent à spécifier/livrer. Référence technique : DELIVERY_V1_IMPLEMENTATION_AUDIT.md.
