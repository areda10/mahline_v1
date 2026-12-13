# USER_STATUS_SPECIFICATION.md

# MAHLINE Framework

## Domaine : Identity

### Référence

ID-001 / USER-STATUS

### Version

1.0

### Statut

**OFFICIEL — GELÉ**

---

# 1. Objectif

Ce document définit le système de statut d'un User dans MAHLINE.

Il précise :

* les statuts autorisés ;
* leur signification ;
* les transitions ;
* leur impact sur l'authentification ;
* leur impact sur les sessions ;
* leur impact sur les tokens ;
* leur comportement avec le Soft Delete ;
* les règles métier ;
* les tests obligatoires.

---

# 2. Principe

Le statut d'un User détermine son état fonctionnel dans le système Identity.

Le statut ne doit pas être confondu avec :

```text
deleted_at
```

ou :

```text
email_verified_at
```

ou :

```text
session.active
```

Chaque information possède une responsabilité différente.

---

# 3. Statuts officiels

MAHLINE définit les statuts suivants :

```text
active
inactive
blocked
suspended
```

---

# 4. active

## Valeur

```text
active
```

## Signification

Le User est actif et peut utiliser les fonctionnalités auxquelles ses permissions lui donnent accès.

Un User `active` peut être authentifié sous réserve des autres contrôles de sécurité.

Conditions minimales :

```text
status = active
deleted_at IS NULL
```

---

# 5. inactive

## Valeur

```text
inactive
```

## Signification

Le compte est désactivé.

Un User `inactive` ne peut pas ouvrir une nouvelle session authentifiée.

Une session existante doit être révoquée lorsque le User passe de `active` à `inactive`.

---

# 6. blocked

## Valeur

```text
blocked
```

## Signification

Le compte est bloqué pour des raisons de sécurité, d'administration ou de politique interne.

Un User `blocked` ne peut pas être authentifié.

Toute session authentifiée active doit être révoquée lors du passage à `blocked`.

Les tokens actifs doivent également être invalidés selon la politique Token.

---

# 7. suspended

## Valeur

```text
suspended
```

## Signification

Le compte est temporairement suspendu.

Un User `suspended` ne peut pas ouvrir une nouvelle session authentifiée.

La session active doit être révoquée lors de la suspension.

La réactivation peut restaurer le statut :

```text
suspended → active
```

sous réserve des règles métier et de sécurité.

---

# 8. Résumé

| Statut      | Authentification | Session active | Compte supprimé |
| ----------- | ---------------: | -------------: | --------------: |
| `active`    |              Oui | Oui, maximum 1 |             Non |
| `inactive`  |              Non |            Non |             Non |
| `blocked`   |              Non |            Non |             Non |
| `suspended` |              Non |            Non |             Non |

---

# 9. Règle d'authentification

Un User peut être authentifié uniquement si :

```text
status = active
AND
deleted_at IS NULL
```

Les autres contrôles de sécurité restent obligatoires.

Exemple :

```text
status = active
deleted_at = NULL
email_verified_at = valid
password = valid
```

Le User peut alors être authentifié.

---

# 10. Statut ≠ Email Verification

Le statut User et la vérification email sont deux mécanismes indépendants.

Exemple :

```text
status = active
email_verified_at = NULL
```

Le compte peut être actif mais non vérifié.

La possibilité d'authentification dépend alors de la politique définie dans `AUTHENTICATION_SPECIFICATION.md`.

---

# 11. Statut ≠ Soft Delete

Un User supprimé logiquement possède :

```text
deleted_at IS NOT NULL
```

Même si :

```text
status = active
```

il ne doit pas être authentifiable.

La condition effective est :

```text
status = active
AND
deleted_at IS NULL
```

---

# 12. Statut et Session

Le changement de statut doit avoir un impact immédiat sur les sessions.

Lorsqu'un User passe de :

```text
active
```

vers :

```text
inactive
```

ou :

```text
blocked
```

ou :

```text
suspended
```

la session authentifiée active doit être révoquée.

---

# 13. Règle architecturale de session

