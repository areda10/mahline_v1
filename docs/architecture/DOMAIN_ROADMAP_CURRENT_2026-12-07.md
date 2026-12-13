# MAHLINE V7.0 — feuille de route actuelle des domaines

- Branche : `feature/Marketplace`
- Dernier commit de code avant les mises à jour documentaires finales : `03669cb3ebb4029210bb0731a37ae80cc8f77302`
- Date : 7 décembre 2026
- Arbre Git : **1 675 entrées**, **172 fichiers Markdown**
- Portée : inventaire des fichiers PHP et tests dédiés par domaine. Les rapports propriétaires contiennent les détails ; ce document est l'index unique des statuts.

## 1. Inventaire consolidé

| Domaine | PHP | Fichiers de tests | État observé dans le code | Principaux écarts / suites |
|---|---:|---:|---|---|
| Identity | 123 | 75 | Auth, comptes, rôles, sessions, appareils, tokens, invitations, customer et lifecycle | Arbitrer périmètre cooperative_admin sur users ; QA MySQL et par rôle |
| Cooperatives | 18 | 13 | CRUD, statuts, adresses, publication Root, affectations et révocation accès membres | Settings CRUD absent ; factorisation prudente des contrôleurs |
| Localization | 16 | 10 | Countries MA, Address Book, quotas, ownership gateways, snapshots checkout | QA triggers MySQL, concurrence, internationalisation |
| Catalog | 8 | 10 | Catalogues par coopérative, pivot produits, slugs uniques, PDF | Catalogues mono-langue ; restore non exposé ; QA deux espaces |
| Categories | 6 | 10 | Taxonomie globale/locale, hiérarchie, translations JSON, pivots et suppression de branches | Traductions Root absentes ; QA MySQL |
| Products | 16 | 27 | Produits/variantes, prix, unités, référence, checkout | Tests changement unit_id/reference_value ; QA storefront/stock |
| Media | 25 | 12 | Médias polymorphiques, streaming, dérivés GD, incidents Root, rétention/purge | Antivirus absent, assignation incident absente, vidéo non intégrée |
| Inventory | 78 | 16 | Stock physique en pièces, mouvements, réservations, quarantaine, comptages, alertes, outbox | MySQL vierge/rollback, concurrence PCNTL, QA Delivery/UI |
| Sales | 15 | 5 | Paniers guest/customer/direct, fusion, version, snapshots, acceptation changements, checkout idempotent | Purge paniers/tentatives absente ; QA retries et guest/direct |
| Orders | 56 | 8 | Commandes/sous-commandes, statuts, décision H+12/H+24, réservation, holds, annulation | Propositions réduction/remplacement non implémentées ; TVA à zéro |
| Delivery | 17 | 4 | Transporteur global unique, missions automatiques, picking, COD exact, événements Finance | Réconciliation dans index, reset carrier hors bande, retours/multi-carrier V2 |
| Finance | 21 | 2 | Factures immuables/PDF, reçus COD partiels/finals, allocations et dispatches | TVA à zéro, PDF reçu absent, reprise dispatch et comptabilité |
| Audit | 11 | 2 | Chaîne SHA-256, append-only, triggers MySQL, correlation ID, vérification quotidienne | Alerte externe absente ; Policy Root-only à simplifier |
| Notifications | 1 | 2 | Centre database Laravel partagé aux six rôles ; émetteurs distribués | Préférences, rétention, digest, SMS/push absents |
| Dashboard | 2 | 1 | Back-office super_admin/cooperative_admin, espace user ; Root/Customer dans Identity, Carrier dans Delivery | KPI historiques absents ; QA raccourcis navigateur |
| Statistics | 0 | 0 | Aucun PHP métier, route, provider, migration ou test | Domaine entièrement à développer |

Les nombres correspondent aux fichiers PHP sous `app/Domains/<Domain>` et aux fichiers PHP sous `tests/.../Domains/<Domain>`. Ils ne représentent ni le nombre de méthodes testées ni la couverture de code. Les tests transversaux peuvent être comptés dans un autre domaine.

## 2. Règles métier transversales à ne pas dupliquer

- Toutes les quantités de stock, réservation, panier et commande sont des nombres entiers de pièces.
- Le ledger Inventory utilise l'unité canonique `u`. Les unités commerciales `kg`, `g`, `L`, `ml`, `u` décrivent le contenu par pièce.
- Les valeurs de référence sont des entiers positifs pour toutes les unités, y compris `g` et `ml`.
- L'unité commerciale peut être modifiée après initialisation du stock sans conversion ; la valeur de référence reste verrouillée après stock.
- Le checkout Sales pré-évalue la disponibilité sans réserver. Orders réserve toutes les lignes atomiquement à la confirmation coopérative.
- Delivery consomme la réservation à la prise en charge ; la livraison COD doit correspondre exactement au montant attendu.
- Orders possède les statuts commerciaux ; Inventory les soldes ; Delivery les missions ; Finance les factures et reçus.
- Les adresses appartiennent à Localization ; Sales/Orders conservent des snapshots immuables.
- La publication publique d'une coopérative exige status active et approbation Root ; les images publiques suivent cette règle sans exiger un catalogue actif.

