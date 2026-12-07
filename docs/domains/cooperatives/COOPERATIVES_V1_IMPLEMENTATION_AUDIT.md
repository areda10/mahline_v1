# Cooperatives V1 — audit d'implémentation

- Branche auditée : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie du code et des liaisons ; recette navigateur et revue exhaustive des 18 fichiers PHP/36 tests non certifiées
- Domaine propriétaire : Cooperatives

## 1. Sources de vérité

Cet audit a été établi à partir des fichiers du domaine, des migrations globales, des providers, des tests Framework/Feature et des liaisons Identity, Localization, Audit, Products et Media. Les règles ci-dessous décrivent le code observé ; une présence dans un test ne prouve pas que le test a été exécuté localement.

Fichiers de référence :
- app/Domains/Cooperatives/Models/Cooperative.php
- app/Domains/Cooperatives/Models/CooperativeSettings.php
- app/Domains/Cooperatives/Enums/CooperativeStatus.php
- app/Domains/Cooperatives/Policies/CooperativePolicy.php
- app/Domains/Cooperatives/Services/CooperativeService.php
- app/Domains/Cooperatives/Services/CooperativeMarketplacePublicationService.php
- app/Domains/Cooperatives/Providers/CooperativesServiceProvider.php
- bootstrap/providers.php

## 2. Responsabilités réellement présentes

Cooperatives possède l'entité Cooperative, son statut, les paramètres de coopérative, les règles de visibilité par rôle/périmètre, les workflows de création/modification/cycle de vie, et l'état d'approbation de publication marketplace.

Le domaine ne possède pas les données d'adresse, d'utilisateur, de produit, de média ni d'affectation des super administrateurs :
- Localization possède les adresses et fournit CooperativeAddressManager ;
- Identity possède User, les sessions/tokens et la table d'affectation super_admin_cooperative ;
- Products possède Product ; Cooperative expose une relation Eloquent vers Product ;
- Media possède les médias et les politiques de fichiers ;
- Audit possède AuditWriter et les événements persistés.

## 3. Modèle et stockage observés

### Cooperative

Table cooperatives :
- ULID primaire ;
- name, rib, tax_id nullable, phone, email, rc nullable, ice ;
- status avec défaut pending ;
- colonnes d'acteur d'audit, timestamps, soft delete ;
- marketplace_published_at nullable et marketplace_published_by nullable ajoutés par migration dédiée.

Le modèle caste status en CooperativeStatus, translations en array et les dates de publication en datetime. Il expose notamment products/activeProducts, settings, address, users, cooperativeAdmins, members, superAdmins, media, logo, photos et documents.

### CooperativeSettings

Table cooperative_settings, relation 1–1 avec Cooperative, contrainte unique sur cooperative_id. Les paramètres persistés comprennent currency, locale, timezone, order_prefix, invoice_prefix, default_tax_rate, prices_include_tax et les préférences notify_new_order, notify_order_status, notify_low_stock.

### Liaisons de stockage

- users.cooperative_id est une FK nullable vers cooperatives ;
- super_admin_cooperative relie super_admin_id et cooperative_id ; une coopérative ne peut être affectée qu'à un seul super_admin selon l'index unique ;
- addresses porte cooperative_id et l'adresse est créée/modifiée via Localization ;
- products.cooperative_id relie le catalogue produit à sa coopérative ;
- marketplace_published_by référence users avec nullOnDelete.

Les migrations Cooperative sont actuellement sous database/migrations et non sous app/Domains/Cooperatives/Database/Migrations. C'est l'organisation réellement observée, à conserver tant qu'une migration structurante n'a pas été décidée et testée ; ne pas déplacer les migrations exécutées.

## 4. Statuts et cycle de vie

L'Enum App\Domains\Cooperatives\Enums\CooperativeStatus contient exactement :
- pending
- active
- suspended
- inactive
- archived

Création : le service initialise le statut à pending lorsque l'appelant n'en fournit pas. Les attributs de création sont filtrés ; address_id est explicitement interdit, l'adresse doit passer par le contrat Localization.

Transitions permises par CooperativeService :
- pending → active ou archived ;
- active → inactive ou suspended ;
- suspended → active, inactive ou archived ;
- inactive → active ou archived ;
- archived → aucune transition ordinaire ; une réactivation contrôlée par super_admin_root ou super_admin affecté peut cibler active ou inactive.

Seuls super_admin_root et super_admin peuvent modifier le statut. La coopérative est verrouillée dans une transaction, la transition est auditée, et toute sortie de active retire la publication marketplace et déclenche la révocation des sessions Web et API Tokens des comptes cooperative_admin/user de cette coopérative. Les statuts des comptes membres ne sont pas changés par cette révocation.

Suppression logique : le service retire la publication, révoque les accès des membres, supprime logiquement les adresses coopératives via Localization, renseigne deleted_by, supprime logiquement Cooperative et écrit Audit. La restauration est Root-only ; elle restaure l'entité et les adresses selon le workflow Localization. Elle ne restaure pas les anciennes sessions/tokens ni la publication marketplace.

## 5. Autorisations observées

| Rôle | Portée observée |
|---|---|
| super_admin_root | Consultation globale, création, modification, suppression/restauration et approbation marketplace selon permissions/workflows Root |
| super_admin | Consultation des coopératives affectées, création dans son périmètre, modification et transitions de statut dans son périmètre ; la création déclenche l'affectation via l'événement CooperativeCreatedV1 |
| cooperative_admin | Consultation et modification de sa propre coopérative ; le service limite les champs à phone/email et l'adresse est traitée via Localization |
| user | Consultation de sa propre coopérative si autorisé ; pas de création, suppression ou transition de statut |
| customer / delivery_carrier | Pas de portée de gestion coopérative définie dans CooperativePolicy |

