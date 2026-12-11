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

AddressPolicy autorise la modification de sa propre adresse pour les rôles supportés, dont customer. L'administration de l'adresse d'un autre utilisateur est Root-only et exige users.update ; ni cooperative_admin ni super_admin ne reçoit ce droit par son périmètre coopératif. La gestion de l'adresse d'une coopérative est limitée à Root, super_admin affecté ou cooperative_admin de cette coopérative selon la permission.

## 8. Snapshot checkout

CheckoutAddressSnapshotService ne renvoie que les adresses appartenant au customer demandé, sans cooperative_id, dont le pays est actif. Le snapshot vérifie la propriété, la disponibilité du pays et la présence de street/city, puis produit une copie structurée comprenant les champs d'adresse et les informations de pays.

L'adresse de livraison est donc sélectionnée depuis le carnet du client et transformée en snapshot pour le flux commercial ; Sales/Orders ne deviennent pas propriétaires du carnet d'adresses.

## 9. Tests présents

L'arbre contient 13 fichiers de tests dont le chemin mentionne Localization ou Address, notamment :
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


## 12. Concordance détaillée — 7 décembre 2026

### Règles de propriété et quotas

- Une adresse possède exactement un propriétaire (user OU cooperative). La contrainte est portée par les triggers MySQL BEFORE INSERT/UPDATE.
- Un client customer peut avoir jusqu'à cinq adresses actives ; les comptes internes supportés (user, cooperative_admin, super_admin, super_admin_root) sont limités à une adresse active.
- Une coopérative ne peut avoir qu'une adresse active. Les colonnes générées MySQL et index uniques matérialisent la contrainte d'une adresse active par coopérative et d'une seule adresse principale active par propriétaire.
- La première adresse créée est principale ; le changement principal est transactionnel. La suppression volontaire d'une adresse principale promeut la plus ancienne adresse restante.
- La suppression du propriétaire archive les adresses en batch (deletion_source=owner, owner_deletion_batch_id) ; restauration du propriétaire restaure le batch le plus récent, sans restaurer les suppressions volontaires. Les limites de quota sont revalidées avant restauration.
- L'adresse coopérative est unique active et est restaurée avec la coopérative par le workflow Root. Les accès coopératifs ne sont pas restaurés par Localization.

### Autorisation réellement observée

| Opération | Règle |
|---|---|
| Modifier sa propre adresse | tout compte actif avec rôle supporté : Root, super_admin, cooperative_admin, user, customer |
| Modifier l'adresse personnelle d'un autre compte | nécessite users.update ; Root peut viser les comptes internes hors Root/customer ; cooperative_admin peut viser uniquement un compte user de sa coopérative |
| super_admin sur adresse personnelle d'un membre affecté | refusé dans le code et le test ; l'affectation coopérative n'ouvre pas ce droit sur l'adresse personnelle |
| Adresse d'une coopérative | Root global ; super_admin affecté ; cooperative_admin de sa propre coopérative ; chaque action exige les permissions de coopérative correspondantes |
| user/customer sur adresse de coopérative | refusé |

Le test test_super_admin_can_update_personal_address_of_user_in_assigned_cooperative avait un nom contradictoire avec son assertion (assertFalse). Il a été renommé test_super_admin_cannot_update_personal_address_of_user_even_in_assigned_cooperative sans changer le comportement testé.

### Checkout

CheckoutAddressSnapshotService expose la liste des adresses du customer et un snapshot pour une adresse donnée. Il vérifie l'identifiant propriétaire, l'absence de cooperative_id, l'existence du pays actif et la présence de street/city. Le snapshot comprend les champs d'adresse, pays et coordonnées ; le consommateur Sales/Orders doit conserver ces valeurs dans sa propre commande et ne pas relire le carnet après checkout.

### Pays et périmètre international

