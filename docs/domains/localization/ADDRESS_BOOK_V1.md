# MAHLINE V1 — Localization / Carnet d'adresses

- **Version :** V1
- **Mise à jour :** 25 novembre 2026
- **Dépôt :** `areda10/mahline_v1`
- **Branche :** `feature/Marketplace`
- **Statut :** implémentation écrite ; tests d'exécution à réaliser dans l'environnement local

## 1. Modèle de propriété

Une adresse appartient exclusivement à un utilisateur OU à une coopérative.

- `addresses.user_id` référence `users.id`.
- `addresses.cooperative_id` référence `cooperatives.id`.
- Une contrainte SQL impose exactement un propriétaire non nul.
- `cooperatives.address_id` est supprimé : la relation est portée uniquement par `addresses.cooperative_id`.
- Les relations applicatives sont `User::addresses()`, `User::primaryAddress()` et `Cooperative::address()`.

## 2. Données V1

Champs d'adresse : `number`, `street`, `floor`, `postal_code`, `city`, `region`, `country_id`, `latitude`, `longitude`.

- Le Maroc (`MA`) est le seul pays autorisé par les services d'écriture V1.
- Les douze régions sont centralisées dans `MoroccanRegion`.
- Les anciens champs `address_line_1`, `address_line_2` et `state` sont supprimés.
- Le pays est défini par le service ; le client ne peut pas choisir un autre pays.

## 3. Limites et adresse principale

| Propriétaire | Adresses actives maximales |
|---|---:|
| Client (`customer`) | 5 |
| `user`, `cooperative_admin`, `super_admin`, `super_admin_root` | 1 |
| Coopérative | 1 |

- La première adresse active est principale.
- Les suivantes ne remplacent pas automatiquement l'adresse principale.
- Le changement d'adresse principale est transactionnel.
- Une seule adresse principale active est garantie en base par propriétaire grâce aux index uniques conditionnels matérialisés.
- La limite de volume est vérifiée dans `AddressService` sous verrou de ligne du propriétaire.

## 4. Suppression et restauration

### Suppression volontaire

- La suppression est logique (`deleted_at`), jamais physique.
- L'adresse supprimée est marquée `deletion_source=voluntary`.
- Elle disparaît du carnet et libère immédiatement une place.
- Si elle était principale, la plus ancienne adresse active restante devient principale.
- Une adresse volontairement supprimée n'est jamais restaurée automatiquement.

### Suppression du propriétaire

- La suppression logique d'un utilisateur ou d'une coopérative supprime logiquement toutes ses adresses actives dans la même transaction.
- Les adresses sont marquées `deletion_source=owner` et reçoivent un `owner_deletion_batch_id`.
- La restauration du propriétaire ne restaure que les adresses du dernier lot de suppression de ce propriétaire.
- La restauration est atomique et vérifie à nouveau la limite d'adresses actives.
- Les adresses supprimées volontairement restent supprimées.
- La restauration d'un compte utilisateur le remet en attente ; les sessions et tokens restent révoqués selon les règles Identity.

## 5. Intégrité SQL

La migration d'initialisation crée le modèle V1 directement, car le dépôt n'a jamais été déployé.

- Clés étrangères vers `users`, `cooperatives` et `countries`, avec suppression physique restrictive.
- Contrôle SQL `addresses_exactly_one_owner_check` (MySQL).
- Index unique d'une adresse principale active par utilisateur.
- Index unique d'une adresse principale active par coopérative.
- Index unique d'une adresse active par coopérative.
- Aucun index unique global sur `user_id` : un client peut posséder cinq adresses.

## 6. Services et interfaces

- `AddressService` : création, mise à jour de l'adresse principale ou d'une adresse ciblée par identifiant, changement de principale, suppression volontaire, suppression/restauration avec le propriétaire.
- `UserManagementService` : déclenche la suppression/restauration du carnet avec le cycle de vie du compte.
- `CooperativeService` : déclenche la suppression/restauration de l'adresse avec le cycle de vie de la coopérative.
- `CustomerProfileController` : carnet client, ajout, édition individuelle, choix de principale et suppression. La route `PATCH customer/profile/addresses/{address}` délègue la modification ciblée à Localization.
- `PersonalAddressController` : adresse personnelle des comptes internes.
- Les contrôleurs de coopérative ne reçoivent plus d'`address_id` et passent par `AddressService`.

## 7. Intégration Checkout / Orders constatée au 25 novembre 2026

Le flux Checkout / Orders est désormais présent dans le code :

- `CheckoutAddressSnapshotService::snapshotForCustomer()` vérifie que l'adresse est active, appartient au client et possède les champs minimaux de livraison.
- Le contrat `CheckoutAddressReader` et le DTO `CheckoutAddressSnapshot` exposent le snapshot à Sales sans transmettre le modèle Eloquent Address.
- Sales liste les adresses actives du client au checkout et exige un `delivery_address_id` à la confirmation.
- `OrderCheckoutData` transmet le snapshot à Orders ; `OrderCreationService` le persiste dans `orders.delivery_address_snapshot`.
- Le snapshot est une copie des données d'adresse de la commande. Une modification ou suppression ultérieure du carnet ne doit pas réécrire l'historique de commande.

### Ajout d'adresse depuis le checkout

Le formulaire de checkout utilise la route Customer d'ajout d'adresse. L'adresse est bien enregistrée dans le carnet.

**Correctif ajouté le 25 novembre 2026 :** le endpoint JSON retourne désormais l'identifiant créé dans `data.id`. Le checkout transmet cet identifiant au rechargement de l'aperçu et présélectionne la nouvelle adresse pour la commande en cours. Cette action ne change pas l'adresse principale du carnet. Le test Feature correspondant reste à exécuter localement.

