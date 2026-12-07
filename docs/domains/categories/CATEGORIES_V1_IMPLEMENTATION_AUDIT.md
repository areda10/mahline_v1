# Categories V1 — audit d'implémentation

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie initiale des 6 fichiers PHP du domaine et de ses liaisons ; revue complète des parcours UI et de la publication marketplace à poursuivre

## 1. Responsabilité

Categories possède les catégories globales MAHLINE et les catégories locales d'une coopérative. Une catégorie peut être hiérarchique et être associée à plusieurs produits. Products reste propriétaire des produits ; Categories possède la taxonomie et les pivots category_product.

## 2. Modèle et données

Table categories :
- ULID primaire ;
- cooperative_id nullable : NULL signifie catégorie globale ;
- parent_id nullable : NULL signifie catégorie racine ;
- name, slug, description ;
- is_active, sort_order ;
- translations JSON nullable ;
- colonnes d'audit, timestamps, soft delete ;
- scope_key et active_slug calculés pour garantir l'unicité des slugs actifs dans chaque périmètre global/coopérative ;
- FK cooperative_id et parent_id avec suppression restrictive.

Le modèle Category utilise HasLocalizedContent, caste translations en array, expose cooperative(), parent(), children() et products(), et fournit les scopes availableFor(), global() et active().

## 3. Hiérarchie et règles de service

CategoryService sépare createGlobal() et createForCooperative(). Le périmètre de création est fixé par la méthode de service et n'est pas laissé libre au formulaire. Le parent doit être validé dans le même périmètre. La mise à jour ne permet pas de changer cooperative_id ; elle verrouille la ligne et vérifie le parent lors d'un changement de parent.

Les slugs sont normalisés et rendus uniques dans le périmètre concerné. Les opérations de suppression de branche détachent les pivots category_product. Le service désactive également les produits qui n'ont plus aucune catégorie active après le détachement, avec événement Audit, afin d'éviter de laisser actifs des produits sans catégorie active.

## 4. Autorisations

CategoryPolicy :
- les catégories globales peuvent être consultées avec categories.view, mais leur gestion (création/modification/suppression/restauration/force delete) est Root-only ;
- les catégories locales exigent les permissions categories.* et l'accès au périmètre coopératif ;
- super_admin est limité à ses coopératives affectées ;
- cooperative_admin et user sont limités à leur propre coopérative ;
- un compte non autorisé ou sans permission est refusé.

Les contrôleurs séparent les routes de catégories globales Root, les catégories locales de coopérative et les écrans Root de gestion locale. Les formulaires locaux acceptent translations.ar/en ; la route GlobalCategoryController inspectée n'accepte pas ces champs dans sa validation, malgré le support translations du modèle.

## 5. Liaisons

- Categories → Cooperatives : cooperative_id, parent scopes et accès à la coopérative.
- Categories → Products : many-to-many category_product.
- Categories → Audit : AuditWriter et AuditEntryDTO ; le service peut aussi auditer la désactivation d'un Product.
- Identity/SuperAdminRoot → Categories : contrôleurs Root pour les catégories globales et les catégories locales.
- Marketplace → Categories : les catégories locales doivent être filtrées en fonction de l'état actif et de l'approbation de publication de la coopérative ; vérifier chaque requête publique dans Categories/Products.

## 6. Tests

L'arbre contient des tests Framework pour Category, Policy, Repository, Factory et Seeder, et des tests Feature pour les contrôleurs back-office, catégories globales, catégories locales Root, vues et policy de catalogue. La suite complète php artisan test a été rapportée verte par l'utilisateur le 7 décembre 2026 ; aucun résultat de test nouveau n'est affirmé pour cette passe.

## 7. Écarts et contrôles ouverts

1. Vérifier la couverture des traductions AR/EN pour les formulaires Root globaux et Root locaux ; le modèle et la migration autorisent translations, mais les validateurs de certains contrôleurs ne l'exposent pas.
2. Vérifier le cycle complet de suppression/restauration des branches, les pivots et la désactivation des produits sans catégorie active.
3. Vérifier que les catégories globales et locales sont correctement filtrées sur storefront, fiches produits, panier et checkout après retrait de publication d'une coopérative.
4. Valider sur MySQL les colonnes calculées scope_key/active_slug, unicités et contraintes de parent.
5. Examiner les contrôles de cycle (parent = soi-même ou descendant) et les collisions de slug sur branches concurrentes.
6. Contrôler la cohérence des permissions seedées et des routes par rôle ; le nom de la méthode Policy create(User) ne détermine pas à lui seul le périmètre, qui est imposé par les contrôleurs/services.

## 8. Référence et épuration

Ce rapport devient la référence d'implémentation Categories. Les règles de publication de coopérative, stock, unités, variantes et fiche produit restent dans les documents propriétaires ; ne pas les dupliquer ici. Aucun code, migration, catégorie ou pivot n'a été supprimé.
