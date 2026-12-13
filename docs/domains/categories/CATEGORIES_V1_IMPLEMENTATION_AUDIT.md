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


## 9. Audit approfondi des mutations Root — 7 décembre 2026

### Défaut corrigé

Le contrôleur Root de gestion des catégories locales (Identity/SuperAdminRoot/CooperativeCategoryController) appelait CategoryService sans transmettre l'acteur sur trois opérations : createForCooperative, update et delete. CategoryService accepte un acteur nullable ; en son absence, il n'écrivait ni created_by/updated_by/deleted_by, ni les événements Audit. Les routes étaient bien protégées par le rôle Root et Gate, mais la traçabilité des mutations Root locales était perdue.

Correctif publié sur feature/Marketplace :
- store transmet désormais request.user() à createForCooperative ;
- update transmet request.user() à CategoryService::update ;
- destroy transmet request.user() à CategoryService::delete ;
- test Feature ajouté pour vérifier les trois événements category.created/category.updated/category.deleted et l'acteur/colonnes d'audit correspondants.

Le contrôleur Root global transmettait déjà l'acteur ; le contrôleur local back-office transmettait déjà l'acteur. Aucun changement de permission n'a été effectué.

### Épuration et dette restante

- Le bloc de code commenté et obsolète dans CategoryService::validateParent a été supprimé ; la validation active via findOrFail et contrôle is_active reste inchangée.
- Les trois contrôleurs (local back-office, Root global, Root local) contiennent des règles de validation proches mais pas identiques. Une factorisation FormRequest/DTO est candidate, à faire sans mélanger les périmètres Root et coopératif.
- CategoryService accepte encore un acteur nullable et ne vérifie pas lui-même les Policies ; les contrôleurs protègent les routes. Les appels internes futurs doivent conserver une autorisation explicite et transmettre l'acteur pour que Audit reste complet. C'est une dette d'architecture, pas une autorisation publique.
- Les validateurs Root globaux et Root locaux n'exposent pas encore les champs translations.ar/en, alors que le modèle stocke translations et le formulaire back-office local les valide. L'édition multilingue de ces surfaces Root reste à compléter.
- CategoriesServiceProvider enregistre CategoryPolicy ; Repository/Service sont résolus par autowiring Laravel.

## 10. Tests et contrôles ouverts mis à jour

Le dépôt contient 6 fichiers PHP sous app/Domains/Categories et 10 fichiers de tests dédiés. Le test Root local d'audit a été ajouté ; le test n'a pas encore été exécuté localement après le correctif. La suite complète rapportée verte par l'utilisateur est antérieure à ce changement.



## 11. Concordance approfondie — 7 décembre 2026

### Périmètre réel

- 6 fichiers PHP dans app/Domains/Categories et 10 fichiers de tests dédiés : 4 Feature (contrôleurs local, Root global, Root local, vues) et 6 Framework (factory, modèle, Policy, Repository, Seeder, Service).
- Trois surfaces de gestion : back-office local, Root global sans contexte coopératif, Root local dans une coopérative sélectionnée. Les trois contrôleurs résident dans Identity/Categories ou Categories selon le périmètre ; les routes et vues sont distinctes.
- Le provider CategoriesServiceProvider enregistre CategoryPolicy ; Repository et Service sont résolus par autowiring.

### Hiérarchie et portée

- `cooperative_id = NULL` identifie une catégorie globale MAHLINE ; `parent_id = NULL` identifie une racine.
- Une catégorie globale peut être parente d'une catégorie globale ou locale. Une catégorie locale ne peut être parente que d'une catégorie de la même coopérative. Le service refuse un parent inactif, inexistant, la catégorie elle-même, un descendant et les cycles existants.
- Le périmètre ne peut pas être changé par update ; le service retire cooperative_id des attributs de mise à jour.
- `availableFor(cooperativeId)` inclut les catégories globales et celles de la coopérative ; `global()` et `active()` sont des scopes séparés.
- Le slug est unique par périmètre (global ou coopérative), parmi les catégories non supprimées. La migration utilise `scope_key` et `active_slug` générés et un index unique.

### Suppression de branche et effets sur Products

- Suppression d'une branche locale : le service collecte récursivement les descendants du même périmètre, détache les pivots category_product, supprime logiquement les catégories de la branche, puis désactive uniquement les produits qui n'ont plus aucune catégorie active. Les produits ne sont pas supprimés.
- Suppression d'une branche globale : les descendants globaux sont supprimés récursivement ; les enfants locaux directs sont conservés et deviennent racines (`parent_id = NULL`), leurs sous-arbres locaux restent intacts ; les pivots des catégories globales supprimées sont détachés ; les produits sans catégorie active sont désactivés.
- Les mutations sont transactionnelles et auditables si un acteur est transmis. Le correctif Root local transmet désormais l'acteur sur create/update/delete ; les appels internes avec acteur null ne produisent pas d'audit et doivent rester réservés à des cas contrôlés.

### Autorisations et traduction

- Consultation : les catégories globales sont visibles aux comptes autorisés avec `categories.view`; les locales nécessitent en plus l'accès au périmètre.
- Gestion des catégories globales : Root uniquement avec permission correspondante. Gestion locale : Root, super_admin affecté, cooperative_admin et user de sa coopérative, sous permission et statut autorisé.
- Le modèle utilise HasLocalizedContent et translations JSON. Le formulaire local back-office permet translations.ar/en ; les contrôleurs Root global et Root local n'acceptent pas encore ces champs dans leurs validateurs. Ne pas présenter la traduction comme complète sur les interfaces Root.

