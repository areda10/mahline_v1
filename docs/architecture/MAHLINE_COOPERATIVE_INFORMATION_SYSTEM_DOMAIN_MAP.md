# MAHLINE — Cartographie cible du système d'information des coopératives

- Vision : plateforme SaaS intégrale d'informatisation et de pilotage des coopératives.
- Dépôt : `areda10/mahline_v1`
- Branche de travail : `feature/Marketplace`
- Référence de code inspectée : `db0cc2fd0576db480f095aa20b27ee97a70d536c` (13 décembre 2026).
- Statut : cartographie fonctionnelle cible et feuille de route ; elle ne certifie pas la livraison des domaines.

## 1. Vision produit

MAHLINE doit être le système d'information quotidien d'une coopérative : gouverner ses membres, organiser ses équipes, gérer ses activités et ses ressources, acheter, produire, stocker, vendre, livrer, gérer son argent, suivre ses obligations et mesurer ses résultats.

La marketplace publique est un canal commercial de MAHLINE, pas la totalité du produit. Chaque coopérative dispose d'un espace privé isolé ; la plateforme MAHLINE dispose d'un espace d'administration SaaS séparé.

Architecture retenue : monolithe modulaire hybride Laravel, base SQL partagée, ownership des données par domaine, contrats et événements pour les échanges. Un domaine possède ses règles et ses écritures ; les autres domaines le consultent par contrat ou événement. Ne pas créer un second propriétaire pour une donnée existante.

## 2. Domaines déjà présents dans le dépôt

L'inventaire du code de la branche comprend 17 répertoires sous `app/Domains`. Leur présence ne signifie pas que le domaine est terminé.

| Domaine | Responsabilité propriétaire | État constaté |
|---|---|---|
| Identity | Comptes, profils, rôles, permissions, sessions, sécurité, invitations | Socle important présent ; audit des autorisations et des rôles à poursuivre |
| Cooperatives | Fiche coopérative, statut, publication, affectations | Présent ; paramètres CRUD et gestion opérationnelle à compléter |
| Localization | Pays, adresses, régions et snapshots | Présent ; QA et extension internationale à poursuivre |
| Catalog | Catalogues coopératifs et associations de produits | Présent ; traductions et restauration à compléter |
| Categories | Taxonomie, hiérarchie, catégories globales/locales | Présent ; formulaires et traductions Root à compléter |
| Products | Produits, variantes, unités, prix et références | Présent ; QA de bout en bout à poursuivre |
| Media | Fichiers, métadonnées, dérivés, stockage et streaming | Présent ; antivirus et intégration vidéo reportés |
| Inventory | Stock, mouvements, réservations, inventaires, quarantaine et alertes | Présent ; multi-entrepôts et fournisseurs absents |
| Sales | Paniers, lignes et checkout | Présent ; QA et fonctions complémentaires à poursuivre |
| Orders | Commandes, sous-commandes, décisions, préparation et historique | Présent ; retours et propositions de modification incomplets |
| Delivery | Transporteur, missions, expédition et COD | Présent ; retours, litiges et multi-transporteurs reportés |
| Finance | Factures, reçus COD et allocations liés au commerce marketplace | Présent ; commissions, reversements et rapprochements à compléter |
| Treasury | Comptes de caisse/banque, catégories, soldes et écritures coopératives | Démarré ; transferts, rapprochements et import des reversements à développer |
| Membership | Registre simple des adhérents, demandes, statuts et historique | Socle, écrans coopérative et lecture superviseur implémentés ; validation de la dernière extension en attente |
| Audit | Journal append-only et intégrité des traces | Présent ; couverture et alertes externes à compléter |
| Notifications | Centre de notifications utilisateur | Présent ; préférences et canaux additionnels à développer |
| Dashboard | Vues agrégées par rôle | Présent ; indicateurs historiques limités |
| Statistics | Indicateurs et projections analytiques | Répertoire présent, logique métier non implémentée au relevé précédent |

Référence d'état détaillée : `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md`, `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md` et `docs/FONCTIONNALITES_V1.md`. Les changements Treasury postérieurs à ces relevés sont décrits dans `app/Domains/Treasury/README.md`.

## 3. Domaines métiers à développer

### 3.1 Gouvernance et vie coopérative — priorité structurante

| Domaine cible | Responsabilités |
|---|---|
| Membership | Registre simple des adhérents, demandes, numéros, coordonnées, statuts, sorties et historique ; sans parts sociales ni cotisations en V1 |
| Governance | Assemblées générales, conseils, convocations, mandats, quorum, votes, procès-verbaux et décisions |
| Organization | Sites, ateliers, unités internes, équipes, postes, responsables et organigramme |
| CooperativeSettings | Paramètres propres à chaque coopérative, exercices, préférences et règles activées ; compléter Cooperatives si le périmètre reste simple |

### 3.2 Activités économiques et chaîne de valeur

