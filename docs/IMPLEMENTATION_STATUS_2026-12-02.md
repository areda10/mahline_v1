# MAHLINE — État consolidé de l'implémentation

- **Date de référence initiale :** 2 décembre 2026
- **Dernière mise à jour transversale :** 5 décembre 2026
- **Branche :** `feature/Marketplace`
- **Périmètre :** état observé dans l'arbre de code et les vues partagés de cette branche.
- **Validation :** audit documentaire/statique. Ce document ne prétend pas qu'une suite PHPUnit, Pint, migration ou validation navigateur a été exécutée localement.

> Ce registre complète les spécifications métier. Le code et les tests présents sont la source pour décrire l'implémentation ; les règles validées et les reports V2 restent les contraintes fonctionnelles. Un test écrit mais non exécuté n'est pas un test validé.

## 1. Statut des domaines

| Domaine | État du code observé | Limites / vérifications restantes |
|---|---|---|
| Identity | Authentification, rôles, permissions, sessions/appareils, profils et notifications sont présents dans plusieurs parcours. | Vérifier la suite complète, les flux de récupération et l'isolation de chaque rôle. |
| Localization | Adresses personnelles et coopératives, pays Maroc/régions, règles d'appartenance et intégrations présentes. | Contrôles MySQL, politiques et cas limites d'adresses. |
| Products / Catalog / Categories | Catalogue, produits, variantes, unités, images et périmètres coopératifs sont intégrés aux parcours Marketplace. | Audit final des écrans, permissions, limites d'images et cohérence des stocks. |
| Media | Contrats et intégrations de médias privés/publics, images de profil/produit et validations de médias sont présents. | Antivirus différé V2 ; vérifier stockage VPS, sauvegarde, nettoyage et en-têtes en production. |
| Sales | Boutique publique, panier client, aperçu checkout, commande directe et parcours panier → checkout, calcul livraison et création Orders via contrat. | Tests end-to-end navigateur, cas multi-coopératives, idempotence et arrondis. |
| Orders | Commandes parent et sous-commandes, historique, décisions coopératives et administratives, escalade, préparation, prêt à expédier, agrégation, annulation client et workflows Root présents. | Tests locaux et contrôle des transitions sur chaque statut. Les changements Root sont des actions métier encadrées, jamais un champ statut libre. |
| Inventory | Soldes, mouvements, réservations, consommation/libération, inventaire physique, quarantaine, alertes, signalements, rapports et garde-fous sont présents. | Vérifier l'intégration effective du safety hold dans la transition Delivery, concurrence MySQL et exports. |
| Delivery | Sociétés de livraison, missions par sous-commande, espace transporteur, picking, suivi des missions, confirmation de livraison et contrôle COD sont présents. | Preuves photographiques, incidents/litiges et retours sont hors périmètre V1 retenu. |
| Finance | Factures par sous-commande, numérotation annuelle par coopérative, lignes/snapshots, reçus COD partiels/final, PDF facture et mise en file de l'email facture présents. | PDF reçus, archivage Media, suivi SMTP/rebonds/renvoi, contrats, commissions, transferts, reversements, remboursements, ledger et rapprochements restent à faire ; fiscalité à arbitrer. |
| Notifications | Centre de notifications et événements des parcours implémentés présents. | Compléter l'audit de couverture par domaine, destinataire, canal, idempotence et préférences. |
| Statistics | Domaine et spécifications présents. | Ne pas déduire la complétude fonctionnelle de la présence du dossier ; vérifier chaque indicateur et son périmètre. |

## 2. Workflow Orders / Inventory / Delivery / Finance

1. Sales valide panier, produits/variantes, adresse et devis de livraison puis demande la création à Orders.
2. Orders crée une commande parent et une sous-commande par coopérative ; le checkout ne réserve pas le stock.
3. La coopérative peut confirmer/refuser sa sous-commande. Le `super_admin` affecté peut intervenir à partir de H+12 ; Root peut intervenir immédiatement. Les décisions administratives exigent un motif et passent par le workflow Orders.
4. La confirmation vérifie et réserve toutes les lignes de la sous-commande via Inventory. La réservation est transactionnelle et non partielle.
5. Le parcours de préparation conduit à `PREPARING`, puis `READY_FOR_SHIPMENT`. Cette dernière transition déclenche la création idempotente d'une mission Delivery.
6. La société de livraison pilote la mission et la remise. Le statut parent est agrégé depuis les sous-commandes ; il ne doit pas être forcé indépendamment.
7. Le contrôle COD exact est obligatoire pour une confirmation normale de livraison. Une intervention Root exceptionnelle exige une mission existante, un motif et le montant exact réellement collecté ; elle déclenche les opérations Delivery, Inventory, Orders et Finance raccordées.
8. Finance produit les factures par sous-commande et les reçus COD partiels/final selon les sous-commandes réellement livrées/encaissées et celles sorties du périmètre.

