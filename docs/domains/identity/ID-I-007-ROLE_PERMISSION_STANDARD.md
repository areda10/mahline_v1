# MAHLINE — ROLE & PERMISSION STANDARD

**Version:** 1.3
**Status:** GELÉ
**Domain:** Identity / Authorization

## 1. Purpose

MAHLINE authorization is based on users, roles and permissions.

## 2. Roles

A role:

* uses a ULID primary key;
* has a name;
* has a unique slug;
* may have a description;
* has an active state;
* uses timestamps;
* supports soft deletion.

A role can have multiple permissions and multiple users.

## 3. Permissions

A permission:

* uses a ULID primary key;
* has a name;
* has a unique slug;
* may have a description;
* has an active state;
* uses timestamps;
* supports soft deletion.

A permission can belong to multiple roles.

## 4. Pivot relationships

The authorization model uses:

```text
User
  │
  └── user_role ── Role
                       │
                       └── role_permission ── Permission
```

The pivot relationships support attachment and detachment.

## 5. User authorization

A user may obtain a permission through a role.

Authorization methods include:

* `hasRole()`
* `hasAnyRole()`
* `hasPermission()`
* `hasAnyPermission()`
* `isAuthorized()`

## 6. User status

Only an active user may be authorized.

The following statuses are denied:

* pending;
* inactive;
* suspended;
* archived.

## 7. Gates

Authorization Gates must:

* allow an active user with the required permission;
* deny an active user without permission;
* allow a permission inherited through a role;
* deny unknown abilities;
* throw the appropriate authorization exception when explicit authorization is requested and denied.


## 8.1 Official user-management role matrix

The following permissions govern user management. Cooperative scope and allowed
status transitions are additionally enforced by `UserPolicy` and
`UserManagementService`.

| Permission | super_admin_root | super_admin | cooperative_admin | user |
|---|---:|---:|---:|---:|
| `users.view` | Yes | Yes | Yes | No |
| `users.update` | Yes | Yes | Yes | No |
| `users.create` | Yes | No | No | No |
| `users.invite` | Yes | Yes | No | No |
| `users.activate` | Yes | No | No | No |
| `users.deactivate` | Yes | Yes | No | No |
| `users.suspend` | Yes | Yes | No | No |
| `users.archive` | Yes | No | No | No |
| `users.restore` | Yes | No | No | No |
| `users.delete` | Yes | No | No | No |
| `users.restore_deleted` | Yes | No | No | No |
| `users.assign_super_admin` | Yes | No | No | No |
| `users.unassign_super_admin` | Yes | No | No | No |

### Scope and transition constraints

* `super_admin_root` can consult and manage users globally, including changing
  their own status. It is the only role allowed to archive, restore archived
  users, soft-delete users, and restore soft-deleted users.
* `super_admin_root` is the only role allowed to create, edit as an
  account, change roles/assignments, archive, restore, soft-delete or restore
  deleted internal accounts (`super_admin`, `cooperative_admin`, `user`).
* `super_admin` can consult users only in cooperatives assigned through
  `super_admin_cooperative`. It may edit the profile of a `user` in that
  scope and manage only the status transitions explicitly allowed by
  `UserPolicy`; it cannot create/delete accounts, edit a
  `cooperative_admin` account, change roles or cooperative assignments, lift
  a suspension, archive, or delete users.
* `cooperative_admin` can consult and edit the profile of `user` accounts
  only in its own cooperative. It cannot create/delete accounts, edit another
  cooperative administrator, change roles/assignments or change account
  statuses.
* `users.create` is root-only. `users.invite` is a separate permission for
  sending or resending pending-account invitations to Root and assigned
  super_admin. Invitation permission does not grant account-creation rights.
* `user` has no user-management permission.
* A user's status does not grant or remove role membership. Inactive users are
  denied authorization by `HasAuthorization::isAuthorized()`.

## 9. Tests

Covered by:

* `HasAuthorizationTest`
* `AuthorizationGateTest`
* `AuthorizationGateExceptionTest`
* `RoleTest`
* `PermissionTest`
* `RolePermissionRelationshipTest`
* `UserRoleRelationshipTest`
* `UserLifecycleServiceTest`
* `EnsureActiveAuthenticationSessionTest`

Baseline validation for version 1.0:

**41 tests / 53 assertions passed**

Versions 1.1 and 1.2 add user-management matrix, policy, lifecycle, session-enforcement, and token-revocation tests. These tests must be executed in the Laravel environment before the updated specifications can be reported as validated.

## 10. Change history

### Version 1.3

* Reserved internal account creation and full account CRUD to
  `super_admin_root`.
* Limited super_admin and cooperative_admin profile editing to their
  respective permitted user scope; neither may create or delete accounts.
* Split invitation dispatch into the explicit `users.invite` permission so
  invitation resend does not imply account-creation rights.