## 3. Liaisons et architecture

La cartographie des dépendances et des propriétaires est dans [DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md](DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md). Les rapports d'implémentation détaillés sont dans `docs/domains/` ou `docs/domains/marketplace/`.

MAHLINE reste un monolithe modulaire hybride : base SQL partagée, ownership par domaine, relations Eloquent transversales, contrats, événements et migrations réparties entre `app/Domains` et `database/migrations`. Les domaines ne sont pas tous organisés de façon uniforme.

## 4. V2 / fonctions non livrées

- Workflow OrderChangeProposal : réductions, substitutions, acceptation client.
- Retours, refus livraison, remboursements, avoirs et reversements coopératives.
- Multi-transporteurs, affectation par zone, géolocalisation, preuve photo/signature et tracking externe.
- Upload/stockage/dérivés/streaming vidéo.
- Statistiques, projections KPI, historiques, exports analytiques.
- Préférences notifications, digest, SMS, push.
- MFA/2FA, SSO, passkeys, SCIM.
- Paiement en ligne, comptabilité générale, rapprochement bancaire et paiements coopératives.
- Paramètres coopérative (CRUD Settings) et internationalisation complète.

## 5. Correctifs récents publiés — tests à relancer

- Products : changement `unit_id` autorisé après stock sans conversion ; `reference_value` toujours verrouillée ; tests alignés sur ledger `u`.
- Identity : retrait de la création générique du rôle `delivery_carrier`, qui créait un User sans DeliveryCarrier ; le flux Delivery crée maintenant le compte et l'entité métier ensemble.
- Dashboard : deux actions Root identiques consolidées en une action ; assertion ajoutée.

L'utilisateur avait rapporté une suite complète `php artisan test` verte avant ces derniers correctifs. Les tests ciblés Products, Identity et Dashboard doivent être exécutés après pull. Pint, migration MySQL vierge/rollback et QA navigateur restent des validations distinctes.

## 6. Release et environnement

À faire avant une release :
1. `git pull origin feature/Marketplace`.
2. Tests ciblés Products, Identity, Dashboard puis `php artisan test`.
3. `vendor/bin/pint --test`.
4. Migration/rollback MySQL sur base jetable uniquement.
5. QA navigateur des six rôles et flux checkout → commande → livraison → finance.
6. Vérifier SMTP, queues, scheduler, sauvegardes externes, monitoring et permissions de stockage sur VPS.

Ne jamais exécuter de rollback destructif sur la base métier `mahline`. Aucun merge vers `main`, tag ou release sans accord explicite.

## 7. Sources canoniques

- Fonctionnalités V1 : `docs/FONCTIONNALITES_V1.md`
- Audit SaaS et roadmap : `docs/audits/MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md`
- Nettoyage documentaire : `docs/audits/MAHLINE_V1_RELEASE_DOCUMENTATION_CLEANUP_2026-12-07.md`
- Carte de déduplication : `docs/audits/MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md`
- Architecture et dépendances : `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`

Chaque domaine garde une seule référence technique d'implémentation. Les spécifications métier, standards et décisions historiques restent distincts lorsqu'ils répondent à des besoins différents.


## Addendum Finance — 7 décembre 2026

Les documents émis sont immuables. Le listener actif émet facture, email et notification ; un listener d'émission alternatif n'est pas enregistré et reste candidat à suppression après recherche de références. Les dispatch markers email nécessitent reprise/outbox. Les reçus COD sont HTML seulement, sans PDF. TVA à zéro, pas de comptabilité générale.


## Addendum Audit — 7 décembre 2026

11 fichiers PHP et 2 tests Framework. Chaîne SHA-256 append-only, sanitation des secrets, corrélation web/API et consultation Root-only. Triggers spécifiques MySQL ; pas de purge/rétention ni alerte externe. Le nom media:verify-audit est historique et vérifie toute la chaîne.


## Addendum Notifications / Dashboard / Statistics — 7 décembre 2026

Notifications est un centre transversal sans provider ni dispatcher universel. Dashboard n'a que deux contrôleurs et une suite de tests Feature ; les espaces Root/Customer/carrier sont propriétaires dans leurs domaines. Statistics reste non implémenté (aucun PHP/test/read model).


## Addendum Identity — 7 décembre 2026

123 fichiers PHP et 75 tests dédiés. Auth/session/device/token/customer/user management sont implémentés selon les règles de l'audit Identity. L'écart middleware des routes users (cooperative_admin admis par middleware mais refusé par Policy/service) reste à corriger. Deux contrôleurs UserManagement sont conservés pour les surfaces Root et super_admin ; validation commune candidate à factorisation.