| Domaine cible | Responsabilités |
|---|---|
| Procurement | Fournisseurs, demandes d'achat, consultations, commandes fournisseurs, réceptions et évaluation |
| Production | Plans et ordres de production, recettes/nomenclatures si pertinentes, consommations, étapes, rendements et pertes |
| Quality | Contrôles qualité, lots, critères, non-conformités, actions correctives et traçabilité |
| Equipment | Machines et équipements, affectations, maintenance, interventions et coûts |
| Logistics | Approvisionnement, mouvements logistiques, transport amont et expéditions hors flux Delivery existant |

### 3.3 Gestion administrative, humaine et documentaire

| Domaine cible | Responsabilités |
|---|---|
| HumanResources | Dossiers du personnel, contrats, fonctions, présence, congés, absences et sorties |
| Payroll | Préparation des rémunérations, avances, indemnités et bulletins ; intégration aux obligations légales à cadrer avant activation |
| Training | Formations, compétences, sessions, présences et attestations |
| DocumentManagement | Classement métier, dossiers, métadonnées, échéances, versions, archivage et accès ; Media reste propriétaire des fichiers binaires |
| TasksWorkflow | Tâches, demandes, validations, délégations, échéances et circuits d'approbation |
| Communication | Annonces internes, messages et communications ciblées ; réutiliser Notifications pour les alertes système |

### 3.4 Gestion commerciale et relationnel

| Domaine cible | Responsabilités |
|---|---|
| CRM | Prospects, clients, partenaires, contacts, interactions, réclamations et suivi commercial ; réutiliser Identity pour les comptes authentifiés |
| Marketing | Promotions, campagnes, coupons, fidélisation et mesure des campagnes |
| SalesExtensions | Devis, ventes comptoir et ventes hors marketplace, si le besoin terrain est confirmé ; ne pas dupliquer le checkout existant |
| Returns | Retours, refus, litiges, remboursements et avoirs ; définir les contrats avec Orders, Delivery et Finance avant développement |

### 3.5 Finances, comptabilité et pilotage

| Domaine cible | Responsabilités |
|---|---|
| Accounting | Plan comptable, journaux, pièces, écritures, grand livre, balances et clôtures |
| Budget | Budgets par période/projet/activité, engagements, suivi et écarts |
| TaxCompliance | Calendrier fiscal/social, déclarations, obligations et pièces justificatives, après validation réglementaire marocaine |
| TreasuryExtensions | Transferts internes, rapprochements caisse/banque, prévisions et confirmation des reversements marketplace dans Treasury existant |
| Statistics & Reporting | Indicateurs calculés, rapports périodiques, exports et tableaux de bord multi-domaines ; Statistics devient propriétaire des projections, Dashboard les présente |

### 3.6 Services de la plateforme SaaS MAHLINE

Ces domaines concernent l'opérateur MAHLINE et non la comptabilité propre d'une coopérative.

| Domaine cible | Responsabilités |
|---|---|
| Subscription | Plans SaaS, abonnements, périodes, renouvellements, essais, suspension et résiliation |
| SaaSBilling | Factures MAHLINE, paiements d'abonnement, avoirs et suivi des impayés ; séparé de Finance coopérative |
| Onboarding | Création guidée de coopérative, collecte de documents, paramétrage initial, import de données et formation |
| Support | Tickets, demandes d'assistance, SLA, base de connaissances et suivi de résolution |
| PlatformOperations | Santé des services, tâches planifiées, queues, sauvegardes, incidents techniques et supervision |
| Integrations | API, webhooks et connecteurs externes versionnés (banques, paiements, comptabilité, transporteurs et services autorisés) |
| FeatureManagement | Activation de modules par offre, coopérative et environnement, sans contourner les autorisations métier |

## 4. Domaines transversaux existants à renforcer

- **Identity & Authorization** : RBAC/permissions par action, portée coopérative, séparation des rôles plateforme et coopérative.
- **Audit** : auteur, motif, horodatage, corrélation, journal immuable des opérations sensibles.
- **Media** : stockage privé/public contrôlé, quotas, antivirus avant ouverture des dépôts externes.
- **Notifications** : événements métier, outbox, idempotence, préférences, email puis SMS/push selon consentement et coût.
- **Localization** : FR/AR/EN, RTL, fuseaux horaires, formats, devises et pays ; MAD par défaut au Maroc.
- **Settings** : paramètres globaux de plateforme distincts des paramètres de chaque coopérative.
- **Dashboard / Statistics / Reporting** : séparation entre calcul des indicateurs, présentation par rôle et génération de rapports.

## 5. Frontières métier à respecter

