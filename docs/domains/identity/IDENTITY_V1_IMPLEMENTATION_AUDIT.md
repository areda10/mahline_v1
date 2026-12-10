# Identity V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : audit fonctionnel et technique des 124 fichiers PHP Identity et 76 fichiers de tests ; les points non vérifiés ligne par ligne restent listés comme contrôles ouverts

## 1. Responsabilité

Identity possède les utilisateurs, rôles/permissions, authentification, sessions, appareils connus, tokens API, historique de connexion, sécurité de compte, mots de passe, invitations, cycle de vie des comptes, affectations super_admin, profils personnels et comptes customer.

Les adresses appartiennent à Localization ; les coopératives à Cooperatives ; les médias à Media ; les événements d'audit à Audit ; les missions transporteur à Delivery. Identity implémente certains contrats des autres domaines et ne devient pas propriétaire de leurs tables métier.

## 2. Modèle User et rôles

User hérite de App\Core\Foundation\Models\BaseModel et utilise Authenticatable, Authorizable, HasApiTokens, HasFactory, Notifiable, SoftDeletes et HasAuthorization. Il possède les relations roles, addresses, primaryAddress, profileImage, media, documents, sessions, knownDevices, cooperatives/assignments et les relations de domaine déclarées dans le modèle.

Rôles internes :
- super_admin_root : administration globale ;
- super_admin : périmètre des coopératives affectées ;
- cooperative_admin : gestion de sa coopérative ;
- user : accès limité aux fonctionnalités de sa coopérative ;
- customer : parcours d'achat personnel ;
- delivery_carrier : missions de livraison attribuées.

Les rôles et permissions sont stockés séparément. Les permissions seedées, l'état actif du rôle et le statut de l'utilisateur sont vérifiés par les policies/gates/services. Un rôle seul ne suffit pas à autoriser une action.

## 3. Statut du compte

UserStatus contient exactement active, pending, inactive, suspended, archived. La valeur blocked n'existe pas dans l'Enum UserStatus : les blocages temporaires de sécurité/connexion sont des mécanismes distincts.

Les transitions de statut sont effectuées par UserManagementService et contrôlées par UserPolicy, rôle, permission et périmètre. Le soft delete est distinct de archived ; restauration d'un compte supprimé est Root-only et ne doit pas réactiver automatiquement les anciennes sessions/tokens.

## 4. Authentification et sessions

AuthenticationService gère les parcours login/logout, contrôle le statut et l'autorisation, trace l'historique et enregistre les sessions. AuthenticationSession conserve session_id, IP, user-agent, navigateur/appareil, authenticated_at, last_activity_at, expiration et révocation.

Plusieurs sessions Web actives par utilisateur sont permises. Une nouvelle connexion ne révoque pas automatiquement les sessions précédentes. SessionService distingue :
- révocation de la session courante ;
- révocation d'une session choisie ;
- révocation de toutes les sessions ;
- révocation des API tokens.

Les changements de mot de passe, email, rôle, affectation ou cycle de vie révoquent les accès selon la règle du workflow. Les modifications ordinaires du profil personnel ne révoquent pas toutes les sessions.

## 5. Appareils, historique et API tokens

KnownDevice conserve les appareils connus, leur empreinte, état de confiance, dernière activité et révocation. DeviceTrustService gère l'approbation/révocation de confiance et les notifications de sécurité.

LoginHistory et SecurityEvent conservent les événements d'authentification et de sécurité séparément de AuditEvent. Un appareil connu n'est pas une session active et la révocation de confiance n'est pas identique à la déconnexion.

ApiTokenService gère les tokens Sanctum, capacités disponibles, révocation, expiration/état et limite de tokens actifs. Les tokens sont révoqués lors des changements sensibles et à la suppression/suspension selon le workflow. Le token en clair n'est affiché qu'à sa création et son hash est conservé par Sanctum.

## 6. Invitations et gestion des utilisateurs

UserManagementService :
- création de user, cooperative_admin et super_admin selon l'acteur ;
- affectation super_admin à une coopérative ;
- modification du profil et des champs autorisés selon le rôle ;
- transitions active/inactive/suspended/archived ;
- suppression logique et restauration Root ;
- révocation des sessions/tokens et audit des changements.

Règles observées :
- Root peut créer super_admin sans coopérative, puis affecter celui-ci à une coopérative ; Root ne peut pas créer un autre super_admin_root ;
- super_admin peut créer/inviter cooperative_admin et user dans ses coopératives affectées ;
- cooperative_admin et user ne peuvent pas créer/inviter d'autres comptes ;
- cooperative_admin ne peut modifier que les champs de contact autorisés pour un utilisateur de sa coopérative ;
- super_admin ne peut pas administrer des comptes hors de ses affectations ;
- la contrainte super_admin_cooperative garantit une affectation unique par coopérative.

UserInvitationService crée des tokens aléatoires, ne conserve que le hash, contrôle la finalité (account_activation/root_manual_verification), l'expiration et l'usage unique, puis envoie l'invitation par notification email. Une modification d'adresse email déclenche une nouvelle vérification et révoque les anciens accès/invitations.

## 7. Profil personnel

Le self-service est disponible pour super_admin, cooperative_admin et user uniquement pour leur propre compte. super_admin_root est exclu. Les champs de rôle, statut, email, mot de passe et affectation coopérative restent dans les workflows dédiés.

Un écart Policy/service a été corrigé sur feature/Marketplace : UserPolicy autorisait super_admin mais UserProfileService le refusait. Le service et UserProfileControllerTest couvrent désormais super_admin, cooperative_admin et user. L'exécution locale du nouveau test reste à confirmer.

## 8. Customer

CustomerRegistrationService crée les comptes customer séparément des utilisateurs internes, applique le rate limiting et ne révèle pas si un email est déjà enregistré. CustomerEmailVerificationManager gère les tokens d'activation à usage unique.

