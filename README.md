# MAHLINE — Plateforme coopérative et marketplace

> Documentation du projet **MAHLINE V7.0** — monolithe modulaire Laravel 13 en cours de développement.

---

# Présentation

MAHLINE est une plateforme SaaS de gestion des coopératives et une marketplace publique construite sur **Laravel 13**. Le projet adopte un monolithe modulaire : chaque domaine possède ses responsabilités métier, ses modèles, ses migrations, ses services, ses contrats et ses tests.

Les objectifs sont :

* une architecture claire ;
* une forte maintenabilité ;
* une excellente testabilité ;
* une documentation complète ;
* une séparation stricte des responsabilités.

---

# Vision

Le framework est conçu autour des principes suivants :

* Architecture modulaire
* Domain-Driven Design (DDD simplifié)
* API First
* SOLID
* PSR-1 / PSR-4 / PSR-12
* Typage strict
* Forte couverture de tests
* Documentation complète

---

# Architecture générale

```text
app/
├── Core/
├── Domains/
└── Shared/
```

## Core

Le **Core** contient les composants techniques communs du framework.

Exemples :

* Foundation
* Providers
* Contracts
* Interfaces
* Traits
* Helpers

---

## Domains

Les **Domains** regroupent toute la logique métier.

Exemple :

```text
Domains/
├── Identity
├── Localization
├── Catalog
├── Inventory
├── Sales
├── Finance
├── Orders
├── Delivery
├── Media
├── Notifications
└── Audit
```

Chaque domaine est autonome et respecte les conventions du framework.

---

## Shared

Le dossier **Shared** contient les composants réutilisables par plusieurs domaines.

Exemples :

* Traits
* Enums
* Validators
* Rules
* Collections
* Casts
* Helpers

---

# Documentation

## Foundation

La Foundation constitue le socle technique du framework.

Documentation détaillée :

```text
docs/framework/foundation/
```

Composants :

* BLOC-001 — Architecture Foundation
* BLOC-002 — Conventions de développement
* BLOC-003 — Organisation du Framework
* BLOC-004 — BaseModel
* BLOC-005 — BaseService
* BLOC-006 — BaseAction
* BLOC-007 — BaseDTO
* BLOC-008 — BaseRequest
* BLOC-009 — BaseResource
* BLOC-010 — BasePolicy
* BLOC-011 — BaseException
* BLOC-012 — BaseValueObject

---

# Documents de référence

Les documents principaux du framework sont :

```text
docs/framework/

README.md
FOUNDATION_V1.md
ARCHITECTURE.md
ARCHITECTURE_AUDIT.md
ADR.md
CODING_STANDARD.md
NAMING_CONVENTIONS.md
TESTING_STANDARD.md
QUALITY_CHECKLIST.md
```

---

# Standards techniques

Le framework applique les standards suivants :

* PHP 8.3+
* Laravel 13
* PSR-1
* PSR-4
* PSR-12
* Typage strict (`declare(strict_types=1);`)

---

# Principes d'architecture

Les principes fondamentaux sont :

* Responsabilité unique (SRP)
* Faible couplage
* Forte cohésion
* Architecture modulaire
* API First
* Une Action = un cas d'utilisation
* Les Services contiennent la logique métier
* Les DTO transportent les données
* Les Resources gèrent la présentation
* Les Policies gèrent les autorisations
* Les Value Objects représentent les concepts métier

---

# Cycle de développement

Chaque composant est développé selon le processus suivant :

1. Conception
2. Développement
3. Tests
4. Documentation
5. Validation
6. Gel

Aucun composant n'est considéré comme terminé tant que ces six étapes ne sont pas complètes.

---

## État réel du projet

**Registre détaillé :** [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](docs/IMPLEMENTATION_STATUS_2026-12-02.md). Il distingue le code présent, les écarts V1/V2 et les validations locales qui restent à exécuter.


Le développement fonctionnel et la préparation de la première release se poursuivent sur `feature/Marketplace`. Les domaines sont à des niveaux de maturité différents ; aucun statut global « terminé » n'est déduit de la seule présence d'un dossier ou d'une spécification. La suite Inventory et les tests de concurrence de stock viennent d'être confirmés verts localement ; les suites transversales et la recette complète restent à valider.

### Fonctionnalités Marketplace déjà présentes

- Boutique publique, catalogue, produits/variantes, panier et checkout client.
- Commandes parent et sous-commandes par coopérative, décisions coopératives et suivi de préparation.
- Livraison V1 par une société globale : missions par sous-commande, espace transporteur, picking, suivi, confirmation de livraison et contrôle du COD exact.
- Back-office Root : décisions immédiates motivées sur les sous-commandes en attente, workflows de préparation/prêt à expédier, annulation ciblée d'une sous-commande et confirmation exceptionnelle de livraison avec COD exact.
- Finance : facture immuable par sous-commande, numérotation annuelle par coopérative, reçus COD partiels/final, consultation client/back-office, PDF A4 des factures et email avec PDF joint mis en file à l'émission.
- Espaces et permissions par rôle, sessions d'authentification et notifications intégrées aux parcours déjà réalisés.

### Travaux encore ouverts connus

