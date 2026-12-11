Voici le document docs/framework/ARCHITECTURE.md. Il décrit la vision globale de l'architecture de MAHLINE, tandis que ARCHITECTURE_AUDIT.md décrit son état de conformité.

# ARCHITECTURE

## MAHLINE Framework

### Version

1.0

### Statut

OFFICIELLE

---

# Objectif

Ce document présente l'architecture globale du framework **MAHLINE**.

Il définit les différentes couches du framework, leurs responsabilités, les dépendances autorisées et les principes de conception utilisés pour construire une architecture modulaire, maintenable et évolutive.

Il constitue la référence technique de l'organisation du projet.

---

# Vision

MAHLINE est construit autour d'une architecture orientée domaines (DDD simplifié) reposant sur trois piliers :

* **Core** : infrastructure et composants techniques communs.
* **Shared** : composants transverses réutilisables.
* **Domains** : logique métier organisée par domaine fonctionnel.

Cette séparation permet de limiter les dépendances, d'améliorer la réutilisation et de faire évoluer chaque domaine indépendamment.

---

# Architecture générale

```text id="s7gxaq"
app/
├── Core/
├── Shared/
└── Domains/
```

---

# Core

Le dossier **Core** contient tous les composants techniques du framework.

```text id="c6kwju"
Core/
├── Foundation/
├── Providers/
├── Contracts/
├── Interfaces/
├── Traits/
├── Enums/
├── Exceptions/
├── Helpers/
├── Services/
└── ValueObjects/
```

## Responsabilités

* fournir les composants techniques communs ;
* définir les conventions du framework ;
* héberger les abstractions ;
* assurer la stabilité de l'architecture.

---

# Foundation

La Foundation est le socle technique de MAHLINE.

Elle contient les classes de base suivantes :

```text id="97kx0q"
Foundation/
├── BaseModel
├── BaseService
├── BaseAction
├── BaseDTO
├── BaseRequest
├── BaseResource
├── BasePolicy
├── BaseException
└── BaseValueObject
```

Tous les composants métier héritent de ces classes.

---

# Shared

Le dossier **Shared** regroupe les composants réutilisables dans plusieurs domaines.

Exemples :

```text id="9cxt7r"
Shared/
├── Traits/
├── Enums/
├── Casts/
├── Collections/
├── Constants/
├── Helpers/
├── Macros/
├── Rules/
├── Utils/
└── Validators/
```

Les composants de Shared ne contiennent aucune logique métier spécifique.

---

# Domains

Les domaines regroupent la logique métier.

Organisation prévue :

```text id="igjrb5"
Domains/
├── Identity/
├── Localization/
├── Catalog/
├── Inventory/
├── Sales/
├── Finance/
├── Communication/
├── Audit/
└── CMS/
```

Chaque domaine est autonome et suit une organisation interne commune.

---

# Structure d'un domaine

```text id="otqkrm"
Domain/
├── Actions/
├── DTOs/
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Policies/
├── Repositories/
├── Services/
├── Tests/
└── ...
```

Cette structure est identique pour tous les domaines.

---

# Flux d'exécution

Le traitement d'une requête suit le flux suivant :

```text id="6g3wh8"
HTTP Request
      │
      ▼
Request
      │
      ▼
DTO
      │
      ▼
Action
      │
      ▼
Service
      │
      ▼
Repository
      │
      ▼
Model
      │
      ▼
Resource
      │
      ▼
HTTP Response
```

Les Policies interviennent avant l'exécution d'une action et les Exceptions assurent la remontée des erreurs métier.

---

# Dépendances

Les dépendances sont strictement contrôlées.

```text id="ux1qte"
Core
  ▲
  │
Shared
  ▲
  │
Domains
```

## Règles

* `Domains` peut utiliser `Core` et `Shared`.
* `Shared` peut utiliser `Core`.
* `Core` ne dépend jamais de `Domains`.
* Les domaines ne doivent pas dépendre directement les uns des autres.

Les échanges entre domaines se font par des contrats, des événements ou des interfaces.

---

# Principes d'architecture

Le framework applique les principes suivants :

* Responsabilité unique (SRP)
* Faible couplage
* Forte cohésion
* API First
* Typage strict
* Architecture modulaire
* Réutilisabilité
* Testabilité

---

# Standards techniques

* PHP 8.3+
* Laravel 13
* PSR-1
* PSR-4
* PSR-12
* `declare(strict_types=1);`

---

# Décisions d'architecture

Les principales décisions sont :

* utilisation des ULID ;
* utilisation des Traits pour les comportements transverses ;
* séparation `Core / Shared / Domains` ;
* une Action représente un cas d'utilisation ;
* les Services ne dépendent jamais des `Request` ;
* les DTO transportent uniquement des données ;
* les Resources assurent la transformation des réponses ;
* les Policies gèrent les autorisations ;
* les Value Objects représentent des concepts métier sans identité.

---

# Objectifs

L'architecture de MAHLINE vise à :