CustomerProfileService et CustomerEmailChangeService gèrent le profil et le changement d'email du customer. La nouvelle adresse n'est pas considérée vérifiée avant validation du token ; les anciens accès sont révoqués après le changement effectif.

Les clients disposent de leurs propres routes localisées :
- login/register ;
- vérification email ;
- mot de passe oublié/réinitialisation ;
- profil personnel ;
- adresses via Localization ;
- panier/checkout/commandes via Sales/Orders ;
- documents et reçus via Finance.

Les rôles internes ne doivent pas accéder au parcours d'achat customer.

## 9. Politique de mot de passe et reset

PasswordPolicy :
- minimum 12 caractères ;
- maximum 128 ;
- majuscule, minuscule, chiffre et caractère spécial ;
- rejette les données personnelles identifiantes simples ;
- PasswordHistoryService interdit la réutilisation des cinq derniers mots de passe selon la règle configurée.

PasswordResetService :
- tokens aléatoires 32 bytes, hash SHA-256 stocké, expiration 30 minutes, usage unique ;
- flow customer séparé du flow interne ;
- révoque sessions et API tokens après reset ;
- audit atomique avec consommation du token et historique ;
- le reset doit remettre must_change_password à false.

### Correctif de sécurité Root — 7 décembre 2026

L'audit a découvert un mot de passe temporaire partagé et codé en dur dans PasswordPolicy et le workflow d'activation Root. Ce mécanisme est supprimé sur feature/Marketplace :
- activation Root génère désormais un secret aléatoire imprévisible et stocke uniquement son hash ;
- le compte reste marqué must_change_password ;
- le contrôleur Root demande à PasswordResetService de générer un token individuel à usage unique et d'envoyer un lien sécurisé par email ;
- si l'email échoue, le Root est redirigé vers la fiche du compte et peut renvoyer un lien ;
- après définition du nouveau mot de passe, PasswordResetService remet must_change_password à false.

Les tests Root et PasswordResetService ont été étendus. Ils doivent être exécutés localement ; ne pas réintroduire de mot de passe temporaire commun dans le code, les fixtures ou la documentation.

## 10. Affectations coopératives et contrats inter-domaines

| Domaine consommateur / fournisseur | Contrat ou liaison | Responsabilité |
|---|---|---|
| Cooperatives → Identity | CooperativeMemberAccessRevoker | Révoquer sessions et tokens des membres lorsque la coopérative devient indisponible |
| Identity → Cooperatives | CooperativeIdentityReference / CooperativeStatusReader / CooperativeNameReader | Vérifier la coopérative, son nom, son statut et les affectations |
| Identity → Localization | UserAddressOwnerGateway / UserAddressLifecycleManager | Propriétaire des adresses personnelles et cycle de vie |
| Identity → Audit | AuditWriter | Tracer authentification, sécurité, profil, invitations et cycle de vie |
| Identity → Media | relation profile_image / MediaPolicy | Média privé du profil |
| Identity → Inventory | InventoryStockAlertNotificationDispatcher / InventorySecurityReportNotificationDispatcher | Destinataires des alertes via contrats |
| Identity → Delivery | DeliveryCarrierAccountProvisioner | Provisionner le compte transporteur global |
| Identity → Shared | ActorContextProvider, SuperAdminCooperativeAssignmentReader, permission gates | Contexte d'acteur et périmètre partagé |

IdentityServiceProvider enregistre les bindings, policies, listeners et observers Identity. Il n'existe pas de service provider dédié à Notifications ; le centre notifications est dans app/Domains/Notifications.

## 11. Tests

L'arbre contient 76 fichiers de tests Identity :
- Authentication : sessions, login, device trust, lockout, tokens et historique ;
- Authorization : roles, permissions et policies ;
- Customer : inscription, vérification, profil et changement email ;
- Password : politique, historique, reset ;
- UserManagement : création, affectation, invitations, statuts et suppression ;
- SuperAdminRoot : espace Root, création, détail, statuts, tokens, réinitialisation ;
- Users : profil personnel et modèle.

L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 avant les correctifs récents du profil et de l'activation Root. Les tests ajoutés/modifiés dans cette passe doivent être réexécutés localement.

## 12. Écarts et contrôles ouverts

1. Recetter chaque rôle et chaque route directement par URL, middleware, Policy, Gate, service et périmètre de coopérative.
2. Vérifier les transitions de statut et les scénarios de suspension, archivage, suppression logique et restauration pour chaque rôle.
3. Vérifier les flux d'invitation après échec SMTP, renvoi, changement d'email, token expiré et token rejoué.
4. Vérifier le nouveau flux Root activation → reset link sur email réel, avec compte customer et compte interne, y compris mail failure/retry.
5. Vérifier que tous les workflows sensibles révoquent les sessions/tokens attendus et que les modifications de profil simples ne déconnectent pas inutilement.
6. Vérifier les limites de tokens API, abilities, expiration et affichage unique du secret.
7. Vérifier les routes localisées customer et les redirections fr/ar/en.
8. Vérifier les middlewares de session active, alerte de fin de session, 2-minute warning, trusted device et rate limiting.
9. Confirmer si MFA/2FA, SSO, passkeys, SCIM et délégation d'administration restent hors V1 ; aucune implémentation MFA complète n'est identifiée dans les fichiers audités.
10. Vérifier les liaisons Localization/Cooperatives/Media/Audit sur rollback transactionnel et suppression/restauration de propriétaire.
11. Vérifier le scan de toutes les migrations Identity et la cohérence MySQL vierge/rollback.
12. Les 124 fichiers PHP n'ont pas tous été relus ligne par ligne dans cette première passe ; la cartographie sera complétée sur les routes, Form Requests, listeners et vues restantes.

## 13. Références et épuration

