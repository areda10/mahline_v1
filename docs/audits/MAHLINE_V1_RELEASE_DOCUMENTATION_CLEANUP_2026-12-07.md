# MAHLINE V1 — Audit et nettoyage documentaire pour la release

- Date de démarrage : 7 décembre 2026
- Branche : `feature/Marketplace`
- Dépôt : `areda10/mahline_v1`
- Statut : audit en cours ; aucune certification globale V1 à ce stade
- Règle : aucune suppression de document, règle, classe ou méthode sans vérification des références, dépendances et tests.

## Objectif

Établir une documentation unique, cohérente avec le code réel et les décisions métier, puis réduire les répétitions sans effacer la traçabilité. Distinguer systématiquement : implémenté, testé localement, validé fonctionnellement, non livré et reporté en V2.

## Sources d'autorité

1. Décisions métier validées et ADR acceptés pour les règles et frontières.
2. Code et tests de la branche `feature/Marketplace` pour l'implémentation réelle.
3. `docs/FONCTIONNALITES_V1.md` pour le registre fonctionnel V1.
4. `docs/IMPLEMENTATION_STATUS_2026-12-02.md` pour l'état technique consolidé.
5. Spécifications et trackers de domaine pour les détails, sans les laisser contredire les sources précédentes.
6. Résultats datés communiqués après exécution locale pour la validation ; un test présent dans le dépôt n'est pas une preuve d'exécution.

Les ADR acceptés, standards gelés et décisions métier ne doivent pas être réécrits comme de simples documents redondants. Une évolution de décision doit créer une nouvelle décision ou un addendum traçable.

## Première passe effectuée — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| `README.md` | Correction de la liste des domaines (suppression du doublon Finance), synchronisation du statut de préparation release et lien vers audit Markdown à revalider | Mis à jour |
| `docs/FONCTIONNALITES_V1.md` | Correction des règles de quantité/référence ; Inventory décrit avec registre canonique en pièces ; ajout des validations Inventory rapportées et des contrôles encore ouverts | Mis à jour |
| `docs/IMPLEMENTATION_STATUS_2026-12-02.md` | Ajout de l'état Inventory après migration, précontrôle, idempotence, concurrence et validations utilisateur | Mis à jour |
| `docs/audits/INVENTORY_STOCK_FLOW_AUDIT_2026-12-06.md` | Ajout d'un errata consolidé qui prévaut sur les états intermédiaires périmés | Mis à jour |

## Constats initiaux à traiter

1. Plusieurs audits datés contiennent des statuts historiques « tests à exécuter » ou « migration à faire » qui ne reflètent plus les validations ultérieures. Il faut ajouter un statut consolidé ou corriger les passages concernés, sans falsifier la photographie historique.
2. Les règles de quantité étaient contradictoires. La règle vérifiée dans `ProductReferenceValue::normalize()` est : valeurs de référence strictement entières et positives pour `kg`, `g`, `L`, `ml` et `u`. Les quantités de stock, de panier, de commande, de mouvement et de réservation sont des nombres entiers de pièces. Aucune décimale métier n'est autorisée pour `g` ou `ml`.
3. Le README contenait `Finance` deux fois dans l'arborescence des domaines.
4. L'audit Markdown du 2 décembre inventorie 129 fichiers à cette date. Ce nombre est un instantané historique et doit être recalculé depuis l'arbre Git actuel avant de présenter un nouveau total.
5. Les trackers Inventory ont déjà été signalés comme contenant des addenda répétés ; vérifier l'historique et consolider les journaux sans supprimer les décisions utiles.
6. Les audits de vues, de navigation, de rôles et de responsive restent des audits statiques ; ils ne doivent pas être présentés comme une recette navigateur certifiée.

## Méthode de nettoyage

Pour chaque fichier Markdown :

- relever son chemin, son titre, sa date, sa branche/commit de référence et son propriétaire fonctionnel ;
- le classer : référence active, spécification vivante, standard/ADR gelé, audit daté, historique supersédé, backlog actif ou archive ;
- comparer ses règles et son statut au code, aux tests et aux décisions plus récentes ;
- identifier les paragraphes dupliqués, addenda contradictoires, liens cassés et références de fichiers déplacés ;
- choisir une action : conserver, corriger, fusionner le contenu dans une référence canonique puis archiver, ou supprimer seulement si la preuve d'inutilité est établie ;
- mettre à jour les liens entrants et le registre des documents ;
- exécuter les contrôles de liens et les tests pertinents après les modifications.

Pour le code, le nettoyage des redondances sera un chantier distinct : rechercher les classes/services/méthodes équivalents, les imports inutilisés, les vues/partials dupliqués, les routes et helpers en doublon, puis vérifier les appels et tests avant toute suppression. Aucun refactoring massif ne sera mélangé à une simple mise à jour documentaire.

## Lots de travail

- **Lot 1 — Registres centraux :** README, fonctionnalités V1, état d'implémentation, architecture et roadmap.
- **Lot 2 — Domaines métier :** Identity, Cooperatives, Localization, Products/Catalog, Inventory, Sales, Orders, Delivery, Finance, Media, Notifications, Statistics, Audit.
- **Lot 3 — Architecture et standards :** ADR, frontières de domaines, Foundation, standards DB, tests et qualité. Préserver les ADR acceptés et standards gelés.
- **Lot 4 — Audits et UI :** vues, navigation par rôle, responsive, sécurité, PDF, notifications et parcours.
- **Lot 5 — Index et hygiène :** inventaire Markdown actuel, liens internes, dates, titres, archives, fichiers réellement redondants.
- **Lot 6 — Épuration du code :** déduplication contrôlée par domaine, avec tests avant/après.
- **Lot 7 — Release V1 :** checklist de déploiement, migrations vierges, sécurité, sauvegardes, observabilité, configuration, notes de version et tag candidat.

## État des validations au démarrage

- InventoryStockServiceTest : vert selon l'utilisateur.
- InventoryStockConcurrencyTest : vert selon l'utilisateur.\n- Dashboard (`BackOfficeDashboardControllerTest`) et profil (`UserProfileControllerTest`) : verts selon l'utilisateur.
- Suite `tests/Feature/Domains/Inventory` : verte selon l'utilisateur.
- Suites Orders et Sales : vertes selon l'utilisateur.
- Suite complète `php artisan test` : verte selon l'utilisateur le 7 décembre 2026.
- `vendor/bin/pint --test` : à exécuter (résultat non encore communiqué).
- Migration sur base MySQL vierge et contrôle rollback : à vérifier.
- QA navigateur pour Root, super_admin, cooperative_admin, user, customer et delivery_carrier : à réaliser.

## Critère de fin

Le nettoyage documentaire est terminé lorsque chaque document du dépôt est classé, qu'aucune règle active ne se contredit, que les doublons ont une décision explicite et que les liens pointent vers les références canoniques. La release V1 n'est validée qu'après réussite des tests, migrations, contrôles de sécurité, QA des parcours et checklist de déploiement. Aucun merge vers `main` ni publication de release ne sera fait sans accord explicite de l'utilisateur.


## Deuxième passe documentaire — rôles et Inventory — 7 décembre 2026

| Document | Constat | Action |
|---|---|---|
| `docs/domains/marketplace/INVENTORY_V1_SPECIFICATION.md` | Avertissement historique décrivait encore les quantités en unités commerciales comme entières et le flux de réservation de façon ambiguë | Règle actuelle explicitée : quantités en pièces, valeur de référence par pièce selon l'unité ; document conservé comme cadrage historique |
| `docs/domains/marketplace/INVENTORY_V1_TECHNICAL_DESIGN.md` | Comptabilité des quantités et cycle checkout/confirmation/livraison contenaient des règles périmées | Synchronisation du registre canonique `u` et du cycle sans réservation au checkout |
| `docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_TRACKER.md` | Suite complète encore indiquée comme à exécuter | Statut actualisé après confirmation utilisateur du 7 décembre ; Pint, base vierge/rollback et QA restent ouverts |
| `docs/architecture/ROLE_HIERARCHY_AND_ASSIGNMENTS_AUDIT.md` | Ancienne matrice ne décrivait pas explicitement l'accès self-service super_admin | Addendum daté sur le profil personnel et les tests verts |
| `docs/audits/MAHLINE_ROLE_SCREENS_FUNCTIONAL_AUDIT_2026-12-05.md` | Photographie du 5 décembre précédait le correctif de profil | Addendum daté ; recette navigateur toujours non certifiée |
| `docs/identity/REMAINING_FEATURES_BACKLOG.md` | En-tête et branche historique pouvaient faire croire que le backlog était encore la source active | Addendum de synchronisation sur `feature/Marketplace` et revalidation obligatoire avant reprise |
| `docs/identity/USER_MANAGEMENT_DECISIONS_AND_TRACKING.md` | Décision « tous les utilisateurs » pas explicitement reliée au correctif super_admin récent | Addendum de clarification sans changer la décision métier |

Aucune documentation ni aucun code n'a été supprimé pendant cette passe. Les documents datés restent des instantanés historiques. Les modifications sont publiées uniquement sur `feature/Marketplace`.

## Prochaine étape documentaire

Poursuivre l'inventaire des spécifications de Cooperatives, Products/Catalog, Sales, Orders, Finance, Media, Notifications, Statistics et Audit. Vérifier chaque règle contre les implémentations et tests courants avant de modifier les statuts. Le nettoyage des doublons documentaires et du code reste séparé de cette synchronisation fonctionnelle.


## Troisième passe documentaire — domaines V1 complémentaires — 7 décembre 2026

| Domaine / document | Synchronisation effectuée | Limites conservées |
|---|---|---|
| Registre fonctionnel `docs/FONCTIONNALITES_V1.md` | Date et état des tests mis à jour ; règle de comptage en pièces rappelée | QA navigateur et release technique ouvertes |
| Products — `PRODUCT_REFERENCE_VALUES_V1.md` | Règle actuelle : valeurs de référence strictement entières et positives pour `kg`, `g`, `L`, `ml`, `u` | Les fractions sont rejetées pour toutes les unités ; DECIMAL SQL est historique |
| Products — `PRODUCT_IMAGES_V1.md` | Statut de validation actualisé | QA upload/galerie et stockage VPS ouverts |
| Sales / Orders / Delivery | README et spécifications synchronisés sur le cycle checkout sans réservation, confirmation avec réservation, livraison avec consommation | Recette bout en bout multi-coopérative ouverte |
| Finance | README et spécification précisent le socle factures/PDF/email initial/reçus COD et les absences comptables | Ledger, rapprochements, commissions, reversements, remboursements, fiscalité et suivi SMTP à poursuivre |
| Statistics | README et spécification maintiennent le statut non implémenté | KPI à valider avant développement |
| Media | README actualisé avec les limites de certification | VPS, sécurité fichiers, rétention et QA restent ouverts |
| Localization | Audits et carnet d'adresses complétés par l'état de validation | Relecture native, RTL, emails/PDF et SEO technique restent ouverts |
| Cooperatives / marketplace publication | Audit de publication complété | Recette du cycle d'activation/publication/isolation ouverte |
| Notifications | Audits tous rôles et routage complétés par le statut des tests | Délivrabilité SMTP et QA des liens restent ouvertes |
| Audit | Domaine complété par une note de limite de validation | Contrôle opérationnel de rétention, intégrité et supervision reste ouvert |
| Roadmap / README | Branche active et preuve de suite complète consignées | Pint, DB vierge/rollback et release QA restent ouvertes |

