# Audit des écrans du back-office Root — 2026-12-02

Branche auditée : `feature/Marketplace`

Périmètre : navigation Root, dashboard, commandes, coopératives, utilisateurs, inventaire, finance, livraison, compte et sécurité. Audit statique des routes, contrôleurs et vues Blade ; aucune exécution navigateur ni PHPUnit n'a été réalisée.

## Résumé

La plupart des écrans Root principaux existent et utilisent le layout `layouts.root`. Le middleware `role:super_admin_root` protège le groupe de routes Root. L'inventaire et les factures réutilisent des routes back-office partagées dont le middleware inclut explicitement Root ; les vues sélectionnent bien `layouts.root` pour Root.

Trois lacunes fonctionnelles/UI sont à traiter avant de considérer le back-office Root comme complet :

1. **Livraison — écran global Root absent.** Le menu Root ne donne accès qu'à la configuration/création du transporteur. Les routes de consultation des missions (`/delivery/missions`) sont réservées à `delivery_carrier`. Root ne peut donc pas consulter depuis un écran central les missions en attente de picking, en cours et livrées ; il doit ouvrir une commande pour voir sa mission.
2. **Finance — consultation Root des encaissements absente.** Le groupe `backoffice/finance` expose à Root les factures (liste, détail, PDF), mais pas les routes de reçus/encaissements. Les routes `finance.receipts.*` présentes dans le fichier sont dans le groupe client. Root n'a donc pas de registre central des reçus COD depuis son menu.
3. **Activité récente — information peu exploitable.** Le dashboard affiche les identifiants bruts `actor_id` et `subject_id` au lieu du nom de l'acteur, du type/nom de l'objet et d'un lien vers son écran. L'historique est visible, mais difficile à utiliser opérationnellement.

## Vérifications par écran

| Écran | État observé | Remarque |
|---|---|---|
| Navigation / header Root | Présent | Menus regroupés Gestion, Activité, Finance & livraison, Mon compte ; cloche de notifications ; déconnexion. Le lien Inventaire pointe vers `backoffice.inventory.index`, route partagée incluant Root, et la vue utilise `layouts.root`. |
| Tableau de bord | Présent | Tuiles coopératives, commandes, attente, livraisons ; statistiques coopératives/utilisateurs cliquables. Le premier bloc affiche le total des coopératives et le nombre actif en sous-texte. |
| Statistiques commandes | Présent | Commandes distinctes, sous-commandes, livraisons par coopérative, en attente et articles les plus commandés. |
| Liste des commandes | Présent | Recherche, coopérative, statut, échéance, dates et montants ; accès au détail. Root voit toutes les sous-commandes via `visibleSuborders`. Le sous-titre « accessibles à votre compte » est trompeur pour Root global. |
| Détail commande / sous-commande | Présent | Résumé, articles, adresse, historique, mission/transporteur, COD et événements ; actions Root conditionnées au statut et aux workflows métier. |
| Coopératives | Présent | Liste, création, détail, modification, activation/désactivation, suspension, archivage et restauration. Le libellé « accessibles selon vos autorisations » est imprécis pour le Root global. |
| Utilisateurs | Présent | Recherche, filtres rôle/statut/comptes supprimés, détail et actions de gestion ; protections spécifiques pour Root et comptes client. |
| Inventaire | Présent | Stocks multi-coopératives, initialisation, réception, ajustement, seuils, comptages, quarantaine et signalements. Les contrôles restent conditionnés aux permissions Inventory ; le Root ne doit pas contourner ces contrôles. |
| Factures | Partiel | Liste, filtres, détail et PDF via les routes partagées Root ; aucun écran Root de reçus/encaissements repéré dans les routes. |
| Livraison | Partiel | Configuration du transporteur global disponible ; écran global Root de suivi des missions absent. |
| Mon compte / sécurité | Présent | Adresse, mot de passe, sessions, appareils de confiance, jetons API et déverrouillage des accès. Pas d'écran Root de profil personnel complet repéré dans ce menu. |

## Points de cohérence à corriger

- Dans `orders.cooperative.index`, adapter le titre/sous-titre lorsque l'acteur est Root : Root consulte toutes les sous-commandes, pas seulement celles « accessibles ».
- Dans `super-admin-root.cooperatives.index`, remplacer la formule « selon vos autorisations » par une formulation correspondant à la portée globale Root.
- Dans le dashboard, rendre l'activité récente navigable et afficher des identités lisibles plutôt que des ULID.
- Ajouter un espace Root de suivi Delivery avec des filtres distincts : à traiter / picking ou préparation transporteur / en cours de livraison / livrées. Cet écran doit être en lecture opérationnelle et les transitions standard restent réservées au transporteur.
- Ajouter une vue Root des reçus COD/encaissements et de leur rapprochement Finance, sans permettre de créer artificiellement un encaissement hors workflow Delivery/Finance.
- Conserver les règles V1 : pas de transition Root directe vers `SHIPPED`, pas de retour `RETURNED` ni de remboursement V1 ; le statut parent reste agrégé depuis les sous-commandes.

## Contrôles de sécurité constatés

