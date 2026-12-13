# Audit des composants Core, Shared et Application — MAHLINE

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Référence code : dernier snapshot fonctionnel du 7 décembre 2026
- Portée : app/Core, app/Shared, app/Providers, app/Console, bootstrap, routes, macros SQL et planification
- Nature : audit statique des composants et points d'entrée ; les tests et la QA VPS restent à exécuter.

## 1. Inventaire

| Zone | Fichiers PHP | Responsabilité |
|---|---:|---|
| app/Core | 28 | Foundation, macros DB, helpers, exceptions et sécurité |
| app/Shared | 11 | Contrats/DTO transversaux |
| app/Providers | 1 | bindings globaux, observers Media, rate limiter |
| app/Console | 8 | commandes système |
| routes | 3 | web, API, scheduler |
| bootstrap | 2 fichiers PHP principaux | enregistrement providers/middleware/routing |

## 2. Foundation

- BaseModel : HasUlids, clé string, timestamps, guarded=[] ; aucun filtrage automatique des champs.
- BaseRequest : authorize() retourne true et rules() retourne [] ; chaque FormRequest concret doit définir validation et autorisation.
- BaseController, BaseResource, BaseException et BaseEnum/InteractsWithEnum fournissent des utilitaires limités.
- BaseService, BaseAction, BaseDTO, BasePolicy et BaseValueObject sont des squelettes minces sans pipeline automatique.
- BaseAuthenticatable n'est pas utilisé par Identity User, qui étend BaseModel et utilise directement les traits Laravel nécessaires.
- Core Security PasswordService ne fait qu'envelopper Hash::make/check/needsRehash ; l'Identity PasswordService porte la politique métier et l'historique.
- SchemaHelper::hasAuditColumns ne vérifie que created_at/updated_at malgré son nom ; aucun usage identifié dans les migrations actuelles.
- BaseEnum est un alias mince de InteractsWithEnum ; les enums métier utilisent directement le trait.

## 3. Database macros

DatabaseMacroServiceProvider est enregistré dans bootstrap/providers.php et appelle uniquement BlueprintMacros::register(). BlueprintMacros enregistre les familles Column, Audit, AuditActor, ForeignKey, Index et SoftDelete. MigrationHelper délègue à ces macros.

AuditMacros::auditColumns() ajoute seulement timestamps ; AuditActorMacros ajoute created_by/updated_by/deleted_by séparément. Ne pas confondre les deux.

Nettoyage effectué : retrait des imports et appels d'enregistrement commentés en doublon dans DatabaseMacroServiceProvider ; les macros continuent d'être enregistrées par BlueprintMacros.

## 4. Contrats Shared et propriétaires

| Contrat | Domaine propriétaire de l'implémentation / usage |
|---|---|
| IdentityActor | Identity / User |
| ActorAuthorizer, ActorContextProvider | Identity (autorisation et contexte) |
| SuperAdminCooperativeAssignmentReader | Identity |
| StockUnitChangeGuard | Products, implémentation Inventory |
| OrderSafetyHoldManager | Orders, implémentation Inventory |
| InventoryAlertNotificationDispatcher | Identity / dispatch notification |
| InventorySecurityReportNotificationDispatcher | Identity / dispatch notification |
| PrivateMediaAttachmentOwner | Media, implémenté par les propriétaires de médias |
| ActorContext | snapshot rôles/permissions/coopérative |
| AuditEntryDTO | port d'écriture Audit |

Les contrats Shared doivent rester minces, sans logique de domaine. Une interface ne transfère pas l'ownership des tables. Les deux dispatchers Inventory ont la même signature mais des événements distincts ; ne pas les fusionner uniquement sur la similarité de signature.

## 5. Providers et bootstrap

- bootstrap/providers.php enregistre explicitement AppServiceProvider, DatabaseMacroServiceProvider et les providers des domaines Catalog, Categories, Cooperatives, Delivery, Finance, Identity/Authorization, Inventory, Localization, Media, Orders, Products, Sales et Audit.
- Notifications, Dashboard et Statistics n'ont pas de provider dédié.
- AppServiceProvider lie MediaVideoInspector, PasswordHistoryManager et CustomerEmailVerificationManager ; enregistre MediaOwnerObserver sur Product, Cooperative et User ; configure media-public à 60/min/IP.
- CoreServiceProvider et DomainServiceProvider étaient non enregistrés. CoreServiceProvider était vide ; DomainServiceProvider tentait une auto-découverte erronée au niveau domaine/module et ne correspondait pas à la structure actuelle. Les deux fichiers ont été supprimés sans modifier le bootstrap actif.
- Les providers métier sont enregistrés explicitement ; aucune auto-découverte générique de provider domaine n'est utilisée.

## 6. Routes et API

