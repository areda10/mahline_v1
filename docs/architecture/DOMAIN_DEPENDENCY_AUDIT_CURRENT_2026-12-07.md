# Cartographie actuelle des dépendances inter-domaines — MAHLINE

- Branche : feature/Marketplace
- HEAD du snapshot de code audité après le lot Inventory/Products : 89666ac669a319c7d5026981f436bc1917438c02 (commits suivants documentaires uniquement)
- Date : 7 décembre 2026
- Nature : cartographie statique fondée sur l'arbre, les providers, contrats, services, modèles et migrations audités ; non substitutive à une revue ligne par ligne de chaque import

## 1. Architecture et ownership

MAHLINE est un monolithe modulaire hybride : base SQL partagée, domaines propriétaires des données et services, contrats publics, événements Laravel synchrones ou après commit selon le flux et quelques relations Eloquent inter-domaines documentées. Les domaines n'ont pas tous la même organisation de migrations ou les mêmes couches.

| Domaine | Donnée / responsabilité propriétaire |
|---|---|
| Identity | Users, roles/permissions, sessions, appareils, tokens, invitations, profils, statuts |
| Cooperatives | Cooperatives, statuts, settings, approbation marketplace |
| Localization | Countries et Addresses |
| Catalog | Catalogues et liens catalog_product |
| Categories | Taxonomie globale/localisée et liens category_product |
| Products | Products, variants, ProductUnit, prix, référence commerciale |
| Media | fichiers, dérivés, métadonnées, incidents et stockage |
| Inventory | stocks physiques, mouvements, réservations, quarantaines, comptages, seuils, alertes, outbox |
| Sales | paniers, lignes panier, snapshots et tentatives de checkout |
| Orders | commandes, sous-commandes, lignes, statuts, historique, holds de sécurité |
| Delivery | transporteurs, missions, événements de livraison, collecte COD |
| Finance | factures, lignes, reçus COD et allocations |
| Audit | événements append-only et chaîne d'intégrité |
| Notifications | centre HTTP des notifications Laravel ; émission distribuée dans les domaines propriétaires |
| Dashboard | agrégations de lecture par rôle et vues de synthèse |
| Statistics | aucun PHP métier identifié au HEAD de référence |

## 2. Liaisons principales

