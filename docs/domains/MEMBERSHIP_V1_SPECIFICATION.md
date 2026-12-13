# MAHLINE — Spécification fonctionnelle V1 du domaine Membership

- Dépôt : `areda10/mahline_v1`
- Branche de travail : `feature/Marketplace`
- Statut : spécification initiale à valider avant migrations et écrans.
- Objectif : gérer les personnes qui sont juridiquement ou opérationnellement membres d'une coopérative, indépendamment de leur compte de connexion MAHLINE.

## 1. Constat d'architecture préalable

Le modèle `Cooperative` expose actuellement une relation `members()` qui retourne les comptes `users` ayant le rôle Identity `user`. Cette relation représente les utilisateurs de l'application rattachés à une coopérative ; elle ne constitue pas un registre fiable des adhérents au sens métier/statutaire.

Le domaine Membership doit donc posséder son propre registre. Il ne doit ni transformer chaque adhérent en compte utilisateur, ni réutiliser le rôle `user` comme statut d'adhésion.

Identity reste propriétaire des comptes, identifiants de connexion, rôles, permissions et sessions. Membership reste propriétaire des dossiers d'adhérents, numéros d'adhésion, dates et statuts d'adhésion.

## 2. Objectifs V1

1. Enregistrer un adhérent même s'il ne possède pas de compte MAHLINE.
2. Gérer les demandes d'adhésion et leur décision.
3. Maintenir un registre des adhérents par coopérative.
4. Rechercher et filtrer les dossiers par numéro, nom, statut et période.
5. Modifier les coordonnées et informations administratives avec traçabilité.
6. Suspendre, réactiver ou clôturer une adhésion avec motif et date.
7. Consulter l'historique des changements de statut.
8. Exporter/imprimer un registre lorsque les règles de confidentialité et les formats seront définis.

## 3. Hors périmètre initial

- Parts sociales, capital individuel et mouvements de parts.
- Cotisations, appels, échéanciers et encaissements.
- Votes, quorum, assemblées générales et mandats.
- Gestion des salariés, fournisseurs ou clients.
- Création automatique d'un compte Identity pour chaque adhérent.

Ces fonctions seront traitées dans des lots dédiés après validation des règles métier et des obligations applicables aux coopératives marocaines.

## 4. Concepts métier

### 4.1 Dossier d'adhérent

Un dossier appartient à une seule coopérative et contient au minimum :
- identifiant technique ;
- numéro d'adhérent unique dans la coopérative ;
- prénom et nom ;
- téléphone et email facultatifs ;
- adresse administrative facultative ;
- date de demande et date d'admission ;
- statut d'adhésion ;
- motif et date de suspension ou de sortie, le cas échéant ;
- auteur de création et dernières modifications.

Les données d'identification sensibles (par exemple numéro de CIN), les pièces justificatives et les données de santé ne sont pas collectées par défaut. Leur nécessité, base légale, durée de conservation et accès doivent être validés avant ajout.

### 4.2 Lien avec Identity

Le lien vers un compte Identity est facultatif. Un dossier Membership peut exister sans compte de connexion. Si un compte est lié, le lien ne donne pas automatiquement de nouveaux rôles ou permissions ; toute attribution d'accès passe par les règles Identity existantes.

### 4.3 Statuts proposés

| Statut | Sens |
|---|---|
| pending | Demande reçue, décision non prise |
| active | Adhésion acceptée et en vigueur |
| suspended | Droits suspendus temporairement, motif requis |
| resigned | Départ à l'initiative du membre, date et motif |
| excluded | Exclusion décidée par l'organe compétent, date et motif |

Une transition de statut doit être contrôlée côté serveur, horodatée et auditée. Les transitions autorisées et autorités de décision doivent être confirmées avant implémentation.

## 5. Rôles et périmètre d'accès proposés

- `cooperative_admin` : gérer les dossiers de sa propre coopérative, enregistrer les demandes et appliquer les décisions autorisées.
- `super_admin` : consultation ou assistance uniquement dans les coopératives qui lui sont affectées, selon permissions explicites.
- `super_admin_root` : accès administratif global uniquement si une permission plateforme dédiée l'autorise ; pas d'accès implicite à toutes les données personnelles.
- `user`, `customer`, `delivery_carrier` : aucun accès au registre administratif des adhérents, sauf fonctionnalité future explicitement autorisée.

