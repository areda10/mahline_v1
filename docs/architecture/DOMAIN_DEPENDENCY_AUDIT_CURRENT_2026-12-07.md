# Cartographie actuelle des dépendances inter-domaines — MAHLINE

- Branche : `feature/Marketplace`
- Dernier commit de code avant les mises à jour documentaires finales : `03669cb3ebb4029210bb0731a37ae80cc8f77302`
- Date : 7 décembre 2026
- Arbre : 1 675 entrées ; 172 fichiers Markdown
- Nature : cartographie des responsabilités et flux réellement observés, pas une certification de toutes les références/imports du dépôt.

## 1. Ownership par domaine

| Domaine | Données et responsabilité propriétaire |
|---|---|
| Identity | User, rôles/permissions, sessions, appareils, tokens, invitations, profils, statuts et sécurité |
| Cooperatives | Coopératives, statuts, settings, affectation super_admin et publication marketplace |
| Localization | Countries et Address Book |
| Catalog | Catalogues coopératifs et pivot catalog_product |
| Categories | Catégories globales/locales, hiérarchie, traductions et pivot category_product |
| Products | Fiches, variantes, unités commerciales, prix, référence de contenu |
| Media | Fichiers, métadonnées, dérivés, incidents, stockage et streaming |
| Inventory | Stocks en pièces, mouvements, réservations, quarantaines, comptages, seuils, alertes, outbox |
| Sales | Paniers, lignes, fingerprints, snapshots et tentatives checkout |
| Orders | Commandes, sous-commandes, lignes, statuts, historique, holds |
| Delivery | Transporteur global, missions, événements de livraison et collecte COD |
| Finance | Factures/lignes, reçus COD et allocations |
| Audit | Événements append-only, hash chain et vérification d'intégrité |
| Notifications | Centre Laravel database notifications attaché à User ; aucun ownership d'événement métier |
| Dashboard | Agrégations de lecture par rôle |
| Statistics | Aucun code métier au snapshot |

## 2. Liaisons inter-domaines essentielles

| Source | Cible | Contrat ou mécanisme | Règle |
|---|---|---|---|
| Identity | Cooperatives | CooperativeIdentityReference, CooperativeStatusReader, CooperativeMemberAccessRevoker | Lecture état/nom et révocation sessions/tokens membres |
| Identity | Localization | UserAddressOwnerGateway, UserAddressLifecycleManager | Adresse personnelle |
| Identity | Audit | AuditWriter | Traçabilité |
| Identity | Media | relation profile_image / MediaPolicy | Image privée profil |
| Cooperatives | Identity | CooperativeMemberAccessRevoker, CooperativeCreatedV1 | Révocation et affectation créateur |
| Cooperatives | Localization | CooperativeAddressManager | Adresse coopérative |
| Cooperatives | Products/Media | FK et relations | Ownership ; écriture conservée dans le domaine propriétaire |
| Catalog | Cooperatives/Products | cooperative_id, catalog_product | Catalogue par coopérative et association produit |
| Categories | Cooperatives/Products | cooperative_id, category_product | Portée locale/globale et classification ; désactive les produits sans catégorie active |
| Products | Cooperatives/Categories/Catalog | relations et pivots | Propriété et classification |
| Products | Media | relation polymorphique | Images et documents produit |
| Products | Inventory | StockUnitChangeGuard, InventoryStockableData | Détection stock et résolution stockable ; référence verrouillée, unité commerciale modifiable |
| Products | Sales/Orders | CheckoutCatalog, CheckoutProductData | Résolution produit au checkout |
| Localization | Identity/Cooperatives | gateways propriétaires | Carnet d'adresses et cycle de vie |
| Localization | Sales | CheckoutAddressReader | Snapshot adresse checkout |
| Sales | Products | CheckoutCatalog | Prix, variantes, unités et état |
| Sales | Cooperatives | CooperativeStatusReader | Disponibilité/publication |
| Sales | Inventory | InventoryCheckoutAvailabilityReader | Pré-évaluation sans réservation |
| Sales | Localization | CheckoutAddressReader | Adresse client |
| Sales | Delivery | DeliveryQuoteProvider | Devis par coopérative |
| Sales | Orders | OrderCheckoutCreator | Création commande et snapshots |
| Orders | Inventory | InventoryReservationManager, OrderSafetyHoldManager | Réserver à confirmation, consommer/libérer, bloquer expédition |
| Orders | Delivery | ReadyForShipmentSuborderReader, OrderDeliveryStatusUpdater, OrderDeliveryDetailsReader | Mission, statuts et snapshots livraison |
| Orders | Finance | CooperativeOrderConfirmedForInvoicing, CooperativeOrderCancelled, CooperativeOrderDecisionRecorded | Facture et reçus COD |
| Delivery | Orders | OrderDeliveryStatusUpdater | shipped/delivered |
| Delivery | Inventory | InventoryReservationManager | Consommation réservation au pickup |
| Delivery | Finance | DeliveryCodCollected | Reçu COD après livraison |
| Delivery | Identity | DeliveryCarrierAccountProvisioner | Création compte carrier |
| Finance | Orders | ConfirmedCooperativeOrderInvoiceSnapshotReader | Snapshot de facturation |
| Notifications | Identity/Orders/Delivery/Finance/Inventory | database notifications Laravel et dispatchers propriétaires | Centre commun, émission distribuée |
| Dashboard | Identity/Cooperatives/Catalog/Categories/Products/Orders/Audit | lectures Eloquent | Aucun write métier |
| Domaines métier | Audit | AuditWriter | Traces des mutations sensibles |