### Documents actualisés pendant cette passe

- `README.md`
- `docs/FONCTIONNALITES_V1.md`
- `docs/roadmap/DOMAIN_DEVELOPMENT_ROADMAP.md`
- `docs/audits/MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md`
- `docs/audits/MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md`
- `docs/audits/NOTIFICATIONS_ALL_ROLES_AUDIT_2026-12-03.md`
- `docs/audits/NOTIFICATIONS_EVENT_ROUTING_AUDIT_2026-12-03.md`
- `docs/audits/LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md`
- `docs/audits/LOCALIZATION_INTERNATIONALIZATION_AUDIT_2026-12-04.md`
- `docs/domains/marketplace/SALES_V1_SPECIFICATION.md`
- `docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md`
- `docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md`
- `docs/domains/marketplace/STATISTICS_V1_SPECIFICATION.md`
- `docs/domains/products/PRODUCT_REFERENCE_VALUES_V1.md`
- `docs/domains/products/PRODUCT_IMAGES_V1.md`
- `docs/domains/localization/ADDRESS_BOOK_V1.md`
- `docs/marketplace/COOPERATIVE_MARKETPLACE_PUBLICATION.md`
- `docs/domains/audit/AUDIT_DOMAIN.md`
- `app/Domains/Delivery/README.md`
- `app/Domains/Orders/README.md`
- `app/Domains/Sales/README.md`
- `app/Domains/Finance/README.md`
- `app/Domains/Media/README.md`
- `app/Domains/Statistics/README.md`

Les addenda mettent à jour les statuts sans supprimer les instantanés historiques. Aucun fichier ni code n'a été supprimé. Les documents restants (architecture, standards, ADR, identité détaillée et audits UI spécialisés) doivent être traités dans une passe séparée avec vérification de leur pertinence actuelle ; les ADR et standards gelés ne seront pas réécrits pour suivre chaque changement d'implémentation.


## Quatrième passe — architecture, frontières et Identity — 7 décembre 2026

### Inventaire documentaire recalculé

L'arbre Git récursif de `feature/Marketplace` retournait 152 fichiers Markdown lors du premier relevé du 7 décembre. Après ajout des rapports d'implémentation et des index courants, le dernier arbre en compte 169. Ces nombres sont des instantanés successifs, pas une preuve que tous les contenus ont été relus. Les lots restants doivent poursuivre la revue fichier par fichier.

### Documents revus et synchronisés

| Document | Constat code/document | Action |
|---|---|---|
| `docs/architecture/DOMAIN_ROADMAP.md` | Table de novembre indiquait encore Inventory/Delivery/Finance/Sales comme simples scaffolds README | Mise à jour de l'en-tête et ajout d'une matrice d'état appuyée sur les services, contrats, migrations et providers présents ; Statistics reste non implémenté |
| `docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md` | L'inventaire de novembre était devenu obsolète après les intégrations Marketplace | Ajout d'une revue des contrats/services/providers présents et des frontières checkout/stock/livraison ; audit exhaustif des imports/FK encore à faire |
| `docs/framework/ARCHITECTURE_AUDIT.md` | Le statut « VALIDÉ » pouvait être lu comme certification du produit complet | Clarification : photographie historique de la Foundation, pas validation globale V1 |
| `docs/audits/ALL_ROLES_VIEWS_UI_AUDIT.md` | Matrice UI contenait des mentions de consultation d'utilisateurs pour cooperative_admin incompatibles avec UserPolicy actuelle | Addendum de correction et séparation entre tests Laravel rapportés verts et recette navigateur ouverte |
| `docs/domains/identity/ID-I-007-ROLE_PERMISSION_STANDARD.md` | Des phrases historiques disaient création Root-only et annuaire coop_admin, contradictoires avec la Policy actuelle | Errata aligné sur `UserPolicy` et ses scopes |

### Règle de lecture

Les décisions et historiques sont conservés ; les errata datés indiquent explicitement quelle règle reflète le code courant. Aucun ADR gelé n'a été modifié. Aucun fichier ni code n'a été supprimé.

### Validations

La suite complète `php artisan test` est rapportée verte par l'utilisateur le 7 décembre 2026. L'audit GitHub n'a pas exécuté PHPUnit dans Laragon. Pint, migration sur base MySQL vierge, rollback et recette navigateur restent ouverts.


### Complément Identity — 7 décembre 2026

| Document | Constat | Action |
|---|---|---|
| `docs/identity/USER_MANAGEMENT_DECISIONS_AND_TRACKING.md` | Décision initiale Root-only et branche historique ne reflétaient plus la matrice courante de UserPolicy | Errata : super_admin crée/invite dans son périmètre avec permissions ; cooperative_admin sans annuaire/création/invitation |
| `docs/domains/identity/users/USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md` | En-tête et middleware limitaient le profil à cooperative_admin/user | Ajout super_admin au périmètre self-service, root exclu, propriété de compte conservée |

Les règles historiques restent lisibles mais sont explicitement supersédées pour l'état courant par les addenda et le code de `UserPolicy`. Les tests complets sont rapportés verts par l'utilisateur ; la recette navigateur demeure ouverte.

## Lot 3 — Architecture, standards et Identity — 7 décembre 2026

### Inventaire documentaire recalculé

L'arbre Git récursif de feature/Marketplace a été relu le 7 décembre 2026 : **170 fichiers Markdown** sont présents au dernier arbre (README inclus). Les totaux 145 et 152 sont conservés comme snapshots historiques. Il s'agit d'un inventaire de fichiers, pas de 152 documents dont le contenu aurait tous été audité.

### Documents examinés dans ce lot

| Document | Constat / action |
|---|---|
| docs/framework/ARCHITECTURE.md | Addendum existant cohérent avec ADR-021 : architecture hybride et dépendances inter-domaines à examiner au cas par cas. |
| docs/framework/ARCHITECTURE_AUDIT.md | Addendum existant requalifie correctement le rapport comme photographie historique de la Foundation ; la suite complète est rapportée verte, mais Pint, migrations vierges, rollback et QA UI restent ouverts. |
| docs/framework/CODING_STANDARD.md | Standard officiel conservé. Les principes restent normatifs ; la conformité fichier par fichier doit être prouvée par les contrôles de qualité, pas présumée. |
| docs/framework/TESTING_STANDARD.md | Standard conservé. Le succès rapporté de la suite complète ne remplace pas les contrôles Pint, DB et navigateur. |
| docs/architecture/DOMAIN_ROADMAP.md | Addendum ajouté pour corriger les statuts obsolètes d'Orders, Sales, Inventory, Delivery, Finance, Statistics et Notifications à partir de l'état du code et des validations communiquées. |
| docs/domains/identity/users/USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md | Addendum ajouté : le self-service concerne désormais aussi super_admin, uniquement sur son propre profil ; super_admin_root reste exclu. |
| docs/domains/identity/ID-I-007-ROLE_PERMISSION_STANDARD.md | Addendum ajouté pour distinguer les permissions de gestion des comptes de l'ability de modifier son propre profil. |
| docs/architecture/decisions/README.md et ADR-021 | Décisions acceptées conservées ; aucune réécriture du contenu décisionnel. Les sources ADR-001 à ADR-008 restent à retrouver, sans reconstruction spéculative. |
| docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md | Audit statique daté à revalider sur le HEAD courant avant de considérer son inventaire de dépendances exhaustif. |
| docs/architecture/MAHLINE_V1_REPOSITORY_AUDIT.md | Photographie du 17 novembre 2026 ; les domaines Marketplace ajoutés depuis rendent ses inventaires et blocages historiques non applicables à l'état courant. |

### État du lot

- Les documents gelés et ADR restent préservés.
- Les statuts de livraison ont été corrigés par addenda datés, sans effacer les constats historiques.
- Les standards de codage et de tests n'ont pas été déclarés conformes globalement : les contrôles locaux complémentaires restent ouverts.
- Le nettoyage des doublons documentaires n'est pas encore autorisé ; il nécessite l'analyse des liens entrants, des références croisées et de l'historique Git.

### Complément du lot 3 — audits UI et dépendances

| Document | Action |
|---|---|
| docs/audits/MAHLINE_VIEWS_AUDIT_2026-12-05.md | Addendum : correction de la règle de valeur de référence ; distinction entre suite automatisée verte rapportée et recette navigateur encore ouverte. |
| docs/audits/ALL_ROLES_VIEWS_UI_AUDIT.md | Addendum : règle actuelle de self-service du profil pour super_admin, cooperative_admin et user, compte courant uniquement. |
| docs/architecture/DOMAIN_DEPENDENCY_AUDIT.md | Addendum : le rapport du 19 novembre est explicitement historique ; une cartographie statique complète du HEAD courant reste nécessaire. |
| docs/audits/MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md | Inventaire du 2 décembre conservé comme snapshot historique ; l'arbre courant du 7 décembre compte 170 fichiers Markdown. |

Les modifications restent documentaires. Aucun fichier de code, aucune migration et aucun test n'ont été modifiés ou exécutés par ce lot.

### Rectification importante — valeurs de référence — 7 décembre 2026

Une formulation erronée publiée lors de la passe précédente autorisait des valeurs décimales pour g et ml. Elle est annulée. Le code actuel app/Domains/Products/Services/ProductReferenceValue.php exige un entier strictement positif pour les cinq unités (kg, g, L, ml, u). Les documents Products, Inventory et les audits doivent tous refléter cette règle. Le type SQL DECIMAL est un choix de persistance historique et n'autorise aucune fraction métier.

### Rectification de la règle Products — valeurs de référence

Toutes les valeurs de référence sont des entiers strictement positifs pour kg, g, L, ml et u. Les mentions précédentes autorisant les décimales pour g et ml sont annulées. Le code ProductReferenceValue::normalize() rejette les décimales. Le type SQL DECIMAL est conservé pour compatibilité et ne change pas la validation métier.


### Lot 4 — rectification Identity et valeurs de référence — 7 décembre 2026

- Correction de la règle Products : toutes les valeurs de référence sont des entiers strictement positifs pour kg, g, L, ml et u. Les précédents addenda qui autorisaient des décimales pour g/ml ont été annulés après vérification du service ProductReferenceValue::normalize().
- Documents alignés : PRODUCT_REFERENCE_VALUES_V1.md, INVENTORY_V1_SPECIFICATION.md, INVENTORY_V1_DECISIONS_2026-11-21.md, PRODUCT_STOCK_PIECE_UNIT_AUDIT_2026-12-06.md, INVENTORY_V1_IMPLEMENTATION_TRACKER.md, INVENTORY_V1_TECHNICAL_DESIGN.md, app/Domains/Inventory/README.md, FONCTIONNALITES_V1.md et IMPLEMENTATION_STATUS_2026-12-02.md.
- ID-I-006-USER_STATUS_SPECIFICATION.md : addendum ajouté pour signaler que l'Enum UserStatus courant ne contient pas blocked, inclut pending et archived, et que plusieurs sessions Web actives sont autorisées.
- La revue des standards Identity se poursuit ; les documents gelés ne sont pas réécrits, mais reçoivent des addenda lorsqu'un écart avec le code est confirmé.