- routes/web.php centralise les routes publiques, auth, back-office, Root, customer, carrier, marketplace, sales, orders, delivery, finance, inventory, media et notifications. Le fichier est volumineux et mélange encore des contrôleurs Identity Root avec des domaines métier ; les contrôleurs ne définissent pas à eux seuls l'ownership.
- routes/api.php expose reset password, Sanctum token management et tokens Root sur d'autres comptes. Pas d'API métier générale Marketplace identifiée.
- bootstrap/app.php applique correlation ID web/API, locale, forced password change, cookies de session/device et alias middleware.
- Le routage web/API doit rester synchronisé avec Policies/Gates et permissions ; la matrice seule n'est pas une autorisation de ressource.

## 7. Scheduler et exploitation

| Commande | Fréquence |
|---|---|
| identity:tokens:prune-expired | quotidien |
| identity:devices:promote-pending | chaque minute |
| media:purge-expired | 02:00 quotidien |
| media:cleanup-orphans | 02:30 quotidien |
| media:verify-audit | 03:00 quotidien |
| inventory:expire-reservations | chaque minute |
| inventory:publish-outbox | chaque minute |
| inventory:reconcile-alerts | toutes les 5 minutes |
| inventory:escalate-security-reports | toutes les 5 minutes |
| orders:escalate-overdue-cooperative-orders | chaque minute |

Sans scheduler actif en production, les expirations de réservations, outbox, promotions device, alertes, escalades, purges et vérifications ne fonctionnent pas automatiquement.

Écarts opérationnels identifiés :
- aucune purge planifiée des paniers Sales/tentatives checkout ;
- aucun retry planifié pour les emails Finance après dispatch marker ;
- réconciliation Delivery exécutée à l'ouverture du workspace carrier, pas par commande planifiée ;
- pas de vérification planifiée de double initialisation Inventory ;
- pas d'alerte externe dédiée en cas d'échec media:verify-audit ;
- SMTP/queue/cron/scheduler doivent être supervisés sur VPS.

## 8. Candidats de nettoyage différés

| Classe | Constat | Décision |
|---|---|---|
| BaseAuthenticatable | non utilisé par User | garder tant que la politique de retrait Foundation n'est pas décidée |
| Core Security PasswordService | wrapper Hash sans binding identifié | scan de références complet avant suppression |
| BaseEnum | alias de trait | scan de références complet avant suppression |
| SchemaHelper | wrapper étroit sans usage identifié | scan de références complet avant suppression |
| vues backoffice/dashboard.blade.php | template legacy non rendu par le contrôleur Dashboard actuel | scan complet des références Blade/routes/tests avant suppression |
| contrôleurs Root/back-office Catalog/Categories/Products/UserManagement | validations partiellement dupliquées, périmètres UI distincts | factoriser les règles communes, ne pas fusionner les contrôleurs sans tests |

## 9. Nettoyage réalisé

- Suppression de CoreServiceProvider (vide et non enregistré).
- Suppression de DomainServiceProvider (non enregistré et auto-discovery incompatible avec l'arborescence).
- Suppression des appels/imports commentés en doublon dans DatabaseMacroServiceProvider.
- Aucun changement de migration, de donnée métier ou de provider actif.


## 10. Audit de configuration — 7 décembre 2026

- `config/database.php` prend SQLite par défaut si DB_CONNECTION n'est pas défini ; phpunit.xml cible MySQL mahline_test mais ses variables DB ne sont pas forcées. L'environnement Laragon/production doit définir explicitement la connexion.
- `config/auth.php` configure reset password Laravel à 60 minutes et throttle 60 secondes ; les workflows Identity ajoutent leurs propres règles de token/compte. Ne pas confondre invitation email (60 min) et reset password.
- `config/session.php` garde un lifetime Laravel de 120 min ; Identity applique en plus ses expirations métier par rôle de 15/30/60 min.
- `config/sanctum.php` expiration globale null ; ApiTokenService fixe l'expiration métier à 90 jours et le nettoyage planifié.
- `config/mail.php` utilise log par défaut ; production doit configurer SMTP ou provider et superviser les échecs.
- `config/queue.php` utilise database par défaut avec after_commit=false ; les flux critiques doivent appeler afterCommit explicitement. Le worker doit être supervisé.
- `config/filesystems.php` utilise local/private par défaut, local/public et S3 optionnel ; config/media.php fixe rétention 90 jours, orphelins 24 h, galerie produit 10, documents 20, vidéo 20 Mo/60 s/1080p.
- `config/delivery.php` définit 40 MAD par coopérative et TTL 30 minutes.
- `config/mahline.php` conserve une ancienne liste de modules avec plusieurs entrées true (Reviews, Favorites, Coupons, Messaging, Reports, CMS, Search, Logs, etc.) qui ne correspondent pas à des domaines métier implémentés. Aucune fonction de feature flag ne doit être supposée à partir de cette liste. Elle doit être rationalisée après scan complet de ses consommateurs ; ne pas annoncer ces modules comme livrés.
- `config/authorization.php` est la matrice de permission, mais les Policies/services sont la source d'autorisation ressource. Le conflit cooperative_admin/users est consigné dans l'audit Identity.

## 11. Exploitation de production

Le code ne prouve pas que cron/scheduler, queue worker, SMTP, S3, FFmpeg/FFprobe, backups et monitoring sont activés. Ces composants doivent faire l'objet d'une recette VPS indépendante.