## Rectification des comptes — snapshot courant 7 décembre 2026

L'arbre récursif contient 1 675 entrées et 172 fichiers Markdown. Orders contient 56 fichiers PHP (dont OrderAvailabilityController et OrderAvailabilityQueryService), 6 migrations de domaine et 8 tests Feature. Inventory contient 78 fichiers PHP, 8 migrations et 15 fichiers de tests. Identity : 123 fichiers PHP et 75 tests. Ces comptes sont des fichiers présents, pas un résultat d'exécution des tests.


## Addendum nettoyage Finance — 7 décembre 2026

Le listener non enregistré IssueInvoiceForConfirmedSuborder a été supprimé après vérification des références. Finance compte maintenant 21 fichiers PHP et 2 tests dédiés ; EmailIssuedInvoiceToCustomer reste l'unique listener pour CooperativeOrderConfirmedForInvoicing.


## Arbitrage ouvert Identity — 7 décembre 2026

La permission matrix et UserManagementService autorisent cooperative_admin à consulter/éditer les champs de contact des users de sa coopérative ; UserPolicy et les tests Feature refusent l'annuaire et les fiches. Le rôle ne peut pas créer/inviter dans les deux cas. Ne pas déclarer le comportement final avant décision.


## Addendum Core/Shared et Application — 7 décembre 2026

Les providers CoreServiceProvider et DomainServiceProvider ont été supprimés ; les macros DB sont désormais enregistrées sans imports/appels commentés doublons. Le détail Core/Shared/routes/scheduler est dans `docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md`. Le nombre de PHP Core passe à 28 ; Shared reste 11.


## Addendum configuration — 7 décembre 2026

Le statut runtime dépend de l'environnement : mail log par défaut, queue database, after_commit=false, filesystem local, S3 optionnel ; scheduler et workers sont à installer/superviser sur VPS. Les flags de config/mahline.php sont un ancien inventaire de modules et ne prouvent pas l'implémentation des fonctionnalités.


## Addendum site public — 7 décembre 2026

Le site public et le storefront disposent désormais d'un rapport dédié `docs/audits/PUBLIC_STOREFRONT_V1_IMPLEMENTATION_AUDIT_2026-12-07.md`. Contact throttle 3/10 min + honeypot, locales FR/AR/EN, SEO canonical/hreflang et visibilité storefront sont implémentés ; CMS, CRM, reviews, favorites, coupons et analytics ne sont pas livrés.


## Snapshot final de cette passe — 7 décembre 2026

Arbre Git : 1 675 entrées, 172 fichiers Markdown. Domaines PHP/tests : Identity 123/75, Cooperatives 18/13, Localization 16/10, Catalog 8/10, Categories 6/10, Products 16/27, Media 25/12, Inventory 78/16, Sales 15/5, Orders 56/8, Delivery 17/4, Finance 21/2, Audit 11/2, Notifications 1/2, Dashboard 2/1, Statistics 0/0. Comptages de fichiers, pas nombre de tests exécutés.


## Addendum audit Products — 7 décembre 2026

Products a fait l'objet d'une nouvelle revue des 16 fichiers PHP et 27 fichiers de tests dédiés, des migrations, routes, vues coopératives/Root/storefront et liaisons Inventory/Sales/Categories/Catalog/Media. Correctifs publiés : changement d'unité sans renvoyer ni modifier la valeur de référence, tests Framework réalignés sur la règle métier, disponibilité de la fiche back-office déléguée à InventoryStock::availablePieces(), traductions ar/en activées dans l'espace Root. Dette d'architecture identifiée : synchronisation directe par ProductService des pivots appartenant à Categories et Catalog, à encapsuler ultérieurement dans des contrats publics sans casser les parcours existants. Les tests ciblés restent à exécuter localement après pull.


## Addendum audit Inventory — 7 décembre 2026

Inventory a fait l'objet d'une revue croisée des 78 fichiers PHP, 8 migrations, 15 fichiers de tests, routes, permissions, commandes planifiées, modèles immuables, services de stock/réservation/quarantaine/comptage/alertes/rapports et liaisons Products/Orders/Delivery/Media/Identity/Audit/Notifications.

Décision métier confirmée : le rôle `user` voit les quantités disponibles (`available_quantity`, `available_pieces`) dans les endpoints JSON et le workspace, uniquement pour sa coopérative ; le seuil de gestion reste masqué. Les descriptions des permissions réservation/consommation sont alignées sur la confirmation coopérative et le pickup Delivery. Le statut des pièces jointes privées est corrigé : InventorySecurityReport implémente le contrat Media, upload reporter en draft, lecture des fichiers Root-only.

Les tests de confidentialité ajoutés et les tests complets Inventory/Media restent à exécuter localement. Les contrôles de déploiement encore ouverts sont les migrations MySQL vierge/rollback, la concurrence PCNTL/MySQL, la supervision du Scheduler/worker et la recette navigateur/Media sur VPS.
