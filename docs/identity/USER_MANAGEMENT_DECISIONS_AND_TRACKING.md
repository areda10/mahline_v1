# MAHLINE V7.0 — Cahier de décisions et plan de suivi
## Domaine Identity — User Management, Authentication, Security, API & Privacy

- **Version :** 4.0
- **Dernière mise à jour :** 7 décembre 2026
- **Branche de travail auditée :** `feature/Marketplace`
- **Dépôt :** `areda10/mahline_v1`
- **Statut :** décisions fonctionnelles validées ; implémentation à auditer
- **Méthode :** clarification question par question avant toute modification du code

> Ce document est le registre vivant des décisions prises pendant l'audit. Il distingue les règles validées des tâches restant à réaliser. Toute nouvelle décision validée doit être ajoutée ici et commitée sur la branche active `feature/Marketplace`.

---

## Décision V1 complémentaire — 17 novembre 2026

La règle ci-dessous est prioritaire sur toute formulation antérieure de ce document qui autoriserait super_admin à créer le premier cooperative_admin, créer des comptes user, changer les rôles ou transférer des comptes. Le CRUD administratif des comptes internes est réservé à `super_admin_root`. Les rôles inférieurs disposent uniquement des droits de fiche, de consultation, d'invitation et de statut décrits explicitement dans les sections actualisées.

## 1. Objectif et règles de suivi

Ce document sert à :
- conserver une référence unique des règles métier ;
- préparer l'implémentation sans ambiguïté ;
- identifier les migrations, services, policies, contrôleurs, routes, notifications et interfaces à auditer ;
- établir les tests unitaires, fonctionnels et HTTP nécessaires ;
- suivre les tâches jusqu'à leur validation.

**Aucune modification de code ne doit être faite avant l'audit des fichiers réels concernés et la présentation des changements proposés.** Les décisions déjà validées ne doivent pas être modifiées silencieusement.

Pour chaque tâche, conserver : identifiant, composant/fichier, décision de référence, état, tests associés, résultat/preuve et commit.

États de suivi recommandés : `À auditer`, `À faire`, `En cours`, `Bloqué`, `Testé`, `Validé`.

## 2. Rôles et statuts

### Rôles
- `super_admin_root`
- `super_admin`
- `cooperative_admin`
- `user`

Le rôle principal est unique par utilisateur. Les affectations de coopératives d'un `super_admin` sont gérées séparément. Il ne peut exister qu'un seul `super_admin_root` : aucun autre compte de ce rôle ne peut être créé ou attribué.

### Statuts
- `active`
- `pending`
- `inactive`
- `suspended`
- `archived`

Le verrouillage de sécurité est indépendant du statut métier.

## 3. Profil, adresse e-mail et rôles

### Modification du profil
- Tous les utilisateurs peuvent modifier leur propre profil.
- `super_admin_root` peut modifier les fiches de tous les comptes internes gérés.
- `super_admin` peut modifier uniquement la fiche d'un compte `user` appartenant à une coopérative qui lui est attribuée.
- `cooperative_admin` peut modifier uniquement la fiche d'un compte `user` de sa propre coopérative, dans les champs autorisés par la Policy.
- La modification d'une fiche opérationnelle ne confère pas un droit de création, suppression, restauration, changement de rôle ou de transfert de compte.
- Les modifications du profil ne changent pas le statut et ne révoquent pas les sessions, sauf changement d'e-mail selon la règle dédiée.
- Les changements sont journalisés.

### Changement d'adresse e-mail
- L'adresse est remplacée immédiatement et le statut devient `pending` jusqu'à vérification de la nouvelle adresse.
- Toutes les sessions web et tous les tokens API sont révoqués.
- Tous les rôles peuvent modifier leur propre adresse ; seul `super_admin_root` peut modifier l'adresse d'un autre utilisateur.
- Le lien de vérification est valable 24 heures.
- Une nouvelle demande invalide les anciens liens.
- Une adresse incorrecte ou inaccessible doit être corrigée par `super_admin_root`.
- Toute nouvelle adresse doit être vérifiée ; l'ancien e-mail n'est jamais restauré automatiquement.
- Les changements sont audités (acteur, ancienne/nouvelle adresse, date).

### Gestion des rôles et CRUD des comptes
- Seul `super_admin_root` peut créer, supprimer logiquement, restaurer ou effectuer le CRUD administratif des comptes `super_admin`, `cooperative_admin` et `user`.
- `super_admin_root` peut attribuer ou retirer les rôles, sauf créer ou attribuer un second rôle root.
- `super_admin`, `cooperative_admin` et `user` ne peuvent ni créer/supprimer un compte, ni changer son rôle, ni modifier son affectation à une coopérative.
- `super_admin` et `cooperative_admin` conservent uniquement les droits de consultation, de modification de fiche user et d'actions de statut/invitation expressément autorisés dans leur périmètre.
- `users.create` est réservé à `super_admin_root`. La permission distincte `users.invite` autorise Root et super_admin à envoyer/renvoyer une invitation pending dans leur périmètre, sans autoriser la création du compte.
- Un changement de rôle révoque toutes les sessions et tous les tokens API ; reconnexion obligatoire.

## 4. Affectation à une coopérative

- Un utilisateur possède une seule coopérative principale.
- Seul `super_admin_root` peut effectuer ou modifier une affectation de compte.
- `super_admin` ne peut pas transférer un compte entre ses coopératives, même lorsqu'elles lui sont toutes deux attribuées.
- `cooperative_admin` et `user` ne peuvent pas transférer d'utilisateur.
- Le transfert révoque toutes les sessions et tous les tokens API.
- Les droits et le dashboard sont recalculés après reconnexion.
- Les historiques commerciaux ne sont jamais transférés automatiquement.
- Un utilisateur ne peut pas être affecté à une coopérative inactive ou suspendue.
- Si une coopérative devient inactive ou suspendue, ses utilisateurs perdent l'accès à son périmètre, mais leur statut personnel ne change pas automatiquement.

## 5. Suppression logique et restauration

### Suppression logique
- Seul `super_admin_root` peut supprimer logiquement un utilisateur.
- Utilisation de `deleted_at`, sans suppression physique ni cascade sur les commandes, factures ou historiques.
- Révocation de toutes les sessions et de tous les tokens API ; connexion bloquée.

### Restauration
- Seul `super_admin_root` peut restaurer.
- Le statut précédent est conservé : `active`, `inactive` ou `suspended`. Il doit être mémorisé explicitement.
- L'e-mail doit être vérifié s'il était non vérifié ou a changé pendant la suppression.
- Le mot de passe existant est conservé.
- Les anciennes sessions et les anciens tokens restent révoqués.

## 6. Suspension, désactivation et archivage

### Suspension
- `super_admin_root` peut suspendre tous les utilisateurs.
- `super_admin` peut suspendre uniquement `cooperative_admin` et `user` dans ses coopératives attribuées.
- `super_admin` ne peut pas suspendre un autre `super_admin`.
- `cooperative_admin` et `user` ne peuvent pas suspendre d'autres utilisateurs.
- Toutes les sessions et tous les tokens sont révoqués.
- La suspension n'a pas de date de fin automatique.
- Seul `super_admin_root` peut lever une suspension ; cette action est distincte de la réactivation.
- Vérification d'e-mail exigée si l'adresse a changé ou n'a jamais été vérifiée.

Motifs obligatoires (codes stables, traductions FR/EN/AR) :
- `security_incident` — Incident de sécurité
- `suspicious_activity` — Activité suspecte
- `policy_violation` — Violation des règles MAHLINE
- `fraud_suspicion` — Suspicion de fraude
- `unauthorized_access` — Accès non autorisé
- `administrative_decision` — Décision administrative
- `other` — Autre (commentaire obligatoire)

### Désactivation
- `super_admin_root` peut désactiver tous les utilisateurs.
- `super_admin` peut désactiver `cooperative_admin` et `user` dans ses coopératives attribuées.
- `super_admin` ne peut pas désactiver un autre `super_admin`.
- Seul `super_admin_root` peut réactiver un compte `inactive`.
- Vérification d'e-mail exigée uniquement si l'adresse a changé ou n'a jamais été vérifiée.
- Les sessions et tokens sont révoqués lors de la désactivation.

### Archivage
- Seul `super_admin_root` peut archiver.
- Les sessions et tokens sont révoqués ; les données commerciales sont conservées.
- Une restauration explicite est nécessaire avant toute réactivation.
- Motifs obligatoires (codes stables, traductions FR/EN/AR) :
  - `account_inactivity` — Inactivité prolongée
  - `business_closure` — Fermeture de la coopérative
  - `contract_termination` — Fin de collaboration
  - `duplicate_account` — Compte en doublon
  - `administrative_decision` — Décision administrative
  - `other` — Autre (commentaire obligatoire)
- La restauration conserve le statut antérieur et ne restaure jamais les anciennes sessions ou tokens.
- Les motifs de restauration ne sont pas obligatoires.

## 7. Activation et invitations

### Invitation classique
- Un compte `pending` ne peut pas accéder au dashboard.
- L'utilisateur reçoit un lien sécurisé, définit lui-même son mot de passe et vérifie son adresse.
- Le compte passe à `active` après validation.
- Les invitations sont à usage unique ; une nouvelle invitation invalide la précédente.