- Finance : PDF des reçus, archivage Media, suivi SMTP/rebonds et renvoi, contrats, commissions, transferts, reversements, remboursements, ledger et rapprochements ; arbitrage fiscal HT/TTC et arrondis.
- Delivery : preuves photographiques, retours et litiges restent hors V1 ; voir le registre d'implémentation pour le périmètre exact.
- Les autres écarts et statuts sont détaillés dans les spécifications propres à chaque domaine.

#

## Vision intégrale du système d'information coopératif

MAHLINE vise à couvrir l'ensemble du fonctionnement d'une coopérative, au-delà de la marketplace : gouvernance et adhérents, organisation, approvisionnement, production, qualité, ressources humaines, trésorerie, comptabilité, conformité, pilotage et services SaaS. La cartographie cible, les frontières entre domaines et l'ordre de réalisation sont maintenus dans [`docs/architecture/MAHLINE_COOPERATIVE_INFORMATION_SYSTEM_DOMAIN_MAP.md`](docs/architecture/MAHLINE_COOPERATIVE_INFORMATION_SYSTEM_DOMAIN_MAP.md).

## Documents de référence

- `docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md`
- `docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md`
- `docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md`
- `docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md`

Un test ajouté n'est pas considéré comme validé tant qu'il n'a pas été exécuté dans l'environnement de développement.

---

# Licence

Ce framework est développé dans le cadre du projet **MAHLINE**.

Tous les développements doivent respecter les conventions et l'architecture définies dans cette documentation.

---

# Version

**MAHLINE V7.0 — Architecture gelée, implémentation progressive**



## Références V1 — mise à jour du 2 décembre 2026

- Registre lisible des fonctionnalités : docs/FONCTIONNALITES_V1.md.
- Plan directeur V1 synchronisé : docs/roadmap/MAHLINE_V1_MODULE_BLUEPRINT.md.
- Décisions et cadrage fonctionnel : docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md.
- État technique et limites par domaine : docs/IMPLEMENTATION_STATUS_2026-12-02.md.


## Audit documentaire exhaustif

- [Audit des fichiers Markdown — classement, contradictions et actions (inventaire initial à revalider)](docs/audits/MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md).


## Audits récents

- Audit des écrans et navigation par rôle (super_admin, cooperative_admin, user, customer) : [ROLE_SCREENS_NAVIGATION_AUDIT_2026-12-02.md](docs/audits/ROLE_SCREENS_NAVIGATION_AUDIT_2026-12-02.md).
- Audit transversal des vues et parcours du 5 décembre (122 vues inventoriées ; passe corrective statique, validation locale et revue individuelle restante) : [MAHLINE_VIEWS_AUDIT_2026-12-05.md](docs/audits/MAHLINE_VIEWS_AUDIT_2026-12-05.md).
- Audit approfondi des espaces Customer, User, Cooperative Admin et Super Admin : [CUSTOMER_USER_VIEWS_AUDIT.md](docs/audits/CUSTOMER_USER_VIEWS_AUDIT.md).


## État de stabilisation V1 — 7 décembre 2026

La branche active de développement et de stabilisation reste `feature/Marketplace`. L'utilisateur rapporte que la suite complète `php artisan test` est verte sur Laragon. Cela valide l'exécution automatisée dans cet environnement à la date indiquée, mais ne remplace pas Pint, les migrations sur une base vierge, le rollback, la recette navigateur, les tests de charge ou la validation de déploiement. Le registre fonctionnel de référence est `docs/FONCTIONNALITES_V1.md` ; la feuille de route SaaS et les écarts V1/V2 sont détaillés dans `docs/audits/MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md`.


## Cartographie actuelle des domaines

La feuille de route de référence est désormais [DOMAIN_ROADMAP_CURRENT_2026-12-07.md](docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md) et la cartographie des liaisons [DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md](docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md). Les anciens documents volumineux `DOMAIN_ROADMAP.md` et `DOMAIN_DEPENDENCY_AUDIT.md` sont conservés comme archives datées.


## Déduplication documentaire

La carte des références canoniques et des documents historiques est [MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md](docs/audits/MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md). Utiliser cette carte pour éviter de recopier les règles métier dans plusieurs spécifications.


## État du dépôt — audit du 7 décembre 2026

Dernier commit de code audité : `03669cb3ebb4029210bb0731a37ae80cc8f77302`. L'arbre Git comprend 1 675 entrées et 172 fichiers Markdown. La feuille de route canonique des 16 domaines et la cartographie de leurs liaisons sont regroupées dans `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md` et `DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`. Les détails restent dans les rapports d'implémentation propriétaires.

Des correctifs Products, Identity et Dashboard ont été publiés après la suite complète rapportée verte par l'utilisateur ; leurs tests ciblés doivent être relancés localement après pull. Aucun résultat de test local n'est revendiqué par cet audit distant.


## Audits complémentaires

- [Audit du site public et storefront](docs/audits/PUBLIC_STOREFRONT_V1_IMPLEMENTATION_AUDIT_2026-12-07.md)
- [Audit Core, Shared, routes et scheduler](docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md)
- [Nettoyage documentaire et code](docs/audits/MAHLINE_V1_RELEASE_DOCUMENTATION_CLEANUP_2026-12-07.md)
