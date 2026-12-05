# MAHLINE — Revue UI des écrans par domaine

**Date :** 2 décembre 2026  
**Branche :** `feature/Marketplace`  
**Base de revue :** audit des 113 vues Blade et contrôles statiques documentés dans `MAHLINE_UI_DOMAIN_FINANCE_AUDIT_2026-12-02.md`.

## Objectif

Rendre les écrans plus faciles à lire et à utiliser sur ordinateur, tablette et mobile, sans modifier les règles métier, permissions, contrats inter-domaines ni flux de commande.

## Couverture de la revue

Les 113 vues Blade recensées lors de l'audit précédent couvrent les groupes suivants :

| Groupe de vues | Écrans et parcours contrôlés |
|---|---|
| Authentification / Identity | connexion, invitation, activation, mot de passe, profil, adresses, sécurité et appareils |
| Back-office partagé | tableaux de bord, listes, détails, création/modification, filtres, pagination et actions |
| Root / Super-admin | gestion des comptes, coopératives, catalogue, paramètres et administration |
| Cooperative-admin / User | espace coopérative, produits, stock, commandes, préparation et profil |
| Customer / Sales | boutique, recherche, filtres, produit, panier, checkout, commandes et profil |
| Orders | listes et détails des sous-commandes, décisions, préparation et états |
| Delivery | missions à traiter, en cours, livrées, détail et collecte COD |
| Finance | factures, PDF, reçus, historiques et vues d'accès |
| Inventory / Products | catalogue, catégories, produits, variantes, stock et formulaires |
| Notifications / Localization | centre de notifications et données d'adresse/localisation |
| Layouts et composants | navigation, alertes, tableaux, cartes, formulaires, responsive et accès clavier |

## Constats UI transversaux

- Les layouts de rôles ont évolué séparément : tailles de boutons, marges, tableaux, formulaires et styles d'alertes ne sont pas totalement homogènes.
- Les vues Blade utilisent parfois des styles locaux ou inline ; une refonte intégrale de chaque écran en une seule passe risquerait de modifier involontairement des comportements spécifiques.
- Les tableaux de gestion doivent rester lisibles sans écraser les colonnes : le défilement horizontal contrôlé est préférable à une réduction excessive de police.
- Les formulaires doivent conserver un label explicite, une erreur près du champ et un focus clavier visible.
- Les actions destructives ou de transition de statut doivent garder leur distinction visuelle et leur confirmation métier existante.
- La boutique a son propre langage visuel ; les styles communs ne doivent pas dégrader ses cartes et filtres.

## Codage appliqué

Fichier partagé : `resources/views/layouts/partials/responsive-ui.blade.php`.

Ajouts complémentaires, sans changement de contrôleur ni de route :
- cohérence des polices et hauteurs minimales des champs ;
- bordures et limites de largeur cohérentes pour les contrôles ;
- affichage robuste des alertes et erreurs longues ;
- lisibilité des cellules et en-têtes de tableaux ;
- état vide plus confortable ;
- pagination adaptable ;
- alignement des cellules pour les écrans explicitement en RTL ;
- ajustements des cartes et titres sur petits écrans.

La couche reste complémentaire aux styles propres à chaque layout et ne remplace pas les classes/domain-specific CSS.

## Vérifications restantes avant validation visuelle

Cette passe GitHub est une revue de code et une amélioration de styles partagés. Elle ne constitue pas une validation navigateur réelle. Après synchronisation locale, vérifier les vues avec données et états réels :

1. ordinateur (largeur 1366 px) et téléphone (360/390 px) ;
2. navigation, menus, filtres, pagination et retours ;
3. formulaire invalide, erreurs longues, succès et état vide ;
4. listes avec nombreuses colonnes et valeurs longues ;
5. boutons de décision / statut selon les permissions ;
6. boutique, panier et checkout ;
7. commandes, missions de livraison, factures PDF et reçus ;
8. clavier seul, focus visible et affichage RTL.

## Limites

- Aucun test PHP ou test navigateur n'a été exécuté dans l'environnement Laragon de l'utilisateur.
- Le contrôle statique précédent ne remplace pas les tests interactifs responsive ni l'audit de contraste automatisé.
- Aucun changement de règles d'accès, de lifecycle, de contrat de domaine ou de modèle de données n'est inclus dans cette amélioration UI.
