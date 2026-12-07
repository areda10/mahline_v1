# MAHLINE — carte de déduplication documentaire

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Objectif : une référence canonique par sujet, conserver les décisions et audits datés sans dupliquer les règles dans chaque document.

## 1. Principes d'épuration

1. Un document propriétaire décrit la règle métier ; les autres documents pointent vers lui.
2. Un rapport d'implémentation décrit le code réellement présent ; une spécification décrit le comportement attendu.
3. Un tracker contient l'état d'avancement et les tests ; il ne recopie pas la spécification.
4. Les audits datés sont conservés comme snapshots ; les corrections ultérieures sont intégrées dans les documents canoniques et reliées par un addendum.
5. Un document historique n'est pas supprimé s'il contient des décisions, preuves ou contexte ; il reçoit un bandeau ARCHIVE/SUPERSEDE et un lien vers la référence courante.
6. Aucun code, migration, donnée métier ou historique d'audit n'est supprimé sur la seule base d'un nom ressemblant ; les références entrantes et l'usage runtime doivent être vérifiés.

## 2. Références canoniques par sujet

| Sujet | Référence canonique | Documents complémentaires à conserver |
|---|---|---|
| État global des domaines | docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md | MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md pour l'audit fonctionnel |
| Dépendances inter-domaines | docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md | docs/framework/DOMAIN_BOUNDARIES.md pour les règles d'architecture |
| Fonctionnalités V1 | docs/FONCTIONNALITES_V1.md | README.md pour le résumé |
| Identity — statuts | docs/domains/identity/ID-I-006-USER_STATUS_SPECIFICATION.md | ID-001.2.1 est archivé/supersédé |
| Identity — rôles/permissions | docs/domains/identity/ID-I-007-ROLE_PERMISSION_STANDARD.md | IDENTITY_V1_IMPLEMENTATION_AUDIT.md pour l'état du code |
| Identity — sessions | docs/domains/identity/ID-I-003-SESSION_STANDARD.md | IDENTITY_V1_IMPLEMENTATION_AUDIT.md pour les services actuels |
| Identity — migration users | docs/domains/identity/ID-I-010-USER_MIGRATION_SPECIFICATION.md | ID-I-001.1 et users/ID-001.4 sont archivés ; IDENTITY_V1_IMPLEMENTATION_AUDIT.md décrit le code |
| Identity — mot de passe | docs/domains/identity/ID-I-001.3-PASSWORD_STANDARD.md | IDENTITY_V1_IMPLEMENTATION_AUDIT.md pour l'activation Root et le reset |
| Cooperatives | docs/domains/cooperatives/COOPERATIVES_V1_IMPLEMENTATION_AUDIT.md | docs/marketplace/COOPERATIVE_MARKETPLACE_PUBLICATION.md pour la règle de publication |
| Localization — adresses | docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md | ADDRESS_BOOK_V1.md pour le comportement V1 |
| Catalog | docs/domains/catalog/CATALOG_V1_IMPLEMENTATION_AUDIT.md | spécification fonctionnelle Catalog |
| Categories | docs/domains/categories/CATEGORIES_V1_IMPLEMENTATION_AUDIT.md | spécification hiérarchie/taxonomie |
| Products | docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md | PRODUCT_REFERENCE_VALUES_V1.md et PRODUCT_IMAGES_V1.md pour les règles spécialisées |
| Inventory | docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md | INVENTORY_V1_SPECIFICATION.md, TECHNICAL_DESIGN.md, DECISIONS et TRACKER gardent chacun leur fonction |
| Sales | docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md | SALES_V1_SPECIFICATION.md pour le comportement attendu |
| Orders | docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md | ORDERS_V1_LIFECYCLE_AUDIT.md pour les transitions |
| Delivery | docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md | DELIVERY_V1_SPECIFICATION.md et DELIVERY_CARRIER_WORKSPACE.md |
| Finance | docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md | FINANCE_V1_SPECIFICATION.md |
| Media | docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md | PRODUCT_IMAGES_V1.md et MEDIA_VIDEO_IMPLEMENTATION_STATUS.md |
| Audit | docs/domains/audit/AUDIT_V1_IMPLEMENTATION_AUDIT.md | AUDIT_DOMAIN.md et DB-008-AUDIT_STANDARD.md |
| Notifications | docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md | CUSTOMER_NOTIFICATION_EVENT_AUDIT.md est archivé ; les matrices de routage datées restent historiques |
| Dashboard | docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md | les vues par rôle restent dans leurs domaines |
| Statistics | app/Domains/Statistics/README.md | le domaine est un placeholder sans code métier PHP |

## 3. Documents historiques explicitement archivés