## 3. Flux critiques confirmés

### Checkout → commande → stock → livraison → finance

1. Sales rafraîchit les lignes, vérifie prix/empreinte commerciale, adresse, disponibilité et devis.
2. Sales transmet OrderCheckoutData à Orders ; aucun stock n'est réservé au checkout.
3. Orders crée Order + CooperativeOrder + lignes et snapshots.
4. À la décision positive de la coopérative, Orders réserve toutes les lignes Inventory atomiquement.
5. À ready_for_shipment, Delivery crée/réconcilie une mission unique par sous-commande.
6. À picking, Delivery consomme la réservation et Orders passe à shipped.
7. À livraison COD exacte, Orders passe à delivered ; Delivery émet DeliveryCodCollected après commit.
8. Finance crée le reçu partiel ; les refus/annulations réduisent les sous-commandes attendues et permettent le reçu final.
9. Audit trace les mutations ; Notifications expose les messages des domaines propriétaires.

### Coopérative → marketplace

Cooperatives possède status et marketplace_published_at. La visibilité publique exige status active ET approbation Root. Une sortie de active retire la publication et Identity révoque sessions/tokens cooperative_admin/user sans changer leur UserStatus. Products, Categories, Catalog et Media doivent appliquer la même règle sur les surfaces publiques.

### Adresse et snapshot

Identity et Cooperatives possèdent leurs comptes, Localization possède les adresses. Sales lit un snapshot par CheckoutAddressReader ; Orders conserve ce snapshot dans la commande. Une modification ultérieure du carnet ne réécrit pas les commandes.

### Média

Media possède les fichiers, pas les produits/coops/users. Les images publiques produit/coop exigent produit/coop active et coop marketplace approuvée ; un catalogue actif n'est pas requis. Les médias privés restent soumis au propriétaire et aux règles MediaPolicy.

## 4. Architecture réelle et migrations

MAHLINE est un monolithe modulaire hybride, pas une architecture uniformisée à 16 domaines :
- Migrations sous `app/Domains` et chargées par providers pour Inventory, Orders, Sales, Delivery et Finance.
- Migrations sous `database/migrations` pour Identity, Cooperatives, Localization, Catalog, Categories, Products, Media et des changements transversaux.
- Relations Eloquent directes et FK inter-domaines existent en plus des contrats ; un contrat présent ne prouve pas que chaque lecture/écriture l'utilise.
- Les providers enregistrés ne sont pas uniformes ; Notifications, Dashboard et Statistics n'ont pas de provider métier dédié.

