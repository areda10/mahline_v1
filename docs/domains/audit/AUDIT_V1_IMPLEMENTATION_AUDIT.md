# Audit V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 11 fichiers PHP, migration, chaîne SHA-256, contrats, Policy, API et tests ; vérification MySQL production à poursuivre

## 1. Responsabilité

Audit possède les événements métier/administratifs append-only et leur chaîne d'intégrité. Il ne remplace pas :
- Identity Login History pour les tentatives d'authentification ;
- authentication_sessions et journaux de sécurité pour les sessions/appareils ;
- les événements spécifiques Inventory, Orders, Delivery ou Media ;
- les logs techniques Laravel/serveur.

Les domaines métier appellent le contrat AuditWriter et fournissent un AuditEntryDTO. Audit ne devient pas propriétaire des données métier et n'utilise pas de FK vers les entités dont il conserve la trace.

## 2. Stockage et chaîne SHA-256

La migration database/migrations/2026_10_29_000001_create_audit_events_table.php crée :
- audit_events : ULID, event_key, action, acteur, coopérative, sujet, old_values, new_values, metadata, previous_hash, event_hash, IP, user-agent, correlation_id et occurred_at à microsecondes ;
- audit_chain_heads : tête unique id=1 et last_hash.

AuditEventRepository::append :
1. ouvre une transaction ;
2. verrouille audit_chain_heads id=1 ;
3. construit un payload canonique incluant l'événement et son contexte ;
4. trie récursivement les clés associatives ;
5. calcule SHA-256 du hash précédent + payload canonique ;
6. insère AuditEvent append-only ;
7. avance la tête de chaîne.

AuditEventRepository::verifyIntegrity remonte la chaîne depuis last_hash jusqu'au genesis, recalcule chaque hash et vérifie que le nombre d'événements visités égale le nombre total de lignes. Il détecte une altération, une rupture, un événement orphelin ou une tête incorrecte.

La ligne unique audit_chain_heads sérialise toutes les écritures : garantie d'ordre et d'intégrité, mais point de contention possible à forte volumétrie.

## 3. Immutabilité

Trois niveaux sont présents :
- AuditEvent refuse update/delete Eloquent ;
- la migration ajoute des triggers MySQL qui refusent UPDATE/DELETE sur audit_events ;
- des triggers MySQL protègent la tête de chaîne contre le remplacement ou la suppression.

Les tests de triggers sont ignorés sur SQLite et ne prouvent pas le fonctionnement MySQL. Une validation sur MySQL 8.4 est nécessaire.

## 4. Filtrage des secrets et contexte

AuditService::record exige event_key et action non vides, puis capture :
- actor_type/id, cooperative_id, subject_type/id ;
- old_values, new_values, metadata ;
- IP, user-agent ;
- correlation_id ;
- occurred_at.

Le service filtre récursivement les clés sensibles : mots de passe, tokens, secrets, cookies, sessions, OTP, codes de vérification, PIN et clés privées, y compris suffixes *_password, *_token, *_secret et *_token_hash.

CorrelationIdMiddleware génère un UUID côté serveur, le place dans les attributs Request et le renvoie dans X-Correlation-ID. Il ne reprend pas un identifiant arbitraire fourni par le client.

Le filtrage est une défense supplémentaire : les domaines doivent éviter de transmettre des données sensibles et ne pas compter uniquement sur la liste de clés filtrées.

## 5. Contrat et intégration

AuditWriter est le contrat public utilisé par les domaines. AuditWriterService délègue à AuditService ; AuditService délègue à AuditEventRepository.

Les domaines suivants utilisent le contrat pour leurs opérations sensibles : Identity, Cooperatives, Localization, Catalog, Categories, Products, Inventory, Orders, Delivery, Finance et Media. Cette liste indique des intégrations présentes, pas que chaque mutation de chaque domaine est auditée. Les services et tests doivent être examinés individuellement.

Les opérations critiques vérifient parfois AuditWriter::verifyIntegrity avant une suppression/restauration sensible ; en cas de chaîne invalide, elles refusent l'opération plutôt que de poursuivre sans trace.

## 6. Consultation et autorisation

AuditEventPolicy et docs/domains/audit/AUDIT_DOMAIN.md définissent la consultation réservée à super_admin_root autorisé avec permission audit.view. Les mutations sont refusées à tous les utilisateurs.

AuditEventController fournit une API paginée, filtres event_key, subject_type/id, dates et per_page max 100. AuditEventResource renvoie les valeurs avant/après, métadonnées, acteur, sujet et correlation_id.

Le contrôleur et Policy contiennent actuellement des branches de périmètre super_admin/cooperative_admin, mais viewAny() refuse tous les non-Root avant que ces branches soient atteintes. Ces branches sont inaccessibles avec la règle Root-only documentée ; elles constituent un candidat de simplification après vérification des routes et références.

