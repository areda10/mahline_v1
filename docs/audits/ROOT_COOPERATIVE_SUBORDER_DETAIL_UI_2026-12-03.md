# Refonte UI — détail sous-commande Root — 2026-12-03

Vue concernée : `resources/views/orders/cooperative/show.blade.php` (détail de la sous-commande dans le back-office Root).

## Changements visuels
- En-tête renforcé avec référence de sous-commande, commande parent et coopérative, ainsi qu'un retour clairement accessible.
- Cartes plus cohérentes, espacements et hiérarchie des titres harmonisés.
- Résumé sous forme de grille de description lisible avec libellés et valeurs distingués ; bascule en une colonne sur mobile.
- Panneaux de décision administrative et d'intervention Root visuellement différenciés, formulaires en grille desktop et en colonne mobile, boutons pleine largeur sur petit écran.
- Zone de mission Delivery, événements transporteur et historique des décisions avec présentation de type chronologie.
- Bloc adresse séparé et lisible.
- Tableau des articles avec en-têtes contrastés, lignes alternées et défilement horizontal contenu sur mobile.
- Champs, zones de motif et boutons limités à la largeur du conteneur pour prévenir les débordements.

## Sécurité et logique
Les routes, méthodes HTTP, conditions d'affichage, validations, services métier et permissions n'ont pas été modifiés. Les interventions Root continuent d'utiliser les actions existantes avec motif et flux Orders/Delivery/Inventory.

## Vérification
Le code a été modifié sur `feature/Marketplace`. Les tests Laravel, Pint, compilation Vite et inspection navigateur locale ne sont pas exécutés depuis cette session. Valider les tailles 360/390/768/1024/1440 px, et vérifier le contenu de la mission et les boutons selon les statuts.