- Ce rapport devient la cartographie d'implémentation Identity.
- ID-I-006-USER_STATUS_SPECIFICATION.md est la référence des statuts.
- ID-I-007-ROLE_PERMISSION_STANDARD.md est la référence de l'autorisation.
- ID-I-003-SESSION_STANDARD.md est la référence des sessions.
- USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md est la référence du profil personnel.
- ID-001.2.1-USER_STATUS_SPECIFICATION.md est conservé comme document historique supersédé.
- Les adresses, médias, coopératives, commandes, notifications et audits restent dans leurs domaines propriétaires.

Les règles détaillées ne doivent plus être recopiées intégralement dans chaque spécification. Aucune identité, session, invitation, affectation ou donnée utilisateur n'a été supprimée.


## 12. Concordance approfondie des rôles, comptes et sécurité — 7 décembre 2026

### Rôles et frontières

- Rôles actifs du produit : super_admin_root, super_admin, cooperative_admin, user, customer, delivery_carrier.
- `super_admin_root` gère globalement les comptes internes et customers, les statuts, l'affectation des super_admin, les sessions/tokens et le verrouillage d'urgence.
- `super_admin` est limité aux coopératives affectées ; peut créer/inviter cooperative_admin et user dans son périmètre, modifier les users de son périmètre et gérer leur accès selon Policy. Il ne peut pas créer un autre super_admin ni affecter un super_admin.
- `cooperative_admin` peut consulter les comptes `user` de sa coopérative, modifier uniquement leur email/téléphone et déclencher un reset par lien sécurisé. Il ne peut ni créer/inviter, ni gérer les statuts, rôles, affectations ou adresses personnelles de tiers, ni accéder aux autres coopératives. Voir l'addendum de liaisons et le standard ID-I-007 pour la règle complète.
- `user` n'a aucun accès à la gestion d'autres comptes ; self-service uniquement.
- `customer` possède son propre profil, carnet d'adresses, email, sessions, appareils, tokens si autorisés, commandes et achats ; les rôles internes ne passent pas par le checkout.
- `delivery_carrier` est créé via DeliveryCarrierManagementController, qui crée ensemble le User et l'enregistrement DeliveryCarrier global. Le chemin générique Root UserManagement ne doit pas créer un rôle carrier orphelin.

### Correctif de cohérence transporteur

L'audit a trouvé que Root UserManagementController affichait `delivery_carrier` et UserManagementService acceptait ce rôle, mais cette voie ne créait pas le modèle DeliveryCarrier. Le compte résultant ne pouvait donc pas accéder aux missions (DeliveryMissionController exige un DeliveryCarrier actif rattaché au user). Correctif publié : suppression de `delivery_carrier` de la liste générique et du service générique ; le test Root est remplacé par un test de refus et d'absence de compte. La création opérationnelle passe exclusivement par DeliveryCarrierManagementController/DeliveryCarrierAccountProvisioner, qui crée le User et DeliveryCarrier dans la même transaction. Test local à exécuter.

### Cycle de vie User

- Enum UserStatus : active, pending, inactive, suspended, archived ; aucun statut `blocked`. Les lockouts et emergency_locked_at sont des états de sécurité distincts.
- Les comptes créés par UserManagement commencent pending et reçoivent une invitation à token hashé, durée 60 minutes, usage unique et révocation des anciennes invitations.
- Root activateAndVerify génère un mot de passe aléatoire, marque l'email vérifié/must_change_password et le contrôleur envoie un lien de reset individuel ; aucun mot de passe partagé n'est utilisé.
- Password reset : token aléatoire hashé, expiration 30 minutes, invalidation des précédents, contrôle du statut/role et révocation des sessions/tokens selon le workflow.
- Politique mot de passe : 12–128 caractères, complexité et données personnelles exclues ; les cinq anciens mots de passe sont contrôlés et archivés sous forme de hash.
- Deactivation/suspension/archivage et suppression logique sont distincts ; la restauration d'un User ne réactive jamais une ancienne session ou un ancien token.

### Authentification, sessions et appareils

- Plusieurs sessions Web actives sont autorisées ; une nouvelle connexion ne révoque pas les précédentes. Logout courant, révocation individuelle, logout everywhere et révocation des tokens API sont des actions distinctes.
- Inactivité : Root 15 min ; super_admin/cooperative_admin 30 min ; user/customer 60 min ; delivery_carrier retombe à 60 min. L'avertissement UI s'affiche 120 secondes avant expiration et propose extension.
- Échecs login : 5 par email, 30 par IP, 5 par couple IP/email sur 15 minutes. Emergency lock Root révoque sessions et tokens et nécessite une libération explicite.
- Device trust : maximum 5 appareils trusted, période pending 24 h, révocation d'un appareil révoque ses sessions et notifie l'utilisateur.
- API tokens Sanctum ont un cycle distinct des sessions Web ; expiration/limite/révocation sont contrôlées par ApiTokenService. Les secrets bruts ne sont pas stockés dans l'audit.

### Self-service et adresses

- UserProfileController/Policy : super_admin, cooperative_admin, user peuvent éditer leur propre profil seulement ; Root est exclu de cette route. Le service refuse les champs role/status/email/cooperative_id/password.
- Root a un écran séparé pour sa propre adresse et peut modifier l'adresse d'un compte cible via la route Root ; les adresses restent la propriété de Localization.
- CustomerProfileController gère profil, locale, photo, adresses et demande de changement email. Le changement d'email exige le mot de passe actuel, token 30 min, conserve l'ancienne adresse jusqu'à vérification et révoque les sessions après validation.
- Les notifications d'email changée utilisent un attribut de langue propre, sans collision avec Notification::$locale.

### Audit documentaire et doublons

