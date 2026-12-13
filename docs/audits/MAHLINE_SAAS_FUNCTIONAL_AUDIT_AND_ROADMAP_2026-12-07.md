# MAHLINE — Audit fonctionnel global et feuille de route SaaS coopératives marocaines

- **Date de référence :** 7 décembre 2026
- **Dépôt :** `areda10/mahline_v1`
- **Branche auditée :** `feature/Marketplace`
- **HEAD du snapshot de code audité :** `3423b7dc0e82e7716cf066309838a0da2b79825a` (commits suivants documentaires uniquement)
- **Périmètre :** inventaire Git complet, documentation fonctionnelle et d'architecture, domaines applicatifs, rôles, vues, tests et parcours métier.
- **Nature de la passe :** audit statique à distance du dépôt GitHub. Aucun accès à Laragon, à la base MySQL locale, au navigateur local ou à l'exécution PHPUnit/Pint n'est disponible dans cette passe.
- **Règle :** aucune fusion ni écriture sur `main`.

> Ce rapport est la nouvelle synthèse fonctionnelle de référence. Il ne transforme pas une spécification ou un test présent dans le dépôt en preuve de fonctionnement. « Présent dans le code » signifie qu'une implémentation identifiable existe ; « à valider » signifie que son exécution, son écran ou son intégration doit encore être vérifié localement.

---

## 1. Résumé exécutif

MAHLINE dispose déjà d'un socle conséquent de plateforme coopérative et de marketplace : gestion des identités et périmètres, coopératives, produits/catalogue, panier et checkout, commandes ventilées par coopérative, stock, livraison COD, facturation, notifications, médias et audit.

**Conclusion : MAHLINE n'est plus un simple prototype de catalogue.** Le dépôt contient un parcours transactionnel vertical significatif. En revanche, il ne faut pas encore présenter MAHLINE comme un ERP coopératif marocain complet et prêt à généraliser : la gestion de la vie coopérative, la comptabilité complète, les flux financiers de marketplace, les statistiques, l'abonnement SaaS, l'onboarding industriel, le support et l'exploitation multi-tenant doivent être complétés ou certifiés.

### Inventaire du dépôt à HEAD

| Élément | Quantité observée |
|---|---:|
| Fichiers suivis dans l'arbre Git | 1 641 |
| Fichiers sous `app/` | 734 |
| Fichiers sous `tests/` | 381 |
| Fichiers de tests PHP | 234 |
| Vues Blade | 122 |
| Documents Markdown au relevé courant | 170 |
| Domaines sous `app/Domains/` | 16 |

Domaines présents : Audit, Catalog, Categories, Cooperatives, Dashboard, Delivery, Finance, Identity, Inventory, Localization, Media, Notifications, Orders, Products, Sales et Statistics.

Cet inventaire confirme l'étendue du code, mais ne signifie pas que les 1 641 fichiers ont tous fait l'objet d'une revue ligne par ligne. La présente passe recense l'arbre entier et croise les composants métier et les audits existants ; une revue ligne par ligne des fichiers applicatifs doit être menée par lots, avec exécution locale et preuve de recette.

### Niveau de maturité global

| Capacité | Évaluation |
|---|---|
| Identité, rôles et autorisations | Présente, riche, validation exhaustive encore nécessaire |
| Gestion coopérative de base | Présente, gouvernance et membres à approfondir |
| Produits, variantes et catalogue | Présents |
| Marketplace, panier et checkout | Présents, parcours end-to-end à certifier |
| Commandes multi-coopératives | Présentes |
| Stock et inventaire | Socle présent, refonte unité physique en cours de stabilisation |
| Livraison et transporteur | Workflow COD V1 présent, opérations avancées absentes |
| Factures et reçus COD | Socle présent, finance marketplace incomplète |
| Notifications et audit | Socle présent, couverture globale à certifier |
| Statistiques et pilotage | Domaine créé, implémentation analytique non démarrée |
| Comptabilité coopérative complète | À développer |
| Gouvernance coopérative / adhérents | À développer |
| Abonnements et facturation SaaS | À développer |
| Exploitation SaaS, support, sauvegardes et SLA | À industrialiser et certifier |

---

## 2. Fonctionnalités par rôle

Les autorisations serveur, Policies, Gates, middleware et services métier restent la source de vérité. Un bouton masqué ou visible ne constitue jamais à lui seul une autorisation.

### 2.1 Visiteur public

**Présent ou raccordé**
- Accueil public, pages institutionnelles, présentation/pricing.
- Boutique publique, liste de produits, fiches produits, catégories et médias publiés.
- Routage public localisé FR/AR/EN sur les parcours principaux ; RTL arabe.
- Formulaire de contact et pages d'accès client.
- Racine redirigée vers la langue française.

**À compléter / valider**
- Référencement SEO complet : canonical, hreflang, Open Graph, données structurées, sitemap dynamique, slugs et pages publiques coopératives.
- Contrôle anti-spam, rate limiting, délivrabilité et traitement opérationnel des demandes de contact.
- Vérification réelle de toutes les traductions, contenus, emails et messages de validation dans les trois langues.
- Pages publiques riches des coopératives, recherche et filtres avancés si confirmés par le produit.

### 2.2 `customer` — Client marketplace