### Activation manuelle par root
- Seul `super_admin_root` peut activer manuellement un compte ; ce parcours ne s'applique pas à l'invitation classique ni aux autres workflows d'activation.
- Mot de passe initial temporaire actuel : `MahlineMahline` ; son remplacement par un mot de passe aléatoire est reporté à une évolution ultérieure.
- Le mot de passe est stocké uniquement sous forme de hash. Il est communiqué manuellement par `super_admin_root` (par exemple lors d'un appel téléphonique) ; aucun appel vocal automatisé ni envoi automatique par e-mail n'est prévu dans ce parcours.
- Le changement de mot de passe est obligatoire à la première connexion, avant tout accès métier, y compris le dashboard.
- Tant que `must_change_password` est actif, l'utilisateur ne peut accéder qu'aux routes strictement nécessaires au changement obligatoire et à la déconnexion ; les accès web métier et les routes API authentifiées protégées sont refusés.
- Le nouveau mot de passe doit respecter la politique et l'historique validés ; le mot de passe initial ne peut pas être réutilisé.
- Après un changement obligatoire réussi, la session web courante est conservée, les autres sessions web actives sont révoquées et les tokens API existants sont supprimés.
- Le changement volontaire de mot de passe et l'acceptation d'une invitation conservent leurs workflows propres ; cette règle de conservation de session est limitée au changement obligatoire issu de l'activation manuelle.

## 8. Réinitialisation et changement de mot de passe

### Réinitialisation
- `super_admin_root` peut réinitialiser tous les utilisateurs.
- `super_admin` peut réinitialiser `cooperative_admin` et `user` dans ses coopératives attribuées.
- `cooperative_admin` peut réinitialiser uniquement les comptes `user` de sa coopérative.
- `user` ne peut pas réinitialiser le compte d'un autre utilisateur.
- L'opération utilise un lien sécurisé par e-mail, sans mot de passe temporaire.
- Durée de validité : 30 minutes ; lien à usage unique ; nouvelle demande invalide l'ancien lien.
- Après réussite, toutes les sessions web et tous les tokens API sont révoqués.
- Seuls les comptes `active` sont éligibles. Les comptes `pending`, `inactive`, `suspended`, `archived` ou supprimés logiquement suivent leur processus dédié.

### Changement volontaire
- Mot de passe actuel obligatoire, nouveau mot de passe et confirmation.
- Politique de robustesse appliquée.
- Révocation de toutes les sessions web et de tous les tokens API ; reconnexion obligatoire sur tous les appareils.
- Événement audité.

### Historique et robustesse
- Interdire la réutilisation du mot de passe actuel et des cinq anciens mots de passe.
- L'historique contient au maximum cinq anciens hashes, en plus du hash du mot de passe actuel stocké sur l'utilisateur.
- Les hashes d'historique sont conservés uniquement sous forme de hashes sécurisés ; aucun mot de passe en clair n'est persisté.
- Lors d'un changement réussi, l'ancien hash courant est ajouté à l'historique dans la même transaction que le changement. Une opération échouée ou annulée ne doit jamais ajouter d'entrée.
- Lorsqu'une sixième entrée ancienne doit être conservée, supprimer la plus ancienne afin de maintenir exactement au maximum cinq anciens hashes.
- Minimum 12 caractères et maximum 128 caractères.
- Au moins une majuscule, une minuscule, un chiffre et un caractère spécial.
- Rejeter les mots de passe courants ou compromis.
- Espaces et caractères Unicode acceptés.
- Aucun changement périodique obligatoire.
- Règles applicables à la création, l'activation, la réinitialisation et au changement.

### Politique renforcée des mots de passe — décisions ID-01
- Appliquer la politique à tous les rôles, sans exception : super_admin_root, super_admin, cooperative_admin et user.
- Refuser les mots de passe contenant des informations personnelles reconnaissables de l'utilisateur : nom complet, prénom, identifiant ou partie identifiable de l'adresse e-mail. La détection est insensible à la casse et doit éviter les faux positifs excessifs.
- Vérifier les mots de passe courants/compromis lors de la création, de l'acceptation d'une invitation, de l'activation, du changement volontaire ou forcé et de la réinitialisation.
- Le service externe de vérification ne reçoit jamais le mot de passe en clair. Utiliser une approche préservant la confidentialité, de type k-anonymity.
- Si le service externe est indisponible, appliquer une liste locale de refus, conserver tous les contrôles de robustesse et refuser au minimum les mots de passe localement connus comme compromis/courants. Reprendre le contrôle externe dès que le service redevient disponible.
- La liste locale doit pouvoir être mise à jour sans modification du code applicatif.
- Conserver l'historique des mises à jour de la liste : version, horodatage, source et auteur/processus.
- Autoriser deux modes de mise à jour : processus automatique contrôlé et action manuelle réservée à super_admin_root.
- Fréquence de mise à jour configurable par super_admin_root, quotidienne par défaut.
- Vérifier la provenance de la source et son intégrité (signature ou SHA-256). Rejeter toute liste corrompue ou incomplète, conserver la dernière version valide et permettre un retour arrière.
- Journaliser chaque tentative de mise à jour. Après trois échecs consécutifs, alerter super_admin_root ; remettre le compteur à zéro après une mise à jour réussie.
- Le tableau de bord de sécurité réservé à super_admin_root doit présenter la version active, la dernière mise à jour, la prochaine mise à jour planifiée, les contrôles d'intégrité, les indisponibilités externes, les erreurs et l'historique.
- Pour les comptes existants, vérifier le mot de passe fourni lors de la prochaine authentification réussie. Si ce mot de passe ne respecte plus la politique ou est compromis, imposer un changement avant tout accès au dashboard.
- Pendant ce changement obligatoire, seules les routes de changement de mot de passe et de déconnexion sont accessibles. Le nouveau mot de passe doit respecter la politique et l'historique.
- Envoyer un e-mail informatif à l'utilisateur lorsqu'un changement est requis ; ne jamais inclure le mot de passe ni un lien de réinitialisation non sollicité.
- Afficher à l'utilisateur les motifs utiles du refus (longueur, classe de caractères manquante, mot de passe courant/compromis ou information personnelle), sans révéler les détails internes de détection.

## 9. Authentification et protection contre les attaques

### Tentatives de connexion
- Blocage temporaire après cinq échecs, pendant 15 minutes.
- Limitation par compte et par IP ; compteur réinitialisé après connexion réussie.
- Message d'erreur générique, sans révéler l'existence d'une adresse.
- Journaliser les tentatives suspectes sans enregistrer de mot de passe.
- Protection contre les attaques distribuées et les changements d'IP.
- Pas de verrouillage permanent automatique par échecs de connexion.
- Le blocage temporaire expire automatiquement ; seul `super_admin_root` peut le lever manuellement.

### Nouvel appareil
- Connexion autorisée si les identifiants et le compte sont valides.
- Alerte e-mail avec date, heure, appareil, navigateur et localisation approximative si disponible.
- Possibilité de consulter et révoquer les sessions.
- Les autres appareils ne sont pas déconnectés automatiquement.
- Empreinte d'appareil raisonnable et non invasive.

### Pays inhabituel et OTP
- Un pays inhabituel déclenche une vérification OTP supplémentaire par e-mail.
- OTP de six chiffres, validité cinq minutes, maximum cinq tentatives.
- Nouveau code invalide le précédent.
- Nouvelle demande possible après 60 secondes, avec limitation de débit.
- Perte d'accès à l'e-mail : contact avec root et vérification d'identité ; aucun contournement manuel.
- Codes stockés sous forme de hash, jamais journalisés en clair.
- Génération cryptographiquement sûre et consommation atomique à usage unique.
- Aucun blocage automatique du compte sur la seule base d'un voyage ou d'un pays inhabituel.

## 10. Sécurité des comptes et incidents

### Journalisation de sécurité
- Journaux append-only ; pas de modification ou suppression non autorisée, y compris par root.
- Accès restreint et accès sensible journalisé.
- Chaînage cryptographique des événements, vérifications périodiques d'intégrité et sauvegardes indépendantes protégées.
- Détection et signalement des ruptures de chaîne ou altérations.

### Verrouillage d'urgence
- État de sécurité indépendant du statut métier.
- Exemple de champ : `security_locked_at`, avec motif et détails d'incident.
- Déclenchement et levée réservés à `super_admin_root`.
- Révocation de toutes les sessions et tokens ; connexion bloquée.
- Déverrouillage après vérification d'identité, réinitialisation du mot de passe et sécurisation/vérification de l'e-mail.
- Le statut métier reste inchangé ; un statut `inactive` ou `suspended` continue de bloquer l'accès après déverrouillage.
- Audit complet des actions.

### Signalement et traitement des incidents
- `user`, `cooperative_admin` et `super_admin` peuvent signaler un compte compromis dans leur périmètre.
- Le signalement crée un incident et notifie `super_admin_root`.
- Le signalement ne verrouille jamais automatiquement un compte ; seul root peut déclencher le verrouillage d'urgence.
- Statuts d'incident : `new`, `in_progress`, `resolved`.
- Root peut prendre en charge, ajouter des observations, verrouiller/déverrouiller et résoudre.
- Les autres rôles ne voient que les informations autorisées.
- Notifications immédiates dans MAHLINE ; e-mail pour les alertes critiques.
- L'utilisateur concerné est informé uniquement si cela ne compromet pas l'enquête.
- Les preuves sont protégées et hachées ; pas de suppression physique des incidents.
- Historique des accès réservé à root.
- Gestion des sessions concurrentes avec transactions et verrous de lignes.
- Journaliser l'identité root, la session, la date, l'action et le résultat.

### Authentification à deux facteurs
- 2FA complète reportée à une phase ultérieure.
- Architecture à garder extensible.

## 11. Sessions web

### Sessions multiples
- Un utilisateur peut avoir plusieurs sessions web actives.
- Une nouvelle connexion ne révoque pas les anciennes.
- Chaque session peut être révoquée individuellement.
- Les tokens API sont distincts des sessions web.
- La déconnexion globale peut révoquer les deux.

### Expiration d'inactivité
- `super_admin_root` : 15 minutes.
- `super_admin` : 30 minutes.
- `cooperative_admin` : 30 minutes.
- `user` : 60 minutes.
- Vérification côté serveur ; JavaScript sert uniquement à afficher le compte à rebours.
- Avertissement deux minutes avant expiration.
- Bouton « Rester connecté » pour prolonger.
- À expiration, seule la session concernée est fermée.

### Fermeture du navigateur
- `super_admin_root` et `super_admin` : cookies de session non persistants ; fermeture du navigateur = fin de la session navigateur.
- `cooperative_admin` et `user` : sessions persistantes jusqu'à expiration d'inactivité ou révocation.
- La fermeture d'un navigateur ne révoque pas les autres appareils.

### Déconnexion de tous les appareils
- Tous les rôles peuvent révoquer leurs propres sessions et tokens.
- Root peut révoquer ceux d'autres utilisateurs.
- Confirmation explicite obligatoire.
- Mot de passe actuel exigé pour root et super admin pour les opérations sensibles.
- Journalisation des révocations distantes avec identifiant du compte cible.

## 12. API et Sanctum

### Tokens
- Durée maximale : 30 jours.
- Expiration contrôlée côté serveur et vérifiée à chaque authentification API.
- Nettoyage périodique des tokens expirés par Laravel Scheduler.
- Révocation individuelle.
- Révocation globale lors d'un changement de mot de passe, de rôle ou d'un verrouillage d'urgence.
- Affichage du nom, de la date de création et de la dernière utilisation.
- Token complet affiché une seule fois.
- Création et révocation journalisées.

### Limites de tokens actifs
| Rôle | Maximum |
|---|---:|
| `super_admin_root` | 10 |
| `super_admin` | 5 |
| `cooperative_admin` | 5 |
| `user` | 3 |

### Gestion
- Tous les rôles gèrent leurs propres tokens.
- Seul root peut gérer les tokens d'autres utilisateurs.
- Mot de passe actuel exigé à chaque création.
- Révocation de son propre token sans mot de passe.
- Révocation du token d'un autre utilisateur par root : mot de passe actuel obligatoire.
- E-mail au propriétaire après création d'un token.
- E-mail au propriétaire après révocation administrative par root.
- Pas d'e-mail après révocation volontaire.

### Capacités et autorisations
- Pas de permissions automatiques globales.
- L'utilisateur choisit parmi les capacités autorisées par son rôle.
- Exemples : `profile:read`, `profile:update`, `products:read`, `products:manage`, `orders:read`, `orders:manage`.
- Une capacité ne dépasse jamais les droits du propriétaire du token.
- Double contrôle obligatoire : capacités Sanctum **et** Policies/Gates Laravel avec règles métier de propriété/appartenance.
- Une capacité API ne contourne jamais les règles de coopérative.
- Après transfert de coopérative : révocation de tous les tokens, aucun rétablissement, reconnexion et création de nouveaux tokens.

## 13. Journalisation et audit API

Éléments à tracer :
- Identifiant de l'utilisateur et identifiant interne du token.
- Route et méthode HTTP.
- Date et heure.
- Résultat HTTP.
- Adresse IP et informations techniques utiles.
- Échecs d'autorisation et tentatives d'accès à une autre coopérative.

Ne jamais enregistrer :
- Mots de passe.
- Tokens complets.
- Codes OTP.
- Secrets.
- Données sensibles des requêtes.

Séparer les journaux de sécurité détaillés des journaux techniques ordinaires.

### Durées de conservation
| Type de journal | Durée |
|---|---:|
| Sécurité et authentification | 2 ans |
| Actions administratives et métier sensibles | 5 ans |
| Journaux techniques ordinaires | 90 jours |
| Incidents de sécurité | 5 ans minimum |

### Consultation et export
- Root : accès et export globaux.
- Super admin : accès et export des coopératives attribuées, hors événements internes sensibles de MAHLINE.
- Cooperative admin : consultation de sa coopérative, sans export des journaux de sécurité globaux.
- User : aucun accès direct.
- Chaque consultation et export est journalisé.

### Formats et protection
- Formats : PDF, CSV et JSON.
- Chaque export comporte période, filtres, auteur, date de génération et empreinte SHA-256.
- URL temporaire sécurisée, valable 15 minutes.
- Stockage privé, hors dossier public.
- Journalisation de la génération et du téléchargement.
- Suppression automatique du fichier après 24 heures.

### Visibilité cooperative_admin
Peut consulter les événements de sa coopérative : création et modification des utilisateurs, invitations et activations, changements de statut autorisés, modifications des profils, connexions/déconnexions, création/révocation des tokens API.
Ne peut pas consulter les secrets, données d'authentification ou enquêtes de sécurité.

## 14. Notifications

### Destinataires
- Root : alertes globales.
- Super admin : alertes des coopératives attribuées.
- Cooperative admin : alertes de sa coopérative.
- User : alertes de son propre compte.

### Canaux et préférences
- Notifications dans MAHLINE.
- E-mail pour alertes importantes.
- Journal d'audit systématique, indépendamment de l'envoi ou de la lecture.
- Notifications ordinaires configurables ; alertes critiques obligatoires.
- Chaque utilisateur peut gérer ses notifications ordinaires et les e-mails non critiques.
- Les alertes critiques de sécurité ne peuvent pas être désactivées.

### Langues et fuseaux horaires
- Français, anglais et arabe.
- Langue des préférences utilisateur ; français par défaut si une traduction manque.
- Dates stockées en UTC et affichées selon le fuseau horaire du profil.
- E-mails et notifications adaptés à l'heure locale.
- Horodatage UTC conservé dans l'audit.

### Modifications administratives
Notification à l'utilisateur lors des actions importantes : changement de rôle, transfert de coopérative, suspension/désactivation, archivage/restauration, verrouillage/déverrouillage d'urgence, réinitialisation de mot de passe, modification d'e-mail.
Exception : différer la communication si elle risque de compromettre une enquête.

### Historique et notifications critiques
- Conserver date d'envoi et de lecture, canal, type, résultat d'envoi, destinataire et statut de lecture.
- L'utilisateur peut gérer l'affichage des notifications ordinaires, sans effacer la trace d'audit.
- Les notifications critiques ne peuvent pas être supprimées définitivement par leur destinataire.
- Root peut les archiver, sans effacer l'audit.
- Celles liées aux incidents sont conservées au moins cinq ans.

## 15. Tableau de bord et alertes de sécurité

### Tableau de bord root
- Tentatives suspectes.
- Nouveaux appareils et pays.
- Comptes verrouillés ou compromis.
- Incidents ouverts, en cours et résolus.
- Tokens API actifs et révoqués.
- Sessions actives par utilisateur.
- Historique des actions de sécurité.
- Intégrité des journaux.

Les autres administrateurs ont une vue limitée à leur périmètre.

### Alertes automatiques root
- Tentatives de connexion échouées répétées.
- Connexion depuis un pays inhabituel.
- Créations/révocations multiples de tokens.
- Tentatives d'accès à une autre coopérative.
- Échecs OTP répétés.
- Anomalies de la chaîne d'intégrité.
- Activité inhabituelle sur plusieurs comptes.

Les seuils sont configurables et les événements similaires regroupés.

### Réaction graduée
- Faible : journalisation.
- Moyenne : alerte root.
- Élevée : alerte immédiate et vérification supplémentaire si nécessaire.
- Critique : alerte immédiate et verrouillage possible, uniquement sur décision root.

Aucun verrouillage automatique sur la seule base d'un score d'anomalie.

## 16. Données personnelles et confidentialité — décisions validées

### Accès aux données personnelles (décision 91)
- `super_admin_root` : accès à toutes les données personnelles de tous les utilisateurs.
- `super_admin` : accès uniquement aux données personnelles des utilisateurs des coopératives qui lui sont attribuées.
- `cooperative_admin` : aucun accès aux données personnelles des autres utilisateurs.
- `user` : accès à ses propres données personnelles uniquement, avec possibilité de les consulter et de les modifier.
- Les secrets d'authentification, tokens, codes de vérification et informations internes de sécurité restent exclus des vues administratives ordinaires.
- L'accès doit être contrôlé côté serveur par Policies/Gates et respecter le périmètre coopératif.

### Catégories de données consultables par root et super admin (décision 92)
Dans le périmètre autorisé ci-dessus, `super_admin_root` et `super_admin` peuvent consulter les catégories suivantes :
1. **Identité :** nom, prénom et date de naissance si elle est collectée.
2. **Coordonnées :** adresse e-mail, téléphone et adresse postale.
3. **Profil :** photo de profil et autres informations personnelles renseignées.
4. **Informations professionnelles :** rôle, coopérative, fonction et statut du compte.
5. **Informations de gestion :** date de création du compte et date de dernière mise à jour.

Les mots de passe, tokens, codes OTP, secrets et données confidentielles d'authentification restent exclus. Le périmètre coopératif du `super_admin` s'applique à toutes ces catégories.

### Données personnelles consultables et modifiables par leur propriétaire (décision 93)

Chaque utilisateur peut consulter et modifier les données suivantes de son propre profil :
- Nom et prénom.
- Téléphone.
- Adresse personnelle.
- Photo de profil.
- Langue d'affichage.
- Fuseau horaire.
- Préférences de notifications.

L'adresse e-mail, le mot de passe, le rôle, la coopérative et le statut restent soumis à leurs procédures spécifiques de sécurité et de gestion déjà définies. L'édition du profil personnel ne permet donc pas de modifier les droits, l'appartenance à une coopérative ou le cycle de vie du compte.

### Export des données personnelles par leur propriétaire (décision 94)

Chaque utilisateur peut télécharger une copie de ses propres données personnelles :
- Formats proposés : PDF (lecture) et JSON (réutilisation informatique).
- L'accès à l'export est limité aux données du propriétaire authentifié.
- Le téléchargement est fourni par un lien sécurisé et temporaire.
- La génération et le téléchargement de chaque export sont journalisés.
- Les mots de passe, tokens, codes OTP, secrets et autres données sensibles d'authentification sont exclus.
- Les exports administratifs concernant d'autres utilisateurs restent soumis aux autorisations et périmètres définis pour le rôle concerné.

### Correction des données personnelles (décision 95)

Les règles de correction sont les suivantes :
- Chaque utilisateur peut corriger lui-même ses propres données personnelles modifiables, dans les limites des règles spécifiques applicables à certains champs.
- `super_admin` peut corriger les données personnelles des utilisateurs des seules coopératives qui lui sont attribuées.
- `super_admin_root` peut corriger les données personnelles de tous les utilisateurs.
- `cooperative_admin` ne peut pas modifier les données personnelles des autres utilisateurs.
- Toute correction effectuée par un administrateur est journalisée avec l'identité de l'auteur, l'ancienne valeur, la nouvelle valeur et la date.
- Les changements d'adresse e-mail restent soumis à la procédure dédiée de changement et de vérification déjà validée.

### Suppression et anonymisation des données personnelles (décision 96)

Trois situations sont distinguées :
1. **Suppression du compte :** la suppression logique d'un compte reste réservée à `super_admin_root`, conformément à la règle de cycle de vie déjà validée. Elle ne déclenche pas de suppression physique automatique des données métier.
2. **Demande d'effacement personnel :** chaque utilisateur peut soumettre une demande à `super_admin_root`. La demande n'entraîne aucune suppression automatique ; elle doit être examinée avant toute décision.
3. **Anonymisation :** les données personnelles qui ne sont plus nécessaires peuvent être anonymisées après vérification des obligations légales, comptables, commerciales et de sécurité applicables.

Les données nécessaires à la traçabilité des commandes, factures et autres obligations de conservation ne doivent pas être supprimées automatiquement. Toute opération d'effacement ou d'anonymisation autorisée devra préserver les historiques et journaux qui doivent légalement ou techniquement être conservés, en limitant les données personnelles conservées au strict nécessaire.

### Données à conserver malgré une demande d'effacement (décision 97)

Les catégories suivantes peuvent nécessiter une conservation malgré une demande d'effacement, dans la limite des obligations applicables et du strict nécessaire :
1. **Facturation :** factures, avoirs, justificatifs et données légalement obligatoires.
2. **Commandes :** historique des commandes, transactions et livraisons.
3. **Comptabilité :** écritures et pièces justificatives.
4. **Sécurité :** journaux d'accès, incidents et traces d'administration.
5. **Litiges :** preuves nécessaires aux réclamations et procédures en cours.

Les données conservées doivent être accessibles uniquement aux rôles autorisés et pendant la durée applicable. Les données qui ne sont plus nécessaires doivent être supprimées ou anonymisées selon les règles validées. Aucun mot de passe, token ou code OTP ne doit être conservé en clair, y compris au titre de ces obligations de conservation.

### Durée de conservation des données de profil après fermeture du compte (décision 98)

Durée de référence définie pour les données de profil :
- **Compte actif :** conservation pendant toute la durée d'activité du compte.
- **Compte suspendu ou inactif :** conservation jusqu'à réactivation ou décision de fermeture.
- **Compte archivé :** conservation pendant 5 ans à compter de l'archivage, puis examen pour anonymisation ou suppression des données qui ne sont plus nécessaires.
- **Compte supprimé logiquement :** conservation pendant 5 ans à compter de la suppression logique, puis examen pour anonymisation ou suppression des données qui ne sont plus nécessaires.

Les données soumises à des obligations légales, comptables, commerciales ou de sécurité suivent leurs propres durées de conservation et peuvent donc être conservées au-delà de cette durée de référence. Les délais définitifs devront être vérifiés au regard des obligations légales et réglementaires applicables avant mise en production ; la durée de cinq ans constitue la règle fonctionnelle validée, non une affirmation de délai légal universel.

### Journalisation des consultations administratives de fiches personnelles (décision 99)

Chaque consultation d'une fiche personnelle par un administrateur est journalisée, qu'elle soit autorisée ou refusée. L'événement conserve :
- L'identité de l'administrateur.
- L'identifiant de l'utilisateur dont la fiche est visée.
- La date et l'heure.
- La coopérative concernée, lorsqu'elle s'applique.
- L'origine de la consultation (interface web ou API).
- Le résultat de l'accès (autorisé ou refusé).

Le journal enregistre la trace de l'accès sans recopier les données personnelles consultées. Cette règle s'applique à `super_admin_root` et `super_admin`, dans les limites de leurs périmètres respectifs. Les journaux restent soumis aux règles append-only, d'accès restreint et de conservation déjà définies.

### Notification lors d'une consultation administrative d'une fiche personnelle (décision 100)

Lorsqu'un `super_admin_root` ou un `super_admin` consulte une fiche personnelle, l'utilisateur concerné ne reçoit aucune notification, ni immédiate ni par e-mail, du seul fait de cette consultation.

Cette absence de notification ne supprime pas l'obligation de journaliser l'accès conformément à la décision 99. L'historique de ces accès est réservé à super_admin_root, conformément à la décision 101.

### Accès à l'historique des consultations administratives des fiches personnelles (décision 101)

Les journaux des consultations administratives de fiches personnelles sont consultables uniquement par `super_admin_root`.
- Les utilisateurs concernés ne peuvent pas consulter cet historique.
- `super_admin` ne peut pas consulter ces journaux, y compris pour les utilisateurs de ses coopératives attribuées.
- `cooperative_admin` et `user` n'y ont aucun accès.
- La restriction concerne la consultation des journaux ; elle ne modifie pas l'obligation de journalisation append-only définie à la décision 99.
- Toute consultation de ces journaux par `super_admin_root` doit elle-même être journalisée.

### Protection de l'accès de super_admin_root aux journaux d'audit (décision 102 — point validé)

L'accès de `super_admin_root` aux journaux d'audit et aux journaux de consultation des fiches personnelles reste protégé par les règles de sécurité déjà validées dans le présent document. Cette validation ne crée aucun contournement des contrôles d'authentification, de session, d'autorisation et de journalisation existants.

Les protections supplémentaires proposées ensuite ont été refusées comme nouvelles règles par la décision 103 ; les règles générales déjà validées restent applicables.

### Protections supplémentaires proposées pour les consultations de journaux par super_admin_root (décision 103)

La proposition groupée de protections supplémentaires (journalisation spécifique de chaque consultation par root, nouvelle confirmation de l'interdiction de modifier/supprimer les journaux, et alerte dédiée en cas de consultation massive ou inhabituelle) n'a pas été acceptée comme nouvel ensemble de règles.

Précisions de portée :
- Aucune nouvelle obligation spécifique de journalisation des consultations de journaux par root n'est ajoutée au titre de cette proposition.
- Aucune nouvelle alerte dédiée liée au volume ou au caractère inhabituel des consultations de journaux n'est ajoutée au titre de cette proposition.
- Le refus de cette proposition ne supprime pas les règles générales déjà validées, notamment le caractère append-only des journaux d'audit et les contrôles d'accès/sécurité existants.

### Questions de confidentialité restant à clarifier
- [x] Catégories exactes de données personnelles visibles par root et super admin — décision 92 validée.
- [x] Données consultables et modifiables par le propriétaire — décision 93 validée.
- [x] Export personnel PDF/JSON, lien temporaire sécurisé, journalisation et exclusion des secrets — décision 94 validée.
- [x] Correction par le propriétaire et corrections administratives selon le périmètre root/super_admin ; cooperative_admin exclu — journalisation des changements administratifs — décision 95 validée.
- [x] Demande d'effacement soumise par l'utilisateur à super_admin_root, sans suppression automatique ; anonymisation après vérification des obligations de conservation — décision 96 validée.
- [x] Catégories de conservation : facturation, commandes, comptabilité, sécurité et litiges ; accès limité et durée applicable — décision 97 validée.
- [x] Durée de référence de 5 ans après archivage ou suppression logique, sous réserve des durées spécifiques et obligations applicables — décision 98 validée.
- [x] Journaliser chaque consultation administrative (autorisée ou refusée) avec acteur, utilisateur visé, date/heure, coopérative, origine et résultat, sans recopier les données consultées — décision 99 validée.
- [x] Aucune notification à l'utilisateur lors de la consultation d'une fiche par super_admin_root ou super_admin — décision 100 validée.

## 17. Plan de tâches à réaliser

Les tâches ci-dessous sont un plan d'audit et d'implémentation. Elles ne signifient pas que les fonctionnalités sont déjà présentes dans le dépôt.

### A. Audit du dépôt
- [ ] Vérifier la synchronisation GitHub/local et la branche active.
- [ ] Inventorier les fichiers réels du domaine Identity.
- [ ] Comparer les implémentations existantes avec les décisions du présent document.
- [ ] Identifier les migrations déjà exécutées.
- [ ] Identifier les services, policies, Gates, contrôleurs, routes, notifications et vues concernés.
- [ ] Produire une matrice écarts / risques / corrections avant modification.

### B. Modèle de données et migrations
- [ ] Vérifier les statuts, rôles et relations coopératives.
- [ ] Vérifier la conservation du statut précédent.
- [ ] Prévoir le verrouillage de sécurité indépendant.
- [ ] Vérifier le stockage de l'historique de mots de passe.
- [ ] Vérifier les invitations et tokens de vérification.
- [ ] Vérifier les OTP et leur consommation atomique.
- [ ] Vérifier les sessions multiples et leur révocation individuelle.
- [ ] Vérifier les tokens API et leur expiration.
- [ ] Vérifier les tables d'audit, incidents et notifications.
- [ ] Créer de nouvelles migrations pour les changements nécessaires lorsque les migrations ont déjà été exécutées.

### C. Services et règles métier
- [ ] Centraliser les règles de cycle de vie des utilisateurs.
- [ ] Vérifier les autorisations de chaque rôle.
- [ ] Vérifier les transferts entre coopératives.
- [ ] Vérifier les changements d'e-mail et de rôle.
- [ ] Vérifier les flux d'activation et d'invitation.
- [ ] Vérifier les réinitialisations et changements de mots de passe.
- [ ] Vérifier les limites et permissions des tokens.
- [ ] Vérifier les opérations de verrouillage et déverrouillage d'urgence.
- [ ] Vérifier l'intégrité des opérations concurrentes avec transactions et verrous adaptés.

### D. Authentification et sécurité
- [ ] Vérifier les limites de tentatives et les délais de blocage.
- [ ] Vérifier les alertes nouveaux appareils et pays inhabituels.
- [ ] Vérifier l'OTP e-mail.
- [ ] Vérifier l'expiration des sessions côté serveur.
- [ ] Vérifier le comportement à la fermeture du navigateur selon le rôle.
- [ ] Vérifier la déconnexion globale et individuelle.
- [ ] Vérifier le nettoyage périodique des tokens expirés via Scheduler.
- [ ] Vérifier que les capacités Sanctum ne contournent jamais Policies/Gates.

### E. Audit, incidents et notifications
- [ ] Vérifier l'append-only des journaux.
- [ ] Implémenter ou vérifier la chaîne d'intégrité et ses contrôles.
- [ ] Vérifier les sauvegardes protégées.
- [ ] Vérifier les règles d'accès aux journaux selon les rôles.
- [ ] Vérifier les durées de conservation et les mécanismes de purge.
- [ ] Vérifier les exports PDF, CSV et JSON.
- [ ] Vérifier le stockage privé, les liens temporaires et la suppression après 24 heures.
- [ ] Vérifier les notifications et les préférences.
- [ ] Vérifier les traductions FR/EN/AR.
- [ ] Vérifier le fuseau horaire par utilisateur.
- [ ] Vérifier le tableau de bord de sécurité et les alertes graduées.

### F. Données personnelles et confidentialité
- [ ] Auditer les champs personnels réellement présents dans le modèle utilisateur et les domaines associés.
- [ ] Implémenter et tester les autorisations root/super_admin/utilisateur selon la décision 91.
- [ ] Vérifier qu'un cooperative_admin ne peut accéder aux données personnelles d'autrui, même par URL directe ou API.
- [x] Définir les catégories de données modifiables par leur propriétaire — décision 93.
- [x] Règles fonctionnelles d'export définies (décision 94) ; implémentation et tests à réaliser.
- [x] Processus fonctionnel de demande d'effacement et d'anonymisation défini (décision 96) ; conformité juridique et implémentation à vérifier.
- [ ] Vérifier les durées légales/réglementaires exactes par catégorie et les documenter ; durée de référence des données de profil fixée à 5 ans après archivage/suppression logique (décision 98).
- [ ] Journaliser les consultations administratives des fiches personnelles selon la décision 99 — exigence validée, implémentation non repérée dans les contrôleurs examinés ; vérifier les mécanismes transversaux.

### G. Tests indispensables
- [ ] Matrice de permissions par rôle et par coopérative.
- [ ] Tests d'accès direct à une coopérative non attribuée.
- [ ] Tests de changement de rôle et de transfert.
- [ ] Tests de changement d'e-mail et expiration du lien.
- [ ] Tests d'invitation à usage unique et invalidation des anciens liens.
- [ ] Tests de politique de mots de passe et des cinq derniers mots de passe.
- [ ] Tests de réinitialisation par rôle et par statut.
- [ ] Tests de révocation des sessions et tokens.
- [ ] Tests de sessions multiples et révocation individuelle.
- [ ] Tests d'expiration d'inactivité côté serveur.
- [ ] Tests de limitation des tentatives de connexion.
- [ ] Tests OTP : expiration, tentatives, invalidation, rejeu et concurrence.
- [ ] Tests des tokens : capacités, expiration, limite active, révocation et Scheduler.
- [ ] Tests d'isolation des données entre coopératives via API.
- [ ] Tests d'intégrité et d'accès aux journaux.
- [ ] Tests d'accès, d'expiration et de purge des exports.
- [ ] Tests des notifications et de leurs permissions.
- [ ] Tests des incidents et du verrouillage d'urgence.
- [ ] Tests de confidentialité, consultation/modification de ses propres données et restrictions d'accès inter-utilisateurs.
- [ ] Tests de non-régression de tous les flux existants.

### H. Validation et livraison
- [ ] Corriger les écarts identifiés.
- [ ] Exécuter les tests ciblés après chaque lot.
- [ ] Exécuter l'ensemble des tests du projet.
- [ ] Vérifier `route:list`, migrations et Scheduler.
- [ ] Effectuer une revue de sécurité.
- [ ] Documenter les commandes d'exploitation et de maintenance.
- [ ] Faire valider les résultats avant clôture du domaine Identity.

## 18. État du périmètre

- Les décisions consignées dans les sections 2 à 16 sont celles validées pendant la phase de questions-réponses.
- L'implémentation effective reste à auditer dans le dépôt.
- Les questions ouvertes de confidentialité sont listées en section 16.
- La décision 92 fixe les catégories de données consultables par root et super admin. Les décisions 93 et 94 fixent respectivement les données personnelles consultables/modifiables par leur propriétaire et les règles d'export personnel. La décision 95 définit les droits de correction des données personnelles et leur journalisation. La décision 96 définit les demandes d'effacement et les conditions d'anonymisation. La décision 97 définit les catégories de données susceptibles d'être conservées malgré une demande d'effacement. La décision 98 fixe une durée de référence de cinq ans pour les données de profil après archivage ou suppression logique. La décision 99 impose la journalisation des consultations administratives des fiches personnelles. La décision 100 confirme qu'aucune notification n'est envoyée à l'utilisateur lors de ces consultations. La décision 101 réserve la consultation des journaux d'accès aux fiches personnelles à super_admin_root. La décision 102 valide que l'accès de super_admin_root aux journaux d'audit reste protégé par les règles de sécurité déjà approuvées. Les autres protections supplémentaires proposées pour ses consultations restent à confirmer.
- Ce document doit être mis à jour dans `feature/Identity` à chaque nouvelle décision validée.


## 19. Clôture de la clarification et lancement de l'audit technique

### Q104 — Clôture de la phase de questions
- **Décision : OUI, validée le 8 novembre 2026.**
- La phase de clarification fonctionnelle et de sécurité est terminée.
- L'audit technique global du domaine Identity peut commencer sur la branche `feature/Identity`.
- L'audit doit s'appuyer sur les fichiers réellement présents dans le dépôt.
- Il doit distinguer les fonctionnalités implémentées, incomplètes, absentes et celles dont la conformité reste à prouver par des tests.
- Il doit relever les risques, les écarts par rapport aux décisions Q1 à Q103 et les tests manquants.
- Un plan de correction précis, fichier par fichier, doit être présenté avant toute modification.
- **Aucune modification du code n'est autorisée avant validation explicite du plan par l'utilisateur.**

### Premières observations techniques — provisoires, à confirmer pendant l'audit
Ces observations proviennent d'une première lecture de fichiers de la branche `feature/Identity`. Elles ne constituent pas encore le rapport final :

1. `routes/web.php` et `routes/api.php` ne montrent pas, dans leur état examiné, de routes dédiées à la consultation et à la modification du profil personnel. L'existence éventuelle d'autres points d'entrée devra être vérifiée.
2. `PasswordResetService::createToken()` crée actuellement des liens de réinitialisation valables 60 minutes, alors que la décision validée prévoit 30 minutes.
3. `PasswordResetService` vérifie l'existence, l'utilisation et l'expiration du jeton, mais les méthodes examinées ne vérifient pas que le compte est dans un état autorisant la réinitialisation (compte actif uniquement).
4. `EnsureActiveAuthenticationSession` vérifie l'autorisation du compte et l'existence de la session MAHLINE, puis actualise son activité. Aucun contrôle de durée d'inactivité propre au rôle n'apparaît dans ce middleware ; la conformité aux délais validés reste à vérifier dans le reste du projet.
5. Les routes API d'audit et d'authentification doivent être vérifiées avec leurs Form Requests, Policies, capacités Sanctum et services métier afin de confirmer le cumul des deux niveaux d'autorisation.

**État :** audit en cours ; aucune modification du code effectuée.


## 20. Point de contrôle de l'audit technique — 8 novembre 2026

**Branche auditée :** `feature/Identity`  
**Commit de départ du contrôle :** `926cf33b09f93f9e651dafd259fa57b3d6f4c6aa`  
**État :** audit en cours — aucune modification du code applicatif.

### 20.1 Écarts confirmés dans les fichiers examinés

1. **Expiration du lien de réinitialisation :** `PasswordResetService::createToken()` utilise 60 minutes au lieu des 30 minutes validées.
2. **Invalidation des anciens liens :** `createToken()` ajoute un nouveau jeton sans révoquer les jetons précédents non utilisés. Après une réinitialisation, le service marque uniquement le jeton courant comme utilisé.
3. **Statut du compte :** `validateToken()` et `resetPassword()` vérifient l'existence du compte, mais pas que son statut est `active`. La réinitialisation doit être réservée aux comptes actifs.
4. **Révocation des accès après réinitialisation :** `PasswordResetService` révoque les sessions web via `SessionService`, mais ne révoque pas les tokens API. La décision validée exige la révocation des deux.
5. **Politique du mot de passe :** `PasswordPolicy` interdit les espaces, n'exige pas de caractère spécial et ne vérifie pas les mots de passe communs/compromis. La politique validée autorise espaces et Unicode, exige majuscule/minuscule/chiffre/caractère spécial et rejette les mots de passe communs ou compromis.
6. **Historique des mots de passe :** aucun mécanisme ni migration d'historique n'a été repéré dans les fichiers et migrations examinés. La règle des cinq derniers mots de passe n'est donc pas démontrée.
7. **Délai d'inactivité :** `EnsureActiveAuthenticationSession` vérifie l'état du compte et la session MAHLINE, puis actualise l'activité, mais ne vérifie pas les délais d'inactivité différenciés par rôle. La configuration de session Laravel examinée utilise un réglage global `expire_on_close`, pas les règles de persistance par rôle.
8. **Profil personnel :** aucune route ou classe dédiée au profil personnel n'a été repérée dans l'arborescence examinée. Le modèle User ne contient pas, à ce stade, les attributs d'adresse personnelle, de photo ou de préférences de notification attendus ; les migrations supplémentaires devront être vérifiées avant de figer ce constat.
9. **Consultation des fiches personnelles :** les méthodes `show()` des contrôleurs User Management examinés vérifient les Policies, mais n'enregistrent pas elles-mêmes la consultation. Aucun mécanisme transversal de journalisation de cette consultation n'a encore été identifié. L'exigence de journalisation reste donc à démontrer.
10. **Tokens API :** le modèle Sanctum personnalisé et le stockage haché sont présents. Toutefois, `config/sanctum.php` fixe `expiration` à `null`, aucune couche de gestion des tokens (création, liste, révocation individuelle, capacités autorisées et limites par rôle) n'a été repérée dans les routes et contrôleurs examinés, et aucun Scheduler de purge des tokens expirés n'apparaît dans les fichiers de planification examinés.
11. **API d'audit :** `routes/api.php` expose `/audit/events` derrière `auth:sanctum`; le contrôleur applique `viewAny` et filtre les événements par coopérative. La Policy actuelle autorise aussi un `cooperative_admin` ayant `audit.view` à consulter les événements de sa coopérative. Cette règle doit être comparée à la décision applicable au type exact de journaux concerné ; ne pas confondre l'accès général aux événements métier avec les journaux spécifiques de consultation des fiches personnelles, réservés à `super_admin_root`.

### 20.2 Éléments conformes ou partiellement présents

- Plusieurs sessions web simultanées sont prises en charge : `SessionService::create()` crée une nouvelle session sans révoquer les précédentes.
- La révocation individuelle des sessions web est exposée dans les routes back-office.
- Les tokens API sont distincts des sessions web ; un test Framework vérifie cette séparation.
- Le modèle Sanctum personnalisé utilise des ULID et les tests Framework vérifient le stockage haché des secrets de tokens.
- La restauration d'un utilisateur supprimé conserve la révocation de ses anciennes sessions et tokens ; le service restaure le compte en statut `pending`.
- Le flux d'invitation invalide les invitations précédentes non utilisées avant d'en créer une nouvelle.
- Le service de gestion des utilisateurs révoque les sessions et tokens lors de certains changements de rôle/profil ou de statut ; ce mécanisme ne couvre pas encore le flux de réinitialisation de mot de passe examiné.

### 20.3 Tests repérés et tests manquants à confirmer

Douze fichiers Feature sont présents sous `tests/Feature/Domains/Identity/`, ainsi qu'un test Framework dédié au modèle de token Sanctum. Les fichiers repérés ne démontrent pas encore une couverture complète des sujets suivants :

- réinitialisation de mot de passe : expiration 30 minutes, invalidation des anciens liens, statut actif uniquement, usage unique, révocation de toutes les sessions et de tous les tokens ;
- politique complète des mots de passe et historique des cinq derniers ;
- délais d'inactivité par rôle et expiration serveur ;
- gestion API des tokens : capacités, durée maximale de 30 jours, limites par rôle, révocation individuelle et globale, nettoyage planifié ;
- profil personnel et contrôle d'accès à ses propres données ;
- journalisation des consultations autorisées et refusées des fiches personnelles ;
- règles OTP, vérification de connexion depuis un pays inhabituel et notifications de sécurité, à confirmer dans les autres composants du projet.

**Important :** les tests listés dans le dépôt n'ont pas été exécutés pendant cet audit. Leur présence ne constitue pas une preuve qu'ils passent.

### 20.4 Prochaine étape

Poursuivre l'audit des flux Identity (création/activation, changements d'e-mail, statuts, rôles, transferts de coopérative, API et audit/privacy), puis produire une matrice consolidée des écarts et un plan de correction fichier par fichier. Aucun changement de code avant validation explicite.


### 20.5 Compléments — cycle de vie, e-mail et authentification

12. **Changement d'e-mail personnel :** aucune route ni action dédiée au changement d'adresse par son propriétaire n'a été repérée. Le parcours présent est l'action `update()` de `SuperAdminRoot/Http/Controllers/UserManagementController`, protégée pour root. Cela ne couvre pas la règle selon laquelle chaque rôle peut changer sa propre adresse.
13. **Délai de vérification après changement d'e-mail :** `UserInvitationService` applique une expiration fixe de 60 minutes à toutes ses invitations. Le contrôleur root réutilise ce service après un changement d'e-mail. La décision prévoit 24 heures pour le lien de vérification de la nouvelle adresse ; le parcours actuel ne respecte donc pas ce délai.
14. **Rôles et création des comptes :** la création des comptes `super_admin`, `cooperative_admin` et `user` est réservée à `super_admin_root` dans `UserPolicy`, `CreateUserRequest` et `UserManagementService`. Les rôles inférieurs ne changent ni rôle ni affectation. `super_admin` et `cooperative_admin` peuvent uniquement modifier les fiches `user` dans leur périmètre. La permission `users.invite` couvre séparément le renvoi d'invitations pending.
15. **Transfert de coopérative d'un utilisateur :** le changement de `cooperative_id` est effectué dans `updateUserAccount()`, réservé à root. Le service d'affectation existant concerne le pivot des coopératives attribuées aux `super_admin`, et non le transfert de la coopérative principale d'un utilisateur. Le transfert par `super_admin` entre ses coopératives attribuées n'est donc pas couvert par le parcours identifié.
16. **Alerte de connexion depuis un nouvel appareil :** `UnusualActivityDetectionService::isNewDevice()` est disponible, mais le workflow ne l'appelle pas. `AppServiceProvider` lie `AuthenticationWorkflowHook` à `NullAuthenticationWorkflowHook`, dont le hook est vide. Aucun envoi d'alerte e-mail au nouvel appareil n'est donc réalisé par ce flux.
17. **Pays inhabituel et OTP :** aucune implémentation de détection de pays, génération/envoi OTP, validation, consommation atomique ou limite de tentatives n'a été repérée dans les fichiers Identity inventoriés. L'enum `SecurityEventType` contient `UnusualActivityDetected`, mais cela ne constitue pas une implémentation OTP.
18. **Message de connexion et divulgation d'information :** `AuthenticationController::login()` retourne au client le message des exceptions RuntimeException. `AuthenticationService` distingue notamment compte inexistant (404) et compte existant mais inactif / e-mail non vérifié / IP verrouillée (401 avec message distinct). Cela révèle des informations sur l'existence ou l'état d'un compte, contrairement à la règle de message générique. Les réponses doivent être uniformisées sans supprimer la journalisation interne détaillée.
19. **Tentatives échouées et IP :** les compteurs métier par compte et par IP sont incrémentés dans le chemin du mot de passe incorrect d'un utilisateur actif et vérifié. Les comptes inexistants et certains états de compte sont traités avant cette incrémentation. La route web applique aussi `throttle:5,1`, mais la couverture de la limitation métier par IP et la résistance aux tentatives distribuées doivent être renforcées et testées.
20. **Gestion des tokens API :** les routes de création, liste, révocation individuelle et révocation globale sont présentes dans les espaces personnels et Root. `ApiTokenService` et le modèle Sanctum imposent une expiration de 90 jours ; la migration initiale rend `expires_at` obligatoire. Les abilities restent limitées aux permissions réellement attribuées au compte et ne remplacent pas les Policies/Gates. Le nettoyage est enregistré quotidiennement dans `routes/console.php` via `identity:tokens:prune-expired`. Deux paramètres d'implémentation restent à confirmer comme règles métier V1 : quotas actifs actuels (10 Root, 5 super_admin, 5 cooperative_admin, 3 user) et purge physique 90 jours après expiration ; ces valeurs ne sont pas explicitement chiffrées dans la spécification gelée.
21. **Déconnexion globale :** les routes de session visibles permettent la révocation individuelle et root peut révoquer une session d'un autre utilisateur. Aucun endpoint explicite de déconnexion globale personnelle ni d'administration globale des tokens n'a été repéré dans les routes examinées.

### 20.6 Couverture des tests observée

- Le test Feature `UserManagementControllerTest` couvre de nombreux cas de lecture, permissions, création, activation, statuts, suppression logique et invitations.
- Le test Feature root couvre notamment la modification de profil/rôle par root et le changement d'e-mail par root.
- Le test `UserInvitationServiceTest` couvre l'invalidation d'une ancienne invitation, l'acceptation, les statuts et l'échec d'envoi.
- Aucun test dédié au changement d'e-mail par le propriétaire, au délai de vérification de 24 heures, à la modification de rôle par super_admin, au transfert de coopérative principale par super_admin, aux alertes de nouvel appareil ou à l'OTP par pays inhabituel n'a été repéré dans les fichiers de tests examinés.
- Les tests n'ont pas été exécutés dans cet audit GitHub ; les résultats restent à confirmer sur l'environnement local.

**Statut de cette étape :** constats documentés ; audit Identity toujours ouvert. Aucun code applicatif modifié.


### 20.7 Compléments — politique de mot de passe, profil et sessions

22. **Politique de mot de passe réellement implémentée :** `PasswordPolicy` impose 12 à 128 caractères, majuscule, minuscule et chiffre, mais interdit les espaces et n'exige pas de caractère spécial. Aucun contrôle de mot de passe compromis/courant ni historique des cinq derniers mots de passe n'est implémenté. Le comportement ne correspond donc pas à la politique validée (espaces et Unicode autorisés, caractère spécial obligatoire, rejet des mots de passe compromis/communs, historique de cinq mots de passe).
23. **Changement volontaire et forcé :** `PasswordService::changePassword()` révoque les sessions via `SessionService`, mais ne révoque pas les tokens API. Le contrôleur de changement forcé `ForcedPasswordChangeController::update()` met à jour le mot de passe et `must_change_password`, mais ne révoque ni sessions ni tokens. Le changement volontaire n'a pas de route PUT dédiée repérée ; la route `security.password.edit` ne sert que le formulaire GET, tandis que la route PUT disponible est le parcours `password.force-change`.
24. **Reset de mot de passe — statut et tokens :** `PasswordResetService::validateToken()` et `resetPassword()` ne vérifient pas que le compte est actif. Le service crée le token avec une expiration de 60 minutes et ne révoque pas les anciens tokens non consommés à la création d'un nouveau. Après reset, il révoque les sessions mais pas les tokens API. Le parcours ne vérifie pas l'historique des cinq derniers mots de passe.
25. **Profil personnel — schéma réel :** toutes les migrations présentes sur la branche ont été listées. Aucune migration n'ajoute les champs d'adresse personnelle, photo, ou préférences de notification. La table `users` initiale contient notamment nom/prénom, nom affiché, e-mail, téléphone, mot de passe, statut, locale, fuseau horaire et vérification e-mail ; le modèle `User` ne déclare pas non plus de champs de profil additionnels.
26. **Sessions — expiration et rôles :** `EnsureActiveAuthenticationSession` vérifie l'autorisation et l'existence de la session, puis met à jour `last_activity_at`. Il n'applique aucun délai d'inactivité par rôle (15/30/30/60 minutes) et n'affiche aucun avertissement deux minutes avant expiration. La configuration Laravel `expire_on_close` ne fournit pas le comportement différencié demandé selon le rôle.
27. **Sessions — révocation globale :** `SessionService::revokeForUser()` permet techniquement de révoquer toutes les sessions d'un utilisateur. Cependant, aucune route personnelle dédiée à la déconnexion globale n'a été identifiée ; les routes exposées permettent la révocation d'une session choisie et la révocation par root d'une session d'un autre utilisateur.
28. **Protection contre les tentatives de connexion :** `AuthenticationSecurityService` compte cinq échecs par adresse e-mail et cinq échecs par IP sur 900 secondes. Toutefois, `AuthenticationService` n'incrémente ces compteurs qu'après un mauvais mot de passe pour un compte actif et vérifié. Les e-mails inconnus, les comptes non actifs et les e-mails non vérifiés sont journalisés mais ne contribuent pas aux compteurs de blocage. La limitation de route `throttle:5,1` ne remplace pas le mécanisme métier attendu par compte et IP. Il faut aussi éviter qu'une connexion réussie depuis une IP partagée efface le compteur IP alimenté par d'autres utilisateurs.
29. **Réponses d'authentification :** le contrôleur renvoie le message des exceptions RuntimeException, et le service distingue compte inexistant, compte inactif, e-mail non vérifié, IP verrouillée et mauvais mot de passe. Cela expose des différences observables côté client, contrairement à la réponse générique validée. Conserver le détail dans les journaux internes, mais uniformiser la réponse publique.
30. **Journaux d'audit — distinction nécessaire :** `AuditEventPolicy` autorise les rôles disposant de `audit.view` à lire les événements dans leur périmètre de coopérative ; `AuditEventController` applique ce filtrage. Ce mécanisme concerne les événements d'audit métier généraux. Il ne démontre pas l'existence du journal dédié aux consultations de fiches personnelles, dont la lecture a été réservée à `super_admin_root`. Ne pas confondre ces deux catégories.
31. **Tests :** aucun test de politique de mot de passe, d'historique, de réinitialisation de mot de passe, d'expiration par rôle, de révocation API après changement/reset, de profil personnel ou de réponse générique de connexion n'a été identifié dans les tests Identity présents. Le seul test de changement de mot de passe actuellement visible couvre le parcours forcé et ne prouve pas la révocation des sessions/tokens. Les tests n'ont pas été exécutés pendant l'audit.

**Statut :** les constats de cette section sont issus de l'inspection des fichiers et migrations présents sur `feature/Identity`. Aucune modification du code applicatif ; les tests restent à exécuter localement.


### 20.8 Compléments — audit, journaux de sécurité et sessions

32. **Audit append-only :** `AuditEvent::performUpdate()` et `performDeleteOnModel()` empêchent les modifications/suppressions via Eloquent. `AuditService` filtre récursivement plusieurs clés sensibles. En revanche, la migration `audit_events` ne contient aucun hash d'événement, hash précédent, signature ou champ d'intégrité ; aucun service de chaîne de hachage ni contrôle périodique d'intégrité n'a été repéré. L'append-only applicatif seul ne satisfait donc pas les garanties d'intégrité cryptographique, de détection de falsification et de vérification périodique validées.
33. **Journal des consultations personnelles :** les méthodes `show()` des contrôleurs utilisateurs (back-office et root) chargent la fiche après autorisation, sans écrire d'événement dédié de consultation. Aucun journal spécialisé ne permet de vérifier acteur, utilisateur cible, date/heure, coopérative, origine UI/API et résultat autorisé/refusé. La règle de consultation silencieuse vis-à-vis de l'utilisateur n'est donc pas encore démontrée ; le journal dédié, consultable uniquement par `super_admin_root`, reste à implémenter.
34. **Séparation des journaux :** `AuditEventController` expose les événements d'audit généraux aux utilisateurs disposant de `audit.view`, filtrés par coopérative ; `AuditEventPolicy` autorise aussi les rôles coopératifs selon leurs permissions. Il s'agit du journal d'audit général, pas du journal confidentiel des consultations de fiches personnelles. Une catégorie dédiée et une politique strictement root-only sont nécessaires pour éviter toute exposition croisée.
35. **Événements de sécurité :** `SecurityEventService` sait créer des événements de sécurité avec utilisateur, IP, agent utilisateur, navigateur, appareil, métadonnées et date. Toutefois, aucune politique, route de consultation, filtre d'accès root-only, export ni règle de rétention dédiée n'a été identifiée pour cette table. L'existence du service ne prouve pas le cycle complet de supervision de sécurité validé.
36. **Révocation des sessions :** `SessionService::revokeForUser()` révoque toutes les sessions actives une par une et journalise chaque révocation ; le mécanisme existe côté service. En revanche, les routes exposées ne proposent que la révocation d'une session individuelle par l'utilisateur et par root. L'action globale personnelle, sa confirmation et son test HTTP restent absents.
37. **Sessions multi-appareils :** le contrôleur permet de consulter les sessions actives et de révoquer une session individuelle ; les tests couvrent l'isolation entre utilisateurs et la révocation individuelle. Ils ne couvrent pas les délais d'inactivité par rôle, la persistance différenciée des cookies, l'avertissement deux minutes avant expiration, ni la déconnexion globale.
38. **Notifications de sécurité :** les notifications trouvées concernent l'invitation et la réinitialisation du mot de passe. Aucun flux de notification pour nouvel appareil, pays inhabituel, OTP, révocation d'accès, changement de profil ou événement de sécurité critique n'a été identifié. Aucun centre de préférences/historique de notifications ni canal multilingue FR/EN/AR n'a été repéré dans le domaine Identity.
39. **Export et rétention des journaux :** aucune implémentation d'export PDF/CSV/JSON, de lien temporaire signé de 15 minutes, de suppression du fichier après 24 heures, ni de politique de purge différenciée (2 ans / 5 ans / 90 jours selon catégorie) n'a été repérée dans les composants Audit/Identity inspectés. Les exigences de rétention et de sauvegarde inviolable doivent être intégrées à la conception de correction.
40. **Tests d'audit et sécurité :** les tests présents couvrent la révocation individuelle et les permissions générales de consultation des événements, mais aucun test spécifique n'a été identifié pour le journal de consultation personnelle root-only, la chaîne d'intégrité, le contrôle périodique, les exports sécurisés, la rétention, les notifications de sécurité ou la déconnexion globale.
41. **Portée des preuves :** ces constats décrivent les fichiers présents sur `feature/Identity`. Les migrations n'ont pas été exécutées et les tests n'ont pas été lancés pendant l'audit GitHub ; aucun statut de test local n'est présumé.

**Statut :** contrôle des composants Audit/Identity terminé pour cette passe documentaire. L'audit fonctionnel et technique Identity peut maintenant être consolidé en matrice d'écarts et plan de correction, sans commencer les modifications de code.


### 20.9 Décisions complémentaires — politique et historique des mots de passe

**Décisions confirmées le 8 novembre 2026 :**
1. La politique renforcée ID-01 décrite à la section 8 s'applique à tous les rôles et à tous les parcours de définition ou de remplacement d'un mot de passe.
2. L'historique ID-02 interdit le mot de passe actuel et les cinq anciens mots de passe.
3. Seuls cinq anciens hashes sont conservés, en plus du hash courant.
4. L'ancien hash courant est ajouté à l'historique uniquement dans la transaction d'une opération réussie. Toute opération annulée ou échouée ne laisse aucune entrée.
5. Lorsqu'un sixième ancien hash est ajouté, le plus ancien est supprimé automatiquement.
6. Les mêmes contrôles doivent être appliqués aux changements volontaires/forcés, réinitialisations et acceptations d'invitation/activation.

**État du dépôt au début de la correction :**
- PasswordPolicy impose la longueur, la majuscule, la minuscule et le chiffre, mais rejette les espaces et n'exige pas de caractère spécial.
- Aucun contrôle de données personnelles, de mots de passe courants/compromis ou de liste locale versionnée n'a été identifié dans les fichiers examinés.
- Aucun modèle, service ou migration d'historique des mots de passe n'a été identifié.
- PasswordService, PasswordResetService, ForcedPasswordChangeController et UserInvitationService définissent ou remplacent un mot de passe sans contrôle commun complet de l'historique.
- Le reset reste configuré à 60 minutes, n'invalide pas les anciens liens et ne vérifie pas l'état actif du compte.
- Les tests de politique et d'historique n'ont pas été identifiés dans l'arborescence examinée et aucun test n'a été exécuté à distance.

**Plan de correction initial :**
- [ ] Ajouter une migration append-only pour l'historique des mots de passe.
- [ ] Ajouter un modèle/service d'historique avec transactions, verrouillage et limite stricte de cinq anciens hashes.
- [ ] Centraliser les contrôles de politique et d'historique pour tous les flux de mot de passe.
- [ ] Corriger l'expiration, l'invalidation et l'éligibilité des tokens de réinitialisation.
- [ ] Révoquer les sessions et tokens API dans tous les flux où la décision l'exige.
- [ ] Concevoir et implémenter le contrôle de mots de passe courants/compromis, sa liste locale versionnée et son mécanisme de mise à jour sécurisé.
- [ ] Ajouter les tests unitaires, service, HTTP et de concurrence ; exécuter les tests localement.

**État :** décisions validées ; audit des fichiers ciblés effectué ; implémentation à commencer par lots.

### 20.10 Suivi de la première tranche d'implémentation — 8 novembre 2026

**Branche :** feature/Identity

| Élément | État | Preuve / remarque |
|---|---|---|
| Migration `user_password_histories` | Code ajouté — migration non exécutée | `2026_11_08_000001_create_user_password_histories_table.php` |
| Service d'historique | Code ajouté — tests à exécuter | `PasswordHistoryService`, limite à cinq hashes précédents |
| Politique de complexité Unicode | Code ajouté — tests à exécuter | Majuscule/minuscule/chiffre/spécial ; espaces et séparateurs Unicode autorisés |
| Détection d'informations personnelles | Code ajouté — tests à exécuter | Prénom, nom complet, fragments e-mail suffisamment longs et identifiant exact |
| Changement volontaire | Intégration ajoutée — test à exécuter | Vérification historique, archivage transactionnel, révocation sessions et tokens API dans `PasswordService` |
| Changement forcé | Intégration ajoutée — test à exécuter | Historique, archivage, révocation sessions et tokens API |
| Acceptation d'invitation | Intégration ajoutée — test à exécuter | Contrôle contextualisé et archivage de l'ancien hash dans la transaction |
| Réinitialisation | Corrections ajoutées — tests à exécuter | 30 minutes, invalidation des anciens liens, compte actif uniquement, historique et révocation sessions/tokens |
| Réponse publique reset | Correction ajoutée — test à exécuter | Les comptes non actifs ne déclenchent pas l'envoi ; réponse générique conservée |
| Tests de politique | Fichiers ajoutés — non exécutés | `PasswordPolicyTest` |
| Tests d'historique | Fichiers ajoutés — non exécutés | `PasswordHistoryServiceTest` |
| Vérification CI / suite complète | Non vérifiée | L'environnement GitHub utilisé pour cette modification ne permet pas d'exécuter PHPUnit ou les migrations du projet. |

**Commits de cette tranche :**
- Documentation des décisions : `26b4e14e1174ca8f5870e5973499f13d21aa252e`
- Politique et contrôles : commits `c7fd2af`, `9f4fd35`, `4f331ab`, `e102806`
- Historique et intégrations : commits `c921933`, `b5d25c9`, `c24eb91`, `1c6bdf1`, `044e41e`, `13dd1c9`, `0ec9ae7`, `d9aae27`, `78a9f90`, `a070e2e`
- Tests : commits `68ed2fa`, `4e81517`, `2d8cce0`, `5b77e1a`, `3bdd0b2`

**Limites restantes avant de considérer ID-01/ID-02 terminés :**
- [ ] Vérifier et corriger les flux de création/activation manuelle qui ne passent pas encore par une validation complète du mot de passe final.
- [ ] Implémenter la vérification des mots de passe courants/compromis avec k-anonymity, liste locale versionnée, intégrité, mise à jour planifiée et retour arrière.
- [ ] Ajouter les alertes root et le tableau de bord de gestion de la liste de mots de passe compromis.
- [ ] Vérifier le contrôle des mots de passe des comptes existants à la prochaine authentification réussie et le changement obligatoire avant dashboard.
- [ ] Ajouter la notification e-mail correspondante et vérifier le verrouillage des routes pendant le changement obligatoire.
- [ ] Compléter les tests de réutilisation, de rotation du cinquième/sixième hash, d'échec/rollback, de reset, d'invitation et de révocation des sessions/tokens.
- [ ] Exécuter localement la migration, les tests ciblés, puis toute la suite Identity ; enregistrer les résultats et le commit de validation.

**Important :** « Code ajouté » ne signifie ni migration exécutée, ni test vert, ni validation de production. La mise en œuvre de la politique ID-01 reste partielle jusqu'à réalisation des limites restantes.


### 20.11 Correction après retour des tests locaux — 8 novembre 2026

**Retour utilisateur :** plusieurs cas de `Tests\\Framework\\Domains\\Identity\\Password\\Rules\\PasswordPolicyTest` échouaient car les fixtures utilisaient des mots de passe sans caractère spécial. La nouvelle politique exige bien un caractère spécial ; c'est donc le jeu de données des tests qui était obsolète, et non la règle métier.

**Correction commitée :**
- Fichier : `tests/Framework/Domains/Identity/Password/Rules/PasswordPolicyTest.php`
- Commit : `e613ed5828b0fbe4472f6186188ae7936d474f20`
- Fixtures alignées sur la politique : caractère spécial obligatoire, espaces autorisés, bornes 12 et 128 caractères, et mots de passe distincts dans le test de changement.
- Le test historique `test_special_character_is_optional` a été remplacé par un test vérifiant explicitement que l'absence de caractère spécial est refusée.
- Le test interdisant les espaces a été remplacé par un test qui confirme que les espaces restent autorisés.

**État après correction :** l'utilisateur confirme que `php artisan test --filter=PasswordPolicyTest` est vert. Le test ciblé est donc validé selon le retour d'exécution local.

**Validation utilisateur :**
- [x] Résultat vert confirmé pour `php artisan test --filter=PasswordPolicyTest`.
- [ ] Conserver le résultat détaillé de PHPUnit dans le suivi local/CI si nécessaire.
- [ ] Continuer avec les tests de l'historique des mots de passe ; ne pas extrapoler ce résultat aux autres suites.


### 20.12 Validation locale — PasswordPolicyTest

**Retour utilisateur :** test vert confirmé après récupération de la correction des fixtures.

- [x] `php artisan test --filter=PasswordPolicyTest` — **VERT**, selon confirmation utilisateur.
- [ ] `php artisan test --filter=PasswordHistoryServiceTest`
- [ ] `php artisan test --filter=ForcedPasswordChangeControllerTest`
- [ ] `php artisan test --filter=UserInvitationServiceTest`
- [ ] Tests de réinitialisation du mot de passe.
- [ ] Migration de l'historique puis tests associés.
- [ ] Suite complète Identity.

**Portée de la validation :** seul `PasswordPolicyTest` est déclaré vert. Aucun autre test, migration ou parcours n'est considéré validé par cette confirmation.


### 20.13 Validation locale — PasswordHistoryServiceTest

**Retour utilisateur :** test vert confirmé.

- [x] `php artisan test --filter=PasswordHistoryServiceTest` — **VERT**, selon confirmation utilisateur.
- [ ] `php artisan test --filter=ForcedPasswordChangeControllerTest`
- [ ] `php artisan test --filter=UserInvitationServiceTest`
- [ ] Tests de réinitialisation du mot de passe.
- [ ] Migration de l'historique puis tests associés.
- [ ] Suite complète Identity.

**Portée :** cette confirmation valide uniquement le test ciblé du service d'historique ; elle ne prouve pas encore l'exécution de la migration ni la validation de tous les parcours d'écriture.


### 20.14 Validation locale — ForcedPasswordChangeControllerTest

**Retour utilisateur :** test vert confirmé.

- [x] `php artisan test --filter=ForcedPasswordChangeControllerTest` — **VERT**, selon confirmation utilisateur.
- [ ] `php artisan test --filter=UserInvitationServiceTest`
- [ ] Tests de réinitialisation du mot de passe.
- [ ] Migration de l'historique puis tests associés.
- [ ] Suite complète Identity.

**Portée :** cette confirmation valide uniquement la suite ciblée du contrôleur de changement forcé. Les autres parcours et la migration restent à valider séparément.


### 20.15 Validation locale — UserInvitationServiceTest

**Retour utilisateur :** test vert confirmé.

- [x] `php artisan test --filter=UserInvitationServiceTest` — **VERT**, selon confirmation utilisateur.
- [ ] Tests de réinitialisation du mot de passe.
- [ ] Exécuter la migration de l'historique sur la base locale de test.
- [ ] Vérifier les tests d'intégration/HTTP des parcours de changement, invitation et reset.
- [ ] Exécuter la suite complète Identity.

**Portée :** cette confirmation valide uniquement la suite ciblée du service d'invitation. Elle ne valide pas encore les autres flux ni la migration.


### 20.16 Validation locale — PasswordResetServiceTest

**Retour utilisateur :** test vert confirmé après correction des fixtures.

- [x] `php artisan test --filter=PasswordResetServiceTest` — **VERT**, selon confirmation utilisateur.
- [x] Correction des fixtures du test pour respecter la politique : mots de passe conformes (12 caractères minimum, majuscule, minuscule, chiffre et caractère spécial).
- [x] Correction du message attendu pour la réutilisation : le service applique l'interdiction du mot de passe courant et des cinq précédents.
- [ ] Exécuter la migration de l'historique sur la base locale de test.
- [ ] Vérifier les tests d'intégration/HTTP des parcours de changement, invitation et reset.
- [ ] Exécuter la suite complète Identity.

**Commit de correction des tests :** `c14d145adc550e8073c8770239ad545231779a11`.

**Portée :** le test ciblé de reset est vert selon le retour utilisateur. Cela ne valide pas encore la migration, la suite complète Identity, ni l'ensemble des scénarios d'intégration.


## 20.17 — Migration de l'historique des mots de passe exécutée

Le 8 novembre 2026, l'utilisateur a confirmé l'exécution locale de :

```bash
php artisan migrate
```

Résultat Laravel :

```
2026_11_08_000001_create_user_password_histories_table ...... 229.90ms DONE
```

La migration `2026_11_08_000001_create_user_password_histories_table` est donc **exécutée avec succès sur la base locale**. Cette preuve confirme l'application de la migration, mais ne valide pas à elle seule l'intégrité complète du schéma, les parcours métier, l'atomicité ou la concurrence.

**Prochaine étape :** exécuter les tests d'intégration liés à l'historique et aux changements/réinitialisations de mot de passe, puis la suite complète Identity. Ne marquer ces validations comme vertes qu'après confirmation des résultats.


## 20.18 — Tests de l'historique des mots de passe

Le 8 novembre 2026, l'utilisateur a confirmé que la commande suivante est **verte** :

```bash
php artisan test --filter=PasswordHistory
```

Cette validation confirme que les tests correspondant au filtre `PasswordHistory` passent dans l'environnement local. Elle ne remplace pas les tests HTTP de bout en bout, les contrôles de concurrence ni l'exécution de toute la suite Identity.

**Prochaine étape :** exécuter les tests HTTP/intégration liés aux changements volontaires et forcés de mot de passe ainsi qu'à la réinitialisation, puis lancer la suite complète Identity.


## 20.19 — Échecs révélés par le filtre Password et correction des fixtures

Le 8 novembre 2026, l'exécution élargie `php artisan test --filter=Password` a révélé :

- des fixtures de tests utilisant des mots de passe sans caractère spécial, incompatibles avec la politique ID-01 déjà validée ;
- un échec distinct dans `UserManagementControllerTest` : `Call to a member function all() on array`, signalé au moment de l'assertion de redirection du parcours d'activation root avec changement forcé.

Corrections apportées aux seules fixtures de tests (aucun assouplissement de la politique applicative) :
- `UserManagementControllerTest.php` : `NewSecurePassword2026!` ;
- `PasswordResetControllerTest.php` : `NewPassword123!` ;
- `ResetPasswordRequestTest.php` : `ValidPassword123!` et `DifferentPassword123!`.

Commits des trois corrections :
- `7f67460e0a31c0ff14c42b28060241faf7dd5830`
- `f9fec3607000d1dd56938577aba71a23ec027742`
- `851f842d20315cfafd3b7275c4583064073d69d3`

**État :** corrections poussées, mais non encore confirmées vertes par exécution locale. L'erreur `all() on array` reste à isoler ; ne pas la considérer comme corrigée par les changements de fixtures.


## 20.20 — Validation HTTP du UserManagementController

Le 8 novembre 2026, l'utilisateur a confirmé que le test ciblé du contrôleur de gestion des utilisateurs est **VERT** après récupération des corrections de fixtures :

```bash
php artisan test --filter=UserManagementControllerTest
```

Cette confirmation valide la suite ciblée `UserManagementControllerTest` dans l'environnement local. L'erreur précédemment signalée `Call to a member function all() on array` n'est donc plus bloquante dans cette exécution ciblée.

Les corrections de fixtures des commits suivants sont désormais couvertes par ce retour de test vert :
- `7f67460e0a31c0ff14c42b28060241faf7dd5830` — mot de passe conforme dans `UserManagementControllerTest.php` ;
- `f9fec3607000d1dd56938577aba71a23ec027742` — fixtures de `PasswordResetControllerTest.php` ;
- `851f842d20315cfafd3b7275c4583064073d69d3` — fixtures de `ResetPasswordRequestTest.php`.

**Limite de validation :** ce résultat ne confirme pas encore que le filtre global `Password` est entièrement vert, ni que toute la suite Identity passe. Les tests de reset HTTP, les tests d'intégration/concurrence et la suite complète restent à exécuter séparément.


## 20.21 — Diagnostic du filtre Password : fixtures de PasswordServiceTest

Après la confirmation verte de `UserManagementControllerTest`, l'utilisateur a relancé :

```bash
php artisan test --filter=Password
```

Le filtre échoue encore avec plusieurs exceptions :

`InvalidArgumentException: Password must contain at least one special character.`

L'audit du dépôt `feature/Identity` a identifié une cause concrète dans :

`tests/Framework/Domains/Identity/Password/Services/PasswordServiceTest.php`

Plusieurs tests de changement de mot de passe fournissent comme nouveau mot de passe `MahlinePassword13`, sans caractère spécial, alors que la règle ID-01 exige une majuscule, une minuscule, un chiffre et un caractère spécial. La correction des fixtures de ce fichier doit utiliser un mot de passe conforme, par exemple `MahlinePassword13!`, pour les scénarios qui attendent une réussite.

Un test supplémentaire doit être corrigé sur le plan fonctionnel : `test_change_password_rejects_password_with_spaces` affirme que les espaces sont interdits, alors que la décision ID-01 autorise explicitement les espaces et caractères Unicode. Son scénario doit devenir un test d'acceptation d'un mot de passe contenant des espaces et un caractère spécial, par exemple `Mahline Password13!`.

**Correction appliquée le 9 novembre 2026 :**
- Tous les scénarios de réussite et les scénarios où l'erreur attendue porte sur le mot de passe courant utilisent désormais `MahlinePassword13!`, conforme à ID-01.
- Le scénario qui rejetait les espaces a été remplacé par `test_change_password_accepts_password_with_spaces`, qui vérifie qu'un mot de passe valide contenant un espace (`Mahline Password13!`) est accepté et correctement haché.
- Aucun changement n'a été apporté à `PasswordPolicy.php` ni au comportement applicatif.

**Commit :** `8a31970f8d983df7926f3a13d696903edd0471b3`.

**Vérification du dépôt :** le fichier a été relu après commit ; aucune occurrence de `MahlinePassword13` sans caractère spécial ne subsiste dans ce test, le nouveau test d'acceptation des espaces est présent.

**État des tests :** l'utilisateur a confirmé le 9 novembre 2026 que les deux commandes suivantes sont vertes : `php artisan test --filter=PasswordServiceTest` et `php artisan test --filter=Password`.


## 20.22 — Correction des tests PasswordService

Le 9 novembre 2026, après accord de l'utilisateur, le fichier `PasswordServiceTest.php` a été corrigé sur `feature/Identity` selon la politique ID-01 : fixtures conformes avec caractère spécial et test d'acceptation des espaces. La politique applicative n'a pas été modifiée.

Commit : `8a31970f8d983df7926f3a13d696903edd0471b3`.

La correction est commitée et vérifiée sur GitHub. Le 9 novembre 2026, l'utilisateur a confirmé vertes les deux commandes : `php artisan test --filter=PasswordServiceTest` et `php artisan test --filter=Password`. Le filtre global Password est donc validé dans l'environnement local.


## 20.23 — Validation locale des tests Password

Le 9 novembre 2026, l'utilisateur a confirmé que les deux commandes suivantes sont **VERTES** dans son environnement local :

```bash
php artisan test --filter=PasswordServiceTest
php artisan test --filter=Password
```

Cette validation confirme le test ciblé du service et l'ensemble des tests sélectionnés par le filtre global `Password`. Elle ne vaut pas validation de toute la suite Identity, ni des tests non sélectionnés par ce filtre.

**Prochaine étape :** poursuivre les tests d'intégration/HTTP et exécuter la suite complète du domaine Identity.


## 20.24 — Validation du contrôleur HTTP de réinitialisation

Le 9 novembre 2026, l'utilisateur a confirmé que le test ciblé suivant est **VERT** :

```bash
php artisan test --filter=PasswordResetControllerTest
```

Cette validation couvre uniquement les tests sélectionnés par `PasswordResetControllerTest` dans l'environnement local. Elle ne vaut pas validation de l'ensemble des parcours Identity ni de la suite complète.

**Prochaine étape :** poursuivre les tests HTTP/intégration ciblés restants, puis exécuter la suite complète du domaine Identity.


## 20.25 — Validation des sessions personnelles et des invitations HTTP

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les trois tests HTTP suivants après corrections sur `feature/Identity` :

```bash
php artisan test --filter=AuthenticationSessionControllerTest
php artisan test --filter=UserInvitationControllerTest
php artisan test --filter=UserInvitationThrottleTest
```

Corrections associées :

- `routes/web.php` : déplacement des routes de gestion des sessions personnelles dans un groupe dédié autorisant `super_admin`, `cooperative_admin` et `user`, tout en conservant `auth` et `EnsureActiveAuthenticationSession`. Les routes d'administration restent dans le groupe back-office réservé à `super_admin` et `cooperative_admin`. Le contrôleur conserve le contrôle de propriété des sessions.
- `UserInvitationControllerTest.php` : fixtures de mots de passe valides mises en conformité avec ID-01 ; le scénario de confirmation différente conserve deux valeurs distinctes et conformes ; le scénario `weakpassword` reste volontairement invalide.
- `UserInvitationThrottleTest.php` : fixture conforme à ID-01 afin que les requêtes atteignent effectivement la validation du token et le middleware de limitation.

Commits de correction :
- Routes de sessions personnelles : `8ab1be9d1dd5c054e6e0e688fb18e07c37f94e32`.
- Tests d'invitation : `4cc1c74e99aa63dfe0258ab32bf72db72b0dd784`.
- Test de limitation des invitations : `4a7d2028ec03b26224efe70c5afc90c02b07abb7`.

La validation est limitée à ces trois suites ciblées. Elle ne vaut pas validation de toute la suite Identity. La suite complète et les contrôles de style/analyse statique restent à exécuter.

## Validation globale du 9 novembre 2026

- Exécution complète confirmée par l'utilisateur : `php artisan test`.
- Résultat : **1 189 tests réussis, 3 147 assertions réussies**.
- Contrôle de style confirmé par l'utilisateur : `php vendor/bin/pint --test`.
- Résultat Pint : **351 fichiers passés**, aucune correction de formatage restante signalée.
- Les corrections de fixtures/autorisation des tests Catalog, Categories et Products sont couvertes par cette exécution globale.
- Cette validation atteste le résultat de tests et de style dans l'environnement local de l'utilisateur ; elle ne remplace pas l'audit final du diff ni les vérifications CI éventuelles.


## 20.26 — Activation manuelle root et changement obligatoire du mot de passe

Le parcours a été implémenté sur `feature/Identity` selon le périmètre validé : activation manuelle par `super_admin_root` uniquement. Le mot de passe temporaire reste `MahlineMahline` pour le moment et est communiqué manuellement ; aucun envoi automatique par e-mail ni appel vocal automatisé n'est ajouté.

Le garde-fou bloque les accès métier web pendant que `must_change_password` est actif et protège également les routes API authentifiées actuellement déclarées. Seules les routes de changement obligatoire et de déconnexion restent accessibles. Le parcours d'invitation et le changement volontaire ne sont pas modifiés.

Après le changement obligatoire réussi :
- la session web qui réalise l'opération est conservée ;
- les autres sessions Identity actives sont révoquées ;
- les tokens API existants sont supprimés ;
- l'utilisateur peut accéder à son espace selon son rôle et ses permissions.

Fichiers/éléments concernés :
- `EnsureForcedPasswordChangeCompleted` : garde-fou d'accès pendant le changement obligatoire ;
- `bootstrap/app.php` : application du garde-fou au groupe web ;
- `routes/api.php` : protection des routes API authentifiées présentes ;
- `SessionService::revokeOtherSessions()` : révocation des autres sessions sans fermer la session courante ;
- `ForcedPasswordChangeController` : conservation de la session courante uniquement pour le changement forcé ; comportement volontaire conservé ;
- `ForcedPasswordChangeControllerTest` : tests de blocage des routes métier/API et de conservation de la session courante, révocation des autres sessions et suppression des tokens API.

Commits de la séquence :
- `0761f879299ee978816ee293b6bbd4b089a5e952` — middleware de garde-fou ;
- `ed02919e484cfd77d909f1cdaa30fde7296a25d2` — révocation des autres sessions ;
- `c86ff3ace34bfe07aefc8b2eb4698acab1705b80` — application au groupe web ;
- `825235b6847911f398ab7d9ac62562f193d37c39` — protection des routes API existantes ;
- `73454a9086a2aee4127172167a92b9314acf9d10` — tests de blocage web/API ;
- `5cfb7e61305ff1ce4f27fddbb5410165b9037cd3` — correction du contrôleur ;
- `8b2286f1ba6945186aea459d81f39ad9175aa985` — tests de régression de session.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
```bash
php artisan test --filter=ForcedPasswordChangeControllerTest
php vendor/bin/pint --test
php artisan test
```
Les trois commandes sont confirmées vertes. Aucun nombre de tests/assertions n'est indiqué ici, car le résultat communiqué pour cette exécution complète ne précisait pas de décompte.

**État :** implémentation et validation locale confirmées. L'audit final du diff et les vérifications CI éventuelles restent distincts de ces résultats.


## Validation du verrouillage concurrent — ForcedPasswordChangeController

Le contrôle de concurrence de la modification du mot de passe a été corrigé et validé localement par l'utilisateur le 9 novembre 2026.

- Les validations contextuelles `PasswordPolicy::validate()` et `PasswordPolicy::validateChange()` sont désormais exécutées à l'intérieur de la transaction.
- Elles sont exécutées après `lockForUpdate()` et les contrôles d'état du compte.
- Elles utilisent l'instance fraîchement verrouillée `$lockedUser`, et non l'instance utilisateur chargée avant la transaction.
- Les exceptions `InvalidArgumentException` sont toujours converties en erreurs de validation affichées à l'utilisateur.
- L'historique, la révocation des sessions, la suppression des tokens API, la journalisation et la distinction entre changement forcé et volontaire sont conservés.

**Validation locale confirmée par l'utilisateur :**
- `php artisan test --filter=ForcedPasswordChangeControllerTest` — VERT.
- `php vendor/bin/pint --test` — VERT.

**État :** correction appliquée dans le fichier local et tests ciblés/style confirmés verts par l'utilisateur. Le SHA du commit applicatif n'est pas enregistré dans ce suivi.


## 20.27 — Tests de rejet des informations personnelles dans les mots de passe

Des tests complémentaires ont été ajoutés à `tests/Framework/Domains/Identity/Password/Rules/PasswordPolicyTest.php` afin de couvrir le contrôle des informations personnelles déjà implémenté dans `PasswordPolicy`.

Couverture ajoutée :
- rejet du prénom ;
- rejet du nom complet ;
- rejet de la partie locale de l'adresse e-mail ;
- rejet d'un fragment reconnaissable de l'adresse e-mail ;
- détection insensible à la casse et aux séparateurs ;
- acceptation d'un mot de passe ne contenant pas d'information personnelle reconnaissable.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
- `php artisan test --filter=PasswordPolicyTest` — VERT ;
- `php vendor/bin/pint --test` — VERT.

Commit des tests : `8814862caca5dae7c7e9e226e6dc766ed9cb74db`.

Aucune modification de la politique applicative n'a été faite dans cette étape. Les tests Unicode détaillés, les limites et les messages de validation restent à compléter dans le backlog.

**Décision de suivi :** le contrôle des mots de passe courants ou compromis (ID01-03) est reporté à une étape ultérieure à la demande de l'utilisateur. Il reste explicitement ouvert dans le backlog et ne doit pas être considéré comme implémenté ou validé.


## 20.28 — Couverture Unicode et messages de la politique de mot de passe

Le 9 novembre 2026, les tests de `tests/Framework/Domains/Identity/Password/Rules/PasswordPolicyTest.php` ont été complétés pour couvrir les comportements Unicode et les messages exacts des erreurs de `PasswordPolicy`.

Couverture ajoutée :
- acceptation des majuscules et minuscules accentuées ;
- acceptation des chiffres arabes Unicode ;
- acceptation d'un caractère spécial Unicode ;
- vérification que les lettres Unicode et les espaces ne satisfont pas l'exigence de caractère spécial ;
- vérification du calcul de longueur en caractères Unicode ;
- vérification exacte des messages pour longueur minimale/maximale, majuscule, minuscule, chiffre, caractère spécial, information personnelle et nouveau mot de passe identique à l'ancien.

Aucun code applicatif n'a été modifié.

**Commit des tests :** `45290bceefc84158f1158ecf7b626537e9682c43`.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
- `php artisan test --filter=PasswordPolicyTest` — VERT ;
- `php vendor/bin/pint --test` — VERT.

**État :** ID01-17 est validé pour cette couverture. Le contrôle des mots de passe courants/compromis ID01-03 reste reporté à la demande de l'utilisateur.


## 20.29 — Atomicité de l'historique des mots de passe et rollback des parcours

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les quatre suites de tests ciblées couvrant une panne de persistance du journal d'audit pendant une opération de changement de mot de passe :

```bash
php artisan test tests/Framework/Domains/Identity/Password/Services/PasswordServiceTest.php tests/Framework/Domains/Identity/Password/Services/PasswordResetServiceTest.php tests/Feature/Domains/Identity/Password/Http/Controllers/ForcedPasswordChangeControllerTest.php tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserInvitationControllerTest.php
php vendor/bin/pint --test
```

Les tests provoquent une exception lors de la création de l'événement d'audit, puis vérifient que la transaction annule les modifications déjà effectuées :
- changement volontaire : ancien mot de passe conservé, aucun historique ajouté et token API non révoqué ;
- reset : ancien mot de passe conservé, token de reset toujours inutilisé, aucun historique ajouté et token API non révoqué ;
- changement forcé : mot de passe temporaire conservé, obligation de changement maintenue, aucun historique ajouté et token API non révoqué ;
- acceptation d'invitation : compte toujours pending, e-mail non vérifié, ancien mot de passe conservé, invitation non consommée et aucun historique ajouté.

Aucun code applicatif n'a été modifié dans cette étape. Le service `PasswordHistoryService` documente que l'archivage doit être exécuté dans la même transaction que le remplacement du mot de passe ; les quatre tests de régression vérifient désormais le rollback en cas d'échec d'audit.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :** les quatre suites ciblées et `php vendor/bin/pint --test` sont VERTS.

**État :** ID02-02 et la couverture rollback d'ID02-06 sont validés pour les quatre parcours testés. Les contrôles de concurrence, de réutilisation des cinq anciens mots de passe, de rotation, de compatibilité et de suppression restent à auditer.

## 20.30 — Vérification du verrouillage concurrent de l'utilisateur

Le test `PasswordServiceTest` a été complété sur `feature/Identity` pour vérifier deux propriétés :
- le service de changement de mot de passe émet une requête `SELECT ... FOR UPDATE` ciblant la ligne de l'utilisateur ;
- une transaction ouverte sur une première connexion MySQL empêche une deuxième connexion d'obtenir le verrou exclusif de cette même ligne avec `NOWAIT`.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
- `php artisan test --filter=PasswordServiceTest` — VERT ;
- `php vendor/bin/pint --test` — VERT.

Cette couverture confirme l'émission du verrou par le service et le comportement de verrouillage InnoDB entre deux connexions. Elle ne prétend pas simuler deux requêtes applicatives complètes qui changent simultanément le même mot de passe ; ce scénario bout-en-bout reste une couverture complémentaire possible.

**Commit du test :** `ed0261c97ade2bdebc9320e9c3e7f395265a753c` (dernier commit du fichier de test).

**État :** ID02-03 validé pour le verrouillage du service et la contention MySQL. Les tests de réutilisation des cinq anciens mots de passe, rotation, application à tous les parcours, compatibilité et suppression restent à auditer.

## 20.31 — Refus de réutilisation et rotation de l'historique des mots de passe

Deux tests complémentaires ont été ajoutés dans `tests/Framework/Domains/Identity/Password/Services/PasswordServiceTest.php` :

- `test_password_change_rejects_each_of_the_five_previous_passwords` : après cinq changements successifs, chacun des cinq anciens mots de passe est refusé ; le mot de passe courant reste inchangé après les tentatives de réutilisation.
- `test_password_history_retains_only_the_five_most_recent_password_hashes` : après six changements, l'historique conserve exactement les cinq hashes les plus récents et élimine le plus ancien.

Aucun code applicatif n'a été modifié dans cette étape : le service d'historique existant est couvert par ces tests supplémentaires.

**Commit des tests :** `f4595f26502e0e74d4853fb0dbe09a5d70f6d11d`.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
- `php artisan test --filter=PasswordServiceTest` — VERT ;
- `php vendor/bin/pint --test` — VERT.

**État :** ID02-04 et ID02-05 validés. La vérification de l'application commune de l'historique aux différents parcours, des comptes historiques et de la suppression physique reste à réaliser.


## 20.32 — Historique du mot de passe lors de l'activation manuelle root

L'audit a détecté que `UserManagementService::activateAndVerifyUser()` remplaçait le hash courant par `MahlineMahline` sans l'archiver. Cette opération échappait donc à la règle commune des changements de mot de passe.

Correction sur `feature/Identity` : injection du `PasswordHistoryService` dans `UserManagementService` et archivage du hash courant dans la transaction, avant l'affectation du mot de passe temporaire. Le comportement fonctionnel validé reste inchangé : activation par `super_admin_root`, statut actif, e-mail vérifié, `must_change_password=true`, mot de passe temporaire `MahlineMahline`, révocation des invitations et des anciens moyens d'accès, audit métier.

Test ajouté : `test_root_temporary_activation_archives_the_existing_password`, qui vérifie l'état activé, l'obligation de changement, le mot de passe temporaire et la présence/vérification de l'ancien hash dans `user_password_histories`.

Commits :
- `6b70f2065d6f1ba15f57640787bda0e8324ee30e` — correction du service ;
- `9f5d774293fcb86ac0a05cd52da53cca8fe48d25` — test de régression.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :** `php artisan test --filter=UserManagementServiceTest` et `php vendor/bin/pint --test` — VERTS.

**État :** ID02-07 validé pour les cinq parcours de remplacement recensés. Les comptes sans hash courant, la compatibilité des comptes historiques et la suppression physique restent à examiner.


## 20.33 — Cas limites et cycle de vie de l'historique des mots de passe

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les commandes locales :

```bash
php artisan test --filter=PasswordServiceTest
php artisan test --filter=UserManagementServiceTest
php vendor/bin/pint --test
```

Deux protections/tests ont été ajoutés sur `feature/Identity` :

- **Hash courant absent :** `PasswordHistoryService::archiveCurrentPassword()` refuse désormais d'archiver un hash nul ou vide et lève une `InvalidArgumentException` explicite. Test : `test_password_history_refuses_to_archive_an_empty_current_hash`.
- **Cycle de vie du compte :** `test_password_history_survives_soft_delete_and_cascades_on_force_delete` confirme que la suppression logique conserve l'historique et que la suppression physique exceptionnelle le supprime par cascade de la clé étrangère.

Commit du test de cycle de vie : `b231483c25ab1fba5dfa5020fd3e8f7fbb840017`.

**Limite de validation :** ces tests ne valident pas encore la compatibilité des anciens formats de hash ni le traitement des comptes historiques dont le hash aurait été créé par une ancienne version de l'application. Cet audit reste ouvert.


## 20.34 — Rehash des mots de passe obsolètes à la connexion

L'audit du parcours personnalisé `AuthenticationService` a montré que le projet utilise `Hash::check()` puis laisse le workflow effectuer la connexion. Dans ce parcours, le rehash automatique du fournisseur Laravel n'est pas déclenché.

Correction sur `feature/Identity` : après vérification réussie du mot de passe, `AuthenticationService` contrôle `hashing.rehash_on_login` et `Hash::needsRehash()`. Si les paramètres du hash sont obsolètes, il enregistre un nouveau hash du même mot de passe. Cette opération ne constitue pas un changement de mot de passe : elle n'ajoute donc aucune ligne à `user_password_histories`.

Tests ajoutés dans `AuthenticationServiceTest` :
- `test_successful_login_rehashes_an_outdated_password_hash` : un hash bcrypt de coût inférieur est recalculé avec la configuration courante ; le mot de passe reste vérifiable et aucun historique de changement n'est créé.
- `test_successful_login_does_not_rehash_when_rehash_on_login_is_disabled` : l'option désactivée préserve le hash existant.

Commits :
- `d8585f716ec2eb97be8705407ce5dfd5c8634af9` — rehash après connexion réussie ;
- `7d01d96f7950d0ea7748c09393cb14186bcaf68e` — tests de régression.

**Validation locale confirmée par l'utilisateur le 9 novembre 2026 :**
- `php artisan test --filter=AuthenticationServiceTest` — VERT ;
- `php vendor/bin/pint --test` — VERT.

**Décision explicite de l'utilisateur :** l'audit de compatibilité entre algorithmes bcrypt et Argon (et la migration inter-algorithmes des anciens hashes) est reporté à une étape ultérieure. Il reste inscrit au backlog sous ID02-12 et ne doit pas être entrepris dans l'audit courant.


## 20.35 — Harmonisation des réponses publiques d'authentification

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les commandes locales :

```bash
php artisan test --filter=AuthenticationControllerTest
php artisan test --filter=AuthenticationServiceTest
php vendor/bin/pint --test
```

Le contrôleur de connexion renvoie désormais une réponse publique identique pour les échecs de connexion traités : statut HTTP `401` et message `Authentication failed.` pour les réponses JSON ; le formulaire web utilise le même message. Un compte inexistant ne se distingue plus par un `404`. Les raisons détaillées restent enregistrées dans `login_histories`. Les erreurs de validation des champs restent des réponses `422`.

Les tests HTTP couvrent les comptes inexistants, les mots de passe incorrects, les comptes inactifs, les e-mails non vérifiés et les comptes verrouillés, et vérifient l'uniformité de la réponse publique.

Commits : `ccb0a3d5fc24cf80b62d6c41a2562b8699e6d19e`, `d98ea4f41965c9e726fb73807c0bc1f5c3e7a1e3`, `97836aebf459b7fe182a3f0822407bdef5601aa3`, `ed274a592c8d364f6d91769c815160668e825341`.

**État :** AUTH-01 validé par tests ciblés et Pint. L'audit se poursuit sur AUTH-02, comptabilisation cohérente des tentatives échouées.


## 20.36 — Comptabilisation cohérente des échecs de connexion (AUTH-02)

L'audit du 9 novembre 2026 a révélé que le compteur de tentatives par adresse e-mail n'était incrémenté que pour un mot de passe incorrect sur un compte actif et vérifié. Les adresses inconnues, les comptes inactifs et les comptes dont l'e-mail n'est pas vérifié étaient journalisés sans consommer le compteur.

Correction sur `feature/Identity` :
- contrôle du verrouillage par e-mail avant les contrôles d'existence et d'état du compte ;
- incrément du compteur normalisé pour les adresses inconnues, les comptes inactifs et les comptes non vérifiés ;
- maintien de la règle selon laquelle une adresse déjà verrouillée n'incrémente pas davantage son compteur ;
- conservation des raisons internes détaillées dans `login_histories` et de la réponse publique générique validée par AUTH-01.

Tests ajoutés dans `AuthenticationServiceTest` :
- `test_failed_attempts_are_counted_for_unknown_inactive_and_unverified_emails` ;
- `test_locked_unknown_email_does_not_increment_failed_attempts`.

Commits :
- `9aaff962e0809e5582b3adef6a8baa78a4e182a2` — service ;
- `3627b143beea199c5cae380634c23c288369e5d9` — premiers tests ;
- `3d7f555f01130ffd7699fbc510585bf993871fa6` — simplification des captures d'exceptions dans les tests.

**État :** VALIDÉ le 9 novembre 2026 après confirmation utilisateur : `AuthenticationServiceTest`, `AuthenticationControllerTest` et `php vendor/bin/pint --test` verts.

**Correction après retour de test :** le contrôle du blocage IP a été déplacé avant le contrôle du blocage du compte. La décision existante est conservée : si les deux limites sont atteintes, `login_histories.reason` doit être `ip_locked`. Commit : `bfa963f7c0e47204fa4ede19230a609589bc826a`. Tests ciblés et Pint confirmés verts par l'utilisateur le 9 novembre 2026.


## 20.37 — Audit de la limitation des tentatives par compte et par IP (AUTH-03)

Audit et implémentation sur `feature/Identity`, le 9 novembre 2026. Les seuils ci-dessous ont été explicitement validés par l'utilisateur.

### Règles retenues et implémentées

| Niveau | Seuil | Fenêtre |
|---|---:|---:|
| Compte / e-mail normalisé | 5 échecs | 15 minutes |
| Adresse IP | 30 échecs | 15 minutes |
| Couple IP + e-mail normalisé | 5 échecs | 15 minutes |

### Modifications

- `AuthenticationSecurityService` centralise les trois compteurs via le cache Laravel et applique une durée de 900 secondes.
- Les clés de cache utilisent des empreintes HMAC-SHA-256 basées sur `app.key` : les adresses e-mail et IP brutes ne figurent pas dans les noms de clés.
- `AuthenticationService` vérifie les blocages dans cet ordre : IP, compte, couple IP + e-mail. La priorité historique `ip_locked` sur `account_locked` est conservée.
- Chaque échec d'authentification traité incrémente le compte, l'IP et le couple lorsqu'une IP est disponible : adresse inconnue, compte inactif, e-mail non vérifié et mot de passe incorrect.
- Une tentative déjà bloquée n'incrémente pas de nouveau le compteur correspondant.
- Après une connexion réussie, seuls le compteur du compte et celui du couple IP + e-mail sont effacés. Le compteur IP partagé reste intact.
- Le middleware de route `throttle:5,1` a été retiré de `authentication.login.store`. Ce middleware comptait aussi les connexions réussies et risquait de bloquer les réseaux partagés avant les contrôles métier. La limitation par domaine compte désormais uniquement les échecs traités.
- En production multi-serveurs, toutes les instances doivent partager le même backend de cache et la même valeur `APP_KEY`, condition nécessaire à la cohérence des compteurs.

### Tests ajoutés ou adaptés

Dans `AuthenticationServiceTest` :
- `test_all_processed_failure_types_increment_ip_and_ip_email_counters` ;
- `test_ip_email_counter_is_cleared_on_success_without_clearing_shared_ip_counter` ;
- `test_ip_lockout_threshold_is_thirty_failures` ;
- `test_ip_email_lockout_threshold_is_five_failures` ;
- `test_all_three_lockouts_expire_after_fifteen_minutes` ;
- adaptation des tests de blocage IP et de priorité IP sur le nouveau seuil de 30.

Dans `AuthenticationControllerTest` :
- `test_more_than_five_login_requests_from_one_ip_are_not_blocked_before_domain_failure_limits_apply` confirme que la route ne bloque plus arbitrairement au sixième appel depuis une IP partagée.

### Commits applicatifs et tests

- `c2343856f2bdc69192cee5d10b8d1d8a71eb3856` — trois compteurs, seuils et clés HMAC ;
- `d40d8f70afe01294844ac47849c0029aff8ace15` — intégration des trois contrôles dans le service ;
- `6cded32fe0e839bc5252621d2c2278ed6a1a2028` — comptabilisation de tous les types d'échec ;
- `385a821838f3380fdd1cd93808b18abd773325e8` — suppression du throttle de requêtes sur la route login ;
- `a4ff8c53df7c5a7c41a7f4cdc7535fa2b4345fec` — tests de seuils, compteurs et remise à zéro ;
- `dc60621c3455e3667c8c4762b3e6d766a1c394af` — test HTTP de réseau partagé ;
- `71542986bf582f8d4564feceae6149fc5a66907e` — correction syntaxique du test ;
- `a515185afb9a86b1f63850be5cc315327c821416` — test d'expiration des trois verrouillages.
- `15e472431450c6ab08e65c2573354249746c1e03` — test du rejet d'un couple IP + e-mail déjà verrouillé sans incrément supplémentaire.

Le standard `docs/domains/identity/ID-I-002-AUTHENTICATION_STANDARD.md` est passé en version 1.1 pour formaliser les trois niveaux.

### Corrections après la première exécution locale

Les échecs signalés par l'utilisateur ont été analysés et corrigés dans les tests, sans changement des règles de sécurité :

- Les tests historiques de `AuthenticationSecurityServiceTest` utilisaient encore le seuil IP de 5. Ils vérifient maintenant 30 tentatives par IP et les compteurs restants correspondants (30, 29, 27, etc.).
- Le test de remise à zéro IP a été renommé `test_ip_counter_can_be_cleared_explicitly` afin de ne pas suggérer qu'une connexion réussie efface le compteur IP partagé.
- `AuthenticationWorkflowTransactionTest` vérifie désormais la réponse publique générique exacte `Authentication failed.` après une erreur interne du workflow ; le détail de l'exception n'est pas exposé au client.

Commits correctifs :
- `2087b31c50901411cdaf20b25331a5cdcd644bf9` — alignement des tests IP historiques sur le seuil 30 ;
- `cfe87ae5376cd9d5b35b76a5802353ca3466457b` — vérification du message public générique dans le test transactionnel ;
- `1b4e2a498042a25122cf858c530054bf4a8afae2` — clarification du nom du test de remise à zéro explicite.

**État : VALIDÉ LE 9 NOVEMBRE 2026.** L'utilisateur confirme VERT après correction pour les suites `AuthenticationSecurityServiceTest`, `AuthenticationWorkflowTransactionTest`, `AuthenticationServiceTest`, `AuthenticationControllerTest` et `php vendor/bin/pint --test`. Les seuils approuvés restent inchangés.


## 20.38 — Déverrouillage administratif des trois compteurs (AUTH-06)

**Décision validée le 9 novembre 2026 :** seul `super_admin_root` peut lever manuellement les trois blocages d'authentification.

### Règle et portée

- Une opération doit fournir l'e-mail normalisé du compte, l'adresse IP concernée et un motif administratif obligatoire.
- L'opération efface explicitement le compteur du compte, le compteur partagé de l'IP et le compteur du couple IP + e-mail.
- Le compteur IP partagé est donc remis à zéro pour tous les comptes utilisant cette IP ; cette portée est affichée dans le message de confirmation et conservée dans l'audit.
- L'opération peut viser un e-mail qui ne correspond plus à un utilisateur existant : le compteur de compte et les compteurs IP restent effaçables. L'audit conserve alors l'identité de l'acteur et les empreintes des cibles, sans stocker l'e-mail ni l'IP fournis.
- Les tentatives d'accès sont protégées par le groupe de routes root-only et un contrôle explicite du rôle dans le contrôleur.
- L'événement append-only `identity.authentication.lockouts.unlocked` contient l'acteur, le sujet utilisateur lorsqu'il existe, le motif, les trois portées effacées et les empreintes HMAC des cibles.

### Implémentation — tests ciblés validés localement

- `AuthenticationSecurityService::unlockAllScopes()` centralise l'effacement des trois compteurs.
- `AuthenticationLockoutController::index()` et `unlock()` fournissent la page de gestion et l'action de déverrouillage ; les deux méthodes vérifient explicitement le rôle root.
- Routes : `GET root/back-office/security/authentication-lockouts` (`root.backoffice.security.authentication-lockouts.index`) et `POST root/back-office/security/authentication-lockouts/unlock` (`root.backoffice.security.authentication-lockouts.unlock`).
- Vue `resources/views/identity/security/lockouts/index.blade.php` avec avertissement explicite sur la portée partagée de l'IP, e-mail, IP et motif obligatoire ; lien ajouté à la navigation Root.
- Test HTTP `AuthenticationLockoutControllerTest` couvre l'ouverture root-only de la page, l'interdiction aux autres rôles, la remise à zéro des trois compteurs, la préservation du compteur compte/couple d'un autre e-mail, la confidentialité des empreintes d'audit et la validation des champs.

Commits principaux : `a77a802835b39bfa3a22684119a1147610f71838` (service), `481fdd6e9b9d95ab45b7cae3b97919a1f5ddb959` / `05d1adcd74512e2d6809c24f325a005da70d6312` / `d36bacd01eb2a45a3f8e5c1ed2af39d55aa78dee` (contrôleur), `0be2e6ca9be03a0407b26f3968e70869f704cb21` / `f6f3e448dbb2fcbd8878265c2d32a273a26a196c` / `78b73f7292bcbfa34177a63878a26d9c2edf8b89` (routes), `b33eba9bca1610e0284a7f8ba5e527264f8b51bc` (vue), `df96ca4e211101a97db9207b8c629d3105cba5b6` (navigation), `0c2218a575ab20d243eb9f241b6ff92176ff7991` / `b5793dca418a9340ad4cb64772b2e5a97ed66ae9` / `dc1a88125b802dc607b561a98fc5733f959bc8ca` / `093dbdaad9731fb402e72265f7e84d86825c73f8` (tests).

**État : TESTS CIBLÉS VERTS — 9 NOVEMBRE 2026.** L'utilisateur a confirmé le résultat vert après l'exécution des tests AUTH-06. La validation Pint de ce lot n'a pas été confirmée séparément.


## 20.39 — Contrat des réponses HTTP Web/API (AUTH-07)

### Validation AUTH-06

Le 9 novembre 2026, l'utilisateur a confirmé **VERT** les tests ciblés du déverrouillage administratif AUTH-06. Le code et les tests sont donc validés localement. La commande Pint de ce lot n'a pas été confirmée séparément.

### Audit initial AUTH-07

L'audit des routes et contrôleurs sur `feature/Identity` a établi le périmètre actuel :

- Web : `GET/POST /authentication/login`, `POST /authentication/logout`.
- API : `GET /api/test-auth`, `GET /api/audit/events`, `POST /api/password/forgot`, `POST /api/password/reset`.
- Les ressources API protégées utilisent `auth:sanctum` ; les routes API sont rendues en JSON par le traitement global des exceptions.
- Le changement obligatoire du mot de passe bloque les ressources API par une réponse JSON `403`.
- Aucun endpoint stateless dédié de connexion/déconnexion API n'est ajouté dans AUTH-07 ; le cycle de vie des tokens demeure dans le lot API-01 à API-09.

### Incohérence corrigée

`bootstrap/app.php` forçait auparavant le rendu JSON pour toute exception sur `authentication/*`, y compris les soumissions HTML du formulaire de connexion. Cela contredisait les réponses HTML prévues par `AuthenticationController` (redirection et erreurs de formulaire).

Correction : les routes `api/*` restent toujours JSON ; les routes `authentication/*` ne sont rendues JSON que lorsque la requête annonce qu'elle attend du JSON (`expectsJson()`). Les navigateurs retrouvent donc les redirections et erreurs de session, tandis que les clients JSON conservent les réponses JSON et le statut `422` pour les erreurs de validation.

### Tests ajoutés

Dans `AuthenticationControllerTest` :
- validation HTML de connexion : redirection vers le formulaire et erreurs de session ;
- échec HTML : message générique `Authentication failed.` dans les erreurs du formulaire ;
- déconnexion JSON : `200`, message `Logout successful.`, révocation de la session courante.

Nouveau fichier `tests/Feature/Domains/Identity/Authentication/Http/ApiAuthenticationResponseTest.php` :
- API sans token : `401` JSON ;
- token Sanctum valide : `200` ;
- changement obligatoire non terminé : `403` JSON ;
- validation des demandes API de reset : `422` JSON ;
- demande de reset pour une adresse inconnue : réponse générique `200`, sans révéler l'existence du compte.

Commits :
- `ee47d7ae9d485d2dd91642a45b0fc21248b9e1d3` — négociation JSON/HTML dans le gestionnaire d'exceptions ;
- `db64ebbd816a0fa2959a32bf21df919bb15711f3` — tests de réponses du contrôleur Web ;
- `3f3402761802189e5102c991558aea11f6b77cb3` — premiers tests de réponses API ;
- `36c533746517eff4eddf64c78fadd3511e690e0a` — correction des namespaces du nouveau fichier de tests.

### Points encore ouverts avant clôture d'AUTH-07

1. Confirmer si `GET /api/test-auth` est un endpoint de diagnostic temporaire à retirer avant production ou une route de test intentionnellement conservée.
2. Examiner le fait que `AuthenticationController::login()` transforme toute `RuntimeException` remontée du workflow en `401`. Le message reste générique conformément à la décision de non-divulgation ; il faut toutefois distinguer une authentification refusée d'une panne technique inattendue afin de ne pas masquer un incident serveur. Aucun changement n'est fait ici, car un test transactionnel antérieur attend explicitement une réponse publique générique après un échec du workflow.

**État : AUTH-07 EN COURS — code et tests ajoutés, validation locale en attente.**


## 20.40 — Durcissement final des réponses de connexion AUTH-07

Après la confirmation VERT des premiers tests AUTH-07, les deux points ouverts de l'audit ont été traités sur `feature/Identity`.

### 1. Retrait de la route de diagnostic API

- La route `GET /api/test-auth` a été retirée de `routes/api.php` : elle ne doit pas être exposée dans l'API de production.
- Les tests de contrat Sanctum continuent de vérifier les statuts `401`, `200` et `403), mais enregistrent désormais leur route de diagnostic directement dans le contexte de test.
- Les vraies routes API conservées sont les demandes de reset et la consultation autorisée des événements d'audit.

### 2. Exceptions de refus d'authentification dédiées

- L'exception existante `AuthenticationFailedException` est désormais utilisée pour les refus métier attendus dans `AuthenticationService` : IP verrouillée, compte verrouillé, compte inactif, e-mail non vérifié et identifiants incorrects.
- `AuthenticationController::login()` capture uniquement `AuthenticationFailedException` pour produire le message public générique `Authentication failed.`. Les comptes inconnus utilisent désormais aussi cette exception métier dédiée ; les exceptions techniques ou Eloquent inattendues ne sont pas interceptées.
- Une `RuntimeException` inattendue (panne technique, erreur d'infrastructure ou autre incident) n'est plus convertie artificiellement en `401` ; elle remonte au gestionnaire d'exceptions et peut être signalée comme incident serveur.
- Les tests de service ont été alignés sur le type d'exception métier explicite. Un test workflow injecte une panne technique inattendue et vérifie qu'elle donne `500` (et non `401`), sans créer de session. Les tests de non-divulgation des réponses publiques restent en place.

### Fichiers modifiés

- `routes/api.php`
- `app/Domains/Identity/Authentication/Services/AuthenticationService.php`
- `app/Domains/Identity/Authentication/Http/Controllers/AuthenticationController.php`
- `tests/Feature/Domains/Identity/Authentication/Http/ApiAuthenticationResponseTest.php`
- `tests/Framework/Domains/Identity/Authentication/Services/AuthenticationServiceTest.php`
- `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTest.php`

Commits :
- `d5ecc18acb0bf77e4d05643d9c4ed3882e96bd82` — exception métier dédiée dans le service ;
- `18db2a0140d9c6c7846b8a89c518fce549072837` — capture ciblée dans le contrôleur ;
- `759803306490ea30f6cc111105a65856168b9d86` — retrait de la route diagnostic de production ;
- `18d06053c3316f77a2306781662045c6fc1f09ba` — route de test déplacée dans le test API ;
- `28c3f958d2af3a1af44126894ce6d5ceab27e5d8` — tests service alignés sur l'exception métier.

**État : CODE MODIFIÉ — tests ciblés et Pint de cette dernière série à exécuter. AUTH-07 ne sera clôturé qu'après confirmation VERT.**


## 20.41 — Validation du contrat HTTP Web/API (AUTH-07)

Le 9 novembre 2026, l'utilisateur a confirmé **VERT** les tests ciblés de la dernière série AUTH-07 ainsi que Pint. AUTH-07 est donc clôturé.

La validation porte sur :
- négociation correcte HTML/JSON du gestionnaire d'exceptions ;
- réponses publiques génériques et uniformes pour les refus d'authentification ;
- distinction entre refus métier (AuthenticationFailedException, réponse 401) et erreur technique inattendue (remontée au gestionnaire d'exceptions, réponse 500) ;
- retrait de la route de diagnostic /api/test-auth de l'API de production ;
- tests de contrat API exécutés avec une route de test enregistrée uniquement dans le contexte de test.

Les commits applicatifs et tests de la série AUTH-07 sont consignés en sections 20.39 et 20.40.

**État : AUTH-07 VALIDÉ — tests ciblés et Pint confirmés VERTS par l'utilisateur le 9 novembre 2026.**

## 20.42 — Début de l'audit des sessions (SESS-01)

Après clôture d'AUTH-07, l'audit Identity reprend sur la gestion de l'expiration des sessions par rôle. Le premier contrôle porte sur les délais d'inactivité serveur : 15 minutes pour super_admin_root, 30 minutes pour super_admin, 30 minutes pour cooperative_admin et 60 minutes pour user. Aucun changement applicatif n'est déclaré avant inspection des middlewares, de la configuration de session, des routes et des tests existants.

L'inspection de feature/Identity a confirmé :
- config/session.php fixe actuellement SESSION_LIFETIME à 120 minutes pour tous les rôles ;
- EnsureActiveAuthenticationSession vérifiait l'existence et la révocation de la session, puis actualisait last_activity_at, sans contrôler l'inactivité ;
- authentication_sessions dispose déjà de authenticated_at et last_activity_at ;
- SessionService centralise la révocation avec LoginHistory et Audit append-only ;
- les routes métier authentifiées utilisent déjà EnsureActiveAuthenticationSession.

### Implémentation initiale sur feature/Identity

- SessionService applique les délais décidés : super_admin_root 15 min, super_admin 30 min, cooperative_admin 30 min, user 60 min ; si un utilisateur cumule plusieurs rôles, le délai le plus strict prévaut.
- La limite est calculée à partir de last_activity_at, avec authenticated_at comme repli si last_activity_at est nul.
- EnsureActiveAuthenticationSession appelle l'expiration avant de toucher la session ; une session expirée est révoquée avec le motif inactivity_timeout, puis la session Laravel est invalidée et l'utilisateur est redirigé vers la connexion.
- L'expiration est effectuée sous verrou de ligne afin d'éviter qu'une activité concurrente et une révocation d'expiration se contredisent ; touch() utilise également un verrou.
- Les tests de politique, de révocation/audit sont ajoutés dans SessionInactivityPolicyTest ; le test HTTP EnsureActiveAuthenticationSessionTest couvre l'expiration, le refus d'une session révoquée pendant le rafraîchissement d'activité et la poursuite d'une session valide.
- Après vérification du formulaire auth.login, le message d'expiration utilise withErrors() afin d'être effectivement présenté dans l'interface. Si le rafraîchissement d'activité échoue car la session a été révoquée concurremment, le middleware invalide également la session Laravel et refuse la requête.

**Point de vigilance :** config/session.php conserve son délai de stockage Laravel global de 120 minutes. Ce délai sert au cycle de vie du stockage/cookie et n'est pas la politique d'inactivité métier ; le contrôle SESS-01 est appliqué côté serveur par le middleware. Le comportement des cookies persistants/non persistants reste séparé dans SESS-04.

**État : CODE ET TESTS AJOUTÉS — tests locaux, Pint et test HTTP du middleware à valider.**


## 20.43 — Validation de l'expiration des sessions par rôle (SESS-01)

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les commandes suivantes sur la branche locale synchronisée avec `feature/Identity` :

- `php artisan test --filter=SessionInactivityPolicyTest`
- `php artisan test --filter=EnsureActiveAuthenticationSessionTest`
- `php artisan test --filter=SessionServiceTest`
- `php vendor/bin/pint --test`

SESS-01 est donc clôturé.

### Politique validée

- `super_admin_root` : 15 minutes d'inactivité.
- `super_admin` : 30 minutes.
- `cooperative_admin` : 30 minutes.
- `user` : 60 minutes.
- Utilisateur cumulant plusieurs rôles : le délai le plus court prévaut.

L'expiration est appliquée côté serveur, indépendamment de la durée globale de stockage/cookie Laravel (`SESSION_LIFETIME=120`). La révocation porte uniquement sur la session concernée, avec le motif `inactivity_timeout`, et passe par la journalisation LoginHistory et Audit. Le middleware invalide ensuite la session Laravel expirée.

La gestion des cookies persistants/non persistants reste séparée dans SESS-04.

**État : SESS-01 VALIDÉ — tests ciblés et Pint confirmés VERTS par l'utilisateur le 9 novembre 2026.**

## 20.44 — Audit initial SESS-02 : avertissement et prolongation

SESS-02 vise à avertir l'utilisateur deux minutes avant le seuil d'inactivité applicable à ses rôles, puis à lui permettre de prolonger la session tant qu'elle n'a pas expiré.

Constats vérifiés sur `feature/Identity` :

- `SessionService::inactivityTimeoutMinutes()` centralise les délais par rôle et applique déjà le délai le plus court.
- `EnsureActiveAuthenticationSession` expire la session avant tout rafraîchissement d'activité ; une session expirée ne peut donc pas être ressuscitée par une requête tardive.
- `SessionService::touch()` actualise `last_activity_at` pour une session active ; toute requête métier authentifiée qui traverse le middleware prolonge donc déjà l'activité côté serveur.
- Les routes métier Web authentifiées sont protégées par `EnsureActiveAuthenticationSession`.
- Les routes de gestion des sessions personnelles existent déjà sous `back-office/security/sessions`, mais elles ne constituent pas un mécanisme d'avertissement global.
- `resources/js/app.js` est actuellement centré sur l'interface de connexion (traductions FR/AR/EN et visibilité du mot de passe) ; aucune logique d'avertissement d'inactivité n'y est présente.
- La configuration Laravel conserve `SESSION_LIFETIME=120`, ce qui ne doit pas être confondu avec les délais métier de 15/30/60 minutes.

### Contraintes de conception à respecter

1. Le délai d'avertissement doit être calculé à partir du dernier `last_activity_at` serveur et du délai effectif renvoyé par la politique de rôles ; ne pas dupliquer en JavaScript les rôles ni leurs délais.
2. L'avertissement apparaît à T−2 minutes. Il ne doit pas utiliser un polling périodique qui toucherait le middleware et repousserait artificiellement l'expiration.
3. L'action « Prolonger ma session » doit appeler une route authentifiée et protégée par le même contrôle d'expiration. Elle ne peut actualiser l'activité que si la session est encore active et avant son échéance.
4. Une requête d'extension après expiration doit échouer et suivre le parcours d'expiration existant ; elle ne doit jamais réactiver une session révoquée.
5. Les autres sessions du même utilisateur ne doivent pas être prolongées, révoquées ni modifiées.
6. L'interface doit être intégrée au layout réellement partagé par les espaces authentifiés, avec traductions FR/AR/EN et gestion accessible du focus/annonce.

### Implémentation sur feature/Identity

- Nouveau partial `resources/views/identity/security/session-warning.blade.php`, inclus dans `layouts.admin` et `layouts.root`.
- Le partial récupère la session d'authentification courante côté serveur et transmet au navigateur uniquement le délai applicable et l'horodatage de dernière activité ; aucun identifiant de session Laravel n'est exposé dans le HTML.
- Le compte à rebours déclenche le dialogue à T−120 secondes. Le dialogue utilise `role=alertdialog`, annonce le temps restant, gère le focus clavier et propose la déconnexion ou la prolongation.
- Les libellés sont prévus en français, anglais et arabe selon la langue du document.
- Deux routes POST distinctes sont ajoutées pour les espaces root et standard ; elles restent sous `auth`, le middleware `EnsureActiveAuthenticationSession` et les contraintes de rôle existantes.
- `AuthenticationSessionController::extend()` ne cible que la session courante du compte authentifié et vérifie la correspondance avec l'identifiant de session Laravel.
- `SessionService::extendIfActive()` verrouille la ligne, vérifie à nouveau l'échéance et actualise uniquement cette session. Une session arrivée à expiration est révoquée avec `inactivity_timeout` et ne peut pas être ressuscitée.
- Tests HTTP ajoutés pour la prolongation d'un utilisateur, le refus après expiration, la route dédiée root et le rendu des deux layouts avec leurs délais/URLs respectifs. Commits de la série : `f7ba6c6` (service), `02eda32` (contrôleur), `66c664e` (routes), `36176db` (partial), `6ba4cdb`/`8176c61` (layouts), `73dde6f`/`413ecb8`/`cd94c36` (tests), corrections du partial `486e595`/`7d2e3d8`/`e9b6631`.

### Fichiers modifiés

- `app/Domains/Identity/Authentication/Services/SessionService.php`
- `app/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionController.php`
- `routes/web.php`
- `resources/views/identity/security/session-warning.blade.php` (nouveau)
- `resources/views/layouts/admin.blade.php`
- `resources/views/layouts/root.blade.php`
- `tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionControllerTest.php`

**Point de comportement :** conformément à SESS-01, l'inactivité est mesurée par les requêtes authentifiées enregistrées côté serveur (`last_activity_at`). Une interaction purement locale dans le navigateur qui n'entraîne aucune requête ne repousse donc pas l'échéance.

**État : CODE ET TESTS AJOUTÉS — tests ciblés et Pint à confirmer localement.**


| 9 novembre 2026 | 20.45 | SESS-02 implémenté sur `feature/Identity` : dialogue T−2 min, prolongation atomique de la seule session courante, protections anti-résurrection, routes standard/root et tests HTTP. En attente de validation locale. |


## 20.46 — Correction des tests HTTP SESS-02 : liaison avec le cookie de session

À la première exécution locale, les tests SESS-02 ont révélé que les enregistrements `AuthenticationSession` étaient créés avec `session()->getId()` hors requête, sans garantir que le navigateur simulé envoyait ce même identifiant au middleware Laravel `StartSession`. Le contrôleur a correctement rejeté les requêtes dont le cookie de session ne correspondait pas à `AuthenticationSession.session_id`; le composant Blade ne trouvait donc pas non plus la session courante.

Correction appliquée uniquement au montage des tests :

- Les tests génèrent un identifiant de session Laravel explicite.
- Le helper `withCurrentAuthenticationSession()` envoie le cookie de session chiffré correspondant et l'identifiant de l'enregistrement métier dans les données de session.
- Les tests couvrent le succès utilisateur/root, l'affichage du dialogue dans les deux layouts, le refus d'une session d'un autre appareil et l'expiration réelle avec révocation `inactivity_timeout`.

Aucune vérification de sécurité du contrôleur n'a été supprimée ou affaiblie. L'implémentation doit maintenant être retestée localement.

**État SESS-02 : EN ATTENTE DE NOUVELLE VALIDATION LOCALE après correction du setup HTTP.**


## 20.47 — Correction du contexte de session des tests SESS-02

La seconde exécution locale a confirmé que les tests utilisaient encore un identifiant de session Laravel différent de celui du cookie simulé et de l'enregistrement métier. Les symptômes étaient cohérents : le contrôleur ne retrouvait pas la session courante (401), le partial Blade ne trouvait pas de session à afficher et le test d'expiration atteignait la réponse générique « session ne peut plus être prolongée » au lieu de la branche d'expiration.

Correction sur `feature/Identity` :

- Le helper HTTP `withCurrentAuthenticationSession()` aligne désormais explicitement l'identifiant du store Laravel avec `AuthenticationSession.session_id` via `setId()` avant de préparer la requête.
- Les données de session sont ensuite injectées, puis le cookie chiffré correspondant est ajouté à la requête.
- Aucun contrôle de sécurité du contrôleur, du middleware ou du service n'a été affaibli ; la correction porte uniquement sur le contexte de session simulé par les tests.

Commit : `6131155f95d1b210c35667beef339ee9b49a2601`.

**État SESS-02 : EN ATTENTE — relancer les tests ciblés et Pint après cette correction.**


## 20.48 — Validation finale de SESS-02

Le 9 novembre 2026, l'utilisateur a confirmé **VERTS** les tests ciblés SESS-02 après correction du helper HTTP du fichier AuthenticationSessionControllerTest.php.

### Cause racine des échecs de fixture

Le helper transmettait un identifiant de cookie déjà chiffré à withCookie(), alors que Laravel chiffre automatiquement les valeurs fournies à cette méthode. Le cookie était donc chiffré deux fois. Par ailleurs, Laravel n'inclut pas les cookies dans les requêtes JSON tant que withCredentials() n'est pas activé. Le middleware StartSession ne restaurait donc pas la session Laravel attendue, ce qui expliquait à la fois les réponses 401, l'absence du partial dans les layouts et l'impossibilité pour le test d'expiration d'atteindre la branche métier d'expiration.

### Correction et garanties conservées

- Le helper passe désormais l'identifiant brut à withCookie(config('session.cookie'), $sessionStore->getId()) ; Laravel effectue lui-même le chiffrement attendu.
- Le helper active withCredentials() afin que les requêtes JSON transmettent le cookie.
- Le contrôle strict de correspondance entre l'identifiant Laravel courant et AuthenticationSession.session_id (hash_equals) est conservé.
- Aucun contrôle d'autorisation, de révocation ou d'expiration n'a été supprimé ou assoupli.

Commit final du helper : b77f7bde74582c2079976ca0b2cbf2794d571c81.

**État : SESS-02 VALIDÉ — tests ciblés et Pint confirmés VERTS par l'utilisateur le 9 novembre 2026.**


## 20.49 — Audit SESS-03 : isolation de l'expiration par session

### Constat de l'audit du code

- EnsureActiveAuthenticationSession lit l'identifiant de l'AuthenticationSession présent dans la session Laravel courante, puis contrôle et actualise uniquement cet enregistrement.
- SessionService::expireIfInactive() filtre sur la clé de l'enregistrement et sur le user_id propriétaire ; il révoque cet enregistrement avec le motif inactivity_timeout.
- La révocation globale est une méthode séparée, SessionService::revokeForUser(), et n'est pas appelée par le middleware d'expiration normale.
- La session Laravel courante est ensuite invalidée. Aucune suppression ni révocation des autres sessions de l'utilisateur n'est déclenchée par ce parcours.
- Les tests préexistants vérifiaient la révocation de la session expirée, mais ne prouvaient pas explicitement qu'une deuxième session du même utilisateur restait utilisable.

### Test de non-régression ajouté

Dans tests/Feature/Domains/Identity/Authentication/Http/Middleware/EnsureActiveAuthenticationSessionTest.php, le nouveau test test_expiring_one_session_keeps_the_users_other_session_active() :

- crée deux sessions actives pour le même utilisateur avec le rôle user ;
- fait expirer la première et vérifie sa révocation avec inactivity_timeout ainsi que l'invalidation du contexte Laravel courant ;
- rejoue une requête protégée avec la deuxième session et vérifie qu'elle reçoit 200, reste non révoquée et voit son activité actualisée.

Le code métier n'a pas nécessité de modification : le comportement d'isolation était déjà correctement implémenté. Le travail SESS-03 porte ici sur la preuve de non-régression. Le montage de la deuxième session de test a été corrigé pour utiliser un identifiant Laravel réellement généré, partagé exactement avec l'enregistrement AuthenticationSession.

Commit final du test : ae09c0e1c0ef159305f875ca742375d554e5173c.

**État : SESS-03 VALIDÉ — EnsureActiveAuthenticationSessionTest, SessionServiceTest et php vendor/bin/pint --test confirmés VERTS par l'utilisateur le 10 novembre 2026.**



## 20.50 — Validation finale de SESS-03

Le 10 novembre 2026, l'utilisateur a confirmé VERTS les tests ciblés SESS-03 et Pint après la correction du test de non-régression.

- php artisan test --filter=EnsureActiveAuthenticationSessionTest — VERT.
- php artisan test --filter=SessionServiceTest — VERT.
- php vendor/bin/pint --test — VERT.

Le scénario validé prouve qu'après expiration et révocation d'une session, une autre session active du même utilisateur conserve son accès HTTP (200), n'est pas révoquée et voit son activité actualisée. La cause du dernier échec était le montage du contexte de test : la deuxième session utilise maintenant un identifiant généré par Laravel, identique à celui persisté dans AuthenticationSession.

Aucun changement du comportement métier de production n'a été requis.

**État : SESS-03 VALIDÉ. Prochaine tâche d'audit : SESS-04 — comportement des cookies persistants/non persistants selon le rôle.**

## 20.51 — Audit et implémentation initiale de SESS-04 : cookies selon le rôle

### Constat de l'audit

- config/session.php exposait uniquement SESSION_EXPIRE_ON_CLOSE, avec false par défaut : aucun comportement par rôle n'était appliqué.
- AuthenticationWorkflow régénérait correctement l'identifiant Laravel puis créait l'enregistrement AuthenticationSession, mais ne déterminait pas la persistance du cookie.
- La politique serveur SESS-01 reste indépendante de SESSION_LIFETIME=120 ; le cookie persistant ne doit jamais permettre de contourner l'expiration ou la révocation métier.

### Implémentation sur feature/Identity

- Nouveau middleware ApplyRoleBasedSessionCookiePolicy, enregistré à la fin du groupe web dans bootstrap/app.php.
- Le middleware laisse la requête et le contrôleur terminer leur traitement, puis définit session.expire_on_close avant que le middleware StartSession externe ajoute le cookie à la réponse.
- super_admin_root et super_admin reçoivent un cookie de session navigateur (expiration 0).
- cooperative_admin et user reçoivent un cookie persistant (date d'expiration future selon SESSION_LIFETIME).
- L'utilisateur authentifié avant la requête est conservé pour les réponses de déconnexion, car Auth::logout() vide le guard avant le retour de la réponse.
- La politique est recalculée à chaque réponse web pour éviter de conserver la valeur d'un rôle précédent dans un processus PHP persistant.
- Aucun délai SESS-01, aucune règle de sessions multiples et aucune révocation n'ont été modifiés.

### Couverture de test ajoutée

AuthenticationControllerTest vérifie désormais la date d'expiration du cookie après connexion pour chacun des quatre rôles : root et super_admin sans date persistante ; cooperative_admin et user avec une date future.

Fichiers modifiés :
- app/Domains/Identity/Authentication/Http/Middleware/ApplyRoleBasedSessionCookiePolicy.php (nouveau) ;
- bootstrap/app.php ;
- tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationControllerTest.php.

**État : SESS-04 VALIDÉ — le 10 novembre 2026, l'utilisateur a confirmé VERTS AuthenticationControllerTest, EnsureActiveAuthenticationSessionTest et php vendor/bin/pint --test.**

## 20.52 — Audit et implémentation initiale de SESS-05 : déconnexion globale personnelle

### Constat de l'audit

- AuthenticationController::logout() ne révoquait que l'AuthenticationSession liée au navigateur courant, puis invalidait la session Laravel locale.
- SessionService::revokeForUser() permettait déjà de révoquer toutes les sessions web d'un utilisateur, mais aucune action utilisateur ne l'appelait.
- User utilise Sanctum HasApiTokens ; le modèle PersonalAccessToken possède revoked_at et findToken() refuse déjà les jetons révoqués. Les jetons sont donc révocables sans suppression physique.
- La page Mes appareils connectés ne proposait que la révocation individuelle.

### Implémentation sur feature/Identity

- Nouvelle méthode SessionService::revokeAllAccessForUser() : verrouille la ligne utilisateur pour sérialiser l'opération avec la création de sessions, révoque chaque session active avec le motif global_logout, puis marque chaque jeton Sanctum actif comme révoqué.
- Chaque session continue de passer par revoke(), qui conserve LoginHistory et l'audit existants.
- Chaque jeton reçoit son propre événement d'audit `identity.authentication.token_revoked`, sans jamais enregistrer le secret du jeton.
- Un événement récapitulatif `identity.authentication.global_logout` journalise le nombre de sessions et de jetons révoqués.
- AuthenticationController::logoutEverywhere() révoque les accès de l'utilisateur authentifié, déconnecte le guard et invalide le cookie/session du navigateur courant.
- Routes POST dédiées dans les espaces de sécurité root et back-office standard ; bouton protégé CSRF et confirmation explicite sur la page des appareils connectés.
- La déconnexion standard actuelle reste inchangée : elle ne révoque que la session courante.

### Couverture de test ajoutée

Le test `test_user_can_log_out_everywhere_and_revoke_all_own_sessions_and_api_tokens()` crée deux sessions et deux jetons pour l'utilisateur, ainsi qu'une session et un jeton appartenant à un autre utilisateur. Il vérifie la révocation des quatre accès propres, l'invalidation des jetons par PersonalAccessToken::findToken(), la préservation des accès étrangers et les événements d'audit individuels des jetons.

Fichiers modifiés :
- app/Domains/Identity/Authentication/Services/SessionService.php ;
- app/Domains/Identity/Authentication/Http/Controllers/AuthenticationController.php ;
- routes/web.php ;
- resources/views/identity/security/sessions/index.blade.php ;
- tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionControllerTest.php.

**État : SESS-05 — implémentation et test ajoutés ; validation locale ciblée et Pint en attente.**


## 20.53 — Validation finale de SESS-05 : déconnexion globale personnelle

Le 10 novembre 2026, l'utilisateur a confirmé **VERTS** les tests ciblés de SESS-05 ainsi que Pint.

- `php artisan test --filter=AuthenticationSessionControllerTest` — VERT.
- `php artisan test --filter=AuthenticationControllerTest` — VERT.
- `php artisan test --filter=PersonalAccessTokenTest` — VERT.
- `php vendor/bin/pint --test` — VERT.

Le test `test_user_can_log_out_everywhere_and_revoke_all_own_sessions_and_api_tokens()` prouve que la déconnexion globale révoque les sessions web et les jetons Sanctum de l'utilisateur courant, invalide les jetons révoqués lors de leur recherche, préserve la session et le jeton d'un autre utilisateur et conserve les événements d'audit des révocations de jetons. La déconnexion standard reste limitée à la session courante.

**État : SESS-05 VALIDÉ. Prochaine tâche : audit SESS-06 — garantir qu'une nouvelle connexion ne révoque pas les sessions web actives antérieures du même utilisateur.**


## 20.54 — Audit SESS-06 : coexistence de plusieurs sessions actives

### Constat de l'audit du code sur `feature/Identity`

- `SessionService::create()` verrouille la ligne de l'utilisateur, revérifie son statut actif et son e-mail vérifié, puis insère une nouvelle ligne `AuthenticationSession` avec un nouvel identifiant Laravel.
- Cette méthode ne recherche pas les anciennes sessions pour les révoquer et n'appelle pas `revokeForUser()` ; la création d'une nouvelle connexion ne ferme donc pas les appareils déjà authentifiés.
- `AuthenticationWorkflow` régénère l'identifiant de session Laravel puis appelle `SessionService::create()` pour chaque authentification réussie. Il associe ensuite le nouvel enregistrement à la session courante et écrit l'historique de connexion.
- Le verrouillage de la ligne utilisateur dans `create()` sérialise les créations concurrentes pour le même compte ; le verrou utilisé par la déconnexion globale SESS-05 porte sur la même ligne.

### Couverture existante repérée

Dans `tests/Framework/Domains/Identity/Authentication/Services/SessionServiceTest.php` :
- `test_previous_session_is_retained_without_revocation()` vérifie que deux créations successives laissent les deux sessions actives et ne produisent pas d'historique de révocation de la première.
- `test_new_login_does_not_create_session_revocation_history()` confirme explicitement l'absence d'événement de révocation lors d'une nouvelle connexion.

Dans `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTest.php` :
- `test_new_login_keeps_previous_session_active()` réalise deux connexions HTTP réussies pour le même utilisateur et vérifie deux sessions actives.
- `test_phone_login_keeps_previous_computer_session_active()` vérifie qu'une connexion depuis un iPhone conserve la session Windows active, avec deux identifiants de session distincts.

### Conclusion d'audit

Le comportement métier SESS-06 est déjà implémenté et dispose de tests de service et d'intégration HTTP couvrant les connexions successives et multi-appareils. Aucun changement du code de production n'est requis à ce stade. Il reste à exécuter localement les deux suites ciblées et Pint avant de clôturer SESS-06.

**État : CODE CONFORME ET TESTS EXISTANTS — validation locale en attente.**


## 20.55 — Validation finale de SESS-06 : coexistence de plusieurs sessions actives

Le 10 novembre 2026, l'utilisateur a confirmé VERTS :
- `php artisan test --filter=SessionServiceTest` ;
- `php artisan test --filter=AuthenticationWorkflowTest` ;
- `php vendor/bin/pint --test`.

Les tests couvrent la conservation d'une session antérieure lors d'une nouvelle authentification, l'absence d'historique de révocation intempestive et la coexistence d'une session ordinateur avec une session téléphone.

**État : SESS-06 VALIDÉ. Prochaine tâche : SESS-07 — révocations individuelles, globales et déclenchées par les changements sensibles du compte.**


## 20.56 — SESS-07 : décision et implémentation du verrouillage d’urgence

### Décision validée par l'utilisateur — 10 novembre 2026

Lorsqu'un `super_admin_root` déclenche un verrouillage d'urgence sur un compte :
- toutes les sessions web actives du compte sont immédiatement révoquées ;
- tous les tokens API actifs sont immédiatement révoqués et conservés en base avec `revoked_at` ;
- toute nouvelle authentification est refusée tant que le verrouillage d'urgence est actif ;
- seul un `super_admin_root` peut lever ce verrouillage ;
- la levée ne restaure aucune ancienne session ni aucun ancien token : l'utilisateur doit se reconnecter et recréer ses accès API.

Le verrouillage d'urgence est distinct du statut métier `suspended` et des compteurs temporaires anti-brute-force. Il utilise deux colonnes dédiées `emergency_locked_at` et `emergency_lock_reason`, ajoutées par une nouvelle migration (les migrations déjà exécutées ne sont pas modifiées).

### Implémentation sur `feature/Identity`

- Migration `2026_11_10_000001_add_emergency_lock_fields_to_users_table.php`.
- `User::isAuthorized()` refuse un compte verrouillé ; `AuthenticationService` refuse également sa connexion même si son statut est `active` et son e-mail vérifié.
- `AuthenticationLockoutController` expose deux actions root-only : verrouillage d'urgence et levée du verrouillage. Le root ne peut pas verrouiller son propre compte.
- Le verrouillage est transactionnel, verrouille la ligne cible, révoque chaque session via `SessionService::revokeForUser()` et chaque token via `revokeApiTokensForUser()`, puis écrit un événement d'audit avec le motif et le contexte de requête.
- La levée efface uniquement le compteur de tentatives du compte (jamais le compteur IP partagé), journalise le motif et ne restaure aucun accès révoqué.
- La page de gestion des blocages expose les formulaires avec confirmation explicite.
- Le changement obligatoire de mot de passe utilise désormais la révocation auditée des tokens plutôt que leur suppression physique ; le test HTTP est ajusté pour exiger la conservation du token révoqué.

### Tests ajoutés ou ajustés

- `AuthenticationLockoutControllerTest::test_root_emergency_lock_revokes_all_sessions_and_api_tokens_and_blocks_login_until_root_releases_it()`.
- `AuthenticationLockoutControllerTest::test_non_root_user_cannot_apply_or_release_an_emergency_lock()`.
- `AuthenticationServiceTest::test_emergency_locked_account_cannot_authenticate_even_when_active_and_email_verified()`.
- `ForcedPasswordChangeControllerTest::test_forced_password_change_preserves_current_session_and_revokes_other_sessions_and_api_tokens()`.

**État : implémentation sur `feature/Identity` ; validation locale ciblée et Pint en attente.**


## 20.57 — Validation SESS-07 et cartographie fonctionnelle/audit du verrouillage d'urgence

Le 10 novembre 2026, l'utilisateur a confirmé VERTS les tests ciblés de SESS-07 et Pint. SESS-07 est clôturé.

### Règle fonctionnelle validée

Le super_admin_root peut verrouiller immédiatement un compte cible (jamais son propre compte) en fournissant un motif. Le système enregistre l'état persistant, révoque toutes les sessions Web actives et tous les tokens API actifs, puis refuse toute nouvelle authentification et autorisation jusqu'à la levée explicite par un super_admin_root. La levée ne restaure aucun accès révoqué ; elle efface uniquement le compteur d'échecs du compte et préserve le compteur IP partagé.

### Cartographie fichier par fichier — fonctions et relations Audit

| Fichier | Fonction / responsabilité | Relation Audit et comportement |
|---|---|---|
| database/migrations/2026_11_10_000001_add_emergency_lock_fields_to_users_table.php | Persiste emergency_locked_at et emergency_lock_reason | Pas d'événement Audit au niveau migration ; le changement runtime est audité par le contrôleur. |
| app/Domains/Identity/Users/Models/User.php | Cast emergency_locked_at en datetime ; forceFill réservé au workflow administratif | Le modèle ne journalise pas lui-même ; aucune mutation directe hors service/contrôleur autorisé. |
| app/Domains/Identity/Authorization/Concerns/HasAuthorization.php | isAuthorized() refuse tout compte verrouillé ; les vérifications de rôles/permissions s'appuient sur ce garde | Lecture/contrôle uniquement, pas d'événement Audit. |
| app/Domains/Identity/Authentication/Services/AuthenticationService.php | Refuse la connexion si emergency_locked_at est renseigné | Écrit l'échec spécialisé dans Login History (account_not_active) ; l'audit administratif du verrouillage est émis au moment de l'action root. |
| app/Domains/Identity/Authentication/Services/SessionService.php | revokeForUser(..., emergency_lock) révoque chaque session ; revoke() conserve LoginHistory et l'événement Audit par session. revokeApiTokensForUser() marque chaque token révoqué sans suppression physique | identity.authentication.session_revoked par session ; identity.authentication.token_revoked par token, reason=emergency_lock. |
| app/Domains/Identity/Authentication/Http/Controllers/AuthenticationLockoutController.php | emergencyLock() applique l'état, appelle les révocations et refuse l'auto-verrouillage du root ; releaseEmergencyLock() lève l'état et efface seulement le compteur du compte | identity.authentication.emergency_lock.applied et identity.authentication.emergency_lock.released, avec acteur root, sujet User, motif et contexte IP/User-Agent. |
| routes/web.php | Expose GET page et POST apply/release sous root.backoffice | Accès protégé par auth, EnsureActiveAuthenticationSession et role:super_admin_root ; pas d'audit propre à la déclaration de route. |
| resources/views/identity/security/lockouts/index.blade.php | Formulaires d'application et de levée avec motif obligatoire et confirmation | Interface uniquement ; les événements sont produits par le contrôleur/service, jamais par la vue. |
| tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationLockoutControllerTest.php | Vérifie root-only, révocations, refus de connexion pendant le lock, levée et non-réactivation des anciens accès | Vérifie les événements d'audit de synthèse et la conservation des révocations individuelles. |
| tests/Framework/Domains/Identity/Authentication/Services/AuthenticationSecurityServiceTest.php | Vérifie les compteurs temporaires de tentatives | Les compteurs temporaires restent séparés du verrouillage d'urgence persistant. |
| tests/Framework/Domains/Identity/Authorization/Concerns/HasAuthorizationTest.php | Vérifie le refus d'autorisation pour le User verrouillé | Teste le garde d'accès ; aucune écriture Audit attendue pour une vérification en lecture. |

### Événements Audit contractuels

- identity.authentication.emergency_lock.applied — acteur User (super_admin_root), sujet User cible, ancien état emergency_locked_at=null, nouvel état horodaté, motif et contexte de requête.
- identity.authentication.session_revoked — un événement par session, revocation_reason=emergency_lock, complément de Login History.
- identity.authentication.token_revoked — un événement par token, reason=emergency_lock, sans secret de token.
- identity.authentication.emergency_lock.released — acteur root, sujet User, ancien horodatage et nouvel état null, motif de levée.

### Fichiers de spécification actualisés

- docs/domains/identity/ID-I-001-ARCHITECTURE.md — règle d'architecture et flux root-only.
- docs/domains/identity/ID-I-002-AUTHENTICATION_STANDARD.md — refus d'authentification.
- docs/domains/identity/ID-I-003-SESSION_STANDARD.md — révocation des sessions et conservation des sessions multiples après levée.
- docs/domains/identity/ID-I-006-USER_STATUS_SPECIFICATION.md — séparation du verrouillage d'urgence et du statut métier.
- docs/domains/identity/ID-I-008-API_TOKEN_SPECIFICATION.md et ID-I-009-TOKEN_STANDARD.md — révocation persistante et irréversible des tokens.
- docs/framework/database/DB-008-AUDIT_STANDARD.md et docs/domains/audit/AUDIT_DOMAIN.md — événements, granularité et minimisation des secrets.

État : SESS-07 VALIDÉ — tests ciblés et Pint confirmés VERTS par l'utilisateur. Prochaine étape : poursuivre l'audit Identity avec SESS-08 selon le backlog, sans modifier les décisions gelées.


### Complément SESS-07 — précision sur les assertions Audit

La cartographie fichier par fichier a été complétée par les standards User Model, Authorization et Login History. La suite HTTP d'urgence confirme les événements de synthèse applied/released, l'état persistant, la révocation des sessions et du token, le refus d'accès pendant le verrouillage et la non-réactivation après levée. Les événements Audit unitaires de session et de token sont produits par les méthodes génériques SessionService::revoke() et SessionService::revokeApiTokensForUser() ; ils sont distingués des événements de synthèse du contrôleur. Les tests génériques des services de session et de tokens couvrent ces chemins de révocation.

La vue et la déclaration des routes ne créent pas d'événement Audit : elles délèguent aux fonctions métier protégées. La migration ne crée pas non plus d'événement runtime.

Fichiers de spécification supplémentaires actualisés : ID-I-007-ROLE_PERMISSION_STANDARD.md, users/ID-001.3-USER_MODEL_SPECIFICATION.md et ID-I-005-LOGIN_HISTORY_STANDARD.md.


## 20.58 — Audit SESS-08 : non-réactivation des accès après restauration

### Règle de sécurité

La restauration d'un compte archivé ou supprimé ne restaure jamais ses anciens accès. Le compte restauré revient à l'état `pending`, sans vérification d'e-mail et sans réactivation d'un ancien mot de passe temporaire. L'utilisateur doit suivre un nouveau parcours d'activation et se reconnecter ; les tokens API doivent être recréés.

La restauration constitue désormais elle-même une frontière de sécurité : elle révoque défensivement tout enregistrement encore actif, même si l'archivage/la suppression avait déjà été exécuté ou si des données historiques/anciennes restent marquées actives.

### Constat et correction sur `feature/Identity`

- `restoreArchivedUser()` déléguait à `changeUserStatus()` sans `revokeReason`. L'archivage initial révoquait bien les accès, mais la restauration ne revalidait pas cette propriété.
- `restoreDeletedUser()` restaurait le soft delete et remettait le statut à `pending`, mais ne révoquait pas explicitement les éventuels accès encore actifs au moment de la restauration.
- Les deux chemins appellent maintenant `revokePendingInvitations()` et `revokeAccessCredentials()` avec le motif `user_restored`.
- Les sessions sont révoquées individuellement via `SessionService::revokeForUser()`, avec Login History et Audit par session.
- Les tokens API actifs sont conservés et reçoivent `revoked_at`, avec un événement Audit individuel ; aucun secret de token n'est journalisé.
- Les invitations encore actives sont révoquées ; aucune invitation ancienne n'est réactivée ou renvoyée automatiquement.
- Toutes ces opérations restent dans la transaction de restauration : un échec d'audit/révocation annule la transition.

### Cartographie fichier par fichier — fonctions et relations Audit

| Fichier | Fonction / responsabilité | Relation Audit |
|---|---|---|
| `app/Domains/Identity/UserManagement/Services/UserManagementService.php` | `restoreArchivedUser()` transmet `user_restored` à `changeUserStatus()`. `restoreDeletedUser()` restaure uniquement l'enregistrement User puis révoque les accès résiduels. | `identity.user.status_changed` pour la restauration d'un compte archivé ; `identity.user.restored` pour un compte soft-deleted ; révocations détaillées ci-dessous. |
| `app/Domains/Identity/UserManagement/Services/UserManagementService.php::revokeAccessCredentials()` | Révoque toutes les sessions actives et tous les tokens API actifs du User restauré. | SessionService produit `identity.authentication.session_revoked` par session et Login History ; chaque token produit `identity.authentication.api_token_revoked` avec `reason=user_restored`, sans secret. |
| `app/Domains/Identity/UserManagement/Services/UserManagementService.php::revokePendingInvitations()` | Révoque les invitations encore actives de l'utilisateur restauré. | Pas d'événement Audit individuel dédié actuellement ; la transition de restauration est auditée sur le User. |
| `app/Domains/Identity/Authentication/Services/SessionService.php::revokeForUser()/revoke()` | Révocation idempotente de chaque session Web encore active. | Un événement Audit et une entrée Login History par session ; motif `user_restored`. |
| `app/Domains/Identity/Authentication/Models/AuthenticationSession.php` | Conserve les enregistrements historiques et leur `revoked_at` / `revocation_reason`. | Pas d'audit au niveau du modèle ; l'écriture est effectuée par SessionService. |
| `app/Domains/Identity/Authentication/Models/PersonalAccessToken.php` | Conserve le token révoqué ; les mécanismes d'authentification refusent un token avec `revoked_at`. | Pas d'audit au niveau du modèle ; l'événement est écrit par UserManagementService. |
| `app/Domains/Identity/UserManagement/Http/Controllers/UserManagementController.php` | Expose les actions root-only de restauration et délègue au service métier. | Ne produit pas d'audit direct ; l'audit transactionnel appartient au service. |
| `app/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementController.php` | Expose les routes de restauration dans l'espace Root dédié. | Ne produit pas d'audit direct ; délégation au service. |
| `routes/web.php` | Protège les routes restore/archive/delete par authentification, session active, rôle root et permissions correspondantes. | Déclaration uniquement, aucun événement runtime. |
| `tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementControllerTest.php` | Vérifie la restauration d'un compte archivé et d'un compte soft-deleted, y compris lorsque des sessions, tokens et invitations sont artificiellement remis à l'état actif juste avant la restauration. | Vérifie que les sessions reprennent le motif `user_restored`, que les tokens/invitations restent révoqués et qu'aucune ancienne invitation n'est réactivée. |

### État de validation

- Code mis à jour sur `feature/Identity`.
- Tests HTTP renforcés pour couvrir la restauration comme barrière de sécurité indépendante de l'action d'archivage/suppression.
- Tests locaux ciblés et `php vendor/bin/pint --test` à exécuter par l'utilisateur ; SESS-08 reste **À TESTER** jusqu'à confirmation VERT.


## 20.59 — Audit SESS-09 : détection effective des nouveaux appareils

### Constat

Le domaine disposait déjà de `UnusualActivityDetectionService::isNewDevice()` et de la table `known_devices`, mais `AuthenticationWorkflow::execute()` mémorisait l'appareil sans tester le résultat de détection. En outre, `AppServiceProvider` liait `AuthenticationWorkflowHook` à `NullAuthenticationWorkflowHook`. Aucune alerte de sécurité ni trace Audit dédiée n'était donc créée pour un nouvel appareil.

### Implémentation sur `feature/Identity`

- Le workflow calcule `isNewDevice` avant l'appel à `rememberDevice()`, dans la transaction qui crée la session.
- Le résultat est transmis au hook `afterDeviceRemembered()`.
- `AppServiceProvider` utilise maintenant `RecordNewDeviceAuthenticationWorkflowHook`, et non le hook nul.
- Si l'appareil est nouveau pour cet utilisateur, le hook enregistre un `SecurityEventType::UnusualActivityDetected` avec le motif `new_device_detected`, puis un événement Audit `identity.authentication.new_device_detected`.
- Les métadonnées associent l'événement à la session concernée et contiennent le type de détection ; aucun secret d'authentification n'est enregistré.
- Un appareil déjà connu n'émet pas de nouvel événement.
- L'opération reste dans la transaction du workflow : un échec du hook annule la création de session, l'ajout de l'appareil et l'historique de connexion.
- La règle `ONE USER → MULTIPLE ACTIVE WEB SESSIONS` reste inchangée : une nouvelle connexion ne révoque aucune session existante.

### Cartographie fichier par fichier — fonctions et relations Audit

| Fichier | Fonction / responsabilité | Relation sécurité / Audit |
|---|---|---|
| `app/Domains/Identity/Authentication/Workflows/AuthenticationWorkflow.php` | Appelle `isNewDevice()` avant `rememberDevice()`, puis transmet le booléen au hook dans la transaction de connexion. | Point d'orchestration ; aucune écriture Audit directe. |
| `app/Domains/Identity/Authentication/Services/UnusualActivityDetectionService.php` | Compare l'appareil normalisé à `known_devices` par utilisateur ; mémorise ensuite le nouvel appareil. | Détection isolée par User ; pas d'écriture Audit dans ce service. |
| `app/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowHook.php` | Contrat du hook, reçoit `isNewDevice`. | Contrat uniquement. |
| `app/Domains/Identity/Authentication/Workflows/RecordNewDeviceAuthenticationWorkflowHook.php` | Ignore les appareils connus ; pour un nouvel appareil, écrit l'événement de sécurité et l'événement Audit. | `unusual_activity_detected` / `new_device_detected` dans SecurityEvent ; `identity.authentication.new_device_detected` dans Audit, sujet AuthenticationSession. |
| `app/Domains/Identity/Authentication/Workflows/NullAuthenticationWorkflowHook.php` | Implémentation neutre conservée pour compatibilité/tests, mais n'est plus le binding applicatif. | Aucun événement. |
| `app/Providers/AppServiceProvider.php` | Lie `AuthenticationWorkflowHook` à `RecordNewDeviceAuthenticationWorkflowHook`. | Active le chemin runtime effectif. |
| `app/Domains/Identity/Authentication/Services/SecurityEventService.php` | Persiste l'événement spécialisé avec IP, User-Agent, navigateur, appareil et session en metadata. | Table `security_events`. |
| `app/Domains/Audit/Services/AuditService.php` / `app/Domains/Audit/Models/AuditEvent.php` | Persiste l'événement append-only via `AuditEntryDTO`. | Événement `identity.authentication.new_device_detected`. |
| `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTest.php` | Vérifie l'événement SecurityEvent et Audit à la première connexion, puis l'absence de doublon lors d'une connexion depuis le même appareil. | Assertions sur `security_events` et `audit_events`. |
| `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTransactionTest.php` | Vérifie l'atomicité session/appareil et le rollback en cas d'échec du hook. | Aucun état partiel ni session authentifiée après échec. |

### État de validation

- Code et tests ajoutés sur `feature/Identity`.
- Tests ciblés et `php vendor/bin/pint --test` à exécuter localement.
- SESS-09 reste **À TESTER** jusqu'à confirmation VERT.


## 20.60 — Validation SESS-09 et audit initial SESS-10

### Validation SESS-09 — 10 novembre 2026

L'utilisateur a confirmé VERTS les commandes suivantes :

- `php artisan test --filter=AuthenticationWorkflowTest`
- `php artisan test --filter=AuthenticationWorkflowTransactionTest`
- `php artisan test --filter=UnusualActivityDetectionServiceTest`
- `php artisan test --filter=KnownDeviceTest`
- `php vendor/bin/pint --test`

SESS-09 est donc **VALIDÉ**. Le workflow de connexion détecte un appareil avant sa mémorisation ; un premier appareil déclenche un SecurityEvent et un événement Audit, tandis qu'un appareil déjà connu ne crée pas de doublon.

### SESS-10 — audit du périmètre e-mail nouvel appareil

Décision de référence déjà présente dans la section « Nouvel appareil » : l'authentification reste autorisée si les identifiants et le compte sont valides ; une alerte e-mail informe l'utilisateur de la date/heure, de l'appareil, du navigateur et de la localisation approximative si disponible. Les autres sessions restent actives.

Constats du code réel sur `feature/Identity` :

- `AuthenticationWorkflow::execute()` appelle le hook dans la transaction qui crée la session et persiste la détection du nouvel appareil.
- `RecordNewDeviceAuthenticationWorkflowHook` écrit actuellement le SecurityEvent et l'événement Audit, mais n'envoie aucune notification.
- `AppServiceProvider` lie effectivement le hook de détection au workflow d'authentification.
- Le domaine Identity possède déjà des notifications Laravel envoyées par `$user->notify(...)`, notamment `PasswordResetLinkNotification` et `UserInvitationNotification`.
- Le modèle `User` expose les attributs e-mail, locale et timezone ; le contexte de connexion expose IP, User-Agent, navigateur et appareil via `AuthenticationSession`.
- Le transport e-mail est configurable par `config/mail.php` ; le mailer par défaut est `log` en configuration de développement si aucun transport n'est défini.

### Points à traiter avant implémentation

1. Ajouter une notification dédiée au nouvel appareil, avec date/heure formatée selon le fuseau et la langue de l'utilisateur.
2. Ajouter une localisation approximative uniquement si un fournisseur GeoIP fiable est déjà disponible ou est explicitement configuré ; ne jamais présenter l'IP comme une localisation exacte et ne pas inventer ville/pays en l'absence de résultat.
3. Définir le comportement d'échec d'envoi : une panne e-mail ne doit pas annuler ni faire échouer une authentification valide. L'envoi doit être isolé du commit de connexion (événement après commit ou traitement résilient).
4. Préserver la trace SecurityEvent/Audit même si l'envoi e-mail échoue ; journaliser l'état d'envoi sans stocker de secret.
5. Tester nouvel appareil (mail envoyé une seule fois), appareil connu (aucun mail), données de notification, localisation absente/présente, échec du transport et conservation des autres sessions.

### Cartographie initiale des fichiers

| Fichier | Responsabilité actuelle / modification proposée | Relation Audit / sécurité |
|---|---|---|
| `app/Domains/Identity/Authentication/Workflows/AuthenticationWorkflow.php` | Détecte le nouvel appareil et orchestre la session ; devra déclencher l'alerte après validation transactionnelle, sans retarder ni annuler la connexion. | Garde l'événement dans le workflow transactionnel ; le déclenchement e-mail doit être découplé du succès d'authentification. |
| `app/Domains/Identity/Authentication/Workflows/RecordNewDeviceAuthenticationWorkflowHook.php` | Enregistre déjà SecurityEvent et Audit ; à conserver comme source de détection et à compléter par un déclenchement résilient après commit. | `unusual_activity_detected` et `identity.authentication.new_device_detected` restent les traces de sécurité/audit canoniques. |
| `app/Domains/Identity/Authentication/Services/SecurityEventService.php` | Persiste l'événement de sécurité avec IP, User-Agent, navigateur, appareil et métadonnées de session. | Ne doit pas contenir de contenu e-mail ni de secrets. |
| `app/Domains/Identity/Authentication/Models/AuthenticationSession.php` | Porte l'horodatage de connexion, IP, navigateur, appareil et User-Agent nécessaires au message. | Source de contexte de connexion ; aucun audit depuis le modèle. |
| `app/Domains/Identity/Users/Models/User.php` | Fournit e-mail, locale et timezone pour le destinataire et le formatage. | Aucune mutation de User ; pas d'événement Audit supplémentaire attendu. |
| `app/Domains/Identity/Password/Notifications/PasswordResetLinkNotification.php` et `app/Domains/Identity/UserManagement/Notifications/UserInvitationNotification.php` | Exemples existants de notifications Laravel synchrones par canal mail. | Références de convention ; la nouvelle notification doit rester dans un domaine Identity cohérent. |
| `app/Providers/AppServiceProvider.php` | Binding actuel du hook de détection ; pas nécessairement à modifier si le déclenchement est intégré au hook/workflow. | Aucun événement Audit dans le provider. |
| `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTest.php` | Tests de détection première apparition et absence de doublon. | À compléter pour prouver l'envoi unique et l'absence d'envoi pour appareil connu. |
| `tests/Feature/Domains/Identity/Authentication/...` | À créer/compléter pour le rendu de notification et les pannes d'envoi. | Vérifier que le mail n'expose pas de données excessives et qu'une panne n'annule pas la session. |

### État SESS-10

**À AUDITER / conception établie — aucune modification applicative SESS-10 n'est encore effectuée.** L'implémentation doit d'abord vérifier si un fournisseur GeoIP est présent dans les dépendances/configurations et choisir un déclenchement e-mail résilient après commit. La détection SESS-09 et les règles multi-sessions restent gelées.


## 20.61 — SESS-10 : implémentation de l'alerte e-mail nouvel appareil

### Comportement implémenté sur `feature/Identity`

- Une alerte est envoyée uniquement lorsque `isNewDevice` est vrai pour l'utilisateur.
- L'écriture SecurityEvent et Audit reste dans la transaction d'authentification ; l'envoi e-mail intervient après le retour réussi de cette transaction.
- Une panne du dispatcher ou du transport e-mail est interceptée et journalisée en warning avec uniquement l'identifiant utilisateur, l'identifiant de session et la classe d'exception. Elle ne transforme pas une connexion valide en échec.
- Le message est disponible en français, anglais et arabe.
- La date/heure utilise le fuseau IANA de l'utilisateur ; un fuseau absent/invalide retombe sur `app.timezone`.
- Le message contient navigateur et appareil. Aucun IP brut n'est exposé dans le mail.
- Aucun fournisseur GeoIP n'existe dans les dépendances/configurations auditées. La notification indique donc explicitement que la localisation approximative est indisponible ; aucune ville ou aucun pays n'est deviné.
- Une connexion depuis un appareil déjà connu ne renvoie pas d'e-mail.
- Les autres sessions web restent actives : la règle `ONE USER → MULTIPLE ACTIVE WEB SESSIONS` n'est pas modifiée.

### Cartographie fichier par fichier — fonctions et relations Audit

| Fichier | Fonction / responsabilité | Relation sécurité / Audit |
|---|---|---|
| `app/Domains/Identity/Users/Models/User.php` | Ajoute le trait Laravel `Notifiable` nécessaire à l'envoi via `$user->notify()`. | Aucun changement de données ni événement Audit ; active le canal de notification standard. |
| `app/Domains/Identity/Authentication/Workflows/AuthenticationWorkflow.php` | Récupère le couple session/détection depuis la transaction, puis appelle `afterAuthenticationCommitted()` uniquement après commit. | Les écritures SecurityEvent/Audit restent atomiques ; la notification est hors transaction. |
| `app/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowHook.php` | Ajoute le contrat post-commit `afterAuthenticationCommitted()`. | Contrat uniquement, aucune écriture. |
| `app/Domains/Identity/Authentication/Workflows/RecordNewDeviceAuthenticationWorkflowHook.php` | Conserve `afterDeviceRemembered()` pour SecurityEvent/Audit ; ajoute l'envoi e-mail post-commit et intercepte les exceptions du transport. | `unusual_activity_detected` et `identity.authentication.new_device_detected` sont écrits avant l'envoi ; l'échec mail ne supprime pas ces événements. |
| `app/Domains/Identity/Authentication/Workflows/NullAuthenticationWorkflowHook.php` | Implémente le nouveau contrat post-commit sans action. | Aucun événement. |
| `app/Domains/Identity/Authentication/Notifications/NewDeviceLoginNotification.php` | Construit le MailMessage FR/EN/AR, date locale, navigateur, appareil et disponibilité de localisation. | Notification uniquement ; ne crée pas de trace Audit additionnelle et ne révèle pas l'IP. |
| `app/Providers/AppServiceProvider.php` | Conserve le binding vers `RecordNewDeviceAuthenticationWorkflowHook`. | Active le hook applicatif réel. |
| `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTest.php` | Vérifie l'envoi unique pour un nouvel appareil et l'absence de doublon sur le même appareil ; couvre aussi l'échec du dispatcher. | Vérifie que session, SecurityEvent et Audit persistent même si le mail échoue. |
| `tests/Framework/Domains/Identity/Authentication/Workflows/AuthenticationWorkflowTransactionTest.php` | Adapte les doubles de test au contrat étendu. | Préserve la couverture d'atomicité/rollback avant commit. |

### État

**SESS-10 — IMPLÉMENTÉ, À TESTER.** Exécuter les tests ciblés et Pint avant validation. Aucun fournisseur GeoIP n'a été ajouté ; l'intégration d'une localisation réelle reste conditionnée à un choix/configuration distincts.



## 20.62 — Validation SESS-10 et démarrage de l'audit SESS-11

### Validation SESS-10 — 10 novembre 2026

L'utilisateur a confirmé VERTS :
- `php artisan test --filter=AuthenticationWorkflowTransactionTest`
- `php artisan test --filter=AuthenticationWorkflowTest`
- `php vendor/bin/pint --test`

Le conflit de visibilité entre la méthode privée `locale()` et `Illuminate\\Notifications\\Notification::locale()` a été corrigé en renommant la méthode privée `resolveLocale()` dans `NewDeviceLoginNotification.php`. SESS-10 est **VALIDÉ**.

### SESS-11 — périmètre à auditer

Objectif du backlog : permettre à chaque utilisateur de consulter ses propres sessions Web et de révoquer individuellement une session, sans pouvoir consulter ni révoquer celles d'un autre utilisateur. Toute capacité administrative éventuelle doit respecter les rôles et permissions déjà validés.

L'audit doit vérifier le code réel avant toute modification :
- liste des sessions actives et historique utile ;
- affichage des métadonnées sans exposer les secrets de session ;
- révocation d'une session autre que la session courante ;
- traitement spécifique de la révocation de la session courante ;
- isolation stricte par `user_id` et contrôle d'autorisation côté serveur ;
- protection des sessions concurrentes : révoquer une session ne doit pas affecter les autres sessions actives du même utilisateur ;
- événements Login History et Audit, avec un motif explicite ;
- routes, contrôleurs, services, policies, vues et tests HTTP existants.

La règle gelée `ONE USER → MULTIPLE ACTIVE WEB SESSIONS` reste impérative. Aucune nouvelle connexion ne révoque les anciennes sessions.

État : **AUDIT À EFFECTUER — aucune modification SESS-11 autorisée avant examen des fichiers réels et présentation des constats/propositions.**


## 20.63 — Validation SESS-11 et audit SESS-12

### Validation SESS-11 — 10 novembre 2026

L'utilisateur confirme VERTS :
- `php artisan test --filter=AuthenticationSessionControllerTest`
- `php artisan test --filter=SessionServiceTest`
- `php vendor/bin/pint --test`

SESS-11 est **VALIDÉ**. Renforcements effectués sur `feature/Identity` :
- Révocation de la session du navigateur courant suivie d'une déconnexion immédiate et invalidation du cookie/session Laravel.
- Application du délai d'inactivité par rôle pour filtrer les sessions affichées, dans l'espace personnel et la fiche utilisateur root ; le listing ne révoque ni ne modifie les sessions expirées.
- Maintien de l'isolation des autres sessions Web du même utilisateur.
- Assertions explicites de la traçabilité Login History et Audit, incluant acteur, utilisateur cible, session et motif dans les tests HTTP.

Fichiers applicatifs concernés :
- `app/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionController.php`
- `app/Domains/Identity/Authentication/Services/SessionService.php`
- `app/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementController.php`
- `resources/views/identity/security/sessions/index.blade.php`
- `resources/views/super-admin-root/users/show.blade.php`

Tests renforcés :
- `tests/Feature/Domains/Identity/Authentication/Http/Controllers/AuthenticationSessionControllerTest.php`
- `tests/Framework/Domains/Identity/Authentication/Services/SessionServiceTest.php`

### SESS-12 — démarrage de l'audit

Objectif : détecter une connexion depuis un pays inhabituel et décider, selon les règles de sécurité déjà gelées, si un challenge OTP e-mail complémentaire est requis. L'audit doit vérifier l'existant (données de localisation, fournisseur GeoIP éventuel, registre d'appareils/pays, workflow d'authentification, notifications, OTP, rate limits, tests et journalisation) avant toute proposition de modification.

Aucune localisation ne doit être devinée à partir d'une IP. Une donnée pays absente ou un fournisseur indisponible ne doit pas créer un faux pays ni bloquer arbitrairement une connexion. La règle SESS-09/10 relative au nouvel appareil reste distincte et doit être préservée.

État : **AUDIT EN COURS — aucune modification applicative SESS-12 avant examen du dépôt réel et présentation des constats/propositions.**


## 20.64 — Résultats de l'audit SESS-12 (sans modification applicative)

### Constat sur le dépôt réel de `feature/Identity`

Fichiers et ressources examinés : `AuthenticationContext`, `AuthenticationController`, `AuthenticationService`, `AuthenticationWorkflow`, `AuthenticationWorkflowHook`, `RecordNewDeviceAuthenticationWorkflowHook`, `UnusualActivityDetectionService`, `SecurityEventService`, `KnownDevice`, `SecurityEvent`, migrations `known_devices`, `security_events` et `authentication_sessions`, `NewDeviceLoginNotification`, `config/services.php`, `composer.json`, routes Web, tests d'authentification/workflow et standards ID-I-002 / ID-I-004.

Constats confirmés :
- La détection actuelle porte uniquement sur le couple utilisateur/appareil normalisé. Aucun pays connu par utilisateur n'est enregistré.
- `AuthenticationContext` transporte l'IP, le User-Agent, le navigateur et l'appareil, mais aucun pays ou résultat GeoIP.
- Les tables `known_devices`, `authentication_sessions` et `security_events` ne possèdent pas de champ pays/code ISO. Les événements peuvent toutefois porter des métadonnées JSON.
- `composer.json` ne déclare aucun fournisseur/bibliothèque GeoIP ; `config/services.php` ne configure aucun fournisseur de géolocalisation.
- Aucune table, entité, notification, route ou service OTP/challenge n'a été trouvé dans le périmètre Identity audité.
- Le workflow actuel authentifie par mot de passe, fait `Auth::login()`, crée la session Web et mémorise l'appareil dans la transaction ; la notification nouvel appareil part après commit. Il n'existe pas de point de suspension pré-session pour un challenge pays.
- Le comportement SESS-09/10 « nouvel appareil » est déjà transactionnel et résilient ; il ne doit pas être réutilisé comme équivalent d'un pays inhabituel.
- Le code de sécurité actuel n'autorise pas à déduire un pays à partir du texte d'IP. Une localisation doit provenir d'un fournisseur explicite et fiable, tenant compte de la configuration des proxies de confiance.

### Risques et décisions de conception à préserver

1. Une IP privée, locale, invalide, absente ou non résolue doit produire un résultat « pays inconnu », jamais un pays supposé.
2. Une panne GeoIP ne doit pas bloquer arbitrairement les utilisateurs ni convertir un pays inconnu en pays inhabituel.
3. Le challenge doit intervenir après vérification des identifiants, mais avant `Auth::login()`, création de `AuthenticationSession`, enregistrement de l'appareil et réponse de connexion réussie.
4. Le pays ne doit être ajouté à la liste des pays de confiance qu'après authentification complète, notamment après OTP si un challenge est requis. Un mot de passe valide seul ne doit pas permettre à un attaquant de faire approuver son pays.
5. Le pays inhabituel et le nouvel appareil sont deux signaux distincts ; les événements et notifications SESS-09/10 restent conservés.
6. Le challenge ne doit jamais stocker le code OTP en clair, exposer le code dans les logs, ni créer une session authentifiée prématurément.

### Proposition de mise en œuvre à valider avant modification

- Ajouter un contrat de résolution IP → code pays ISO 3166-1 alpha-2 et un adaptateur fournisseur configurable, avec tests sur IP privée/invalide, absence de résultat, timeout et indisponibilité.
- Ajouter un registre indépendant des pays approuvés par utilisateur (nouveau modèle/table avec contrainte unique utilisateur + code pays). Ne pas fusionner ce registre avec `known_devices`, car appareil et pays sont des signaux indépendants.
- Transporter le résultat pays via un DTO d'authentification explicite ; ne pas faire dépendre les services métier de `Request`.
- Ajouter une étape de décision pays inhabituel avant l'ouverture de session. Si le pays est nouveau et résolu, demander un challenge OTP et interrompre le workflow normal jusqu'à vérification ; pays inconnu ou GeoIP indisponible suit une règle fail-open explicitement journalisée, sans faux positif.
- Enregistrer les événements SecurityEvent/Audit pour pays inhabituel, challenge demandé, vérification réussie/échouée et pays approuvé, sans code OTP ni donnée sensible inutile.
- Développer le moteur OTP selon SESS-13 (hash, cinq minutes, cinq tentatives, renvoi 60 secondes, invalidation atomique, rate limiting, notifications FR/EN/AR), puis raccorder le challenge au workflow pays. La validation du challenge doit être le seul chemin qui autorise la création de session pour un pays nouveau.
- Ajouter tests unitaires, transactionnels et HTTP prouvant l'absence de session avant OTP, le refus des codes invalides/expirés/réutilisés, l'approbation du pays uniquement après succès, le maintien des sessions concurrentes et l'absence de régression SESS-09/10.

**Aucune modification applicative SESS-12 n'a été effectuée.** Le dépôt ne contient actuellement ni source GeoIP ni socle OTP ; les ajouter sans décision sur le fournisseur et les règles fail-open serait prématuré.

État : **AUDIT SESS-12 EFFECTUÉ — conception proposée, implémentation en attente de validation des choix de fournisseur GeoIP et du comportement en cas d'indisponibilité.**

## 20.65 — Clôture fonctionnelle et validation globale API-01 / API-02

### API-01 — Gestion des tokens Sanctum

**Règles fonctionnelles retenues :**
- Tous les rôles (`super_admin_root`, `super_admin`, `cooperative_admin`, `user`) peuvent gérer uniquement leurs propres tokens : création, liste, consultation des métadonnées, révocation individuelle et révocation globale.
- Seul `super_admin_root` peut consulter et révoquer les tokens d'autres utilisateurs, sans restriction de coopérative.
- Root ne peut jamais créer un token pour autrui : le secret doit être remis directement au propriétaire.
- `super_admin` et `cooperative_admin` ne peuvent pas gérer les tokens d'autres utilisateurs, y compris ceux de leur périmètre.
- Les parcours personnels sont disponibles en API et en back-office ; les parcours d'administration root sont disponibles depuis la fiche utilisateur.
- Le secret en clair est retourné une seule fois à la création. Les listes, métadonnées, réponses de consultation et événements Audit n'exposent ni secret ni hash.
- La révocation d'un token API ne révoque jamais une session Web. Les sessions Web et tokens Sanctum restent deux mécanismes distincts.
- Les abilities Sanctum par défaut restent vides (`[]`) tant que la matrice API-06 n'est pas définie. Une ability `*` ne contourne jamais les Policies, Gates, contrôles de propriété ou middleware métier.
- Les opérations de création et révocation sont centralisées dans `ApiTokenService`, transactionnelles et auditées ; les flux de révocation communs délèguent à ce service.

**Validation locale :** le 11 novembre 2026, l'utilisateur confirme **VERTS** `php artisan test` et `php vendor/bin/pint --test` après les ajouts API-09 et l'implémentation API-02. Cette validation globale couvre donc API-01 et API-02 ainsi que les tests de régression associés. Les tests ciblés API-01/API-09 et Pint avaient également été confirmés verts précédemment.

### API-02 — Expiration fixe des tokens

**Décision définitive :**
- Tous les tokens API ont une durée fixe de **90 jours**, tous rôles et tous tokens confondus.
- Aucun choix de durée par utilisateur, aucune expiration personnalisée et aucun token permanent, y compris pour `super_admin_root`.
- La date d'expiration est imposée au niveau du modèle Sanctum pour couvrir aussi les créations directes hors du service.
- Les tokens déjà présents sont régularisés par migration à partir de leur date de création (`created_at + 90 jours`) ; aucune ligne n'est supprimée par cette migration.
- L'expiration est vérifiée par Sanctum au moment de chaque authentification API. Une date d'expiration absente ne rend pas un token actif.
- `config('sanctum.expiration')` reste `null` : l'expiration individuelle `expires_at` porte la règle fixe et les sessions Web restent indépendantes.
- La migration de régularisation ne restaure pas de tokens permanents lors d'un rollback.

**Validation locale :** le test d'authentification avant/après expiration, les tests du service, du modèle et de la migration ont été confirmés verts ; après correction du test d'expiration HTTP, l'utilisateur a confirmé la suite globale `php artisan test` et le contrôle `php vendor/bin/pint --test` verts le 11 novembre 2026.

### Périmètre restant du lot API

- API-01 : **VALIDÉ**.
- API-02 : **VALIDÉ**.
- API-09 : tests de renforcement ajoutés et suites ciblées confirmées vertes ; la suite complète et Pint sont désormais également confirmés verts.
- API-06 (matrice d'abilities) reste explicitement à définir. Les autres tâches API du backlog qui ne sont pas cochées restent ouvertes ; cette clôture ne les déclare pas implémentées.

**Statut : API-01 et API-02 VALIDÉS localement sur la branche synchronisée `feature/Identity`. Aucun merge n'a été effectué.**

## 20.66 — Décision validée API-03 : rétention avant purge des tokens expirés

**Décision confirmée le 11 novembre 2026 :**
- Un token est conservé pendant **90 jours supplémentaires après sa date `expires_at`**.
- Il devient éligible à la suppression physique lorsque `expires_at <= now() - 90 jours`.
- La date de révocation anticipée (`revoked_at`) ne raccourcit pas cette période : même un token révoqué avant son expiration est conservé jusqu'à l'expiration + 90 jours.
- Un token sans `expires_at` n'est jamais purgé par cette tâche ; les tokens existants ont vocation à être régularisés par la migration API-02.
- La purge ne supprime et ne modifie aucune session Web.
- Les événements Audit restent indépendants et sont conservés après la suppression de la ligne du token. L'événement de purge ne doit contenir ni secret ni hash.
- La purge doit être exécutée automatiquement par Laravel Scheduler, de manière quotidienne, avec traitement par lots et protection contre les exécutions concurrentes.

**Implémentation réalisée sur `feature/Identity` :**
- `ApiTokenService::pruneExpiredTokens()` supprime par lots de 500 (taille configurable et bornée) les lignes dont `expires_at` a dépassé la période de rétention ; chaque ligne est relue et verrouillée dans une transaction avant suppression.
- La révocation anticipée n'exclut pas le token de la purge après la date d'éligibilité ; les dates `expires_at` nulles sont exclues.
- Un événement Audit indépendant `identity.authentication.api_token_purged` est enregistré dans la même transaction avant la suppression ; il ne contient ni secret ni hash.
- La commande `identity:tokens:prune-expired` est enregistrée dans `app/Console/Commands/PruneExpiredApiTokens.php`.
- `routes/console.php` programme la commande quotidiennement avec `withoutOverlapping()`.
- Tests ajoutés pour la limite de rétention, les tokens révoqués, les expirations nulles, les tokens encore récents/futurs, l'absence de fuite dans Audit, l'isolation des sessions Web, la commande et le Scheduler.

**État :** implémentation et tests ajoutés sur `feature/Identity` ; validation locale confirmée VERT par l'utilisateur pour `ApiTokenServiceTest`, `PruneExpiredApiTokensCommandTest` et `php vendor/bin/pint --test`. Aucun merge effectué.


## 20.67 — Correction de l'authentification des tests Sanctum avec modèle final

- Le modèle MAHLINE `App\\Domains\\Identity\\Authentication\\Models\\PersonalAccessToken` reste déclaré `final`. Aucun affaiblissement de cette garantie n'est introduit.
- `Sanctum::actingAs()` ne peut pas être utilisé avec ce modèle : Sanctum tente de créer un mock Mockery du modèle configuré, ce qui échoue pour une classe finale.
- Dans `tests/Feature/Domains/Identity/Authentication/Http/Controllers/ApiTokenControllerTest.php`, les cas d'administration root utilisent désormais un véritable bearer token créé avec `User::createToken()`, avec les abilities de test explicitement fournies. Le guard Sanctum est réinitialisé entre les identités afin d'éviter la réutilisation de l'utilisateur authentifié en cache.
- Les contrôles de rôle `super_admin_root`, de permission métier `users.view` et les middleware d'abilities restent actifs et testés ; le modèle, les routes et les règles d'autorisation ne sont pas contournés.
- Commit de correction : `5ab52ce48f73f331dfc5473dd12ba0c8359f3de5`.
- SHA du fichier de test après correction : `48572ee76ec37c396fdf18886d6237b3bdb6bce3`.
- **Validation locale confirmée par l'utilisateur le 11 novembre 2026 :** `php artisan optimize:clear`, `php artisan test --filter=ApiTokenControllerTest`, `php artisan test --filter=ApiTokenManagementControllerTest` et `php vendor/bin/pint --test` sont VERTS.
- Cette validation confirme la correction de compatibilité et les suites ciblées exécutées. Elle ne vaut pas validation globale des implémentations API-04 à API-08 : les suites de service, UserManagement et invitations doivent encore être confirmées avant clôture de ces lots.


## 20.68 — Correction de la fixture pays dans UserManagementServiceTest

- L'utilisateur confirme VERTS pour `php artisan test --filter=UserManagementServiceTest` et `php vendor/bin/pint --test` après correction de la fixture de pays.
- Cause : `CountryFactory` crée systématiquement le pays Maroc avec le code unique `MA`, tandis que le helper `createCooperative()` du test créait un nouveau pays à chaque appel sans partager l'enregistrement existant.
- Correction : le helper utilise désormais `Country::query()->firstOrCreate(['code' => 'MA'], ...)`, puis réutilise ce pays pour les adresses des coopératives créées dans le test.
- La contrainte unique `countries_code_unique`, la factory métier et le seeder ne sont pas affaiblis ou modifiés.
- Fichier : `tests/Framework/Domains/Identity/UserManagement/Services/UserManagementServiceTest.php`.
- Commit : `2fee6eaa768bb34a983d86d02bd4e9cfc1744d9e`.
- SHA vérifié du fichier corrigé : `17008dd07ea58a74022292f82477f37c38680cfa`.
- Cette confirmation valide uniquement la suite UserManagementServiceTest et Pint ; elle ne clôt pas les autres suites API-04 à API-08, qui restent à confirmer.


## 20.69 — Validation ciblée du lot API-04 à API-08

L'utilisateur confirme VERTS les suites complémentaires suivantes sur la branche locale synchronisée avec `feature/Identity` :

- `php artisan test --filter=ApiTokenServiceTest` — quotas, abilities disponibles, création, révocation, expiration, rétention et audit du service.
- `php artisan test --filter=UserInvitationControllerTest` — révocation des tokens API résiduels après acceptation et vérification d'invitation.
- Les confirmations précédentes couvrent également `ApiTokenControllerTest`, `ApiTokenManagementControllerTest`, `UserManagementServiceTest` et `php vendor/bin/pint --test`.

**État par tâche :**
- **API-04 — VALIDÉ :** quotas actifs par rôle (root 10, super_admin 5, cooperative_admin 5, user 3), exclusion des tokens expirés/révoqués et verrouillage de l'utilisateur pendant la création.
- **API-05 — VALIDÉ :** nom, date de création et dernière utilisation accessibles ; secret en clair affiché une seule fois ; ni secret ni hash dans les listes, métadonnées ou Audit.
- **API-06 — VALIDÉ :** abilities limitées aux slugs des permissions MAHLINE actives réellement accordées ; sélection d'un sous-ensemble, rejet de `*` et des permissions non accordées ; défaut `[]`.
- **API-07 — VALIDÉ :** middleware Sanctum combiné aux contrôles métier Gate/Policy, rôle, propriété et périmètre coopératif ; une ability ne contourne pas l'autorisation métier.
- **API-08 — VALIDÉ :** révocation centralisée des tokens lors des événements sensibles déjà prévus, notamment affectation/retrait coopératif d'un super_admin et acceptation/vérification d'une invitation ; les changements API-only ne révoquent pas les sessions Web.

La validation est limitée aux suites ciblées listées ci-dessus et à Pint ; aucune nouvelle confirmation de la suite complète du domaine Identity n'est revendiquée ici. Aucun merge n'a été effectué.


## 20.70 — Audit USR-01 : état réel du profil utilisateur

Audit effectué sur les fichiers réels de `feature/Identity`, sans modification applicative.

**Constats vérifiés :**
- `routes/web.php` (SHA `94d6754f544dcceb1cccefc8339d5c320feecd31`) expose les parcours d'administration des utilisateurs (root et back-office), les sessions, les tokens et les invitations ; aucun endpoint de consultation ou de modification du profil personnel n'est défini.
- `app/Domains/Identity/UserManagement/Http/Controllers/UserManagementController.php` (SHA `7e030581b14feacbe596624719c6bfc6c7e5cadd`) gère la création, consultation et transitions administratives des utilisateurs ; il ne fournit pas de workflow de profil personnel.
- `app/Domains/Identity/SuperAdminRoot/Http/Controllers/UserManagementController.php` (SHA `9e6348946dc609b1d0eb0e7e139c0416aa237ca4`) permet à root de modifier les données d'un autre compte ; ce parcours administratif n'est pas un profil self-service.
- `app/Domains/Identity/Users/Models/User.php` (SHA `37af822f1cbbd5573095082b66fa7fe6e23a6032`) expose notamment prénom, nom, nom affiché, e-mail, téléphone, locale et fuseau horaire ; aucun attribut d'adresse personnelle, photo/avatar ou préférences de notification n'est présent dans le modèle.
- `database/migrations/2026_09_15_151055_create_users_table.php` (SHA `bdccd16309a85a23f673613f227dc676af6b9fdd`) crée les champs d'identité/contact/localisation et de sécurité, mais ne contient pas les champs adresse personnelle, photo/avatar ou préférences de notification.
- Les vues listées sous `resources/views/user` se limitent au dashboard ; les vues `backoffice/users` et `super-admin-root/users` correspondent à l'administration des comptes, pas à un espace profil personnel.
- L'arborescence de tests `tests/Feature/Domains/Identity/UserManagement` couvre les parcours HTTP d'administration/invitation ; aucun parcours HTTP de profil personnel n'a été identifié.

**Conclusion USR-01 :** audit terminé. Les champs d'identité de base existent déjà, mais le profil personnel self-service est absent ; adresse personnelle, photo/avatar et préférences de notification ne sont pas modélisés. Les parcours administratifs existants doivent être préservés et ne doivent pas être réutilisés comme substitut au profil personnel.

**Périmètre proposé pour USR-02 / USR-03 :** concevoir les ajouts de données et le workflow de profil dans des fichiers dédiés, utiliser de nouvelles migrations uniquement, préserver les workflows séparés d'e-mail/mot de passe/rôle/statut/cooperative, et définir explicitement les champs éditables par l'utilisateur avant implémentation. Aucun code n'a été modifié pendant cet audit.


## 20.71 — Audit technique préalable USR-02 / USR-03 : profil personnel et liaisons

**Branche examinée :** `feature/Identity`  
**Nature :** lecture du code et vérification des liaisons ; aucune modification applicative et aucun test exécuté pendant cette passe.

### 20.71.1 Cartographie des liaisons réellement présentes

| Couche | Fichier / SHA | Constat |
|---|---|---|
| Routes Web | `routes/web.php` — `94d6754f544dcceb1cccefc8339d5c320feecd31` | Routes d'administration, sécurité, sessions et tokens présentes ; aucune route de profil personnel. |
| Routes API | `routes/api.php` — `8ed1e3698d785fe64a225ee6d8f9df7de311d889` | Tokens et audit uniquement pour les routes Identity ; aucun endpoint de profil. |
| Modèle utilisateur | `app/Domains/Identity/Users/Models/User.php` — `37af822f1cbbd5573095082b66fa7fe6e23a6032` | Champs identité/contact/localisation existants ; aucune relation d'adresse personnelle, aucun chemin photo et aucune préférence de notification. `fillable` comprend aussi des attributs sensibles (email, password, status, cooperative_id) : le futur workflow devra imposer une allowlist stricte indépendante. |
| Contrôleur de gestion | `app/Domains/Identity/UserManagement/Http/Controllers/UserManagementController.php` — `7e030581b14feacbe596624719c6bfc6c7e5cadd` | Contrôleur administratif ; aucune action self-service. |
| Service de gestion | `app/Domains/Identity/UserManagement/Services/UserManagementService.php` — `8c546c6d3f85149f9f90c9803d5fdec8a3054560` | `updateUserAccount()` est réservé à root et modifie identité, e-mail, téléphone, coopérative et rôle ; il révoque ensuite les sessions Web et tokens API. Ne pas le réutiliser pour une simple modification personnelle du profil. |
| Request existante | `CreateUserRequest.php` — `e0c760a7873a4e9c163710c21e82918517ccf7da` | Validation dédiée à la création administrative uniquement ; aucune validation de profil personnel. |
| Policy | `UserPolicy.php` — `839caab4d1429ece63c544d10ef969aa3d1b331f` | Policy utilisateur administrative ; méthodes de profil personnel (consultation/modification de soi) absentes. |
| Enregistrement Policy | `AuthorizationServiceProvider.php` — `5a859ad9d154a8326a0f634ac1c9dd48ba05a61b` | `UserPolicy` est déjà enregistrée pour `User::class` ; les nouvelles méthodes pourront être ajoutées à cette Policy sans créer un second mécanisme concurrent. |
| Session active | `EnsureActiveAuthenticationSession.php` — `a922ce1b24219513107492830621e19644082777` | Vérifie compte autorisé, session Identity active, correspondance de session et changement obligatoire de mot de passe ; middleware réutilisable pour les routes de profil. |
| Audit | `AuditService.php` — `b13e549e49a9b13760ed1a82426b52c347ee3462`, `AuditEntryDTO.php` — `300386a461a0a2c84370e20e0d2da39669b95753` | Service append-only disponible et filtrage récursif de clés sensibles ; le futur service de profil doit produire un événement dédié et ne jamais journaliser photo binaire, secret ou contenu inutile. |
| Vue utilisateur | `resources/views/user/dashboard.blade.php` — `39cfffe2ed89271b4a52556c47ef5c466348d02f` | Dashboard uniquement, sans écran de profil. |
| Layouts | `layouts/admin.blade.php` — `8e45bb46c42d34d915f83c5b1fabbe5051d73f99`, `layouts/root.blade.php` — `1eae669387716ecb5d964a3c854a64b3841663f6` | Deux navigations distinctes ; aucun lien « Mon profil ». Root utilise un layout séparé. |
| Tests HTTP | `UserManagementControllerTest.php` — `7390ce92ee0a46c65a7ccf9b10298ddcd75b7e20` | Tests d'administration/invitation ; aucun test de profil personnel dans l'arborescence Identity examinée. |

### 20.71.2 Schéma et domaines transversaux

- La migration initiale `create_users_table` (SHA `bdccd16309a85a23f673613f227dc676af6b9fdd`) contient prénom, nom, nom affiché, e-mail, téléphone, mot de passe, statut, locale, timezone, vérification e-mail, audit actors, timestamps et soft delete. Les migrations suivantes ajoutent notamment cooperative_id, must_change_password et emergency lock ; aucune des migrations présentes n'ajoute adresse personnelle, photo ou préférences de notification.
- Le domaine Localization contient déjà `Address` (`app/Domains/Localization/Models/Address.php`, SHA `e98ff0250747298459c5cea5d7d0cd949f5358c1`) et sa table (`2026_10_03_150543_create_addresses_table.php`, SHA `ca57b9c90f36bbe83021991025d7bfafb749a13f`). L'adresse comprend lignes d'adresse, code postal, ville, région, pays et coordonnées. Elle est actuellement reliée à Cooperative ; User n'a aucune relation. Réutiliser ce modèle est possible, mais la relation propriétaire et les contrôles empêchant toute modification d'une adresse d'une coopérative ou d'un autre utilisateur doivent être définis explicitement.
- L'arborescence `app/Domains` présente Audit, Catalog, Categories, Cooperatives, Countries, Dashboard, Identity, Localization et Products ; aucun domaine Media ni Communication n'est présent dans cette branche. Le workflow de photo ne doit donc pas présumer l'existence d'un service Media ou d'un stockage applicatif déjà intégré.
- Les notifications Identity actuellement identifiées sont Laravel Notifiable, `NewDeviceLoginNotification` (mail) et `UserInvitationNotification` (mail). Aucun stockage de préférences ni service de filtrage des notifications n'a été identifié. Les tâches `NOT-01` et `NOT-03` du backlog couvrent déjà le service transversal et les préférences ; USR-02 doit s'y raccorder sans créer un second système concurrent. Les alertes critiques restent obligatoires selon les décisions fonctionnelles existantes.
- Les champs locale et timezone existent déjà et sont utilisés par la notification de nouvel appareil ; ils ne nécessitent pas de nouvelle colonne. Leur validation doit néanmoins être normalisée (locale autorisée et identifiant timezone valide).

### 20.71.3 Écarts de sécurité et de liaison à corriger / préserver

1. **Séparation du self-service :** aucune méthode dédiée `viewOwnProfile` / `updateOwnProfile` n'existe. La méthode administrative `UserPolicy::view` exige `users.view` et ne constitue pas une autorisation propriétaire. Le profil doit autoriser uniquement l'utilisateur authentifié sur sa propre clé, sans dépendre d'une permission administrative.
2. **Allowlist :** `User::fillable` comprend email, password, status et cooperative_id. Une validation générique ou un `fill($request->all())` créerait un risque d'élévation de privilèges ou de contournement des workflows. Seuls prénom, nom, téléphone, adresse personnelle, photo, locale, timezone et préférences validées par décision 93 pourront être modifiés par ce parcours. E-mail, mot de passe, rôle, coopérative et statut sont exclus.
3. **Révocation excessive :** `UserManagementService::updateUserAccount()` appelle `revokeAccessCredentials()` après mise à jour administrative. Ce comportement est approprié au changement de rôle/compte déjà prévu, mais ne doit pas être déclenché pour une modification de nom, téléphone, adresse, photo, langue, timezone ou préférences.
4. **Dépendance à l'adresse :** `Address` est aujourd'hui associée à Cooperative, et non à User. Une liaison utilisateur doit être ajoutée par migration additive et validée par service ; il ne faut pas exposer un identifiant d'adresse arbitraire fourni par le navigateur.
5. **Photo :** aucun domaine Media, service d'upload, politique de stockage ou route privée de diffusion d'avatar n'a été repéré. Le chemin seul en base ne suffit pas : stockage, validation MIME/taille, remplacement, suppression de l'ancien fichier, autorisation de lecture et nettoyage en cas d'échec doivent être conçus avant implémentation.
6. **Préférences :** aucune infrastructure de préférences n'est présente. Le stockage doit être cohérent avec NOT-01/NOT-03 et garantir côté serveur que les notifications critiques ne puissent pas être désactivées.
7. **Audit et données personnelles :** le service Audit existant peut être réutilisé. Définir les événements et champs journalisés sans stocker de binaire, secret ou copie inutile de données personnelles. La décision 95 exige explicitement anciennes/nouvelles valeurs pour les corrections administratives ; ne pas étendre cette exposition aux journaux de self-service sans règle dédiée.
8. **Navigation :** les layouts admin et root sont séparés ; un lien vers le profil doit être ajouté dans les deux parcours sans exposer les routes d'administration au rôle user.

### 20.71.4 Écart déjà présent sur l'accès aux profils administratifs — USR-04

La décision 91 indique que `cooperative_admin` n'a aucun accès aux données personnelles des autres utilisateurs. Or :
- `UserPolicy::viewAny()` accepte `cooperative_admin` si `users.view` est accordée.
- `UserPolicy::canAccessUser()` accepte un utilisateur de la même coopérative pour ce rôle.
- `UserManagementController::index()` retourne les utilisateurs du périmètre ; la vue `backoffice/users/index.blade.php` affiche e-mail, téléphone, nom et prénom.
- `backoffice/users/show.blade.php` affiche identité, e-mail et téléphone.
- `UserManagementControllerTest` contient des tests qui confirment actuellement la consultation par cooperative_admin d'une fiche d'un utilisateur de sa coopérative.

Il s'agit d'une divergence entre code/tests et décision validée, à corriger dans USR-04 avec ses propres tests. Elle ne doit pas être aggravée ni considérée comme une autorisation de consulter les profils personnels.

### 20.71.5 Plan de réalisation proposé — aucun code commencé

**USR-02 — données :**
- migration additive pour relier une adresse personnelle à User en réutilisant le modèle Address après validation de la règle de propriété ;
- colonne nullable de chemin de photo, avec stratégie de stockage privé et service Media à définir ;
- stockage des préférences selon le contrat NOT-01/NOT-03 (pas de second système de notifications) ;
- aucune modification des migrations déjà présentes.

**USR-03 — self-service :**
- contrôleur dédié au profil personnel dans Identity, sans réutiliser le contrôleur administratif ;
- Form Request avec allowlist stricte et règles de validation ;
- service dédié transactionnel, qui met à jour uniquement les champs personnels autorisés et journalise l'événement approprié ;
- méthodes Policy dédiées au propriétaire, routes protégées par `auth` et `EnsureActiveAuthenticationSession`, accessibles aux rôles autorisés y compris root ;
- vues de consultation/édition adaptées aux deux layouts, lien de navigation « Mon profil » ;
- tests Feature couvrant tous les rôles, accès direct à l'ID d'un autre utilisateur, tentative de mass assignment (email/password/status/role/cooperative_id), validation, adresse étrangère, upload/remplacement/suppression photo, préférences critiques non désactivables, audit et absence de révocation des sessions/tokens pour les changements ordinaires.

**Ordre conseillé :** figer les choix techniques adresse/photo/préférences ; implémenter USR-02 ; implémenter USR-03 ; exécuter les tests ciblés et Pint ; puis traiter séparément la divergence USR-04. Le présent audit ne modifie ni code, ni migrations, ni tests.

## 20.72 — Device Trust : implémentation et validation

**Branche d'implémentation :** `feature/Marketplace`  
**Commit de référence au moment de la validation :** `a646148ff1deb96f5e5dcd9a859ae4f72e3f4cc6`  
**État :** implémentation et suites de validation confirmées VERTES par l'utilisateur.

### Décisions appliquées
- Première preuve navigateur d'un compte : appareil `trusted` automatiquement.
- Nouvel appareil : `pending`, accès MAHLINE autorisé ; promotion automatique après 24 h si un emplacement de confiance est disponible.
- Maximum de cinq appareils trusted ; au-delà, remplacement explicite et atomique d'un appareil trusted, avec révocation de ses sessions Web.
- Révocation d'un appareil : état `non_trusted`, révocation de toutes ses sessions Web et refus de reconnexion avec la preuve navigateur révoquée.
- Sessions Web multiples et simultanées sans limite ; la révocation d'un appareil ne révoque pas les tokens API.
- Preuve indépendante de la session Laravel : cookie HttpOnly chiffré contenant un secret aléatoire, seul son hash SHA-256 est stocké en base.
- Règles communes aux rôles root, super_admin, cooperative_admin, user et customer ; chaque compte gère ses propres appareils.
- Notification de sécurité après révocation, sans secret, token ou URL exploitable.

### Fichiers structurants
- Service : `app/Domains/Identity/Authentication/Services/DeviceTrustService.php`
- Middleware de vérification : `app/Domains/Identity/Authentication/Http/Middleware/EnsureActiveAuthenticationSession.php`
- Cookie : `app/Domains/Identity/Authentication/Support/DeviceTrustCookie.php`
- Contrôleur : `app/Domains/Identity/Authentication/Http/Controllers/DeviceTrustController.php`
- Modèles : `KnownDevice.php`, `AuthenticationSession.php`, `User.php`
- Migration : `2026_11_14_000003_add_device_trust_to_identity_sessions.php`
- Commande planifiée : `identity:devices:promote-pending` (scheduler requis chaque minute en production)
- Tests : `DeviceTrustServiceTest.php`, tests AuthenticationSessionController, AuthenticationController, EnsureActiveAuthenticationSession, CustomerRegistration, AuthenticationWorkflow et AuthenticationWorkflowTransaction.

### Validation locale confirmée par l'utilisateur
- `DeviceTrustServiceTest.php` — VERT.
- `AuthenticationSessionControllerTest.php` — VERT.
- `AuthenticationControllerTest.php` — VERT après correction du cookie de preuve sur la réponse de connexion.
- `EnsureActiveAuthenticationSessionTest.php` — VERT.
- `CustomerRegistrationTest.php` — VERT.
- `AuthenticationWorkflowTest.php` — VERT après correction de la traduction de notification.
- `AuthenticationWorkflowTransactionTest.php` — VERT.
- `php vendor/bin/pint --test` — VERT.
- `php artisan test` (suite complète) — VERT, confirmation utilisateur du 14 novembre 2026.

**Limites opérationnelles :** la promotion des appareils pending inactifs dépend du scheduler Laravel exécuté chaque minute. Si l'utilisateur efface le cookie de preuve ou réinitialise son profil navigateur, le navigateur sera considéré comme un nouvel appareil ; l'identification physique persistante nécessiterait une preuve liée au matériel, telle que WebAuthn/passkey.

**Statut de clôture :** Device Trust est validé par les tests ciblés, Pint et la suite complète selon les résultats communiqués par l'utilisateur. Aucun merge n'a été effectué.


## 20.73 — Protection permanente du compte `super_admin_root` (V1)

**Branche :** `feature/Marketplace`  
**Commit applicatif de référence :** `d855a5f0f38b3049b80b3775ab45d3f588a415ad`  
**Statut :** suite complète confirmée VERT par l'utilisateur le 18 novembre 2026.

### Règles V1 confirmées
- La toute première création du compte `super_admin_root` lui attribue le statut `active`.
- Après sa création, le compte Root reste obligatoirement `active` ; aucun workflow ne peut le faire passer à `pending`, `inactive`, `suspended` ou `archived`.
- Le compte Root ne peut être supprimé, ni logiquement ni physiquement, y compris par les chemins directs Eloquent protégés par l'observer.
- Le changement de mot de passe et le changement d'adresse e-mail du compte Root restent autorisés selon leurs workflows dédiés.
- Cette protection ne doit pas être obtenue en élargissant les droits CRUD administratifs.
- Le rôle V2 distinct `super_admin_root_conjoin` n'est pas introduit dans V1.

### Contrôles et tests associés
- `UserObserver` bloque les changements de statut d'un compte Root et les suppressions via les événements Eloquent.
- `UserManagementService` refuse les transitions de cycle de vie visant un compte Root.
- Les tests couvrent les transitions de statut via les services, les mises à jour Eloquent directes, les suppressions, les routes HTTP de gestion et la création initiale.
- Les tests artificiels qui tentaient de construire un Root dans un état invalide ont été remplacés par des scénarios utilisant des comptes Root actifs valides.

### Validation locale communiquée
- `php artisan test` — **1 528 tests réussis, 4 727 assertions, aucun échec**, résultat communiqué par l'utilisateur le 18 novembre 2026.
- Le HEAD distant de `feature/Marketplace` a été vérifié : `d855a5f0f38b3049b80b3775ab45d3f588a415ad`.
- Cette validation confirme la suite complète sur l'environnement local de l'utilisateur. Aucun résultat Pint n'est enregistré pour cette étape.
- La validation ne constitue pas une garantie contre les mises à jour SQL de masse qui contournent les événements Eloquent ; les chemins de mise à jour en masse doivent rester audités séparément.

### Point restant distinct
Le changement d'e-mail self-service de Root doit disposer de son propre workflow Identity (vérification de la nouvelle adresse, révocation des sessions Web et tokens API, audit). Le service de changement d'e-mail actuellement spécifique aux clients ne doit pas être réutilisé sans adaptation dédiée.



## Correctif visibilité de la liste Root — 2026-11-29

La page `/root/back-office/users` permet au `super_admin_root` de retrouver les comptes internes des trois rôles opérationnels (`super_admin`, `cooperative_admin`, `user`) même lorsque le rôle est désactivé ou que le compte est en statut Pending, Inactive, Suspended ou Archived. Le statut d'un rôle ne doit pas masquer le compte dans l'outil central de diagnostic et de gestion.

La liste conserve les limites métier : elle n'inclut pas le compte Root lui-même ni les comptes `customer`, qui relèvent du parcours d'achat distinct. Les comptes supprimés logiquement restent consultables via le filtre dédié.

Le filtre de rôle expose également les rôles désactivés afin de pouvoir retrouver ces comptes. Les actions restent protégées par les Policies existantes : rendre un compte visible ne lui accorde aucune permission supplémentaire et ne rend pas automatiquement ses actions de gestion autorisées.

Test de non-régression ajouté : `test_root_user_list_includes_internal_accounts_with_inactive_roles_and_non_active_statuses`.


## Mise à jour visibilité Root — tous les comptes, clients inclus (2026-11-29)

La décision évolue : la page `/root/back-office/users` doit présenter **tous les comptes MAHLINE**, sans filtre implicite par rôle. La liste inclut `customer`, `super_admin_root`, `super_admin`, `cooperative_admin`, `user`, comptes sans rôle, rôles désactivés, comptes non actifs et comptes supprimés (via le filtre dédié). Les filtres explicites par rôle/statut restent disponibles.

La visibilité n'accorde pas automatiquement les droits de gestion. Les comptes `customer` et `super_admin_root` affichés dans la liste ne proposent pas de lien vers la fiche de gestion standard, car ces parcours ne sont pas pris en charge par ce contrôleur de détail ; l'action indique « Consultation limitée ». Les autres actions continuent de passer par les Policies et services existants.

Régression ajoutée : `test_root_user_list_includes_customer_and_root_accounts`, couvrant l'affichage customer/root et le filtre de rôle customer. Tests locaux non exécutés par l'agent ; à valider sur Laragon.


## 20.74 — Activation Root directe, validation email et mot de passe initial (2026-12-01)

**Branche :** `feature/Marketplace`  
**Périmètre :** Identity / UserManagement / Authorization / Password / SuperAdminRoot.

### Décision fonctionnelle

Depuis la liste `/root/back-office/users`, le `super_admin_root` dispose de l'action **« Activer + valider email »** pour les comptes ayant exactement un rôle supporté : `customer`, `user`, `cooperative_admin` ou `super_admin`. La règle ne dépend pas de l'activation du rôle ni de l'affectation à une coopérative. Les actions Root « Désactiver » et « Suspendre » sont également visibles depuis la liste pour les quatre rôles supportés lorsque le compte est actif. Le compte `super_admin_root` reste exclu et protégé.

### Comportement transactionnel

- Le statut passe à `active`.
- `email_verified_at` est renseigné immédiatement par le serveur.
- Un mot de passe temporaire initial est affecté : `MahlineMahline@1234`, stocké uniquement sous forme de hash.
- `must_change_password` passe à `true` ; la première connexion est redirigée vers le formulaire obligatoire de changement de mot de passe.
- Les invitations en attente et, pour les clients, les liens de vérification email encore ouverts sont révoqués via le contrat du domaine Customer ; les sessions Web et tokens API antérieurs sont révoqués.
- Le mot de passe temporaire est d'abord contrôlé contre le mot de passe courant et les cinq derniers mots de passe ; l'ancien hash est ensuite archivé avant remplacement. Un événement d'audit dédié est ajouté sans journaliser le mot de passe.
- Les comptes archivés doivent d'abord être restaurés ; les comptes supprimés logiquement ne sont pas activables par cette action.

### Liaisons vérifiées / modifiées

| Couche | Liaison |
|---|---|
| Vue Root | `resources/views/super-admin-root/users/index.blade.php` affiche les boutons d'activation, désactivation et suspension via les Policies `@can`. |
| Route Root | `PATCH root.backoffice.users.activate-and-verify` dans `routes/web.php`, sous middleware Root. |
| Contrôleur | `SuperAdminRoot/Http/Controllers/UserManagementController::activateAndVerify` autorise puis délègue au service Identity. |
| Policy | `Authorization/Policies/UserPolicy::activateAndVerify` réserve l'action au Root et vérifie le rôle unique cible. |
| Service | `UserManagementService::activateAndVerifyUser` verrouille le compte, effectue la transition transactionnelle, audite et révoque les anciens accès. |
| Mot de passe | Note historique supersédée : le mot de passe temporaire partagé a été supprimé. L'activation Root génère un secret aléatoire individuel et envoie un lien de reset à usage unique ; PasswordResetService efface must_change_password après reset. Voir docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md. |
| Vérification client | `CustomerRegistrationService` implémente `CustomerEmailVerificationManager` ; `AppServiceProvider` lie le contrat à ce service afin de révoquer les anciens liens sans faire accéder UserManagement directement à la table Customer. |
| Tests | `UserManagementControllerTest::test_root_can_activate_customer_verify_email_and_force_temporary_password_change` couvre la cible customer, le hash, le statut, l'email, le flag de rotation, l'historique, les révocations des invitations et liens Customer, l'audit et le changement réel du mot de passe à la première connexion. `test_root_can_deactivate_every_supported_account_role_without_cooperative_scope` couvre les quatre rôles sans affectation de coopérative. |

### Sécurité et limites

Le mot de passe temporaire est commun à tous les comptes activés par cette action : il doit être communiqué au bénéficiaire par un canal séparé et changé immédiatement. Il n'est jamais affiché dans la liste, transmis par notification, ni écrit dans l'audit. Cette décision présente un risque supérieur à un secret aléatoire individuel ; une évolution recommandée est de générer un secret unique et de le remettre via un canal sécurisé.

### Validation

Le code et les tests ont été ajoutés sur `feature/Marketplace`. Les tests PHPUnit et Pint doivent encore être exécutés localement sur Laragon ; aucun résultat vert n'est déclaré dans cette entrée.


## Addendum de synchronisation — profil personnel — 7 décembre 2026

Le principe de la section 3 (« tous les utilisateurs peuvent modifier leur propre profil ») s'applique au rôle `super_admin` également. La Policy et les routes de profil de la branche active `feature/Marketplace` autorisent `super_admin`, `cooperative_admin` et `user` uniquement sur leur propre fiche ; `super_admin_root` reste exclu de cet espace. Les droits de gestion des fiches d'autres comptes restent ceux définis dans les sections précédentes et ne sont pas élargis.

Les tests `UserProfileControllerTest` et `BackOfficeDashboardControllerTest`, puis la suite complète `php artisan test`, sont rapportés verts par l'utilisateur le 7 décembre 2026. La branche `feature/Identity` mentionnée dans les anciens en-têtes/consignes est historique ; la branche active de livraison V1 est `feature/Marketplace`.


## Errata d'implémentation — gestion des comptes sur feature/Marketplace — 7 décembre 2026

Les consignes d'en-tête mentionnant la branche `feature/Identity` et la règle initiale « CRUD Root-only » sont des décisions/états historiques. Elles ne décrivent pas la matrice d'autorisation effectivement implémentée sur la branche active `feature/Marketplace`. Pour l'état courant, la Policy `app/Domains/Identity/Authorization/Policies/UserPolicy.php` et les tests associés prévalent :

- `super_admin_root` : gestion globale selon permissions.
- `super_admin` : peut consulter l'annuaire dans son périmètre affecté et créer/inviter les comptes autorisés dans ce même périmètre, si les permissions `users.view`, `users.create` et/ou `users.invite` sont présentes. Le contrôle du scope est répété dans le service transactionnel.
- `cooperative_admin` : peut consulter les fiches des comptes `user` de sa propre coopérative, modifier uniquement email/téléphone et déclencher un reset par lien sécurisé ; ne peut pas accéder aux autres coopératives ni créer/inviter des comptes.
- `user` : aucun droit de gestion de comptes.
- Self-service : `super_admin`, `cooperative_admin` et `user` peuvent consulter/modifier leur propre profil uniquement ; `super_admin_root` est exclu de cet espace.

Cet errata ne réécrit pas l'historique des décisions. Il distingue la règle initiale de la règle courante retenue par le code et les tests. Toute modification ultérieure de cette matrice doit synchroniser UserPolicy, middleware/routes, Form Requests, services, tests et cette documentation.

La suite complète `php artisan test` est rapportée verte par l'utilisateur le 7 décembre 2026. `vendor/bin/pint --test` et la recette navigateur restent à confirmer.


## Rectification du workflow d'activation Root — 7 décembre 2026

La section historique qui mentionne PasswordPolicy::INITIAL_TEMPORARY_PASSWORD ne décrit plus le code courant. La constante et le mot de passe partagé ont été supprimés. L'activation Root remplace le credential par un hash aléatoire individuel, envoie un lien de réinitialisation à usage unique par email, puis le reset efface must_change_password. Voir docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md.


## Addendum de droits — consultation et gestion limitée des utilisateurs par cooperative_admin — 7 décembre 2026

Cet addendum précise et remplace toute formulation antérieure incompatible, notamment l'errata du 7 décembre qui indiquait que `cooperative_admin` ne pouvait pas consulter les fiches d'autres utilisateurs. La règle courante est :

- Le `cooperative_admin` peut consulter la liste et la fiche des comptes ayant le rôle opérationnel `user` dans sa propre coopérative.
- Il ne peut ni consulter ni modifier les comptes d'une autre coopérative. Le périmètre est vérifié par `UserPolicy::canAccessUser()`, puis les règles de rôle cible sont appliquées.
- Il peut modifier uniquement l'adresse e-mail et le téléphone d'un compte `user` de sa coopérative. Les champs prénom/nom et les champs d'affectation/role/statut ne sont pas modifiables par ce parcours.
- Un changement d'e-mail déclenche le parcours de vérification de la nouvelle adresse et la révocation des accès selon le service de gestion de compte ; ce n'est pas une simple modification silencieuse.
- Il peut déclencher l'envoi d'un lien sécurisé de réinitialisation à un compte `user` actif de sa coopérative. Le bénéficiaire reçoit le lien par e-mail et choisit lui-même son nouveau mot de passe. L'administrateur ne reçoit, ne définit et ne consulte jamais le mot de passe.
- Il ne peut pas créer/inviter un compte, modifier une adresse personnelle, changer un rôle ou un statut, supprimer un compte ni gérer les utilisateurs d'une autre coopérative.
- Les droits Root et Super Admin restent régis par leurs permissions et leur périmètre respectifs ; cet addendum ne les élargit ni ne les réduit.

### Implémentation vérifiée sur feature/Marketplace

- Policy : `app/Domains/Identity/Authorization/Policies/UserPolicy.php` — `viewAny`, `view`, `update` et `sendPasswordReset`.
- Matrice : `config/authorization.php` — `cooperative_admin` reçoit `users.view`, `users.update` et `users.password_reset`, mais pas `users.create` ni `users.invite`.
- Seeder : `database/seeders/PermissionSeeder.php` — permission distincte `users.password_reset`.
- Contrôleur : `app/Domains/Identity/UserManagement/Http/Controllers/UserManagementController.php` — validation limitée aux champs autorisés et émission du lien via `PasswordResetService`.
- Adresse : `app/Domains/Identity/Users/Http/Controllers/PersonalAddressController.php` — refus explicite de la modification de l'adresse d'un tiers par `cooperative_admin`.
- Interface : `resources/views/backoffice/users/edit.blade.php` et `show.blade.php` — champs et actions adaptés aux droits.
- Régression : `tests/Feature/Domains/Identity/UserManagement/Http/Controllers/UserManagementControllerTest.php` — consultation dans/hors périmètre, modification des coordonnées, refus de l'adresse et envoi/refus du reset.

L'utilisateur confirme que les tests ciblés correspondants sont verts localement le 7 décembre 2026. Cette confirmation concerne ces tests exécutés par l'utilisateur ; elle ne constitue pas une exécution indépendante depuis cet audit documentaire.


## Mise à jour des décisions — restrictions cooperative_admin — 8 décembre 2026

La Policy courante de `feature/Marketplace` prévaut sur les décisions antérieures plus permissives : `cooperative_admin` ne peut pas accéder à `viewAny` (annuaire) et ne peut pas modifier la fiche d'un tiers, même si celui-ci est un compte `user` de sa coopérative. La consultation individuelle reste limitée aux comptes `user` de sa coopérative avec `users.view`. Le reset par lien sécurisé reste permis avec `users.password_reset`, jamais avec la seule permission `users.invite`. Le self-service du compte courant reste indépendant.

La matrice des écrans, les routes et les tests Feature doivent être vérifiés pour ne pas exposer un annuaire ou une action de modification que la Policy refuse. Test de référence : `tests/Framework/Domains/Identity/Authorization/Policies/UserPolicyTest.php`.


## Rectification fonctionnelle — consultation des utilisateurs par cooperative_admin — 8 décembre 2026

La règle validée est que `cooperative_admin` peut consulter les comptes ayant le rôle opérationnel `user` de sa propre coopérative. En conséquence :

- `viewAny` est autorisé à `cooperative_admin` avec `users.view` ; il ouvre uniquement la liste filtrée par la coopérative de l'acteur.
- `UserManagementController::index` applique le filtre `cooperative_id = actor.cooperative_id` et limite les résultats aux comptes de rôle `user` pour ce rôle. Ce filtrage serveur est obligatoire, y compris lorsque l'utilisateur modifie les paramètres de recherche ou les filtres URL.
- `view` autorise une fiche individuelle uniquement si la cible est un compte `user` de la même coopérative et si `users.view` est présent. Une cible d'une autre coopérative ou d'un autre rôle est refusée.
- La consultation n'accorde pas la modification d'une fiche de tiers : `update` reste refusé au `cooperative_admin`. Les actions de reset restent séparées et nécessitent `users.password_reset`.
- Le self-service du compte courant reste distinct de la gestion des autres utilisateurs.

Cet addendum remplace les rectifications du 8 décembre qui interdisaient `viewAny` au `cooperative_admin`. Il ne modifie pas les droits de création, d'invitation, de changement de rôle/statut ou d'affectation.

Test Policy de référence : `UserPolicyTest::test_cooperative_admin_can_view_users_only_in_own_cooperative`. L'exécution PHPUnit locale reste à confirmer.
