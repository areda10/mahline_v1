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
