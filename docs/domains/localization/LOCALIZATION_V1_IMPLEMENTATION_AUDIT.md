# Localization V1 — audit d'implémentation

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : audit des modèles, contrats, services, policy, migrations et tests présents ; revue exhaustive de tous les usages middleware/langues et recette navigateur à poursuivre

## 1. Périmètre réellement livré dans le domaine PHP

Le dossier app/Domains/Localization contient deux modèles Eloquent :
- Country : référentiel de pays, code ISO, noms, indicatif, devise, locale et état actif ;
- Address : adresse appartenant exclusivement à un utilisateur OU à une coopérative.

Il contient aussi MoroccanRegion, AddressPolicy, AddressService, CheckoutAddressSnapshotService, des contrats et DTO de propriété/adresse, et LocalizationServiceProvider.

Aucun modèle Language, Currency ou Timezone, ni contrôleur CRUD de pays/langues/devises/fuseaux horaires n'est présent dans ce domaine au HEAD audité. La localisation de l'interface (fr/ar/en), la résolution de locale, les dictionnaires et le RTL relèvent de la configuration Laravel, des middlewares, des fichiers lang et des vues/contrôleurs applicatifs ; ne pas les attribuer à tort à un sous-système de modèles Localization.

## 2. Propriété des adresses

La table addresses impose exactement un propriétaire :
- user_id non nul et cooperative_id nul ; OU
- cooperative_id non nul et user_id nul.

Les adresses utilisateurs et coopératives partagent la même table et le même modèle. Country est relié par country_id. Les relations sont Address::user(), Address::cooperative(), Address::country(), User::addresses()/primaryAddress() et Cooperative::address().

Les écritures passent par AddressService et ses contrats. Les contrôleurs/consommateurs ne doivent pas créer directement des adresses en contournant la policy, les validations, les transactions et Audit.

## 3. Règles V1 Maroc

- Les services d'écriture imposent le pays Maroc (code MA) et exigent que ce pays soit actif.
- Les régions sont centralisées dans MoroccanRegion.
- Les champs validés comprennent number, street, floor, postal_code, city, region, latitude et longitude.
- Street et city sont obligatoires ; les coordonnées sont bornées aux plages géographiques valides.
- country_id, user_id et cooperative_id ne sont pas des attributs libres fournis par l'appelant dans le workflow : le service choisit le pays et établit le propriétaire depuis les contrats.

Le domaine est donc volontairement limité au modèle d'adresse marocain pour V1, malgré le nom générique Localization.

## 4. Limites et adresse principale

- customer : jusqu'à 5 adresses actives ;
- autres comptes User : 1 adresse active ;
- coopérative : 1 adresse active.

La première adresse utilisateur devient principale. Le changement de principale est transactionnel ; la suppression volontaire de la principale promeut la plus ancienne adresse restante. Une adresse coopérative est principale et unique.

AddressService verrouille le propriétaire et les lignes d'adresse pendant les opérations sensibles. Les index uniques et mécanismes SQL protègent l'unicité d'une adresse principale active.

## 5. Suppression et restauration

Les suppressions sont logiques. AddressService distingue :
- deletion_source=voluntary : suppression initiée sur une adresse, jamais restaurée automatiquement ;
- deletion_source=owner : suppression provoquée par la suppression logique du propriétaire, avec owner_deletion_batch_id.

La restauration du propriétaire ne restaure que le dernier lot d'adresses supprimées par le propriétaire, et vérifie à nouveau les limites d'adresses actives. Les adresses supprimées volontairement restent supprimées. Les opérations sont auditées.

## 6. Intégrité SQL et particularités MySQL

Les migrations sont dans database/migrations, pas dans app/Domains/Localization/Database/Migrations.

La migration 2026_11_17_000001_replace_address_owner_check_with_triggers.php remplace l'ancien CHECK incompatible par des triggers MySQL BEFORE INSERT/UPDATE imposant exactement un propriétaire. Elle ajoute également des colonnes générées et index uniques pour garantir une seule adresse principale active par propriétaire et une seule adresse coopérative active.

Cette migration est explicitement irréversible dans son down() : elle lève LogicException car le retour au CHECK précédent n'est pas sûr avec les actions référentielles de la FK. Le rollback de ce lot doit donc être traité comme une contrainte opérationnelle, et non annoncé comme réversible.

La migration d'intégrité conditionne les triggers/colonnes générées au driver MySQL. La compatibilité SQLite des tests ne prouve pas que les triggers MySQL fonctionnent ; une validation sur une base MySQL jetable est indispensable.