La règle gelée reste :

```text
ONE USER → ONE ACTIVE AUTHENTICATED SESSION
```

Un User ne peut jamais avoir plusieurs sessions authentifiées actives.

---

# 14. Changement de statut vers un état non actif

Exemple :

```text
User
status = active
session = ACTIVE
```

Action :

```text
status → blocked
```

Résultat :

```text
User
status = blocked

Session
status = REVOKED
```

---

# 15. Réactivation

Un User `inactive` ou `suspended` peut être réactivé selon les autorisations nécessaires.

Exemple :

```text
inactive → active
```

ou :

```text
suspended → active
```

La réactivation ne doit pas recréer automatiquement une session.

Le User doit effectuer une nouvelle authentification.

---

# 16. Réactivation et session

Une réactivation ne doit jamais produire :

```text
status = active
session = ACTIVE
```

automatiquement.

Le résultat doit être :

```text
status = active
session = NONE
```

jusqu'à une nouvelle authentification réussie.

---

# 17. blocked

Le statut `blocked` représente un état de sécurité plus restrictif.

Une réactivation d'un User `blocked` ne doit pas être effectuée automatiquement.

Elle doit être explicitement autorisée par la logique métier et les permissions appropriées.

---

# 18. Transitions autorisées

Transitions standard :

```text
active → inactive
active → blocked
active → suspended

inactive → active
inactive → blocked

suspended → active
suspended → blocked

blocked → active
blocked → inactive
```

Les transitions peuvent être restreintes par les politiques d'autorisation.

---

# 19. Transitions interdites par défaut

Une transition ne doit pas être réalisée implicitement.

Exemple :

```text
blocked → active
```

ne doit jamais être déclenché automatiquement par une simple connexion.

Une action explicite de réactivation est nécessaire.

---

# 20. Diagramme des états

```text
                       ┌───────────┐
                       │  ACTIVE   │
                       └─────┬─────┘
                         │   │   │
              ┌──────────┘   │   └──────────┐
              ▼              ▼              ▼
        ┌──────────┐   ┌──────────┐   ┌───────────┐
        │ INACTIVE │   │ SUSPENDED│   │  BLOCKED  │
        └────┬─────┘   └────┬─────┘   └─────┬─────┘
             │              │               │
             └──────┐   ┌───┘               │
                    ▼   ▼                   │
                   ACTIVE ◄─────────────────┘
```

Les transitions exactes doivent être contrôlées par les Actions / Services Identity.

---

# 21. UserStatus Enum

Le statut doit être représenté par un Enum MAHLINE.

Emplacement recommandé :

```text
app/Domains/Identity/Users/Enums/UserStatus.php
```

Namespace :

```php
App\Domains\Identity\Users\Enums
```

Valeurs :

```php
ACTIVE = 'active';
INACTIVE = 'inactive';
BLOCKED = 'blocked';
SUSPENDED = 'suspended';
```

Le nom exact de l'Enum doit respecter les conventions MAHLINE.

---

# 22. Exemple d'Enum

```php
<?php

declare(strict_types=1);

namespace App\Domains\Identity\Users\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case BLOCKED = 'blocked';
    case SUSPENDED = 'suspended';
}
```

L'Enum doit rester compatible avec les standards MAHLINE `BaseEnum` lorsque celui-ci est applicable.

---

# 23. Cast du modèle

Le modèle `User` doit caster le statut vers l'Enum.

Exemple :

```php
protected function casts(): array
{
    return [
        'status' => UserStatus::class,
        'email_verified_at' => 'datetime',
    ];
}
```

Ainsi :

```php
$user->status
```

retourne :

```text
UserStatus
```

et non une chaîne arbitraire.

---

# 24. Valeur SQL

La base de données conserve la valeur string :

```text
active
inactive
blocked
suspended
```

Le modèle convertit cette valeur vers :

```text
UserStatus
```

---

# 25. Valeur par défaut

La migration doit définir :

```text
status DEFAULT 'active'
```

Tout nouveau User possède donc par défaut :

```text
status = active
```