### Lot 3 — mise à jour des standards et frontières — 7 décembre 2026

| Document | Vérification sur le code | Action |
|---|---|---|
| `docs/framework/ARCHITECTURE.md` | Comparaison de l'arbre `app/` et de `bootstrap/providers.php` | Inventaire des domaines et providers corrigé ; distinction entre dossier présent et provider enregistré. |
| `docs/framework/TESTING_STANDARD.md` | Comparaison de l'arbre `tests/` ; 133 fichiers sous `tests/Feature/Domains` dans l'arbre observé | Organisation réelle décrite ; stratégie Windows/PCNTL et base MySQL jetable explicitée. |
| `docs/framework/CODING_STANDARD.md` | Comparaison des couches et structures présentes ; architecture hybride | Diagrammes Request/DTO/Action/Service/Repository requalifiés comme principes, non comme pipeline obligatoire ; héritage Foundation contextualisé. |
| `docs/framework/DOMAIN_BOUNDARIES.md` | Comparaison des domaines présents et des providers réellement déclarés | Addendum sur les domaines actuels, les anciennes tables prospectives et l'audit des flux inter-domaines. |

La passe a aussi révélé et corrigé dans ce registre une ancienne phrase qui autorisait à tort des valeurs de référence décimales pour `g` et `ml`, ainsi qu'un caractère `\\n` littéral dans l'état des tests. La règle actuelle est entière pour les cinq unités.

### État du lot 3

Les documents de principes sont maintenant alignés sur l'architecture hybride observée, mais la cartographie complète des dépendances n'est pas terminée. La prochaine passe doit auditer chaque domaine à partir de ses modèles, migrations, routes, policies, services, événements, vues et tests, puis synchroniser ses spécifications et backlinks. Aucun code métier n'a été supprimé dans ce lot.


### Lot 2 — Identity : vérification du code, des liaisons et des doublons — 7 décembre 2026

| Élément | Code vérifié | Constat / action |
|---|---|---|
| UserStatus | app/Domains/Identity/Enums/UserStatus.php | Valeurs confirmées : active, pending, inactive, suspended, archived ; blocked absent. |
| Modèle User | app/Domains/Identity/Users/Models/User.php | Le modèle hérite de BaseModel et combine les traits Laravel d'authentification, autorisation, Sanctum, notifications et SoftDeletes ; les spécifications qui indiquent BaseAuthenticatable sont historiques. |
| Sessions | AuthenticationSession, SessionService, SessionServiceTest | Plusieurs sessions Web actives par compte ; nouvelle connexion ne révoque pas les précédentes ; logout courant et révocation globale sont distincts. |
| Autorisation | UserPolicy, Role, Permission, HasAuthorization | La Policy borne l'annuaire et les transitions par rôle/périmètre/permission ; le self-service est distinct des permissions de gestion de comptes. |
| Profil personnel | UserProfileController, UserProfileService, UserProfileControllerTest | Écart corrigé : le service refusait super_admin malgré l'autorisation de la Policy. Le service et le test ont été étendus pour ce rôle ; test local à relancer. |
| Architecture Identity | IdentityServiceProvider, bootstrap/providers.php | Provider Identity enregistre contrats/gateways, listeners et observer ; Identity dépend explicitement de contrats Cooperatives, Localization, Audit et Shared. Cartographie détaillée à poursuivre sur chaque flux. |
| Spécifications User Status | ID-I-006 et users/ID-001.2.1 | Redondance identifiée : ID-I-006 est la référence active ; ID-001.2.1 est marqué historique/supersédé, conservé pour traçabilité. |
| Profil et notifications | USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md | Plusieurs addenda répétitifs consolidés en un état courant unique ; la confidentialité des notifications et la séparation Media/Localization sont conservées. |

### Liens inter-domaines Identity à auditer en détail

- Identity → Cooperatives : CooperativeIdentityReference, SuperAdminCooperativeAssignmentReader, CooperativeMemberAccessRevoker, événements de création de coopérative.
- Identity → Localization : UserAddressOwnerGateway / IdentityUserAddressOwnerGateway pour l'adresse personnelle.
- Identity → Audit : AuditWriter pour tracer les changements de profil, sessions, tokens et cycle de vie.
- Identity → Media : propriétaire des médias privés de profil, catégorie profile_image et politiques de lecture.
- Identity → Inventory/Notifications : dispatchers de notifications de sécurité/stock enregistrés par Identity ; vérifier séparément le propriétaire des événements et le routage effectif.
- Identity → Shared : contrats d'acteur, contexte, autorisation et affectations ; vérifier que les contrats restent neutres vis-à-vis des domaines.

Les relations Eloquent et clés étrangères Identity/Localization/Cooperatives/Media doivent être examinées avec leurs migrations et leurs policies avant toute suppression ou déplacement. Aucune classe ni table Identity n'a été supprimée dans cette passe.

### Statut du lot Identity

La première passe de concordance et le correctif du self-service sont publiés. L'audit exhaustif des 123 fichiers PHP Identity, des migrations, routes, listeners, Form Requests, notifications et références entrantes n'est pas terminé. Les tests du correctif doivent être exécutés par l'utilisateur dans Laragon. Domaine suivant : Cooperatives. Première cartographie publiée ; revue exhaustive des contrôleurs, vues, routes, liaisons et cas limites à poursuivre.


### Lot 2 — Cooperatives : première cartographie code et liaisons — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/cooperatives/COOPERATIVES_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport créé à partir des modèles, Enum, Policy, services, providers, contrats, événements, migrations et tests présents | Référence d'implémentation initiale ; revue UI et liaisons aval à poursuivre |
| docs/marketplace/COOPERATIVE_MARKETPLACE_PUBLICATION.md | Addendum reliant le workflow de publication au cycle de vie Cooperative | Clarification : active et publication Root sont deux conditions distinctes ; désactivation/suppression révoque la publication |
| docs/architecture/DOMAIN_ROADMAP.md | Ligne Cooperative ajoutée | Socle CRUD, statuts, affectations, adresses et publication présent ; validations de parcours et paramètres à vérifier |

Constats structurants : les migrations Cooperative sont dans database/migrations (et non dans app/Domains/Cooperatives), CooperativeSettings possède modèle/table/factory, les adresses appartiennent à Localization, les affectations super_admin appartiennent à Identity, les médias appartiennent à Media, et la publication marketplace est Root-only. Aucune migration ni donnée n'a été supprimée.

Le dossier Cooperative contient 18 fichiers PHP de domaine et 36 fichiers de tests dont le nom/chemin mentionne Cooperative dans l'arbre courant. La revue complète de chaque route/vue/test et des flux Products/Sales/Orders/Delivery reste nécessaire avant de clôturer le domaine.


### Lot 2 — Localization : audit des adresses et des liaisons — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur les modèles, policy, services, contrats, provider, migrations et tests | Référence technique initiale créée ; vérification exhaustive des consommateurs à poursuivre |
| docs/domains/localization/ADDRESS_BOOK_V1.md | Addendum sur les triggers MySQL, migration irréversible et périmètre réel des modèles | Correction de l'ancien CHECK présenté comme actif ; clarification que le carnet V1 est Maroc |
| docs/audits/LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md | Addendum de synchronisation | Photographie datée conservée, statuts historiques requalifiés |
| docs/audits/LOCALIZATION_INTERNATIONALIZATION_AUDIT_2026-12-04.md | Addendum de portée | Audit i18n historique relié aux références courantes |
| docs/localization/LOCALIZATION_IMPLEMENTATION_ROADMAP.md | Addendum de périmètre des modèles et contrôles MySQL | Séparation du domaine d'adresses et de l'internationalisation distribuée |

L'arbre audité contient 16 fichiers PHP sous app/Domains/Localization et 19 fichiers de tests portant sur Localization/Address. Les migrations restent sous database/migrations. La migration d'intégrité des adresses est volontairement irréversible sur MySQL ; elle doit être exclue des attentes de rollback standard.

### Statut Localization

Le socle adresse/pays et les contrats checkout sont cartographiés. L'audit i18n de tous les layouts, routes, dictionnaires, e-mails, notifications et contenus métier reste un chantier distinct. Les liens inter-domaines Identity/Cooperatives/Sales doivent être vérifiés fichier par fichier avant clôture.


### Lot 2 — Catalog et Categories : cartographies d'implémentation — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/catalog/CATALOG_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport à partir des modèles, Policy, service/repository, contrôleurs, PDF, migrations et tests | Catalogue de produits par coopérative documenté ; Catalog ne possède pas Product |
| docs/domains/categories/CATEGORIES_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport à partir du modèle, Policy, service/repository, contrôleurs, migrations et tests | Catégories globales/locales, hiérarchie, traductions et effets sur les produits documentés |

Constats : Catalog et Categories sont deux domaines applicatifs séparés. Catalog référence Products par catalog_product ; Categories référence Products par category_product. Les catégories globales sont gérées par Root ; les catégories locales sont bornées à la coopérative. La suppression d'une branche de catégories détache ses produits et désactive ceux qui n'ont plus de catégorie active. La migration de traductions cible products, categories et cooperatives, pas catalogs ; les modèles de Catalog n'exposent pas le mécanisme de contenu traduit.

Les arbres contiennent 8 fichiers PHP Catalog et 6 fichiers PHP Categories. Les contrôleurs Root sont hébergés dans Identity/SuperAdminRoot, pas dans les domaines Catalog/Categories. Les vues et tests Feature doivent encore être parcourus intégralement avant clôture des deux domaines.


### Lot 2 — Products : audit du domaine et correction du verrouillage d'unité — 7 décembre 2026

| Élément | Constat | Action |
|---|---|---|
| Products domain | 16 fichiers PHP, modèles Product/ProductVariant/ProductUnit, services, repositories, Policy, DTO/contract checkout | Rapport docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md créé |
| Référence | ProductReferenceValue impose un entier positif pour kg/g/l/ml/u ; stockage DECIMAL(12,3) et cast decimal:3 historiques | Règle entière explicitée, aucune décimale métier |
| Stock / unité | Le guard vérifiait la modification de référence mais pouvait laisser changer l'unité si la valeur restait identique | ProductService et ProductVariantService corrigés pour bloquer toute modification de unit_id après stock initialisé |
| Tests | ProductServiceTest et ProductVariantServiceTest | Deux tests ajoutés pour changement d'unité à référence inchangée ; exécution locale en attente |