La Policy applique à la fois l'état autorisé du compte, les rôles, les permissions et le périmètre. Les règles de statut sont revalidées dans CooperativeService et non confiées uniquement à l'interface.

## 6. Publication marketplace

Le statut active ne publie pas automatiquement la coopérative. Seul super_admin_root peut publier/dépublier. Le service :
- verrouille la coopérative dans une transaction ;
- refuse la publication si status n'est pas active ;
- rend les répétitions idempotentes ;
- conserve published_at et published_by ;
- enregistre cooperatives.marketplace_published / cooperatives.marketplace_unpublished ;
- retire automatiquement l'approbation en cas de statut non actif ou suppression.

La visibilité publique doit être filtrée à la fois dans les pages, les fiches produit, les catégories, le panier et les checkouts ; la validation serveur reste nécessaire même si les contrôles UI existent. Le détail de ces surfaces reste dans docs/marketplace/COOPERATIVE_MARKETPLACE_PUBLICATION.md.

## 7. Liaisons et contrats inter-domaines

| Sens | Contrat / mécanisme | Responsabilité |
|---|---|---|
| Cooperatives → Localization | CooperativeAddressManager | Création, mise à jour, suppression logique et restauration d'adresse |
| Cooperatives → Audit | AuditWriter + AuditEntryDTO | Tracer création, mise à jour, statut, suppression, restauration et publication |
| Cooperatives → Identity | CooperativeMemberAccessRevoker | Demander la révocation des accès membres ; l'implémentation appartient à Identity |
| Identity → Cooperatives | CooperativeIdentityReference | Existence, nom affiché et verrouillage d'une coopérative |
| Identity → Cooperatives | CooperativeCreatedV1 | Événement versionné consommé pour affecter le super_admin créateur |
| Products → Cooperatives | FK et relation Cooperative::products | Rattacher les produits à leur coopérative |
| Media → Cooperative | relation polymorphique | Logo, photos et documents de la coopérative |

Le provider Cooperatives lie CooperativeIdentityReference, CooperativeNameReader, CooperativeStatusReader et CooperativeAddressOwnerGateway, et enregistre CooperativePolicy. Identity lie l'implémentation de CooperativeMemberAccessRevoker et consomme l'événement CooperativeCreatedV1. Ces liaisons doivent rester fondées sur les contrats et ne pas conduire à des écritures directes non contrôlées dans les tables d'un autre domaine.

## 8. Interface et tests présents

Le dépôt contient les vues back-office de coopérative, les vues Root de gestion coopérative, les espaces d'affectation des super_admin et le workspace Root de publication marketplace. Les contrôleurs de gestion sont répartis entre Cooperatives et Identity/SuperAdminRoot ; cette séparation de namespace est intentionnelle dans l'organisation actuelle.

L'arbre Git contient 36 fichiers de tests dont le nom ou le chemin mentionne Cooperative, notamment :
- tests/Framework/Domains/Cooperatives : modèles, relations, factories, policy, services, statut ;
- tests/Feature/Domains/Cooperatives : contrôleur et accès ;
- tests/Framework/Database/Migrations : migrations Cooperative/settings/affectations ;
- tests/Feature/Domains/Identity/UserManagement : affectations super_admin ;
- tests transversaux Products, Orders et accès aux ressources.

La suite complète php artisan test a été rapportée verte par l'utilisateur le 7 décembre 2026, avant les derniers changements Identity. Ce rapport ne certifie pas une nouvelle exécution des tests Cooperative après les commits de cette passe.

## 9. Écarts et contrôles encore nécessaires

1. Les migrations restent dans database/migrations ; vérifier leur ordre et leurs rollback sur une base MySQL jetable, sans déplacer les migrations déjà exécutées.
2. Vérifier le parcours UI de création, modification, affectation, statut, suppression/restauration et publication pour Root, super_admin et cooperative_admin.
3. Vérifier l'écran et les workflows de CooperativeSettings : modèle, migration et factory existent ; l'existence d'une interface CRUD complète n'est pas établie par les fichiers audités ici.
4. Contrôler l'intégrité de l'affectation unique super_admin_cooperative et les scénarios de réaffectation/suppression d'un super_admin.
5. Cartographier tous les contrôles de publication dans Catalog/Categories/Products/Sales/Orders, y compris les lectures directes et les commandes déjà en cours.
6. Vérifier les transactions imbriquées Cooperative + Localization + Identity + Audit et les comportements de rollback en cas d'échec de l'adresse, de révocation ou d'audit.
7. Vérifier les règles de visibilité du modèle scopeVisibleTo contre chaque route qui l'utilise ; ne pas supposer que ce scope protège les parcours publics.
8. Réexaminer les imports Eloquent croisés Cooperative → Products, Media, Localization, Identity ; documenter leur justification et l'API de lecture préférée.

## 10. Nettoyage documentaire

Le domaine Cooperatives n'avait pas de dossier documentaire dédié dans docs/domains au HEAD audité. Le présent rapport devient la référence d'implémentation ; docs/marketplace/COOPERATIVE_MARKETPLACE_PUBLICATION.md reste la spécification ciblée de publication. Les règles de permissions Identity et d'adresses Localization restent dans leurs documents propriétaires : ne pas les recopier intégralement ici.

Aucune classe, méthode, migration ou table n'a été supprimée dans cette passe.