**Présent ou raccordé**
- Inscription, connexion, vérification email, récupération/réinitialisation du mot de passe.
- Profil client, photo privée et carnet d'adresses.
- Consultation boutique et fiches produits ; sélection de variantes.
- Ajout au panier, panier persistant, commande directe et checkout du panier.
- Commande globale multi-coopératives, adresse snapshot et frais de livraison par segment coopératif.
- Historique, détails, sous-commandes, suivi et annulation dans les cas autorisés.
- Consultation/téléchargement des factures PDF et consultation des reçus COD.
- Centre de notifications et cloche.

**Limites connues**
- Paiement en ligne et moyens de paiement : non livrés V1.
- PDF des reçus COD : non livré.
- Préférences de notifications et révocation individuelle des sessions client : reportées.
- Retours, remboursements et litiges : workflow V2.
- Proposition de réduction/remplacement de quantité et acceptation/refus client : non livrés selon le registre V1.
- Recette complète multi-coopératives, arrondis, sécurité et responsive à exécuter.

### 2.3 `user` — Collaborateur de coopérative

**Présent ou raccordé**
- Dashboard personnel.
- Accès aux commandes confirmées à préparer dans son périmètre autorisé.
- Démarrage de préparation et passage à prête à l'expédition selon permissions.
- Espace stock et consultation des informations autorisées.
- Signalement de sécurité inventaire lorsque la permission existe.
- Profil personnel : photo, prénom, nom, téléphone, adresse.
- Mot de passe, sessions/appareils, notifications et déconnexion.

**Interdictions métier à préserver**
- Ne confirme/refuse pas une commande à la place du gestionnaire.
- Ne devient pas gestionnaire de stock par défaut ; les opérations de gestion restent conditionnées aux permissions.
- N'accède pas à la finance, à la gestion des utilisateurs ni au parcours d'achat client.

**À compléter**
- Matrice précise des responsabilités par poste (préparateur, magasinier, comptable, commercial) plutôt qu'un rôle unique trop large.
- Historique d'activité personnel et tâches assignées si retenus.
- Formation intégrée / aide contextuelle pour les collaborateurs non techniques.

### 2.4 `cooperative_admin` — Administrateur de coopérative

**Présent ou raccordé**
- Dashboard de sa coopérative.
- Fiche coopérative et paramètres existants.
- Catalogues, catégories locales, produits, variantes, photos et publication selon autorisations.
- Commandes reçues, confirmation/refus avec motif, préparation et suivi du cycle.
- Inventaire : initialisation, réception, ajustement, mouvements, inventaire physique, quarantaine, seuils/alertes, rapports et signalements selon permissions.
- Factures et éléments Finance autorisés pour sa coopérative.
- Profil personnel, photo, coordonnées, adresse, sécurité, sessions et notifications.
- Isolation des données de sa coopérative.

**Interdictions à préserver**
- Ne peut ni créer ni inviter d'autres utilisateurs selon la décision métier actuelle.
- Ne consulte pas l'annuaire ni les fiches personnelles des autres utilisateurs.
- Ne voit pas les autres coopératives.
- Ne modifie pas arbitrairement les statuts de commande ou les écritures financières.

**À développer pour une vraie gestion de coopérative**
- Registre des adhérents, membres actifs/sortants, parts sociales, droits et historique d'adhésion.
- Organes de gouvernance, mandats, assemblées générales, convocations, quorum, votes, procès-verbaux et décisions.
- Registre des activités, ateliers, sites, équipes et responsables.
- Gestion des apports des membres, collecte, production, achats, fournisseurs et contrats.
- Comptabilité, trésorerie, caisse, banque, rapprochements, budget et états financiers.
- Dossiers administratifs, échéances et archivage des documents de la coopérative.

### 2.5 `super_admin` — Superviseur multi-coopératives affectées

**Présent ou raccordé**
- Dashboard limité aux coopératives affectées.
- Consultation/gestion des coopératives dans ce périmètre.
- Gestion des utilisateurs dans son périmètre et capacité de création/invitation limitée aux rôles autorisés par les décisions actuelles.
- Supervision des commandes ; intervention de substitution après le délai métier H+12 avec motif.
- Inventaire, catalogue contextuel, factures si permission, sécurité et notifications.
- Affectations et contrôles de périmètre.

**Interdictions à préserver**
- Aucun accès global Root.
- Aucun accès aux coopératives non affectées.
- Aucun parcours client.
- Les décisions sensibles doivent être motivées, historisées et passer par les services propriétaires.

**À développer**
- Vues de suivi multi-coopératives, alertes de retard, qualité de service et rapports consolidés limités aux affectations.
- Gestion des plans d'accompagnement et des tâches de suivi des coopératives si ce rôle représente un conseiller/animateur.

### 2.6 `super_admin_root` — Administration plateforme

**Présent ou raccordé**
- Dashboard global.
- Gestion globale des coopératives et des utilisateurs, rôles et affectations.
- Gestion des catégories globales, catalogues, produits/variantes selon périmètre.
- Commandes, interventions Root encadrées, inventaire et suivi global des missions Delivery.
- Configuration du transporteur global V1.
- Factures, reçus COD, sécurité, notifications et adresse personnelle.
- Actions Root de décision avec motif, annulation ciblée d'une sous-commande éligible et intervention exceptionnelle de livraison selon règles.

