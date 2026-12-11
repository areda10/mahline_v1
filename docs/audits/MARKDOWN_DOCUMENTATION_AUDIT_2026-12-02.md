# Audit exhaustif du référentiel Markdown — MAHLINE

- **Date :** 2 décembre 2026
- **Dépôt :** areda10/mahline_v1
- **Branche auditée :** feature/Marketplace
- **Périmètre :** tous les fichiers `.md` présents dans l'arbre Git de la branche
- **Nombre exact inventorié :** 129
- **Méthode :** inventaire Git récursif, lecture des contenus, titres, statuts, dates, journaux et addenda ; comparaison documentaire avec le registre V1 et les décisions récentes.
- **Limite :** audit documentaire/statique. Il ne remplace pas une revue du code source ligne par ligne, l'exécution PHPUnit/Pint, les migrations MySQL ni la recette navigateur. Les statuts « présent » signifient « décrit comme présent dans le code de la branche », pas « testé et certifié ici ».

## 1. Résumé de classification

- **ACTUEL — conserver :** 2
- **ACTUALISÉ — conserver :** 4
- **ACTUEL — validation ouverte :** 2
- **ACTUALISÉ — validation ouverte :** 1
- **ACTUEL — non implémenté certifié :** 1
- **ACTUEL — référence fonctionnelle :** 1
- **ACTUEL — référence technique :** 1
- **ACTUALISÉ — audit à poursuivre :** 1
- **ACTUALISÉ — nettoyer les snapshots :** 1
- **HISTORIQUE — rebaseliné :** 1
- **HISTORIQUE — conserver :** 1
- **ACTUALISÉ — écart ouvert :** 1
- **À VÉRIFIER — vidéo :** 1
- **À VÉRIFIER — sécurité :** 1
- **ADR ACCEPTÉ — conserver immuable :** 13
- **ACTUALISÉ — registre canonique :** 1
- **AUDIT STATIQUE — QA ouverte :** 2
- **ACTUALISÉ — sécurité à vérifier :** 1
- **ACTUALISÉ — QA ouverte :** 1
- **AUDIT STATIQUE — tests ouverts :** 3
- **AUDIT STATIQUE — responsive QA ouverte :** 1
- **RÉFÉRENCE — validation MySQL ouverte :** 1
- **STANDARD IDENTITY — conserver / revalider :** 18
- **RÉFÉRENCE — statut Identity :** 1
- **CORRIGÉ — règle de session :** 1
- **CORRIGÉ — règle de restauration :** 1
- **ACTUEL — tests à rejouer :** 2
- **ACTUEL — spécification vivante :** 2
- **ACTUEL — périmètre partiel :** 1
- **HISTORIQUE — conception initiale :** 1
- **RÉFÉRENCE — décisions métier :** 1
- **ACTUALISÉ — à nettoyer :** 1
- **HISTORIQUE — supersédé :** 1
- **CONCEPTION — conserver avec réserve :** 1
- **HISTORIQUE — conception cible :** 1
- **RÉFÉRENCE — à revalider :** 1
- **ACTUALISÉ — audit à revalider :** 1
- **ACTUEL — non livré certifié :** 1
- **ACTUALISÉ — matrice à vérifier :** 1
- **RÉFÉRENCE MÉTIER — conserver :** 1
- **ARCHIVE — conserver :** 1
- **RÉFÉRENCE FONDATION — conserver :** 1
- **HISTORIQUE — conserver comme audit daté :** 1
- **GELÉ — conserver :** 17
- **À REVALIDER — frontières :** 1
- **GELÉ — standard transversal :** 20
- **À COMPLÉTER — document très court :** 1
- **RÉFÉRENCE — actualisée par évolutions :** 1
- **GELÉ — checklist :** 1
- **ACTUALISÉ — périmètre différé :** 1
- **HISTORIQUE — reclassé :** 1
- **À REVALIDER :** 1
- **HISTORIQUE — réconcilié partiellement :** 1
- **RÉFÉRENCE FONCTIONNELLE — conserver :** 1
- **ACTUALISÉ — référence V1 :** 1

