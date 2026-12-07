# MAHLINE V7.0 — feuille de route actuelle des domaines

- Branche : feature/Marketplace
- HEAD du snapshot de code audité après le lot Inventory/Products : 89666ac669a319c7d5026981f436bc1917438c02 (commits suivants documentaires uniquement)
- Date : 7 décembre 2026
- Arbre Git : 1 671 entrées, 170 fichiers Markdown
- Portée : synthèse d'état et index ; les rapports par domaine restent les références détaillées.

## 1. Statut des domaines

| Domaine | Code PHP | Tests sous tests/.../Domains | État observé | Priorité restante |
|---|---:|---:|---|---|
| Identity | 123 | 75 | Auth, comptes, rôles, sessions, devices, tokens, invitations, profil/customer et sécurité ; création carrier liée à Delivery | Réconcilier service/policy cooperative_admin, routes user management, migrations MySQL et QA rôle par rôle |
| Cooperatives | 18 | 13 | CRUD, statuts, affectations, adresses, publication Root ; révocation des sessions/tokens membres | Recette cycle de vie, Settings CRUD absent, dédoublonner validations des deux contrôleurs sans fusionner leurs périmètres |
| Localization | 16 | 10 | Country/Address, quotas, ownership gateway, audit, snapshot checkout ; triggers et index MySQL | QA adresses multi-rôles, concurrence setPrimary/delete/restore, validation MySQL réelle, audit i18n séparé |
| Catalog | 8 | 10 | Catalogue par coopérative, pivot produits, slug actif unique, audit, PDF | QA deux espaces, collisions MySQL, workflow restore absent, factorisation prudente des contrôleurs |
| Categories | 6 | 10 | Taxonomie globale/locale, hiérarchie mixte, traductions JSON, pivots et suppression de branches | Exposer translations sur Root global/local, tests MySQL, factorisation prudente des validateurs |
| Products | 16 | 27 | Produits simples/variants, unités, prix, références, checkout ; unité de contenu modifiable après stock sans conversion | Exécuter tests changement unit_id/reference_value ; QA storefront/stock |
| Media | 25 | 12 | Fichiers polymorphiques, streaming public/privé, dérivés GD, incidents Root, rétention/purge | QA VPS/disques, scheduler, GD/EXIF, reprise purge, workflow assignation incident absent, antivirus et vidéo V2 |
| Inventory | 78 | 15 | Stocks en pièces, disponibilité centralisée availablePieces(), mouvements, réservations, quarantaine, comptages, seuils, outbox | MySQL vierge/rollback, concurrence PCNTL, QA UI/Delivery |
| Sales | 15 | 5 | Paniers invité/customer/direct, fusion, version optimiste, snapshots, acceptation des changements, checkout idempotent | QA parcours client, retries concurrence MySQL, politique de purge paniers/tentatives absente |
| Orders | 54 | 8 | Commandes/sous-commandes, agrégation statuts, réservation à confirmation, holds, escalades, annulation Root/client | QA délais H+12/H+24, holds, COD, TVA et transactions Inventory/Delivery/Finance ; proposals V2 |
| Delivery | 17 | 4 | Transporteur global, missions, prise en charge, livraison COD | Recette terrain, réconciliation et panne événement |
| Finance | 22 | 2 | Factures immuables par sous-commande, PDF, reçus COD partiels/finals et allocations, dispatch email/notification | QA TVA, retry dispatch markers, PDF reçus absent, intégrité MySQL et accès rôles |
| Audit | 11 | 2 | Événements append-only, chaîne SHA-256, triggers MySQL | Valider triggers MySQL, backup externe et alerte intégrité |
| Notifications | 1 | 2 | Centre des six rôles ; émission distribuée par domaines | Préférences, rétention, push/SMS non livrés |
| Dashboard | 2 | 1 | Back-office super_admin/cooperative_admin, espace user ; Root/Customer dans Identity ; Carrier dans Delivery | QA exhaustive liens/middleware, vues legacy, coûts requêtes ; customer/carrier tests Dashboard absents |
| Statistics | 0 | 0 | Aucun PHP métier ; README seulement | Développer KPI, agrégations, exports et historiques si requis |