### Persistance et test

- Tables categories et category_product, migrations dans database/migrations ; FK category_product cascade supprime les pivots lors d'une suppression physique, pas les produits.
- 10 tests dédiés couvrent les services, politiques, vues, routes locales/Root et les cas de branche. Le test de global routes utilise Gate::before(true) pour isoler le contrôleur : la Policy est couverte séparément par CategoryPolicyTest.
- Les colonnes calculées et index uniques doivent être validés sur MySQL réel ; tests SQLite ne prouvent pas leur comportement.

### Épuration et points à traiter

1. Les trois contrôleurs ont des validations proches mais non identiques ; une FormRequest commune avec règles contextuelles est candidate, sans fusionner les périmètres Root/global/local.
2. Les champs translations.ar/en doivent être exposés dans les deux interfaces Root, avec tests.
3. Les pivots produit-catégorie sont gérés indirectement par le service de suppression de branche ; aucun écran dédié d'association produit-catégorie n'a été trouvé dans le domaine Categories au HEAD audité.
4. Les tests MySQL de slug généré, parent et contraintes FK restent à exécuter.
5. Le service accepte actor nullable et ne fait pas de Policy lui-même ; conserver les Gate dans chaque contrôleur et auditer tout futur appel direct.


## Addendum de vérification approfondie — 7 décembre 2026

### Hiérarchie et périmètres exacts

- Une catégorie globale peut avoir un parent global et être parent d'une catégorie locale.
- Une catégorie locale peut être enfant d'une catégorie globale ou d'une catégorie de la même coopérative ; elle ne peut pas dépendre d'une catégorie locale d'une autre coopérative.
- Le service refuse un parent inactif, l'auto-parentage et tout déplacement qui crée un cycle. Le changement de cooperative_id est retiré des données de mise à jour.
- Les slugs actifs sont uniques par périmètre global ou coopérative grâce à scope_key + active_slug ; le service génère un suffixe en cas de collision séquentielle.

### Suppression de branches : comportement métier réel

- Suppression d'une branche locale : supprime logiquement toute la sous-branche locale, détache ses pivots category_product et désactive chaque produit qui n'a plus aucune catégorie active. Les produits ne sont pas supprimés.
- Suppression d'une branche globale : supprime logiquement les catégories globales descendantes uniquement ; les catégories locales enfants sont préservées et leur parent_id est mis à NULL. Les produits liés à la branche globale sont détachés ; ceux qui n'ont plus aucune catégorie active sont désactivés.
- Le service détecte les cycles pendant la collecte de branche et verrouille les lignes. Les opérations sont transactionnelles et auditables lorsque l'acteur est transmis.
- La suppression de branche est destructive au niveau des associations et des états produits : aucun workflow de restauration n'est exposé dans les contrôleurs examinés. Les permissions Policy restore/forceDelete ne signifient donc pas que ces parcours existent.

### Traductions réellement acceptées

- Category utilise HasLocalizedContent, cast translations en array et la table possède translations JSON via migration du 4 décembre.
- Le contrôleur back-office local accepte translations.ar.name/description et translations.en.name/description.
- Les contrôleurs Root global et Root local n'acceptent pas translations dans leurs validateurs au HEAD audité. Le modèle et la migration ne suffisent donc pas à affirmer que l'interface Root permet de gérer ces traductions.
- La migration 2026_12_04_000001 ajoute translations à products, categories et cooperatives ; elle ne fournit pas de gestion UI universelle.

### Accès et audit

- CategoryPolicy autorise la consultation des catégories globales aux comptes autorisés ayant categories.view ; la gestion des catégories globales est Root-only.
- Les catégories locales sont gérées par Root, super_admin affecté et cooperative_admin/user dans leur coopérative, sous réserve des permissions categories.*.
- Le contrôleur Root local transmet maintenant l'acteur au service pour create/update/delete ; les tests vérifient created_by, updated_by, deleted_by et événements Audit. Le contrôleur Root global transmet également l'acteur.
- Le service accepte encore actor nullable : les appels applicatifs hors contrôleur doivent fournir l'acteur s'ils doivent produire une trace Audit.

### Épuration

Le présent audit est la référence technique unique. Les détails d'accès coopérative, de publication storefront, de produits et d'internationalisation restent dans les documents propriétaires correspondants. Aucun code, catégorie ou pivot n'a été supprimé dans ce lot.


## Addendum de liaison Products — 7 décembre 2026

ProductService valide les catégories globales ou locales actives du périmètre, puis synchronise directement `category_product` lors de la création/mise à jour d'une fiche produit. CategoryService possède aussi le nettoyage de ce pivot lors de la suppression d'une branche et désactive les produits qui n'ont plus de catégorie active. Le pivot est bien la responsabilité de Categories, mais la mutation depuis le formulaire Products ne passe pas encore par un contrat public Categories. La contractisation de cette opération reste une dette d'architecture ; toute évolution doit préserver les catégories globales, le périmètre local, les effets de suppression de branche et la règle produit actif avec catégorie active.