* simplifier la maintenance ;
* favoriser la réutilisation ;
* faciliter les tests ;
* permettre l'évolution indépendante des domaines ;
* offrir une base stable pour les futures versions du framework.

---

# Documents associés

* `README.md`
* `FOUNDATION_V1.md`
* `ARCHITECTURE_AUDIT.md`
* `ADR.md`
* `CODING_STANDARD.md`
* `NAMING_CONVENTIONS.md`
* `TESTING_STANDARD.md`
* `QUALITY_CHECKLIST.md`

---

# Historique

## Version 1.0

* Définition de l'architecture officielle du framework.
* Validation de la séparation `Core / Shared / Domains`.
* Adoption d'une architecture modulaire orientée domaines.
* Publication de la première version officielle.


---

# Addendum — architecture cible et architecture observée — 7 décembre 2026

Les principes ci-dessus décrivent les règles de conception, pas une affirmation que le code ne contient aucune dépendance Eloquent inter-domaines. L'architecture de MAHLINE V1 est précisée par ADR-021 comme un **monolithe modulaire hybride** : base SQL partagée, domaines propriétaires de leurs données et règles, contrats publics/DTO et événements pour les intégrations, composition explicite des providers.

Dans le code courant, certaines relations Eloquent, clés étrangères et intégrations de composition traversent encore des frontières de domaines. Elles ne sont pas automatiquement non conformes, mais doivent être inventoriées et justifiées individuellement. La règle « un domaine ne dépend jamais directement d'un autre » doit donc être comprise comme objectif de dépendance aux API privées : les consommateurs doivent privilégier les contrats publics, et toute exception doit être documentée.

Au HEAD audité, `bootstrap/providers.php` enregistre `AppServiceProvider`, `DatabaseMacroServiceProvider`, puis les providers Audit, Catalog, Categories, Cooperatives, Delivery, Finance, Identity (Identity, Authorization et PermissionGate), Inventory, Localization, Media, Orders, Products et Sales. Dashboard, Notifications et Statistics ont des répertoires sous `app/Domains/`, mais ne sont pas enregistrés comme providers dans ce fichier. La présence d'un répertoire ne suffit pas à conclure qu'un domaine est livré : Statistics reste documentaire côté métier selon l'audit fonctionnel ; Dashboard contient du code applicatif et ses contrôleurs/tests, sans provider dédié listé ici. Notifications contient du code, mais son enregistrement/chargement doit être vérifié par ses mécanismes concrets et ne peut être déduit de `bootstrap/providers.php`.

Le présent document reste le standard de principes ; l'état de conformité courant est suivi par `docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md` et `docs/architecture/DOMAIN_ROADMAP.md`. Aucun statut de conformité globale n'est déduit de la seule présence de ces providers.


### Mise à jour de l'inventaire de structure — 7 décembre 2026

L'arbre Git de `feature/Marketplace` confirme les racines `app/Core`, `app/Shared`, `app/Domains`, ainsi que `app/Http`, `app/Providers`, `app/Mail` et `app/Support`. Les domaines présents sous `app/Domains` sont : Audit, Catalog, Categories, Cooperatives, Dashboard, Delivery, Finance, Identity, Inventory, Localization, Media, Notifications, Orders, Products, Sales et Statistics. Cette liste décrit les répertoires observés, pas un niveau uniforme de complétude ou d'enregistrement.

Le projet utilise donc une architecture modulaire hybride, et non une structure purement théorique où chaque domaine aurait exactement les mêmes dossiers/couches. Les frontières doivent être vérifiées sur les modèles, migrations, contrats, événements, providers et appels réels. Le présent document décrit les principes ; `DOMAIN_DEPENDENCY_AUDIT.md` reste le rapport de cartographie et doit être révisé sur le HEAD après les audits de domaines.


## Synchronisation avec le dépôt — 7 décembre 2026

L'arborescence réellement utilisée est `app/Core`, `app/Shared` et `app/Domains`, mais l'application est un monolithe modulaire hybride : les migrations de plusieurs domaines (Inventory, Orders, Sales, Delivery, Finance) sont chargées depuis `app/Domains/<Domain>/Database`, tandis que les migrations Identity, Cooperatives, Localization, Catalog, Categories, Products et Media sont majoritairement dans `database/migrations`. Ne pas déplacer des migrations déjà exécutées pour uniformiser artificiellement l'arborescence.

La liste des domaines observés comprend Audit, Catalog, Categories, Cooperatives, Dashboard, Delivery, Finance, Identity, Inventory, Localization, Media, Notifications, Orders, Products, Sales et Statistics. Leur niveau de code et de provider n'est pas uniforme. Voir `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md` et `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md` pour l'état courant.


## Référence Core/Shared courante — 7 décembre 2026

La cartographie détaillée des 28 classes Core, 11 composants Shared, providers, routes et scheduler est désormais dans `docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md`. Les providers Core/Domain non enregistrés ont été supprimés ; les providers métier sont explicitement listés dans bootstrap/providers.php. Les macros DB sont enregistrées par BlueprintMacros uniquement.