Les nombres de tests comptent les fichiers PHP sous tests/ qui contiennent le chemin /Domains/<domaine>/ ; les tests transversaux portant un nom de domaine ne sont pas inclus.

## 2. Correctifs code ajoutés dans cette passe — tests locaux en attente

| Domaine | Correctif | Tests ajoutés/modifiés |
|---|---|---|
| Products | Bloquer séparément tout changement de unit_id après création d'un stock, même si reference_value reste identique | ProductServiceTest, ProductVariantServiceTest |
| Media | Aligner la diffusion publique des images sur le storefront : produit/coop active et marketplace approuvée ; catalogue non requis | MediaControllerTest |
| Identity | Profil personnel super_admin accepté conformément à UserPolicy | UserProfileControllerTest |
| Identity | Suppression du mot de passe temporaire partagé ; activation Root génère un secret aléatoire et envoie un lien reset individuel ; reset efface must_change_password | UserManagementControllerTest, PasswordResetServiceTest |

Ces correctifs sont publiés sur feature/Marketplace. Aucun résultat de test n'est revendiqué pour les nouveaux tests avant exécution dans Laragon.

## 3. Flux métier transversal

1. Products fournit les fiches, variantes, unités et prix.
2. Catalog/ Categories organisent les produits ; Cooperatives possède la publication marketplace.
3. Sales rafraîchit le panier, valide prix et adresse, pré-évalue Inventory et calcule le devis Delivery.
4. Orders crée la commande et les sous-commandes sans réserver le stock.
5. La confirmation coopérative réserve atomiquement Inventory.
6. La préparation mène à ready_for_shipment ; Delivery crée et affecte une mission au transporteur global.
7. La prise en charge consomme la réservation ; la livraison COD exacte marque la sous-commande delivered.
8. Finance crée le reçu partiel, puis le reçu final après traitement de toutes les sous-commandes.
9. Audit conserve les mutations sensibles ; Notifications expose le centre commun.

## 4. Fonctionnalités V2 / non livrées identifiées

- remplacements/réductions de ligne avec acceptation client et workflow OrderChangeProposal complet ;
- retours, refus de livraison, remboursements, avoirs et reversements coopératives ;
- multi-transporteurs, affectation par zone, géolocalisation et optimisation de tournée ;
- téléversement, conversion et diffusion vidéo ;
- moteur de statistiques/KPI, rapports analytiques et exports historiques ;
- préférences de notification, digest, SMS et push ;
- MFA/2FA, SSO, passkeys, SCIM ;
- comptabilité générale, rapprochement bancaire et paiement en ligne.

## 5. Validation de release

L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 avant les correctifs listés ci-dessus. À exécuter maintenant :
- tests ciblés Products, Media et Identity ;
- suite complète php artisan test ;
- vendor/bin/pint --test ;
- migrations MySQL vierge et rollback sur base jetable ;
- QA navigateur des six rôles et des flux checkout/commande/livraison/facturation ;
- SMTP, queues, tâches planifiées, backups et supervision sur VPS.

Ne jamais utiliser la base métier mahline pour tester un rollback destructif. Aucun merge vers main, tag ou release n'est autorisé sans accord explicite.

## 6. Références détaillées

- Architecture : docs/framework/ARCHITECTURE.md et docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md
- ADR : docs/architecture/decisions/README.md
- Audit fonctionnel SaaS : docs/audits/MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md
- Registre V1 : docs/FONCTIONNALITES_V1.md
- Nettoyage documentaire : docs/audits/MAHLINE_V1_RELEASE_DOCUMENTATION_CLEANUP_2026-12-07.md

Chaque domaine garde une seule référence d'implémentation détaillée ; les spécifications et décisions restent séparées par rôle.