- 124 fichiers PHP Identity et 76 fichiers de tests dans l'arbre courant ; les migrations Identity sont principalement sous database/migrations, et les contrôleurs Root sont sous Identity/SuperAdminRoot même lorsqu'ils administrent d'autres domaines.
- `ID-I-010-USER_MIGRATION_SPECIFICATION.md` est la référence actuelle de la migration users. Les anciennes spécifications ID-I-001.1 et users/ID-001.4 sont marquées historiques, car elles répètent le contrat et/ou contiennent des champs/normes obsolètes.
- ID-I-006 reste la source normative UserStatus ; users/ID-001.2.1 est déjà historique. ID-I-002/003 restent standards Authentication/Session distincts ; ne pas fusionner les règles API Token dans les sessions Web.
- Les deux UserManagementControllers (Root et back-office super_admin) restent séparés pour leurs périmètres et vues, mais partagent une logique de validation proche. Candidate : extraire des FormRequests/DTO communs, pas fusionner les contrôleurs.

### Contrôles ouverts

1. Tester les migrations/rollback Identity sur MySQL réel, les contraintes des appareils/sessions, password history et la concurrence invitations/reset.
2. Tester la remise de mot de passe transporteur hors bande et imposer le changement au premier login.
3. La rétention Identity est détaillée dans la section 14 : seule la purge des API tokens expirés est actuellement planifiée ; les autres historiques et jetons temporaires nécessitent une décision de conservation et une implémentation dédiée.
4. Correctif réalisé le 7 décembre : si l'envoi du mail de reset échoue, PasswordResetService invalide le jeton nouvellement créé et lève PasswordResetDeliveryException ; le contrôleur conserve une réponse générique. PasswordResetServiceTest et PasswordHistoryServiceTest sont rapportés verts localement par l'utilisateur.
5. Recetter les parcours e-mail/reset sur le transport Mail de production et vérifier les liens localisés.


## Addendum d'audit approfondi — 7 décembre 2026

### Inventaire et modèle User

- 124 fichiers PHP dans app/Domains/Identity et 76 fichiers de tests sous tests/.../Domains/Identity.
- User étend BaseModel et utilise Authenticatable, Authorizable, HasApiTokens, HasAuthorization, HasFactory, Notifiable et SoftDeletes. Il ne dérive pas de BaseAuthenticatable ; l'ULID est fourni par BaseModel.
- Champs fillable : first_name, last_name, display_name, email, telephone, password, status, locale, timezone, cooperative_id. Password est cast hashed ; password/remember_token sont hidden.
- UserStatus comporte exactement active, pending, inactive, suspended, archived. emergency_locked_at est un verrou de sécurité distinct. blocked n'est pas un statut.
- UserObserver interdit le changement de statut et la suppression du compte super_admin_root.

### Authentification, sessions et appareils

- AuthenticationService vérifie IP lock avant account lock, puis l'état du compte, email vérifié et emergency lock. Les limites de RateLimiter sont 5 échecs par email, 30 par IP et 5 par couple IP/email, avec fenêtre de 15 minutes.
- Plusieurs sessions Web actives sont permises. Inactivité serveur : 15 minutes Root, 30 minutes super_admin/cooperative_admin, 60 minutes user/customer et autres rôles. Le cookie navigateur n'est pas la source de vérité de l'expiration.
- SessionService crée une session sans révoquer les précédentes ; les révocations ciblent session, autres sessions, toutes les sessions ou sessions+tokens et écrivent LoginHistory/Audit.
- DeviceTrustService limite à 5 appareils Trusted ; le premier appareil avec preuve est Trusted, les suivants Pending pendant 24 h. Les appareils Pending peuvent être promus à expiration si une place est libre ; le remplacement d'un appareil Trusted révoque ses sessions. Révoquer la confiance n'est pas la même action que supprimer une session manuellement.
- Le verrou d'urgence Root révoque toutes les sessions et tous les tokens. Sa levée ne réactive aucun credential historique.
- LoginHistory est append-only ; les SecurityEvent sont distincts de l'Audit général.

### Passwords et tokens API

- PasswordPolicy : 12 à 128 caractères, au moins une majuscule, une minuscule, un chiffre et un caractère spécial ; refuse les éléments personnels du User.
- PasswordHistoryService interdit le mot de passe courant et les cinq derniers hashes.
- Changement de mot de passe révoque sessions Web et API tokens.
- API tokens Sanctum : quotas actifs Root 10, super_admin 5, cooperative_admin 5, user 3 ; customer et delivery_carrier ont un quota 0. Expiration 90 jours, conservation 90 jours après expiration avant purge auditée. Le secret brut n'est montré qu'à la création ; seules les permissions actives du compte peuvent être demandées.
- La création d'un token pour un autre utilisateur est Root-only et cible un compte interne consultable ; les tokens restent la propriété du compte cible.

### Cycle de vie et gestion des comptes

- UserManagementService n'autorise la création qu'à Root et super_admin. Root peut créer super_admin/cooperative_admin/user ; super_admin ne peut créer que cooperative_admin/user dans une coopérative affectée. Toute création démarre pending, non vérifiée, avec un secret aléatoire non communiqué ; UserInvitationService envoie une invitation à usage unique (60 minutes).
- `cooperative_admin` : consultation des comptes `user` de sa coopérative, édition limitée à email/téléphone et déclenchement du reset par lien sécurisé ; aucun accès inter-coopératives, création/invitation, gestion des statuts/rôles/affectations ou édition d'adresse personnelle de tiers. Cette décision est implémentée dans Policy, contrôleur, permissions, vues et tests ; l'ancien conflit de concordance est résolu.
- Root dispose du workflow activate-and-verify client distinct. Les restaurations révoquent les anciens sessions/tokens et ne les réactivent jamais.
- Deux UserManagementControllers (Root et back-office) gardent des vues/périmètres séparés mais dupliquent des validations ; extraction future de FormRequests/DTO communs possible après tests.
- Customer s'inscrit lui-même : statut pending, token email hashé, validité 24 h, réponse publique générique pour éviter l'énumération. Le renvoi est limité à 5 requêtes/heure puis blocage d'une heure.
- CustomerProfileService et CustomerEmailChangeService sont des workflows distincts ; changement d'email après confirmation du mot de passe, vérification de la nouvelle adresse, invalidation de l'ancien accès selon le service.
- Le compte transporteur est provisionné via Identity par Root, actif/vérifié avec must_change_password=true ; le mot de passe temporaire est remis hors bande par le formulaire Root, sans reset-link automatique dans ce flux.