### Contrôle Root V1

Root peut confirmer/refuser une sous-commande en attente immédiatement avec motif, démarrer la préparation, marquer la sous-commande prête à expédier, annuler une sous-commande éligible avec motif, et confirmer exceptionnellement une livraison existante avec montant COD exact. Les transitions passent par les services métiers concernés, l'historique et les effets inter-domaines requis.

- L'annulation Root présentée sur la page détail cible uniquement la sous-commande affichée, jamais la commande parent entière.
- Le panneau « Intervention administrative » précède « Intervention Root — sous-commande ».
- La validation Root d'une sous-commande en attente est disponible dans le panneau Root et utilise le workflow de décision avec motif.
- Root ne dispose pas en V1 d'un changement arbitraire de statut ni d'une transition directe vers `SHIPPED`.
- Les retours / `RETURNED` sont reportés en V2.

## 3. Responsive UI

Le partial partagé `resources/views/layouts/partials/responsive-ui.blade.php` est inclus par les layouts Root, Admin, User, Customer, Carrier et Storefront. Le socle couvre les points de rupture mobile (≤680 px), tablette (681–1023 px) et bureau (≥1024 px), les conteneurs fluides, grilles, actions, formulaires, tableaux à défilement local, pagination, focus et réduction des animations.

La présence de règles CSS communes ne prouve pas que chaque écran a été visuellement validé. Les tests navigateur restent à exécuter aux largeurs 360, 390, 768, 1024 et 1440 px.

### Correctif responsive transversal des boutons

Un garde-fou partagé est ajouté aux contrôles d'action sur les écrans utilisant les layouts communs et la feuille CSS Vite : boutons et liens d'action restent dans leur conteneur, peuvent rétrécir dans les groupes flexibles et leur libellé revient à la ligne en cas de besoin. Le correctif cible le débordement constaté sur le bouton de facture mobile et prévient le même type de défaut sur les autres pages.

Références : commits c4404e51, 0d4e09f5, ff3da294. Le rendu de chaque écran doit encore être vérifié dans le navigateur local ; aucune validation multi-viewport n'est déclarée exécutée.
## 4. Hors V1 / V2 confirmé

- Retours physiques, refus à la livraison et litiges de retour.
- Remboursements.
- Intervention Root directe pour marquer une sous-commande `SHIPPED` sans passer par la mission Delivery.
- Propositions de réduction/remplacement client si elles ne sont pas finalisées dans le parcours actuel.
- Antivirus Media et gestion avancée des preuves photo/incidents.

## 5. Validation à effectuer localement

Depuis Laragon, après récupération de la branche :

```bash
git pull origin feature/Marketplace
php artisan view:clear
npm run build
php artisan test
vendor/bin/pint --test
```

Effectuer également les tests navigateur responsive et les scénarios de bout en bout. Les commandes ci-dessus sont des instructions, pas des résultats revendiqués par ce document.

## 5 bis. Correctifs transversaux des vues — 5 décembre 2026

Une passe corrective statique a été réalisée sur la branche `feature/Marketplace`. Le rapport détaillé est [`docs/audits/MAHLINE_VIEWS_AUDIT_2026-12-05.md`](audits/MAHLINE_VIEWS_AUDIT_2026-12-05.md).