**Limites connues**
- Profil personnel Root complet (photo, prénom, nom, téléphone) non recensé dans l'audit d'écrans.
- Pas de véritable interface de recherche/filtrage du journal Audit identifiée ; activité récente simplifiée seulement.
- Pas de console complète d'abonnement, facturation SaaS, support, SLA, incidents clients et exploitation.
- Pas de changement arbitraire de statut : les transitions restent contrôlées.

**À développer**
- Console SaaS : organisations, plans, essais, abonnements, factures SaaS, renouvellements, impayés, suspension/réactivation et quotas.
- Console support : tickets, demandes, incidents, SLA, notes internes, pièces jointes et historique.
- Gestion des paramètres globaux, feature flags, annonces, maintenance et statut des services.
- Audit consultable, exportable et filtrable par acteur, coopérative, action, date et ressource.
- Supervision opérationnelle : jobs, queues, emails, sauvegardes, stockage, erreurs, santé et alertes.

### 2.7 `delivery_carrier` — Transporteur

**Présent ou raccordé**
- Compte transporteur dédié.
- Liste de missions assignées, filtres et détails.
- Prise en charge / picking.
- Livraison et saisie du montant COD.
- Contrôle du montant exact attendu, événements historisés, notifications et changement de mot de passe.
- Accès limité aux missions du transporteur connecté.

**Limites connues**
- Profil transporteur complet et photo non recensés.
- Pas de tableau de bord personnel ni d'historique avancé.
- Preuves photographiques, retours, litiges, incidents avancés et intégrations API transporteurs non livrés.
- V1 actuelle : société de livraison globale unique ; multi-transporteurs et sélection avancée non livrés.

**À développer**
- Preuve de remise (signature, photo, géolocalisation selon consentement et cadre légal), échec de livraison, motif, nouvelle tentative.
- Retours, refus client, colis endommagés, litiges et rapprochement des encaissements.
- Portail transporteur multi-agences, utilisateurs et zones si le modèle multi-transporteurs est adopté.

---

## 3. Audit des domaines applicatifs

### Légende
- **Présent** : code métier identifiable dans le dépôt.
- **Partiel / à valider** : code existant mais couverture ou intégration incomplète.
- **À développer** : besoin produit sans implémentation opérationnelle identifiée.

| Domaine | Fichiers observés (familles principales) | État fonctionnel | Compléments prioritaires |
|---|---|---|---|
| Identity | Authentication, Authorization, Customer, Password, UserManagement, Users, SuperAdminRoot | Présent, étendu | Audit exhaustif des permissions et sessions ; MFA/SSO éventuels ; onboarding robuste |
| Cooperatives | Models, Policies, Services, status, settings, publication | Présent | Membres, parts sociales, gouvernance, AG, PV, registres |
| Catalog | Catalog, CatalogProduct, CatalogPdfService | Présent | Recherche avancée, export, visibilité et SEO complet |
| Categories | Category, Policy, Service, Controllers | Présent | Outils de classification et statistiques catalogue |
| Products | Product, Variant, services, unités, prix, médias | Présent | Lots/traçabilité produit, production, nomenclatures, qualité |
| Localization | Address, Country, régions Maroc, snapshots et contrats | Présent | Compléter référentiels locaux et validation adresse |
| Media | Upload, validation, image processing, médias privés/publics, incidents, nettoyage | Présent / partiel | Antivirus, stockage objet, quotas, archivage et restauration |
| Sales | Cart, lignes, fusion, checkout, snapshots et devis | Présent / à valider | Promotions, coupons, devis, limites commerciales, paiement en ligne V2 |
| Orders | Commandes parent, sous-commandes, décisions, historique, propositions | Présent / partiel | Réduction/remplacement accepté par client, retours et litiges |
| Inventory | Stock physique en pièces, disponibilité centralisée, mouvements, réservations, comptage, quarantaine, alertes, rapports, sécurité | Présent V1 / à valider en environnement MySQL | Migration vierge/rollback, concurrence et QA ; multi-entrepôts, lots/traçabilité en V2 |
| Delivery | Transporteurs, missions, picking, événements, COD | Présent V1 / partiel | Multi-transporteurs, preuves, retours, incidents, API |
| Finance | Factures, lignes, reçus COD, PDF facture, email | Présent V1 / partiel | Ledger, contrats, commissions, transferts, reversements, remboursements, rapprochements, fiscalité |
| Notifications | Centre, cloche, lecture par compte, événements métier | Présent / à valider | Matrice de couverture, préférences, canaux, suivi d'envoi et relances |
| Audit | Journal append-only, services d'écriture, événements | Présent / partiel | UI de consultation, exports, rétention et contrôle d'intégrité périodique |
| Dashboard | Root, back-office, user, customer | Présent | Indicateurs consolidés fiables et tableaux spécialisés |
| Statistics | README et spécification ; aucun modèle analytique, migration, endpoint ou tableau dédié | Domaine créé, non implémenté | Définir KPI, projections, rapports, filtres et droits |
| SaaS Billing | Pas de domaine autonome repéré | À développer | Plans, abonnements, facturation SaaS, paiement, recouvrement, quotas |