Les catégories détaillées/s sont données fichier par fichier ci-dessous. « Historique » ne signifie pas qu'il faut supprimer le document : il faut le conserver comme trace, mais ne plus l'utiliser comme état courant. « Gelé » signifie que le standard ou la décision est préservé ; il ne faut pas le réécrire pour refléter les fonctions métier récentes.

## 2. Sources d'autorité à utiliser

1. **Décisions métier validées** : cadrage fonctionnel et décisions spécifiques aux domaines.
2. **Architecture** : ADR-021 et ADR acceptés ; les ADR décrivent la décision, pas le niveau d'implémentation.
3. **État de livraison V1** : `docs/IMPLEMENTATION_STATUS_2026-12-02.md` et `docs/FONCTIONNALITES_V1.md`.
4. **Détails d'un domaine** : README du domaine et spécification/ tracker actualisés.
5. **Preuve de validation** : résultat réel daté de tests locaux ou recette. La présence d'un test n'est pas un résultat.

## 3. Contradictions et corrections documentaires prioritaires

| Sujet | Contradiction / risque | Traitement appliqué ou requis |
|---|---|---|
| Inventory | La spécification initiale présente des absences et règles candidates désormais dépassées par les décisions du 21 novembre et le code actuel | Marquée explicitement historique/supersédée ; décisions + tracker + registre courant font foi |
| Sales / adresse Customer | L'audit des dépendances signalait encore des défauts de sélection d'adresse et de formulaire profil | Rectification ajoutée : corrections présentes, tests à rejouer |
| Orders / Delivery / Finance | Conceptions initiales décrivent certains domaines et contrats comme absents | Conceptions marquées historiques ; état actuel documenté dans le registre et les specs |
| Identity / sessions | Une ancienne User Specification imposait une seule session active | Rectification ajoutée : multi-sessions simultanées ; standards ID-I-002/003 et session spec font foi |
| Identity / restauration | Ancienne spécification User Status disait archived → active pour tous | Rectification ajoutée : ID-I-006 fait foi, comptes internes → pending, Customer → inactive |
| Delivery README | Le statut d'ouverture indiquait que les reçus COD et rapprochements restaient à faire alors que Finance émet déjà les reçus | Rectification ajoutée : reçus COD présents, PDF/archivage/rapprochements restent ouverts |
| Sales README | Le résumé d'ouverture gardait deux écarts profil/adresse désormais corrigés | Rectification ajoutée |
| Identity backlog | Branch feature/Identity et tâches « non commencées » malgré fonctionnalités livrées | Marqué snapshot historique, éléments implémentés à reclasser |
| Notifications | L'audit disait que les lots Delivery/Finance n'existaient pas encore | Rectification ajoutée ; matrice destinataires/canaux/tests toujours à vérifier |
| Media | Fonctionnalités d'images présentes, mais frontière structurelle et chaîne vidéo non certifiées | README et audits distingués : images intégrées, vidéo/frontières restent à auditer |

## 4. Inventaire exhaustif fichier par fichier