### Autorisation, audit et liaisons

- AuthorizationServiceProvider enregistre UserPolicy ; PermissionGateServiceProvider applique le fallback seulement aux abilities génériques sans arguments, jamais à une Policy ressource.
- Identity lie ActorAuthorizer/ActorContextProvider, CooperativeMemberAccessRevoker, UserAddressOwnerGateway, DeliveryCarrierAccountProvisioner, affectation super_admin, dispatchers Inventory et listener CooperativeCreatedV1.
- Le self-service de profil interne est limité à super_admin, cooperative_admin et user sur le compte courant ; Root est exclu. Customer a son propre service/contrôleur.
- Les migrations Identity sont dans database/migrations ; le domaine Identity ne charge pas ses migrations par provider dédié, contrairement à certains domaines Marketplace.

### Nettoyage documentaire et risques

Les références normatives actuelles sont ID-I-002 Authentication, ID-I-003 Session, ID-I-006 UserStatus, ID-I-007 Authorization, ID-I-008 API Token et ID-I-010 User migration. ID-I-001.1 et users/ID-001.4 sont archives de migration ; users/ID-001.2.1 est archive de statut. Les spécifications User/Model/Authentication historiques sont annotées ci-dessous. Ne pas recopier les règles détaillées dans plusieurs fichiers.

Le périmètre cooperative_admin est résolu et documenté dans ID-I-007. Contrôles encore ouverts : tests MySQL migrations/uniqueness et concurrence invitations/reset ; invalidation du token si l'envoi du reset échoue ; rétention sessions/login history/devices/security events ; remise hors bande transporteur ; recensement des écritures User par les autres domaines ; QA UI de chaque rôle. Aucun code utilisateur ni credential n'a été supprimé dans cette passe.


## Addendum de réconciliation finale — droits cooperative_admin — 7 décembre 2026

Les paragraphes 186, 228–229 et 265, ainsi que la liste des contrôles ouverts correspondante, sont des constats historiques qui ont été résolus après l'audit. Ils ne décrivent plus l'état de la branche active.

Décision validée : `cooperative_admin` peut consulter les comptes `user` de sa propre coopérative, modifier uniquement leur email et leur téléphone et déclencher l'envoi d'un lien sécurisé de réinitialisation du mot de passe. Le titulaire du compte définit lui-même son nouveau mot de passe. L'accès aux autres coopératives est interdit. La création et l'invitation de comptes, l'édition des adresses personnelles de tiers, les changements de rôle/statut/affectation et la suppression restent interdits.

La matrice attribue à `cooperative_admin` `users.view`, `users.update` et `users.password_reset`, mais ni `users.create` ni `users.invite`. La Policy limite la cible aux comptes `user` et contrôle la coopérative. Le contrôleur n'accepte que les champs de contact pour ce rôle ; le contrôleur d'adresse refuse explicitement l'édition d'une adresse de tiers par cooperative_admin. Le lien de reset est envoyé via PasswordResetService ; aucun mot de passe n'est exposé à l'administrateur.

Les tests Feature couvrent la consultation intra-coopérative et le refus inter-coopératif, l'édition email/téléphone, le refus de modification d'adresse et l'envoi/refus du reset. L'utilisateur confirme les tests ciblés verts localement le 7 décembre 2026. Ce rapport distant n'a pas exécuté Artisan.


## Addendum de liaisons et cycle de sécurité — 7 décembre 2026

### Contrats inter-domaines vérifiés

- Identity fournit l'implémentation de `Localization\Contracts\UserAddressOwnerGateway` via `IdentityServiceProvider` → `IdentityUserAddressOwnerGateway`. Localization conserve la propriété des adresses et de `AddressService` ; Identity résout le propriétaire User, construit `UserAddressOwnerData` et délègue la décision à `Localization\Policies\AddressPolicy`.
- Identity fournit l'implémentation de `Cooperatives\Contracts\CooperativeMemberAccessRevoker` via `IdentityServiceProvider` → `CooperativeMemberAccessRevokerService`. Cooperatives décide quand révoquer (sortie de statut actif/suppression) ; Identity possède sessions et API tokens et exécute la révocation.
- Cooperatives appelle `Localization\Contracts\CooperativeAddressManager` pour les adresses. Identity ne crée pas directement les adresses ; les opérations de propriétaire restent dans Localization.
- Identity consomme `CooperativeCreatedV1` pour affecter le créateur super_admin ; la table d'affectation reste propriété Identity.

### Changement d'e-mail Customer

`CustomerEmailChangeService` exige le mot de passe courant, normalise l'adresse, vérifie l'unicité y compris les comptes soft-deleted, révoque les demandes précédentes et crée un token hashé valable 30 minutes. La notification de vérification est envoyée à la nouvelle adresse par Mail uniquement. À la confirmation, le service verrouille User puis la demande, vérifie token/expiration/usage/éligibilité, change l'e-mail, consomme la demande, révoque les autres demandes, révoque sessions et tokens dans la transaction et écrit `identity.customer.email_changed`. L'ancienne adresse reçoit ensuite une notification de sécurité Mail ; un échec de cette notification ne réannule pas le changement confirmé.

Le contrôleur de vérification est une route publique limitée par `throttle:10,1`. Les tests `CustomerEmailChangeTest` couvrent mot de passe courant, adresse déjà utilisée, révocation d'un ancien lien, expiration, usage unique, révocation de toutes les sessions/tokens et événement Audit.

