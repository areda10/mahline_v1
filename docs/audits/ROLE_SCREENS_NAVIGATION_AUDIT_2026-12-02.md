# Audit des écrans et navigation par rôle — 2 décembre 2026

Branche : `feature/Marketplace`  
Périmètre : `super_admin`, `cooperative_admin`, `user`, `customer`  
Référence visuelle : navigation Root dans `resources/views/layouts/root.blade.php`.

## Résultat de la réorganisation

- Les layouts `admin` (super_admin et cooperative_admin), `user` et `customer` utilisent maintenant des menus regroupés inspirés du Root : accueil/tableau de bord, domaines fonctionnels, compte.
- Les notifications sont placées dans la zone d’actions en haut à droite, séparées du menu de navigation. Le composant existant `notifications._bell` est réutilisé : compteur non lu, aperçu et accès à la page complète.
- Le bouton POST de déconnexion est placé dans la même zone en haut à droite. Les routes de logout existantes sont conservées (`authentication.logout` pour comptes internes, `customer.logout` pour customer) avec CSRF.
- Le super_admin voit les menus Gestion / Activité / Mon compte ; cooperative_admin voit Ma coopérative / Opérations / Mon compte ; user voit Activité / Mon compte ; customer voit Achats / Finance / Mon compte.
- Les menus du catalogue de la coopérative active sont regroupés dans un menu séparé, et restent conditionnés par les Gates `viewAny`.
- Les liens Root et Carrier n’ont pas été modifiés dans cette réorganisation.

## Inventaire des écrans couverts par l’audit statique

L’inventaire de l’arborescence recense 85 fichiers Blade dans les répertoires de back-office, customer, user, notifications et espaces Root/Carrier, incluant des fragments/formulaires et documents PDF. Tous ne sont pas des pages navigables. L’affectation réelle se fait par routes, contrôleurs, layouts et autorisations ; ci-dessous les vues navigables de l’aire demandée.

### super_admin — layout `layouts.admin`

| Écran / groupe | Vues principales | Vérification |
|---|---|---|
| Tableau de bord | `backoffice/dashboard`, `super-admin/dashboard` | Entrée du menu |
| Coopératives affectées | `backoffice/cooperatives/index`, `show` | Menu « Gestion » ; scope par affectation à valider par tests |
| Utilisateurs | `backoffice/users/index`, `show`, `edit` | Menu retiré du rôle coop-admin ; Gate et scope super_admin existants |
| Inventaire | `backoffice/inventory/index`, `count-sessions/show` | Menu « Activité » |
| Commandes | `orders/cooperative/index`, `show` | Menu « Activité » |
| Factures | `finance/invoices/index`, `show`, PDF | Lien conditionné par `finance.invoices.view` |
| Catalogue coopératif | catalogues, catégories, produits, variantes | Menu contextuel seulement si coopérative active et Gate autorise |
| Sécurité | sessions, appareils, jetons API, mot de passe | Regroupé dans « Mon compte » ; endpoints avec middleware de session active |

### cooperative_admin — layout `layouts.admin`

| Écran / groupe | Vues principales | Vérification |
|---|---|---|
| Tableau de bord / fiche coopérative | `backoffice/dashboard`, `backoffice/cooperatives/index` | Menu « Ma coopérative » |
| Catalogue | catalogues, catégories, produits, variantes | Menu contextuel avec Gates |
| Commandes et stock | `orders/cooperative/index`, `show`, `backoffice/inventory/index` | Menu « Opérations » |
| Factures | factures et PDF | Affichage seulement avec permission Finance |
| Profil et sécurité | profil, adresse, sessions, appareils, jetons API, mot de passe | « Mon compte » ; chaque route garde ses middleware |

**Contrôle d’autorisation important :** les routes de gestion utilisateurs sont déclarées dans le groupe back-office qui accepte aussi `cooperative_admin`, mais la `UserPolicy` refuse la consultation globale, la création et l’invitation pour ce rôle. Les vues et actions doivent donc continuer à appeler les Gates ; ne pas se fier à la seule visibilité du menu. Le lien de gestion des utilisateurs n’est plus présenté dans le menu cooperative_admin.

### user — layout `layouts.user`

| Écran | Vue | Vérification |
|---|---|---|
| Tableau de bord | `user/dashboard` | Accueil |
| Commandes à préparer | `orders/cooperative/index`, `show` | Accès limité par middleware et règles de sous-commande |
| Stock | `backoffice/inventory/index` | Route et politiques existantes |
| Profil | `identity/profile/edit` | Menu « Mon compte » |
| Sécurité | changement de mot de passe, sessions, appareils | Menu « Mon compte » et session active |
| Notifications | `notifications/index` | Accès au compteur et à l’historique |

### customer — layout `layouts.customer`

| Écran | Vue | Vérification |
|---|---|---|
| Espace client | `customer/dashboard` | Accueil |
| Boutique | `storefront/products/index`, `show` | Menu « Achats » |
| Panier et checkout | `storefront/cart`, `checkout` | Menu « Achats » ; rôle customer exigé pour checkout |
| Commandes | `customer/orders/index`, `show` | Menu « Achats » |
| Factures et reçus | finance customer index/show/PDF | Menu « Finance » |
| Profil et adresses | `customer/profile/edit` | Menu « Mon compte » |
| Sécurité | mot de passe, appareils de confiance | Menu « Mon compte » |
| Notifications | `notifications/index` | Compteur et historique |

## Constats et décisions

1. **Navigation hétérogène** — les espaces user/customer/admin mélangeaient menu fonctionnel, profil, sécurité, notification et logout dans une seule ligne. Corrigé au niveau des layouts.
2. **Actions de compte dispersées** — notification customer était intégrée au nav et la déconnexion aux liens. Désormais les actions sont en haut à droite.
3. **Lien utilisateurs côté cooperative_admin** — la route est partagée avec super_admin, mais les Gates UserPolicy refusent les privilèges globaux/creation/invitation à cooperative_admin. Le menu ne propose donc plus ce parcours ; vérifier les contrôles directs avec tests feature.
4. **Navigation contextuelle catalogue** — conserve les contrôles `can(viewAny)`; le menu ne remplace aucune policy.
5. **Notifications** — le composant partagé interroge le compteur et les cinq notifications récentes à chaque rendu. Fonctionnel selon le composant existant ; à surveiller pour optimisation si le trafic augmente.
6. **Responsive** — menus scrollables horizontalement sur petits écrans, dropdowns clavier/tactile, zone de clic ≥ 40–44 px. Cela constitue une correction CSS structurelle, pas une validation visuelle sur navigateur.

## Vérifications à exécuter localement

Les tests et le build ne sont pas exécutés depuis cette modification GitHub. Après pull :

```bash
git pull origin feature/Marketplace
php artisan view:clear
php artisan test --filter=NotificationCenterTest
php artisan test --filter=UserPolicyTest
php artisan test --filter=UserManagementControllerTest
php artisan test --filter=CustomerAuthenticationIsolationTest
php artisan test
npm run build
```

Contrôle navigateur manuel recommandé : ouvrir chaque rôle aux largeurs 360, 390, 768, 1024 et 1440 px ; vérifier dropdowns, focus clavier, compteur de notification, logout POST, routes 403/404 attendues et l’absence de débordement horizontal. L’audit est statique à partir de l’arborescence, des layouts, routes et UserPolicy ; il ne prétend pas avoir effectué une recette navigateur ou exécuté PHPUnit.