### 3.1 Identité et sécurité

Les familles de fichiers observées comprennent notamment :
- `app/Domains/Identity/Authentication` : authentification, sessions, appareils connus, tokens, historique et sécurité.
- `app/Domains/Identity/Authorization` : rôles, permissions, politiques et affectations de super_admin.
- `app/Domains/Identity/Customer` : inscription, profil et vérification du client.
- `app/Domains/Identity/UserManagement` : création, invitations et gestion des comptes.
- `app/Domains/Identity/SuperAdminRoot` : contrôleurs Root.

**Audit :** architecture de sécurité riche. Priorité à la recette de chaque combinaison rôle/route/ressource, aux sessions, aux changements d'affectation et à l'isolation multi-coopératives.

### 3.2 Marketplace et commandes

Fichiers/domaines concernés :
- `app/Domains/Products`, `Catalog`, `Categories` : offre commerciale.
- `app/Domains/Sales` : panier, lignes, checkout et orchestration.
- `app/Domains/Orders` : commandes, sous-commandes, transitions, historiques et décisions.
- `app/Domains/Delivery` : missions et suivi.
- `app/Domains/Finance` : documents et encaissements.

**Parcours V1 observé :** boutique → panier/commande directe → checkout → commande parent et sous-commandes par coopérative → décision coopérative → réservation Inventory → préparation → mission Delivery → livraison/COD → facture et reçu.

**Point de vigilance :** les documents historiques ne sont pas tous synchronisés. Les règles commerciales de quantité, unité et stock ont évolué ; la règle la plus récente de stock physique en pièces doit prévaloir sur les anciens paragraphes qui parlent de stock en kg/g/l/ml.

### 3.3 Inventaire — décision métier à faire respecter partout

La règle confirmée la plus récente :
- Le stock est compté en pièces physiques ; unité canonique Inventory = `u`.
- Un produit « huile d'argan 500 ml » avec stock 200 signifie 200 flacons, pas 200 ml.
- Le conditionnement (kg, g, L, ml, u) et sa valeur de référence décrivent le contenu d'une pièce.
- Les quantités de stock, panier, commande, réservation, quarantaine et comptage représentent des nombres entiers de pièces.
- Aucun calcul de stock ne doit multiplier ou diviser par la valeur de référence.
- Les snapshots commerciaux gardent l'unité et la référence du conditionnement acheté.

**État au HEAD :** le dépôt contient une migration de normalisation des codes Inventory vers `u` et les services de stock ont été récemment modifiés. Les tests ciblés du domaine Inventory ont été déclarés verts par le développeur dans l'échange du 7 décembre ; cela ne certifie ni la suite complète, ni la migration MySQL historique, ni les autres domaines. Il faut terminer la vérification du flux complet et de la cohérence Products → Sales → Orders → Inventory → facture.

**Attention documentaire :** certains documents V1 anciens déclarent encore que les quantités ou références doivent être entières pour toutes les unités, ou utilisent l'unité commerciale comme unité de stock. Ils doivent être corrigés pour distinguer clairement :
1. quantité physique en pièces : entier ;
2. unité commerciale de contenu : kg/g/L/ml/u ;
3. valeur de référence du conditionnement : entier strictement positif pour toutes les unités V1 (kg, g, L, ml, u), conformément au service ProductReferenceValue::normalize().

### 3.4 Finance

**Présent**
- Factures par sous-commande coopérative.
- Numérotation annuelle par coopérative.
- Lignes et snapshots immuables.
- PDF des factures et email avec pièce jointe mis en file.
- Reçus COD partiels et finaux.

**Manquant / à arbitrer**
- PDF des reçus COD et archivage privé Media.
- Contrats versionnés de commissions et de transport.
- Écritures comptables/ledger, transferts transporteur vers MAHLINE, reversements coopératives.
- Rapprochements bancaires et COD, écarts, frais, rejets et litiges.
- Remboursements et avoirs.
- Suivi SMTP, rebonds et renvoi d'emails.
- Règles fiscales HT/TTC, TVA, arrondis, numérotation et conservation à valider avec un expert-comptable marocain.

**Distinction impérative :** Finance marketplace (argent des commandes, transporteurs, commissions et reversements) n'est pas la facturation SaaS des abonnements MAHLINE.

### 3.5 Statistics

Le README de `app/Domains/Statistics` indique explicitement que le domaine est créé mais que l'implémentation n'a pas démarré : pas de tableau analytique, modèle, migration ou endpoint. Il ne faut donc pas présenter les quelques indicateurs de dashboards comme un module de statistiques terminé.

---

## 4. Fonctionnalités métier indispensables à développer pour un SaaS coopératif marocain

Le but n'est pas de développer toutes les fonctions d'un ERP généraliste. Il faut couvrir les opérations réelles d'une coopérative marocaine, avec un parcours simple et des modules activables selon son activité.

### P0 — Conditions d'un premier SaaS commercialisable

1. **Onboarding coopérative**
   - Création guidée, identité légale, ICE/IF/RC si applicable, adresse, secteur, activité, contacts et documents.
   - Vérification des pièces et validation de publication.
   - Paramétrage initial, import Excel/CSV, formation et checklist de démarrage.
   - Gestion des plans, essai, abonnement, paiement et suspension.

