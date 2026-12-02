# Audit et standardisation responsive MAHLINE — 2026-12-02

## Objectif

Appliquer un socle responsive commun aux interfaces MAHLINE sur ordinateur, tablette et téléphone, sans modifier les règles métier, les permissions, les routes ni les contrats des domaines.

## Périmètre des layouts vérifiés

Le partial partagé `resources/views/layouts/partials/responsive-ui.blade.php` est inclus dans les layouts suivants :

- `layouts/root.blade.php` — Root / administration centrale
- `layouts/admin.blade.php` — Super Admin et Cooperative Admin
- `layouts/user.blade.php` — collaborateur de coopérative
- `layouts/customer.blade.php` — espace client
- `layouts/carrier.blade.php` — société de livraison
- `layouts/storefront.blade.php` — boutique publique

Les pages d'authentification utilisent `resources/css/app.css`, qui contient déjà les règles responsive propres au parcours de connexion et aux formulaires d'authentification.

## Règles communes ajoutées

- Trois plages de présentation : mobile (jusqu'à 680 px), tablette (681 à 1023 px), bureau (à partir de 1024 px).
- Conteneurs fluides avec marges adaptatives et largeur maximale.
- Grilles de tableaux de bord et de formulaires qui se réorganisent sans largeur minimale fixe.
- Cartes, en-têtes, actions et champs capables de rétrécir sans provoquer de débordement horizontal.
- Tableaux conservés lisibles dans une zone de défilement horizontal locale, sans élargir toute la page.
- Boutons et commandes tactiles avec hauteur minimale de 44 px sur mobile.
- Titres adaptatifs, textes longs et identifiants qui peuvent revenir à la ligne.
- Pagination et groupes d'actions qui se replient sur plusieurs lignes.
- Respect de `prefers-reduced-motion` et des focus clavier visibles.

## Contrôle de non-régression

Le changement est limité au CSS partagé. Il ne touche ni aux contrôleurs, ni aux services métier, ni aux policies, ni aux migrations, ni aux données.

## Vérifications restantes dans Laragon

Le dépôt distant ne permet pas de valider le rendu réel dans le navigateur de l'environnement local. Après récupération, vérifier au minimum les largeurs 360 px, 390 px, 768 px, 1024 px et 1440 px sur :

- tableaux de commandes, missions, produits, utilisateurs et encaissements ;
- formulaires de création / modification ;
- tableaux de bord et cartes de statistiques ;
- détails de commande et formulaires d'intervention Root ;
- panier, checkout, profil client et boutique ;
- menus, cloche de notifications, pagination et modales.

Commandes de préparation :

```bash
git pull origin feature/Marketplace
php artisan view:clear
npm run build
```

Puis effectuer les vérifications visuelles dans le navigateur. Aucun test PHPUnit ni test visuel multi-viewport n'est déclaré exécuté par ce commit.


## Mise à jour documentaire — 2 décembre 2026

L'état d'implémentation a évolué depuis la rédaction de cet audit. Pour distinguer les fonctions présentes, les limites V1/V2 et les validations locales restantes, consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../IMPLEMENTATION_STATUS_2026-12-02.md). Les constats datés restent historiques lorsqu'ils décrivent explicitement une révision antérieure.
