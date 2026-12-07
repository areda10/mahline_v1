# MAHLINE — DOMAIN BOUNDARIES

**Version:** 1.1
**Status:** Proposed for Freeze
**Project:** MAHLINE_v1

---

## 1. Purpose

This document defines the official boundaries, responsibilities, ownership rules, and dependency rules of the MAHLINE application domains.

Its purpose is to prevent:

* duplicated business logic;
* misplaced models;
* circular dependencies;
* uncontrolled coupling between domains;
* progressive corruption of the architecture.

This document must be considered a mandatory architectural reference for all future development.

---

# 2. Architectural Layers

MAHLINE is organized into four principal levels:

```text
Core
  ↓
Shared
  ↓
Domains
  ↓
HTTP / Application entry points
```

Each level has a specific responsibility.

---

# 3. Core

## Responsibility

`Core` contains framework-level and technical foundations that are not specific to one business domain.

Examples:

```text
BaseModel
BaseService
BaseAction
BaseDTO
BaseRequest
BaseResource
BasePolicy
BaseException
BaseValueObject

Database helpers
Database macros
Foundation enums
Security infrastructure
Generic contracts
Generic traits
```

## Core MUST NOT contain

Business concepts such as:

```text
Product
Order
Cooperative
Invoice
Customer
Payment
```

Business rules belong to Domains.

---

# 4. Shared

## Responsibility

`Shared` contains reusable components that are genuinely shared by multiple business domains.

Examples may include:

```text
Shared Traits
Shared Value Objects
Shared Validators
Shared Rules
Shared Collections
Shared Casts
Shared generic enums
```

A component belongs in `Shared` only when at least two domains genuinely require it.

## Rule

Do not use `Shared` as a second `Core`.

If a component is technical infrastructure:

```text
Core
```

If it is a reusable business concept shared by several domains:

```text
Shared
```

If it belongs specifically to one business domain:

```text
Domain
```

---

# 5. Identity

```text
app/Domains/Identity/
```

## Responsibility

Identity owns the identity and access lifecycle of application users.

## Owned concepts

```text
User
UserStatus
Authentication
AuthenticationSession
LoginHistory
Roles
Permissions
UserRoles
API Tokens
Browser / Device authentication context
Password management
```

## Identity owns

```text
users
authentication_sessions
login_histories
roles
permissions
role_permissions
user_roles
api_tokens
```

as defined by the approved Identity specifications.

## Identity MUST NOT own

```text
Product
Order
Invoice
Payment
Cooperative
Stock
CMS content
```

---

# 6. Localization

```text
app/Domains/Localization/
```

## Responsibility

Localization owns global geographic, linguistic, monetary and timezone reference data.

## Owned concepts

```text
Country
Language
Currency
Timezone
Address
```

## Owned tables

Expected initial scope:

```text
countries
languages
currencies
timezones
addresses
```

## Consumers

Localization may be used by:

```text
Identity
Cooperative
Sales
Finance
CMS
```

Localization must remain independent from those domains.

---

# 7. Cooperative

```text
app/Domains/Cooperative/
```

## Responsibility

Cooperative represents the organizations that sell products through MAHLINE.

## Owned concepts

```text
Cooperative
CooperativeStatus
CooperativeProfile
CooperativeUser relationship
Cooperative documents
```

depending on the approved functional specification.

## Cooperative owns

```text
cooperatives
```

and other cooperative-specific tables approved by its specification.

## Cooperative MUST NOT own

```text
products
orders
payments
invoices
inventory
```

These belong to their respective domains.

## Fundamental relationship

```text
Cooperative
     │
     └── Product ownership
```

Catalog owns the Product entity.

Cooperative owns the Cooperative entity.

---

# 8. Catalog

```text
app/Domains/Catalog/
```

## Responsibility

Catalog owns the commercial product catalog.

## Owned concepts

```text
Product
ProductVariant
Category
Attribute
AttributeValue
Brand
Collection
ProductPrice
ProductStatus
```

