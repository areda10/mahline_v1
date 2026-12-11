# Audit des régressions Identity — 9 décembre 2026

## Périmètre

Correction des quatre échecs communiqués dans :
- `CustomerProfileTest` : réouverture du formulaire d'adresse après validation invalide ;
- `UserManagementControllerTest` : libellé de vérification de l'adresse e-mail ;
- `UserManagementControllerTest` : visibilité de l'action de modification sur la fiche ;
- `UserManagementControllerTest` : édition limitée des coordonnées par `cooperative_admin`.

Branche cible : `feature/Marketplace`. Aucun changement ni merge vers `main`.

## Diagnostic et corrections

### 1. Formulaire d'adresse client

Le formulaire utilisait un attribut conditionnel inline sur la balise `details`. Le rendu dépendait des espaces conservés autour de la directive Blade et ne garantissait pas la séquence HTML attendue par le test.

Correction : rendre explicitement deux balises distinctes, `<details open>` lorsque `_address_form_id` correspond à l'adresse en erreur, et `<details>` dans les autres cas. La valeur saisie reste réservée au formulaire sélectionné ; les autres adresses continuent d'afficher leurs valeurs enregistrées.

Fichier : `resources/views/customer/profile/edit.blade.php`.

### 2. Libellé de vérification e-mail

Les deux listes de gestion des utilisateurs (Backoffice et Root) utilisent la même clé `user_management.email_verification`. La traduction française existante était « Vérification de l’e-mail », alors que le contrat d'interface testé attend « Vérification email ».

Correction : harmonisation de la valeur française de cette clé. Les traductions anglaise et arabe existaient déjà. Les deux tableaux réutilisent donc un seul libellé par langue, sans duplication de texte dans les vues.

Fichier : `lang/fr/user_management.php`.
Vues concernées : `resources/views/backoffice/users/index.blade.php` et `resources/views/super-admin-root/users/index.blade.php`.

### 3. Action « Modifier la fiche »

La vue `backoffice.users.show` affichait déjà le lien avec `@can('update', $user)`. Le lien était absent parce que la policy refusait systématiquement l'action `update` à un `cooperative_admin`, alors que le contrôleur et le service de domaine contenaient déjà une prise en charge explicite de ce rôle.

Correction : la policy autorise maintenant le `cooperative_admin` à modifier uniquement un compte ayant le rôle opérationnel `user`, dans sa propre coopérative, avec la permission `users.update`. La vérification de périmètre reste centralisée dans `canAccessUser()`.

Fichiers :
- `app/Domains/Identity/Authorization/Policies/UserPolicy.php`
- `resources/views/backoffice/users/show.blade.php` (lien existant désormais autorisé par la policy).

### 4. Sécurité de l'édition par le cooperative_admin

Le contrôleur valide uniquement `email` et `telephone` lorsque l'acteur est `cooperative_admin`. Le service de domaine applique également une liste blanche de champs et revérifie le rôle cible ainsi que l'appartenance à la coopérative. Les changements de rôle, de coopérative, de prénom/nom et d'adresse personnelle restent interdits à ce rôle.

Correction : alignement de la policy sur ces garanties déjà présentes dans le contrôleur et le service. Les tests couvrent désormais l'accès autorisé à un utilisateur de la coopérative, le refus d'un utilisateur extérieur et le refus d'un autre administrateur de coopérative.

Fichiers :
- `app/Domains/Identity/Authorization/Policies/UserPolicy.php`
- `tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyTest.php`
- `tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php`

## Règles d'accès après correction

| Acteur | Cible | Consulter | Modifier la fiche |
|---|---|---:|---:|
| Root | Comptes internes autorisés par la policy | Oui | Oui, selon permissions |
| Super admin affecté | Utilisateur de coopérative affectée | Oui | Oui, selon permissions |
| Cooperative admin | Utilisateur de sa propre coopérative | Oui | Oui, e-mail et téléphone uniquement |
| Cooperative admin | Utilisateur d'une autre coopérative | Non | Non |
| Cooperative admin | Autre cooperative_admin | Non | Non |
| Cooperative admin | Client ou Root | Non | Non |

La création d'utilisateurs, l'envoi d'invitations, la gestion des rôles/affectations et la modification d'adresse personnelle ne sont pas ouverts au `cooperative_admin` par cette correction.

## Vérifications locales à exécuter

Depuis `C:\laragon\www\Mahline_v1` :

```bash
php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyTest.php
php artisan test tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyBoundaryTest.php
```

Puis lancer l'ensemble du domaine Identity ou la suite complète :

```bash
php artisan test --testsuite=Feature
php artisan test
```

## État de validation

Les corrections ont été poussées sur `feature/Marketplace`. Les tests PHPUnit n'ont pas été exécutés dans l'environnement Laragon de l'utilisateur depuis cette session ; aucun statut « tests verts » n'est revendiqué ici. Les commandes ci-dessus doivent être exécutées localement pour confirmer le résultat sur la base de test réelle.


## Complément d'audit — réouverture du formulaire d'adresse

Le contrôle du test `test_invalid_address_update_preserves_only_the_selected_address_input` a révélé que la requête PATCH du test ne transmettait pas le champ caché `_address_form_id`, contrairement au formulaire Blade réel (`resources/views/customer/profile/edit.blade.php`, champ caché dans chaque formulaire d'adresse).

La vue rouvre un seul panneau lorsque `old('_address_form_id')` correspond à l'identifiant de l'adresse soumise. En cas de région invalide, `CustomerProfileController::updateAddress()` utilise la validation Laravel ; la redirection de validation conserve les anciennes entrées, y compris ce marqueur non validé, lorsque celui-ci a été soumis.

Le test a été corrigé pour transmettre `_address_form_id` avec l'identifiant de l'adresse secondaire. La vue et le contrôleur n'avaient pas besoin d'une modification fonctionnelle pour ce cas. La vérification continue de contrôler que la saisie invalide est conservée et que les deux adresses en base restent inchangées.

Fichier de test : `tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php`.

Validation PHPUnit à exécuter localement :

```bash
php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php --filter=test_invalid_address_update_preserves_only_the_selected_address_input
```

Le test n'a pas été exécuté dans Laragon depuis cette session.
