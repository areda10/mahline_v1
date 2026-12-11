# Audit et correction — libellés d'adresse e-mail et langue du profil

- Date : 9 décembre 2026
- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Commit de correction : `3efa1a27e8328282bbd1f4786a8693c84f3deb06`

## 1. Erreur signalée

Test concerné : `tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php`

```php
app()->setLocale('en');

$this->actingAs($customer)
    ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
    ->get(route('customer.dashboard'))
    ->assertOk()
    ->assertSee('Email address');
```

Le test échouait sur l'absence de « Email address ».

## 2. Cause racine

- `database/factories/UserFactory.php` crée les comptes avec `locale = fr`.
- `bootstrap/app.php` enregistre le middleware `App\\Support\\Http\\Middleware\\ApplyUserLocale`.
- `app/Support/Http/Middleware/ApplyUserLocale.php` applique en priorité la langue enregistrée sur le compte authentifié.
- Le test changeait uniquement la locale globale Laravel à `en`, sans changer la préférence du compte client.
- À la requête HTTP, le middleware réappliquait donc `fr`. Le tableau de bord rendait la traduction française.

La préférence persistante du compte est le comportement attendu. Il ne faut pas contourner ce middleware ni donner priorité à une locale globale temporaire, car cela casserait le choix linguistique enregistré pour les clients et les rôles internes.

## 3. Corrections effectuées

### Test du profil client

Fichier : `tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php`

- Le helper de création de client accepte maintenant une locale, avec `fr` comme valeur par défaut.
- Le test anglais crée un compte dont la préférence enregistrée est `en`, au lieu de modifier uniquement `app()->setLocale()`.
- Le test vérifie le libellé dans le tableau de bord **et** dans la page de profil.
- Un test complémentaire vérifie les libellés français et arabes sur les deux pages.

### Traductions des écrans de gestion des utilisateurs

Fichiers :
- `lang/en/user_management.php`
- `lang/fr/user_management.php`

Normalisation du libellé de la colonne e-mail :
- Anglais : `Email address`
- Français : `Adresse e-mail`

Les écrans Backoffice et Root réutilisent ces clés dans les listes, détails et formulaires de gestion des utilisateurs.

### Traductions des profils

Vérification des clés existantes, sans modification nécessaire :
- `lang/en/customer.php` : `Email address`
- `lang/fr/customer.php` : `Adresse e-mail`
- `lang/ar/customer.php` : `البريد الإلكتروني`
- `lang/en/identity.php` : `Email address`
- `lang/fr/identity.php` : `Adresse e-mail`
- `lang/ar/identity.php` : `البريد الإلكتروني`

Les vues `customer/dashboard.blade.php`, `customer/profile/edit.blade.php` et `identity/profile/edit.blade.php` utilisent déjà les clés de traduction ; aucun libellé anglais/français/arabe n'a besoin d'être codé en dur dans ces vues.

## 4. Périmètre des écrans vérifiés

| Écran | Source du libellé | Résultat |
|---|---|---|
| Dashboard client | `customer.email` | Clé correcte |
| Profil client | `customer.email` | Clé correcte |
| Profil interne (super_admin, cooperative_admin, user) | `identity.email` | Clé correcte |
| Liste utilisateurs Backoffice | `user_management.email` | Libellé harmonisé |
| Détail utilisateur Backoffice | `user_management.email` | Libellé harmonisé |
| Création / édition utilisateur Backoffice | `user_management.email_address` | Clé déjà explicite |
| Liste utilisateurs Root | `user_management.email` | Libellé harmonisé |
| Détail utilisateur Root | `user_management.email` | Libellé harmonisé |
| Création / édition utilisateur Root | `user_management.email_address` | Clé déjà explicite |

## 5. Tests à exécuter localement

Depuis `C:\\laragon\\www\\Mahline_v1`, branche `feature/Marketplace` :

```bash
php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php
php artisan test tests/Feature/Domains/Identity/Users/UserProfileControllerTest.php
php artisan test tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php
```

Puis exécuter la suite complète :

```bash
php artisan test
```

**Statut d'exécution :** les modifications ont été écrites et relues sur GitHub. PHPUnit n'a pas été exécuté dans l'environnement Laragon du développeur depuis cette session ; aucun test n'est donc déclaré vert sur la seule base de la modification du dépôt.

## 6. Décision technique à conserver

La langue affichée pour un utilisateur authentifié est sa préférence persistante enregistrée dans son compte. Les tests de pages authentifiées doivent donc définir la locale du compte de test. Ne pas modifier `ApplyUserLocale` pour contourner un test qui ne prépare pas correctement son utilisateur.
