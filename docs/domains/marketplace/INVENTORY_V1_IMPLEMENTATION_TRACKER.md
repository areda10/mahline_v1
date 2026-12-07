# MAHLINE — Suivi d'implémentation Inventory V1

- **Branche de travail :** `feature/Marketplace`
- **Référence métier :** `INVENTORY_V1_DECISIONS_2026-11-21.md`
- **Conception :** `INVENTORY_V1_TECHNICAL_DESIGN.md`
- **Dernière mise à jour :** 7 décembre 2026 (registre canonique en pièces, idempotence, concurrence et suite complète validée localement)
- **Statut global :** socle et intégrations principales présents ; clôture V1 conditionnée aux contrôles transversaux et à la recette.

> Les décisions métier consolidées prévalent sur le cadrage initial de `INVENTORY_V1_SPECIFICATION.md`. La présence de code ne vaut pas validation : les résultats d'exécution sont consignés séparément et restent limités à l'environnement indiqué.

## Fonctionnalités dont le code est présent

| Domaine fonctionnel | Implémentation présente | Vérification restante |
|---|---|---|
| Solde par coopérative + produit/variante | Modèle et migration existants ; registre canonique `u` ; quantités de pièces entières ; unité commerciale et valeur de référence séparées ; tests ciblés confirmés verts localement | Tests d'invariants et de concurrence sur MySQL |
| Mouvements | Grand livre avant/après, acteurs, motifs, références, modèle protégé contre UPDATE/DELETE | Tests d'immutabilité et de cohérence |
| Entrées et ajustements | Initialisation, réception, ajustement motivé, verrou de ligne | Tests rôles, unités, idempotence et refus de stock négatif |
| Checkout / Orders | Preview sans réservation ; réservation atomique et persistante à la confirmation coopérative ; consommation lors de l'exécution ; libération en cas d'annulation de sécurité | Tests end-to-end Orders + Inventory, concurrence, rollback multi-coop, non-expiration après confirmation |
| Quarantaine | Réception de retour, inspection, autorisation quantitative, révocation et allocation par autorisation | Tests complets des états, allocations et opérations concurrentes |
| Inventaire physique | Sessions, participants, comptages, corrections historisées, validation partielle et annulation logique | Tests de sessions simultanées, verrous, reprise et immutabilité |
| Seuils et alertes | Seuil par stock, historique, épisodes distincts low/out, réarmement et réconciliation périodique | Tests de concurrence et de notification |
| Notifications de stock | Outbox vers notifications Laravel database pour cooperative_admin, super_admin affecté et user de la coopérative | Vérifier destinataires réels et absence de doublons |
| Signalements de sécurité | Création, consultation scoped, fermeture/réouverture motivées, échéance urgente de 2 h, escalade sans levée automatique | Tests d'accès, délais, réouverture et intégration hold |
| Preuves privées | Upload via contrat Media pendant la soumission ; type/antivirus/limites par Media ; consultation root-only | Tests de rollback fichier/DB et audit des consultations |
| Blocage Orders | Contrat de safety hold, contrôle de périmètre coopératif, résolution humaine resume/cancel ; `assertCanShip` exige désormais une transaction appelante et conserve les verrous jusqu'à sa fin | Brancher le contrôle au flux d'expédition Delivery et tester la course blocage/expédition sur MySQL |
| Libellés métier Inventory | Écrans Blade, sessions de comptage, quarantaines et rapports affichent les noms des produits/variantes et des coopératives ; formulaires de sélection des produits transmettent les ULID techniques en arrière-plan via le contrat public Products | Tests d'affichage, options simples/variantes, périmètre coopératif et export PDF |
| Rapports PDF | Rapport complet managers et simplifié user, stocks/mouvements/alertes/comptages/quarantaines avec nom de coopérative et libellé produit/variante | Tests PDF, confidentialité et gros volumes |
| Outbox / commandes planifiées | Expiration des seules réservations temporaires, publication outbox, réconciliation alertes, escalade signalements | Vérifier ordonnanceur en environnement déployé |

## Interfaces HTTP présentes

- `GET /cooperatives/{cooperativeId}/inventory/stocks` : état uniquement `En stock` / `Rupture de stock`.
- Routes de mutation stock, seuils, inventaire physique et quarantaine sous `/cooperatives/{cooperativeId}/inventory`.
- Soumission, liste, consultation, clôture et réouverture des signalements de sécurité.
- Export PDF par coopérative.

Les routes JSON/PDF sont complétées par l'espace Blade `backoffice.inventory.index` et l'espace de session de comptage. Les identifiants restent dans les formulaires et les routes uniquement comme valeurs techniques ; les utilisateurs lisent les noms métier.

## Points à terminer avant clôture

