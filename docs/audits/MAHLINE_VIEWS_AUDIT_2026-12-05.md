# MAHLINE — Audit transversal des vues et parcours

- **Date :** 5 décembre 2026
- **Branche :** `feature/Marketplace`
- **Révision de départ :** `99671e3fa327789453bcf8bd7672047ac808a064`
- **Révision applicative auditée (avant synchronisation documentaire) :** `9a129b2e7710f1227de0056bc8bb449a5b4b7652`
- **Inventaire :** 122 vues Blade, 232 fichiers de tests, 49 migrations et 1 122 fichiers suivis dans l'arbre observé.
- **Nature de l'audit :** revue statique du code source et cohérence inter-écrans. Aucun navigateur, serveur Laragon, base MySQL locale, PHPUnit ou Pint n'a été exécuté dans l'environnement de l'utilisateur.

> **Statut : passe corrective transversale — validation locale requise.** L'inventaire des vues est exhaustif, mais cette passe ne constitue pas une certification navigateur de chacune des 122 vues. Les vues et parcours touchés par les défauts ci-dessous ont été réexaminés individuellement. Les autres écrans restent à contrôler par lots avant une clôture complète.

## 1. Défauts confirmés et corrections appliquées

| Domaine / écran | Défaut confirmé | Correction |
|---|---|---|
| Quantités globales | Règle d'affichage initialement auditée : trois décimales pour les unités de masse/volume. | Rectification utilisateur du 5 décembre 2026 : toutes les valeurs de référence et toutes les quantités s'affichent en entiers pour `kg`, `g`, `L`/`l`, `ml`, `u`. Le helper `mahline_quantity()` est aligné ; aucune fraction historique n'est masquée par arrondi. |
| Inventory — PDF | Les quantités physiques, réservées, en quarantaine, disponibles et seuils étaient formatés avec l'unité forcée `u`. | Le PDF transmet désormais le code unité du stock ; les mouvements utilisent leur propre code unité. |
| Produits — back-office, Root et storefront | Plusieurs écrans supprimaient les zéros finaux des valeurs de référence avec `rtrim(number_format(...))`. | Utilisation du formateur commun pour les produits simples et les variantes. |
| Commandes et factures | Certaines quantités et valeurs de référence étaient formatées en entier ou sans précision fixe. | Correction des vues détail client, détail coopératif, facture HTML/PDF, reçu et tableau Root. |
| Panier et checkout | Le JavaScript affichait la valeur de référence avec `Number(...).toString()`, sans respecter l'unité. | Formateur client aligné sur l'affichage entier dans le panier et le checkout. |
| Panier | Le récapitulatif comptait les lignes distinctes au lieu de sommer les quantités d'articles. | Le total affiché additionne les quantités des lignes. |
| Storefront — panier et layout | Des séquences `\\n` littérales étaient restées dans le JavaScript du panier et le CSS du layout, au lieu de vrais retours à la ligne. | Remplacement par des retours à la ligne réels pour rétablir la syntaxe des deux blocs. |
| Profil client — ajout d'adresse | Libellés français codés en dur et valeurs perdues après un échec de validation. | Libellés traduits et conservation des champs via `old()`, y compris la région. |
| Notifications | Le centre et la cloche contenaient des libellés français fixes. | Ajout des clés FR/EN/AR et utilisation dans le centre et la cloche. |
| Coopératives — liste back-office | Le lien « Réinitialiser » pointait vers la route réservée à Root. | Le lien utilise maintenant la route back-office du rôle courant. |
| Sessions — client et transporteur | Le composant commun d'expiration utilisait l'endpoint de prolongation back-office pour ces rôles. | Ajout d'endpoints dédiés, protégés par les rôles `customer` et `delivery_carrier`, et sélection de route par rôle. Aucun accès aux sessions d'autres comptes n'est ajouté. |
| Tests helpers | Le test monétaire appelait le helper Laravel depuis le PHPUnit `TestCase` natif. | Le test utilise désormais `Tests\\TestCase` pour initialiser l'application Laravel. |

## 2. Fichiers principaux corrigés