### Reset de mot de passe

`PasswordResetService` sépare le flux customer du flux interne, stocke uniquement SHA-256 du token, révoque les précédents, applique 30 minutes et usage unique. Le reset consomme le token, applique PasswordPolicy/PasswordHistory, modifie le hash, révoque sessions et API tokens et écrit `identity.password.reset` dans la transaction. Le mail du lien est envoyé après la transaction de création du token.

**Correction de fiabilité — 7 décembre 2026 :** `createToken()` calcule le hash du token créé, tente l'envoi Mail après la transaction, puis marque uniquement ce token comme utilisé si l'envoi lève une exception. Le service lève `PasswordResetDeliveryException` en conservant l'exception transport comme cause. Le contrôleur journalise l'incident sans adresse e-mail ni token et retourne le même message générique que pour un compte inconnu. Le token brut n'est jamais stocké ; l'invalidation cible conjointement l'utilisateur, le hash et un token encore inutilisé. Les tests couvrent l'invalidation du token et la réponse générique Customer. Les redirections Customer conservent explicitement le paramètre `locale`. Exécution locale des tests et Pint à confirmer.

### Limites de preuve

Les tests CustomerEmailChange présents couvrent les comportements cités. Le test local ciblé de gestion des utilisateurs est rapporté vert par l'utilisateur ; ce rapport d'audit GitHub n'exécute pas Artisan. Les tests MySQL réels, la remise mail via le transport de production et la recette UI restent des vérifications séparées.


### Audit complémentaire — parcours HTTP de réinitialisation

