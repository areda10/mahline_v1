# Audit UI responsive — espace Customer — 2026-12-02

## Portée
Harmonisation du design et du comportement responsive des pages rattachées au layout `layouts.customer`, sans modifier les routes, autorisations, validations, services ou workflows.

Vues spécifiques vérifiées dans l'arborescence :
- `resources/views/customer/dashboard.blade.php`
- `resources/views/customer/orders/index.blade.php`
- `resources/views/customer/orders/show.blade.php`
- `resources/views/customer/profile/edit.blade.php`
- `resources/views/finance/invoices/index.blade.php` (vue partagée avec l'espace Customer)
- `resources/views/customer/auth/register.blade.php`
- `resources/views/customer/auth/verification-notice.blade.php`

Les pages Customer de commandes, profil, notifications, sécurité, factures et reçus héritant de `layouts.customer` bénéficient du système de styles communs du layout. Les pages d'inscription et de vérification, autonomes, ont reçu un style responsive cohérent.

## Améliorations réalisées
- Hiérarchie visuelle cohérente des titres, cartes, espacements et couleurs.
- Boutons et actions de taille accessible, avec états de focus visibles.
- Formulaires : champs fluides, labels lisibles, erreurs visibles, adaptation en une colonne sur mobile.
- Dashboard : cartes d'accès et résumé du profil plus lisibles.
- Commandes : barre de recherche adaptée aux petits écrans, lignes de commandes empilées, détail et totaux alignés.
- Profil : photo, carnet d'adresses et actions de modification présentés dans des sections distinctes.
- Factures : filtres et actions alignés, liste transformée en cartes sur mobile.
- Navigation : notification et déconnexion restent groupées en haut à droite; le menu se place en dessous et défile horizontalement sur petit écran.
- Inscription et vérification e-mail : formulaires en carte, largeur fluide, contrôles et boutons adaptés au tactile.
- Respect de `prefers-reduced-motion` et focus clavier dans les styles responsive partagés.

## Limites de validation
- Modifications de présentation uniquement; aucune règle métier ni route modifiée.
- Tests PHPUnit, Pint, compilation Vite et vérification visuelle réelle sur navigateur non exécutés depuis cet environnement.
- À contrôler localement à 360, 390, 768, 1024 et 1440 px, en particulier les pages de profil/adresses, commande détaillée, factures et reçus.

## Correction complémentaire — action de facture mobile

- Le lien « Consulter la facture » est maintenant contraint à la largeur disponible dans la carte mobile (`box-sizing`, `min-width: 0`, `max-width: 100%`).
- Le libellé peut revenir à la ligne (`white-space: normal`, `overflow-wrap: anywhere`) afin d'éviter sa coupure et le débordement horizontal.
- Correction du 2026-12-02 : commit `ff3da29407d351d77b186f5d0beb1df30d3ec863`.
- Validation visuelle sur navigateur et tests locaux : à effectuer après récupération du commit.
## Correctif confirmé par la capture iPhone — carte facture trop large

La capture DevTools montrait que la règle générale ne supprimait pas la largeur minimale du tableau héritée de `.table-wrap table` dans le partial responsive. Le tableau de factures restait donc plus large que le viewport, même si le lien d'action avait `max-width: 100%`.

Le CSS mobile de la vue partagée `resources/views/finance/invoices/index.blade.php` a été corrigé pour :
- surcharger explicitement `min-width` du tableau à 0 et `width` à 100 % avec un sélecteur plus spécifique ;
- garder les cartes et pistes Grid en `minmax(0, 1fr)` ;
- permettre aux références de commande et aux montants de se casser à la ligne sans agrandir la carte ;
- faire occuper au bouton toute la largeur disponible dans sa cellule, sans dépasser.

Commit correctif : `89b7a5f882e385330159daa62ce526d4762741c5`.

Le rendu doit être rechargé et vérifié dans le navigateur local ; ce commit n'a pas été exécuté dans Laragon ni validé visuellement après modification.
## Reçus client — contraste du tableau et action consulter

Vue améliorée : `resources/views/finance/receipts/index.blade.php`.
- Tableau desktop : en-tête contrasté, séparateurs horizontaux renforcés, alternance de fond et survol des lignes.
- Référence mise en évidence ; type de reçu présenté en badge ; montant avec chiffres tabulaires.
- Action « Consulter le reçu » stylée comme un bouton principal, avec cible tactile suffisante.
- Mobile : lignes converties en cartes indépendantes, libellés de colonnes visibles, bouton pleine largeur contenu dans la carte.
- Pagination conservée et affichée sous le tableau.

Commit : `d06896d18e162db4b4ed617ef2e82890b31d0bd5`.
Tests et validation navigateur mobile/desktop non exécutés à distance.