according to the approved Catalog specification.

## Catalog owns

Expected tables:

```text
products
product_variants
categories
attributes
attribute_values
product_attributes
product_media
```

Additional tables require architectural approval.

## Relationship with Cooperative

A product may belong to a cooperative.

However:

```text
Catalog owns Product.
Cooperative owns Cooperative.
```

Neither domain absorbs the other.

---

# 9. Inventory

```text
app/Domains/Inventory/
```

## Responsibility

Inventory owns physical stock and stock movements.

## Owned concepts

```text
Inventory
InventoryItem
StockMovement
StockReservation
Warehouse
InventoryAdjustment
```

where applicable.

## Inventory owns

Expected tables:

```text
inventories
inventory_items
inventory_movements
stock_reservations
warehouses
```

## Rule

Catalog defines what a product is.

Inventory defines how many units are available.

Therefore:

```text
Catalog → Product
Inventory → Stock
```

Inventory MUST NOT duplicate product definitions.

---

# 10. Sales

```text
app/Domains/Sales/
```

## Responsibility

Sales owns the customer purchasing lifecycle.

## Owned concepts

```text
Customer
Cart
CartItem
Order
OrderItem
OrderStatus
Delivery
DeliveryStatus
```

as defined by the approved Sales specification.

## Sales owns

Expected tables:

```text
customers
carts
cart_items
orders
order_items
deliveries
```

Additional tables require specification approval.

---

# 11. Multi-Cooperative Order Rule

MAHLINE is a marketplace.

One customer order may contain products belonging to multiple cooperatives.

Example:

```text
Order #1001

Cooperative A
 ├── Product A1
 └── Product A2

Cooperative B
 ├── Product B1
 └── Product B2
```

The architecture MUST support this scenario.

The final implementation must define a stable concept for cooperative-level order segmentation before the Sales database is frozen.

Possible implementation concepts include:

```text
Order
 ├── Order
 └── CooperativeOrder / SubOrder
```

The final name must be determined by the Sales specification.

---

# 12. Finance

```text
app/Domains/Finance/
```

## Responsibility

Finance owns monetary transactions and financial documents.

## Owned concepts

```text
Invoice
InvoiceItem
Payment
PaymentTransaction
Refund
Commission
Payout
FinancialTransaction
```

as defined by the approved Finance specification.

## Finance owns

Expected scope:

```text
invoices
invoice_items
payments
payment_transactions
refunds
commissions
payouts
financial_transactions
```

---

# 13. MAHLINE Billing Rule

MAHLINE requires two financial perspectives:

```text
Customer
    ↓
Customer Invoice
```

and:

```text
Cooperative
    ↓
Cooperative Invoice
```

For a multi-cooperative order:

```text
Order
 ├── Customer financial document
 ├── Cooperative A financial document
 └── Cooperative B financial document
```

The exact document model must be defined in the Finance specification before implementation.

---

# 14. Commission

Marketplace commission belongs to:

```text
Finance
```

It must NOT be implemented inside:

```text
Catalog
Sales
Cooperative
```

Conceptually:

```text
Customer payment
       ↓
Gross amount
       ↓
Commission calculation
       ↓
MAHLINE share
       ↓
Cooperative share
```

The financial calculation rules must be defined in Finance.

---

# 15. Communication

```text
app/Domains/Communication/
```

## Responsibility

Communication owns outbound communication.

## Owned concepts

```text
Email
Notification
Message
Template
DeliveryLog
```

where applicable.

Communication handles:

```text
Email delivery
Notifications
Communication templates
Queue-based communication
Delivery tracking
```

Communication MUST NOT own the business entity that triggered the communication.

Example:

```text
Finance
   ↓
Invoice generated
   ↓
Communication
   ↓
Invoice email sent
```

---

# 16. Media

```text
app/Domains/Media/
```

## Responsibility

Media owns files and media assets used by multiple domains.

Examples:

```text
Product images
Cooperative documents
CMS images
Marketing media
```

## Rule