sauf indication métier explicite.

---

# 26. Création d'un User

Lorsqu'un User est créé normalement :

```text
status = active
```

Le User peut ensuite être désactivé, suspendu ou bloqué par une opération métier autorisée.

---

# 27. Modification du statut

Le statut ne doit pas être modifié directement depuis une Request non contrôlée.

Flux recommandé :

```text
Request
   │
   ▼
FormRequest
   │
   ▼
DTO
   │
   ▼
ChangeUserStatusAction
   │
   ▼
UserStatus
   │
   ▼
Session / Token / Audit
```

---

# 28. Action dédiée

Une Action dédiée est recommandée :

```text
app/Domains/Identity/Users/Actions/ChangeUserStatusAction.php
```

Elle centralise les effets secondaires du changement de statut.

---

# 29. Service

Si la logique nécessite plusieurs opérations, elle peut être orchestrée par un Service Identity.

Exemple :

```text
UserStatusService
```

Le Service peut coordonner :

```text
User
Session
Token
Audit
Login History
```

---

# 30. Audit

Tout changement de statut doit être auditable.

Exemples :

```text
USER_STATUS_CHANGED
```

avec des informations telles que :

```text
old_status
new_status
actor
timestamp
reason
```

La collecte exacte dépend du système Audit.

---

# 31. Login History

Un changement de statut affectant une session peut également générer un événement Login History.

Exemple :

```text
SESSION_REVOKED
```

lorsqu'une session active est révoquée à cause d'un changement de statut.

---

# 32. Tokens

Lorsqu'un User passe vers :

```text
inactive
blocked
suspended
```

les tokens d'authentification actifs doivent être invalidés lorsque le mécanisme Token MAHLINE les utilise.

---

# 33. Notifications

Une notification peut être déclenchée lors d'un changement de statut lorsque cette fonctionnalité est prévue.

Exemples :

```text
USER_SUSPENDED
USER_BLOCKED
USER_REACTIVATED
```

Les notifications ne constituent cependant pas une responsabilité du modèle User.

---

# 34. Autorisations

La modification du statut doit être protégée par les permissions appropriées.

Un User ne doit pas pouvoir modifier arbitrairement son propre statut si la politique de sécurité ne l'autorise pas.

Les règles d'autorisation sont définies par :

```text
Role / Permission / Policy
```

---

# 35. Soft Delete

Le Soft Delete est indépendant du statut.

Lorsqu'un User est supprimé :

```text
deleted_at != NULL
```

Il doit être considéré comme non authentifiable, quel que soit son statut.

---

# 36. Restore

Lorsqu'un User est restauré :

```text
deleted_at = NULL
```

son statut précédent peut être conservé.

Exemple :

```text
status = suspended
deleted_at = NULL
```

Le User reste suspendu.

La restauration ne doit pas automatiquement transformer le statut en `active`.

---

# 37. Restauration et session

La restauration d'un User ne crée aucune session.

Après restauration :

```text
User = authentifiable seulement si status = active
Session = NONE
```

Une nouvelle authentification est nécessaire.

---

# 38. Sécurité

Un User `blocked` ne doit jamais être considéré comme authentifiable simplement parce que :

```text
email_verified_at IS NOT NULL
```

ou parce qu'un ancien token existe.

Le statut de sécurité est prioritaire dans la décision d'accès.

---

# 39. Invariants

### USER-STATUS-001

Tous les Users possèdent un statut valide.

### USER-STATUS-002

Le statut par défaut est `active`.

### USER-STATUS-003

Les statuts sont représentés par `UserStatus`.

### USER-STATUS-004

Un User non actif ne peut pas ouvrir une nouvelle session authentifiée.

### USER-STATUS-005

Un User passant vers `inactive`, `blocked` ou `suspended` perd sa session active.

### USER-STATUS-006

Une réactivation ne crée jamais automatiquement une session.

### USER-STATUS-007

Un User supprimé ne peut pas être authentifié.

### USER-STATUS-008

Le changement de statut est auditable.

### USER-STATUS-009