- Routes du groupe Root protégées par authentification, session active et rôle `super_admin_root`.
- Les routes d'inventaire partagées incluent Root dans leur liste de rôles ; le contrôleur conditionne les actions aux permissions Inventory.
- Les routes Finance back-office incluent Root mais restent protégées par `can:finance.invoices.view`.
- La visibilité des commandes est globale pour Root et limitée aux coopératives assignées pour `super_admin`.
- La liste des utilisateurs empêche notamment les modifications ordinaires de comptes `super_admin_root` et `customer` via les écrans d'édition ordinaires.

## Limites de cet audit

Audit fondé sur les routes, contrôleurs et vues disponibles sur GitHub à la date indiquée. Il ne remplace pas une vérification interactive sous navigateur, ni les tests fonctionnels, responsive et d'accessibilité exécutés dans Laragon. Aucun test n'est déclaré passé.


## Mise en œuvre Root — 2 décembre 2026

Les écrans suivants ont été ajoutés sur `feature/Marketplace` après l'audit :

- **Suivi global des livraisons** : `/root/back-office/delivery-missions`, avec compteurs par statut, recherche commande/sous-commande, transporteur, coopérative, COD attendu/encaissé et dates de prise en charge/livraison. L'écran est en lecture seule : il ne remplace pas les actions du transporteur.
- **Encaissements COD** : `/root/back-office/cod-receipts`, avec recherche, période, montant, date d'émission et détail des ventilations. Les reçus restent immuables et aucun encaissement ne peut être créé depuis cet écran.
- **Dashboard** : le nombre de coopératives actives est maintenant la valeur principale de la première tuile ; l'activité récente affiche le nom de l'acteur lorsque son compte existe et le type d'objet concerné.
- **Commandes à valider** : la liste Root conserve le filtre `awaiting_cooperative` ; l'action sur chaque ligne en attente est libellée « Valider la coopérative » et ouvre le détail contenant les formulaires de confirmation/refus administrative.

### Transition Root « en attente » → « coopérative validée »

La validation utilise le parcours existant `administrative-decision` avec `accept=1` et un motif obligatoire. Le service `CooperativeOrderResponseService::decideOnBehalf` verrouille la sous-commande, refuse les doubles décisions, trace l'acteur et le motif, déclenche la réservation du stock et les notifications métier. Root peut intervenir immédiatement, sans attendre H+24. Le statut parent de commande reste calculé par agrégation.

Les transitions Root vers préparation, prêt à l'envoi, livraison exceptionnelle après confirmation transporteur, et annulation continuent de passer par leurs services métier dédiés. Aucun changement vers `SHIPPED`, `RETURNED` ou remboursement n'est ajouté à la V1.

**Vérification restante :** ces modifications ont été poussées sur GitHub, mais les tests PHPUnit, Pint et la vérification visuelle sous Laragon doivent encore être exécutés localement.

## Mise à jour documentaire — 2 décembre 2026

L'état d'implémentation a évolué depuis la rédaction de cet audit. Pour distinguer les fonctions présentes, les limites V1/V2 et les validations locales restantes, consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../IMPLEMENTATION_STATUS_2026-12-02.md). Les constats datés restent historiques lorsqu'ils décrivent explicitement une révision antérieure.


## Correctif des compteurs du tableau Commandes — 2 décembre 2026

Sur `/root/back-office/dashboard/orders`, le compteur global « Commandes clients » provient désormais directement du nombre d'enregistrements parent `orders` non supprimés logiquement (`Order::query()->count()`), au lieu d'être déduit des `cooperative_orders`. Cela évite de confondre commande client et sous-commande, et inclut chaque commande principale une seule fois. Le compteur global des sous-commandes reste un `count()` des sous-commandes actives.

Dans le tableau par coopérative, « Commandes principales reçues (distinctes) » est le nombre d'identifiants parent distincts associés à cette coopérative ; « Sous-commandes reçues (total exact) » est le nombre exact de lignes de sous-commandes reçues. Les libellés expliquent cette distinction dans l'interface.

Validation locale à exécuter : `php artisan test` et vérifier le tableau avec une commande client comportant 2+ coopératives : elle doit ajouter 1 à « Commandes clients », le nombre de sous-commandes à « Sous-commandes coopératives », et 1 commande principale dans chaque ligne coopérative concernée.


## Répartition réelle par commande principale — 2 décembre 2026

Le dashboard /root/back-office/dashboard/orders affiche maintenant, pour chaque coopérative, le nombre de commandes principales distinctes, celles exclusivement rattachées à cette coopérative et celles partagées avec d'autres coopératives. Une seconde table liste chaque référence de commande principale et les coopératives réellement liées à ses sous-commandes, calculées à partir des colonnes order_id et cooperative_id de cooperative_orders.

Le total général de commandes liées aux coopératives utilise les IDs parent uniques dans les sous-commandes ; le total de sous-commandes reste le nombre exact de dossiers. Ces données rendent visible la répartition sans déduire des répartitions arbitraires à partir des seuls totaux.

Vérification locale requise : pull de feature/Marketplace, puis ouvrir le tableau Root et contrôler les références, les destinataires et les colonnes exclusives/partagées. PHPUnit et validation navigateur n'ont pas été exécutés à distance.