1. Exécuter les migrations sur MySQL 8 et corriger tout écart réel entre schéma et code.
2. Exécuter `vendor/bin/pint --test` et conserver son résultat ; les tests ciblés et la suite complète sont désormais rapportés verts localement.
3. Ajouter/compléter les tests de concurrence, idempotence, rollback et autorisations, notamment sur la quarantaine et les alertes.
4. Vérifier que la création d'un signalement urgent ne peut viser qu'une sous-commande de la même coopérative et que le hold reste actif jusqu'à une décision humaine.
5. Vérifier par tests MySQL que `OrderSafetyHoldManager::assertCanShip` est bien appelé dans la même transaction que la transition de mission Delivery ; ne pas considérer le contrat seul comme preuve du scénario de concurrence complet.
6. Exécuter les tests ciblés de présentation des noms produit/variante et coopérative, vérifier les options des formulaires pour les comptes root/super_admin, puis compléter les libellés des références historiques dans les PDF.
7. Vérifier les journaux d'accès aux pièces jointes privées et la gestion de nettoyage des fichiers en cas de rollback global.
8. Synchroniser la spécification fonctionnelle et les ADR si les tests révèlent un invariant nécessitant un ajustement.

## CI

Les exécutions GitHub Actions déclenchées pendant cette séquence étaient encore en file d'attente au moment de cette mise à jour. Aucun résultat vert n'est revendiqué ici.

## Discipline de livraison

- Pas de merge vers `main` sans accord explicite.
- Pas de modification des migrations déjà exécutées.
- Toute correction se fait par migration additionnelle.
- Aucune fonctionnalité n'est déclarée terminée sur la seule base de la présence du code.


## Revue de concurrence — 21 novembre 2026

- Correction appliquée dans `OrderSafetyHoldService::assertCanShip` : suppression de la transaction interne qui libérait les verrous avant la transition d'expédition.
- Le contrôle exige maintenant une transaction appelante active ; il verrouille la sous-commande et le blocage actif dans cette transaction.
- Cette correction sécurise le contrat, mais ne constitue pas l'intégration finale : Delivery doit appeler le contrôle dans la même transaction que son changement d'état.
- Tests MySQL de concurrence et suite complète non exécutés depuis cette correction ; aucun résultat vert n'est revendiqué.


## Mise à jour de statut — 2 décembre 2026

Inventory est raccordé au cycle Orders : confirmation coopérative/administrative avec réservation atomique, consommation lors de l'exécution de livraison, libération sur annulation éligible et coordination avec les missions Delivery. Le Root ne modifie pas directement les soldes ; les transitions appellent les services de domaine. Le contrôle final reste la validation locale des tests ciblés, MySQL/concurrence, suite complète et Pint. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`.


## Mise à jour — 2 décembre 2026

Inventory est raccordé au cycle Orders : réservation atomique à la confirmation, consommation lors de l'exécution de livraison, libération sur annulation éligible et coordination avec Delivery. Root agit via les services de domaine et ne modifie pas directement les soldes. Les tests ciblés, MySQL/concurrence, suite complète et Pint restent à exécuter localement. Voir `docs/IMPLEMENTATION_STATUS_2026-12-02.md`.


## Statut consolidé — 7 décembre 2026

- Migration `2026_12_06_000001_normalize_inventory_unit_codes_to_pieces` exécutée localement ; stocks, mouvements et lignes de réservation normalisés à `u`, anciens codes préservés dans `legacy_unit_code`.
- Précontrôle : 32 colonnes quantitatives, aucune quantité fractionnaire détectée. Aucune quantité historique n'a été convertie.
- Les services de réservation et de disponibilité exigent le registre canonique `u` ; les unités commerciales sont conservées dans les données produit/commande.
- Tests confirmés verts par l'utilisateur : `InventoryStockServiceTest.php`, `InventoryStockConcurrencyTest.php`, `tests/Feature/Domains/Inventory`, `tests/Feature/Domains/Orders`, `tests/Feature/Domains/Sales`, `BackOfficeDashboardControllerTest.php`, `UserProfileControllerTest.php` et la suite complète `php artisan test` (confirmation du 7 décembre 2026).
- Concurrence couverte : réceptions concurrentes distinctes, même clé d'idempotence, réception et ajustement simultanés. Double initialisation simultanée reste un scénario à ajouter si inclus dans les garanties certifiées.
- Restent ouverts : Pint, migration sur base MySQL vierge et rollback, recette navigateur, et vérification du branchement Delivery du safety hold dans la même transaction que l'expédition.

Les résultats de tests ci-dessus sont rapportés par l'utilisateur depuis son environnement local ; ils n'ont pas été exécutés par l'assistant dans Laragon.

## Rectification — validation des valeurs de référence — 7 décembre 2026

Toutes les valeurs de référence sont des entiers strictement positifs pour kg, g, L, ml et u. Les décimales sont rejetées pour g et ml. Cette règle est confirmée par ProductReferenceValue::normalize() ; le type SQL DECIMAL est conservé pour compatibilité uniquement.


## Lot d'audit d'implémentation — 7 décembre 2026

