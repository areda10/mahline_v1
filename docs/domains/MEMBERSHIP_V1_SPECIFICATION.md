# MAHLINE — Spécification fonctionnelle V1 du domaine Membership

- Dépôt : `areda10/mahline_v1`
- Branche de travail : `feature/Marketplace`
- Statut : périmètre V1 validé — registre simple ; socle technique, écrans coopérative et consultation superviseur implémentés sur `feature/Marketplace` ; validation locale de la dernière extension d'accès en attente.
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
5. Prévoir la correction des coordonnées et informations administratives avec traçabilité (écran de modification à réaliser dans un lot suivant).
6. Suspendre, réactiver ou clôturer une adhésion avec motif et date.
7. Consulter l'historique des changements de statut.
8. Exporter/imprimer un registre lorsque les règles de confidentialité et les formats seront définis.

## 3. Hors périmètre initial

- Parts sociales, capital individuel et mouvements de parts.
- Cotisations, appels, échéanciers et encaissements.
- Votes, quorum, assemblées générales et mandats.
- Gestion des salariés, fournisseurs ou clients.
- Création automatique d'un compte Identity pour chaque adhérent.

Ces fonctions sont explicitement exclues du lot V1. Elles seront traitées dans des domaines/lots dédiés après validation des règles métier et des obligations applicables aux coopératives marocaines.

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

Une transition de statut doit être contrôlée côté serveur, horodatée et historisée. Dans le socle actuel, seul `cooperative_admin` disposant de `membership.decide` peut appliquer les transitions autorisées ; `super_admin` et `super_admin_root` sont en lecture seule.

## 5. Rôles et périmètre d'accès proposés

- `cooperative_admin` : gérer les dossiers de sa propre coopérative, enregistrer les demandes et appliquer les décisions autorisées (`membership.view`, `membership.manage`, `membership.decide`).
- `super_admin` : consultation en lecture seule des seules coopératives affectées (`membership.view`).
- `super_admin_root` : consultation globale en lecture seule uniquement avec la permission explicite `membership.view` ; pas de droit de gestion implicite.
- `user`, `customer`, `delivery_carrier` : aucun accès au registre administratif des adhérents, sauf fonctionnalité future explicitement autorisée.

La coopérative est déterminée depuis le contexte authentifié côté serveur. Un `cooperative_id` fourni par le navigateur ne peut jamais élargir le périmètre.

## 6. Modèle de données cible à confirmer

- `cooperative_members` : dossier maître d'adhérent, propriétaire du domaine Membership.
- `cooperative_member_status_histories` : historique append-only des transitions, avec ancien/nouveau statut, motif, acteur et date.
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

## 10. Décisions de cadrage V1

- Le périmètre choisi est le **registre simple** : adhérents, demandes, statuts, coordonnées et historique.
- Parts sociales, cotisations, échéances et paiements sont exclus de V1 et seront traités séparément.
- Les demandes sont enregistrées dès leur dépôt avec le statut `pending`.
- Le numéro d'adhérent est saisi/importé par l'administrateur pour permettre la reprise des registres papier existants ; il est unique au sein d'une coopérative. Une génération automatique pourra être ajoutée après retour des coopératives pilotes.
- Aucun document d'identité ou justificatif n'est obligatoire par défaut. Les besoins documentaires seront cadrés séparément avant toute collecte.

## 11. Critère de livraison

Le socle actuel couvre la création, la liste, la fiche, les transitions, l'historique et les contrôles d'accès par rôle/périmètre. La livraison V1 complète exigera aussi les tests de la dernière extension superviseur, la correction des coordonnées, l'export/impression, l'audit des données personnelles et la validation des règles statutaires propres aux coopératives.