2. **Gestion des membres**
   - Registre des adhérents, informations, date d'adhésion, statut, sortie et historique.
   - Parts sociales, apports, mouvements, soldes et justificatifs.
   - Cotisations et contributions si applicables.
   - Liste des membres et exports contrôlés.

3. **Gestion administrative et gouvernance**
   - Conseil d'administration / organes élus, fonctions, mandats et dates.
   - Assemblées générales : convocation, ordre du jour, présence, quorum, votes, procès-verbal et résolutions.
   - Registre des décisions, délégations, renouvellements de mandat et échéances.
   - Modèles de documents et archivage.

4. **Gestion commerciale et opérations**
   - Clients, prospects, commandes, ventes directes hors marketplace, devis et bons.
   - Achats, fournisseurs, commandes fournisseurs et réceptions.
   - Production/collecte : matières, lots, quantités produites, pertes, conditionnement et traçabilité selon filière.
   - Catalogue, prix, variantes, promotions et canaux de vente.
   - Retours, réclamations et service après-vente.

5. **Stock et traçabilité**
   - Stabiliser le stock en pièces et les conditionnements.
   - Lots, dates de production/expiration, numéros de lot, origine et traçabilité lorsque nécessaires.
   - Entrepôts/emplacements et transferts inter-sites.
   - Inventaires tournants, seuils, alertes et historique.
   - Traçabilité des produits alimentaires/artisanaux adaptée au secteur.

6. **Finance coopérative**
   - Caisse, banque, dépenses, recettes, pièces justificatives et rapprochement.
   - Comptabilité adaptée au plan comptable applicable aux coopératives, journaux, grand livre, balance et clôture.
   - Suivi des créances/dettes, fournisseurs, clients et échéances.
   - Budget prévisionnel, réalisé et trésorerie.
   - États et exports destinés à l'expert-comptable.

7. **Documents et conformité**
   - Dossiers coopérative et membres, documents expirants, rappels d'échéance.
   - Génération PDF et modèles FR/AR.
   - Historique des modifications, validation et accès par rôle.
   - Conservation, export et suppression contrôlée selon obligations applicables.

### P1 — Différenciation et valeur opérationnelle

- Gestion des campagnes agricoles, collecte auprès des membres et prix par campagne.
- Production, ordres de fabrication, recettes/nomenclatures, consommation matières, rendement et pertes.
- Contrôle qualité, lots non conformes, quarantaine, certificats et pièces jointes.
- Gestion des équipements, maintenance, carburant et immobilisations.
- RH légère : collaborateurs, contrats, absences, planning et tâches (sans remplacer un SIRH complet).
- Gestion de projets/subventions : budget, dépenses, livrables, justificatifs et reporting.
- Tableaux de bord par rôle : ventes, marge, trésorerie, stock, production, commandes, membres.
- Portail adhérent : situation personnelle, parts, cotisations, documents, convocations et notifications.
- Application mobile/PWA adaptée aux zones à faible connectivité, saisie différée et synchronisation contrôlée.
- Exports normalisés Excel/PDF et API partenaires.

### P2 — Écosystème et montée en échelle

- Paiement en ligne et moyens de paiement marocains, après cadrage contractuel et conformité.
- Multi-transporteurs, comparateur de tarifs, API de suivi et rapprochement automatisé.
- Marketplace enrichie : promotions, coupons, commandes B2B, ventes en gros, demandes de devis.
- Connecteurs comptables, bancaires, e-commerce et logistiques.
- Analyse avancée, prévisions, alertes intelligentes et benchmarks anonymisés.
- Multi-devises / internationalisation au-delà du périmètre Maroc.
- Gestion multi-entités pour unions/fédérations ou groupements de coopératives.

---

## 5. Feuille de route recommandée

La feuille de route est organisée par lots livrables. Les durées sont des estimations de planification à recalibrer selon la taille de l'équipe et les résultats des tests.

### Phase 0 — Stabilisation technique et vérité fonctionnelle (2 à 4 semaines)

**Objectif :** rendre fiable ce qui existe avant d'ajouter de nouveaux modules.

- Figer le HEAD et la branche de travail ; aucune fusion main.
- Terminer l'audit détaillé des routes, Policies, contrôleurs, services, modèles, migrations, vues et tests par domaine.
- La première passe de correction portait sur 150 documents Markdown ; l'arbre courant en compte 169. Le scan de cohérence et les rapports de domaines sont centralisés dans docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md.
- La normalisation vers l'unité canonique `u` et le précontrôle ont été exécutés selon le retour utilisateur ; restent la validation MySQL vierge/rollback et la vérification des 32 colonnes de quantité.
- Rejouer MySQL migrations, tests de concurrence, idempotence et isolation multi-coopératives.
- Exécuter la suite complète PHPUnit, Pint, route:list, view:cache et tests navigateur.
- Mettre en place une matrice de recette par rôle et un registre des défauts P0/P1/P2.

**Critère de sortie :** aucun défaut P0 ouvert sur identité, accès, commande, réservation, livraison, facture et données inter-coopératives ; tests complets exécutés et résultats enregistrés.

### Phase 1 — Livraison V1 marketplace et exploitation pilote (4 à 6 semaines)

