# MAHLINE — Audit UI, liaisons inter-domaines et factures PDF

**Date :** 2 décembre 2026  
**Branche :** `feature/Marketplace`  
**Périmètre :** vues Blade, layouts, parcours Sales / Orders / Inventory / Delivery / Finance / Identity, routes Finance et génération PDF.

## 1. Résumé exécutif

- 113 vues Blade ont été inventoriées et soumises à une passe statique fichier par fichier (formulaires POST/CSRF, champs de saisie et libellés, tableaux et débordement horizontal, liens JavaScript, liens ouvrant un nouvel onglet).
- Les parcours sensibles (authentification, espace client, profil, commandes, préparation coopérative, livraison, factures et reçus) ont fait l'objet d'une lecture ciblée.
- Les layouts communs des espaces client, back-office, root, collaborateur, transporteur et boutique chargent désormais un même garde-fou CSS responsive/accessibilité.
- Le téléchargement PDF est disponible pour le client et le back-office. Le périmètre est appliqué dans le contrôleur avant le rendu du PDF.
- Des tests HTTP de téléchargement et d'isolation ont été ajoutés. Ils n'ont pas été exécutés dans l'environnement Laragon de l'utilisateur.

La passe statique est un contrôle de structure et non un test navigateur : elle ne valide pas les interactions JavaScript, les tailles d'écran réelles, les contrastes mesurés, ni le comportement de tous les formulaires avec des données réelles.

## 2. Audit UI fichier par fichier

### Inventaire couvert

Les 113 vues Blade présentes au moment de l'audit ont été parcourues et scannées, notamment dans les répertoires :

- `auth/` et `customer/auth/`
- `backoffice/` (catalogues, catégories, coopératives, produits, variantes, utilisateurs, inventaire, tableaux de bord)
- `super-admin-root/`, `super-admin/`, `cooperative-admin/` et `user/`
- `customer/` (tableau de bord, commandes, profil)
- `orders/` et `delivery/`
- `finance/` (factures, reçus, e-mails, PDF)
- `identity/`, `notifications/`, `storefront/` et `layouts/`

### Contrôles statiques effectués

| Contrôle | Résultat |
|---|---|
| Formulaires POST et présence de CSRF | Aucun écart détecté par le contrôle de comptage |
| Champs sans libellé explicite | Un champ de recherche client corrigé avec `aria-label` |
| Tableaux sans mécanisme de débordement | Aucun problème identifié sur les tableaux interactifs ; les tableaux PDF sont volontairement imprimables |
| Liens `javascript:` | Aucun détecté |
| Liens `target="_blank"` sans `rel` | Aucun détecté |
| Responsive des layouts | Couche commune ajoutée aux six layouts partagés |
| Authentification autonome | Couche commune ajoutée aux cinq vues internes et aux deux vues d'inscription/vérification client |

### Modifications UI

Fichier commun créé : `resources/views/layouts/partials/responsive-ui.blade.php`.

Il est inclus dans :
- `layouts/admin.blade.php`
- `layouts/root.blade.php`
- `layouts/customer.blade.php`
- `layouts/user.blade.php`
- `layouts/carrier.blade.php`
- `layouts/storefront.blade.php`
- les vues autonomes de connexion, invitation, changement/réinitialisation du mot de passe, inscription et vérification e-mail.

La couche commune apporte :
- protection contre les débordements horizontaux ;
- tableaux scrollables sur mobile ;
- formulaires et grilles qui passent en une colonne sur petits écrans ;
- zones tactiles de 44 px minimum pour les boutons ;
- focus clavier visible ;
- prise en compte de `prefers-reduced-motion`.

Le champ de recherche de `customer/orders/index.blade.php` dispose maintenant d'un nom accessible.

### Écrans examinés en profondeur