Rapport ajouté : docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md. Il cartographie les 78 fichiers PHP Inventory, les 8 migrations, les contrats et 16 fichiers de tests. Il confirme l'unité canonique u, l'initialisation strictement positive, les réceptions/ajustements séparés, les réservations à la confirmation coopérative, la consommation à la livraison, la quarantaine, les comptages, les seuils, les rapports de sécurité, l'outbox et les contrats inter-domaines. Les tests de concurrence PCNTL/MySQL, le double test d'initialisation, les migrations MySQL vierges/rollback et la QA navigateur restent à confirmer.


## Synchronisation calcul des pièces — 7 décembre 2026

InventoryStock::availablePieces() est désormais la source commune du calcul de disponibilité physique. Les écrans Produits et InventoryStockQueryService ne convertissent plus les quantités en millièmes et n'affichent plus trois décimales. Un test de modèle couvre la formule, le comptage actif et le rejet des fractions. 16 fichiers de tests Inventory sont présents ; exécution locale requise.


## Addendum — état des conversions internes

Les validations des services d'écriture continuent d'imposer des multiples exacts de 1000 dans leur représentation fixed-point interne. Cela n'autorise aucune quantité fractionnaire : l'unité métier demeure la pièce entière u. Les sorties de lecture, alertes et PDF utilisent désormais le calcul commun InventoryStock::availablePieces() et sont formatées en entiers. Le nettoyage des helpers milli restants est différé jusqu'à la validation des workflows sensibles.


## Synchronisation Products — 7 décembre 2026

Le changement d'unité commerciale après stock est permis par ProductService et ProductVariantService sans conversion du stock physique. Le contrat StockUnitChangeGuard protège désormais la valeur de référence, pas unit_id. Les tests d'unité utilisent le ledger canonique `u`. La référence d'implémentation actualisée est INVENTORY_V1_IMPLEMENTATION_AUDIT.md.


## Addendum audit croisé et confidentialité — 7 décembre 2026

Le contrôle complet du domaine confirme les 78 fichiers PHP, 8 migrations de domaine et 16 fichiers de tests dédiés. Les responsabilités Inventory / Products / Orders / Delivery / Media / Identity / Audit / Notifications sont détaillées dans le rapport canonique d'implémentation.

Rectification métier du 7 décembre : le rôle `user` voit `available_quantity` et `available_pieces` dans les réponses JSON `backoffice.inventory.stocks.index.all` et `backoffice.inventory.stocks.show`, ainsi que la quantité disponible dans le workspace HTML, toujours dans le périmètre de sa coopérative. Le seuil de gestion `low_stock_threshold` reste masqué pour ce rôle. Le test Feature vérifie ces règles.

La permission description a été corrigée : réservation à la confirmation coopérative (pas au checkout) ; consommation au retrait effectif par la livraison (pas à la confirmation). Le flux réel de `CooperativeOrderResponseService` appelle `reserveForSuborder(... retainUntilFulfillment: true)`, puis `DeliveryMissionService` appelle `consumeForSuborder` au passage vers picking.

Pièces jointes de signalement : `InventorySecurityReport` implémente `PrivateMediaAttachmentOwner`. Le reporter peut uploader en état draft, mais `MediaPolicy.view()` réserve la lecture des pièces au Root. Le reporter et les managers voient le signalement selon leurs permissions, pas le contenu des fichiers. Cette limite est désormais explicitement documentée et couverte par un test de politique Media.


Réservation : le service ne permet plus au rôle customer de créer ou libérer une réservation par exemption ; ces opérations sont réservées aux managers autorisés et aux workflows système d'expiration. Deux tests couvrent ces refus. Arbitrage fonctionnel toujours ouvert : le code permet une initialisation de stock à zéro alors que la spécification demande une quantité strictement positive. Voir le rapport d'audit canonique avant toute modification.

## Rectification métier — visibilité des quantités et initialisation positive (7 décembre 2026)

- Le rôle `user` peut lire `available_quantity` et `available_pieces` dans son périmètre coopératif, dans les endpoints JSON index/show et le workspace HTML.
- Le seuil interne `low_stock_threshold` reste masqué au rôle `user`. Cette règle ne modifie pas la présentation publique du catalogue.
- L'initialisation du stock exige désormais une quantité entière strictement positive. Le service, la validation HTTP et le formulaire Blade rejettent zéro ; le test de service vérifie qu'aucun registre n'est créé en cas de refus.
- Le flux de commande reste inchangé : le `cooperative_admin` prend la décision de confirmation de la sous-commande dans Orders ; Inventory crée la réservation à cette confirmation, jamais au checkout.
- **Validation locale à relancer après ce lot :** `tests/Feature/Domains/Inventory`, `tests/Framework/Domains/Inventory`, `tests/Feature/Domains/Orders`, `tests/Feature/Domains/Delivery` et `vendor/bin/pint --test`. Les résultats antérieurs ne couvrent pas ces derniers commits.