| Domaine appelant | Domaine appelé | Contrat / mécanisme | Type |
|---|---|---|---|
| Identity | Cooperatives | CooperativeIdentityReference, CooperativeStatusReader, CooperativeNameReader, CooperativeMemberAccessRevoker, écoute CooperativeCreatedV1 | Contrats de lecture/révocation ; affectation créateur synchrone dans la transaction de création |
| Identity | Localization | UserAddressOwnerGateway, UserAddressLifecycleManager | Propriété et cycle de vie adresse User |
| Identity | Audit | AuditWriter | Trace append-only |
| Identity | Media | relation profile_image et MediaPolicy | Média privé de profil |
| Identity | Inventory | InventoryStockAlertNotificationDispatcher, InventorySecurityReportNotificationDispatcher | Routage notifications par contrats |
| Identity | Delivery | DeliveryCarrierAccountProvisioner | Provision compte transporteur |
| Cooperatives | Localization | CooperativeAddressManager | Adresse coopérative |
| Cooperatives | Identity | CooperativeMemberAccessRevoker, CooperativeCreatedV1 | Révocation membres et affectation créateur |
| Cooperatives | Audit | AuditWriter | Cycle de vie et publication |
| Cooperatives | Products / Media | FK et relations | Propriété coopérative, produits et médias |
| Catalog | Cooperatives | cooperative_id | Portée propriétaire |
| Catalog | Products | catalog_product | Association many-to-many |
| Categories | Cooperatives | cooperative_id / NULL global | Portée locale ou globale |
| Categories | Products | category_product | Classification |
| Products | Cooperatives | cooperative_id / CooperativeStatusReader | Propriété et statut |
| Products | Categories / Catalog | pivots | Classification et regroupement |
| Products | Media | relation polymorphique | Images/documents |
| Products | Inventory | StockUnitChangeGuard, InventoryStockableData | Immutabilité unité/référence et résolution stockable |
| Products | Sales / Orders | CheckoutCatalog, CheckoutProductData | Résolution checkout |
| Localization | Identity / Cooperatives | gateways propriétaires | Adresse personnelle et coopérative |
| Localization | Sales | CheckoutAddressReader, CustomerCheckoutAddressListReader | Adresse et snapshot checkout |
| Sales | Products | CheckoutCatalog | Validation prix/unité/état |
| Sales | Cooperatives | CooperativeStatusReader | Disponibilité coopérative |
| Sales | Inventory | InventoryCheckoutAvailabilityReader | Pré-évaluation sans réservation |
| Sales | Localization | CheckoutAddressReader | Adresse client |
| Sales | Delivery | DeliveryQuoteProvider | Devis par coopérative |
| Sales | Orders | OrderCheckoutCreator / OrderCheckoutData | Création de commande |
| Orders | Inventory | InventoryReservationManager | Réserver, consommer, libérer |
| Orders | Inventory | InventoryCheckoutAvailabilityReader | Disponibilité au checkout |
| Inventory | Orders | InventoryDomainEvent | Hold sécurité après révocation quarantaine |
| Orders | Delivery | ReadyForShipmentSuborderReader, OrderDeliveryDetailsReader, OrderDeliveryStatusUpdater | Missions, snapshots et statuts livraison |
| Orders | Finance | CooperativeOrderConfirmedForInvoicing, CooperativeOrderDecisionRecorded, CooperativeOrderCancelled | Factures et reçus COD |
| Delivery | Orders | OrderDeliveryStatusUpdater | shipped/delivered |
| Delivery | Inventory | InventoryReservationManager | Consommation à la prise en charge |
| Delivery | Finance | DeliveryCodCollected | Fait d'encaissement |
| Delivery | Identity | DeliveryCarrierAccountProvisioner | Compte transporteur |
| Finance | Orders | ConfirmedCooperativeOrderInvoiceSnapshotReader | Réconciliation facture |
| Finance | Identity | User/customer | Destinataire et périmètre |
| Media | Products / Cooperatives / Identity | relations polymorphiques | Fichiers métier sans transfert d'ownership |
| Dashboard | Cooperatives, Identity, Catalog, Categories, Products, Orders, Audit | lectures directes Eloquent | Agrégations de lecture |
| Notifications | Identity / Orders / Delivery / Finance | database notifications Laravel | Centre commun ; émission distribuée |
| Tous domaines métier | Audit | AuditWriter | Trace des mutations sensibles |

## 3. Règles de flux critiques

### Checkout → commande → stock → livraison → finance

1. Sales rafraîchit les lignes, accepte les changements de prix, vérifie adresse et disponibilité ; aucune réservation n'est créée.
2. Sales transmet OrderCheckoutData à Orders.
3. Orders crée Order + une CooperativeOrder par coopérative, avec snapshots et idempotence.
4. À confirmation coopérative, Orders appelle InventoryReservationManager ; confirmation et réservation sont atomiques.
5. À ready_for_shipment, Orders émet l'événement consommé par Delivery ; une mission unique est créée et affectée au transporteur global.
6. À prise en charge, Delivery consomme la réservation Inventory et met Orders à shipped.
7. À livraison COD exacte, Delivery met Orders à delivered et émet DeliveryCodCollected ; Finance crée le reçu partiel.
8. Finance émet le reçu final lorsque toutes les sous-commandes attendues ont été livrées ou annulées et qu'il existe des allocations.

Les statuts commerciaux restent dans Orders, les soldes dans Inventory, les missions dans Delivery et les documents financiers dans Finance.

### Cycle de vie coopérative

Cooperatives possède status et marketplace_published_at. La visibilité publique exige status active ET approbation Root explicite. Une transition hors active retire l'approbation et demande à Identity de révoquer les sessions/tokens membres. Products, Catalog, Categories et Media doivent vérifier la même condition de publication sur leurs surfaces publiques.

### Profil et adresse

Identity possède User et délègue l'adresse à Localization via gateways/managers. Media possède profile_image et documents privés. Les suppressions/restaurations doivent préserver l'ordre de verrouillage et les transactions entre propriétaires.

## 4. Providers réellement enregistrés