Le stock reste une quantité physique entière de pièces ; les unités commerciales décrivent le contenu par pièce. Aucune conversion de stock, réservation ou mouvement n'est effectuée lors de l'édition de l'unité. La conversion d'un produit simple en produit à variantes reste un flux Inventory dédié.

Aucun produit, variante, stock ou migration n'a été supprimé.


### Lot 2 — Media : audit sécurité, cycle de vie et visibilité publique — 7 décembre 2026

| Élément | Constat | Action |
|---|---|---|
| Media domain | 25 fichiers PHP, 19 fichiers de tests, tables media/media_orphan_candidates/media_incidents | Rapport docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md créé |
| Catégories | produit, coopérative, profil, documents, incidents ; public/private logique | Matrice d'ownership, formats, tailles, policy et stockage documentée |
| Images publiques | Contrôleur Media exigeait un catalogue actif, contrairement au storefront ; approbation marketplace non vérifiée pour certains médias coopératifs | MediaController aligné sur le storefront : produit/coop active + approbation Root ; catalogue non requis |
| Tests | MediaControllerTest | Tests actualisés : sans catalogue, catalogue inactif/supprimé, coopérative non approuvée ; exécution locale en attente |
| Vidéo | Validateur FFprobe isolé, sans catégorie ni upload Media | Statut documentaire clarifié : non intégré au flux Media V1 |

Le correctif évite qu'un produit public sans catalogue actif soit privé de son image et empêche l'accès anonyme aux images d'une coopérative active mais non approuvée. Aucun fichier média ni donnée n'a été supprimé.


### Lot 2 — Inventory : cartographie du domaine et de ses liaisons — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 78 fichiers PHP, 8 migrations, providers, contrats, modèles et tests | Cartographie des stocks, réservations, quarantaines, comptages, alertes, rapports sécurité, outbox et liaisons publiée |
| app/Domains/Inventory/README.md | Lien vers le rapport consolidé | Le README conserve les règles principales ; la cartographie technique est centralisée |
| INVENTORY_V1_SPECIFICATION.md | Lien vers le rapport | Séparation entre spécification fonctionnelle et inventaire code |
| INVENTORY_V1_TECHNICAL_DESIGN.md | Lien vers le rapport | Séparation entre design technique et cartographie réelle |
| INVENTORY_V1_IMPLEMENTATION_TRACKER.md | Lot d'audit ajouté | Contrôles MySQL, concurrence, UI et intégration Delivery restent ouverts |

Aucune table, ligne de stock, réservation ou mouvement n'a été supprimé. La prochaine passe doit vérifier le flux Delivery réel et le cycle complet Orders/Sales/Inventory, puis auditer les domaines Orders, Sales et Delivery de façon croisée.


### Lot 2 — Orders et Sales : audit du cycle commercial — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/marketplace/ORDERS_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 54 fichiers PHP, modèles, enums, services, événements, contrats, migrations et 5 tests Feature | Commande/sous-commandes, statuts agrégés, confirmation, escalade, holds et dépendances Finance/Delivery/Inventory cartographiés |
| docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 15 fichiers PHP, 5 migrations, panier, checkout, contrats et 5 tests Feature | Paniers invités/clients/directs, version optimiste, empreintes commerciales, idempotence et checkout cartographiés |
| docs/domains/marketplace/ORDERS_V1_LIFECYCLE_AUDIT.md | Addendum de concordance | Limites de l'annulation client et absence de workflow complet OrderChangeProposal/retours précisées |
| docs/domains/marketplace/SALES_V1_SPECIFICATION.md | Addendum quantités et responsabilités | Quantités entières et séparation Sales/Orders/Inventory précisées |

Constats : Sales ne réserve pas le stock au checkout ; Orders réserve à confirmation coopérative. Orders garde les statuts commerciaux ; Inventory garde les soldes et réservations. L'annulation client V1 est limitée à awaiting_cooperative ; les propositions de remplacement et retours ne sont pas livrés comme parcours complet. Les QA navigateur, délais planifiés, concurrence MySQL et flux Delivery/Finance restent à confirmer.


### Lot 2 — Delivery : audit des missions, affectation et COD — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 17 fichiers PHP, 1 migration, provider, événements, modèles, services, contrôleurs, vues et 3 tests Feature | Affectation globale, réconciliation, workflow mission, COD et liaisons Orders/Inventory/Finance documentés |
| app/Domains/Delivery/README.md | Lien vers le rapport consolidé | Le README reste le point d'entrée du domaine |
| docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md | Addendum sur affectation automatique et COD exact | La règle V1 du transporteur global est explicite |
| docs/audits/DELIVERY_CARRIER_WORKSPACE.md | Addendum de concordance | Le workspace est relié au code et aux limites V1 |

Le transporteur reçoit toutes les missions éligibles ; aucune sélection manuelle n'existe en V1. Le workflow de livraison est awaiting_pickup → picking → delivered, avec annulation avant prise en charge. Le COD doit être exact ; la collecte alimente Finance après commit. Les cas de mission déjà prise en charge puis annulation, supervision de réconciliation et QA navigateur restent ouverts.


### Lot 2 — Finance : audit factures, COD et liaisons — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/marketplace/FINANCE_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 22 fichiers PHP, 4 migrations, modèles, services, listeners, provider, contrôleur, vues et 2 tests Feature | Facturation par sous-commande, séquences annuelles, snapshots, PDF, dispatches et reçus COD documentés |
| app/Domains/Finance/README.md | Lien vers rapport | README conservé comme point d'entrée |
| docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md | Addendum de périmètre | Limites comptabilité/paiement V1 explicitées |
| docs/audits/MAHLINE_UI_DOMAIN_FINANCE_AUDIT_2026-12-02.md | Addendum de synchronisation | Audit UI historique relié à l'état de code courant |

Constats : une facture est émise par sous-commande confirmée ; le numéro est séquencé par coopérative/année. Le COD produit un reçu partiel par sous-commande livrée puis un reçu final quand toutes les sous-commandes attendues ont été livrées ou annulées, s'il existe des allocations. Les dispatches email/notification sont uniques, mais une panne après insertion du dispatch peut empêcher une reprise automatique ; le traitement de reprise doit être décidé. La classe IssueInvoiceForConfirmedSuborder n'est pas enregistrée dans le provider alors que EmailIssuedInvoiceToCustomer appelle déjà InvoiceIssuanceService ; elle reste candidate à la suppression après scan complet des références. Aucun document financier n'a été supprimé.


### Lot 2 — Audit : chaîne d'intégrité et contrats transversaux — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/audit/AUDIT_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur 11 fichiers PHP, migration, repository, service, Policy, API et 2 tests | Chaîne SHA-256, immutabilité, redaction, corrélation et liaisons documentées |
| docs/domains/audit/AUDIT_DOMAIN.md | Lien vers la cartographie technique | La règle Root-only et les responsabilités fonctionnelles sont conservées |
| docs/framework/database/DB-008-AUDIT_STANDARD.md | Addendum sur contrat et intégrité | Le standard renvoie à l'implémentation courante |

Écart de code à nettoyer : les branches super_admin/cooperative_admin de AuditEventPolicy::view() et les scopes non-Root du contrôleur sont inaccessibles puisque viewAny() n'autorise que super_admin_root, conformément à la spécification. Ne pas ouvrir l'accès sans décision ; supprimer le code mort après contrôle des routes/tests. Les triggers MySQL et la chaîne doivent être validés sur MySQL réel.


### Lot 2 — Notifications : audit du centre et du routage — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/notifications/NOTIFICATIONS_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur le contrôleur, IdentityServiceProvider, dispatchers, notifications, vues et 2 tests Feature | Centre des six rôles, isolation par compte, redirections et routage distribué documentés |
| docs/domains/notifications/CUSTOMER_NOTIFICATION_EVENT_AUDIT.md | Addendum | Ancienne conclusion « Delivery non implémenté » explicitement déclarée obsolète |
| docs/audits/NOTIFICATIONS_EVENT_ROUTING_AUDIT_2026-12-03.md | Addendum | Événements Delivery/Finance/Inventory et ownership des dispatchers synchronisés |
| docs/audits/NOTIFICATIONS_ALL_ROLES_AUDIT_2026-12-03.md | Lien vers cartographie courante | Matrice six rôles conservée sans dupliquer le routage métier |

Le domaine Notifications ne contient qu'un contrôleur de centre ; les classes d'émission sont dans les domaines propriétaires et Identity. Aucun système de préférences, SMS, push ou purge de notifications n'est constaté. Aucune notification n'a été supprimée.


### Lot 2 — Dashboard et Statistics : statut du code — 7 décembre 2026

| Document | Action | Résultat |
|---|---|---|
| docs/domains/dashboard/DASHBOARD_V1_IMPLEMENTATION_AUDIT.md | Nouveau rapport basé sur contrôleurs, vues, rôles et tests | Tableaux Root, super_admin, cooperative_admin, user et customer cartographiés ; workspace carrier relié à Delivery |
| app/Domains/Statistics/README.md | Addendum de concordance | Domaine Statistics sans PHP métier ; KPI futurs non livrés |
| docs/audits/MAHLINE_SAAS_FUNCTIONAL_AUDIT_AND_ROADMAP_2026-12-07.md | Synchronisation du statut | Les compteurs des dashboards ne sont pas assimilés à un moteur analytique |

Écart : la vue resources/views/backoffice/dashboard.blade.php existe mais BackOfficeDashboardController ne la rend pas ; candidate legacy à conserver jusqu'au scan des références. Le dashboard Root présente deux actions d'en-tête vers la même route filtrée super_admin ; redondance UI à examiner. Aucun code de dashboard ni donnée n'a été supprimé.


### Lot 2 — Identity : sécurité d'activation et cartographie — 7 décembre 2026

| Élément | Constat | Action |
|---|---|---|
| Mot de passe Root temporaire | Un identifiant partagé était codé en dur dans PasswordPolicy et réutilisé par l'activation Root | Constante supprimée ; secret aléatoire par compte, hash seul en base, lien reset individuel envoyé par email |
| Activation Root | L'ancien flux activait et vérifiait le compte sans lien de définition de mot de passe | Le contrôleur envoie maintenant un PasswordResetLinkNotification ; échec email affiché avec action de renvoi |
| Password reset | Le reset ne remettait pas explicitement must_change_password à false | Correctif + test de service ajouté |
| Couverture Identity | 123 fichiers PHP et 75 fichiers de tests dans l'arbre | Rapport docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md créé ; revue ligne par ligne des routes/vues/migrations restantes à poursuivre |

Correctifs publiés sur feature/Marketplace : PasswordPolicy, UserManagementService, PasswordResetService, UserManagementController et tests Root/PasswordReset. Les tests doivent être exécutés localement après pull ; aucun résultat de test n'est revendiqué pour ces nouveaux cas.


### Synchronisation de l'inventaire documentaire — 7 décembre 2026

