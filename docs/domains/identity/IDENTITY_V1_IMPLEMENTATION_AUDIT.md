# Identity V1 — audit d'implémentation et de liaisons

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : première cartographie de 123 fichiers PHP Identity et 75 fichiers de tests ; revue exhaustive de chaque route, Form Request, notification et migration à poursuivre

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

L'arbre contient 75 fichiers de tests Identity :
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
12. Les 123 fichiers PHP n'ont pas tous été relus ligne par ligne dans cette première passe ; la cartographie sera complétée sur les routes, Form Requests, listeners et vues restantes.

## 13. Références et épuration

- Ce rapport devient la cartographie d'implémentation Identity.
- ID-I-006-USER_STATUS_SPECIFICATION.md est la référence des statuts.
- ID-I-007-ROLE_PERMISSION_STANDARD.md est la référence de l'autorisation.
- ID-I-003-SESSION_STANDARD.md est la référence des sessions.
- USR_PROFILE_SELF_SERVICE_NOTIFICATIONS_V1.md est la référence du profil personnel.
- ID-001.2.1-USER_STATUS_SPECIFICATION.md est conservé comme document historique supersédé.
- Les adresses, médias, coopératives, commandes, notifications et audits restent dans leurs domaines propriétaires.

Les règles détaillées ne doivent plus être recopiées intégralement dans chaque spécification. Aucune identité, session, invitation, affectation ou donnée utilisateur n'a été supprimée.