Au HEAD de référence, bootstrap/providers.php enregistre AppServiceProvider, DatabaseMacroServiceProvider et les providers Audit, Catalog, Categories, Cooperatives, Delivery, Finance, Identity (Identity, Authorization, PermissionGate), Inventory, Localization, Media, Orders, Products et Sales.

Notifications, Dashboard et Statistics ne possèdent pas de provider dédié enregistré dans cette liste. Le centre Notifications est un contrôleur et les dispatchers sont dans Identity/les domaines émetteurs. Dashboard contient deux contrôleurs de lecture. Statistics n'a pas de PHP métier.

## 5. Migrations et persistance

La localisation des migrations est mixte :
- sous app/Domains : Audit? non ; Inventory, Orders, Sales, Delivery et Finance chargent des migrations depuis leurs providers ;
- sous database/migrations : Identity, Cooperatives, Localization, Catalog, Categories, Products, Media et certaines migrations transversales.

Ne pas déplacer des migrations déjà exécutées uniquement pour rendre l'arborescence uniforme. Toute réorganisation nécessite un plan de migration/rollback sur une base jetable.

Les FK, pivots, relations Eloquent et contrats doivent être cartographiés séparément. Une relation Eloquent directe n'implique pas un transfert de propriété ; le domaine propriétaire doit rester seul à écrire sa donnée.

## 6. Risques et contrôles