- `customer/orders/index.blade.php` et `customer/orders/show.blade.php`
- `customer/profile/edit.blade.php`
- `identity/profile/edit.blade.php` et `identity/profile/address.blade.php`
- `orders/cooperative/index.blade.php` et `orders/cooperative/show.blade.php`
- `delivery/missions/index.blade.php` et `delivery/missions/show.blade.php`
- `finance/invoices/index.blade.php`, `finance/invoices/show.blade.php`, `finance/invoices/pdf.blade.php`
- `finance/receipts/index.blade.php` et `finance/receipts/show.blade.php`
- les layouts et tableaux de bord des rôles.

Le snapshot de facturation inclut l'adresse e-mail client ; le listener Finance utilise cette donnée d'événement plutôt que de requêter directement le modèle Identity.

La page détail facture a été réorganisée en résumé lisible, tableau des lignes, retour à la liste et action PDF. Le layout Root est sélectionné pour `super_admin_root` et le lien « Factures » a été ajouté à sa navigation. Les variantes et la devise sont visibles dans le détail et le PDF.

## 3. Liaisons entre domaines vérifiées

Les providers sont enregistrés dans `bootstrap/providers.php`.

| Domaine source | Contrat / événement | Domaine cible | Vérification |
|---|---|---|---|
| Sales | `OrderCheckoutCreator` | Orders | Binding vers `OrderCheckoutService` |
| Sales | `InventoryCheckoutAvailabilityReader` | Inventory | Binding vers le lecteur de disponibilité |
| Sales | `DeliveryQuoteProvider` | Delivery | Binding vers le devis V1 forfaitaire |
| Sales | `CheckoutAddressReader` | Localization | Binding vers le snapshot d'adresse |
| Sales | `CheckoutCatalog` | Products | Binding vers `ProductService` |
| Sales | `CooperativeNameReader` | Cooperatives | Lecture des noms affichés dans le panier et l'aperçu checkout |
| Sales | `CustomerCheckoutAddressListReader` | Localization | Liste des adresses client disponibles au checkout |
| Orders | `InventoryReservationManager` | Inventory | Réservation appelée avant confirmation définitive |
| Inventory | `InventoryDomainEvent` | Orders | Listener `HandleInventoryDomainEvent` enregistré |
| Orders | `CooperativeOrderConfirmedForInvoicing` | Finance | Événement après confirmation et réservation ; Finance émet la facture et programme l'e-mail à partir de l'adresse client incluse dans le snapshot Orders |
| Orders | `CooperativeOrderReadyForShipment` | Delivery | Listener de création de mission enregistré |
| Orders | `ReadyForShipmentSuborderReader` | Delivery | Réconciliation des missions sans import direct du modèle Orders dans Delivery |
| Orders | `ConfirmedCooperativeOrderInvoiceSnapshotReader` | Finance | Réconciliation des factures sans import direct des modèles Orders dans Finance |
| Delivery | `OrderDeliveryStatusUpdater` | Orders | Mise à jour des statuts expédié/livré et historique |
| Delivery | `DeliveryCodCollected` | Finance | Émission du reçu COD partiel, puis finalisation après décisions de sous-commandes |
| Identity | rôles, permissions et compte connecté | Finance | Middleware de rôle/permission et filtrage par propriétaire/périmètre |

### Règles d'accès Finance vérifiées

- `customer` : factures dont `customer_id` correspond au compte connecté.
- `cooperative_admin` : factures de son `cooperative_id` uniquement.
- `super_admin` : factures des coopératives qui lui sont affectées.
- `super_admin_root` : accès global.
- `user` et transporteur : pas d'accès aux routes de factures back-office.

Les contrôleurs Sales utilisent désormais les contrats Cooperatives et Localization pour afficher les noms des coopératives et les adresses du checkout, plutôt que d'interroger directement leurs modèles.

Le contrôle d'accès est appliqué dans `FinanceDocumentController::scopeInvoices()` pour la liste, le détail et le PDF. Une facture hors périmètre renvoie 404 afin de ne pas révéler son existence.

La réconciliation des missions Delivery utilise le contrat `Orders\Contracts\ReadyForShipmentSuborderReader` ; le domaine Delivery ne requête plus directement le modèle `CooperativeOrder`.