| Fichier | Classement | Diagnostic / action |
|---|---|---|
| `README.md` | ACTUEL — conserver | Point d'entrée cohérent ; renvoie vers le registre V1. |
| `app/Domains/Delivery/README.md` | ACTUALISÉ — conserver | Rectification du reçu COD ; recette et tests restent ouverts. |
| `app/Domains/Finance/README.md` | ACTUEL — validation ouverte | Factures PDF et reçus COD présents ; nombreuses fonctions Finance hors V1. |
| `app/Domains/Inventory/README.md` | ACTUALISÉ — conserver | Statut réservation/consommation/libération remis à jour. |
| `app/Domains/Media/README.md` | ACTUALISÉ — validation ouverte | Images produit/profil intégrées ; vidéo et clôture globale non certifiées. |
| `app/Domains/Orders/README.md` | ACTUEL — validation ouverte | Workflow et intégrations Root/Orders documentés ; tests à rejouer. |
| `app/Domains/Sales/README.md` | ACTUALISÉ — conserver | Écarts Customer corrigés signalés ; tests à rejouer. |
| `app/Domains/Statistics/README.md` | ACTUEL — non implémenté certifié | Spécification seulement ; ne pas déclarer Statistics livré. |
| `docs/FONCTIONNALITES_V1.md` | ACTUEL — référence fonctionnelle | Registre V1 créé ; vérifier à chaque évolution métier. |
| `docs/IMPLEMENTATION_STATUS_2026-12-02.md` | ACTUEL — référence technique | Registre central ; doit être daté et actualisé après changements. |
| `docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md` | ACTUALISÉ — audit à poursuivre | Addendum intégrations récentes ; imports, ownership SQL et tests d'architecture à revérifier. |
| `docs/architecture/DOMAIN_ROADMAP.md` | ACTUALISÉ — nettoyer les snapshots | Addenda récents présents ; ancien statut d'en-tête et journal volumineux à rebaseliner. |
| `docs/architecture/IMPLEMENTATION_REMEDIATION_PLAN.md` | HISTORIQUE — rebaseliné | Plan initial de novembre ; tâches à requalifier, pas à rejouer aveuglément. |
| `docs/architecture/MAHLINE_V1_REPOSITORY_AUDIT.md` | HISTORIQUE — conserver | Audit du 17 novembre, désormais snapshot historique. |
| `docs/architecture/MEDIA_DOMAIN_BOUNDARY_AUDIT.md` | ACTUALISÉ — écart ouvert | Fonctions images ajoutées ; dépendances concrètes Media à vérifier. |
| `docs/architecture/MEDIA_VIDEO_IMPLEMENTATION_STATUS.md` | À VÉRIFIER — vidéo | État technique vidéo ancien ; comparer au code Media et au déploiement VPS. |
| `docs/architecture/ROLE_HIERARCHY_AND_ASSIGNMENTS_AUDIT.md` | À VÉRIFIER — sécurité | Audit de novembre ; revoir routes/policies et droits Root/Super Admin actuels. |
| `docs/architecture/decisions/ADR-009-domain-dependencies.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-010-domain-configuration-ownership.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-011-authorization-ownership.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-012-domain-events-reliability.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-013-async-processing-and-queues.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-014-observability-and-tracing.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-015-backup-and-disaster-recovery.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-016-environments-and-release-promotion.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-017-contract-versioning-and-compatibility.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-018-automated-architecture-governance.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-019-v1-architecture-decision-scope.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-020-ci-cd-human-approvals.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/ADR-021-hybrid-modular-monolith.md` | ADR ACCEPTÉ — conserver immuable | Décision normative ; ne pas modifier le fond sans nouvelle décision. |
| `docs/architecture/decisions/README.md` | ACTUALISÉ — registre canonique | Index ADR rafraîchi ; ADR-001 à 008 restent à retrouver, ADR-009 à 021 acceptés. |
| `docs/audits/ALL_ROLES_VIEWS_UI_AUDIT.md` | AUDIT STATIQUE — QA ouverte | Inventaire des vues ; écart UserPolicy et validation navigateur restent à fermer. |
| `docs/audits/CUSTOMER_USER_VIEWS_AUDIT.md` | ACTUALISÉ — sécurité à vérifier | Règles de rôles clarifiées ; tests directs de routes/policies encore requis. |
| `docs/audits/DELIVERY_CARRIER_WORKSPACE.md` | ACTUALISÉ — QA ouverte | Trois files et workflow transporteur ; tests d'isolation/visuels requis. |
| `docs/audits/MAHLINE_DOMAIN_SCREENS_UI_AUDIT_2026-12-02.md` | AUDIT STATIQUE — QA ouverte | Revue des vues ; aucun test navigateur/contraste exécuté. |
| `docs/audits/MAHLINE_UI_DOMAIN_FINANCE_AUDIT_2026-12-02.md` | AUDIT STATIQUE — tests ouverts | Audit Finance/PDF ; tests ciblés et suite complète à exécuter. |
| `docs/audits/RESPONSIVE_UI_AUDIT_2026-12-02.md` | AUDIT STATIQUE — responsive QA ouverte | CSS commun intégré ; 360 à 1440 px à vérifier dans navigateur. |
| `docs/audits/ROOT_BACKOFFICE_SCREENS_AUDIT_2026-12-02.md` | AUDIT STATIQUE — tests ouverts | Écrans Root audités ; tests PHPUnit/Pint et parcours visuel à exécuter. |
| `docs/audits/ROOT_ORDER_WORKFLOW_AUDIT_2026-12-02.md` | AUDIT STATIQUE — tests ouverts | Workflow Root encadré ; pas de tests locaux certifiés dans ce document. |
| `docs/domains/audit/AUDIT_DOMAIN.md` | RÉFÉRENCE — validation MySQL ouverte | Audit append-only décrit ; triggers/MySQL et suite complète à valider. |
| `docs/domains/identity/ID-I-001-ARCHITECTURE.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-001.1-USER_MIGRATION_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-001.2-USER_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-001.3-PASSWORD_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-002-AUTHENTICATION_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-003-SESSION_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-004-BROWSER_TRACKING_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-005-LOGIN_HISTORY_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-006-USER_STATUS_SPECIFICATION.md` | RÉFÉRENCE — statut Identity | Standard détaillé des transitions de statut ; garder synchronisé avec code/tests. |
| `docs/domains/identity/ID-I-007-ROLE_PERMISSION_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-008-API_TOKEN_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-009-TOKEN_STANDARD.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/ID-I-010-USER_MIGRATION_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/sessions/ID-S-001.1-SESSION_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/users/ID-001.2-USER_SPECIFICATION.md` | CORRIGÉ — règle de session | Ancienne règle une session remplacée par multi-sessions ; standards Identity actuels font foi. |
| `docs/domains/identity/users/ID-001.2.1-USER_STATUS_SPECIFICATION.md` | CORRIGÉ — règle de restauration | ID-I-006 fait foi pour pending/inactive selon rôle ; sessions/tokens ne sont jamais restaurés. |
| `docs/domains/identity/users/ID-001.3-USER_MODEL_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/users/ID-001.4-USER_MIGRATION_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/users/ID-001.5-USER_FACTORY_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/users/ID-001.6-AUTHENTICATION_SPECIFICATION.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/identity/users/USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md` | STANDARD IDENTITY — conserver / revalider | Norme de sécurité ; comparer au code et aux décisions Identity les plus récentes. |
| `docs/domains/localization/ADDRESS_BOOK_V1.md` | ACTUEL — tests à rejouer | Propriété, adresses secondaires, sélection checkout ; état daté 25 nov. à synchroniser. |
| `docs/domains/marketplace/CUSTOMER_V1_IMPLEMENTATION_AUDIT.md` | ACTUALISÉ — conserver | Rectification factures PDF ; reçu PDF, paiement en ligne et V2 distingués. |
| `docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md` | ACTUEL — spécification vivante | Missions et COD raccordés ; retours/API transporteurs hors V1. |
| `docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md` | ACTUEL — périmètre partiel | Factures PDF et reçus COD présents ; ledger, commissions, reversements, reçu PDF non livrés. |
| `docs/domains/marketplace/FOUR_DOMAINS_TECHNICAL_DESIGN.md` | HISTORIQUE — conception initiale | Propositions et absences de code du 20 nov. ne décrivent plus le dépôt courant. |
| `docs/domains/marketplace/INVENTORY_V1_DECISIONS_2026-11-21.md` | RÉFÉRENCE — décisions métier | Décisions validées ; préserver, comparer au tracker pour état du code. |
| `docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_TRACKER.md` | ACTUALISÉ — à nettoyer | Intégrations actuelles décrites ; deux addenda répètent presque la même mise à jour. |
| `docs/domains/marketplace/INVENTORY_V1_SPECIFICATION.md` | HISTORIQUE — supersédé | Cadrage initial ; décisions 21 nov., tracker et registre 2 déc. font foi. |
| `docs/domains/marketplace/INVENTORY_V1_TECHNICAL_DESIGN.md` | CONCEPTION — conserver avec réserve | Conception technique ; revalider les transitions de consommation/retours avant toute reprise. |
| `docs/domains/marketplace/MARKETPLACE_DOMAINS_TECHNICAL_DESIGN.md` | HISTORIQUE — conception cible | Ne pas utiliser comme état actuel ; registre d'implémentation et specs de domaine prévalent. |
| `docs/domains/marketplace/ORDERS_V1_LIFECYCLE_AUDIT.md` | ACTUEL — conserver | Rectification Root, Inventory, Delivery, Finance ; tests locaux à exécuter. |
| `docs/domains/marketplace/ORDER_INVOICING_PAYMENTS_DELIVERY_FUNCTIONAL_RULES.md` | RÉFÉRENCE — à revalider | Règles métier utiles ; vérifier que les sections de conception ne contredisent pas le périmètre V1/V2. |
| `docs/domains/marketplace/SALES_DEPENDENCY_AUDIT.md` | ACTUALISÉ — audit à revalider | Constats d'adresse corrigés ; autres dépendances statiques à vérifier. |
| `docs/domains/marketplace/SALES_V1_SPECIFICATION.md` | ACTUEL — spécification vivante | Parcours et adresses corrigés ; tests à rejouer. |
| `docs/domains/marketplace/STATISTICS_V1_SPECIFICATION.md` | ACTUEL — non livré certifié | KPI et projections non certifiés comme implémentés. |
| `docs/domains/notifications/CUSTOMER_NOTIFICATION_EVENT_AUDIT.md` | ACTUALISÉ — matrice à vérifier | Lots Delivery/Finance raccordés ; vérifier destinataires, canaux, idempotence et tests. |
| `docs/domains/products/PRODUCT_IMAGES_V1.md` | ACTUEL — tests à rejouer | Galerie produit intégrée via Media ; tests locaux requis. |
| `docs/domains/regle_metier_abonnement.md` | RÉFÉRENCE MÉTIER — conserver | Tarifs/quotas figés comme configuration commerciale, pas comme code ni prix garantis. |
| `docs/framework/ADR.md` | ARCHIVE — conserver | ADR historiques framework, distincts de la série ADR MAHLINE V1. |
| `docs/framework/ARCHITECTURE.md` | RÉFÉRENCE FONDATION — conserver | Vision Core/Shared/Domains compatible comme fondation ; architecture hybride actuelle précisée par ADR-021. |
| `docs/framework/ARCHITECTURE_AUDIT.md` | HISTORIQUE — conserver comme audit daté | Conclusion « prêt à développer les domaines » antérieure aux développements actuels. |
| `docs/framework/CODING_STANDARD.md` | GELÉ — conserver | Standard de codage transversal. |
| `docs/framework/DOMAIN_BOUNDARIES.md` | À REVALIDER — frontières | Référentiel de frontières ; plusieurs statuts initiaux sont dépassés, comparer aux ADR-021 et dépendances actuelles. |
| `docs/framework/FOUNDATION_V1-0.md` | GELÉ — conserver | Référence Foundation V1.0 ; ne pas réécrire pour refléter les fonctions métier. |
| `docs/framework/NAMING_CONVENTIONS.md` | GELÉ — conserver | Conventions de nommage. |
| `docs/framework/QUALITY_CHECKLIST.md` | GELÉ — conserver | Checklist de qualité, à appliquer aux nouveaux changements. |
| `docs/framework/TESTING_STANDARD.md` | GELÉ — conserver | Standard de tests ; résultats doivent être datés et réels. |
| `docs/framework/database/DB-001-DATABASE_ARCHITECTURE.md` | GELÉ — standard transversal | Architecture DB générale ; vérifier l'application, pas besoin de réécrire. |
| `docs/framework/database/DB-001.10_HAS_AUDIT_COLUMNS_SPECIFICATION.md` | GELÉ — standard transversal | Spécification audit columns ; préserver. |
| `docs/framework/database/DB-001.1_ForeignKeyAction.md` | GELÉ — standard transversal | Spécification ForeignKeyAction ; préserver. |
| `docs/framework/database/DB-001.2_COLUMN_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros de colonnes ; préserver. |
| `docs/framework/database/DB-001.3.1_AUDIT_ACTOR_MACROS.md` | À COMPLÉTER — document très court | Fiche macro de 557 caractères ; vérifier qu'elle correspond à l'implémentation et compléter si utilisée. |
| `docs/framework/database/DB-001.3_AUDIT_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros Audit ; préserver. |
| `docs/framework/database/DB-001.4_FOREIGN_KEY_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros clés étrangères ; préserver. |
| `docs/framework/database/DB-001.5_INDEX_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros index ; préserver. |
| `docs/framework/database/DB-001.6_SOFT_DELETE_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros soft delete ; préserver. |
| `docs/framework/database/DB-001.7_BLUEPRINT_MACROS_SPECIFICATION.md` | GELÉ — standard transversal | Macros Blueprint ; préserver. |
| `docs/framework/database/DB-001.8_DATABASE_MACRO_SERVICE_PROVIDER_SPECIFICATION.md` | GELÉ — standard transversal | Provider macros ; préserver. |
| `docs/framework/database/DB-001.9_MIGRATION_HELPER_SPECIFICATION.md` | GELÉ — standard transversal | Migration helper ; préserver. |
| `docs/framework/database/DB-002-MIGRATION_STANDARD.md` | GELÉ — standard transversal | Standard migrations ; préserver. |
| `docs/framework/database/DB-003-TABLE_STANDARD.md` | GELÉ — standard transversal | Standard tables ; préserver. |
| `docs/framework/database/DB-004-COLUMN_STANDARD.md` | GELÉ — standard transversal | Standard colonnes ; préserver. |
| `docs/framework/database/DB-005-ULID_STANDARD.md` | GELÉ — standard transversal | Standard ULID ; préserver. |
| `docs/framework/database/DB-006-FOREIGN_KEY_STANDARD.md` | GELÉ — standard transversal | Standard clés étrangères ; préserver. |
| `docs/framework/database/DB-007-INDEX_STANDARD.md` | GELÉ — standard transversal | Standard index ; préserver. |
| `docs/framework/database/DB-008-AUDIT_STANDARD.md` | RÉFÉRENCE — actualisée par évolutions | Standard Audit a reçu des ajouts sécurité ; conserver et synchroniser avec domaine Audit. |
| `docs/framework/database/DB-009-SOFT_DELETE_STANDARD.md` | GELÉ — standard transversal | Standard soft delete ; préserver. |
| `docs/framework/database/DB-010-ENUM_STANDARD.md` | GELÉ — standard transversal | Standard enums ; préserver. |
| `docs/framework/database/DB-011-NAMING_STANDARD.md` | GELÉ — standard transversal | Standard nommage DB ; préserver. |
| `docs/framework/database/DB-012-DATABASE_CHECKLIST.md` | GELÉ — checklist | Checklist DB ; appliquer aux migrations futures. |
| `docs/framework/foundation/BLOC-001-ArchitectureFoundation.md` | GELÉ — conserver | Bloc Foundation 001. |
| `docs/framework/foundation/BLOC-002-Conventions.md` | GELÉ — conserver | Bloc Foundation 002. |
| `docs/framework/foundation/BLOC-003-Organisation.md` | GELÉ — conserver | Bloc Foundation 003. |
| `docs/framework/foundation/BLOC-004-BaseModel.md` | GELÉ — conserver | Bloc Foundation 004. |
| `docs/framework/foundation/BLOC-005-BaseService.md` | GELÉ — conserver | Fiche Foundation concise ; vérifier la présence du composant avant d'étendre. |
| `docs/framework/foundation/BLOC-006-BaseAction.md` | GELÉ — conserver | Bloc Foundation 006. |
| `docs/framework/foundation/BLOC-007-BaseDTO.md` | GELÉ — conserver | Bloc Foundation 007. |
| `docs/framework/foundation/BLOC-008-BaseRequest.md` | GELÉ — conserver | Bloc Foundation 008. |
| `docs/framework/foundation/BLOC-009-BaseResource.md` | GELÉ — conserver | Bloc Foundation 009. |
| `docs/framework/foundation/BLOC-010-BasePolicy.md` | GELÉ — conserver | Bloc Foundation 010. |
| `docs/framework/foundation/BLOC-011-BaseException.md` | GELÉ — conserver | Bloc Foundation 011. |
| `docs/framework/foundation/BLOC-012-BaseValueObject.md` | GELÉ — conserver | Bloc Foundation 012. |
| `docs/identity/DEFERRED_FEATURES.md` | ACTUALISÉ — périmètre différé | Branche corrigée ; V2 confirmé pour sessions Customer et préférences. |
| `docs/identity/REMAINING_FEATURES_BACKLOG.md` | HISTORIQUE — reclassé | Backlog nov. sur feature/Identity ; ne plus utiliser comme liste active sans revalidation. |
| `docs/identity/USER_MANAGEMENT_DECISIONS_AND_TRACKING.md` | À REVALIDER | Comparer au code et au registre V1 avant de l'utiliser. |
| `docs/roadmap/DOMAIN_DEVELOPMENT_ROADMAP.md` | HISTORIQUE — réconcilié partiellement | Très volumineux, daté 14 nov. ; conserver décisions mais rebaseliner statuts domaine par domaine. |
| `docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md` | RÉFÉRENCE FONCTIONNELLE — conserver | Journal des décisions validées ; addendum V1 ajouté, ne pas supprimer les décisions historiques. |
| `docs/roadmap/MAHLINE_V1_MODULE_BLUEPRINT.md` | ACTUALISÉ — référence V1 | Plan directeur synchronisé au 2 déc. ; vérifier les nouvelles fonctionnalités au fil du code. |

## 5. Actions restantes recommandées

### P0 — cohérence et sécurité documentaire
- Finir l'audit du code des routes, policies, services et vues Identity pour les rôles Root, super_admin affecté, cooperative_admin, user et customer.
- Revoir les documents Identity de gestion des rôles, invitations, restauration, sessions et tokens contre les règles actuelles et les tests.
- Compléter la matrice Notifications : événement, producteur, destinataire, canal, priorité, lien, idempotence et test.
- Vérifier les frontières Media concrètes et les dépendances Eloquent inter-domaines.

### P1 — état des domaines
- Rebaseliner DOMAIN_ROADMAP et DOMAIN_DEVELOPMENT_ROADMAP : séparer décisions validées, travaux présents, tâches ouvertes et reports V2.
- Dédupliquer les entrées répétées du tracker Inventory après vérification de leur historique.
- Réconcilier DELIVERY, FINANCE, ORDER_INVOICING et les reçus COD : émission, PDF, archivage, email, transferts et rapprochements.
- Réexaminer les spécifications candidates Marketplace sans supprimer les décisions métier encore utiles.
- Vérifier la vidéo Media sur le code courant et la configuration VPS.

### P2 — hygiène du référentiel
- Ajouter un en-tête uniforme aux documents historiques : date, commit/branche de photographie, statut historique et lien vers la référence actuelle.
- Ajouter une page index unique des documents métier, techniques, ADR et audits.
- Compléter les fiches Foundation trop courtes uniquement après comparaison au code réel.
- Détecter les liens Markdown cassés et les chemins de fichiers renommés.

## 6. Documents modifiés pendant cette passe

Cette passe a ajouté des rectifications ou addenda aux documents directement contradictoires ou périmés, notamment : README Delivery/Inventory/Sales/Media, Sales Dependency Audit, Inventory initial specification, conceptions techniques Marketplace, spécifications Identity User/Status, audit Notifications, backlog Identity, audits de dépendances et Media, workspace transporteur, audit des vues Customer/User et registre ADR.

Les autres documents classés « conserver » n'ont pas été réécrits : standards gelés, ADR acceptés, décisions historiques et spécifications qui restent valides doivent conserver leur autorité et leur traçabilité.

## 7. Validation et limites

- Inventaire Git : 129 fichiers Markdown, arbre récursif non tronqué.
- Comparaison : contenu et journaux documentaires ; aucun fichier Markdown n'a été supprimé.
- Tests applicatifs : non exécutés par cette passe.
- Pint : non exécuté.
- Migrations/MySQL/concurrence : non exécutées.
- QA navigateur : non exécutée.
- Aucun merge vers `main`.

**Règle pour la suite :** toute modification métier doit mettre à jour le registre `FONCTIONNALITES_V1.md`, le statut d'implémentation, le document de domaine concerné et, si la décision métier change, le registre des décisions.

## Addendum — inventaire Markdown actualisé — 7 décembre 2026

Un nouvel inventaire récursif de l'arbre Git `feature/Marketplace` compte **145 fichiers Markdown** (README racine compris), contre 129 lors de la photographie du 2 décembre. L'écart provient de documents ajoutés depuis cet audit et ne signifie pas que 16 doublons ont été identifiés. La classification et les totaux de la photographie initiale restent historiques ; ils ne doivent pas être interprétés comme le résultat du nouvel inventaire.

Le nettoyage des doublons reste suspendu jusqu'à la vérification des liens entrants, références dans le code/CI, statut ADR, historique et propriétaire documentaire. Aucun document n'est supprimé sur la seule base d'un titre proche.


## Correction de l'inventaire — 7 décembre 2026

Le comptage récursif le plus récent de l'arbre Git `feature/Marketplace` retourne **152 fichiers Markdown** (README racine compris). Ce chiffre remplace le total provisoire de 145 indiqué dans l'addendum précédent. Le relevé initial de 129 fichiers au 2 décembre reste une photographie historique. Le comptage porte sur les fichiers suivis dans l'arbre Git, pas sur le nombre de documents dont le contenu a été intégralement audité.

## Recalcul de l'inventaire — 7 décembre 2026

Un nouvel inventaire récursif de l'arbre Git de la branche feature/Marketplace compte **152 fichiers Markdown**, README inclus. Ce nombre remplace le total de 145 annoncé dans la passe documentaire précédente. Le total de 129 mentionné dans le corps historique reste valable uniquement pour la photographie du 2 décembre 2026.

Le décompte de fichiers ne signifie pas que les 152 contenus ont tous fait l'objet d'une revue détaillée. L'audit de contenu continue par lots ; chaque lot est consigné dans docs/audits/MAHLINE_V1_RELEASE_DOCUMENTATION_CLEANUP_2026-12-07.md.


## Addendum de comptage courant — 7 décembre 2026

Le comptage récursif de l'arbre `feature/Marketplace` avant consolidation finale est de 1 677 entrées et 170 fichiers Markdown. Les valeurs 129 (2 décembre), 145, 152, 167 et 169 sont des snapshots historiques successifs ; elles ne doivent plus être présentées comme le total courant.


## Dernier inventaire — 7 décembre 2026

Le snapshot avant consolidation des index compte 1 677 entrées Git et 170 fichiers Markdown (README inclus). Le décompte de 170 est le total courant à ce snapshot ; le contenu des 170 fichiers n'a pas tous été relu ligne par ligne. Les rapports détaillés des domaines sont recensés dans la roadmap et le tracker de nettoyage.


## Addendum final de comptage — 7 décembre 2026

Après les suppressions contrôlées de deux providers non enregistrés et du listener Finance non enregistré, et l'ajout des rapports Core/Shared et storefront, l'arbre courant compte 1 675 entrées et 172 fichiers Markdown. Les 170 fichiers précédemment scannés restent le snapshot de l'audit précédent ; les deux rapports ajoutés sont des documents d'index et n'introduisent pas de règles métier nouvelles.
