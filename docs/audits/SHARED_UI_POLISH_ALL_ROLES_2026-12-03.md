# Audit et amélioration UI transversale — 2026-12-03

## Périmètre
Amélioration CSS partagée dans `resources/views/layouts/partials/responsive-ui.blade.php`, chargée par les layouts Root, Super Admin, Collaborateur, Client, Transporteur et Boutique publique.

## Changements
- Champs texte, recherche, sélection, textarea et contrôles `.form-control` : petite bordure vert-gris visible, fond blanc, ombre très légère, état hover et focus clairement identifiable.
- Labels, fieldsets et sections de formulaire : contraste et hiérarchie renforcés.
- Boutons et liens d'action : hauteur tactile, arrondi cohérent, états hover/press/disabled, prévention des débordements et retour à la ligne du libellé.
- Actions et formulaires : espaces réguliers et adaptation des groupes sur les petits écrans.
- Cases à cocher/radios : accent MAHLINE et alignement.
- Fin de page : animation d'entrée « ressort » discrète sur footer, avec rebond amorti; elle ne modifie pas la position de défilement. Respect de `prefers-reduced-motion`.
- Défilement vertical natif conservé; tables restent scrollables horizontalement dans leur conteneur.

## Limites et vérification
Cette couche commune améliore le rendu des pages qui utilisent les layouts MAHLINE; elle ne remplace pas l'inspection visuelle page par page. Les styles locaux très spécifiques peuvent encore prendre le dessus, et les éléments sans classe standard peuvent nécessiter un correctif ciblé. Aucun workflow, permission, validation métier ou statut de commande n'a été modifié.

Tests PHPUnit, compilation Vite et vérification navigateur locale non exécutés depuis cet environnement. Après récupération, tester les formulaires, boutons et pieds de page dans chaque espace, sur desktop et mobile.