### Version 1.2

* Added the user lifecycle service and its regression-test coverage.
* Documented status transition side effects, including Web session and API Token revocation.
* Added active Web authentication-session enforcement on back-office requests.

### Version 1.1

* Added the official user-management permission matrix.
* Restricted user creation to `super_admin_root` and `super_admin`.
* Confirmed that `cooperative_admin` may view users in its own cooperative
  but cannot create users or manage their statuses.
* Documented cooperative scope and status-transition constraints.

## 11. Freeze rule

Authorization behavior is frozen.

Any change to roles, permissions, Gates or authorization semantics requires synchronized code, tests and documentation.


## 12. Emergency lock authorization

The emergency account lock and its release are root-only administrative capabilities. Both HTTP actions are registered inside the root back-office route group protected by authentication, active-session enforcement and the super_admin_root role. AuthenticationLockoutController repeats the root-role check at action level. A super_admin, cooperative_admin or user must receive HTTP 403 when attempting either action.

The emergency-locked target is denied by User::isAuthorized(); therefore role and permission checks based on this method also deny access while the lock is active. The emergency lock is not a role, permission or business status transition. Its application and release are audited by the Authentication domain.


## 12. Errata de concordance avec UserPolicy — 7 décembre 2026

Les versions historiques 1.1 à 1.3 ci-dessus consignent des décisions successives ; certains énoncés ne correspondent plus à la Policy réellement présente sur `feature/Marketplace`. Pour décrire le comportement courant, appliquer la matrice suivante, qui prévaut sur les phrases historiques contradictoires :

- `super_admin_root` : annuaire global, gestion des comptes selon permissions, création globale et affectations Root.
- `super_admin` : annuaire limité à son périmètre affecté ; création/invitation des rôles autorisés uniquement dans ce périmètre et avec les permissions correspondantes.
- `cooperative_admin` : peut consulter les comptes `user` de sa propre coopérative, modifier uniquement email/téléphone et déclencher l'envoi d'un lien de reset ; aucun accès inter-coopératives, création/invitation, modification d'adresse personnelle de tiers ou gestion des rôles/statuts/affectations.
- `user` : aucun annuaire ni gestion de comptes ; propre profil self-service uniquement.
- `super_admin_root` est exclu du self-service de profil interne décrit par `viewOwnProfile` / `updateOwnProfile`; ces méthodes autorisent `super_admin`, `cooperative_admin` et `user` uniquement lorsque l'acteur et la cible sont le même compte.

Cette matrice est alignée sur `UserPolicy`, `config/authorization.php`, `PermissionSeeder`, les contrôleurs UserManagement/PersonalAddress et les tests Feature. La Policy ressource impose le rôle cible `user` et le périmètre de coopérative ; les permissions seules ne suffisent pas.

La suite complète `php artisan test` est rapportée verte par l'utilisateur le 7 décembre 2026 ; les contrôles navigateur et le test Pint restent à confirmer.

## Addendum — distinction entre gestion de comptes et profil personnel — 7 décembre 2026

La matrice ci-dessus décrit les permissions de gestion d'autres comptes et les transitions de cycle de vie. Elle ne doit pas être interprétée comme interdisant le self-service du compte courant.

Règle d'implémentation actuelle :
- super_admin, cooperative_admin et user peuvent modifier leur propre profil via les abilities viewOwnProfile et updateOwnProfile.
- super_admin_root est exclu de cette route de self-service.
- Cette capacité ne confère aucun droit sur les autres utilisateurs et ne modifie pas la matrice users.*.
- UserProfileControllerTest et la suite complète php artisan test ont été rapportés verts par l'utilisateur le 7 décembre 2026 ; cela ne remplace pas une recette UI navigateur.

La matrice de gestion des comptes, les permissions users.* et les restrictions de périmètre restent inchangées.


## Addendum de concordance Policy / service — 7 décembre 2026

L'audit a relevé un écart entre UserPolicy::canManageOwnProfile() (qui autorisait super_admin, cooperative_admin et user) et UserProfileService::updateOwnProfile() (qui refusait super_admin). Cet écart a été corrigé sur feature/Marketplace : le service accepte désormais les trois rôles internes, toujours pour le compte courant uniquement. Le rôle super_admin_root reste exclu du self-service interne.

Le test UserProfileControllerTest a été étendu pour couvrir l'affichage du profil par les trois rôles et la modification personnelle par super_admin. Les tests doivent être réexécutés localement après récupération de la branche ; aucun résultat de cette nouvelle couverture n'est déclaré avant cette exécution.


## Rectification routes / Policy — conflit résolu le 7 décembre 2026

Le constat historique de middleware plus large que la Policy et le point d'arbitrage qui suivaient sont résolus. `cooperative_admin` dispose maintenant de la consultation/édition limitée des comptes `user` de sa propre coopérative et du reset par lien sécurisé, sans création/invitation ni accès aux autres coopératives. Les règles détaillées et les références de code sont données dans la matrice ci-dessus et l'addendum suivant.