- `app/Core/Helpers/helpers.php`
- `routes/web.php`
- `resources/views/identity/security/session-warning.blade.php`
- `resources/views/inventory/reports/pdf.blade.php`
- `resources/views/storefront/cart.blade.php`
- `resources/views/storefront/checkout.blade.php`
- `resources/views/storefront/products/index.blade.php`
- `resources/views/storefront/products/show.blade.php`
- `resources/views/customer/profile/edit.blade.php`
- `resources/views/customer/orders/show.blade.php`
- `resources/views/orders/cooperative/show.blade.php`
- `resources/views/finance/invoices/show.blade.php`
- `resources/views/finance/invoices/pdf.blade.php`
- `resources/views/finance/receipts/show.blade.php`
- `resources/views/super-admin-root/orders-dashboard.blade.php`
- `resources/views/backoffice/cooperatives/index.blade.php`
- `resources/views/notifications/index.blade.php`
- `resources/views/notifications/_bell.blade.php`
- `lang/fr/notifications.php`, `lang/en/notifications.php`, `lang/ar/notifications.php`
- `tests/Unit/Core/Helpers/MahlineQuantityTest.php`
- `tests/Unit/Core/Helpers/MahlineMoneyTest.php`
- `tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionControllerTest.php`
- `docs/domains/products/PRODUCT_REFERENCE_VALUES_V1.md`

## 3. Contrôles métier préservés

- Les quantités de stock, panier et commande sont des entiers pour toutes les unités V1 ; le format visuel ne dépend plus du code unité.
- Les valeurs de référence restent indépendantes des quantités commandées.
- Seul le rôle `customer` conserve le parcours d'achat.
- Les routes de prolongation de session sont isolées par rôle et la méthode métier continue de vérifier la session courante et son propriétaire.
- Les règles d'autorisation, CSRF, throttling, politiques et périmètres coopératifs ne sont pas désactivés ni assouplis.
- Aucun changement n'est envoyé vers `main`. La révision de référence du rapport est mise à jour après synchronisation documentaire.

## 4. Tests à exécuter dans Laragon

Depuis `C:\\laragon\\www\\Mahline_v1`, après récupération de `feature/Marketplace` :

```bash
git pull origin feature/Marketplace
php artisan view:clear
php artisan view:cache
php artisan test tests/Unit/Core/Helpers/MahlineQuantityTest.php
php artisan test tests/Unit/Core/Helpers/MahlineMoneyTest.php
php artisan test tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionControllerTest.php
php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php
php artisan test tests/Feature/Domains/Sales/Http/SalesCustomerCheckoutFlowsTest.php
php artisan test
vendor/bin/pint --test
```

Ces commandes sont des étapes de validation, pas des résultats de tests revendiqués. En particulier, les nouveaux tests de prolongation de session client/transporteur doivent être exécutés avant de considérer le correctif comme validé.

## 5. Vérifications restantes avant clôture

1. Terminer la revue individuelle des vues Blade restantes, avec rapprochement systématique des noms de routes, paramètres, variables de contrôleur, traductions, permissions et formulaires.
2. Vérifier chaque parcours de rôle dans le navigateur : Root, super_admin, cooperative_admin, user, customer et delivery_carrier.
3. Tester les pages et PDF avec les unités `kg`, `g`, `ml`, `L` et `u`, y compris les zéros finaux.
4. Contrôler les erreurs de validation et les retours de formulaire, puis les états vides, données manquantes et historiques.
5. Effectuer la validation responsive à 360, 390, 768, 1024 et 1440 px.
6. Rejouer les tests métier concernés et la suite complète localement.

**Critère de clôture :** aucune vue ne sera déclarée validée uniquement parce que Blade compile. Il faut également vérifier sa route, ses données, son rôle autorisé et ses états métier, puis exécuter les tests pertinents.


## Rectification de la règle de quantité — 5 décembre 2026