La réconciliation des factures utilise désormais le contrat `Orders\Contracts\ConfirmedCooperativeOrderInvoiceSnapshotReader`. Orders construit le snapshot à partir de ses propres modèles ; Finance ne lit plus directement `CooperativeOrder` ou `OrderItem` et reste propriétaire de l'émission et de l'idempotence des factures.

## 4. Factures PDF

### Chaîne technique vérifiée

1. Orders confirme une sous-commande après réservation effective du stock.
2. Orders publie `CooperativeOrderConfirmedForInvoicing` avec un snapshot métier.
3. Finance émet une facture idempotente par sous-commande.
4. Finance programme l'e-mail client avec le PDF en pièce jointe.
5. Le client et les rôles back-office autorisés peuvent consulter et télécharger le même document immuable.

### Corrections apportées

- Liste de factures triée de la plus récente à la plus ancienne.
- Réconciliation des anciennes commandes confirmées limitée aux sous-commandes sans facture existante.
- Réconciliation alignée sur les lignes encore actives, comme le parcours normal d'émission.
- Adresse PDF reconstruite à partir des champs lisibles (numéro, rue, complément, code postal, ville, région, pays), sans afficher les identifiants internes ni coordonnées.
- Variante du produit visible dans le PDF.
- En-tête de tableau répété sur les pages PDF et lignes protégées contre les coupures de page.
- Réponse PDF avec `Content-Type: application/pdf`, `Content-Disposition: attachment`, `Cache-Control: private, no-store` et `X-Content-Type-Options: nosniff`.

### Tests ajoutés

Nouveau fichier : `tests/Feature/Domains/Finance/FinanceDocumentAccessTest.php`.

Cas couverts :
- le client télécharge sa facture ;
- le client ne télécharge pas la facture d'un autre client ;
- le cooperative_admin télécharge une facture de sa coopérative ;
- le cooperative_admin ne télécharge pas une facture d'une autre coopérative ;
- le client ne passe pas par la route back-office ;
- le rôle user sans permission Finance ne télécharge pas de facture.

Le test vérifie aussi le type MIME, le nom de fichier, les en-têtes de cache et le début du contenu PDF.

## 5. Limites et vérifications restantes

Ces contrôles exigent l'environnement applicatif et ne peuvent pas être certifiés depuis une lecture GitHub seule :

- exécution des tests PHPUnit dans Laragon ;
- compilation Blade complète et vérification des routes avec `php artisan route:list` ;
- génération d'un PDF réel à partir d'une commande multi-coopérative et de nombreuses lignes ;
- ouverture du PDF dans un navigateur/lecteur PDF ;
- tests tactiles sur téléphone et captures de chaque espace ;
- vérification des emails via le transport mail local et la file de jobs.

Aucun test n'est déclaré vert tant qu'il n'a pas été exécuté localement.

## 6. Commandes de validation locale

```bash
git pull origin feature/Marketplace
composer dump-autoload
php artisan optimize:clear
php artisan route:list --path=finance
php artisan test tests/Feature/Domains/Finance/FinanceIssuanceTest.php
php artisan test tests/Feature/Domains/Finance/FinanceDocumentAccessTest.php
php artisan test
```

La suite complète est à lancer après les deux fichiers Finance ciblés. Toute erreur devra être corrigée sans désactiver les protections d'accès ni réduire les tests de sécurité.


## Addendum de concordance avec le code — 7 décembre 2026

Ce rapport UI du 2 décembre est une photographie historique. L'état actuel est décrit dans docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md. Les factures sont créées par InvoiceIssuanceService depuis le snapshot Orders ; la réconciliation client peut créer une facture manquante sans envoyer l'email/notification d'émission. Les reçus COD partiels/finals sont créés depuis DeliveryCodCollected et les événements de décision/annulation Orders. Les périmètres d'accès sont customer propriétaire, super_admin_root global, super_admin affecté et cooperative_admin de sa coopérative pour les factures ; reçus visibles au customer propriétaire.