Catalog MUST NOT implement its own independent media storage system.

CMS MUST NOT implement another independent media storage system.

Instead:

```text
Catalog ─────┐
Cooperative ─┼──→ Media
CMS ─────────┘
```

Media owns the media asset.

The consuming domain owns the business meaning of that asset.

---

# 17. Audit

```text
app/Domains/Audit/
```

## Responsibility

Audit owns business-level audit history.

It answers:

```text
Who?
What?
When?
Which entity?
Before?
After?
Why?
From which session?
```

Audit is different from technical database audit columns.

Technical audit:

```text
created_at
updated_at
created_by
updated_by
deleted_at
deleted_by
```

Business audit:

```text
User changed product price
User changed cooperative status
Administrator refunded payment
```

Audit must remain cross-domain.

---

# 18. CMS

```text
app/Domains/CMS/
```

## Responsibility

CMS owns public and administrative content.

## Owned concepts

```text
Page
Section
Banner
Menu
FAQ
SEO metadata
ContentBlock
```

CMS may consume:

```text
Media
Localization
```

but must not own their entities.

---

# 19. Dependency Rules

## Allowed dependency direction

```text
Core
  ↑
Shared
  ↑
Domains
```

More precisely:

```text
Domain
   ↓
Core contracts / Shared contracts
```

Domains should not depend on implementation details of other domains.

---

# 20. Domain-to-Domain Communication

When one domain needs information from another domain, prefer:

```text
Contract
Interface
DTO
Value Object
Domain Event
Application Event
```

over direct dependency on another domain's internal service.

Example:

```text
Sales
  ↓
Cooperative contract
  ↓
Cooperative
```

rather than:

```text
Sales
  ↓
CooperativeService::someInternalMethod()
```

---

# 21. Forbidden Ownership

The following ownership is forbidden:

```text
Catalog owns Cooperative
Catalog owns User
Catalog owns Invoice

Cooperative owns Product
Cooperative owns Order
Cooperative owns Payment

Sales owns Invoice
Sales owns Payment

Finance owns Product
Finance owns User

Communication owns Invoice
Communication owns Product

CMS owns Product
CMS owns Cooperative

Inventory owns Product definition
```

The domain may reference another domain's concepts without owning them.

---

# 22. Ownership Matrix

| Concept        | Owner         |
| -------------- | ------------- |
| User           | Identity      |
| UserStatus     | Identity      |
| Authentication | Identity      |
| Session        | Identity      |
| LoginHistory   | Identity      |
| Role           | Identity      |
| Permission     | Identity      |
| API Token      | Identity      |
| Country        | Localization  |
| Language       | Localization  |
| Currency       | Localization  |
| Timezone       | Localization  |
| Address        | Localization  |
| Cooperative    | Cooperative   |
| Product        | Catalog       |
| ProductVariant | Catalog       |
| Category       | Catalog       |
| Attribute      | Catalog       |
| Stock          | Inventory     |
| StockMovement  | Inventory     |
| Customer       | Sales         |
| Cart           | Sales         |
| Order          | Sales         |
| OrderItem      | Sales         |
| Delivery       | Sales         |
| Invoice        | Finance       |
| Payment        | Finance       |
| Refund         | Finance       |
| Commission     | Finance       |
| Payout         | Finance       |
| Email          | Communication |
| Notification   | Communication |
| MediaAsset     | Media         |
| Business Audit | Audit         |
| Page           | CMS           |
| Banner         | CMS           |
| Menu           | CMS           |

---

# 23. Dependency Matrix