Ne pas déplacer des migrations déjà exécutées sans stratégie de compatibilité, état `migrations`, ordre FK, rollback et test MySQL sur base jetable.

## 5. Risques et points de contrôle

1. BaseModel a `guarded = []) et BaseRequest `authorize() = true) par défaut : les classes concrètes doivent définir allowlist, validation et autorisation.
2. Certaines relations Eloquent croisées restent directes ; contrôler chaque mutation contre le propriétaire.
3. Les événements ne sont pas tous after-commit/outbox ; vérifier la transaction de chaque flux.
4. Les triggers et colonnes générées MySQL ne sont pas certifiés par SQLite.
5. La vérification Audit quotidienne est exécutée via `media:verify-audit` à 03:00 ; elle logue critical mais n'envoie pas d'alerte externe.
6. CooperativeCreatedV1 est synchrone dans la transaction de création, pas after-commit/outbox.
7. CooperativeSettings n'a pas de CRUD complet identifié.
8. Catalog n'a pas de traductions propres au catalogue ; Categories expose les traductions locales, pas encore sur les formulaires Root.
9. OrderChangeProposal et les retours ne sont pas des workflows V1 exposés.
10. TVA n'est pas calculée par Orders : tax_rate/tax_amount sont initialisés à zéro et Finance recopie le snapshot.
11. Le dispatch email/notification Finance utilise des marqueurs uniques ; une panne après insertion peut bloquer un retry automatique.
12. Media a un champ assigned_to sur incident, mais aucun workflow d'affectation n'est exposé ; pas d'antivirus ni de pipeline vidéo complet.
13. Dashboard effectue des agrégations directement dans ses contrôleurs ; Statistics n'a aucun code métier.

## 6. Références détaillées

- Identity : `docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md`
- Cooperatives : `docs/domains/cooperatives/COOPERATIVES_V1_IMPLEMENTATION_AUDIT.md`
- Localization : `docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md`
- Catalog : `docs/domains/catalog/CATALOG_V1_IMPLEMENTATION_AUDIT.md`
- Categories : `docs/domains/categories/CATEGORIES_V1_IMPLEMENTATION_AUDIT.md`
- Products : `docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md`
- Media : `docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md`
- Inventory : `docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md`
- Sales : `docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md`
- Orders : `docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md`
- Delivery : `docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md`
- Finance : `docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md`
- Audit : `docs/domains/audit/AUDIT_V1_IMPLEMENTATION_AUDIT.md`
- Notifications : `docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md`
- Dashboard : `docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md`
- Statistics : `docs/domains/statistics/STATISTICS_V1_IMPLEMENTATION_AUDIT.md`

Cette cartographie remplace les anciens snapshots volumineux `DOMAIN_DEPENDENCY_AUDIT.md` et `DOMAIN_ROADMAP.md`. Ceux-ci sont conservés pour l'historique ; ne pas y ajouter de nouveaux états.


## Addendum Audit — 7 décembre 2026

Audit fournit AuditWriter aux domaines. AuditService nettoie les clés sensibles et AuditEventRepository ajoute chaque événement à une chaîne SHA-256 sérialisée par audit_chain_heads. AuditEvent est append-only Eloquent et des triggers MySQL protègent événements/tête. CorrelationIdMiddleware couvre web/API. Lecture Root-only ; aucun archivage/purge ni alerte externe de corruption. Voir AUDIT_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Notifications / Dashboard / Statistics — 7 décembre 2026

Notifications est un centre de lecture transversal d'un seul contrôleur ; le stockage appartient au système Laravel database notifications du modèle Identity User. Les émetteurs et dispatchers restent dans leurs domaines. Dashboard contient seulement deux contrôleurs ; Root/Customer appartiennent à Identity et carrier à Delivery. Statistics n'a aucun code métier ni test au HEAD courant ; les agrégations sont calculées dans Dashboard. Voir les rapports propriétaires.


## Addendum Identity — 7 décembre 2026