## Addendum Foundation et Cooperatives — 7 décembre 2026

Foundation : audit des 15 classes PHP sous app/Core/Foundation ; plusieurs classes de base sont des squelettes, BaseModel autorise l'assignation massive et BaseRequest autorise par défaut. La sécurité doit rester portée par les classes concrètes.

Cooperatives : 18 fichiers PHP et 13 fichiers de tests dédiés ; statut pending/active/suspended/inactive/archived ; création super_admin auto-affectée via CooperativeCreatedV1 synchrone dans la transaction ; toute transition hors active dépublie et révoque les sessions/tokens des cooperative_admin/user ; UserStatus reste inchangé ; restauration Root ne restaure pas les accès ni la publication. CooperativeSettings CRUD et test MySQL de triggers restent à confirmer.

Le snapshot de code audité est 89666ac669a319c7d5026981f436bc1917438c02 ; les commits suivants ont consolidé la documentation uniquement. Le compte courant est de 170 fichiers Markdown et 1 671 entrées.


## Addendum Localization — 7 décembre 2026

Le rapport Localization couvre 16 fichiers PHP et 10 fichiers de tests dédiés. Les quotas sont customer 5, comptes internes 1, coopérative 1. Le schéma impose un propriétaire unique User/Cooperative et l'intégrité MySQL repose sur triggers, colonnes générées et index uniques. Le pays MA est le seul pays actif fourni par le seeder et accepté par les services d'écriture V1. La migration corrective de triggers est irréversible ; recette MySQL réelle et QA des snapshots checkout restent ouvertes.


## Addendum Categories — 7 décembre 2026

Audit de 6 fichiers PHP et 10 fichiers de tests dédiés. Catégories globales Root et locales par coopérative, hiérarchie, slug unique par périmètre, suppression de branches, détachement pivot et désactivation produit sans catégorie active. Correctif : Root local category controller transmet désormais l'acteur pour audit create/update/delete ; test ajouté. Tests locaux en attente. Traductions AR/EN des écrans Root et enforcement d'autorisation dans le service restent des points ouverts.


## Addendum Catalog — 7 décembre 2026

Audit de 8 fichiers PHP et 10 tests dédiés. Catalog CRUD et associations de produits par coopérative, slug unique, audit, PDF A4 des produits/variants actifs. Le soft delete conserve les pivots ; aucun restore/forceDelete complet n'est présent malgré les méthodes de Policy. PDF Root/super_admin seulement ; WebP converti si GD. Pas de champ translations sur Catalog. Tests MySQL/PDF avec et sans GD et QA des périmètres restent à confirmer.


## Addendum — Products / Inventory, quantités physiques — 7 décembre 2026

Le calcul de disponibilité des stocks est centralisé dans InventoryStock::availablePieces(). Les écrans Produits Root et back-office et InventoryStockQueryService utilisent désormais ce calcul entier. Les quantités physiques sont des pièces, pas des fractions de kg/g/ml ; la valeur de référence décrit le contenu commercial de la pièce et reste un entier positif pour toutes les unités V1.


### Addendum Products / Inventory — tests d'affichage — 7 décembre 2026

Les tableaux de produits Root et back-office coopératif sont maintenant couverts par des tests d'affichage en pièces entières. Le nouveau calcul InventoryStock::availablePieces() est la source commune. Le test de modèle Inventory couvre le calcul et le refus des fractions. Tests locaux à exécuter après pull.


### Addendum Inventory — précision interne et affichage

Les sorties utilisateur sont des entiers de pièces. Les modèles SQL DECIMAL(15,3) sont conservés pour compatibilité et certains services utilisent encore une arithmétique fixed-point millième, toujours validée comme multiple exact de 1000. Ce n'est pas une permission de fractionner les pièces. Le refactoring de ces helpers est un lot distinct après tests des workflows transactionnels.


## Addendum Media — opérations planifiées