Country est un référentiel Eloquent avec code ISO2/ISO3, nom, nom natif, indicatif, devise, locale et is_active. CountrySeeder ne peuple actuellement que MA (Maroc), actif, MAD, locale fr. Les services d'écriture V1 sélectionnent MA et refusent si MA est absent/inactif. MoroccanRegion contient les 12 régions marocaines. Il n'existe pas de CRUD pays ni de modèles Language/Currency/Timezone dans le domaine Localization.

### Persistance et migrations

- 2026_10_03_144845_create_countries_table.php crée countries.
- 2026_10_03_150543_create_addresses_table.php crée addresses, propriétaires utilisateur, FK pays, coordonnées, soft delete et audit.
- 2026_10_04_224228_add_cooperative_owner_to_addresses.php ajoute le propriétaire coopératif, les contraintes d'unicité et les triggers exact-owner pour MySQL, plus les index/colonnes générées.
- 2026_11_17_000001_replace_address_owner_check_with_triggers.php est une migration de correction MySQL et son down() lève LogicException : elle est volontairement irréversible. Ne pas exécuter un rollback générique sur une base contenant cette migration.

### Liaisons et tests

- Localization fournit CooperativeAddressManager et UserAddressLifecycleManager via AddressService ; Identity fournit UserAddressOwnerGateway ; Cooperatives fournit CooperativeAddressOwnerGateway.
- Localization fournit CheckoutAddressReader et CustomerCheckoutAddressListReader via CheckoutAddressSnapshotService ; Sales consomme le snapshot.
- Audit reçoit les événements de création, modification, changement principal, suppression, restauration et suppression/restauration du propriétaire.
- Le dépôt contient 16 fichiers PHP sous app/Domains/Localization et 10 fichiers de tests dans le sous-arbre tests/.../Domains/Localization. En incluant les tests transversaux Identity/PersonalAddress, Cooperative/Address et Database/Migrations/Addresses, 13 fichiers de tests couvrent le domaine. Les tests couvrent modèles, relations, policy, factories, gateways, services et contraintes d'intégrité. Les tests MySQL (triggers, colonnes générées, index) doivent être exécutés sur MySQL réel ; SQLite ne prouve pas leur fonctionnement.

## 13. Points ouverts

1. Recetter dans le navigateur les parcours customer, user, cooperative_admin, super_admin et Root.
2. Confirmer que toutes les commandes Sales/Orders conservent le snapshot complet de livraison et que les modifications ultérieures du carnet n'altèrent pas l'adresse historique.
3. Exécuter les tests MySQL d'ownership, index générés et triggers, y compris rollback/upgrade sur une base jetable.
4. Vérifier les scénarios de concurrence entre setPrimary, delete, restore batch et changement du propriétaire.
5. Confirmer la gestion des pays inactifs et l'absence de pays non-MA dans les flux d'écriture V1.
6. Vérifier les adresses de transporteur et d'autres acteurs si de nouveaux types d'owner sont envisagés ; le schéma actuel n'accepte que User ou Cooperative.
7. L'internationalisation fr/ar/en/RTL reste un audit séparé ; ce domaine ne contient pas un moteur de localisation complet.



## Addendum d'audit et de consolidation — 7 décembre 2026

### Vérifications supplémentaires du code