**Code corrigé dans cette passe :**
- décision métier corrigée le 5 décembre 2026 : valeurs de référence et quantités entières pour `kg`, `g`, `L`/`l`, `ml`, `u` ; validations produits/variantes, formulaires, panier/checkout, helper commun et affichages PDF alignés sur `feature/Marketplace` ; tests adaptés, exécution locale encore requise ;
- cohérence du formatage dans les pages produits, panier, checkout, commandes, factures, reçus et rapport PDF Inventory ;
- total du panier calculé en additionnant les quantités des lignes ;
- profil client : traductions et conservation des champs saisis lors d'une erreur de validation ;
- centre et cloche de notifications : clés de traduction FR/EN/AR ;
- liens coopératives et affichage de l'identité client sur les vues commandes/factures concernées ;
- avertissement d'expiration de session : endpoints de prolongation dédiés aux rôles `customer` et `delivery_carrier`, avec middleware de rôle ;
- correction de séquences de retours à la ligne littérales dans le JavaScript du panier et le CSS du layout storefront.

**État de validation :**
- Les modifications et tests associés sont présents sur GitHub, branche `feature/Marketplace`, révision `9a129b2e7710f1227de0056bc8bb449a5b4b7652`.
- Les nouveaux tests ciblent notamment le formatage des quantités et l'isolation des routes de prolongation de session.
- **Non confirmé :** exécution locale de PHPUnit, Pint, compilation des vues dans Laragon et vérification navigateur. Ces points restent à faire ; aucun statut PASS n'est revendiqué ici.
- L'inventaire des 122 vues Blade est établi, mais l'audit individuel complet de toutes les vues et la validation de tous les parcours par rôle ne sont pas déclarés terminés.

## 6. Règle documentaire

- Les spécifications et ADR décrivent les décisions et contrats ; elles ne sont pas réécrites pour prétendre que toutes les exigences sont codées.
- Les README et trackers décrivent le code réellement présent et ses écarts.
- Toute différence entre ce registre et un test ou un audit plus récent doit être résolue en faveur de la preuve la plus récente et vérifiable.
- Aucun merge vers `main` n'est autorisé sans accord explicite.



## Références V1 — mise à jour du 2 décembre 2026

- Registre lisible des fonctionnalités : docs/FONCTIONNALITES_V1.md.
- Plan directeur V1 synchronisé : docs/roadmap/MAHLINE_V1_MODULE_BLUEPRINT.md.
- Décisions et cadrage fonctionnel : docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md.
- État technique et limites par domaine : docs/IMPLEMENTATION_STATUS_2026-12-02.md.


## Audit exhaustif du référentiel Markdown

Le classement des 129 fichiers Markdown présents au début de l'audit, les contradictions détectées et les actions recommandées sont consignés dans [MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md](audits/MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md). Le rapport est un audit documentaire/statique et ne certifie pas les tests applicatifs.


### Espace Customer — tableau des reçus

La page `/customer/finance/receipts` a été mise en forme : lignes mieux séparées et contrastées sur desktop, badges de type, montant mis en évidence, action « Consulter le reçu » visible. En mobile, le tableau devient une liste de cartes avec libellés et action pleine largeur. La pagination et les routes restent inchangées.

Commit : `d06896d1`. Tests et vérification visuelle à effectuer localement après pull.

## 5. SEO / référencement naturel — état au 2 décembre 2026

Le Lot A de préparation SEO a été ajouté sur `feature/Marketplace`.

- Décisions confirmées : Maroc, français/arabe/anglais dès V1, domaine canonique cible `https://mahline.com` (pas encore enregistré), développement local.
- Audit statique : routes boutique et fiche produit présentes ; title et meta description Blade présents ; layout sans canonical, hreflang et Open Graph identifiés ; sitemap dynamique et données structurées non identifiés ; page coopérative individuelle et pages SEO de catégories non identifiées.
- `public/robots.txt` déclare maintenant le sitemap cible `https://mahline.com/sitemap.xml`. Le sitemap lui-même n'est pas encore implémenté : cette URL ne doit pas être soumise à Google avant livraison du Lot D et déploiement.
- Les lots B à H (multilingue, métadonnées, sitemap, URLs coopératives/catégories, JSON-LD, performance et indexation) restent à faire.
- Aucun test PHPUnit, Pint ou navigateur n'a été exécuté pour le Lot A.
- Détail : `docs/SEO/SEO_V1_IMPLEMENTATION_PLAN.md`.


## Audit navigation et écrans — 2 décembre 2026

- Audit des écrans et navigation par rôle (super_admin, cooperative_admin, user, customer) : [ROLE_SCREENS_NAVIGATION_AUDIT_2026-12-02.md](docs/audits/ROLE_SCREENS_NAVIGATION_AUDIT_2026-12-02.md).