Les tokens actifs peuvent être révoqués lors d'un changement vers un statut non actif.

### USER-STATUS-010

Le statut ne remplace pas `deleted_at`.

### USER-STATUS-011

Le statut ne remplace pas `email_verified_at`.

### USER-STATUS-012

Le statut ne remplace pas le système de Session.

### USER-STATUS-013

Le système respecte :

```text
ONE USER → ONE ACTIVE AUTHENTICATED SESSION
```

---

# 40. Tests obligatoires

Fichier recommandé :

```text
tests/Framework/Domains/Identity/Users/Enums/UserStatusTest.php
```

Tests minimum :

```text
✓ active exists
✓ inactive exists
✓ blocked exists
✓ suspended exists
✓ values are correct
✓ enum is string backed
```

---

# 41. Tests du modèle

`UserTest.php` doit vérifier :

```text
✓ status casts to UserStatus
✓ default status is active
✓ invalid status cannot be represented
```

---

# 42. Tests du changement de statut

Fichier recommandé :

```text
tests/Framework/Domains/Identity/Users/Actions/ChangeUserStatusActionTest.php
```

Doit notamment vérifier :

```text
✓ active → inactive
✓ active → blocked
✓ active → suspended
✓ inactive → active
✓ suspended → active
✓ session is revoked
✓ no new session is created
✓ audit event is generated
```

---

# 43. Règle finale

Le statut User est une propriété métier du compte.

Il ne doit jamais être utilisé comme substitut de :

```text
Authentication
Session
Token
Email Verification
Soft Delete
Permission
Role
```

Architecture finale :

```text
                    USER
                      │
             ┌────────┴────────┐
             │                 │
          STATUS          deleted_at
             │                 │
     ┌───────┼───────┐         │
     ▼       ▼       ▼         ▼
  ACTIVE  INACTIVE BLOCKED   DELETED
             │
          SUSPENDED
```

Et pour l'authentification :

```text
USER
 │
 ├── status = active
 ├── deleted_at = NULL
 │
 ▼
AUTHENTICATION
 │
 ▼
ONE ACTIVE SESSION
```

---

# 44. Documents liés

Cette spécification doit rester cohérente avec :

```text
ID-001-ARCHITECTURE.md

USER_SPECIFICATION.md
USER_MODEL_SPECIFICATION.md
USER_MIGRATION_SPECIFICATION.md
USER_FACTORY_SPECIFICATION.md
USER_STATUS_SPECIFICATION.md

AUTHENTICATION_SPECIFICATION.md
AUTHENTICATION_STANDARD.md

SESSION_SPECIFICATION.md
SESSION_STANDARD.md

TOKEN_STANDARD.md
PASSWORD_STANDARD.md

LOGIN_HISTORY_STANDARD.md
BROWSER_TRACKING_STANDARD.md

ROLE_PERMISSION_STANDARD.md

AUDIT_STANDARD.md
```

Toute modification des statuts ou de leurs effets doit entraîner une revue des documents concernés.

---

# 45. Statut du document

**USER_STATUS_SPECIFICATION.md**

```text
VERSION : 1.0
STATUT  : OFFICIEL — GELÉ
DOMAINE : IDENTITY
```

Règle fondamentale :

```text
ACTIVE USER
    │
    ▼
AUTHENTICATED
    │
    ▼
MULTIPLE ACTIVE AUTHENTICATED SESSIONS
```

**ONE USER → MULTIPLE ACTIVE WEB SESSIONS** est une règle architecturale obligatoire et gelée.


## 46. Verrouillage d'urgence root-only

Le verrouillage d'urgence n'est pas un statut User supplémentaire. Il est représenté par emergency_locked_at et emergency_lock_reason et reste indépendant des transitions active, inactive, suspended et archived.

Pendant le verrouillage :
- l'authentification est refusée même si le statut vaut active et que l'e-mail est vérifié ;
- User::isAuthorized() retourne false, ce qui bloque également les contrôles reposant sur hasRole, hasPermission et leurs variantes ;
- toutes les sessions Web et tous les tokens API existants sont révoqués ;
- seul super_admin_root peut appliquer ou lever l'état d'urgence.