Les trois commandes Media sont enregistrées dans routes/console.php : purge expirée à 02:00, nettoyage orphelins à 02:30, vérification intégrité Audit à 03:00. Leur présence dans le code ne prouve pas que le cron/scheduler de production tourne. 25 fichiers PHP et 12 fichiers de tests sont présents dans le domaine Media ; vidéo reste validation isolée.


## Addendum Sales — 7 décembre 2026

Sales : 15 fichiers PHP et 5 fichiers de tests dédiés. Correctif sécurité : le refresh des paniers directs est désormais précédé d'un contrôle de propriétaire sous verrou dans SalesCartService, utilisé par preview et confirm. Un test prouve qu'un autre customer obtient 404 sans modifier le prix/snapshot du panier. Les quantités sont des entiers 1–100. Pas de job de purge panier/checkout attempt identifié ; rétention à décider. Tests locaux en attente.


## Addendum Orders — agrégation de sécurité

Orders contient maintenant 6 fichiers de tests dédiés (dont OrderSafetyHoldServiceTest). L'agrégation parent est centralisée ; l'annulation sécurité d'une sous-commande ne peut plus écraser un état expédié/livré par PARTIALLY_CANCELLED à cause d'un algorithme incomplet. Les tests du correctif sont à exécuter localement.


### Addendum Localization — 7 décembre 2026

Le rapport propriétaire Localization est synchronisé avec AddressService et les consommateurs Sales/Orders : 5 adresses actives customer, 1 autres comptes, 1 coopérative ; adresse marocaine MA ; ownership exclusif ; snapshot checkout copié dans la commande ; migrations MySQL à triggers irréversibles. Les tests MySQL et la QA navigateur restent ouverts.


## Addendum Orders — cancellation

Le domaine Orders compte désormais 7 fichiers de tests dédiés. Les annulations Customer, Root et Safety partagent le même service d'annulation des lignes et le même recalcul des totaux. Root et Safety publient l'événement Finance après commit et notifient le client. Tests ajoutés pour les workflows Root et Safety ; exécution locale en attente.


### Addendum Catalog — 7 décembre 2026

Catalog est couvert par 8 fichiers PHP et 10 tests dédiés. La gestion back-office et Root est livrée avec vues, CRUD logique, association/retrait de produits et export PDF. Les catalogues eux-mêmes ne sont pas traduits ; le workflow restore/forceDelete n'est pas exposé. Les contrôleurs de deux espaces ont des validations proches à factoriser prudemment.


### Addendum Categories — 7 décembre 2026

Categories compte 6 fichiers PHP et 10 tests dédiés. Le service gère les catégories globales/locales, la hiérarchie, les slugs uniques par périmètre et les suppressions de branches avec préservation des sous-arbres locaux. Il détache les pivots et désactive les produits sans catégorie active. Le formulaire local accepte translations.ar/en ; les formulaires Root ne les exposent pas encore. Les contrôleurs restent séparés par périmètre.


### Addendum Products — changement d'unité — 7 décembre 2026

Le code permet désormais de modifier l'unité commerciale d'un produit simple ou d'une variante même si le stock existe ; aucune conversion de pièces n'est faite. La valeur de référence reste verrouillée après stock. Les tests ProductInventoryUnitGuardTest ont été alignés sur le ledger u ; exécution locale en attente.


### Addendum Media — 7 décembre 2026

Media possède 25 fichiers PHP et 12 tests dédiés. Routes publiques/privées, uploads, dérivés, incidents Root, export CSV, purge et protection énumération sont documentés. Le workflow d'affectation incident n'est pas exposé malgré assigned_to ; le validateur vidéo ne constitue pas un upload vidéo ; antivirus absent. Vérification VPS/scheduler/GD/EXIF reste ouverte.


### Addendum Inventory/Products — unité — 7 décembre 2026

L'unité commerciale de contenu est modifiable après stock sans conversion ; le registre physique demeure en pièces `u`. La valeur de référence reste verrouillée. Le contrat StockUnitChangeGuard ne doit plus être décrit comme un verrouillage de unit_id.