| From ↓ / To → | Identity | Localization | Cooperative | Catalog | Inventory | Sales | Finance | Communication | Media | Audit | CMS |
| ------------- | -------: | -----------: | ----------: | ------: | --------: | ----: | ------: | ------------: | ----: | ----: | --: |
| Identity      |        — |            ✓ |           — |       — |         — |     — |       — |             — |     — |     ✓ |   — |
| Localization  |        — |            — |           — |       — |         — |     — |       — |             — |     — |     — |   — |
| Cooperative   |        ✓ |            ✓ |           — |       ✓ |         — |     — |       — |             — |     ✓ |     ✓ |   — |
| Catalog       |        — |            ✓ |           ✓ |       — |         ✓ |     — |       — |             — |     ✓ |     ✓ |   — |
| Inventory     |        — |            — |           ✓ |       ✓ |         — |     ✓ |       — |             — |     — |     ✓ |   — |
| Sales         |        ✓ |            ✓ |           ✓ |       ✓ |         ✓ |     — |       ✓ |             — |     — |     ✓ |   — |
| Finance       |        ✓ |            ✓ |           ✓ |       ✓ |         — |     ✓ |       — |             ✓ |     — |     ✓ |   — |
| Communication |        ✓ |            ✓ |           — |       — |         — |     ✓ |       ✓ |             — |     ✓ |     ✓ |   ✓ |
| Media         |        — |            — |           — |       — |         — |     — |       — |             — |     — |     ✓ |   — |
| Audit         |        ✓ |            ✓ |           ✓ |       ✓ |         ✓ |     ✓ |       ✓ |             ✓ |     ✓ |     — |   ✓ |
| CMS           |        — |            ✓ |           — |       ✓ |         — |     — |       — |             ✓ |     ✓ |     ✓ |   — |

The matrix represents logical interaction, not permission to access another domain's internal implementation.

---

# 24. Controllers

Controllers are application entry points.

Controllers MUST NOT contain substantial business logic.

Expected flow:

```text
HTTP Request
    ↓
Request
    ↓
Controller
    ↓
Action / Service
    ↓
Domain
    ↓
Repository / Model
```

---

# 25. Models

A model belongs to the domain that owns the underlying business entity.

Examples:

```text
User
→ Identity

Product
→ Catalog

Cooperative
→ Cooperative

Order
→ Sales

Invoice
→ Finance
```

Models must not be duplicated across domains.

---

# 26. Repositories

Repositories belong to the domain owning the entity.

Example:

```text
Catalog/
└── Repositories/
    └── ProductRepository.php
```

not:

```text
Sales/
└── Repositories/
    └── ProductRepository.php
```

when Product belongs to Catalog.

---

# 27. Services

A service must belong to the domain owning the business operation.

Services MUST NOT become generic dumping grounds.

A service must not depend on:

```php
Illuminate\Http\Request
```

for domain operations.

HTTP context must be converted into DTOs/context objects before entering domain logic.

---

# 28. Events

Events may be used for cross-domain communication.

Example:

```text
Sales
  ↓
OrderPlaced
  ↓
Inventory
  ↓
StockReserved
```

or:

```text
Finance
  ↓
InvoiceGenerated
  ↓
Communication
  ↓
InvoiceEmailQueued
```

Events must contain stable contracts and must not expose unnecessary internal implementation details.

---

# 29. Architecture Freeze Rule

Once a domain reaches:

```text
Specification
    ↓
Database
    ↓
Implementation
    ↓
Tests
    ↓
Audit
```

and all tests pass, it may be marked:

```text
DOMAIN FROZEN
```

Changing ownership afterward requires an architectural decision record.

---

# 30. Current Implementation Status

## Frozen

```text
Core Foundation             ✅
Database Foundation         ✅
Identity Users              ✅
Identity Authentication     ✅
Identity Sessions           ✅
Identity Login History      ✅
Password / Hashing          ✅
```

## Next

```text
Identity Authorization      ⏳
Identity API Tokens         ⏳
Shared                       ⏳
Media                       ⏳
Localization                ⏳
Cooperative                 ⏳
Catalog                     ⏳
Inventory                   ⏳
Sales                       ⏳
Finance                     ⏳
Communication               ⏳
Audit                       ⏳
CMS                         ⏳
```

---

# 31. Mandatory Development Order

The official implementation order is:

```text
1. Identity Authorization
2. Identity API Tokens
3. Shared
4. Media
5. Localization
6. Cooperative
7. Catalog
8. Inventory
9. Sales
10. Finance
11. Communication
12. Audit
13. CMS
14. API
15. Frontend
16. Final Integration
```

No later domain should be implemented by bypassing the ownership rules defined here.

---

# 32. Final Principle

MAHLINE follows one fundamental architectural principle:

> **Every business concept has one authoritative owner.**

A domain may consume another domain's concepts, but it must never silently become their owner.

This rule exists to keep MAHLINE maintainable, testable, scalable and evolvable.

---

## Status

**Document status:** Proposed for Freeze

**Next architectural action:**

Validate this document before starting Identity Authorization.



# 33. Marketplace V1 — séparation explicite Orders / Sales (amendement du 18 novembre 2026)

Cette section complète et, pour les responsabilités ci-dessous, remplace les formulations antérieures des sections 10 et 11 qui plaçaient Order et OrderItem dans Sales. Elle formalise le chantier demandé pour MAHLINE V1 ; elle ne prétend pas que les domaines sont déjà implémentés.

## 33.1 Sales

Sales possède le parcours commercial avant et au moment du checkout :
- panier et lignes de panier ;
- calcul commercial préalable, validation du panier et checkout ;
- orchestration de la demande de création de commande ;
- échanges de décision client concernant les propositions de modification, en coordination avec Orders.

Sales ne possède pas l'agrégat persistant de commande ni son cycle de vie après création.

## 33.2 Orders

Orders possède :
- commande client globale ;
- lignes de commande et instantanés historiques ;
- segmentation de la commande en sous-commandes / segments coopératifs ;
- cycle de vie, transitions et motifs ;
- propositions de réduction de quantité ou de remplacement, décisions et expirations ;
- historique immuable des décisions et changements autorisés.

Le nom définitif des entités/tables de segmentation sera confirmé dans la spécification Orders avant migration.

## 33.3 Inventory

Inventory reste seul propriétaire des quantités physiques, mouvements, disponibilités calculées et réservations. Orders demande les opérations via un contrat ; il ne modifie jamais les tables Inventory.

## 33.4 Delivery

Delivery est un domaine autonome prévu : sociétés de livraison, contrats/tarifs de livraison, missions, attribution, expéditions, suivi, preuves de remise et événements d'encaissement/collecte liés au transport. Ni Sales ni Orders ne possèdent les expéditions.

## 33.5 Finance et Invoicing

Finance possède les opérations et documents financiers, y compris factures, paiements, commissions, transferts, reversements et rapprochements. Invoicing est, à ce stade, le sous-périmètre fonctionnel de facturation dans Finance ; aucun domaine applicatif autonome Invoicing ne doit être créé sans décision d'architecture ultérieure.

## 33.6 Flux de dépendances

- Sales demande la création de commande à Orders après validation commerciale.
- Orders sollicite Inventory pour revalidation, réservation et libération.
- Orders publie les événements métier utiles à Finance, Delivery et Communication.
- Finance émet les factures après les conditions validées de commande et de réservation.
- Statistics consomme des données/projections autorisées sans devenir propriétaire des données sources.
- Incidents reçoit les signalements transversaux et leurs pièces jointes selon ses règles d'accès.

Les contrats doivent être explicites, idempotents, traçables et testés. Aucun domaine ne doit écrire directement dans les tables d'un autre domaine.

**Statut :** frontières de responsabilité enregistrées pour le montage V1 ; spécifications détaillées et contrats techniques à auditer avant implémentation des flux.


# 34. État observé du dépôt — 7 décembre 2026

Cette section remplace, pour la description de l'implémentation actuelle, les formulations prospectives des sections antérieures. Les sections historiques restent conservées pour la traçabilité des décisions initiales.

## 34.1 Domaines et dossiers réellement présents