## 7. Contrats et liaisons inter-domaines

| Consommateur | Contrat Localization | Rôle |
|---|---|---|
| Cooperatives | CooperativeAddressManager | Créer, modifier, supprimer/restaurer l'adresse de la coopérative |
| Identity | UserAddressLifecycleManager | Gérer le carnet personnel et la restauration après cycle de vie User |
| Sales / Checkout | CheckoutAddressReader | Charger et figer un instantané d'adresse appartenant au client |
| Identity / Customer | CustomerCheckoutAddressListReader | Lister les adresses utilisables au checkout |
| Identity | UserAddressOwnerGateway | Résoudre/verrouiller le propriétaire User et appliquer AddressPolicy |
| Cooperatives | CooperativeAddressOwnerGateway | Résoudre/verrouiller la coopérative et appliquer AddressPolicy |

LocalizationServiceProvider lie AddressService à CooperativeAddressManager et UserAddressLifecycleManager ; CheckoutAddressSnapshotService implémente CheckoutAddressReader et CustomerCheckoutAddressListReader.

AddressPolicy autorise la modification de sa propre adresse pour les rôles supportés, dont customer ; la gestion de l'adresse d'une coopérative est limitée à Root, super_admin affecté ou cooperative_admin de cette coopérative selon la permission. Les modifications de l'adresse d'un autre utilisateur restent soumises aux règles users.update et au périmètre.

## 8. Snapshot checkout

CheckoutAddressSnapshotService ne renvoie que les adresses appartenant au customer demandé, sans cooperative_id, dont le pays est actif. Le snapshot vérifie la propriété, la disponibilité du pays et la présence de street/city, puis produit une copie structurée comprenant les champs d'adresse et les informations de pays.

L'adresse de livraison est donc sélectionnée depuis le carnet du client et transformée en snapshot pour le flux commercial ; Sales/Orders ne deviennent pas propriétaires du carnet d'adresses.

## 9. Tests présents

L'arbre contient 19 fichiers de tests dont le nom/chemin mentionne Localization ou Address, notamment :
- tests Framework des modèles Address/Country ;
- factories ;
- AddressPolicy ;
- AddressService et ses frontières ;
- relations Address/Country/User ;
- intégrité de propriété ;
- migration Addresses ;
- contrôleur Identity/PersonalAddress et relation Cooperative/Address.

L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026. Cela ne certifie pas la nouvelle passe de documentation ni le test réel des triggers MySQL, le rollback volontairement irréversible ou la recette navigateur.

## 10. Écarts et contrôles ouverts

1. Confirmer le seed du pays MA et les valeurs de régions sur une base MySQL vierge.
2. Tester sur MySQL les triggers exact-owner, colonnes générées et index uniques, y compris insertion/update invalides.
3. Documenter explicitement l'irréversibilité de la migration dans la procédure de déploiement et vérifier qu'aucun script de rollback automatique ne l'exécute.
4. Auditer tous les consommateurs des contrats et les gateways Identity/Cooperatives pour vérifier qu'ils verrouillent le bon propriétaire et ne font pas confiance aux IDs HTTP.
5. Vérifier que le snapshot checkout est bien conservé dans les commandes sans dépendre d'une modification ultérieure du carnet.
6. Vérifier la cohérence des routes customer, back-office et root pour la consultation, création, modification, suppression et sélection de l'adresse principale.
7. Compléter séparément l'audit i18n : middleware de locale, URLs localisées, dictionnaires, dates, devises, RTL, e-mails et notifications. Ces mécanismes ne sont pas tous implémentés dans app/Domains/Localization.
8. Les audits statiques du 4 décembre sont des instantanés historiques ; ils doivent être lus avec ce rapport et les fichiers actuels.

## 11. Nettoyage documentaire

- docs/domains/localization/ADDRESS_BOOK_V1.md reste la référence fonctionnelle des règles d'adresses V1.
- Le présent document devient la cartographie de l'implémentation et des liaisons.
- docs/audits/LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md et LOCALIZATION_INTERNATIONALIZATION_AUDIT_2026-12-04.md restent des audits datés, non des références normatives vivantes.
- Les règles d'internationalisation générale restent dans docs/localization/LOCALIZATION_IMPLEMENTATION_ROADMAP.md et les documents d'audit i18n ; ne pas les recopier intégralement dans l'Address Book.

Aucune table, migration, classe ou méthode n'a été supprimée dans cette passe.