1. Les relations Eloquent croisées restent nombreuses ; inventorier les écritures directes et les remplacements par contrats de lecture.
2. Les événements après commit et l'outbox doivent être vérifiés pour chaque transition critique ; ne pas supposer que tout événement est outboxé.
3. Les transactions inter-domaines doivent être testées en cas d'échec d'un listener ou d'un contrat ; vérifier que les événements ne partent pas avant commit.
4. Les providers et bindings doivent être contrôlés par test de résolution ; la présence d'une classe n'assure pas son enregistrement.
5. Les contrôleurs Root sont parfois hébergés dans Identity/SuperAdminRoot même quand ils administrent Cooperatives, Catalog, Categories, Products ou Delivery ; c'est une composition UI, pas une propriété des données.
6. Les migrations MySQL spécifiques (triggers d'adresse, triggers Audit, colonnes générées) exigent une validation MySQL réelle ; SQLite ne suffit pas.
7. La classe Finance IssueInvoiceForConfirmedSuborder est un candidat non enregistré/redondant ; suppression seulement après scan complet des références.
8. Les branches non-Root de AuditEventPolicy/Controller semblent inaccessibles car viewAny est Root-only ; clarifier et simplifier sans ouvrir l'accès par accident.
9. La visibilité Media des images doit rester alignée sur le storefront : coopérative active et approuvée, sans dépendance à un catalogue actif.
10. Les tests locaux rapportés verts le 7 décembre précèdent certains correctifs ajoutés ensuite ; exécution ciblée requise.

## 7. Références propriétaires

- Identity : docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md
- Cooperatives : docs/domains/cooperatives/COOPERATIVES_V1_IMPLEMENTATION_AUDIT.md
- Localization : docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md
- Catalog : docs/domains/catalog/CATALOG_V1_IMPLEMENTATION_AUDIT.md
- Categories : docs/domains/categories/CATEGORIES_V1_IMPLEMENTATION_AUDIT.md
- Products : docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md
- Media : docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md
- Inventory : docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md
- Sales : docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md
- Orders : docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md
- Delivery : docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md
- Finance : docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md
- Audit : docs/domains/audit/AUDIT_V1_IMPLEMENTATION_AUDIT.md
- Notifications : docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md
- Dashboard : docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md

Ce rapport est une carte de dépendances de haut niveau. Les relations non vérifiées ligne par ligne restent marquées comme contrôle ouvert ; aucune conformité globale n'est déclarée.


## Addendum Foundation et Cooperatives — 7 décembre 2026

- Foundation : BaseModel est ULID/timestamps mais `guarded = []` ; BaseRequest a `authorize() = true` par défaut. Les FormRequests et services concrets doivent donc contrôler explicitement autorisation, validation et allowlist de champs. Les classes de base Service/Action/DTO/Policy/ValueObject sont des squelettes légers.
- Database : le provider central enregistre BlueprintMacros, qui active les macros Column, Audit, AuditActor, ForeignKey, Index et SoftDelete. Les migrations sont hybrides, sous app/Domains pour Inventory/Orders/Sales/Delivery/Finance et sous database/migrations pour plusieurs autres domaines.
- Cooperatives : statut et publication sont propriétaires de Cooperatives ; toute sortie du statut active dépublie, révoque les sessions/tokens des membres cooperative_admin/user et conserve leur UserStatus. La restauration Root ne réactive pas les accès révoqués et ne republie pas.
- CooperativeCreatedV1 est un événement synchrone dans la transaction de création, consommé par Identity pour affecter le super_admin créateur ; ne pas le décrire comme un événement after-commit/outbox.
- CooperativeSettings n'a pas de workflow CRUD complet identifié : modèle/migration/factory/tests seulement. Deux contrôleurs distincts (back-office et Root) ont des validations proches à garder synchronisées.


## Addendum Localization — 7 décembre 2026

Localization est propriétaire de Country et Address. Une adresse appartient à exactement un User ou une Cooperative. Les contrats sont CooperativeAddressManager, UserAddressLifecycleManager, CheckoutAddressReader et CustomerCheckoutAddressListReader ; les gateways propriétaires sont implémentés par Identity et Cooperatives. Les services d'écriture imposent le pays MA actif. La migration corrective 2026_11_17_000001_replace_address_owner_check_with_triggers.php utilise des triggers MySQL et est irréversible via down(). Le snapshot d'adresse doit être persisté par Sales/Orders. Voir docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Categories — 7 décembre 2026

Categories possède Category et category_product ; les scopes global/local et les hiérarchies sont contrôlés par CategoryService. Le parent global peut être utilisé par une catégorie locale ; une catégorie locale ne peut pas avoir de parent dans une autre coopérative. Les suppressions de branches détachent les pivots et désactivent les produits qui n'ont plus de catégorie active. Un défaut de traçabilité Root locale a été corrigé : les contrôleurs Root transmettent maintenant l'acteur aux mutations service. La validation translations AR/EN des écrans Root reste à compléter ; CategoryService garde une autorisation au niveau contrôleur et un acteur nullable.


## Addendum Catalog — 7 décembre 2026

Catalog possède les regroupements commerciaux par coopérative, sans propriété des produits. Le pivot catalog_product est conservé lors du soft delete du catalogue ; cascadeOnDelete ne s'applique qu'à la suppression physique du catalogue et ne supprime pas Product. Les méthodes CatalogPolicy restore/forceDelete n'ont pas de workflow service/route identifié. Le PDF est téléchargeable par Root/super_admin autorisés ; les images distantes sont désactivées, WebP dépend de GD. Catalog ne supporte pas translations au niveau du modèle/table.


## Addendum Media — contrôle opérationnel

Les routes publiques sont limitées aux images produit et médias coopératifs publiés. Les documents, profils et pièces d'incident sont servis via accès authentifié et Cache-Control private, no-store. Les tâches Media de purge 90 jours, nettoyage orphelins (sécurité minimum 24 h) et vérification Audit sont planifiées quotidiennement ; l'activation du scheduler et les disques VPS restent à vérifier.


## Addendum Sales — contrôle de propriété avant mutation

Le checkout direct ne peut pas se contenter d'un ULID. SalesCartService vérifie désormais propriétaire, non-fusion et expiration sous verrou avant le refresh du panier ; le controller ne rafraîchit plus un panier direct sans cette vérification. Les autres liaisons restent : Sales → Products/Cooperatives/Inventory/Localization/Delivery/Orders.


## Addendum Orders — sécurité et agrégation

Le flux Inventory.quarantine.authorization.revoked déclenche un OrderSafetyHold. La résolution cancel libère la réservation, annule la sous-commande puis utilise OrderStatusAggregationService commun. Le service n'a plus de deuxième algorithme de statut parent ; le contexte système est actor_id null / actor_role system.


## Addendum de précision — Localization — 7 décembre 2026

Localization possède 16 fichiers PHP et 10 tests dans son sous-arbre dédié ; 13 fichiers de tests en incluant les tests transversaux Address. AddressService applique un quota de 5 adresses actives pour customer, 1 pour les autres comptes et 1 pour une coopérative ; les propriétaires sont verrouillés par gateways Identity/Cooperatives. Les champs propriétaires/pays sont définis par le service, non fournis par le formulaire. Sales consomme un snapshot via CheckoutAddressReader, transmis par OrderCheckoutService à Orders. Les migrations MySQL 2026_10_04 et 2026_11_17 posent triggers/colonnes générées ; la seconde est irréversible.


## Addendum Orders — ownership et effets de cancellation

Orders centralise maintenant les effets de cancellation dans OrderItemCancellationService et OrderTotalsAggregationService. Root et Safety envoient l'événement CooperativeOrderCancelled après commit, consommé par Finance pour finaliser le reçu COD ; les notifications client sont également après commit. OrderStatusAggregationService reste la source unique du statut global.


## Addendum de liaison — Catalog — 7 décembre 2026

Catalog dépend de Cooperatives pour le périmètre propriétaire, de Products pour les produits actifs et leurs variantes, de Media pour les images, et d'AuditWriter pour la traçabilité. Le pivot catalog_product est la seule association ; le catalogue ne possède pas les fiches produit. Les contrôleurs Root sont dans Identity/SuperAdminRoot et utilisent la Policy/service Catalog. Les catalogues n'ont pas encore de champ translations, contrairement aux produits, catégories et coopératives.


## Addendum de liaison — Categories — 7 décembre 2026

Categories possède les catégories globales et locales, la hiérarchie, translations JSON et le pivot category_product. Il lit Cooperatives pour le périmètre, référence Products via pivot et peut désactiver un Product lorsqu'il n'a plus de catégorie active ; AuditWriter reçoit les changements de catégories et produits. Les catégories globales peuvent être parents de catégories locales ; la suppression d'une branche globale détache et conserve les enfants locaux, tandis que la suppression locale supprime la branche du même périmètre. Les contrôleurs Root sont composés dans Identity/SuperAdminRoot.


## Addendum Products — règle d'unité révisée — 7 décembre 2026

Products autorise maintenant le changement de l'unité commerciale de contenu après initialisation du stock sans conversion de la quantité physique ; Inventory garde son ledger en pièces (u). Le garde-fou partagé protège la valeur de référence contre une modification après stock. Les services Products ont été corrigés et ProductInventoryUnitGuardTest a été aligné sur le code canonique u.


## Addendum de liaison — Media — 7 décembre 2026

Media stocke les fichiers polymorphiques des propriétaires Product, Cooperative, User et MediaIncident sans posséder ces entités. Products/Cooperatives/Identity gèrent l'autorisation et le cycle de vie des propriétaires ; Media fournit les URLs de streaming, le traitement d'image, les pièces jointes privées, les incidents et la purge. Les images publiques respectent statut actif et approbation marketplace, sans dépendance à un catalogue actif. AuditWriter protège les accès sensibles, la restauration et la purge. Les incidents sont Root-only ; le champ assignee existe mais aucun workflow d'affectation n'est exposé. La vidéo est limitée à un validateur isolé.


## Addendum Products/Inventory — contrat de garde — 7 décembre 2026

StockUnitChangeGuardService ne fait qu'exposer l'existence d'un stock. Products utilise ce fait pour verrouiller la valeur de référence ; le changement d'unité commerciale est permis sans conversion des pièces. Le ledger Inventory reste canonique `u`.


## Addendum Sales — flux et propriété — 7 décembre 2026

Sales reçoit les données produit via CheckoutCatalog, vérifie l'état/publication via CooperativeStatusReader, demande une pré-évaluation Inventory, lit un snapshot d'adresse depuis Localization, obtient les devis de Delivery et délègue la création à Orders via OrderCheckoutCreator. Le panier invité/customer/direct reste sous ownership Sales. Le checkout ne réserve pas le stock. Les paniers directs vérifient leur propriétaire avant refresh. Les changements de prix/commercial sont explicitement acceptés (sauf baisse de prix automatiquement appliquée).


## Addendum Delivery — événements et sécurité

DeliveryMissionService est la source unique de DeliveryCodCollected pour carrier et Root. Les transitions commerciales sont protégées par OrderSafetyHoldManager ; les sous-commandes avec hold actif sont exclues de la réconciliation des missions. Root dispose d'une action de confirmation de livraison et de COD avec raison, consommant la réservation et traçant l'historique.


## Addendum Orders — cycle de vie commercial — 7 décembre 2026

Orders possède les commandes et statuts commerciaux ; Sales délègue la création via OrderCheckoutCreator ; Inventory réserve à confirmation coopérative et consomme/libère selon Delivery/annulation ; Delivery met à jour shipped/delivered et émet COD ; Finance consomme les événements de décision/annulation/livraison et les snapshots de facture. Le délai coopérative est H+12, le super_admin affecté intervient après l'échéance et Root peut intervenir immédiatement ; notification Root H+24. Les holds de sécurité bloquent la livraison. Les propositions OrderChangeProposal ne sont pas un workflow exposé.


## Addendum Delivery — flux — 7 décembre 2026

Orders émet CooperativeOrderReadyForShipment ; Delivery crée/réconcilie une mission unique par sous-commande et l'affecte au transporteur global. À picking, Delivery consomme Inventory et met Orders à shipped. À delivered COD exact, Orders passe delivered et Delivery émet DeliveryCodCollected après commit vers Finance. Les holds Orders bloquent la consommation/transition. Les devis Delivery sont fournis à Sales/Orders par DeliveryQuoteProvider.


## Addendum Finance — événements et propriété — 7 décembre 2026

Orders publie CooperativeOrderConfirmedForInvoicing et CooperativeOrderDecisionRecorded ; Delivery publie DeliveryCodCollected ; Orders publie CooperativeOrderCancelled. Finance possède la numérotation annuelle par coopérative, factures/lignes immuables, reçus COD partiels/finals et allocations. Finance consomme des snapshots Orders/Delivery et ne modifie pas les commandes ni les missions. Le listener d'émission de facture fait aussi l'envoi email/notification ; un listener d'émission séparé semble non enregistré.


## Addendum Audit — intégrité et consommateurs — 7 décembre 2026

Les domaines métier appellent AuditWriter ; AuditService filtre les secrets, AuditEventRepository sérialise la chaîne SHA-256 et AuditEvent est append-only. CorrelationIdMiddleware est ajouté aux groupes web/API. Une commande planifiée `media:verify-audit` vérifie la chaîne globale quotidiennement à 03:00 et logue l'échec sans alerte externe. L'accès API reste Root-only.


## Addendum Notifications — centre et émetteurs — 7 décembre 2026

Notifications contient un seul contrôleur HTTP et utilise la table database notifications Laravel attachée à User. Les six rôles ont accès à leur propre centre ; toutes les requêtes sont scoppées au compte courant. Les émetteurs restent distribués dans Identity, Orders, Delivery, Finance et Inventory (via dispatchers Identity). Aucun moteur central, provider, préférences ou purge n'est présent.


## Addendum Finance — liaisons et robustesse

CodReceiptIssuanceService verrouille Order avant l'évaluation du reçu final, afin de sérialiser les finalisations COD concurrentes. L'émission d'une notification facture database et son dispatch marker sont atomiques. InvoiceIssuedMail utilise la locale client et les templates PDF/HTML indiquent les quantités en pièces, avec la référence commerciale distincte.


## Addendum Dashboard — surfaces de lecture — 7 décembre 2026

Dashboard fournit le back-office super_admin/cooperative_admin et l'espace user ; Root et Customer sont servis par Identity, Carrier par Delivery. Les contrôleurs lisent directement Cooperatives, Identity, Catalog, Categories, Products, Orders et Audit ; aucune écriture métier. Les métriques restent dans le périmètre d'accès de chaque rôle. Statistics ne fournit aucun service métier.


## Addendum Localization — 7 décembre 2026

Localization possède Address/Country, AddressService et CheckoutAddressSnapshotService. Les adresses n'acceptent qu'un propriétaire User OU Cooperative ; les triggers MySQL et index uniques garantissent la contrainte physique. Les services écriture imposent MA actif, allowlist stricte des champs, policy, transactions, verrouillage du propriétaire et Audit. Checkout expose une liste et un snapshot client validé à Sales/Orders ; la commande conserve le snapshot, pas une relation vivante. Les migrations restent dans database/migrations ; la migration 2026_11_17_000001 est volontairement irréversible. Voir les deux documents propriétaires Localization pour quotas, suppression/restauration et limites V1.


## Addendum Catalog — 7 décembre 2026

Catalog possède les catalogues par coopérative et le pivot catalog_product ; les produits restent propriétaires de Products. Les interfaces Root et back-office partagent CatalogService mais conservent contrôleurs/vues/Policies d'accès distincts. Ajout de produit limité aux produits actifs de la même coopérative et aux catalogues actifs ; retrait ne supprime jamais Product. Suppression logique de Catalog conserve les pivots. Le PDF est un export réservé Root/super_admin. Catalog ne possède pas de champ de traduction. Voir docs/domains/catalog/CATALOG_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Categories — 7 décembre 2026

Categories possède la taxonomie globale et locale, hiérarchie parent/enfant et pivots category_product. Les catégories globales sont Root-managed ; catégories locales accessibles selon permission et périmètre coopératif. Une catégorie globale peut être parent d'une catégorie locale ; une catégorie locale ne peut avoir pour parent qu'une catégorie globale ou locale de la même coopérative. Suppression de branche détache les pivots et désactive les produits sans catégorie active ; suppression globale préserve les sous-arbres locaux en les détachant du parent global. Le back-office local accepte translations AR/EN ; les contrôleurs Root global/local ne les acceptent pas encore. Voir docs/domains/categories/CATEGORIES_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Products — 7 décembre 2026

Products possède Product, ProductVariant et ProductUnit ; Catalog/ Categories ne sont que des associations de regroupement. Le contrat CheckoutCatalog est fourni par ProductService. Inventory consomme InventoryStockableData et StockUnitChangeGuard : quantités de pièces en ledger u, unité commerciale/référence par pièce. Sales consomme CheckoutProductData et Order persiste les snapshots. Media fournit les images via relations polymorphiques. Storefront filtre produits actifs, coopératives actives et approuvées Root, unité/prix disponibles et variantes vendables. Voir docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Identity — frontières et compte transporteur — 7 décembre 2026

Identity possède User, rôles/permissions, authentification, sessions, devices, tokens, invitations, reset, profils et statut. Cooperatives fournit les statuts/affectations ; Localization possède les adresses ; Audit reçoit les traces ; Media fournit les images privées ; Delivery provisionne le compte carrier et son enregistrement métier dans la même transaction. Le chemin UserManagement générique ne doit pas créer de carrier sans DeliveryCarrier. Root et super_admin ont des périmètres différents ; cooperative_admin n'a pas de gestion de comptes exposée.


## Addendum Orders — 7 décembre 2026

Orders possède Order, CooperativeOrder, OrderItem, OrderStatusHistory, OrderSafetyHold et le cycle de vie commercial. Sales délègue par OrderCheckoutCreator ; Inventory par InventoryReservationManager/OrderSafetyHoldManager/InventoryDomainEvent ; Delivery par ReadyForShipmentSuborderReader et OrderDeliveryStatusUpdater ; Finance par CooperativeOrderConfirmedForInvoicing, CooperativeOrderCancelled et snapshot reader. Les événements de prêt à expédier et notifications de fulfillment partent après commit. OrderChangeProposal et RETURNED sont des structures non livrées comme workflow. TVA reste à 0 côté OrderItem. Voir docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md.


## Addendum Delivery — 7 décembre 2026

Delivery possède le devis, le carrier global, les missions, événements shipment et flux COD. Orders émet CooperativeOrderReadyForShipment après commit ; Delivery crée une mission par sous-commande et affecte automatiquement le carrier global. À picking, Inventory consomme la réservation et Orders passe shipped. À livraison COD exacte, Orders passe delivered et DeliveryCodCollected est émis après commit vers Finance. Orders fournit les sous-commandes prêtes et l'updater de statuts ; Identity provisionne le compte carrier. Voir DELIVERY_V1_IMPLEMENTATION_AUDIT.md.