## Addendum de décision et d'implémentation — cooperative_admin / comptes user — 7 décembre 2026

Cet addendum remplace les paragraphes contradictoires des sections 12 et 13 ci-dessus qui indiquent que `cooperative_admin` n'a aucun accès aux fiches des autres utilisateurs ou que ce périmètre reste à arbitrer.

La règle métier validée et implémentée est la suivante :

- consultation de la liste et de la fiche des comptes dont le rôle opérationnel unique est `user`, uniquement dans la coopérative de l'acteur ;
- modification limitée à l'adresse e-mail et au téléphone de ces comptes ;
- possibilité de déclencher l'envoi d'un lien de réinitialisation sécurisé à un compte `user` actif de la même coopérative ; le titulaire choisit lui-même son nouveau mot de passe ;
- aucun accès aux comptes d'une autre coopérative ;
- aucune création/invitation, modification d'adresse personnelle d'un tiers, changement de rôle/statut/affectation ou suppression ;
- droits Root et Super Admin inchangés par cette décision.

Les permissions `users.view`, `users.update` et `users.password_reset` sont distinctes. L'absence de `users.create` et `users.invite` pour `cooperative_admin` est intentionnelle. La Policy ressource vérifie également le rôle cible et le périmètre ; les permissions seules ne suffisent pas.

Références vérifiées : `UserPolicy`, `config/authorization.php`, `PermissionSeeder`, `UserManagementController`, `PersonalAddressController`, vues back-office et tests Feature `UserManagementControllerTest`. L'utilisateur confirme les tests ciblés verts localement le 7 décembre 2026. La recette navigateur reste distincte.


## Rectification de concordance UserPolicy — 8 décembre 2026

La règle effective de la branche `feature/Marketplace` est désormais plus restrictive que les matrices historiques ci-dessus pour `cooperative_admin` :

- `viewAny` : refusé au `cooperative_admin`, même si le rôle possède `users.view`. L'annuaire/liste des utilisateurs est réservé à `super_admin_root` et `super_admin` autorisés.
- `view` : le `cooperative_admin` peut consulter uniquement une fiche cible classée comme compte interne `user`, dans sa propre coopérative, avec `users.view`. Les comptes hors périmètre et les autres rôles sont refusés.
- `update` : refusé au `cooperative_admin`, y compris pour un compte `user` de sa coopérative. La Policy ne lui accorde pas de modification de fiche d'un tiers.
- `sendPasswordReset` : reste possible pour un compte `user` actif dans le périmètre autorisé, avec la permission distincte `users.password_reset`. `users.invite` ne remplace pas cette permission.

Les paragraphes historiques qui accordaient à `cooperative_admin` l'accès à la liste, l'édition des coordonnées ou l'usage de `users.update` ne décrivent donc plus le comportement de la Policy courante. Le self-service du propre profil reste une ability distincte (`viewOwnProfile` / `updateOwnProfile`) et n'accorde aucun droit sur la fiche d'un tiers.

Tests de référence : `tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyTest.php`. Exécution locale requise après récupération des commits ; aucun résultat PHPUnit n'est déclaré par cette mise à jour documentaire.


## Rectification fonctionnelle — consultation des utilisateurs par cooperative_admin — 8 décembre 2026

La règle validée est que `cooperative_admin` peut consulter les comptes ayant le rôle opérationnel `user` de sa propre coopérative. En conséquence :

- `viewAny` est autorisé à `cooperative_admin` avec `users.view` ; il ouvre uniquement la liste filtrée par la coopérative de l'acteur.
- `UserManagementController::index` applique le filtre `cooperative_id = actor.cooperative_id` et limite les résultats aux comptes de rôle `user` pour ce rôle. Ce filtrage serveur est obligatoire, y compris lorsque l'utilisateur modifie les paramètres de recherche ou les filtres URL.
- `view` autorise une fiche individuelle uniquement si la cible est un compte `user` de la même coopérative et si `users.view` est présent. Une cible d'une autre coopérative ou d'un autre rôle est refusée.
- La consultation n'accorde pas la modification d'une fiche de tiers : `update` reste refusé au `cooperative_admin`. Les actions de reset restent séparées et nécessitent `users.password_reset`.
- Le self-service du compte courant reste distinct de la gestion des autres utilisateurs.

Cet addendum remplace les rectifications du 8 décembre qui interdisaient `viewAny` au `cooperative_admin`. Il ne modifie pas les droits de création, d'invitation, de changement de rôle/statut ou d'affectation.

Test Policy de référence : `UserPolicyTest::test_cooperative_admin_can_view_users_only_in_own_cooperative`. L'exécution PHPUnit locale reste à confirmer.