Le décompte de 152 fichiers Markdown inscrit dans les lots précédents correspondait à un snapshot avant les nouveaux rapports d'implémentation par domaine. Le nouvel arbre Git récursif contient 1 677 entrées et 170 fichiers Markdown. La feuille de route courante est désormais docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md ; la cartographie de dépendances courante est docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md. Les anciens fichiers volumineux sont conservés comme archives et ne doivent plus recevoir de nouveaux addenda d'état.


### Lot 5 — Foundation / base de données — 7 décembre 2026

| Fichier | Alignement avec le code |
|---|---|
| docs/framework/ARCHITECTURE.md | Structure Core/Shared/Domains et organisation hybride des migrations ; liens vers la cartographie actuelle |
| docs/framework/ARCHITECTURE_AUDIT.md | « Validé » recadré comme statut historique Foundation, pas validation globale actuelle |
| docs/framework/CODING_STANDARD.md | BaseModel guarded=[] et BaseRequest authorize()=true documentés comme risques nécessitant validation/autorisation concrètes |
| docs/framework/TESTING_STANDARD.md | Suites PHPUnit et configuration MySQL mahline_test, variables non forcées et contrôles séparés explicités |
| docs/framework/DOMAIN_BOUNDARIES.md | Dépendances réelles et organisation hybride, limites des contrats documentées |
| docs/framework/FOUNDATION_V1-0.md | Inventaire réel de Foundation, classes squelettes et règles de sécurité ajoutés |
| DB-001 / DB-002 / DB-012 | Localisation réelle des migrations et enregistrement des macros corrigés |

### Lot 6 — Cooperatives — 7 décembre 2026

- Audit de 18 fichiers PHP, 13 tests dédiés, six migrations, deux contrôleurs distincts, services, policy, provider et contrat Identity.
- Rapport Cooperatives corrigé : test count, event CooperativeCreatedV1 synchrone dans la transaction, Settings CRUD absent, révocation des sessions/tokens sans changement de UserStatus, restoration Root sans réactivation des accès ni republication.
- Cartographie inter-domaines et feuille de route synchronisées.
- Aucun code métier supprimé dans ces lots ; aucun historique de migration supprimé.


### Lot 7 — Localization — 7 décembre 2026

- Audit de 16 fichiers PHP, 10 fichiers de tests dédiés, 4 contrats, 3 DTO, 2 modèles, policy, services, provider, 4 migrations et CountrySeeder.
- Rapport LOCALIZATION_V1_IMPLEMENTATION_AUDIT synchronisé : quotas customer/internal/cooperative, propriétaire exclusif, triggers MySQL, colonnes générées/index uniques, batch de suppression/restauration, règles de Policy, snapshot checkout, pays MA uniquement.
- Correction du nom d'un test dont le nom disait « can » alors que l'assertion attendait false ; aucune règle d'accès modifiée.
- Migration MySQL corrective du 17 novembre documentée comme irréversible ; tests d'intégrité MySQL et QA navigateur restent ouverts.
- Aucun modèle, table, migration ou comportement métier supprimé.


### Lot 8 — Categories — 7 décembre 2026

- Audit de 6 fichiers PHP, 10 tests dédiés, deux migrations, trois contrôleurs de surface (back-office local, Root global, Root local), Policy, Repository, Service et provider.
- Défaut corrigé : les opérations Root sur catégories locales n'envoyaient pas l'acteur à CategoryService ; created_by/updated_by/deleted_by et AuditEvent étaient donc absents. Le contrôleur transmet maintenant l'acteur sur create/update/delete et un test Feature couvre les trois événements.
- Suppression d'un bloc commenté obsolète dans validateParent sans changement de comportement.
- Points ouverts : validations translations AR/EN Root, autorisation centralisée dans CategoryService (actuellement portée par contrôleurs/Gates), collisions concurrentes de slug et validation MySQL.
- Tests du correctif non exécutés localement ; aucun résultat vert revendiqué.


### Lot 9 — Catalog — 7 décembre 2026

- Audit de 8 fichiers PHP, 10 fichiers de tests dédiés, deux migrations de base, une migration translations transversale, deux contrôleurs de domaine et deux contrôleurs Root.
- Précision documentaire : soft delete Catalog conserve catalog_product ; seule une suppression physique cascade supprime les pivots. Aucun restore/forceDelete service/route n'est présent malgré les capacités de Policy.
- PDF : Root/super_admin autorisés uniquement, images distantes désactivées, WebP converti si GD disponible.
- Catalog ne possède pas de translations en base/modèle ; migration translations ne vise que products/categories/cooperatives.
- Aucun code métier supprimé ou modifié dans ce lot ; validations MySQL et PDF restent ouvertes.


### Lot 2 — Carte de déduplication et références canoniques — 7 décembre 2026

Le document docs/audits/MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md centralise les références canoniques par domaine, distingue spécification/implémentation/tracker, marque les archives/supersedes et liste les candidats de code redondant non supprimés faute de scan exhaustif. Les documents historiques sont conservés ; les nouvelles corrections doivent être faites dans la référence propriétaire et liées depuis les audits datés.


### Lot 2 — déduplication, standards Foundation et scan documentaire — 7 décembre 2026

| Sujet | Constat | Action |
|---|---|---|
| Références documentaires | Plusieurs feuilles de route et audits transversaux recopiaient des statuts de domaines | DOMAIN_ROADMAP.md et DOMAIN_DEPENDENCY_AUDIT.md marqués archives ; nouvelles références courantes publiées |
| Statuts Identity | Ancienne spécification utilisateur redondante avec ID-I-006 | ID-001.2.1 marquée supersédée |
| Documentation canonique | Spécifications, audits de code et trackers mélangeaient parfois leurs rôles | Carte docs/audits/MAHLINE_DOCUMENTATION_DEDUPLICATION_MAP_2026-12-07.md créée |
| Règles unités | Deux audits UI contenaient encore l'ancienne règle de trois décimales pour g/ml | Rectification à l'entier strict pour les cinq unités ; calcul InventoryStockQueryService confirmé sans division par reference_value |
| Mot de passe Root | L'ancien workflow et une note de décision mentionnaient un secret temporaire partagé | Code remplacé par un secret aléatoire individuel et un lien reset à usage unique ; documents corrigés |
| Standards Foundation | Nommage des contrats, migrations irréversibles et migrations globales/domaines non conformes aux formulations historiques | Addenda dans NAMING_CONVENTIONS, DB-012 et références architecture existantes |
| Inventaire documentaire | Arbre courant après consolidation | 1 671 entrées et 170 fichiers Markdown |

Le scan ciblé des 170 fichiers Markdown a permis de corriger les contradictions connues sur les valeurs de référence, les sessions multiples, le workflow Delivery, le mot de passe Root et les snapshots de comptage. Il ne constitue pas une preuve que chaque paragraphe de chaque document a été relu ligne par ligne ; les rapports propriétaires et la carte de déduplication définissent maintenant le chemin de lecture.

Les candidats de code redondant (listener Finance non enregistré, branches non-Root Audit inaccessibles, vue Dashboard legacy et action Root potentiellement dupliquée) ne sont pas supprimés sans scan exhaustif des références entrantes. Aucune ligne de base de données métier n'a été supprimée ou modifiée ; cette passe a porté sur le code et la documentation du dépôt GitHub.


### Lot 10 — calcul et affichage du stock en pièces — 7 décembre 2026

- Ajout de InventoryStock::availablePieces() avec contrôle strict des quantités entières et zéro disponibilité pendant un comptage actif.
- InventoryStockQueryService utilise le calcul commun et retourne des chaînes entières ; le seuil est interprété en pièces.
- Les deux ProductController (back-office et Root) utilisent le même calcul et affichent les pièces sans millièmes ni décimales.
- Suppression du code de conversion milli/formatage 3 décimales dans ces trois lectures ; aucune conversion de stock n'est effectuée.
- Ajout de InventoryStockAvailabilityTest (3 tests) ; exécution locale à effectuer.
- Inventory compte maintenant 15 fichiers de tests dédiés.


### Lot 10 — extension de tests UI — 7 décembre 2026

Deux tests Feature ont été ajoutés aux contrôleurs Product : le tableau de produits cooperative_admin et celui de super_admin_root doivent afficher 193 pièces entières dans le scénario de calcul avec réservations/quarantaine. Ils complètent le test de modèle InventoryStockAvailabilityTest. Les trois fichiers de tests modifiés/ajoutés restent à exécuter localement.


### Lot 10 — addendum de périmètre fixed-point

La revue des 78 fichiers PHP Inventory identifie encore des helpers milli dans les services de stock, comptage, quarantaine, réservation, disponibilité checkout/commande et seuils. Les entrées vérifient les multiples de 1000 : ce n'est pas une prise en charge des fractions, mais une représentation fixed-point héritée. Les lectures de disponibilité, alertes et PDF sont maintenant centralisées en int par InventoryStock::availablePieces(). Le refactoring des opérations d'écriture reste à faire séparément, avec tests idempotence/concurrence et comparaison des snapshots avant/après.


### Lot 11 — Media — 7 décembre 2026

- Audit de 25 fichiers PHP, 12 tests dédiés, trois migrations, provider, policy, observer, contrôleurs, services de validation/stockage/purge, middleware sécurité et notifications.
- Visibilité publique confirmée : product/cooperative active + publication Root ; catalogue actif non requis. Médias privés en private,no-store.
- Purge 90 jours, nettoyage orphelins après minimum 24 h et vérification Audit sont planifiés dans routes/console.php ; scheduler VPS non confirmé.
- GD/WebP obligatoire pour images ; vidéo MP4/MOV/WebM est seulement un validateur isolé, pas un workflow d'upload/streaming.
- Aucun correctif code supplémentaire requis dans ce lot ; tests Media modifiés après visibilité doivent être exécutés localement.


### Lot 12 — Sales — 7 décembre 2026

- Audit de 15 fichiers PHP, 5 fichiers de tests dédiés, cinq migrations, modèles, services, contrôleurs, contrat et provider.
- Défaut IDOR/mutation avant autorisation corrigé : preview/confirm direct actualisaient le panier avant de vérifier direct_checkout_customer_id. Nouvelle méthode refreshDirectCheckoutCart verrouille et vérifie propriétaire, état non fusionné et expiration avant de rafraîchir.
- Test Feature étendu : client tiers reçoit 404 et ne modifie pas current_unit_price du panier direct.
- Règles confirmées : guest token hashé, cookie HttpOnly/SameSite Lax, panier séparé, quantités entières 1–100, version optimiste, fingerprint commercial et idempotence checkout.
- Aucun job de purge des paniers/checkout attempts identifié ; rétention à spécifier. Tests du correctif non exécutés localement.


### Lot 13 — Orders : agrégation de statut sécurité — 7 décembre 2026

- Défaut corrigé : OrderSafetyHoldService dupliquait une agrégation parent incomplète qui ignorait les statuts de préparation, expédition et livraison.
- OrderStatusAggregationService devient la source unique ; acteur nullable pour les mutations système, actor_role=system et actor_id null.
- Nouveau test vérifiant SHIPPED + PREPARING → annulation sécurité du PREPARING → parent SHIPPED, réservation libérée et historique système.
- Orders compte 6 fichiers de tests dédiés ; tests non exécutés localement.


