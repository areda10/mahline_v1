# Audit et organisation de l’espace société de livraison

## Objectif

Séparer les missions du transporteur selon leur état opérationnel afin que les commandes à récupérer ne soient pas mélangées aux commandes en cours d’acheminement ou déjà livrées.

## Organisation de l’écran

L’index des missions expose trois files indépendantes :

| File | Statut technique | Action opérationnelle |
|---|---|---|
| À traiter | `awaiting_pickup` | Ouvrir la mission et confirmer le picking après récupération physique auprès de la coopérative |
| En cours de livraison | `picking` | Ouvrir la mission et confirmer la remise au client ainsi que l’encaissement COD exact |
| Déjà livrées | `delivered` | Consulter les détails, l’historique et le montant réellement encaissé |

Chaque file dispose d’un compteur calculé uniquement sur les missions affectées à la société de livraison authentifiée.

## Filtres

Les trois files proposent une recherche par :
- référence de sous-commande ;
- référence de commande client ;
- nom de la coopérative ;
- nom/prénom, nom affiché ou téléphone du client.

Les filtres de période `Du` et `Au` s’appliquent à la date de création de la mission. Les filtres et la file active sont conservés lors de la pagination.

## Sécurité et règles métier

- Le contrôleur résout la société active à partir de l’utilisateur connecté.
- Toutes les listes sont limitées au `carrier_id` de cette société.
- Le transporteur ne peut pas faire apparaître une mission d’une autre société via les filtres.
- Les transitions restent inchangées : `awaiting_pickup → picking → delivered`.
- Le picking reste nécessaire avant la livraison.
- Le montant COD encaissé doit rester exactement égal au montant attendu.
- La réconciliation des sous-commandes prêtes à l’envoi continue de s’exécuter avant l’affichage des files.

## Vérifications restantes

Le code et les vues ont été mis à jour sur `feature/Marketplace`. Les tests automatisés et la vérification visuelle dans Laragon doivent être exécutés localement avant validation fonctionnelle.



## Synchronisation du workflow — 2 décembre 2026

Les trois files « à traiter », « en cours de livraison » et « livrées » correspondent à l'organisation V1 attendue de l'espace transporteur. Le picking reste requis avant la livraison et l'encaissement COD doit correspondre exactement au montant attendu. Le flux est maintenant raccordé aux sous-commandes Orders, aux réservations/consommations Inventory et aux reçus Finance partiels/final. L'audit reste à compléter par les tests d'isolation par société, d'idempotence, de concurrence et par une recette navigateur ; aucun test n'est réputé exécuté par cette mise à jour documentaire.


## Addendum de concordance — 7 décembre 2026

Ce rapport décrit le workspace transporteur ; la référence d'implémentation complète est docs/domains/marketplace/DELIVERY_V1_IMPLEMENTATION_AUDIT.md. Précisions : le transporteur global reçoit automatiquement toutes les missions éligibles ; les missions prêtes avant sa configuration sont récupérées par réconciliation ; la prise en charge consomme la réservation Inventory ; la livraison exige le COD exact. La sélection multi-transporteurs, géolocalisation et optimisation de tournée restent hors V1.


## Bon de livraison PDF — 7 décembre 2026

Une action « Télécharger le bon de livraison » apparaît uniquement lorsque la mission est au statut `delivered`. Le PDF concerne la sous-commande de cette mission et présente les références des articles, les quantités en pièces, les prix, l'adresse client, le sous-total, le prix de livraison, le total et le COD encaissé. Il s'agit d'un bon logistique, pas de la facture officielle.

L'accès est isolé par le transporteur actif connecté et limité à ses propres missions terminées. Les missions en attente/en cours et celles d'un autre transporteur répondent comme introuvables. La réponse PDF utilise `private, no-store`.