Identity est le propriétaire de User, rôles/permissions, auth, sessions, appareils, login history, tokens API, invitations, password history, profils, sécurité et compte transporteur. Il implémente plusieurs contrats consommés par Cooperatives, Localization, Inventory, Delivery, Audit et Notifications. Les règles exactes de session, device trust, password, tokens et lifecycle sont dans ID-I-* ; le rapport Identity détaille les flux. Attention : les routes backoffice.users autorisent encore middleware cooperative_admin alors que Policy/service refusent ce rôle.


## Addendum Core/Shared — 7 décembre 2026

Core contient 28 fichiers PHP après suppression de deux providers inactifs ; Shared contient 11 contrats/DTO. AppServiceProvider fournit trois bindings, trois observers et le rate limiter média. Les domaines métier sont enregistrés explicitement. Le scheduler actif couvre Identity, Media, Inventory et Orders, mais pas la purge Sales, le retry Finance ou la réconciliation Delivery par commande planifiée.


## Snapshot courant — 7 décembre 2026

Arbre Git : 1 675 entrées, 172 fichiers Markdown. Le code Core contient 28 PHP ; Finance 21 PHP après suppression du listener redondant ; les comptes complets par domaine sont dans DOMAIN_ROADMAP_CURRENT_2026-12-07.md.


## Rectification Statistics — 7 décembre 2026

Le rapport propriétaire `docs/domains/statistics/STATISTICS_V1_IMPLEMENTATION_AUDIT.md` détaille l'absence de code métier, de routes, provider, migration et tests, ainsi que les frontières cibles. Les agrégations Dashboard ne constituent pas une implémentation Statistics.


## Addendum Products — 7 décembre 2026

Products fournit CheckoutCatalog à Sales et InventoryStockableData à Inventory ; il consomme StockUnitChangeGuard pour verrouiller la valeur de référence après stock. Les domaines Categories, Catalog, Cooperatives et Media restent propriétaires de leurs données respectives. Le contrôle storefront applique coopérative active/publiée + produit actif et vendable, sans exiger un catalogue actif. L'audit propriétaire Products détaille les corrections du changement d'unité, du calcul de pièces sur la fiche back-office et de la gestion des traductions dans l'espace Root.


## Addendum mutation des pivots Products — 7 décembre 2026

La revue Products révèle une liaison d'écriture à documenter : ProductService synchronise directement `category_product` et `catalog_product` après validation des périmètres. CategoryService nettoie `category_product` lors des suppressions de branches ; CatalogService expose addProduct/removeProduct sur `catalog_product`. Les pivots restent déclarés propriétaires respectivement de Categories et Catalog, mais la mutation depuis ProductService n'est pas encore encapsulée dans des contrats publics de ces domaines. C'est une dette de frontière connue, non une fonctionnalité manquante visible ; la contractisation doit préserver les règles existantes et la traçabilité Audit.


## Addendum Inventory — 7 décembre 2026

Inventory consomme `CheckoutCatalog` et `StockUnitChangeGuard` depuis Products, les références coopératives via Cooperatives, `ActorContextProvider`/affectations depuis Identity, `AuditWriter` depuis Audit et `PrivateMediaAttachmentUploader` depuis Media. Il fournit à Orders `InventoryReservationManager`, à Sales/Orders les lecteurs de disponibilité, et à Products le garde-fou d'unité commerciale.

Orders appelle `reserveForSuborder` lors de la confirmation coopérative, `OrderSafetyHoldService` libère lors d'une annulation de sécurité, et Delivery appelle `consumeForSuborder` au pickup (transition picking). Orders écoute `InventoryDomainEvent` pour créer les safety holds après révocation d'une autorisation de vente en quarantaine. Identity écoute les événements outbox stock/rapport et distribue les notifications database.

`InventorySecurityReport` implémente `PrivateMediaAttachmentOwner`; upload reporter en draft, avec vérification reporter + coopérative courants, lecture Media Root-only. Les managers et le reporter peuvent consulter les métadonnées du rapport selon les permissions, sans que cela leur accorde l'accès aux pièces jointes.