La coopérative est déterminée depuis le contexte authentifié côté serveur. Un `cooperative_id` fourni par le navigateur ne peut jamais élargir le périmètre.

## 6. Modèle de données cible à confirmer

- `cooperative_members` : dossier maître d'adhérent, propriétaire du domaine Membership.
- `cooperative_membership_status_histories` : historique append-only des transitions, avec ancien/nouveau statut, motif, acteur et date.
- `cooperative_member_documents` : à envisager ultérieurement ; les fichiers binaires restent la propriété de Media.

Contraintes à prévoir :
- clé étrangère vers `cooperatives` ;
- numéro d'adhérent unique par coopérative ;
- index sur `cooperative_id`, statut, nom et numéro ;
- clé étrangère facultative vers `users` si le membre dispose d'un compte ;
- transactions atomiques pour une décision d'adhésion et son historique ;
- suppression logique ou archivage selon politique de conservation validée ; pas de suppression physique silencieuse.

Les migrations finales doivent respecter les conventions ULID/foreign keys et le moteur MySQL réellement utilisé en production.

## 7. Écrans V1

1. Tableau de bord Adhérents : total, actifs, demandes en attente, suspendus et sorties.
2. Liste des adhérents : recherche, filtres, pagination et actions selon permission.
3. Nouveau dossier / demande d'adhésion.
4. Fiche adhérent : coordonnées, statut, dates, historique.
5. Formulaire de décision : accepter, suspendre, réactiver ou clôturer, avec motif requis lorsque pertinent.

Les écrans doivent être disponibles en français, anglais et arabe, avec RTL, et suivre les layouts et composants back-office existants.

## 8. Événements et intégrations

Événements métier possibles après stabilisation des invariants :
- `MembershipApplicationSubmitted`
- `MembershipActivated`
- `MembershipSuspended`
- `MembershipEnded`

Governance pourra consulter les adhésions actives via un contrat Membership pour déterminer les listes de membres éligibles. Identity ne reçoit un événement que si une décision explicite doit créer ou lier un compte ; aucun compte n'est créé automatiquement dans le lot initial.

## 9. Tests obligatoires avant livraison

- création d'un dossier sans compte Identity ;
- unicité du numéro par coopérative et autorisation de réutilisation dans une autre coopérative ;
- isolation stricte entre coopératives ;
- permissions par rôle et refus par défaut ;
- transitions de statut autorisées et refus des transitions invalides ;
- motif obligatoire pour suspension et sortie ;
- historique créé dans la même transaction que le changement de statut ;
- impossibilité de modifier/supprimer l'historique ;
- lien Identity facultatif et absence d'attribution implicite de rôle ;
- validation MySQL, migrations fraîches et rollback ;
- FR/EN/AR, RTL, routes, navigation et tests Feature.

## 10. Décisions métier requises avant le schéma définitif

1. Le registre doit-il inclure les personnes candidates dès le dépôt de leur demande, ou uniquement les membres déjà admis ? Proposition : inclure les demandes avec le statut `pending`.
2. Le numéro d'adhérent est-il généré automatiquement par coopérative, ou saisi/importé depuis le registre papier existant ? Proposition : génération automatique configurable, avec possibilité d'import initial.
3. Les parts sociales et cotisations doivent-elles être intégrées dès la première version, ou reportées à un lot financier séparé ? Proposition : les reporter afin de ne pas confondre registre des membres et comptabilité.
4. Quelles pièces justificatives sont réellement nécessaires pour une demande d'adhésion ? Proposition : ne rendre aucun document obligatoire avant validation des règles propres aux coopératives pilotes.

## 11. Critère de livraison

Le domaine est livrable lorsque le registre d'adhérents est utilisable de bout en bout par un administrateur de coopérative, que l'isolation et les autorisations sont prouvées par des tests, que les statuts sont historisés, et qu'aucune donnée Identity ou Cooperative existante n'est dupliquée.