### Lot 7 — Localization / Address Book — 7 décembre 2026

- Relecture des 16 fichiers PHP du domaine, des 13 tests couvrant Localization/Address, des migrations addresses/countries, du contrôleur Identity, des gateways Identity/Cooperatives, des consommateurs Sales/Orders et des contrats.
- Correction du compte de tests erroné (19 → 13 couvrant Localization/Address ; 10 sous-arbre dédié Localization).
- Confirmation des quotas (customer 5, autres User 1, coopérative 1), de la allowlist des champs, de l'ownership exclusif, de la restauration batch, des autorisations par rôle et du snapshot checkout.
- Documentation de la migration MySQL irréversible et de la nécessité de tester les triggers/colonnes générées sur MySQL jetable.
- Consolidation sans suppression : ADDRESS_BOOK_V1.md reste spécification fonctionnelle ; LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md devient référence technique ; audits 2026-12-04 restent historiques.


### Lot 14 — Orders : effets cohérents d'annulation — 7 décembre 2026

- Création de OrderItemCancellationService et OrderTotalsAggregationService pour supprimer les calculs dupliqués entre Customer/Root/Safety.
- Correctif Root : lignes actives annulées, totaux parent recalculés, événement CooperativeOrderCancelled après commit, notification customer.
- Correctif Safety : mêmes effets, plus libération réservation et agrégation parent canonique ; événement Finance et notification customer manquants ajoutés.
- Customer cancellation refactoré vers les deux services communs.
- Deux tests Feature ajoutés : RootOrderStatusOverrideServiceTest et extension OrderSafetyHoldServiceTest.
- Orders compte 7 fichiers de tests dédiés et 56 fichiers PHP au dernier relevé ; tests locaux non exécutés.


### Lot 8 — Catalog — 7 décembre 2026

- Relecture des 8 fichiers PHP du domaine, des 10 tests dédiés, des deux contrôleurs Root/back-office, des routes, vues, migrations, Policy, Repository, Service, PDF et provider.
- Audit synchronisé : permissions par rôle/périmètre, règles d'ajout/retrait, slug unique actif, suppression logique et pivot, PDF et limitations GD, traduction absente sur catalogs.
- Doublons repérés entre contrôleurs Root et back-office ; aucun code supprimé car les surfaces ont des routes, vues et autorisations distinctes. La factorisation est un chantier code séparé.
- Pas de suppression de documents historiques ni de migrations.


### Lot 9 — Categories — 7 décembre 2026

- Relecture des 6 fichiers PHP du domaine, 10 tests dédiés, migrations, contrôleurs local/Root global/Root local, vues, Policy, Repository et Service.
- Documentation détaillée de l'ownership global/local, hiérarchie, slugs, translations, suppression de branches et effets sur Products.
- Rappel du correctif antérieur de transmission de l'acteur Root pour assurer Audit sur les mutations de catégories locales.
- Doublons de validation repérés entre trois contrôleurs ; pas de fusion/suppression sans tests de périmètre.
- Traductions Root, MySQL réel et QA navigateur restent ouverts.


### Lot 10 — Products / unité commerciale — 7 décembre 2026

- Relecture des 16 fichiers PHP Products, 27 tests dédiés, migrations, modèles, services, Policy, contrats, contrôleurs et vues produit/variante.
- Contradiction code/test identifiée : les tests exigeaient un changement d'unité après stock, les services le refusaient. Conformément au besoin métier établi, les services ont été corrigés pour autoriser le changement d'unité sans conversion des pièces.
- Valeur de référence toujours verrouillée après stock ; toutes les valeurs restent des entiers positifs pour kg/g/L/ml/u.
- Test ProductInventoryUnitGuardTest aligné sur l'unité de ledger canonique u.
- Documentation de Products, référence de valeur, registre V1, design Inventory, dépendances et roadmap synchronisés. Tests locaux ciblés en attente.


### Lot 11 — Media — 7 décembre 2026

- Relecture des 25 fichiers PHP Media, 12 tests dédiés, trois migrations, config, routes, contrôleurs, policies, services, middleware, observer, enums et notifications.
- Confirmation des catégories publiques/privées, limites fichiers, validation MIME/signature, dérivés GD, checksums, streaming, cycle de vie propriétaire, incidents Root, export CSV, purge et détection d'énumération.
- Correction/confirmation visibilité publique alignée storefront ; catalogue actif non requis ; coopérative active + marketplace_published_at obligatoire.
- Écarts consignés : assignation incident non exposée, vidéo validateur isolé, antivirus absent, risque de cohérence purge fichiers/transaction DB, scheduler VPS à confirmer.
- Pas de code ni migration supprimés ; références fonctionnelles image/vidéo restent ciblées, audit Media unique pour l'implémentation.


### Lot 12 — synchronisation Inventory/Products — 7 décembre 2026

- Correction du décompte Inventory : 15 fichiers de tests dédiés dans l'arbre actuel (les anciens 17/14 étaient des comptages de snapshots différents).
- Réconciliation des docs Inventory : StockUnitChangeGuard indique l'existence d'un stock et protège la valeur de référence ; il n'interdit pas le changement d'unité commerciale.
- Mise à jour du README, audit d'implémentation, design technique, tracker, dépendances et roadmap.
- Rappel du ledger canonique `u` et de l'absence de conversion des quantités physiques lors d'un changement d'unité commerciale.


### Lot 13 — Sales — 7 décembre 2026

- Relecture des 15 fichiers PHP Sales, 5 migrations, 5 tests Feature, modèles, services, contrats, provider, contrôleurs, routes et vues panier/checkout.
- Audit du token invité, fusion, panier direct isolé, contrôle d'ownership avant refresh, version optimiste, fingerprint commercial, règles de hausse/baisse de prix, quantités entières, preview, devis, exclusions, confirmation et idempotence.
- SALES_V1_IMPLEMENTATION_AUDIT.md devient référence technique unique ; SALES_DEPENDENCY_AUDIT.md conservé comme instantané historique et relié à la cartographie actuelle.
- Absence de purge planifiée des paniers expirés et tentatives de checkout signalée comme dette de rétention.
- Aucun panier/commande/tentative supprimé ; tests locaux après les derniers changements restent à confirmer.


### Lot 15 — Delivery COD et Root — 7 décembre 2026

- COD carrier : DeliveryMissionService émet maintenant DeliveryCodCollected après commit et rejoue l'événement sur retry idempotent ; suppression du dispatch direct dans le contrôleur.
- Root : route/formulaire ajoutés pour confirmer une livraison et le montant COD avec motif obligatoire.
- Sécurité : OrderDeliveryStatusUpdateService vérifie les holds actifs avant shipped/delivered ; les sous-commandes bloquées sont exclues de la réconciliation des missions.
- Tests : DeliveryCarrierCodEventTest et route Root dans DeliveryRootCodEventTest ; OrderDeliveryStatusUpdateServiceTest couvre le blocage ; exécution locale à faire.
- Points ouverts : secret transporteur transmis manuellement, réconciliation écrivant lors du GET, pas de réaffectation/multi-transporteurs.


### Lot 14 — Orders — 7 décembre 2026

- Relecture des 54 fichiers PHP, 6 migrations d'évolution, 8 tests Feature, modèles, enums, services, événements, listeners, contrats, provider, contrôleurs et routes.
- Audit des statuts parent/sous-commande/lignes, H+12/H+24, réservation atomique, préparation, annulation client/Root, holds, expédition, livraison COD et snapshots Finance.
- Correction du compte documentaire de tests (5 → 8) et ajout des limites réelles : OrderChangeProposal sans workflow, retours V2, ventilation TVA absente au niveau OrderCreationService.
- ORDERS_V1_IMPLEMENTATION_AUDIT.md devient la référence technique globale ; ORDERS_V1_LIFECYCLE_AUDIT.md reste ciblé sur annulation et intégration.
- Aucune commande, ligne, migration ou historique supprimé.


### Lot 15 — Delivery — 7 décembre 2026

- Relecture des 17 fichiers PHP, 1 migration, 4 tests Feature, modèles, services, contrats, DTO, événements, listeners, contrôleurs, provider, routes et vues.
- Audit du transporteur global unique, provision Identity, mission par sous-commande, affectation automatique/récupération, prise en charge, consommation Inventory, transition Orders, COD exact et événement Finance after-commit.
- Correction du décompte de tests (3 → 4) ; signalement de la réconciliation exécutée dans l'index, du mot de passe transporteur remis hors bande, et des workflows non livrés.
- DELIVERY_V1_IMPLEMENTATION_AUDIT.md reste la référence technique ; spécification V1 et règles transversales conservent leur rôle propre.
- Aucun transporteur, mission, événement ou migration supprimé.


### Lot 16 — Finance — 7 décembre 2026

- Relecture des 22 fichiers PHP, 4 migrations, 2 tests Feature, modèles, services, listeners, notifications, mail, contrôleur, provider, routes et vues PDF/HTML.
- Audit numérotation facture par coopérative/année, immutabilité, snapshots Orders, PDF privé, réconciliation customer, reçus COD partiels/finals, allocations, événements et permissions par rôle.
- Écarts documentés : TVA transmise à zéro depuis Orders, absence de PDF reçu COD, listener IssueInvoiceForConfirmedSuborder non enregistré, markers dispatch pouvant bloquer un retry après panne, absence comptabilité double entrée/paiements/remboursements.
- FINANCE_V1_IMPLEMENTATION_AUDIT.md devient référence technique ; spécification fonctionnelle et règles transversales conservent leurs rôles.
- Aucun document financier, facture, reçu, allocation ou migration supprimé.


### Lot 17 — Audit — 7 décembre 2026

- Relecture des 11 fichiers PHP Audit, 1 migration, 2 tests Framework, commande de vérification, middleware, routes API, bootstrap, Policy, repository, services et ressources.
- Confirmation chaîne SHA-256, verrou global, append-only Eloquent + triggers MySQL, sanitation récursive, correlation ID web/API et vérification quotidienne.
- Correction documentaire : middleware effectivement enregistré ; commande `media:verify-audit` est dans app/Console, vérifie Audit global et n'émet pas d'alerte externe.
- Branches super_admin/cooperative_admin de Policy/Controller inaccessibles sous viewAny Root-only ; candidate de simplification, sans changement d'autorisation.
- AuditService et AuditWriterService conservés comme service métier + adaptateur de contrat, non considérés comme doublon.


### Lot 16 — Finance — 7 décembre 2026

- Audit de 22 fichiers PHP, 4 migrations, 2 tests Feature, services d'émission, listeners, accès, PDF, emails et notifications.
- Fix concurrence : lockForUpdate sur Order avant décision du reçu COD final ; fixtures Finance créent maintenant des commandes réelles.
- Fix notification : marker et notification database facture dans la même transaction.
- Localisation : customer_locale ajouté au snapshot facture, sujet et corps mail traduits fr/ar/en.
- Affichage facture : quantité en pièces (unité u), référence commerciale séparée (ex. 2 pièces, référence 500 ml).
- Test email idempotent et test locale ajoutés dans FinanceIssuanceTest ; exécution locale en attente.
- Dette ouverte : marker email enregistré avant queue, pas d'outbox de retry ; TVA tax_rate=0/tax_amount=0 ; pas de PDF COD, avoirs, remboursement, comptabilité ou paiement en ligne.


