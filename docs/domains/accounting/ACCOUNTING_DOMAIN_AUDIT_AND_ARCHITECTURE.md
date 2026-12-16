# MAHLINE — Audit et architecture cible du domaine Accounting

- Dépôt : \`areda10/mahline_v1\`
- Branche : \`feature/Marketplace\`
- Date de préparation : 16 décembre 2026
- Statut : audit documentaire du code observé et architecture cible ; aucune migration ni fonctionnalité comptable n'est déclarée implémentée par ce document.
- Décision produit : option A — comptabilité complète intégrée pour les coopératives.

## 1. Résumé exécutif

MAHLINE doit offrir une tenue comptable en partie double, fondée sur le Plan comptable spécifique aux coopératives marocaines (PCSC), avec journaux, pièces, écritures, grand livre, balance, états de synthèse et clôtures.

Le domaine Accounting devient l'unique propriétaire du grand livre et des écritures comptables. Il reçoit des faits métier confirmés depuis les domaines sources, applique des règles de correspondance comptable explicites et produit des écritures équilibrées. Il ne remplace ni Treasury (comptes et mouvements de trésorerie), ni Finance (factures/reçus du commerce marketplace), ni Inventory (quantités physiques).

Cette architecture ne constitue pas une certification juridique ou fiscale. Le référentiel, les modèles d'états, les règles d'affectation et les cas particuliers doivent être revus avec un expert-comptable marocain avant toute mise en production comptable.

## 2. Référentiel réglementaire à prendre comme base

1. L'article 71 de la loi n° 112-12 impose la tenue de la comptabilité conformément au plan comptable des coopératives et précise les responsabilités de tenue des livres, pièces et documents.
2. L'arrêté n° 441-01 du 26 février 2001 approuve le Plan comptable spécifique aux coopératives.
3. Le PCSC prévoit cinq états de synthèse formant un ensemble : bilan (BL), compte de produits et charges (CPC), état des soldes de gestion (ESG), tableau de financement (TF) et état des informations complémentaires (ETIC).
4. Le PCSC prévoit une organisation comptable et des systèmes d'enregistrement par journal unique, journaux divisionnaires ou système centralisateur. Les états sont établis à la clôture de l'exercice selon les règles applicables.

Sources officielles à contrôler lors de la validation réglementaire :
- ODCO, arrêté n° 441-01 : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/
- Bulletin officiel n° 4888 du 5 avril 2001, arrêté n° 441-01 : https://www.sgg.gov.ma/BO/bo_fr/2001/bo_4888_fr.pdf
- Loi n° 112-12, article 71, Bulletin officiel : https://www.sgg.gov.ma/BO/bo_fr/2018/BO_6696_Fr.pdf
- Ministère des Finances, normes adoptées par le CNC : https://www.finances.gov.ma/fr/Nos-metiers/Pages/cnc-normes.aspx

Avant de figer les données du plan de comptes, récupérer et analyser l'annexe officielle complète du PCSC, vérifier les éventuels textes modificatifs et faire valider l'interprétation des règles par un professionnel marocain. Ne pas reconstituer le plan de comptes à partir de listes partielles ou de logiciels tiers.

## 3. Audit de l'existant sur feature/Marketplace

### 3.1 Constat du dépôt

L'arbre Git observé comprend Finance et Treasury, mais aucun répertoire \`app/Domains/Accounting\` au moment de l'audit. Aucun provider Accounting n'est déclaré dans \`bootstrap/providers.php\`, aucune migration Accounting n'a été relevée et aucune permission Accounting n'est déclarée dans \`database/seeders/PermissionSeeder.php\` ni dans la matrice \`config/authorization.php\`.

### 3.2 Treasury — responsabilité existante

Fichiers examinés :
- \`app/Domains/Treasury/README.md\`
- \`app/Domains/Treasury/Database/Migrations/2026_12_11_000001_create_treasury_core_tables.php\`
- \`app/Domains/Treasury/Services/TreasuryTransactionPostingService.php\`
- \`app/Domains/Treasury/Providers/TreasuryServiceProvider.php\`

Le README Treasury définit explicitement l'exclusion du grand livre en partie double, du plan comptable et de la comptabilité statutaire. Le socle actuel possède les comptes de caisse/banque, catégories, transactions et transferts, avec soldes et posting de recettes/dépenses. Le service de posting met à jour le solde du compte Treasury et crée une transaction de trésorerie.

Conclusion : Treasury ne doit pas être transformé en grand livre. Il reste le sous-système de trésorerie et transmet à Accounting les opérations financières réellement postées, par contrat/événement idempotent.

### 3.3 Finance — responsabilité existante

Fichiers examinés :
- \`app/Domains/Finance/README.md\`
- \`app/Domains/Finance/Database/Migrations/2026_12_02_000001_create_finance_core_tables.php\`
- modèles Invoice, InvoiceLine, CodReceipt et CodReceiptAllocation.

Finance possède actuellement les documents de facturation marketplace, reçus COD et ventilations associés aux commandes. Son README identifie encore les commissions, reversements, remboursements, ledger et rapprochements comme éléments restant à compléter.

Conclusion : Finance demeure propriétaire des documents et événements financiers marketplace. Accounting reçoit les événements confirmés et les comptabilise suivant les règles coopératives validées. Une facture émise ou un reçu COD ne doit pas, à lui seul, être interprété comme un encaissement bancaire de la coopérative.

### 3.4 Architecture transversale existante

Le dépôt utilise un monolithe modulaire Laravel, des providers par domaine, des ULID, une base SQL partagée, des services propriétaires, des contrats/événements et des scopes coopératifs. Le domaine Accounting doit suivre ces conventions, déclarer son provider dans \`bootstrap/providers.php\`, charger ses migrations depuis son provider et posséder ses tables et règles.

### 3.5 Risques à traiter avant toute mise en production

- Risque de double comptabilisation si un même événement est reçu plusieurs fois ou si un opérateur saisit manuellement une opération déjà importée.
- Risque de confusion entre facture, encaissement marketplace, reversement réellement reçu et mouvement de caisse/banque.
- Risque de divergence si Treasury et Accounting maintiennent chacun des soldes présentés comme faisant autorité sans rapprochement.
- Risque de modification d'une période déjà clôturée.
- Risque de plan de comptes incomplet, erroné ou non versionné.
- Risque d'écritures sans pièce justificative, origine métier ou piste d'audit.
- Risque d'accès inter-coopératives ou d'utilisation d'un cooperative_id fourni par le navigateur.
- Risque d'états de synthèse calculés par des agrégations ad hoc au lieu de provenir du grand livre validé.

## 4. Frontières de responsabilité

| Domaine | Propriétaire | Ce qu'il transmet à Accounting |
|---|---|---|
| Sales / Orders | Paniers, commandes, décisions et statuts commerciaux | Faits de vente confirmés, références et snapshots nécessaires |
| Finance | Factures marketplace, reçus COD, allocations, commissions et reversements marketplace | Facture/avoir, remboursement, commission ou reversement lorsqu'ils atteignent leur état comptable reconnu |
| Treasury | Comptes de caisse/banque, recettes/dépenses, transferts, rapprochements et preuve de réception | Mouvement de trésorerie posté, transfert posté, confirmation de réception et référence de rapprochement |
| Inventory | Quantités, mouvements, valorisation physique si ajoutée au périmètre | Événements de stock valorisés uniquement après définition et validation de la méthode de valorisation |
| Procurement (futur) | Fournisseurs, demandes, commandes et réceptions | Factures fournisseurs et réceptions validées, sans inventer la dette comptable à partir d'une simple commande |
| Membership | Registre et statut des adhérents | Événements de parts/cotisations uniquement si le domaine Parts sociales/Cotisations est spécifié ; le registre actuel ne crée pas ces opérations |
| Accounting | Plan de comptes, journaux, pièces comptables, écritures, lignes, grand livre, balances, clôtures et états | Contrats de lecture/rapports comptables autorisés |

Règle : aucun domaine source ne doit écrire directement dans les tables Accounting. Aucun domaine externe ne doit modifier directement les soldes du grand livre.

## 5. Architecture fonctionnelle cible

### 5.1 Paramétrage comptable
- Référentiel PCSC livré comme version de plan de comptes identifiée et datée.
- Comptes hiérarchiques avec code, libellé, classe, nature, sens normal, statut et règles d'utilisation.
- Sous-comptes auxiliaires lorsque le PCSC et les besoins le justifient : adhérents, clients, fournisseurs, banques, organismes.
- Comptes standards protégés ; extensions locales contrôlées sans altérer les codes réglementaires.
- Mapping des événements métiers vers les comptes, versionné et propre à chaque coopérative lorsque des choix sont autorisés.
- Devises explicites ; MAD pour la première version, sans supposer que les règles multi-devises sont disponibles.

### 5.2 Exercices et périodes
- Exercices avec dates d'ouverture et de clôture, statut brouillon/ouvert/en clôture/clôturé.
- Périodes comptables avec statut ouvert/verrouillé.
- Contrôle des dates de saisie et dates de valeur.
- Interdiction de poster dans une période verrouillée, sauf procédure de réouverture autorisée, motivée et auditée.
- Gestion des à-nouveaux et report des soldes selon les règles du PCSC.

### 5.3 Journaux
- Journaux standards adaptés au PCSC : achats, ventes, banque, caisse, opérations diverses et ouverture, à confirmer selon le référentiel.
- Numérotation séquentielle par coopérative, journal et exercice ; pas de numéro réutilisé après annulation.
- Journal unique ou journaux divisionnaires, paramétrables sans changer les invariants du grand livre.
- Chaque ligne comptable référence son journal, sa pièce, sa date comptable, son compte et son libellé.

### 5.4 Pièces et écritures
- Brouillon, soumis/à contrôler, validé/posté, contrepassé.
- Une écriture postée est immuable.
- Correction par contrepassation liée à l'écriture d'origine, motif obligatoire, puis nouvelle écriture.
- Toute écriture postée est équilibrée en centimes : somme débit = somme crédit.
- Montants stockés en DECIMAL, jamais en float ; devise explicite.
- Chaque écriture possède une origine, un acteur, un horodatage, une référence de pièce et une clé d'idempotence si elle vient d'un flux automatisé.
- Une pièce justificative privée peut être reliée via Media ; Accounting possède la relation métier, Media reste propriétaire du fichier binaire.

### 5.5 Grand livre et états
- Grand livre par compte et période, avec soldes d'ouverture, mouvements débit/crédit et solde progressif.
- Balance générale et auxiliaire.
- États de synthèse PCSC : BL, CPC, ESG, TF et ETIC.
- Exports PDF/Excel selon les besoins et avec les identifiants coopérative/exercice/période.
- Rapports fondés uniquement sur les écritures postées, avec une traçabilité jusqu'à la pièce source.
- États de gestion provisoires clairement distingués des états de synthèse définitifs.

### 5.6 Clôture
- Contrôles de déséquilibre, comptes non mappés, pièces manquantes, périodes ouvertes, événements non traités et soldes incohérents.
- Validation des écritures d'inventaire, amortissements, provisions, régularisations et résultat selon le périmètre PCSC confirmé.
- Clôture non destructive et auditée ; aucune suppression d'écritures.
- Génération des états de synthèse définitifs et des écritures d'à-nouveaux selon les règles applicables.
- Réouverture exceptionnelle à permission renforcée, justification, audit et traçabilité.

## 6. Architecture technique proposée

### 6.1 Arborescence indicative

\`\`\`text
app/Domains/Accounting/
  Contracts/
    AccountingEventPublisher.php
    AccountingPostingGateway.php
    AccountingPeriodReader.php
  Data/
    AccountingSourceEvent.php
    JournalEntryData.php
    JournalEntryLineData.php
  Database/Migrations/
  Enums/
    AccountingPeriodStatus.php
    JournalEntryStatus.php
    JournalType.php
  Http/Controllers/
  Models/
    AccountingAccount.php
    AccountingAccountMapping.php
    AccountingExercise.php
    AccountingPeriod.php
    AccountingJournal.php
    AccountingDocument.php
    JournalEntry.php
    JournalEntryLine.php
    AccountingEventInbox.php
  Policies/
  Providers/AccountingServiceProvider.php
  Services/
    ChartOfAccountsProvisioningService.php
    JournalEntryDraftService.php
    JournalEntryPostingService.php
    JournalEntryReversalService.php
    AccountingEventIngestionService.php
    GeneralLedgerQueryService.php
    TrialBalanceService.php
    AccountingClosingService.php
    CooperativeFinancialStatementsService.php
  README.md
\`\`\`

Cette arborescence est une proposition de découpage, pas une obligation de créer tous les fichiers dès le premier incrément.

### 6.2 Modèle de données initial

| Table cible | Responsabilité / invariants principaux |
|---|---|
| \`accounting_chart_versions\` | Version et provenance du PCSC chargé |
| \`accounting_accounts\` | Comptes du plan, code unique par version et coopérative/portée |
| \`accounting_account_mappings\` | Mapping événement/source vers comptes, versionné |
| \`accounting_exercises\` | Exercices comptables d'une coopérative |
| \`accounting_periods\` | Périodes et verrouillage |
| \`accounting_journals\` | Journaux et séquences par exercice |
| \`accounting_documents\` | Pièces et métadonnées de justificatifs |
| \`accounting_journal_entries\` | En-têtes d'écritures, origine, statut, date et idempotence |
| \`accounting_journal_entry_lines\` | Lignes débit/crédit, compte, libellé, tiers éventuel |
| \`accounting_event_inbox\` | Déduplication et état de traitement des événements entrants |
| \`accounting_closings\` | Dossier de clôture, contrôles, approbations et résultats |
| \`accounting_audit_events\` | À utiliser uniquement si le contrat Audit existant ne couvre pas déjà les besoins |

Toutes les tables métier sont coopérative-scoped, sauf le référentiel de comptes de base qui peut être une version globale en lecture seule, instanciée/activée par coopérative. Les clés externes inter-domaines restent des références/identifiants de source et non des modèles Eloquent importés. Les contraintes et index uniques doivent inclure la portée coopérative appropriée.

### 6.3 Invariants de posting

Le service de validation/posting doit, dans une transaction SQL :
1. verrouiller l'exercice, la période, le journal et les ressources de séquence nécessaires ;
2. vérifier que la coopérative de l'acteur, du journal, de l'exercice, du document et des comptes est identique ;
3. vérifier que la période est ouverte et que les comptes sont actifs et imputables ;
4. vérifier qu'il existe au moins deux lignes, que les montants sont strictement positifs et que débit = crédit ;
5. vérifier les règles de tiers et de pièces selon le type de compte ;
6. vérifier l'idempotence de la source et l'unicité du numéro de pièce ;
7. poster l'écriture et son journal d'audit de manière atomique ;
8. publier les événements sortants après commit, sans double posting lors des retries.

Les contrôles critiques doivent être imposés à la fois par le service et, lorsque c'est possible sans compromettre le workflow, par des contraintes/index/trigger DB. Les tests doivent utiliser MySQL, moteur cible du projet, et non seulement SQLite.

## 7. Contrats d'intégration

### 7.1 Événements entrants attendus
- \`TreasuryTransactionPostedV1\` : recette/dépense effectivement postée.
- \`TreasuryTransferPostedV1\` : transfert interne posté ; il ne crée pas un produit/charge à lui seul.
- \`MarketplaceInvoiceIssuedV1\` : facture émise ; comptabilisation selon règle validée, sans présumer l'encaissement.
- \`MarketplaceRefundPostedV1\` : remboursement confirmé.
- \`MarketplaceSettlementReceivedV1\` : reversement effectivement reçu et confirmé par la coopérative.
- \`SupplierInvoiceValidatedV1\` : facture fournisseur validée (quand Procurement existe).
- \`InventoryValuationPostedV1\` : variation/valorisation de stock validée (après choix de méthode et intégration Inventory/Procurement).

Chaque événement porte au minimum : event_id stable, version, source_domain, source_type, source_id, cooperative_id, occurred_at, accounting_date, currency, payload snapshot signé/immuable ou empreinte, et identifiant de corrélation.

### 7.2 Transaction et idempotence distribuées
- Les domaines sources publient via outbox transactionnelle après commit métier.
- Accounting consomme dans une inbox avec contrainte unique sur event_id/source identity.
- Le traitement et la création de l'écriture sont atomiques dans la base Accounting.
- Les retries reprennent le même résultat ; un même événement ne peut pas créer deux écritures.
- Les erreurs de mapping sont mises en attente avec diagnostic ; elles ne doivent jamais être ignorées ou postées dans un compte générique non approuvé.
- Un rapprochement périodique compare événements sources reçus, traités, en erreur et écritures produites.

### 7.3 Règles d'intégration importantes
- Une commande confirmée n'est pas automatiquement une vente comptabilisée sans politique de reconnaissance validée.
- Une facture n'est pas une preuve d'encaissement.
- Un reçu COD de collecte transporteur n'est pas nécessairement un encaissement de la coopérative.
- Le mouvement Treasury et l'écriture Accounting sont deux représentations liées d'un fait : leur intégration doit éviter que la même recette/dépense soit également comptabilisée via un événement Finance.
- Un transfert caisse/banque déplace de la trésorerie entre comptes ; il ne doit pas générer de produit ou charge.
- Les mouvements de stock ne sont pas comptabilisés tant que la méthode de valorisation et les comptes correspondants ne sont pas explicitement validés.

## 8. Rôles et sécurité

Permissions à concevoir et ajouter à la matrice d'autorisation :
- \`accounting.view\`
- \`accounting.accounts.manage\`
- \`accounting.journals.manage\`
- \`accounting.documents.manage\`
- \`accounting.entries.create\`
- \`accounting.entries.review\`
- \`accounting.entries.post\`
- \`accounting.entries.reverse\`
- \`accounting.periods.manage\`
- \`accounting.closing.prepare\`
- \`accounting.closing.approve\`
- \`accounting.reports.view\`
- \`accounting.reports.export\`

Principes :
- \`cooperative_admin\` : accès à la comptabilité de sa seule coopérative, supervision et validation selon la délégation décidée.
- Comptable interne/externe : futur rôle/permission dédié et limité à une coopérative ; ne pas lui donner les privilèges Identity globaux.
- \`super_admin\` : lecture seule des coopératives explicitement affectées, sauf permission métier additionnelle approuvée.
- \`super_admin_root\` : pas de droit implicite de modifier les livres d'une coopérative.
- Utilisateur, client et livreur : aucun accès par défaut.
- Le cooperative_id est résolu côté serveur depuis le contexte authentifié ; toute valeur fournie par le navigateur est ignorée ou comparée au scope autorisé.
- Séparation des tâches : création, contrôle, posting, contrepassation et clôture peuvent être confiés à des permissions distinctes.

Les noms finaux et leur attribution devront être ajoutés ensemble dans PermissionSeeder et config/authorization.php, avec tests de matrice et tests d'accès HTTP.

## 9. Interface coopérative envisagée

Navigation proposée pour \`cooperative_admin\` :
- Comptabilité
  - Tableau de bord comptable
  - Plan comptable
  - Exercices et périodes
  - Journaux
  - Saisie des écritures
  - Pièces justificatives
  - Grand livre
  - Balance
  - États de synthèse
  - Clôtures

Toutes les vues doivent être traduites FR/AR/EN, respecter le RTL arabe, les layouts et breadcrumbs MAHLINE, et appliquer les permissions sur routes, contrôleurs, services et requêtes. Ne pas afficher des états « définitifs » tant que l'exercice n'a pas satisfait les contrôles de clôture.

## 10. Stratégie de livraison et tests

### Phase 0 — Référentiel et validation métier (bloquante)
- Obtenir l'annexe officielle complète du PCSC.
- Extraire et contrôler le plan de comptes, les règles de fonctionnement, les modèles de journaux et les cinq états.
- Faire valider le mapping des cas coopératifs, les parts sociales/cotisations, subventions, opérations avec adhérents/non-adhérents, stocks, immobilisations, TVA et clôture par un expert-comptable marocain.
- Définir les limites exactes de V1 ; aucune règle fiscale ne doit être inventée.

### Phase 1 — Socle Accounting
- Provider, migrations, modèles, référentiel versionné, exercices/périodes, journaux, pièces et permissions.
- Tests de migrations, contraintes, coop-scope et autorisations.

### Phase 2 — Moteur comptable
- Brouillons, lignes, équilibrage, posting atomique, séquences, idempotence, contrepassation et audit.
- Tests MySQL pour écritures déséquilibrées, comptes inactifs, périodes verrouillées, doublons, concurrence et rollback.

### Phase 3 — Grand livre et balance
- Requêtes de lecture indexées et agrégations reproductibles.
- Tests de calcul débit/crédit, solde d'ouverture, pagination, période et isolation.

### Phase 4 — Intégration Treasury et Finance
- Commencer par Treasury (transactions réellement postées et transferts).
- Ensuite Finance (factures, remboursements et reversements réellement reconnus).
- Outbox/inbox, mapping, reprise, rapprochement source/écriture et tests de non-duplication.

### Phase 5 — États de synthèse et clôture
- BL, CPC, ESG, TF, ETIC.
- Contrôles de clôture, inventaire, écritures de régularisation, résultat, à-nouveaux et exports.
- Validation professionnelle des états et exemples de référence.

### Phase 6 — Industrialisation
- Comptable externe/interne, pièces Media, exports, sauvegarde/restauration, audit sécurité, tests de charge et documentation utilisateur.
- Activation en production uniquement après validation réglementaire et rapprochement de cas réels.

## 11. Critères d'acceptation non négociables

- Chaque écriture postée est équilibrée au centime.
- Aucun posting dans un exercice/période fermé.
- Aucune modification ou suppression d'une écriture postée ; correction traçable par contrepassation.
- Une seule écriture pour une même source/idempotency key.
- Aucune lecture ou écriture inter-coopérative.
- Grand livre, balance et états sont reproductibles à partir des seules écritures postées.
- Toute ligne remonte à une pièce ou une origine explicite.
- Aucun double comptage entre Treasury, Finance et Accounting.
- Les cinq états PCSC sont produits conformément au référentiel validé.
- Tests MySQL, FR/AR/EN, RTL, permissions et concurrence verts avant livraison.

## 12. Décisions métier encore à valider

Ces points ne doivent pas être inventés par le code :
1. Date de reconnaissance comptable de chaque type de vente et de facture.
2. Traitement des ventes aux adhérents et aux non-adhérents et états séparés requis.
3. Parts sociales, souscriptions, libérations, remboursements et cotisations des membres.
4. Traitement comptable des subventions, dons, aides et financements.
5. Méthode de valorisation des stocks, pertes et production.
6. Immobilisations, amortissements et provisions.
7. Régimes de TVA, retenues, taxes et arrondis applicables selon la situation réelle de la coopérative.
8. Règles de séparation des tâches entre saisie, validation, posting et clôture.
9. Durées de conservation, archivage des pièces et procédures de correction.
10. Formats et modalités d'export demandés par les comptables et organismes compétents.

## 13. Conclusion d'audit

Le dépôt possède déjà des domaines métiers utiles (Finance, Treasury, Inventory, Sales/Orders), mais pas de moteur de comptabilité générale en partie double. La bonne décision est de créer un domaine Accounting autonome et de l'intégrer progressivement aux domaines sources par événements versionnés et idempotents.

Ne pas convertir les tables Treasury en grand livre, ne pas dupliquer les factures Finance et ne pas générer d'écritures automatiques à partir de statuts commerciaux non confirmés.

Prochaine étape technique recommandée : valider la phase 0 (PCSC complet et cas comptables avec un professionnel), puis implémenter uniquement le socle Accounting et ses tests d'intégrité sur \`feature/Marketplace\`. Aucun changement à \`main\`.
