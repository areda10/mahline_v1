# MAHLINE V1 — Domaine Statistics

- **Statut :** domaine créé — spécification initiale à cadrer — implémentation non démarrée.
- **Audit technique :** [STATISTICS_V1_IMPLEMENTATION_AUDIT.md](../../../docs/domains/statistics/STATISTICS_V1_IMPLEMENTATION_AUDIT.md)
- **Spécification :** [STATISTICS_V1_SPECIFICATION.md](../../../docs/domains/marketplace/STATISTICS_V1_SPECIFICATION.md)
- **Architecture :** ADR-009, ADR-010, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité cible

Statistics possède les indicateurs, agrégations, projections de lecture et rapports analytiques transversaux autorisés. Il ne devient propriétaire d'aucune donnée transactionnelle des domaines sources.

Les domaines métier restent propriétaires de leurs faits et publient les événements/contrats nécessaires. Statistics consomme ces surfaces publiques et construit ses propres projections, avec traçabilité de la fraîcheur et possibilité de reconstruction.

## Frontières

Statistics ne modifie jamais les commandes, stocks, expéditions, factures, paiements, commissions, comptes ou données catalogue. Il n'accède pas directement aux modèles, repositories ou tables des domaines sources. Les accès sont filtrés selon les autorisations du domaine propriétaire et les périmètres coopératifs de l'acteur.

## État technique

Aucun tableau de bord, modèle analytique, migration ou endpoint n'est créé avant validation des indicateurs, règles d'agrégation, granularité, confidentialité et stratégie de rétention.


## Synchronisation — 7 décembre 2026

L'existence du dossier domaine et de sa spécification ne constitue pas une implémentation analytique. Aucun tableau de bord KPI, projection, consommateur d'événements ou endpoint Statistics V1 n'est certifié par le présent audit. Le catalogue KPI reste à valider (définitions, période, annulations, retours, fiscalité, frais, confidentialité et droits par rôle) avant tout développement. Les tests globaux verts rapportés par l'utilisateur ne changent pas ce statut : ils ne prouvent pas une fonctionnalité non implémentée.


## Addendum de concordance Dashboard / Statistics — 7 décembre 2026

L'audit de l'arbre confirme qu'app/Domains/Statistics ne contient qu'un README et aucun fichier PHP métier. Les indicateurs actuellement affichés sont calculés dans les contrôleurs Dashboard (Identity/SuperAdminRoot et Dashboard) et ne constituent pas un domaine Statistics livré. Voir docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md. Ne pas compter les compteurs des dashboards comme une implémentation de KPI analytiques, exports, historiques ou projections statistiques.


## Audit de concordance — 7 décembre 2026

Le scan de l'arbre confirme qu'il n'existe aucun fichier PHP, modèle, migration, provider, route ou test Statistics. Les indicateurs existants sont calculés directement par les contrôleurs Dashboard/Identity et ne sont pas des projections Statistics. Cette spécification demeure une proposition : KPI, périodes, annulations, retours, taxes, frais, droits d'accès, événements sources et rétention doivent être validés avant implémentation.


## Référence canonique

Le statut, l'inventaire, les frontières, les dépendances et les critères d'acceptation sont consolidés dans `docs/domains/statistics/STATISTICS_V1_IMPLEMENTATION_AUDIT.md`. Ce README ne doit pas dupliquer l'audit détaillé.