- AddressService expose 15 méthodes publiques pour les adresses personnelles et coopératives ; toutes les écritures sont transactionnelles et verrouillent la ligne propriétaire via le gateway de son domaine. Les méthodes de restauration réutilisent les lots owner_deletion_batch_id et recalculent les limites avant restauration.
- Quotas confirmés dans le code : customer 5 adresses actives ; tout autre User 1 ; coopérative 1. Une adresse utilisateur est principale lorsqu'elle est la première ; l'adresse coopérative est unique et principale.
- Les champs acceptés par AddressService sont une allowlist stricte (number, street, floor, postal_code, city, region, latitude, longitude). Les IDs propriétaire/pays ne sont jamais acceptés depuis le tableau d'attributs. Street et city sont obligatoires ; latitude/longitude sont bornées ; région est restreinte aux 12 valeurs MoroccanRegion.
- AddressPolicy autorise l'auto-édition de l'adresse pour les rôles Root, super_admin, cooperative_admin, user et customer. Cette règle est distincte du self-service du profil utilisateur : le Root peut gérer sa propre adresse via son écran dédié, même si le profil général Root n'expose pas la même capacité.
- Le contrôleur PersonalAddressController appartient techniquement à Identity et utilise UserAddressLifecycleManager. Le CRUD d'adresses n'est pas un contrôleur Localization autonome.
- SalesCheckoutService demande CheckoutAddressReader::snapshotForCustomer ; OrderCheckoutService transmet la copie dans delivery_address_snapshot. Les commandes conservent donc l'adresse choisie au checkout, et non une relation vivante vers le carnet.
- Les triggers et colonnes générées sont spécifiques MySQL. La migration 2026_11_17_000001 est irréversible ; la migration 2026_10_04_224228 installe aussi les triggers et index. Les tests SQLite ne certifient pas les contraintes MySQL réelles.

### Dédoublonnage documentaire

- Référence fonctionnelle unique du carnet et des quotas : docs/domains/localization/ADDRESS_BOOK_V1.md.
- Référence d'implémentation unique : le présent fichier.
- LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md et LOCALIZATION_INTERNATIONALIZATION_AUDIT_2026-12-04.md sont conservés comme instantanés historiques, non normatifs.
- LOCALIZATION_IMPLEMENTATION_ROADMAP.md reste la feuille de route i18n ; ne pas recopier ses listes de langues, RTL ou devise ici.
- Aucun document historique n'est supprimé : les décisions et constats datés restent utiles pour retracer les changements.


## Addendum de vérification du code — 7 décembre 2026

### Concordance des migrations et de l'intégrité

- `2026_10_03_150543_create_addresses_table` crée la table initiale, avec `user_id` nullable, FK user, FK country, soft delete et champs d'audit.
- `2026_10_04_224228_add_cooperative_owner_to_addresses` ajoute `cooperative_id`, FK restrict, index, triggers MySQL BEFORE INSERT/UPDATE imposant exactement un propriétaire, colonnes générées et index uniques pour l'adresse principale active et l'adresse coopérative active.
- `2026_11_17_000001_replace_address_owner_check_with_triggers` est une migration de correction qui retire l'ancien CHECK incompatible s'il existe, garantit les triggers et refuse explicitement le rollback avec LogicException.
- Il ne faut donc pas décrire l'état courant comme une simple contrainte CHECK. Les tests SQLite ne vérifient pas l'exécution réelle des triggers et index générés MySQL.

### Contrat d'écriture et droits réels

- AddressService implémente CooperativeAddressManager et UserAddressLifecycleManager ; les deux interfaces sont liées au même service.
- CheckoutAddressSnapshotService implémente CheckoutAddressReader et CustomerCheckoutAddressListReader.
- Les attributs modifiables sont limités à number, street, floor, postal_code, city, region, latitude, longitude. Les identifiants du propriétaire et du pays ne sont pas acceptés dans les attributs.
- Le service force le pays MA actif, street/city obligatoires, régions via MoroccanRegion, latitude entre -90 et 90 et longitude entre -180 et 180.
- La Policy permet à Root, super_admin, cooperative_admin, user et customer de gérer leur propre adresse. Les droits de gestion d'une adresse de coopérative sont Root, super_admin affecté ou cooperative_admin de la coopérative selon permissions.
- La restauration de l'adresse coopérative est limitée au dernier lot de suppression propriétaire et à une adresse active ; elle ne réactive pas les comptes ni la publication de la coopérative.
- Le snapshot Checkout vérifie l'appartenance au client, l'absence de propriétaire coopérative, le pays actif et les champs de livraison minimum ; il est passé à Orders pour persistance dans le snapshot de commande.