- docs/architecture/DOMAIN_ROADMAP.md → archive ; utiliser DOMAIN_ROADMAP_CURRENT_2026-12-07.md.
- docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md → archive ; utiliser DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md.
- docs/domains/identity/users/ID-001.2.1-USER_STATUS_SPECIFICATION.md → supersédé par ID-I-006-USER_STATUS_SPECIFICATION.md.
- docs/domains/identity/ID-I-001.1-USER_MIGRATION_SPECIFICATION.md et docs/domains/identity/users/ID-001.4-USER_MIGRATION_SPECIFICATION.md → archives de migration users ; référence actuelle ID-I-010.
- docs/domains/notifications/CUSTOMER_NOTIFICATION_EVENT_AUDIT.md → audit client historique du 26 novembre ; Delivery/Finance sont désormais implémentés et le rapport Notifications courant prévaut.
- docs/domains/marketplace/SALES_DEPENDENCY_AUDIT.md → photographie de dépendances historique ; utiliser l'audit Sales propriétaire et la carte inter-domaines actuelle.
- docs/framework/ARCHITECTURE_AUDIT.md → audit initial de Foundation V1 ; son addendum renvoie à l'état actuel des domaines.
- docs/architecture/MEDIA_DOMAIN_BOUNDARY_AUDIT.md → photographie de novembre ; les recommandations non réalisées ne sont pas des refactors livrés.
- docs/audits/NOTIFICATIONS_EVENT_ROUTING_AUDIT_2026-12-03.md et NOTIFICATIONS_ALL_ROLES_AUDIT_2026-12-03.md → snapshots de décembre, addenda et rapport Notifications actuel prévalent.
- docs/audits/MAHLINE_VIEWS_AUDIT_2026-12-05.md et CUSTOMER_USER_VIEWS_AUDIT.md → audits UI datés, corrections courantes reliées par addenda.

## 4. Règles métier à ne pas recopier

- Référence commerciale : entier positif pour kg, g, L, ml, u ; voir ProductReferenceValue.
- Stock, panier, commande, réservation et mouvement : entiers de pièces ; ledger Inventory canonique u.
- Checkout : pré-évaluation de disponibilité, aucune réservation ; Orders réserve à confirmation coopérative.
- Statuts commerciaux : Orders ; soldes/réservations physiques : Inventory ; missions : Delivery ; factures/reçus : Finance.
- Publication publique : coopérative active ET approuvée Root ; Media et storefront doivent appliquer la même règle.
- Profil personnel : super_admin, cooperative_admin, user ; super_admin_root exclu.
- UserStatus : active, pending, inactive, suspended, archived ; blocked n'est pas un statut métier.

Chaque audit de domaine renvoie à ces références plutôt que de reproduire les mêmes règles intégralement.

## 5. Candidats de code redondant — non supprimés

| Élément | Constat | Décision |
|---|---|---|
| Finance IssueInvoiceForConfirmedSuborder | Classe présente, non enregistrée dans FinanceServiceProvider ; EmailIssuedInvoiceToCustomer appelle déjà InvoiceIssuanceService | Candidat ; scan des références et historique requis avant suppression |
| AuditEventPolicy/Controller | Branches super_admin/cooperative_admin inaccessibles car viewAny est Root-only et audit.view n'est attribuée qu'à Root | Candidat de simplification sans changement d'autorisation |
| resources/views/backoffice/dashboard.blade.php | BackOfficeDashboardController rend les vues super-admin/cooperative-admin, pas cette vue | Candidat legacy ; scan des routes/références requis |
| Identity UserManagement — branche cooperative_admin | Le service autorise certaines mises à jour que UserPolicy refuse et l'interface n'expose pas la gestion des comptes cooperative_admin | Décision de rôle nécessaire ; ne pas ouvrir l'accès implicitement |
| Routes backoffice.users.* | Groupe middleware inclut cooperative_admin, mais Policy viewAny/update refuse ce rôle | Réduire le groupe à super_admin dans un nested group après revue routes |
| Root/back-office UserManagementControllers | Contrôleurs et validations proches, périmètres différents | Factoriser FormRequests/DTO communs sans fusionner les contrôleurs |
| Catalog/Category controllers | Validations proches entre surfaces Root et back-office | Candidat de factorisation contextuelle avec tests |
| Finance IssueInvoiceForConfirmedSuborder | Classe présente, non enregistrée dans FinanceServiceProvider ; EmailIssuedInvoiceToCustomer appelle déjà InvoiceIssuanceService | Candidat ; scan des références et historique requis avant suppression |
| AuditEventPolicy/Controller | Branches super_admin/cooperative_admin inaccessibles car viewAny est Root-only | Candidat de simplification sans changement d'autorisation |
| resources/views/backoffice/dashboard.blade.php | BackOfficeDashboardController rend les vues super-admin/cooperative-admin, pas cette vue | Candidat legacy ; scan des routes/références requis |
| Finance dispatch markers | Marker unique inséré avant notification/queue ; un échec externe peut bloquer le retry | Prévoir pending/sent/failed ou reprise contrôlée |
| Notifications | Pas de provider/service central ; dispatchers sont dans Identity et domaines émetteurs | Ne pas créer de deuxième moteur de notification |
| Notifications | Pas de provider/service central ; dispatchers sont dans Identity et domaines émetteurs | Ne pas créer de deuxième moteur de notification |

Aucune classe ou méthode candidate n'a été supprimée dans cette passe faute de scan exhaustif des références entrantes et de tests runtime. En revanche, deux défauts fonctionnels avérés ont été corrigés : l'action Root dupliquée du dashboard a été consolidée ; la création générique delivery_carrier qui produisait un User sans DeliveryCarrier a été retirée et remplacée par le workflow Delivery propriétaire.

## 6. État de validation

L'utilisateur a rapporté php artisan test complet vert le 7 décembre 2026 avant les correctifs Products, Media et Identity ajoutés ensuite. Les tests ciblés des correctifs Products, Identity et Dashboard restent à exécuter ; Pint, migration vierge/rollback MySQL et QA navigateur restent à faire. Les comptes de fichiers Markdown sont des instantanés ; le dernier arbre compté contient 1 677 entrées et 170 fichiers Markdown.