## 7. Tests

Le dépôt contient :
- tests/Framework/Domains/Audit/AuditServiceTest.php : chaîne, vérification, filtrage, immutabilité Eloquent, triggers MySQL, tête de chaîne et contexte HTTP ;
- tests/Framework/Domains/Audit/Http/Middleware/CorrelationIdMiddlewareTest.php : corrélation HTTP.

L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026. Les tests MySQL déclenchent des branches spécifiques et doivent être exécutés sur MySQL réel ; SQLite marque les triggers comme skipped.

## 8. Écarts et contrôles ouverts

1. CorrelationIdMiddleware est confirmé dans les groupes web et API de bootstrap/app.php ; les jobs/commands n'ont pas de contexte HTTP et doivent recevoir une correlation_id explicite si nécessaire.
2. Vérifier la configuration MySQL et les triggers update/delete/head sur une base jetable.
3. Vérifier les transactions des domaines consommateurs : AuditWriter doit écrire dans la même transaction lorsque l'opération et sa trace doivent être atomiques.
4. Vérifier les domaines qui refusent une mutation si verifyIntegrity retourne false et la procédure d'incident/restauration de la chaîne.
5. Mesurer le coût de verifyIntegrity qui parcourt toute la chaîne et le verrou global head à mesure que l'historique grandit.
6. Définir une politique d'archivage/backup hors base ; les événements sont append-only et aucune purge/rétention n'est implémentée.
7. VerifyMediaAuditIntegrity (commande media:verify-audit) est planifiée chaque jour à 03:00 ; en cas d'échec, elle écrit Log::critical et retourne FAILURE, mais n'envoie ni notification ni alerte externe. Ajouter une alerte opérationnelle et une procédure d'incident.
8. Clarifier si l'API Audit doit rester Root-only ; si oui, supprimer les branches non-Root mortes de Policy/Controller. Si une ouverture à d'autres rôles est décidée, modifier viewAny et les tests plutôt que de laisser des branches inatteignables.
9. Évaluer une réplication externe des événements pour éviter que l'administrateur DB puisse supprimer simultanément audit_events et audit_chain_heads.
10. Vérifier que les événements ne stockent pas d'informations personnelles excessives et que les métadonnées imbriquées sont minimisées.

## 9. Références et épuration

- Ce rapport devient la cartographie actuelle du domaine Audit.
- docs/domains/audit/AUDIT_DOMAIN.md reste la spécification fonctionnelle et les règles de consultation.
- docs/framework/database/DB-008-AUDIT_STANDARD.md reste le standard d'usage du contrat et des colonnes d'audit.
- Les événements de session, Inventory, Orders, Delivery et Media restent dans leurs domaines propriétaires.

Aucun événement d'audit ni historique n'a été supprimé.


## 10. Addendum d'exécution et de périmètre — 7 décembre 2026

- Le dépôt contient 11 fichiers PHP sous app/Domains/Audit et 2 tests Framework ; la commande de vérification est hors domaine sous app/Console/Commands/VerifyMediaAuditIntegrity.php.
- CorrelationIdMiddleware est effectivement ajouté aux groupes web et API dans bootstrap/app.php et génère un UUID serveur, renvoyé dans X-Correlation-ID.
- La vérification complète est planifiée chaque jour à 03:00 sous le nom `media:verify-audit` dans routes/console.php. Le nom est historique/incorrect : la commande vérifie toute la chaîne Audit, pas uniquement Media. Elle ne logue que info/critical et n'alerte pas un opérateur.
- L'API /api/audit/events est Sanctum + ability audit.view ; AuditEventPolicy::viewAny impose en plus Root + permission. La Policy::view et le contrôleur contiennent des branches super_admin/cooperative_admin inaccessibles car viewAny refuse ces rôles. Elles peuvent être supprimées après scan d'usage ; aucune ouverture de l'accès n'est autorisée implicitement.
- AuditService contient la logique de sanitation et délègue au repository ; AuditWriterService est un adaptateur du contrat AuditWriter, pas une seconde implémentation métier. Ne pas fusionner ces couches au seul motif de leur proximité de nom.
- Les triggers MySQL n'existent pas sous SQLite ; l'immutabilité SQL n'est donc certifiée que par exécution MySQL. Le test de trigger peut être skipped en SQLite.

### Nettoyage documentaire

`AUDIT_V1_IMPLEMENTATION_AUDIT.md` est la référence technique ; `AUDIT_DOMAIN.md` conserve les principes fonctionnels et d'immutabilité. Les deux ne doivent plus recopier la cartographie des 11 fichiers et les détails de chaque domaine.


## Addendum de concordance technique — 7 décembre 2026