### Lot 19 — Dashboard — 7 décembre 2026

- Relecture des 2 contrôleurs Dashboard, contrôleurs Root/Customer dans Identity, vues Root/super_admin/cooperative_admin/user/customer, workspace carrier, routes et 16 méthodes du test Feature.
- Cartographie des raccourcis et métriques par rôle ; confirmation du périmètre super_admin affecté, cooperative_admin local, user et customer séparés.
- Nettoyage code : suppression d'un bouton Root dupliqué vers la même liste/filtre super_admin ; libellé restant explicite et assertion ajoutée au test.
- Vue backoffice/dashboard.blade.php conservée comme legacy potentiel jusqu'au scan de références complet.
- Statistics reste non implémenté en PHP métier.


### Lot 20 — Statistics — 7 décembre 2026

- Vérification de l'arbre complet app/Domains/Statistics, routes, providers, migrations et tests : README seul dans app, spécification de conception, aucun code métier ni test.
- Clarification du statut : KPI, projections, historique, exports, consommateur d'événements et reconstruction restent à développer ; les compteurs Dashboard ne sont pas une implémentation Statistics.
- README et spécification synchronisés ; aucune donnée analytique ou code n'a été supprimé.


### Lot 7 — Localization / carnet d'adresses — 7 décembre 2026

| Élément | Audit / correction documentaire |
|---|---|
| app/Domains/Localization (16 fichiers PHP) | Modèles Address/Country, services, policy, DTO, contrats et provider vérifiés |
| AddressService | Allowlist, Maroc MA actif, limites, locks, transactions, audit, suppressions volontaires et lots de suppression propriétaire documentés |
| CheckoutAddressSnapshotService | Liste et snapshot vérifiant propriétaire, pays actif et champs minimaux ; copie persistée dans Orders |
| AddressPolicy | Auto-gestion adresse pour cinq rôles ; gestion adresse coopérative selon permissions et périmètre |
| Migrations | CHECK historique rectifié ; triggers et index générés MySQL ; migration 2026_11_17_000001 irréversible |
| Tests | 10 fichiers dans le dossier dédié ; 13 au total si trois tests transversaux sont inclus |
| Documentation | ADDRESS_BOOK_V1.md garde la spécification ; LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md garde l'audit code |

Aucune suppression de code ou de migration dans ce lot. Aucun rollback destructif tenté. La validation MySQL réelle, la concurrence et la recette navigateur restent ouvertes.


### Lot 8 — Catalog — 7 décembre 2026

| Contrôle | Résultat documentaire |
|---|---|
| Modèle / persistance | Catalog + pivot catalog_product, FK restrictive cooperative, FK cascade pivot, soft delete, slug actif unique |
| Services / repository | pagination 1–100, slugification, verrouillage transactionnel, validation de propriété, audit si acteur fourni |
| Autorisations | CatalogPolicy, Gate côté deux surfaces Root/back-office ; périmètre Root, super_admin affecté, cooperative_admin/user propre coopérative |
| Produits | ajout actif uniquement dans catalogue actif ; retrait dissocie le pivot sans supprimer le produit |
| PDF | Root/super_admin, produits et variantes actifs, médias locaux, accès distant désactivé, conversion WebP conditionnée par GD |
| Traductions | Catalog n'a pas de champ translations ; migration 2026_12_04 touche products/categories/cooperatives uniquement |
| Tests | 10 fichiers dédiés (5 Feature, 5 Framework) |
| Doublons | validations répétées dans les contrôleurs Root/back-office ; refactor potentiel différé, aucun contrôleur supprimé |

Aucun code ni migration supprimés. Les tests locaux, collisions MySQL concurrentes, et QA navigateur sont à confirmer.


### Lot 9 — Categories — 7 décembre 2026

| Contrôle | Résultat documentaire |
|---|---|
| Modèle | catégories globales et locales, parent/enfant, translations JSON, scopes disponibles/global/actif |
| Hiérarchie | global parent global/local ; local parent global ou même coopérative ; cycles et parent inactif refusés |
| Suppression locale | sous-branche soft-delete, pivots détachés, produits sans catégorie active désactivés |
| Suppression globale | branche globale soft-delete, enfants locaux préservés et détachés, pivots détachés, produits orphelins désactivés |
| Autorisations | gestion globale Root-only ; gestion locale selon rôle, permission et périmètre coopératif |
| Traductions | Back-office local AR/EN accepté ; validateurs Root global et Root local ne les exposent pas |
| Audit | contrôleurs Root transmettent l'acteur ; service accepte actor nullable, donc appels internes doivent fournir l'acteur |
| Tests | 6 fichiers PHP et 10 tests dédiés sous le domaine |

Aucun code ni pivot supprimé. Le workflow restore n'est pas exposé malgré les méthodes Policy ; aucune restauration de branche n'est annoncée comme fonctionnalité livrée.


### Lot 10 — Products — 7 décembre 2026

| Contrôle | Résultat documentaire |
|---|---|
| Modèles/services | Product, ProductVariant, ProductUnit, ProductService, ProductVariantService, repositories, Policy, CheckoutCatalog |
| Tests dédiés | 27 fichiers : 12 Feature, 14 Framework, 1 Unit |
| Types | type simple/variant définitif ; parent variant sans unité/prix/référence ; au moins une variante à la création |
| Unités/références | kg/g/l/ml/u ; référence entière positive ; DECIMAL(12,3) historique ; stock physique en pièces |
| Stock | changement unité sans conversion ; référence verrouillée après initialisation via StockUnitChangeGuard |
| Publication | produit actif + coopérative active et approuvée Root + conditionnement vendable |
| Lifecycle | réactivation exige catégorie active ; restauration produit ne restaure pas les variantes |
| Frontières | ProductService fournit CheckoutCatalog ; Inventory consomme InventoryStockableData ; Media reste propriétaire des fichiers |

Les tests locaux et la QA navigateur sont à confirmer. La migration de normalisation des données variantes a un rollback volontairement non restaurateur. Aucun code ou enregistrement produit supprimé.


### Lot 11 — Media — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 25 fichiers PHP audités : modèles, enums, services, policies, middleware, observers, notifications et contrôleurs |
| Tests | 12 fichiers dédiés sous tests/Framework/Domains/Media |
| Médias | 6 catégories ; images 5 Mo, documents/incidents 10 Mo ; validation MIME/signature/dimensions ; 4 dérivés GD/WebP |
| Sécurité | accès public conditionné à publication ; privé no-store ; enumeration guard et audit Root |
| Maintenance | purge 90 jours, nettoyage orphelins avec délai minimum 24 h, vérification Audit planifiés |
| Incidents | workflow Root OPEN/IN_PROGRESS/RESOLVED/CLOSED, raisons de résolution/réouverture, export CSV ; affectation non exposée |
| Vidéo | validateur MP4/MOV/WebM via FFprobe isolé ; aucun workflow upload/stockage/stream vidéo |

Le rapport Media existant est déjà détaillé et reste l'unique référence d'implémentation. Les limites VPS (scheduler, GD/WebP/EXIF, FFprobe, disques et backups) restent à vérifier en production. Aucun code ou fichier média supprimé.


### Lot 12 — Sales — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 15 fichiers PHP, 5 migrations chargées par SalesServiceProvider |
| Tests | 5 Feature (panier, checkout, concurrence et parcours Customer) |
| Paniers | invité, client, direct checkout isolé ; token guest hashé ; fusion sous verrous ordonnés |
| Quantités | entiers 1–100 ; DECIMAL(15,3) et milli-fixed-point internes uniquement |
| Changement commercial | snapshots et fingerprints ; hausse/prix ou changement commercial nécessitant acceptation ; baisse automatiquement appliquée |
| Checkout | preview Inventory consultatif ; devis Delivery par coopérative ; adresse snapshot Localization ; création via OrderCheckoutCreator |
| Sécurité | contrôle propriété du panier direct avant refresh ; clé idempotence hashée, rejouabilité contrôlée |
| Rétention | aucun job de purge Sales des paniers expirés/tentatives identifié |
| Documentation | SALES_V1_IMPLEMENTATION_AUDIT.md référence code ; SALES_V1_SPECIFICATION.md registre fonctionnel ; audit de dépendances historique archivé |

Aucune donnée de panier ni commande supprimée. La politique de rétention et les tâches de purge restent à concevoir ; les tests locaux et la QA navigateur doivent être confirmés.


### Lot 21 — Identity — 7 décembre 2026

- Audit approfondi des 123 fichiers PHP et 75 tests Identity, routes, providers, policies, services, modèles, migrations, sessions, appareils, tokens, invitations, password reset, profil et customer.
- Confirmation des six rôles, UserStatus (active/pending/inactive/suspended/archived), sessions multiples, timeout 15/30/60 min, avertissement 120 s, device trust 5/24h, lockout 5/30/5 sur 15 min, reset 30 min, invitations 60 min, password history 5.
- Correctif code : suppression de la création générique du rôle delivery_carrier qui ne créait pas DeliveryCarrier ; création opérationnelle conservée dans Delivery avec compte et entité en transaction ; test Root mis à jour.
- Deux spécifications de migration users obsolètes marquées historiques et reliées à ID-I-010 ; ID-I-006 reste normative pour UserStatus.
- Branches cooperative_admin de service/Policy et groupe routes user management à réconcilier ; aucun accès n'a été élargi.
- Tests ciblés du correctif carrier à exécuter localement après pull.


### Lot 13 — Orders — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 54 fichiers PHP, 6 migrations évolutives dans le domaine |
| Tests | 8 fichiers Feature dédiés |
| Modèles / statuts | Order, CooperativeOrder, OrderItem, histories, holds ; enums parent/sous-commande/lignes |
| Checkout | OrderCheckoutCreator, snapshot adresse/devis, idempotence payload |
| Coopérative | H+12 super_admin affecté, H+24 Root, motifs obligatoires ; réservation Inventory atomique à confirmation |
| Fulfillment | confirmed → preparing → ready_for_shipment ; événement Delivery après commit |
| Delivery / Finance | shipped/delivered et COD via Delivery ; événements/snapshots Finance |
| Sécurité | holds bloquent expédition ; révocation autorisation quarantaine déclenche hold ; annulation libère réservation |
| Limites V1 | OrderChangeProposal/RETURNED sans workflow ; réductions/remplacements/retours/remboursements V2 ; TVA non calculée (taux/valeur zéro) |

Aucune commande, ligne ou migration supprimée. La validation TVA et la recette complète du workflow restent ouvertes.