- Terminer les parcours client, coopérative, collaborateur, superviseur, Root et transporteur.
- Compléter notifications critiques, emails, reçus PDF, journal d'audit consultable et exports.
- Stabiliser le stock physique en pièces, réception/ajustement/comptage/quarantaine et rapports.
- Définir les procédures d'exploitation : sauvegarde externe, restauration testée, monitoring, logs, alertes, mises à jour et rollback.
- Déployer un environnement staging puis production, domaine, TLS, SMTP, stockage privé et sauvegardes.
- Lancer un pilote contrôlé avec un petit groupe de coopératives de secteurs différents.

**Critère de sortie :** une commande réelle de bout en bout, du catalogue à la livraison/COD et à la facture, peut être opérée et supportée sans intervention SQL manuelle.

### Phase 2 — ERP coopératif de base (6 à 10 semaines)

- Registre des membres et parts sociales.
- Gouvernance, assemblées générales, convocations, PV et décisions.
- Gestion fournisseurs, achats, dépenses et justificatifs.
- Caisse, banque et trésorerie.
- Gestion documentaire et échéances.
- Tableaux de bord opérationnels initiaux.

**Critère de sortie :** une coopérative pilote peut gérer ses membres, documents, ventes, achats et trésorerie quotidienne dans MAHLINE.

### Phase 3 — Comptabilité et gestion sectorielle (8 à 12 semaines)

- Comptabilité adaptée au référentiel applicable aux coopératives marocaines.
- Journaux, grand livre, balance, clôture et exports expert-comptable.
- Budget, créances, dettes, immobilisations et rapprochements.
- Lots, production, collecte, transformation et contrôle qualité selon secteur.
- Paramétrage par type de coopérative (agricole, artisanale, services, etc.).

**Critère de sortie :** un professionnel comptable valide les états et exports sur des cas réels, et les responsables coopératifs valident les workflows sectoriels.

### Phase 4 — SaaS commercial et multi-tenant industrialisé (4 à 8 semaines)

- Plans START / PRO / BUSINESS, fonctionnalités et quotas associés.
- Abonnement, essai, renouvellement, facture SaaS, paiement, impayé, relance, suspension et réactivation.
- Provisioning guidé, import de données, formation, centre d'aide et support.
- Isolation stricte des données, sauvegardes par politique, journalisation, quotas et mesure d'usage.
- Conditions de service, confidentialité, gestion des consentements et processus de demande de données.
- Supervision technique, SLO/SLA, gestion d'incident et plan de reprise.

**Critère de sortie :** une nouvelle coopérative peut s'inscrire, être vérifiée, activer un abonnement, être configurée, formée, facturée et supportée sans intervention du développeur.

### Phase 5 — Croissance et écosystème (continu)

- PWA/mobile, mode réseau faible et synchronisation.
- API partenaires et intégrations comptables/logistiques.
- Multi-transporteurs et paiements en ligne.
- Marketplace B2B, ventes en gros et demandes de devis.
- Analytics avancés, prévisions et indicateurs anonymisés.
- Déploiement commercial régional, partenariats d'accompagnement et réseau de formation.

---

## 6. Matrice de priorité

| Priorité | Sujet | Pourquoi |
|---|---|---|
| P0 | Sécurité, isolation et fiabilité du parcours existant | Risque de fuite de données et de perte financière |
| P0 | Stock en pièces, commandes, livraison, factures | Cœur opérationnel du produit |
| P0 | Onboarding, support, sauvegarde et restauration | Condition d'un service SaaS exploitable |
| P0 | Membres et gouvernance coopérative | Différence fondamentale entre marketplace et logiciel de coopérative |
| P0 | Comptabilité et trésorerie de base | Besoin central de gestion des coopératives |
| P1 | Achats, fournisseurs, production et traçabilité | Couvre les opérations réelles des coopératives |
| P1 | Statistiques et reporting | Pilotage des responsables et accompagnateurs |
| P1 | Abonnement SaaS et facturation récurrente | Modèle économique de MAHLINE |
| P2 | Paiement en ligne, multi-transporteurs et API | Automatisation et croissance |
| P2 | IA, prévisions et benchmarks | Valeur ajoutée après fiabilisation des données |

---

## 7. Exigences transversales de qualité SaaS

### Sécurité et multi-tenant
- Chaque requête métier doit être limitée à la coopérative autorisée.
- Tests négatifs systématiques entre deux coopératives et entre tous les rôles.
- MFA pour comptes privilégiés à étudier ; politique de mots de passe, sessions, révocation et alertes.
- Protection contre l'énumération, rate limiting, journalisation et gestion des secrets.
- Tests de restauration, sauvegardes chiffrées et accès minimum aux données.

### Exploitabilité
- Environnements local, test, staging et production séparés.
- Déploiement versionné, migrations contrôlées, rollback documenté.
- Queue worker, scheduler, supervision, logs corrélés, alertes et suivi des emails.
- Sauvegardes automatiques hors serveur et exercices réguliers de restauration.
- Procédures d'incident et communication client.

