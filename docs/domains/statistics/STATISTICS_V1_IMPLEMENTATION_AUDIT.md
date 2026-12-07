# Statistics V1 — audit d'implémentation et des frontières

- Branche auditée : `feature/Marketplace`
- Date : 7 décembre 2026
- Statut constaté : **non implémenté** — dossier de domaine documentaire uniquement.
- Périmètre : arbre Git récursif, providers enregistrés, routes web/console, architecture et rapports propriétaires Dashboard / Identity / Delivery.

## 1. Inventaire exhaustif constaté

Sous `app/Domains/Statistics`, le seul fichier est `README.md`.

Aucun élément métier Statistics n'a été trouvé dans l'arbre audité :
- aucun fichier PHP (modèle, service, repository, DTO, contrat, événement, listener, commande ou contrôleur) ;
- aucune migration propre au domaine ;
- aucun provider Statistics enregistré dans `bootstrap/providers.php` ;
- aucune route Statistics identifiée dans `routes/web.php` ou `routes/console.php` ;
- aucun test dédié sous `tests/Feature/Domains/Statistics` ou `tests/Framework/Domains/Statistics` ;
- aucun read model, projection, table d'agrégats, export ou mécanisme de reconstruction.

Le dossier et sa spécification ne constituent donc pas une fonctionnalité livrée. Le statut « 0 PHP / 0 test » décrit l'inventaire des fichiers, pas une mesure de couverture.

## 2. Fonctionnalités réellement disponibles à proximité

Les agrégations actuellement affichées sont produites par les contrôleurs des espaces existants :
- `Dashboard/BackOfficeDashboardController` : compteurs de lecture pour super_admin et cooperative_admin, limités aux coopératives visibles ;
- `Identity/SuperAdminRoot/DashboardController` : métriques Root et sous-page commandes ;
- `Identity/Customer/CustomerDashboardController` : accueil et raccourcis customer, sans moteur KPI ;
- `Dashboard/UserDashboardController` : espace user ;
- l'espace carrier est possédé par Delivery.

Ces agrégations sont des lectures synchrones de données opérationnelles. Elles ne sont ni des projections historiques Statistics, ni des rapports analytiques reconstruisibles. Les vues de Dashboard ne doivent pas être déplacées vers Statistics uniquement pour uniformiser les dossiers.

## 3. Liaisons et responsabilités

| Domaine source | Faits potentiellement exploitables | Propriété à préserver |
|---|---|---|
| Identity | comptes, rôles, périmètres et états | Identity reste propriétaire des comptes et autorisations |
| Cooperatives | statut, publication, affectations | Cooperatives reste propriétaire du cycle coopérative |
| Products / Categories / Catalog | produits, variantes, classifications et catalogues | chaque domaine garde ses données et règles |
| Inventory | stocks, mouvements, réservations, alertes | Inventory reste propriétaire du ledger et des soldes |
| Sales | paniers et tentatives checkout | Sales reste propriétaire du panier |
| Orders | commandes, sous-commandes, statuts et historique | Orders reste propriétaire du cycle commercial |
| Delivery | missions, événements livraison et COD collecté | Delivery reste propriétaire de l'exécution livraison |
| Finance | factures, allocations et reçus COD | Finance reste propriétaire des documents et montants émis |
| Audit | événements de traçabilité | Audit reste propriétaire de la piste d'audit |

Au HEAD audité, aucune consommation Statistics de ces sources n'est implémentée. La cartographie est une cible d'intégration, pas une liaison active.

## 4. Frontières obligatoires

Statistics devra rester un consommateur analytique :
- ne jamais écrire dans les tables transactionnelles des domaines sources ;
- ne jamais devenir propriétaire des commandes, stocks, paiements, factures, utilisateurs ou coopératives ;
- ne pas contourner les Policies et les périmètres coopératifs des domaines propriétaires ;
- utiliser des contrats publics, événements versionnés ou snapshots dédiés, plutôt que dépendre directement des modèles/repositories/tables internes ;
- documenter la fraîcheur, l'horodatage de calcul, les retards, la reconstruction et la rétention de chaque projection ;
- distinguer les données courantes des agrégats historiques et définir explicitement le traitement des annulations, refus, retours et corrections ;
- éviter d'exposer des agrégats permettant de déduire des informations confidentielles sur une autre coopérative.

## 5. Décisions métier nécessaires avant développement

Aucun KPI ne doit être inventé à partir des seuls compteurs Dashboard. Il faut valider au minimum :
1. le catalogue KPI et la formule de chaque indicateur ;
2. les dimensions et périodes (jour, mois, exercice, période personnalisée) ;
3. le fuseau horaire de référence et les règles de clôture ;
4. les traitements des commandes annulées/refusées, retours, remboursements et commandes partielles ;
5. la base HT/TTC, la TVA, les frais de livraison, commissions et reversements — actuellement non calculés complètement par Orders/Finance ;
6. les rôles autorisés, la visibilité Root/super_admin/cooperative_admin et les agrégations multi-coopératives ;
7. la granularité, la rétention, l'anonymisation et les exports ;
8. le choix entre calcul à la demande, événements/outbox et projections reconstruites.

## 6. Tests et critères d'acceptation futurs

Avant de déclarer Statistics livré, ajouter des tests couvrant :
- exactitude des formules et frontières de période ;
- inclusion/exclusion des statuts et événements métier ;
- isolation stricte entre coopératives et rôles ;
- événements dupliqués, reçus dans le désordre et reprise après échec ;
- idempotence, reconstruction et cohérence entre projection et sources ;
- rétention, anonymisation et exports autorisés ;
- performances sur volumes représentatifs.

Les tests devront utiliser les contrats publics et vérifier que Statistics ne modifie aucune donnée source.

## 7. Conclusion et renvois

Statistics est **à développer**, pas partiellement livré. Les compteurs existants restent dans leurs domaines propriétaires. Le document de référence pour les espaces et raccourcis reste [DASHBOARD_V1_IMPLEMENTATION_AUDIT.md](../dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md). La cartographie transversale est [DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md](../../architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md).

Aucun code métier, aucune donnée et aucune migration n'ont été modifiés dans cet audit. La prochaine étape est de valider le catalogue KPI et les règles métier avant toute implémentation.