La règle précédente de trois décimales pour les unités de masse et de volume est remplacée. Pour toutes les unités V1 (`kg`, `g`, `l`, `ml`, `u`), les valeurs de référence, les quantités de stock, de panier et de commande sont des entiers. Les vues, factures, reçus et rapports PDF doivent afficher les valeurs sans décimales. La validation doit rejeter les fractions ; le formatage ne doit pas arrondir silencieusement une donnée fractionnaire historique.

Après mise à jour du code sur `feature/Marketplace`, `ProductReferenceValue`, les contrôleurs produits/variantes, les formulaires, le helper `mahline_quantity()` et les scripts panier/checkout appliquent l'affichage et la validation entiers. Les PDF de facture et Inventory réutilisent le helper commun. Les tests concernés ont été adaptés ; leur exécution locale dans Laragon reste à effectuer.

## Addendum — correction de la règle de valeur de référence et statut des tests — 7 décembre 2026

La section 1 de cet audit contient une ancienne formulation indiquant que les valeurs de référence seraient entières pour toutes les unités. Cette règle est remplacée par la décision produit désormais appliquée :

- Les quantités physiques de stock, réservation, panier et commande sont toujours des entiers exprimés en pièces.
- La valeur de référence décrit le contenu d'une pièce et reste un entier strictement positif pour toutes les unités, y compris g et ml.
- Le code unité commercial reste porté par le produit/la variante et les lignes de commande ; le registre de stock canonique utilise u.
- Il ne faut jamais convertir le nombre de pièces en grammes, millilitres ou litres pour calculer le stock disponible.

L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026. Les tests ciblés Dashboard et profil Identity ont également été rapportés verts. Cela ne certifie pas les 122 vues par recette navigateur : view:cache, affichage réel par rôle, responsive, PDF et e-mails restent à vérifier manuellement.


## Addendum — correctifs UI et cohérence d'accès — 7 décembre 2026

L'audit de code a aligné le self-service profil super_admin entre UserPolicy et UserProfileService ; le test UserProfileControllerTest a été étendu. L'accès public aux images produit/coopérative a été aligné sur la publication marketplace : statut active et approbation Root requises, catalogue non requis. Les tests MediaControllerTest ont été adaptés. Ces changements doivent être validés en navigateur et par les tests ciblés après pull.


## Addendum — disponibilité en pièces centralisée — 7 décembre 2026

InventoryStock::availablePieces() est maintenant la source commune de calcul de disponibilité. InventoryStockQueryService et les deux tableaux Produits (cooperative_admin et super_admin_root) affichent des nombres entiers de pièces ; les conversions millièmes et l'affichage décimal ont été retirés de ces vues. Les tests Feature vérifient que les deux dashboards affichent le nombre de pièces attendu, et le test de modèle couvre les réservations, la quarantaine, le comptage actif et le rejet des fractions. Les nouveaux tests doivent être exécutés localement après pull.

## Rectification des droits cooperative_admin / annuaire utilisateurs — 8 décembre 2026

Cette rectification remplace toutes les affirmations antérieures de ce document selon lesquelles cooperative_admin ne peut pas consulter l'annuaire ou les fiches des utilisateurs de sa coopérative.

Le code courant de `UserPolicy` et `UserManagementController` établit la règle suivante :
- `viewAny` est accordé à `super_admin_root`, `super_admin` et `cooperative_admin` si la permission `users.view` est présente.
- cooperative_admin ne voit dans la liste que les comptes ayant le rôle `user` et le `cooperative_id` de sa propre coopérative.
- cooperative_admin ne peut ouvrir que les fiches de ces utilisateurs de sa coopérative.
- cooperative_admin ne peut pas créer/inviter, changer le rôle ou l'affectation ; la modification autorisée de la fiche est limitée aux coordonnées e-mail et téléphone.
- Le raccourci « Voir les utilisateurs de ma coopérative » est conditionné par `@can('viewAny', User::class)`.
- Les tests à utiliser comme référence sont `UserPolicyTest` et `UserManagementControllerTest`, notamment les cas de cloisonnement entre coopératives.

Les paragraphes historiques contraires dans ce document sont supersédés. La recette locale de ces écrans et l'exécution des tests ciblés restent nécessaires avant validation.