### Expérience coopérative marocaine
- Français et arabe, RTL complet, anglais secondaire.
- MAD, formats de dates et documents adaptés.
- Terminologie simple et aide guidée pour utilisateurs peu familiers du numérique.
- Exports Excel/PDF, impression et fonctionnement correct sur téléphone.
- Parcours sectoriels configurables sans créer une application différente pour chaque secteur.

### Gouvernance produit
- Ne pas coder une règle légale, fiscale ou comptable sur une supposition.
- Faire valider les exigences de comptabilité coopérative, fiscalité, conservation documentaire et protection des données par des professionnels marocains compétents.
- Distinguer les fonctions réglementaires, les fonctions de gestion interne et les fonctions commerciales.
- Chaque fonctionnalité doit avoir propriétaire de domaine, critères d'acceptation, Policy, tests, vue, traduction et documentation.

---

## 8. Protocole d'audit fichier par fichier — lots à clôturer

L'arbre complet a été inventorié. La revue détaillée doit se faire dans cet ordre, en consignant pour chaque fichier : rôle, responsabilité, dépendances, routes, Policy, validation, effets métier, vue, tests et statut.

1. **Socle / configuration** : `composer.json`, `bootstrap/`, `config/`, `routes/`, providers, Core, middleware et conventions.
2. **Identity / Authorization** : tous les contrôleurs, requests, services, modèles, policies, notifications, vues et tests ; matrice rôle × action × ressource.
3. **Cooperatives / Localization** : cycle de vie, adresses, statuts, paramètres, isolation et restaurations.
4. **Products / Catalog / Categories / Media** : CRUD, variantes, unité de contenu, médias, publication, SEO et parcours public.
5. **Sales / Orders** : panier invité/authentifié, checkout, snapshots, transitions, annulation, concurrence et notifications.
6. **Inventory** : initialisation, réception, ajustement, mouvements, réservation, consommation, libération, quarantaine, comptage, alertes, rapports et migration.
7. **Delivery / Finance** : missions, COD, factures, reçus, emails, montants, idempotence et accès documents.
8. **Notifications / Audit / Statistics** : couverture événementielle, consultation, intégrité, projections et rapports.
9. **Toutes les 122 vues Blade** : navigation, liens, formulaires, états vides, erreurs, permissions, responsive, RTL et accessibilité.
10. **Tous les tests PHP** : couverture, exécution réelle, tests manquants, tests instables et base MySQL dédiée.
11. **Documentation** : synchroniser les 150 Markdown ; archiver les historiques obsolètes et désigner un document de référence par domaine.

### Format de preuve exigé pour chaque fonctionnalité
- Fichier(s) et symbole(s) exact(s).
- Route et nom de route.
- Rôle autorisé / refusé.
- Règle métier et propriétaire du domaine.
- Test couvrant le scénario.
- Résultat réel d'exécution (commande, date, commit).
- État : développé, partiel, absent, bloqué ou validé en recette.

---

## 9. Décisions et actions immédiates

1. Utiliser ce rapport comme synthèse produit, mais conserver les spécifications techniques de chaque domaine comme source détaillée.
2. Ne pas démarrer immédiatement la comptabilité avancée : commencer par stabiliser la V1 transactionnelle et réaliser des ateliers avec des coopératives pilotes.
3. Développer ensuite les modules qui différencient MAHLINE d'une marketplace : membres, parts sociales, gouvernance, achats, trésorerie, comptabilité et production.
4. Créer le domaine SaaS Billing séparé de Finance marketplace.
5. Ne déclarer Statistics terminé qu'après implémentation réelle de ses projections et rapports.
6. Mettre à jour les documents historiques contradictoires, surtout sur l'unité de stock et la précision des valeurs de référence.
7. Garder tous les travaux sur `feature/Marketplace` ; aucune fusion vers `main`.

**Objectif produit final :** MAHLINE doit permettre à une coopérative marocaine de gérer son organisation, ses membres, ses produits, ses opérations, ses ventes, son stock, sa trésorerie, sa comptabilité, ses documents et son pilotage, tout en pouvant vendre sur la marketplace et travailler avec ses partenaires depuis une plateforme sécurisée et simple à utiliser.


## Addendum — validation locale et synchronisation documentaire — 7 décembre 2026

Depuis la photographie statique décrite dans l'en-tête, l'utilisateur confirme que la suite complète `php artisan test` est verte sur son environnement Laragon. Les suites ciblées Inventory, Orders, Sales, Dashboard et profil Identity sont également rapportées vertes. Cette preuve est une déclaration d'exécution locale de l'utilisateur, pas une exécution distante par l'auteur de cet audit. Elle ne certifie ni la recette visuelle multi-rôles, ni Pint, ni le déploiement, ni une base MySQL vierge.

Les documents de domaine ont été synchronisés sur la branche active : registre V1, cycle Sales/Orders/Inventory/Delivery, règles de valeur de référence Product, état Finance et état Statistics. Les limites majeures du produit restent inchangées : comptabilité coopérative complète, gouvernance/membres, abonnement SaaS, reversements et rapprochements industrialisés, analytique Statistics, support et exploitation SaaS ne doivent pas être présentés comme livrés sur la seule base de la suite verte.

## Addendum rectificatif — précision des valeurs de référence — 7 décembre 2026

