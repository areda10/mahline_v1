# Audit et harmonisation des tableaux — rôles MAHLINE — 2026-12-03

## Objectif
Rendre les tableaux de données lisibles et leurs actions « consulter / voir / détails » identifiables, de façon commune aux espaces Root, Super Admin, Cooperative Admin, User, Customer, Delivery et à la boutique publique.

## Couverture
Le style commun est chargé depuis `resources/views/layouts/partials/responsive-ui.blade.php` par les layouts :
- `layouts.root`
- `layouts.admin` (Super Admin et Cooperative Admin)
- `layouts.user`
- `layouts.customer`
- `layouts.carrier`
- `layouts.storefront`

Les règles ciblent les tableaux contenus dans `.table-wrap`, `.table-responsive`, `.table-container`, `.table-scroll` ainsi que les tables portant `.data-table`. Elles s'appliquent donc aux listes de commandes, missions, utilisateurs, coopératives, produits, inventaire, finance et aux autres listes qui utilisent ces wrappers/classes.

## Améliorations
- En-têtes contrastés avec fond vert-gris clair, texte renforcé et séparateur plus visible.
- Bordure basse distincte sur chaque ligne et alternance de fond discrète.
- Survol de ligne visible pour suivre facilement l'enregistrement.
- Espacement vertical/horizontal homogène et alignement vertical des cellules.
- Boutons déjà identifiés par les classes `.button`, `.button-small`, `.button-secondary` et `.button-danger` harmonisés dans les cellules de tableau : hauteur tactile, libellé multi-ligne, contraste et largeur limitée au conteneur.
- Ajustement des espacements sur mobile ; le scroll horizontal reste limité au conteneur du tableau et ne doit pas étendre la page.

## Limites
Cette modification est un socle CSS commun. Les vues qui utilisent des tables sans wrapper ni classe `.data-table`, ou des actions avec des classes propriétaires, peuvent nécessiter une adaptation ciblée. Les vues spécialisées (factures et reçus) conservent leurs styles plus spécifiques lorsqu'ils sont chargés après le layout.

## Validation
- Inspection des six layouts : inclusion du partial responsive confirmée.
- Modification de présentation uniquement : aucune route, permission, donnée, action métier ou workflow n'a été modifié.
- Tests PHPUnit, Pint, build Vite et validation visuelle dans le navigateur local non exécutés depuis cette session.
- Vérifier localement les rôles à 360, 390, 768, 1024 et 1440 px, et notamment les tableaux avec plusieurs actions dans une cellule.