### Limites d'édition du carnet

L'interface Customer permet d'ajouter, de modifier individuellement, de définir comme principale et de supprimer chaque adresse active du carnet. Le formulaire général du profil conserve sa responsabilité sur l'adresse principale / la plus ancienne. Le correctif d'édition individuelle est décrit dans la section 9 ci-dessous.

## 8. Validation

Les tests de framework couvrent notamment les limites d'adresses Customer (cinq), la suppression logique, la libération d'une place, la promotion de l'adresse la plus ancienne, la restauration et les règles d'autorisation.

Les tests Checkout / Orders cités dans le compte rendu du 25 novembre 2026 ont été exécutés localement par l'utilisateur et déclarés verts. En revanche, aucun résultat local n'a été communiqué pour `CustomerProfileTest`, `CustomerEmailChangeTest` ou les tests de framework Localization. Ces tests restent donc **à exécuter / confirmer localement** avant de déclarer le carnet d'adresses validé V1.


## 9. Correctif carnet Customer — 25 novembre 2026

L'édition individuelle des adresses Customer est désormais exposée dans l'interface et la couche applicative :

- Chaque adresse active du carnet affiche son propre formulaire de modification.
- La route `customer.profile.addresses.update` accepte une requête PATCH et valide les champs d'adresse.
- Le contrat `UserAddressLifecycleManager` expose `updateAddressForUser(actorId, ownerId, addressId, attributes)`.
- `AddressService` verrouille le propriétaire puis l'adresse, exige que l'adresse appartienne à ce propriétaire, délègue à la validation centralisée et écrit l'événement d'audit `localization.address.updated`.
- Une adresse secondaire peut être modifiée sans devenir principale. Une adresse d'un autre client est introuvable dans le périmètre du propriétaire et ne peut pas être modifiée.

Les tests Feature ajoutés sont à exécuter localement ; leur présence dans le dépôt ne vaut pas résultat vert.


## Addendum — validation — 7 décembre 2026

L'utilisateur rapporte que la suite complète `php artisan test` est verte sur Laragon. Cette validation couvre les tests automatisés présents, mais ne remplace pas la recette du carnet d'adresses Customer et des adresses coopératives dans les trois langues, les règles d'adresse par défaut, les snapshots de commande et le rendu RTL dans le navigateur.


## Addendum d'implémentation et d'intégrité SQL — 7 décembre 2026

La référence de code détaillée est désormais docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md. Rectification du mécanisme d'intégrité : la migration 2026_11_17_000001_replace_address_owner_check_with_triggers.php remplace l'ancien CHECK par des triggers MySQL BEFORE INSERT/UPDATE et des colonnes générées/index uniques. Le down() de cette migration est volontairement irréversible et lève LogicException. Ne pas présenter le CHECK historique comme la contrainte actuellement utilisée sur MySQL, ni promettre un rollback standard de cette migration.

Le domaine PHP Localization contient actuellement Country et Address, mais pas de modèles dédiés Language, Currency ou Timezone. Les mécanismes d'interface fr/ar/en et RTL relèvent d'autres couches applicatives ; l'Address Book demeure centré sur les adresses V1 Maroc.


## Référence de sécurité et de persistance — 7 décembre 2026

La source d'implémentation est désormais docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md. Le quota est contrôlé dans AddressService sous verrou du propriétaire : customer jusqu'à 5 adresses actives ; comptes internes et coopérative 1. L'adresse doit appartenir à exactement un User ou une Cooperative ; sur MySQL, des triggers BEFORE INSERT/UPDATE et des colonnes générées/index uniques garantissent cette règle ainsi que les limites d'adresse active et principale.

Les services d'écriture V1 fixent le pays MA et refusent si le pays Maroc n'est pas actif. CountrySeeder ne crée que MA (Maroc, MAD, fr) ; l'internationalisation d'interface et le multi-pays ne sont pas encore des fonctions livrées par ce domaine.

Attention : la migration corrective 2026_11_17_000001_replace_address_owner_check_with_triggers.php est volontairement irréversible (down() lève LogicException). Ne pas annoncer de rollback standard de cette migration.

La policy n'accorde pas au super_admin le droit de modifier l'adresse personnelle d'un membre même si celui-ci appartient à une coopérative affectée. Le test contradictoirement nommé a été renommé pour exprimer le refus réellement attendu ; aucun droit n'a été élargi.


## 10. Rectification d'intégrité SQL — 7 décembre 2026

Cette section remplace la description simplifiée de la contrainte de propriété dans la section 5.

L'intégrité courante ne repose pas sur un CHECK seul :

- La migration `2026_10_04_224228_add_cooperative_owner_to_addresses` ajoute le propriétaire coopératif, les FK restrict, deux triggers MySQL BEFORE INSERT/UPDATE imposant exactement un propriétaire, et des colonnes générées/index uniques.
- Les index uniques garantissent une seule adresse principale active par utilisateur, une seule adresse principale active par coopérative et une seule adresse active par coopérative.
- La migration `2026_11_17_000001_replace_address_owner_check_with_triggers` retire l'ancien CHECK s'il existe et garantit les triggers. Son `down()` lève volontairement LogicException : elle n'est pas réversible.
- L'unicité conditionnelle et les triggers sont spécifiques à MySQL. Les tests SQLite ne suffisent pas à certifier ces contraintes ; un test MySQL réel sur base jetable est requis.

Ne pas tenter un rollback de cette migration sur la base métier. Toute stratégie de rollback doit tenir compte du fait que la migration est volontairement irréversible.
