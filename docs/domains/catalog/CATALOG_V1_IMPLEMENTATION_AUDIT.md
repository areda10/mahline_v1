# Catalog V1 — audit d'implémentation

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie initiale des 8 fichiers PHP du domaine et de ses liaisons ; revue complète des vues/routes et exécution locale à poursuivre

## 1. Responsabilité

Catalog possède l'entité Catalog : un regroupement commercial de produits appartenant à une seule coopérative. Le produit lui-même appartient à Products. Le rattachement est une relation many-to-many via catalog_product ; Catalog ne devient pas propriétaire des données Product.

## 2. Modèle et persistance

Table catalogs :
- ULID primaire ;
- cooperative_id obligatoire vers cooperatives ;
- name, slug, description nullable, is_active ;
- colonnes d'audit, timestamps, soft delete ;
- active_slug calculé et unicité du slug actif par coopérative ;
- index de portée coopérative et état actif.

Le modèle expose cooperative() et products(). Les produits sont associés via catalog_product avec timestamps et clé primaire composite. La suppression du catalogue ne doit pas supprimer les produits : CatalogService détache/supprime uniquement le catalogue selon le workflow et la relation pivot.

## 3. Services

CatalogService et CatalogRepository prennent en charge :
- pagination par coopérative avec limite per_page 1–100 ;
- recherche d'un catalogue dans le périmètre de sa coopérative ;
- création avec nom obligatoire et slug unique par coopérative ;
- mise à jour sous transaction et verrouillage de ligne ;
- ajout/retrait d'un produit avec contrôle de périmètre ;
- suppression logique sans suppression des produits ;
- journalisation Audit si un acteur est fourni.

CatalogPdfService génère un PDF A4 des produits actifs et de leurs variantes actives, avec image principale si disponible. Il désactive le chargement d'images distantes ; les médias sont lus depuis le stockage applicatif. WebP est converti en PNG lorsque GD est disponible ; les types non supportés sont omis.

## 4. Autorisations

CatalogPolicy vérifie l'état autorisé du compte, les permissions catalogs.* et l'accès à la coopérative :
- super_admin_root : périmètre global ;
- super_admin : coopératives affectées uniquement ;
- cooperative_admin et user : coopérative portée par leur compte ;
- autres rôles : refusés.

Le téléchargement PDF est limité à super_admin_root et super_admin autorisés dans le périmètre. Les contrôleurs de Catalog et ceux de l'espace Root utilisent la Policy et résolvent la coopérative avant de manipuler le catalogue.

## 5. Interface

Les vues back-office couvrent index, create, edit, show et PDF. Les vues Root sont séparées dans Identity/SuperAdminRoot et ciblent un catalogue d'une coopérative précise. Le domaine Catalog contient ses contrôleurs et services ; les contrôleurs Root restent dans le domaine Identity, comme choix de composition de l'espace d'administration.

## 6. Liaisons

- Catalog → Cooperatives : cooperative_id et relation belongsTo.
- Catalog → Products : relation many-to-many products/catalog_product.
- Catalog → Audit : AuditWriter et AuditEntryDTO.
- Catalog → Media : CatalogPdfService lit Product::primaryImage et Media depuis le stockage ; Catalog ne possède pas les fichiers.
- Identity/SuperAdminRoot → Catalog : contrôleurs Root, Policy et services du domaine.

La migration catalog_product utilise des FK vers catalogs et products avec cascadeOnDelete. Cela ne change pas la propriété des produits : la suppression d'un catalogue supprime les liens pivot, pas les lignes products.

## 7. Traductions

La migration 2026_12_04_000001_add_translations_to_catalog_entities.php ajoute translations uniquement à products, categories et cooperatives. Elle n'ajoute pas cette colonne à catalogs. Catalog ne caste pas translations et n'utilise pas HasLocalizedContent. Les noms/descriptions de catalogue ne sont donc pas actuellement gérés par ce mécanisme de contenu multilingue.

## 8. Tests et limites

L'arbre contient des tests Framework pour Catalog, Policy, Repository, Service et PDF, et des tests Feature pour les contrôleurs back-office/Root et les vues. La suite complète php artisan test a été rapportée verte par l'utilisateur le 7 décembre 2026 ; aucun résultat d'exécution nouveau n'est affirmé pour ce lot documentaire.

À contrôler : parcours complet de gestion de catalogue pour Root/super_admin/cooperative_admin, impossibilité d'ajouter un produit d'une autre coopérative, comportement des catalogues inactifs sur les pages publiques, téléchargement PDF avec/sans GD, permissions réelles et cohérence des vues Root. Le slug unique calculé par colonne générée doit être validé sur MySQL vierge et rollback.

## 9. Référence et épuration

