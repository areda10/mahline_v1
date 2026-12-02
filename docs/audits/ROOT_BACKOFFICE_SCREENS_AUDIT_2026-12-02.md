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