1. Finance reste propriétaire des factures et reçus du commerce marketplace. Treasury reste propriétaire des comptes et mouvements de caisse/banque de la coopérative. Accounting devient propriétaire des écritures comptables générales.
2. Un reversement marketplace n'est pas une recette de trésorerie tant que la coopérative n'a pas confirmé le montant réellement reçu sur son compte. L'import doit être idempotent et référencé par l'identifiant de reversement.
3. Inventory possède les quantités et mouvements physiques. Procurement possède les commandes fournisseurs ; Production exprime les besoins/consommations et appelle Inventory par contrat.
4. Products possède les fiches produits commerciales ; Production possède les ordres et données de fabrication ; Quality possède les contrôles.
5. Media possède les fichiers binaires et leur cycle technique. DocumentManagement possède leur classement et leur cycle documentaire.
6. Identity possède les comptes et authentifications. Membership possède le statut d'adhérent ; être membre ne donne pas automatiquement un compte utilisateur.
7. Notifications transporte les alertes ; le domaine métier source reste responsable de la règle et du contenu métier.
8. Dashboard ne modifie jamais les données métier. Statistics construit les agrégats et projections à partir de sources identifiées.
9. SaaSBilling facture l'utilisation de MAHLINE aux coopératives ; Finance/Treasury/Accounting gèrent les finances de la coopérative elle-même.
10. Toute donnée métier est isolée par cooperative_id côté serveur. Aucun identifiant envoyé par le navigateur ne suffit à déterminer le périmètre autorisé.

## 6. Parcours intégrés de bout en bout à construire

- **Adhésion → gouvernance** : demande d'adhésion → validation → registre Membership → droits de vote selon règles → assemblée → décision archivée.
- **Approvisionnement → stock** : demande interne → validation → commande fournisseur → réception → entrée Inventory → facture fournisseur → échéance Treasury/Accounting.
- **Production → qualité → stock** : ordre de production → réservation/consommation matières → fabrication → contrôle qualité → entrée des produits finis Inventory → disponibilité Catalog/Products.
- **Vente → livraison → finances** : Sales → Orders → Inventory → Delivery → Finance ; le reversement effectivement reçu est ensuite confirmé dans Treasury.
- **Dépense → comptabilité** : demande/validation → pièce DocumentManagement → dépense Treasury → écriture Accounting, sans double saisie.
- **Personnel → paie** : dossier RH → présence/absence → préparation Payroll → validation → paiement Treasury → comptabilisation Accounting.
- **Pilotage** : événements et écritures propriétaires → Statistics/Reporting → Dashboard selon rôle et périmètre.

## 7. Ordre recommandé de réalisation

| Phase | Domaines et résultat attendu | Priorité |
|---|---|---|
| 0 — Stabilisation du socle | Finir audit des 17 domaines, isolations, contrats, migrations MySQL, tests, sécurité, navigation et documentation | Immédiate |
| 1 — Identité coopérative | Membership, Governance, Organization, paramètres coopérative, dossiers administratifs | Très haute |
| 2 — Gestion des ressources | Procurement, DocumentManagement, TasksWorkflow, fournisseurs et réceptions raccordées à Inventory | Très haute |
| 3 — Cœur productif | Production, Quality, Equipment et traçabilité des lots | Haute |
| 4 — Gestion financière | Achever Treasury, concevoir Accounting, Budget et TaxCompliance ; valider les règles comptables marocaines avec un professionnel compétent | Très haute |
| 5 — Personnel et relationnel | HumanResources, Training, Payroll, CRM et réclamations | Haute |
| 6 — Pilotage | Statistics, Reporting et KPI transversaux fiables | Haute |
| 7 — Industrialisation SaaS | Subscription, SaaSBilling, Onboarding, Support, PlatformOperations, Integrations et FeatureManagement | Très haute avant généralisation commerciale |
| 8 — Extensions commerciales | Marketing, ventes comptoir, retours avancés, paiements en ligne et connecteurs | Selon demande client |

L'ordre de développement doit être confirmé par la découverte terrain auprès des coopératives pilotes. Chaque phase est découpée en lots testables ; ne pas ouvrir tous les domaines en parallèle.

## 8. Standard obligatoire pour chaque nouveau domaine

Avant tout code :
1. Définir les utilisateurs, cas d'usage, limites V1 et exclusions.
2. Définir le propriétaire des données et les invariants métier.
3. Cartographier les contrats entrants/sortants et les événements.
4. Définir les rôles, permissions et règles d'isolation multi-coopérative.
5. Définir migrations, modèles, services, actions, DTO, policies, routes et vues.
6. Prévoir FR/AR/EN, RTL, accessibilité, responsive et documents PDF si nécessaires.
7. Écrire tests unitaires, Feature, autorisation, isolation, concurrence, idempotence et MySQL.
8. Mettre à jour README du domaine, documentation centrale et matrice de navigation.
9. Développer sur `feature/Marketplace`, valider localement et ne jamais fusionner vers `main` sans accord explicite.

## 9. Décision de périmètre

Cette cartographie est la cible à long terme de MAHLINE. Elle n'autorise pas à déclarer les domaines futurs comme disponibles. Membership V1 est engagé comme registre simple ; les prochaines étapes sont la validation des accès superviseurs, la correction des coordonnées et l'export du registre, puis la spécification métier de Governance. La stabilisation de Treasury et les contrats inter-domaines restent prioritaires avant généralisation. Les domaines comptables, fiscaux et paie nécessitent une validation réglementaire marocaine avant mise en production.