La levée ne change pas le statut métier du User, ne réactive aucun accès révoqué et ne remet à zéro que le compteur d'échecs associé au compte. Le compteur IP partagé est préservé. La réauthentification reste obligatoire.

La migration dédiée est 2026_11_10_000001_add_emergency_lock_fields_to_users_table.php. Les événements identity.authentication.emergency_lock.applied et identity.authentication.emergency_lock.released tracent les deux transitions. Les révocations individuelles des sessions et tokens conservent leurs propres événements.

## 47. Restoration and credential non-reactivation

Restoring an archived account returns it to `pending`, clears email verification and does not restore prior invitations, Web sessions or API tokens. Restoring a soft-deleted account follows the same pending/unverified state. Both restoration paths defensively revoke any session or token that is still marked active using reason `user_restored`; the operation is transactional and audited. The account must complete a fresh activation flow and reconnect. Previously revoked credentials remain revoked.

## 48. Réactivation d'un compte client inactif par le root

Le rôle `super_admin_root` est le seul autorisé à gérer le cycle de statut des comptes portant exactement l'un de ces rôles : `super_admin`, `cooperative_admin`, `user`, `customer` (à l'exclusion de son propre compte root).

Cette action est distincte du parcours « Activer + valider email » utilisé pour les comptes qui doivent encore vérifier leur adresse ou recevoir un mot de passe temporaire.

Règles de la réactivation simple d'un client :

- le compte cible doit posséder exclusivement le rôle opérationnel actif `customer` ;
- pour une réactivation directe, le statut source doit être `inactive` ou `suspended` ;
- le statut devient `active` ;
- le mot de passe et la vérification email existants sont conservés ;
- aucune session Web ni aucun jeton API antérieur n'est restauré ;
- les anciennes sessions et les anciens jetons sont révoqués défensivement ;
- une nouvelle authentification du client reste obligatoire ;
- l'opération est enregistrée dans Audit sous `identity.customer.reactivated_by_root`.

Le Root peut également désactiver (`active → inactive`), suspendre (`active → suspended`) et archiver un compte de chacun de ces quatre rôles. Un compte archivé peut être restauré : les comptes internes reviennent à `pending`, tandis qu'un client revient à `inactive` afin que le Root puisse ensuite le réactiver explicitement. Chaque transition révoque les sessions et jetons concernés, conserve l'historique d'audit et ne rétablit jamais d'anciens accès.

Les comptes `super_admin`, `cooperative_admin`, `user` et `customer` ne peuvent pas modifier le statut du compte `super_admin_root`. La suppression logique des clients reste interdite dans la gestion interne des utilisateurs.

## Addendum rectificatif — alignement sur le code UserStatus — 7 décembre 2026

Le contenu gelé ci-dessus est une ancienne spécification et contient des valeurs qui ne correspondent plus à l'Enum applicatif. La référence d'implémentation actuelle est app/Domains/Identity/Enums/UserStatus.php.

Les seules valeurs de l'Enum actuel sont :

| Valeur | Signification |
|---|---|
| active | Compte actif |
| pending | Compte en attente d'activation/validation |
| inactive | Compte désactivé |
| suspended | Compte temporairement suspendu |
| archived | Compte archivé |

La valeur blocked ne fait pas partie de l'Enum actuel et ne doit pas être utilisée comme statut de compte. Les blocages de sécurité temporaires sont gérés par les mécanismes de sécurité/authentification, distinctement du cycle de vie User.

Autre correction : le tableau historique « Session active : maximum 1 » est faux. MAHLINE autorise plusieurs sessions Web actives par utilisateur ; voir ID-I-002-AUTHENTICATION_STANDARD.md et ID-I-003-SESSION_STANDARD.md. Chaque session possède son cycle de révocation indépendant.

Cet addendum ne réécrit pas le document gelé : il indique explicitement que les tableaux et valeurs historiques doivent être lus avec l'Enum et les standards d'authentification actuels.