- 11 fichiers PHP dans app/Domains/Audit, 1 migration et 2 tests Framework dédiés.
- AuditWriter est le contrat public injecté par les domaines ; AuditWriterService est l'adaptateur ; AuditService applique validation/sanitization ; AuditEventRepository sérialise la chaîne et calcule/vérifie SHA-256. Ce sont des responsabilités distinctes, pas trois implémentations concurrentes.
- AuditEvent refuse update/delete Eloquent. Les triggers MySQL empêchent aussi UPDATE/DELETE SQL directs sur audit_events, la suppression de audit_chain_heads et les mises à jour de tête qui ne pointent pas vers l'événement suivant. SQLite ne prouve pas ces garanties.
- Le hash canonique comprend event/action, acteur, coopérative, sujet, old/new, metadata, IP, user-agent, correlation_id et occurred_at ; les tableaux associatifs sont triés récursivement avant JSON.
- AuditService filtre récursivement les clés de secrets/tokens/passwords/cookies/sessions/OTP ; ce filtre ne dispense pas les domaines de minimiser les valeurs métier envoyées.
- CorrelationIdMiddleware génère un UUID serveur, le place dans la requête et le renvoie en X-Correlation-ID ; il est ajouté aux groupes web et API. Les jobs/commands doivent fournir une correlation_id explicitement si nécessaire.
- L'API de lecture est réellement Root-only : permission audit.view + rôle super_admin_root. Les branches super_admin/cooperative_admin de Policy/Controller ne sont pas atteignables ; ne pas documenter une consultation par ces rôles.
- VerifyMediaAuditIntegrity est une commande hors du domaine Audit, planifiée via routes/console.php à 03:00 sous le nom historique media:verify-audit. Elle vérifie la chaîne entière, logue critical et retourne FAILURE, sans alerte externe.
- Aucune rétention/purge n'est implémentée. L'intégrité dépend aussi de sauvegardes externes et de la séparation des privilèges DBA ; les triggers ne protègent pas contre un administrateur qui peut supprimer les tables et les triggers.

### Dédoublonnage

AUDIT_V1_IMPLEMENTATION_AUDIT.md est la seule cartographie technique. AUDIT_DOMAIN.md conserve les principes, l'immutabilité, la politique de consultation et les consignes d'utilisation ; il ne doit pas répéter l'inventaire de classes ou de tous les événements consommateurs.


## Addendum — événements Audit Identity et révocation des accès — 7 décembre 2026

Les appels Identity vérifiés écrivent notamment :
- `identity.customer.email_change_requested` lors de la demande de changement d'e-mail ;
- `identity.customer.email_changed` après confirmation, avec `request_id` et `access_revoked`, sans enregistrer l'ancienne/nouvelle adresse dans les valeurs de l'événement ;
- `identity.password.reset` lors du reset consommé, sans enregistrer le mot de passe ni le token ;
- `identity.authentication.global_logout` ou `identity.authentication.cooperative_access_revoked` lors des révocations globales d'accès, avec les nombres de sessions/tokens révoqués.

Les appels `AuditWriter` ont lieu dans les transactions métier pour les changements d'e-mail, le reset et les révocations, afin que mutation, invalidation des credentials et trace Audit restent atomiques. Les notifications Mail sont envoyées après la confirmation du changement d'adresse ; leur échec ne supprime pas l'événement Audit déjà commité.

Le filtrage Audit des secrets s'applique récursivement aux clés sensibles des valeurs avant/après et métadonnées. Les domaines doivent néanmoins ne pas transmettre de données personnelles inutiles : la sanitation n'est pas une autorisation à journaliser tout payload.


## Addendum — sanitation des clés token_hash — 7 décembre 2026

La revue des clés imbriquées a relevé que les clés composées telles que api_token_hash étaient filtrées par le suffixe _token_hash, mais que la clé nue token_hash n'était pas couverte. AuditService inclut maintenant explicitement token_hash dans SENSITIVE_KEYS. Le test AuditServiceTest ajoute cette clé au scénario de sanitation récursive et vérifie qu'elle n'est pas persistée.

La sanitation reste une défense en profondeur : les domaines ne doivent jamais transmettre les valeurs de secrets ou les hashes de credentials dans leurs DTO Audit.


## Addendum — simplification de l'API Root-only — 7 décembre 2026

La lecture de l'API Audit est strictement réservée à super_admin_root avec la permission audit.view et une capacité Sanctum audit.view. Les branches de filtrage par super_admin et cooperative_admin du contrôleur étaient inaccessibles puisque AuditEventPolicy::viewAny les refusait déjà. Elles ont été supprimées ; la policy view reflète désormais directement la même frontière Root-only.

Le test Feature AuditEventControllerTest vérifie l'accès Root avec permission + capacité Sanctum et le refus d'un cooperative_admin même s'il possède la permission et la capacité du token. L'autorisation reste donc appliquée côté Policy en plus du middleware Sanctum.