### Comptage des tests

Le sous-arbre tests/.../Domains/Localization contient 10 fichiers dédiés. Le rapport précédent citait 13 en incluant trois fichiers transversaux hors de ce sous-arbre (Identity/PersonalAddress, Cooperative/Address et Database/Migrations/Addresses) ; ce sont deux périmètres de comptage différents, pas 13 tests localisés dans le domaine.

### Consolidation

ADDRESS_BOOK_V1.md reste la spécification fonctionnelle du carnet. Le présent rapport reste la référence d'implémentation. Les instantanés historiques d'internationalisation ne doivent pas répéter les règles de propriété, quota et suppression du carnet.


## Addendum de frontière Identity — 7 décembre 2026

Le contrat `Localization\Contracts\UserAddressOwnerGateway` est fourni par Identity (`IdentityUserAddressOwnerGateway`, binding dans `IdentityServiceProvider`). La gateway :
- verrouille le propriétaire User dans la transaction ouverte par AddressService ;
- retourne un DTO `UserAddressOwnerData` construit à partir des rôles actifs, du statut d'autorisation et de la coopérative ;
- vérifie l'ability supportée `updateUserAddress` et délègue à `AddressPolicy` ;
- fournit l'identifiant de coopérative depuis User sans transférer la propriété du modèle User à Localization.

Localization reste propriétaire de Address, AddressService, des règles de quota, des mutations et de l'audit d'adresse. Identity reste propriétaire de User et de son autorisation d'accès. Le contrôleur Identity refuse explicitement à cooperative_admin l'édition de l'adresse personnelle d'un autre compte ; la capacité de modifier email/téléphone via UserManagement ne doit jamais être interprétée comme un droit d'édition de l'adresse.

Le contrat est lié dans IdentityServiceProvider et non dans LocalizationServiceProvider, car l'implémentation lit le modèle User et applique les rôles Identity. Aucun cycle de dépendance vers un domaine Countries n'est introduit.


## 12. Correctifs issus de la revue des frontières — 7 décembre 2026

### Accès aux adresses personnelles de tiers

La revue croisée a révélé une incohérence entre la règle métier demandée et AddressPolicy : le contrôleur PersonalAddressController refusait déjà l'édition par cooperative_admin, mais la policy autorisait encore le même accès via le gateway UserAddressOwnerGateway pour un membre de la même coopérative.

Correctif appliqué :
- AddressPolicy refuse maintenant l'administration de l'adresse personnelle d'un autre compte par cooperative_admin et super_admin ; Root reste soumis à users.update et ne peut pas modifier l'adresse d'un autre Root ou d'un customer.
- L'édition de sa propre adresse reste autorisée pour les rôles supportés.
- AddressPolicyTest couvre le refus de l'adresse d'un membre et le maintien du self-service cooperative_admin.

### Cohérence de l'adresse principale

La méthode savePrimaryAddressForUser choisissait l'adresse principale ou, en cas d'absence, la plus ancienne adresse active. Lorsqu'elle sélectionnait une adresse existante non principale, elle mettait à jour les champs sans la promouvoir comme principale. Le correctif promeut désormais cette adresse dans la même transaction et écrit l'événement Audit de changement de principale.

PersonalAddressControllerTest couvre le cas d'une adresse existante non principale qui doit devenir principale après sauvegarde du formulaire.

### Vérifications locales à exécuter

- php artisan test tests/Framework/Domains/Localization/Policies/AddressPolicyTest.php
- php artisan test tests/Feature/Domains/Identity/Users/PersonalAddressControllerTest.php
- php artisan test tests/Feature/Domains/Cooperatives
- php artisan test tests/Feature/Domains/Identity/Users

Cette revue GitHub n'a pas exécuté Artisan. Les triggers, colonnes générées et index de propriété doivent encore être validés sur MySQL réel.