Ce rapport devient la référence d'implémentation Catalog. Les règles Products, catégories et visibilité marketplace restent dans les documents propriétaires correspondants ; ne pas recopier les mêmes règles de stock, variantes, catégories ou publication ici. Aucun code, migration ou table n'a été supprimé.


## 10. Revue des suppressions, droits et routes — 7 décembre 2026

### Suppression logique et pivot

CatalogService::delete marque le catalogue supprimé logiquement et ne supprime pas les produits. Le pivot catalog_product n'est pas détaché lors de cette suppression logique : il reste en base, ce qui pourrait permettre une restauration future sans reconstruire les associations. En cas de suppression physique, la FK catalog_product_catalog_id_foreign cascadeOnDelete supprime les liens pivot, jamais les produits. Aucun endpoint/service restore ou forceDelete n'a été identifié malgré les méthodes CatalogPolicy::restore et forceDelete ; ces capacités de Policy ne correspondent donc pas à un workflow livré complet.

### PDF

Les deux contrôleurs de téléchargement appellent Gate::authorize('downloadPdf'). La Policy limite ce droit à super_admin_root et super_admin dans leur périmètre et avec catalogs.view. Le PDF contient les produits actifs et leurs variantes actives, avec images principales si lisibles ; il ne télécharge pas les images distantes. WebP est converti en PNG seulement si GD est disponible ; sinon l'image est omise. La réponse utilise application/pdf, attachment et nosniff.

### Audit et autorisations

Les contrôleurs back-office et Root transmettent l'acteur à CatalogService pour create/update/delete/addProduct/removeProduct. Les services gardent toutefois actor nullable et n'appliquent pas eux-mêmes CatalogPolicy ; les routes/controllers doivent donc continuer à effectuer les Gate avant chaque mutation. Le service contrôle l'appartenance du catalogue/produit à la coopérative, mais l'autorisation fonctionnelle est portée par les contrôleurs.

### Limites identifiées

- Catalog n'a pas de champ translations, cast array ou HasLocalizedContent. La migration translations du 4 décembre n'ajoute que products/categories/cooperatives.
- Les méthodes Policy restore/forceDelete n'ont pas de service/route associé.
- La suppression logique conserve les pivots ; le workflow de restauration est absent.
- Les slugs sont générés au service et protégés par un index unique MySQL sur cooperative_id/active_slug ; collisions concurrentes doivent être testées sur MySQL.
- Le rapport existant disait que le service « détache/supprime » les associations à la suppression du catalogue ; précision : seule la suppression physique SQL cascade supprime les pivots. La suppression logique laisse le pivot intact.

Aucun changement de code Catalog n'a été nécessaire dans cette passe ; ces points sont consignés comme limites et décisions à prendre.


## 11. Concordance du code et épuration — 7 décembre 2026

### Couverture vérifiée

- 8 fichiers PHP sous app/Domains/Catalog et 10 tests dédiés : 5 Feature (contrôleurs back-office/Root et vues) et 5 Framework (modèle, Policy, Repository, Service, PDF).
- Les routes back-office sont sous le groupe coopérative `backoffice.catalogs.*` ; les routes Root sont sous `root.backoffice.cooperatives.catalogs.*`. Les deux surfaces ont leurs contrôleurs et vues propres.
- Le domaine possède Catalog, CatalogRepository, CatalogService, CatalogPdfService, CatalogPolicy et CatalogServiceProvider. Le provider enregistre la Policy.
- La Policy accepte Root global, super_admin affecté et comptes cooperative_admin/user dans leur propre cooperative_id, sous réserve d'autorisation active et de la permission `catalogs.*`. Les rôles non prévus, dont customer, sont refusés. Le PDF est limité à Root et super_admin dans leur périmètre, avec `catalogs.view`.
- Le service vérifie que le catalogue et le produit appartiennent à la coopérative attendue. L'ajout exige un catalogue actif et un produit actif ; le retrait vérifie l'appartenance du produit mais permet de le retirer même s'il est inactif.
- Les opérations create/update/add/remove/delete sont transactionnelles et journalisées lorsque l'acteur est fourni. Le paramètre actor reste nullable ; l'autorisation HTTP doit donc rester obligatoire dans les contrôleurs.
- Pagination limitée à 1–100 éléments. Slug généré depuis le slug fourni ou le nom, suffixé en cas de collision par coopérative. L'index unique sur `cooperative_id/active_slug` protège les slugs actifs.
- La suppression logique conserve les lignes pivot ; la suppression physique cascade sur `catalog_product`, sans supprimer Product. Aucune route/service restore ou forceDelete n'est exposée malgré les méthodes correspondantes de Policy.
- CatalogPdfService exporte les produits actifs et leurs variantes actives, les images principales disponibles depuis le stockage local/applicatif ; accès distant désactivé. WebP est converti si GD existe, sinon l'image est omise. PDF A4, téléchargement attachment et nosniff.

### Traductions et frontière métier