### Addendum Sales — 7 décembre 2026

Sales est couvert par 15 fichiers PHP, 5 tests Feature et 5 migrations. Les parcours panier invité/customer/direct, snapshots, acceptation hausse prix/changement commercial, baisse de prix automatique, preview disponibilité, exclusions par coopérative et confirmation idempotente sont présents. Aucun job de purge des paniers/tentatives n'a été identifié.


## Addendum Delivery — 7 décembre 2026

Delivery : 17 fichiers PHP et 4 fichiers de tests dédiés. COD carrier et Root sont maintenant émis après commit par DeliveryMissionService, avec replay idempotent ; le contrôleur ne dispatch plus directement. Root peut confirmer livraison et COD via route/formulaire. Les transitions Delivery vérifient les holds actifs ; la réconciliation exclut les sous-commandes bloquées. Le mot de passe transporteur reste transmis manuellement ; réaffectation et multi-transporteurs non livrés.


## Addendum tests — Orders / Delivery — 7 décembre 2026

Orders compte maintenant 8 fichiers de tests dédiés (agrégation safety, annulation Root, blocage hold avant expédition) ; Delivery compte 4 fichiers (COD Root, COD carrier, notification routing, flat rate). Les tests ajoutés après la dernière suite complète rapportée verte restent à exécuter localement.


### Addendum Orders — 7 décembre 2026

Orders compte 54 fichiers PHP, 6 migrations d'évolution et 8 tests Feature. Les statuts sont agrégés, la réponse coopérative est H+12, Root est notifié à H+24, les réservations Inventory sont atomiques, et un hold actif bloque l'expédition. Les propositions de réduction/remplacement ont modèle/enums seulement, sans service/route ; la TVA n'est pas ventilée par OrderCreationService (tax_rate/tax_amount à zéro).


### Addendum Delivery — 7 décembre 2026

Delivery compte 17 fichiers PHP, 1 migration et 4 tests Feature. Le transporteur global unique reçoit automatiquement toutes les missions éligibles ; une réconciliation récupère les missions prêtes manquantes. Picking consomme Inventory et passe Orders à shipped ; COD exact marque delivered et émet l'événement Finance après commit. L'index déclenche actuellement la réconciliation en lecture ; à déplacer vers un job. Pas de workflow de réaffectation transporteur.


### Addendum Finance — 7 décembre 2026

Finance compte 22 fichiers PHP, 4 migrations et 2 tests Feature. Facture par sous-commande confirmée, numérotation annuelle coopérative, reçu COD partiel par livraison, final après décisions/annulations et notifications/email. Les reçus COD n'ont pas de PDF ; la TVA est à zéro dans les snapshots Orders ; le listener IssueInvoiceForConfirmedSuborder n'est pas enregistré ; la reprise dispatch email/notification mérite un état de dispatch plus robuste.


## Addendum Finance — 7 décembre 2026

Finance : 22 fichiers PHP, 4 migrations et 2 fichiers de tests Feature. Finalisation COD verrouillée par Order ; notification facture atomique avec son marker ; email facture localisé fr/ar/en ; factures affichent les quantités physiques en pièces et la référence commerciale séparément. Les dispatch markers email restent à renforcer par un outbox/retry. TVA toujours 0 ; comptabilité/avoirs/paiements non livrés.


### Addendum Dashboard — 7 décembre 2026

Dashboard a 2 contrôleurs PHP et 1 fichier de tests (16 méthodes). Les espaces Root, Customer et Carrier appartiennent respectivement à Identity, Identity et Delivery. Une action Root d'entête en double a été consolidée ; le template `backoffice/dashboard.blade.php` reste candidat legacy à conserver jusqu'au scan de références.


### Addendum Statistics — 7 décembre 2026

Le domaine Statistics contient uniquement un README et une spécification de proposition. Aucun PHP métier, migration, provider, route, test, projection ou consommateur d'événements. Les compteurs affichés par Dashboard sont calculés directement par les contrôleurs Root/back-office et ne constituent pas une implémentation analytique.