- Les flux internes et Customer sont séparés par les noms de routes ; Customer utilise les routes localisées `{locale}/customer/password/*`, tandis que le flux interne utilise `/password/*`.
- Les formulaires de demande sont limités à 5 requêtes/minute ; les soumissions de reset à 10 requêtes/minute. Les requêtes valident le format e-mail, le token, le mot de passe et sa confirmation.
- Le contrôleur retourne un message générique lorsque l'adresse n'existe pas ou ne correspond pas au flux demandé. Les notifications internes restent en français ; les notifications Customer utilisent les traductions fr/ar/en.
- Le transport Mail de production et les liens générés derrière le domaine public/configuration `app.password_reset_url` ne peuvent pas être validés par la lecture du code ; recette SMTP et vérification des URL déployées restent nécessaires. Vérifier en environnement déployé `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `APP_URL` et `PASSWORD_RESET_URL` sans exposer leurs secrets dans les journaux ou la documentation.
- Les échecs de livraison sont désormais absorbés au niveau HTTP avec une réponse générique ; les journaux ne contiennent que les classes d'exception, pas l'adresse, le token ou le lien.


### Contrôle des livraisons e-mail et des liens publics

- [x] Invalider le jeton si la notification Mail échoue.
- [x] Distinguer l'échec de livraison avec `PasswordResetDeliveryException` et préserver l'exception transport comme cause.
- [x] Conserver une réponse HTTP générique sur le formulaire Customer, même lorsque la livraison échoue.
- [x] Ne journaliser ni l'adresse e-mail, ni le jeton, ni l'URL de réinitialisation.
- [x] Préserver la locale dans les redirections Customer après demande et après réinitialisation.
- [ ] Recetter le transport SMTP réel en environnement de préproduction/production et vérifier la réception effective.
- [ ] Vérifier que `PASSWORD_RESET_URL` pointe vers le domaine HTTPS public et que les liens Customer/internal ouvrent les formulaires correspondants dans les trois locales.

## 14. Audit rétention, purge et conservation — 7 décembre 2026

### État observé dans le code de feature/Marketplace

| Donnée | État et comportement vérifiés | Purge planifiée identifiée |
|---|---|---|
| API tokens Sanctum | `ApiTokenService::pruneExpiredTokens()` supprime les tokens dont `expires_at` remonte à au moins 90 jours. Un événement Audit est écrit avant suppression. La révocation seule ne raccourcit pas la conservation. | Oui, `identity:tokens:prune-expired`, chaque jour. |
| Sessions Web | `AuthenticationSession` utilise SoftDeletes ; la révocation est conservée avec son motif et une entrée LoginHistory/Audit. Aucun service de purge des sessions révoquées/inactives n'a été identifié. | Non identifiée. |
| Historique de connexion | `LoginHistory` est append-only dans le modèle. La migration MySQL installe des triggers empêchant UPDATE et DELETE. Aucune stratégie d'archivage/partitionnement ou rétention n'a été identifiée. | Non ; suppression directe bloquée par conception. |
| Appareils connus | `KnownDevice` conserve état, hash de preuve, dates de confiance/révocation et liens vers sessions. La FK `authentication_sessions.known_device_id` utilise `restrictOnDelete`. Aucun nettoyage des appareils révoqués/inactifs n'a été identifié. | Non identifiée. |
| Événements de sécurité | `SecurityEvent` conserve les événements et métadonnées assainies. Aucune politique de durée, archivage ou purge n'a été identifiée. | Non identifiée. |
| Jetons de réinitialisation | `password_reset_tokens` contient `expires_at`, `used_at` et un hash ; PasswordResetService invalide les anciens jetons, mais aucun nettoyage planifié des lignes expirées/consommées n'a été identifié. | Non identifiée. |
| Vérification email customer | `customer_email_verifications` contient expiration, usage et révocation ; les flux invalident les demandes précédentes, mais aucune purge planifiée n'a été identifiée. | Non identifiée. |
| Changement email customer | `customer_email_change_requests` contient expiration, usage et révocation ; les flux invalident les demandes précédentes, mais aucune purge planifiée n'a été identifiée. | Non identifiée. |
| Invitations internes | `UserInvitationService` émet un token hashé de 32 bytes, valide 60 minutes, révoque les invitations précédentes et révoque le nouveau jeton si l'email échoue. La validation vérifie expiration, usage et révocation ; aucune commande de purge dédiée n'a été identifiée. | Non identifiée. |

### Contraintes techniques à respecter

- Ne pas appliquer un `DELETE` global aux sessions : les lignes sont liées à l'historique de connexion, aux appareils connus et à des événements d'audit.
- La FK des sessions vers `known_devices` est restrictive. Un appareil ne peut pas être supprimé tant que des sessions le référencent.
- L'historique LoginHistory est append-only à trois niveaux : modèle Eloquent, trigger MySQL de protection UPDATE/DELETE et intention de conservation documentée. Une purge SQL naïve échouerait sur MySQL et violerait le contrat actuel.
- Les SecurityEvent et AuditEvent ne sont pas interchangeables. Une règle de purge de l'un ne doit pas supprimer l'autre.
- Les jetons temporaires expirés/consommés peuvent être candidats à une purge ciblée, mais la durée de conservation, la traçabilité et les dépendances doivent être définies avant l'implémentation.
- Le scheduler actuel planifie la purge API tokens quotidiennement et la promotion des appareils pending chaque minute. La promotion pending n'est pas une purge.

### Décisions métier encore nécessaires

Les catégories suivantes restent à arbitrer avant toute purge supplémentaire :
1. sessions révoquées mais non soft-deleted ;
2. login histories (y compris les tentatives échouées liées à une adresse email inconnue) ;
3. appareils non trusted sans revoked_at ;
4. security events.
Les reset tokens, vérifications/changements d'email, invitations, sessions déjà soft-deleted et appareils explicitement révoqués sont désormais couverts par la politique technique de la section 15.

La durée des API tokens est déjà fixée à 90 jours après expiration et ne doit pas être modifiée implicitement par cette décision.

### Ordre d'implémentation recommandé

1. Décider les durées de conservation et les obligations d'archivage/export pour les quatre catégories encore ouvertes ci-dessus.
2. Pour LoginHistory, décider explicitement si la conservation append-only est permanente ou si une archive froide/partitionnée est autorisée ; ne pas retirer les triggers sans décision et tests MySQL dédiés.
3. Toute extension de purge doit préserver les transactions, les dépendances FK, la chaîne Audit et les garanties d'idempotence.

### Conclusion de cette passe

La purge des API tokens expirés est implémentée et planifiée (commande testée et présence au scheduler couvertes par `PruneExpiredApiTokensCommandTest`). Les invitations internes sont à durée de validité 60 minutes et les échecs de livraison révoquent le lien ; aucune purge de leurs anciennes lignes n'est planifiée. Les autres catégories sont conservées sans purge automatique identifiée. Il s'agit d'un écart de gouvernance/rétention, pas d'une preuve que les données sont supprimées prématurément. Aucune donnée utilisateur ou historique n'a été supprimé pendant cet audit.


## 15. Mise en œuvre de la rétention technique — 7 décembre 2026

### Politique technique appliquée

Le sous-ensemble dont la suppression ne détruit pas l'historique de sécurité a maintenant une politique explicite et une commande dédiée :

| Donnée | Règle implémentée | Traitement |
|---|---|---|
| Reset tokens | 30 jours après expiration ou consommation | Suppression définitive par lots |
| Vérifications email Customer | 30 jours après expiration, consommation ou révocation | Suppression définitive par lots |
| Demandes de changement email | 30 jours après expiration, consommation ou révocation | Suppression définitive par lots |
| Invitations internes | 30 jours après expiration, consommation ou révocation | Suppression définitive par lots |
| Sessions Web | 90 jours après soft delete uniquement | Suppression physique ; les lignes LoginHistory restent et leur FK devient NULL via la contrainte existante |
| Appareils connus révoqués | 90 jours après révocation, uniquement sans aucune session référençante | Suppression définitive après le nettoyage des sessions éligibles |
| API tokens | Règle existante : 90 jours après expiration | Commande dédiée inchangée |
| LoginHistory | Append-only, conservation inchangée | Aucune suppression |
| SecurityEvent | Conservation inchangée faute de durée métier validée | Aucune suppression |

### Implémentation

- IdentityRetentionService applique les seuils ci-dessus, traite les lignes par lots keyset (chunkById) et peut être relancé sans effet sur les lignes déjà supprimées.
- PruneIdentityRetentionRecords expose identity:retention:prune.
- Le scheduler lance cette commande chaque jour à 01:00 avec withoutOverlapping.
- Un événement agrégé identity.retention.records_purged enregistre les volumes par table et les seuils appliqués. Aucun token, hash, adresse email ou contenu de session n'est placé dans cet événement. Les suppressions et l'écriture de cet événement sont exécutées dans la même transaction ; un échec Audit annule la purge.
- Les appareils ne sont supprimés qu'après disparition de toutes leurs sessions référentes ; la FK restrictive reste en place.
- Les sessions révoquées mais non soft-deleted ne sont pas purgées par cette commande.
- Les tables LoginHistory et SecurityEvent ne sont jamais ciblées par la commande.

### Tests et vérifications restantes

IdentityRetentionServiceTest couvre la frontière des 30 jours pour les quatre catégories de jetons temporaires, la frontière des sessions soft-deleted, la dépendance FK des appareils, la conservation de LoginHistory/SecurityEvent, la conservation des lignes récentes et le rollback de la purge lorsque l'écriture Audit échoue. Les tests doivent être exécutés localement sur SQLite et MySQL ; les triggers append-only LoginHistory rendent particulièrement importante la recette MySQL.

La politique de conservation de LoginHistory et SecurityEvent reste une décision de gouvernance distincte. En attendant, le comportement est conservateur : conservation sans purge automatique. La purge des API tokens reste indépendante.

### Commandes de validation locale

- php artisan test tests/Feature/Domains/Identity/Retention/IdentityRetentionServiceTest.php
- php artisan test tests/Feature/Domains/Identity/Authentication/Console/PruneExpiredApiTokensCommandTest.php
- php artisan schedule:list
- php artisan test tests/Feature/Domains/Identity

Cette passe distante n'a pas exécuté Artisan ni modifié les données de la base locale.

## Addendum — isolation des tests Password Reset et lecture des journaux — 7 décembre 2026

Le journal de test du 7 décembre montrait deux avertissements `PasswordResetDeliveryException` dont la cause précédente était `Mockery\\Exception\\BadMethodCallException`, puis un avertissement dont la cause était une `RuntimeException` contrôlée.

Analyse du code :
- Les deux traces Mockery provenaient de tests de service qui appelaient `PasswordResetService::createToken()` sans neutraliser le canal de notification. Ces tests vérifient les règles de jeton et de mot de passe, pas la disponibilité SMTP.
- `tests/Framework/Domains/Identity/Password/Services/PasswordResetServiceTest.php` utilise désormais `Notification::fake()` dans son `setUp()` pour isoler ces tests du transport mail.
- Le test dédié d'échec de livraison reste dans `tests/Feature/Domains/Identity/Password/Services/PasswordResetServiceTest.php` et remplace explicitement le canal mail par un transport qui lève une `RuntimeException`. Il vérifie que le jeton créé est immédiatement invalidé et que la réponse client reste générique.

Les traces `RuntimeException` d'authentification et de livraison mail restent des scénarios d'échec contrôlés par les tests. Les logs historiques ne sont pas réécrits ; les prochaines exécutions permettront de vérifier la disparition des deux causes Mockery.


## 20.75 — Durcissement des droits cooperative_admin — 2026-12-08

La Policy courante sur `feature/Marketplace` réserve l'annuaire (`viewAny`) à `super_admin_root` et `super_admin`. Le `cooperative_admin` ne peut pas ouvrir l'annuaire, même avec `users.view`; il peut uniquement consulter une fiche d'un compte ayant le rôle opérationnel `user` dans sa propre coopérative, si cette fiche lui est présentée par un parcours autorisé.

La Policy refuse également toute modification de la fiche d'un tiers par `cooperative_admin`, y compris un compte `user` de sa coopérative. Les droits self-service du compte courant restent séparés et ne donnent pas de droits sur d'autres utilisateurs.

L'envoi d'un lien de réinitialisation demeure autorisé aux administrateurs dans leur périmètre avec `users.password_reset`. Cette permission est distincte de `users.invite` ; le test de Policy utilise désormais la bonne permission.

Régressions couvertes dans `tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyTest.php` : refus de `viewAny` et `update` pour cooperative_admin, et autorisation/refus du reset selon permission et périmètre. Les commits de code sont publiés ; tests locaux à exécuter avant clôture.


## Rectification fonctionnelle — consultation des utilisateurs par cooperative_admin — 8 décembre 2026

La règle validée est que `cooperative_admin` peut consulter les comptes ayant le rôle opérationnel `user` de sa propre coopérative. En conséquence :

- `viewAny` est autorisé à `cooperative_admin` avec `users.view` ; il ouvre uniquement la liste filtrée par la coopérative de l'acteur.
- `UserManagementController::index` applique le filtre `cooperative_id = actor.cooperative_id` et limite les résultats aux comptes de rôle `user` pour ce rôle. Ce filtrage serveur est obligatoire, y compris lorsque l'utilisateur modifie les paramètres de recherche ou les filtres URL.
- `view` autorise une fiche individuelle uniquement si la cible est un compte `user` de la même coopérative et si `users.view` est présent. Une cible d'une autre coopérative ou d'un autre rôle est refusée.
- La consultation n'accorde pas la modification d'une fiche de tiers : `update` reste refusé au `cooperative_admin`. Les actions de reset restent séparées et nécessitent `users.password_reset`.
- Le self-service du compte courant reste distinct de la gestion des autres utilisateurs.

Cet addendum remplace les rectifications du 8 décembre qui interdisaient `viewAny` au `cooperative_admin`. Il ne modifie pas les droits de création, d'invitation, de changement de rôle/statut ou d'affectation.

Test Policy de référence : `UserPolicyTest::test_cooperative_admin_can_view_users_only_in_own_cooperative`. L'exécution PHPUnit locale reste à confirmer.


## Addendum — validation du mot de passe générique de première connexion — 10 décembre 2026

L'audit du parcours Root « activer et vérifier avec genPass » a identifié un écart : le secret IDENTITY_GENERIC_FIRST_LOGIN_PASSWORD était affecté au compte sans validation structurelle via PasswordPolicy et sans contrôle de non-réutilisation dans l'historique individuel du compte.

Correction appliquée dans UserManagementService::activateAndVerifyUser :
- Le secret générique est validé selon la politique de mot de passe avant toute mutation du compte.
- Le service vérifie qu'il ne correspond ni au mot de passe courant ni à l'un des cinq mots de passe précédents.
- Un secret invalide ou déjà utilisé provoque une DomainException, traitée par le contrôleur comme un refus métier ; l'activation et la vérification sont annulées par la transaction.
- Le flux de génération du mot de passe aléatoire avec lien de réinitialisation n'est pas modifié.

Régressions ajoutées dans UserManagementControllerTest : secret générique trop faible et secret présent dans l'historique. Le test positif existant continue de couvrir le parcours sans notification email.

À vérifier avant déploiement : définir IDENTITY_GENERIC_FIRST_LOGIN_PASSWORD dans l'environnement de production, utiliser un secret conforme à la politique et propre à l'environnement, puis lancer la suite ciblée. Le secret ne doit jamais être commité dans le dépôt ni inscrit dans les journaux.

Commande : php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php