L'arbre `app/Domains` contient : `Audit`, `Catalog`, `Categories`, `Cooperatives`, `Dashboard`, `Delivery`, `Finance`, `Identity`, `Inventory`, `Localization`, `Media`, `Notifications`, `Orders`, `Products`, `Sales` et `Statistics`. Il existe aussi des composants transversaux dans `app/Core`, `app/Shared`, `app/Support`, `app/Http`, `app/Providers` et `app/Mail`. La présence d'un dossier n'implique pas que toutes ses fonctionnalités soient complètes.

## 34.2 Providers observés

`bootstrap/providers.php` enregistre actuellement les providers applicatifs suivants : AppServiceProvider, DatabaseMacroServiceProvider, Audit, Catalog, Categories, Cooperatives, Delivery, Finance, Identity, Identity Authorization, Identity PermissionGate, Inventory, Localization, Media, Orders, Products et Sales. Aucun provider dédié Dashboard, Notifications ou Statistics n'apparaît dans cette liste au HEAD audité. Il faut vérifier le chargement effectif de leurs composants par routes, listeners, providers Laravel ou enregistrement explicite avant toute conclusion de livraison.

## 34.3 Corrections aux anciennes spécifications

- Les sections 7 à 10 décrivent des noms d'entités et tables « attendus » qui ne correspondent pas toujours au code actuel ; elles ne doivent pas servir de schéma de migration sans vérification des migrations réelles.
- `Cooperatives`, `Catalog`, `Categories` et `Products` sont des domaines distincts dans l'arborescence courante ; les anciens passages qui regroupent Product/Category sous un seul domaine Catalog sont historiques et ne définissent plus seuls l'organisation du code.
- `Orders` possède le cycle de commande et `Sales` le panier/checkout ; `Inventory` reste propriétaire des stocks et réservations ; `Delivery` porte les missions/livraisons ; `Finance` porte les opérations financières/facturation selon les implémentations et contrats réels. Les spécifications V1 propres à chaque domaine doivent être utilisées pour les détails.
- Les sections prospectives concernant API tokens, CMS, Warehouses, transferts, reversements, retours, ou autres concepts ne constituent pas une preuve d'implémentation. Les statuts doivent être vérifiés dans les modèles, migrations, routes, services, vues et tests du domaine correspondant.

## 34.4 Règle d'audit des frontières

Pour chaque flux inter-domaines, cartographier : propriétaire de la donnée, table/migration, modèle, contrat public, événement/listener, service appelant, autorisation, transaction, idempotence et tests. Une clé étrangère ou relation Eloquent inter-domaines n'est pas automatiquement un défaut dans le monolithe modulaire hybride, mais doit avoir un propriétaire explicite et ne pas autoriser un domaine consommateur à muter directement les données d'un autre.

**Statut :** document de frontières à synchroniser progressivement après l'audit de chaque domaine ; ne pas considérer l'ancien statut « Proposed for Freeze » comme une approbation finale du code courant.


## État des frontières — 7 décembre 2026

Le projet a évolué vers un monolithe modulaire hybride avec base partagée et ownership par domaine. Les dépendances se font par contrats, événements, relations Eloquent et clés étrangères ; elles ne sont pas toutes abstraites derrière des ports. Les migrations ne sont pas toutes dans `app/Domains` : plusieurs domaines métier chargent leurs migrations via leurs ServiceProviders, tandis que d'autres utilisent `database/migrations`. Cette situation est documentée dans `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`.

Le contrôle d'une frontière doit suivre une mutation réelle (route/controller → policy/gate → service → contrat/événement → transaction → table propriétaire → tests). Une simple présence de contrat ou de dossier n'établit pas que toutes les écritures l'utilisent. Les rapports actuels distinguent les flux confirmés des points à vérifier.


## Liaisons Shared — état réel — 7 décembre 2026

Les contrats transversaux sont listés dans `docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md`. Ils servent d'interfaces entre Identity, Inventory, Orders, Products, Media et Audit ; ils ne remplacent pas les propriétaires de données. Les providers Core/Domain génériques ont été retirés ; aucun chargement automatique de routes/providers de domaine n'est actif.