### Lot 14 — Delivery — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 17 fichiers PHP, 1 migration de domaine |
| Tests | 4 fichiers Feature dédiés |
| Transporteur | un seul carrier global actif, compte créé via Identity |
| Missions | une mission par sous-commande ready_for_shipment ; auto-affectation et réconciliation sans doublon |
| Picking | consommation Inventory atomique, Orders passe shipped |
| Livraison | COD exact au centime, Orders passe delivered, DeliveryCodCollected après commit et replay idempotent |
| Devis | 40,00 MAD par coopérative par défaut, snapshot et TTL 30 min |
| Risques | GET index fait une réconciliation avec écritures ; mot de passe carrier remis hors bande ; pas d'intégration externe, preuves, retours ou multi-carriers |

Aucun code, mission ou historique supprimé. La recette transporteur et la vérification opérationnelle VPS restent ouvertes.


### Lot 22 — consolidation finale des index — 7 décembre 2026

- Inventaire récursif final avant cette synchronisation : 1 677 entrées, 170 fichiers Markdown, 16 domaines.
- DOMAIN_ROADMAP_CURRENT_2026-12-07.md réécrit en index unique compact : compteurs PHP/tests, état et lacunes par domaine ; les addenda répétitifs ont été regroupés.
- DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md réécrit en carte unique ownership/contrats/flux/risques ; détails techniques conservés dans les rapports propriétaires.
- README, audit SaaS et audit Markdown synchronisés sur le snapshot et le nombre de fichiers.
- Aucun document historique ni code métier supprimé ; les doublons avérés sont signalés comme archives, et les doublons d'actions UI ont été retirés uniquement après vérification de la route et du test.


### Lot 15 — Finance — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 22 fichiers PHP, 4 migrations de domaine |
| Tests | 2 fichiers Feature dédiés |
| Factures | une facture par sous-commande confirmée, numéro séquentiel coopérative/année, snapshot Orders, PDF A4 et email |
| Reçus COD | partial par sous-commande livrée, final consolidé, allocations, immutabilité et idempotence |
| Accès | Customer propre compte ; Root global ; super_admin affecté ; cooperative_admin propre coopérative |
| Limites | reçus sans PDF ; TVA 0 ; pas de ledger, rapprochement, commissions, reversements, remboursement ou paiement en ligne |
| Dette technique | reconciliation facture sur GET customer ; email marker peut bloquer retry après échec queue |
| Doublon potentiel | IssueInvoiceForConfirmedSuborder non enregistré ; EmailIssuedInvoiceToCustomer actif ; suppression reportée à une recherche exhaustive |

Aucune facture, ligne, allocation ou migration supprimée. Le périmètre comptable/fiscal doit être défini avant production.


### Lot 16 — Audit — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 11 fichiers PHP, 1 migration |
| Tests | 2 tests Framework |
| Chaîne | SHA-256 canonique, tête sérialisée par lockForUpdate, verifyIntegrity complet |
| Immutabilité | hooks Eloquent + triggers MySQL UPDATE/DELETE et garde de tête |
| Secrets | sanitation récursive des clés password/token/session/OTP/cookie/secret |
| Corrélation | UUID serveur, middleware web/API, réponse X-Correlation-ID |
| Accès | Root + audit.view uniquement ; branches non-Root inatteignables |
| Exploitation | commande media:verify-audit à 03:00, log critical/FAILURE sans alerte externe ; pas de purge/rétention |

Aucun événement d'audit supprimé. Test MySQL réel, sauvegarde externe, séparation DBA et supervision d'alerte restent ouverts.


### Lot 17 — Notifications — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 1 contrôleur PHP, aucun provider/modèle/migration métier |
| Tests | 2 fichiers Feature dédiés |
| Rôles | six rôles, centre et cloche |
| Confidentialité | notifications scoppées à User authentifié ; aucune lecture cross-user |
| Liens | destination locale seulement ; reconstruction des deep links historiques Orders |
| Producteurs | Identity, Orders, Delivery, Finance, Inventory ; pas de dispatcher universel |
| Limites | payload non versionné, préférences/canaux, digest, SMS/push, rétention/purge absents |

### Lot 18 — Dashboard / Statistics — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Dashboard code | 2 contrôleurs, 1 test Feature avec 16 méthodes |
| Surfaces | super_admin/cooperative_admin/user ; Root et Customer dans Identity ; carrier dans Delivery |
| Métriques | agrégations directes ; Root sépare parent/suborders ; super_admin scope affectations |
| Redondance UI | deux raccourcis Root identiques déjà consolidés en un seul |
| Legacy | resources/views/backoffice/dashboard.blade.php non rendu, suppression différée après scan |
| Statistics | aucun PHP, provider, test, read model ou export ; fonctionnalités analytiques à développer |

Aucun payload de notification ni donnée métier supprimé. La suppression de la vue legacy est différée à la phase de scan complet des références.


### Lot 19 — Identity — 7 décembre 2026

| Contrôle | Résultat |
|---|---|
| Code | 123 fichiers PHP ; 75 fichiers de tests dédiés |
| User | BaseModel + traits Auth/Authorization/Sanctum/Notifications/SoftDeletes ; ULID via Foundation |
| Statuts | active, pending, inactive, suspended, archived ; emergency lock distinct |
| Auth | 5 tentatives compte, 30 IP, 5 IP/email ; fenêtre 15 min ; multi-sessions |
| Sessions | inactivity 15 min Root, 30 min super_admin/cooperative_admin, 60 min user/customer/autres |
| Appareils | 5 Trusted max ; premier appareil Trusted ; suivants Pending 24 h ; révocation confiance révoque sessions device |
| Password | 12–128, complexité, pas d'info personnelle, 5 anciens mots de passe interdits |
| API tokens | quotas 10/5/5/3 selon rôle, 90 jours expiration, 90 jours rétention après expiration |
| Comptes | Root/super_admin créent ; super_admin limité aux coops affectées ; cooperative_admin ne crée/invite pas |
| Customer | inscription pending, vérification 24 h, 5 renvois/h puis blocage 1 h |
| Incohérence | middleware backoffice.users admet cooperative_admin, Policy/service refusent ; correction route à planifier |
| Archives | ID-I-001.1, ID-001.4, ID-001.2.1 historiques ; ID-001.2/1.3/1.6 annotés comme conception historique |

Aucun compte, session, token ou historique supprimé. Les contrôles MySQL, rétention, QA et correction du middleware users restent ouverts.


### Rectification des comptages de domaines — snapshot courant 7 décembre 2026

Le dernier arbre Git contient 1 677 entrées et 170 fichiers Markdown. Les nombres à utiliser dans l'index courant sont : Inventory 78 PHP / 15 tests (le précédent tracker indiquait 14) ; Orders 56 PHP / 8 tests (le précédent audit indiquait 54). Les deux fichiers Orders supplémentaires sont OrderAvailabilityController et OrderAvailabilityQueryService. Les valeurs plus anciennes restent conservées dans les lots datés comme photographies successives, mais ne sont plus les comptes courants.


### Nettoyage code Finance — 7 décembre 2026

`IssueInvoiceForConfirmedSuborder.php` supprimé : listener non enregistré, non référencé dans FinanceServiceProvider/tests/bootstrap. `EmailIssuedInvoiceToCustomer` est le listener actif et assure déjà l'émission de facture et les dispatches. Le compte Finance passe de 22 à 21 fichiers PHP. Aucun document métier, facture ou enregistrement SQL supprimé.


### Arbitrage sécurité Identity — 7 décembre 2026

Le nettoyage du middleware des routes users a été suspendu après découverte d'une contradiction entre config/authorization.php + UserManagementService/tests Framework (lecture/édition limitée pour cooperative_admin) et UserPolicy/tests Feature (aucun accès à l'annuaire/fiches). La règle création/invitation reste interdite pour cooperative_admin. Aucun changement de permission ou de route maintenu avant arbitrage.


### Lot 20 — Core / Shared / Application — 7 décembre 2026

| Zone | État / action |
|---|---|
| Core | 28 PHP ; Foundation, macros DB, helpers ; BaseModel guarded=[] et BaseRequest authorize()=true documentés |
| Shared | 9 contrats + 2 DTO ; ports transversaux minces et owners listés |
| Providers | CoreServiceProvider vide et DomainServiceProvider non enregistré/schéma discovery incorrect supprimés ; providers métier explicites conservés |
| Database | appels commentés redondants retirés de DatabaseMacroServiceProvider ; BlueprintMacros seul point d'entrée |
| Routes | web/API centralisées ; pas d'API métier générale ; Policies restent autorité d'accès |
| Scheduler | Identity, Media, Inventory, Orders planifiés ; Sales/Finance/Delivery ont des trous opérationnels documentés |
| Candidats | BaseAuthenticatable, Core PasswordService, BaseEnum, SchemaHelper, vue dashboard legacy : scan références avant retrait |

Aucune migration ni donnée métier supprimée. Le scheduler VPS, les commandes, les queues et les candidats de code restent à valider.


### Lot 21 — configuration et exploitation — 7 décembre 2026

- Audit des 17 fichiers config : auth/authorization, database/macros, delivery, filesystems, mahline, media, mail, queue, sanctum, session, cache, logging, hashing, services.
- Configurations runtime distinctes : reset password 60 min, session Laravel 120 min vs expiration Identity 15/30/60, Sanctum global null vs TTL 90 jours métier, mail log par défaut, queue database after_commit=false, filesystem local avec S3 optionnel.
- config/mahline.php contient encore des flags/modules historiques true non implémentés (Reviews/Favorites/Coupons/Messaging/CMS/Reports/Search/Logs) ; ne pas les présenter comme fonctionnalités.
- Recette VPS requise : cron scheduler, worker, SMTP, S3, GD/EXIF/FFprobe, sauvegardes, monitoring.

Aucune configuration modifiée dans ce lot ; audit seulement, la rationalisation des flags mahline attend le scan de tous leurs consommateurs.


### Lot 22 — site public / storefront — 7 décembre 2026

- Rapport dédié ajouté pour les pages FR/AR/EN, institutionnelles, tarifs, contact, boutique, panier et séparation Customer.
- Contact : throttle 3/10 minutes, honeypot, durée 3 s–24 h, validation et destinataire privé ; pas de persistance CRM.
- Boutique : produit actif, coopérative active/approuvée Root, unité/prix et variante vendable ; catalogue actif non requis.
- SEO canonical/hreflang, RTL arabe et redirections legacy couverts par StorefrontLocaleRoutingTest.
- Les anciennes mentions Reviews/Favorites/Coupons/CMS dans config/mahline.php sont des flags historiques non probants.

Aucun code ni lead/contact supprimé.


### Snapshot après consolidation finale — 7 décembre 2026

L'arbre Git récursif contient maintenant 1 675 entrées et 172 fichiers Markdown. Le total a diminué de deux providers Core non enregistrés et du listener Finance non enregistré, et augmenté par les nouveaux rapports de configuration et storefront. Les comptes par domaine sont dans DOMAIN_ROADMAP_CURRENT_2026-12-07.md ; les fichiers historiques restent conservés et explicitement archivés.