La migration nommée `add_translations_to_catalog_entities` ne touche pas catalogs : elle ajoute `translations` à products, categories et cooperatives. Catalog n'a pas de champ translations/cast/trait ; nom, description et slug de catalogue restent mono-langue au HEAD audité. Ne pas affirmer que les catalogues sont déjà traduits.

### Doublons et nettoyage

- Les deux contrôleurs Catalog (back-office et Root) répètent les validations name/slug/description/is_active et des opérations proches. C'est une duplication de code à évaluer séparément ; ne pas supprimer/fusionner les contrôleurs sans préserver les namespaces de routes, autorisations Root-only, vues et tests.
- CatalogPolicy::restore/forceDelete n'a pas de parcours associé : conserver les méthodes tant que l'impact de leur retrait sur les appels Gate et contrats n'a pas été recherché ; elles ne représentent pas des fonctionnalités utilisateur livrées.
- La règle produit actif/inactif appartient à Products ; les règles d'accès coopérative à Cooperatives/Identity ; les médias à Media. Ce rapport ne recopie que les contrôles nécessaires à Catalog.
- `CATALOG_V1_IMPLEMENTATION_AUDIT.md` est l'unique référence technique. Les règles fonctionnelles sont décrites ici à un niveau bref ; la documentation de Products, Cooperatives, Media et Identity reste propriétaire des détails.

### Contrôles ouverts

1. Exécuter tests Catalog ciblés après le dernier pull et vérifier le PDF avec GD absent/présent.
2. Tester index unique slug et collisions concurrentes sur MySQL réel.
3. Recetter les deux surfaces de gestion et tous les liens des vues en navigateur.
4. Décider explicitement si un workflow restore est requis avant de retirer Policy::restore/forceDelete.
5. Étudier une extraction commune de validation pour les deux contrôleurs uniquement après tests de non-régression.


## Addendum de concordance routes / persistance — 7 décembre 2026

- Le code dédié compte 8 fichiers PHP et 10 tests (5 Feature, 5 Framework). Les tests Root couvrent explicitement l'accès Root-only, la portée de la coopérative sélectionnée, la création/modification/suppression logique et l'ajout/retrait de produits.
- Les routes back-office et Root utilisent deux contrôleurs distincts mais le même CatalogService. Les deux contrôleurs effectuent Gate avant les mutations. Le service prend un acteur nullable et n'est pas une frontière d'autorisation autonome : un appel interne direct sans acteur n'écrit pas d'événement Audit.
- La table catalogs a une FK restrictive vers cooperatives, soft deletes, slug actif unique par coopérative via colonne générée `active_slug`, et index coopérative/état. La table catalog_product a une clé primaire composite et FK cascade vers catalog/product.
- Les slugs sont uniques parmi les catalogues non supprimés logiquement. Le suffixage est fait par boucle applicative ; la contrainte unique MySQL reste l'arbitre en cas de concurrence. Le test de collision simultanée doit être exécuté sur MySQL réel.
- L'ajout d'un produit exige que le catalogue soit actif et que le produit soit actif et appartienne à la coopérative. Le retrait exige seulement l'appartenance et ne supprime jamais le produit.
- La suppression logique du catalogue ne détache pas les produits et ne supprime pas les pivots. La FK cascade n'intervient que lors d'une suppression physique ; aucun workflow restore/forceDelete n'est exposé par route/service.
- Le PDF n'est autorisé qu'à Root/super_admin dans le périmètre avec catalogs.view. Il contient les produits et variantes actifs, utilise les médias stockés et désactive les ressources distantes. WebP dépend de GD ; sans GD, l'image n'est pas incluse.
- La migration du 4 décembre ajoute translations à products/categories/cooperatives, pas à catalogs. Le nom de migration ne signifie donc pas que le catalogue est localisé.

### Épuration de la documentation

Ce rapport reste la référence d'implémentation Catalog. Les règles de rôles sont référencées dans Identity, l'état/publication coopérative dans Cooperatives, la disponibilité des produits dans Products et le cycle des médias dans Media. Ne pas dupliquer ces spécifications ici. Aucun code ni aucune migration supprimés.


## Addendum de liaison Products — 7 décembre 2026

Le contrôle transversal du domaine Products confirme que ProductService valide les catalogues actifs de la coopérative puis synchronise directement la relation Eloquent `catalog_product` lors de la création/mise à jour d'un produit. CatalogService possède également addProduct/removeProduct pour les opérations depuis l'écran Catalogue. Le pivot reste la responsabilité de Catalog, mais ces deux surfaces d'écriture n'utilisent pas encore un contrat public commun. Le comportement est fonctionnel et contrôlé par tests de périmètre ; la contractisation de la synchronisation depuis Products est une dette d'architecture identifiée, à traiter en conservant les règles de catalogue actif, propriété coopérative et audit.