### Correctif Root — compteurs commandes et sous-commandes

Le tableau Root `/root/back-office/dashboard/orders` compte maintenant les commandes principales directement dans `orders` (distinctes des sous-commandes), et les sous-commandes directement dans `cooperative_orders`. Dans les statistiques par coopérative, le compteur de commandes est distinct par ID parent ; le compteur de sous-commandes est le nombre exact reçu. Voir `docs/audits/ROOT_BACKOFFICE_SCREENS_AUDIT_2026-12-02.md`. Tests locaux à exécuter après pull ; aucun test n'a été exécuté à distance.


### Répartition réelle des commandes principales par coopérative

Le dashboard Root affiche les commandes propres à chaque coopérative, les commandes partagées, et une table de détail par référence de commande principale listant ses coopératives destinataires réelles. La logique s'appuie sur les liens parent order_id / coopérative cooperative_id des sous-commandes, pas sur une addition de compteurs.

Validation locale restant à faire : consulter les références et comparer avec les commandes réelles ; exécuter les tests Laravel, Pint et le contrôle navigateur.


### Commandes non livrées — suivi Root

Le dashboard Root contient désormais une liste paginée des commandes principales dont au moins une sous-commande reste dans un statut actif non livré, ainsi qu'une liste paginée par sous-commande. Les lignes donnent le statut et le point d'étape estimé (décision coopérative, préparation, attente transporteur ou mission absente), le dernier événement Delivery et un lien vers l'historique Orders/Delivery. Les statuts terminaux refusés, annulés, expirés, retournés et livrés sont exclus du suivi des blocages actifs. Audit : [ROOT_UNDELIVERED_ORDERS_FOLLOWUP_2026-12-02.md](audits/ROOT_UNDELIVERED_ORDERS_FOLLOWUP_2026-12-02.md). Tests, Pint et validation visuelle à exécuter localement.


### Vue centrale du cycle de vie des commandes Root

Le dashboard commandes rassemble désormais tous les statuts de commande principale (Enum `OrderStatus`) et de sous-commande (Enum `CooperativeOrderStatus`) dans un centre de suivi, avec compteurs, filtres GET indépendants, tableau des commandes principales et tableau détaillé par sous-commande, liens vers les historiques Orders/Delivery. Les statuts parent sont affichés depuis l’agrégation métier existante. Voir l’audit `ROOT_UNDELIVERED_ORDERS_FOLLOWUP_2026-12-02.md`. Tests, Pint et validation visuelle Laragon restent à exécuter.


## SEO — Lot B (socle multilingue)

Implémentation initiale ajoutée sur `feature/Marketplace` : middleware de locale public, accueil `/fr`, `/ar`, `/en`, préfixes sur boutique/produit/panier, redirection racine vers `/fr`, redirections 301 des anciennes URL publiques et attributs HTML `lang` / `dir` dynamiques. Les routes privées restent hors du groupe localisé.

Validation locale encore requise. Les traductions complètes, canonical/hreflang, Open Graph, JSON-LD et sitemap restent non terminés.


### SEO — validation locale du Lot B (3 décembre 2026)

Résultats communiqués après exécution sur Laragon, sur le commit applicatif `72d3256d84ca63f60df5701956836034703a5327` :

- `php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php` : PASS.
- `php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php` : PASS.

La résolution des paramètres locale/produit est corrigée. Ces résultats ne valent pas validation de la suite complète, de Pint ou des parcours navigateur.


### SEO — extension du Lot B : traductions et accès client

- Ajout des traductions FR/AR/EN pour les vues existantes d'accueil, boutique, fiche produit, panier, checkout et accès client.
- Les pages de connexion, inscription, vérification d'e-mail et récupération/réinitialisation du mot de passe client sont localisées.
- Les liens de vérification et de réinitialisation utilisent la locale du compte ; le paramètre de configuration `app.password_reset_url` est conservé.
- Les écrans d'accès, panier et checkout sont marqués `noindex,nofollow`.
- Les routes authentifiées du client (dashboard, commandes, profil, finance), les espaces coopératifs, Root et transporteur restent hors du groupe localisé.
- Les anciennes URL GET d'accès client redirigent vers les URLs françaises.
- Tests ajoutés dans `StorefrontLocaleRoutingTest.php` pour les écrans client FR/AR/EN, le noindex et l'absence de routes privées localisées.