## Addendum Localization — 7 décembre 2026

Le domaine est limité à Country/Address et au carnet marocain V1 ; ce n'est pas un moteur complet de langues/devises/fuseaux horaires. 10 fichiers de tests sont dans le sous-arbre dédié. La migration MySQL 2026_11_17_000001 est irréversible ; le test de migration et les triggers doivent être validés sur MySQL jetable. Les 13 tests précédemment annoncés comprenaient trois tests transversaux hors du dossier Localization.


## Addendum Catalog — 7 décembre 2026

8 fichiers PHP et 10 tests dédiés. Le même service est utilisé par les contrôleurs Root et back-office. Catalog n'est pas traduit malgré la migration de traductions des produits/categories/cooperatives. La suppression logique conserve les pivots ; le PDF lit les produits/variantes actifs et les médias locaux. Les contrôles de concurrence des slugs et le QA navigateur restent ouverts.


## Addendum Categories — 7 décembre 2026

La suppression d'une branche locale supprime logiquement la sous-branche, détache les produits et désactive ceux sans catégorie active. La suppression d'une branche globale préserve les branches locales enfants en supprimant leur parent_id, puis détache les produits globaux et désactive ceux devenus sans catégorie active. Le back-office local accepte translations.ar/en ; les formulaires Root global/local n'exposent pas encore ces champs. Les migrations calculées et collisions de slug nécessitent validation MySQL.


## Addendum Products — 7 décembre 2026

Le type simple/variant est immuable. Les produits variant ont au moins une variante, et le parent ne porte pas de prix/unité/référence. Les valeurs de référence sont entières strictement positives pour les cinq unités ; le stock reste en pièces. Le changement d'unité n'effectue aucune conversion ; la référence reste verrouillée après stock. La publication storefront exige coopérative active et approuvée Root, produit actif et conditionnement vendable.


## Addendum Media — 7 décembre 2026

Media est documenté dans docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md. Le validateur vidéo n'est pas un workflow vidéo complet. L'interface incidents ne permet pas encore d'affecter un incident malgré les colonnes/relation d'assignee. Scheduler et capacités GD/EXIF/FFprobe sont à valider sur VPS.


## Addendum Sales — 7 décembre 2026

Sales possède les paniers guest/customer/direct, les lignes, snapshots/fingerprints et tentatives d'idempotence. Checkout standard/direct est réservé au rôle customer. Les quantités sont entières 1–100 malgré DECIMAL(15,3) technique. Preview ne réserve pas ; la confirmation transmet à Orders et seule la confirmation coopérative déclenche Inventory. Aucun job de purge des paniers/tentatives n'est présent.


### Addendum Identity — 7 décembre 2026

Identity a 123 fichiers PHP et 75 tests dédiés. Les règles de sessions multiples, timeout par rôle, avertissement 120 s, device trust, password history, invitations/reset hashés et self-service sont alignées avec le code. Le chemin générique Root de création delivery_carrier a été retiré pour éviter un User sans DeliveryCarrier ; la création carrier passe par le domaine Delivery.


## Addendum Orders — 7 décembre 2026

54 fichiers PHP et 8 tests Feature dédiés. OrderChangeProposal/RETURNED ne constituent pas des parcours V1. La TVA est initialisée à zéro et n'est pas calculée dans Orders. Les transitions ready_for_shipment et notifications de fulfillment sont émises après commit ; Delivery pilote shipped/delivered et COD, Finance consomme snapshots/événements.


## Addendum Delivery — 7 décembre 2026

La V1 est un workflow interne à transporteur global unique : création/affectation automatique mission, picking avec consommation Inventory, livraison COD exacte, fait après commit vers Finance. La réconciliation s'exécute à l'ouverture de l'index transporteur ; déplacement vers scheduler recommandé. Les preuves photo, retours, multi-transporteurs et intégrations externes sont non livrés.