La valeur de référence du conditionnement est un entier strictement positif pour toutes les unités V1 (kg, g, L, ml, u). Les décimales sont interdites y compris pour g et ml. Le service Products ProductReferenceValue::normalize() valide strictement un entier et rejette les fractions ; la représentation SQL décimale historique ne change pas cette règle métier. La quantité de stock, panier et commande reste un nombre entier de pièces.

## Rectification — valeur de référence Products — 7 décembre 2026

Toutes les valeurs de référence sont des entiers strictement positifs pour kg, g, L, ml et u. Les décimales sont rejetées pour g et ml. Cette règle est confirmée par ProductReferenceValue::normalize() ; la représentation SQL DECIMAL est historique et ne change pas la validation métier.


## Synchronisation Dashboard / Statistics — 7 décembre 2026

Les tableaux de bord actuels sont des vues de synthèse par rôle, calculées dans les contrôleurs Dashboard et Identity. Le domaine Statistics reste sans code métier PHP ; il n'existe pas encore de moteur KPI, projection, agrégation analytique, export statistique ni historique de périodes. Référence : docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md et app/Domains/Statistics/README.md.


## Addendum de synchronisation du dépôt — 7 décembre 2026

Le snapshot de code audité après le lot Inventory/Products est 89666ac669a319c7d5026981f436bc1917438c02. Les commits suivants ont consolidé la documentation uniquement. L'arbre Git courant compte 1 677 entrées et 170 fichiers Markdown (contre 150 dans le relevé initial du rapport). Les audits d'implémentation par domaine sont indexés dans docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md. Les correctifs postérieurs à la suite complète rapportée verte couvrent Products (verrou unit_id), Inventory (disponibilité entière centralisée dans InventoryStock::availablePieces et tableaux Root/back-office), Media (visibilité publique alignée storefront) et Identity (profil super_admin et reset Root sécurisé). Les tests ciblés de ces changements et Pint restent à exécuter localement.


## Index des audits d'implémentation par domaine — 7 décembre 2026

La cartographie courante des dépendances est docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md ; la synthèse des 16 domaines est docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md. Les rapports détaillés sont dans docs/domains/<domaine>/ ou docs/domains/marketplace/ selon le domaine. Les nouveaux correctifs Products, Media et Identity sont postérieurs au résultat de tests complet rapporté par l'utilisateur ; leurs tests ciblés doivent être exécutés avant de déclarer le HEAD stabilisé.


## Mise à jour du périmètre d'audit — Foundation et Cooperatives

Foundation et Database sont désormais synchronisées avec le code réel : BaseModel a guarded=[] ; BaseRequest autorise par défaut ; les abstractions vides ne fournissent pas de comportements automatiques ; le provider Database active les macros par BlueprintMacros ; migrations hybrides.

Cooperatives : 18 fichiers PHP et 13 tests dédiés ; statut, affectation, publication, révocation, adresse et audit documentés. CooperativeSettings ne dispose pas d'un CRUD complet identifié. CooperativeCreatedV1 est synchrone dans la transaction. Deux contrôleurs de gestion distincts conservent des règles de validation proches ; une factorisation éventuelle doit préserver les surfaces Root/back-office.


## Synchronisation Localization — 7 décembre 2026

Le domaine Localization est désormais décrit par un rapport d'implémentation qui distingue l'Address Book livré de l'internationalisation encore à étendre. Le pays Maroc MA est l'unique pays provisionné et accepté en V1. Les adresses appartiennent à User ou Cooperative, avec quotas et contraintes MySQL. Le snapshot checkout doit être conservé par Sales/Orders. La migration corrective MySQL du 17 novembre est irréversible. Aucun CRUD pays/langue/devise/fuseau horaire n'a été identifié dans ce domaine.


## Carte de déduplication documentaire

La carte des documents canoniques, des archives et des candidats redondants est désormais docs/audits/MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md. Les documents historiques ne doivent plus recevoir de nouveaux addenda de statut ; mettre à jour la référence propriétaire et l'index courant.


## Synchronisation finale des domaines — 7 décembre 2026

Le snapshot de code audité avant consolidation documentaire est `3423b7dc0e82e7716cf066309838a0da2b79825a`. Le dépôt compte 1 677 entrées et 170 fichiers Markdown. Les 16 domaines ont désormais un statut consolidé dans `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md` ; les liaisons sont dans `DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`. Les rapports techniques propriétaires sont les références détaillées, les anciens audits de dépendances sont archivés.

Les correctifs récents de Products (unité commerciale modifiable sans conversion), Identity (carrier provisionné avec Delivery) et Dashboard (action Root dupliquée supprimée) sont postérieurs à la suite complète rapportée verte ; tests ciblés à relancer. Les lacunes TVA, Settings CRUD, Statistics, retours, remplacements, préférences notifications et vidéo restent ouvertes.


## Addendum de clôture de passe — 7 décembre 2026

Le dépôt compte 1 675 entrées et 172 fichiers Markdown au HEAD de cette passe. Les audits d'implémentation par domaine et la cartographie des liaisons sont indexés dans `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md` et `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`. Le site public est documenté dans `docs/audits/PUBLIC_STOREFRONT_V1_IMPLEMENTATION_AUDIT_2026-12-07.md` ; Core/Shared/configuration dans `docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md`.