**État de validation :** les changements sont poussés sur `feature/Marketplace`. Les nouveaux tests, la suite complète, Pint et les parcours navigateur restent à exécuter localement. Ne pas interpréter les validations précédentes de Lot B comme couvrant ces nouveaux changements.


- Les e-mails de vérification et de réinitialisation du mot de passe client sont traduits selon la langue enregistrée du compte ; les autres flux de réinitialisation conservent leur contenu actuel.


## Mise à jour Inventory et fiabilité — 7 décembre 2026

Cette mise à jour complète les statuts initiaux ci-dessus ; elle ne certifie pas les domaines non exécutés.

- **Inventory :** migration de normalisation exécutée sur la base locale ; `inventory_stocks`, `inventory_movements` et `inventory_reservation_items` utilisent `unit_code = u`. Les codes antérieurs sont conservés dans `legacy_unit_code`. Aucune quantité, aucun delta ni snapshot commercial n'a été converti.
- **Précontrôle :** 32 colonnes quantitatives examinées ; aucune quantité fractionnaire détectée.
- **Règle métier :** toutes les quantités de stock et de flux Inventory représentent des pièces physiques entières. L'unité commerciale et `reference_value` décrivent le contenu d'une pièce et restent dans les snapshots Products/Orders/Sales.
- **Mutations :** réception et ajustement sont distincts, idempotents, protégés par verrouillage transactionnel, permission et périmètre coopératif. Le registre doit être strictement en `u`.
- **Concurrence :** le test multi-processus MySQL couvre les réceptions distinctes, le rejeu concurrent d'une même clé d'idempotence et la concurrence réception/ajustement. Une double initialisation simultanée n'est pas encore explicitement couverte.
- **Validation locale rapportée par l'utilisateur le 7 décembre :** `InventoryStockServiceTest.php`, `InventoryStockConcurrencyTest.php` et `tests/Feature/Domains/Inventory` sont verts.
- **À exécuter après ces derniers changements :** suites Orders et Sales, suite complète `php artisan test`, `vendor/bin/pint --test`, migration sur base vierge, contrôle rollback et QA navigateur multi-rôles.

Les résultats de test ci-dessus sont rapportés par l'utilisateur. L'assistant n'a pas exécuté les commandes dans Laragon.


## Validation transversale — 7 décembre 2026

Mise à jour après le dernier retour de l'utilisateur sur son environnement Laragon :

- `php artisan test tests/Feature/Domains/Orders` : vert.
- `php artisan test tests/Feature/Domains/Sales` : vert.
- `php artisan test tests/Feature/Domains/Dashboard/Http/Controllers/BackOfficeDashboardControllerTest.php` : vert.
- `php artisan test tests/Feature/Domains/Identity/Users/UserProfileControllerTest.php` : vert.
- Suite complète `php artisan test` : verte selon l'utilisateur.

Ces résultats remplacent les mentions antérieures « à exécuter » pour ces commandes uniquement. Ils ne remplacent pas la validation Pint, la migration sur une base MySQL vierge, le contrôle de rollback ni la recette navigateur. L'assistant n'a pas exécuté ces commandes dans l'environnement Laragon.

## Rectification — valeurs de référence — 7 décembre 2026

Les valeurs de référence des produits et variantes sont des entiers strictement positifs pour les unités kg, g, L, ml et u. Les décimales sont rejetées pour g et ml également, conformément à ProductReferenceValue::normalize(). Le type SQL DECIMAL(12,3) ne constitue qu'une représentation de persistance historique.


## Addendum de statut courant — 7 décembre 2026

Ce rapport du 2 décembre est une photographie historique. Les correctifs récents et l'état par domaine sont désormais centralisés dans docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md et docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md. Correctifs postérieurs à la suite complète rapportée verte : verrou unit_id Products, visibilité Media, self-service profil super_admin et activation Root par reset link sécurisé. Exécution des tests ciblés et Pint en attente.


## Addendum postérieur — 7 décembre 2026

Ce rapport daté du 2 décembre reste un snapshot historique. L'état actuel est dans `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md`, qui tient compte des audits par domaine, de l'intégration Finance/Delivery, de la règle de référence produit entière et du retrait de code redondant. Le dépôt compte 1 675 entrées et 172 fichiers Markdown au dernier snapshot.
