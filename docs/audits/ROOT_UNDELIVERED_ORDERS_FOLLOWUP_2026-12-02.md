# Suivi des commandes non livrées — Root

Date : 2 décembre 2026  
Branche : `feature/Marketplace`

## Fonction ajoutée

Le dashboard Root `/root/back-office/dashboard/orders` comprend une zone « Commandes non livrées — suivi des blocages » avec deux vues :

- **Commandes principales concernées** : une ligne par commande client ayant au moins une sous-commande encore active ; le nombre de sous-commandes actives et les coopératives/statuts sont visibles. La référence et le bouton ouvrent le détail d'une sous-commande à suivre.
- **Sous-commandes non livrées** : ligne par sous-commande avec commande principale, coopérative, statut Orders, indication opérationnelle du point d'attente, dernier événement Delivery et lien direct vers l'historique détaillé.

Les statuts actifs suivis sont `awaiting_cooperative`, `confirmed`, `preparing`, `ready_for_shipment` et `shipped`. Les statuts terminaux `delivered`, `refused`, `cancelled`, `expired` et `returned` ne sont pas présentés comme des blocages de livraison active. Le statut parent ne remplace jamais le suivi individuel des sous-commandes.

Le détail de sous-commande existant expose l'historique Orders (`order_status_histories`) et, pour Root, les événements Delivery, le transporteur, les dates de prise en charge/livraison et les montants COD. Une relation `deliveryMission` a été ajoutée au modèle `CooperativeOrder` pour charger ce suivi efficacement.

## Limites de validation

Les modifications ont été poussées sur GitHub. Les tests PHPUnit, Pint et l'inspection navigateur/Laragon n'ont pas été exécutés à distance. À vérifier localement : pagination des deux listes, liens vers le détail, statuts sans mission, commandes partiellement livrées et événements transporteur les plus récents.


## Vue centrale de tous les statuts

La section de suivi séparée a été remplacée par un centre de pilotage unifié. Les tuiles et filtres couvrent tous les statuts de sous-commande (`awaiting_cooperative`, `confirmed`, `refused`, `expired`, `preparing`, `ready_for_shipment`, `shipped`, `delivered`, `returned`, `cancelled`) ainsi que tous les statuts de commande principale (`awaiting_cooperatives`, `partially_confirmed`, `confirmed`, `partially_refused`, `refused`, `preparing`, `partially_shipped`, `shipped`, `completed`, `partially_cancelled`, `cancelled`). Les statuts parent sont lus depuis l’agrégat métier Orders, pas reconstitués arbitrairement dans la vue.

Deux tableaux organisés sont disponibles : commande principale avec son statut réel et le détail de ses statuts coopératifs ; sous-commandes avec statut Orders, étape Delivery, dernier événement et lien vers l’historique. Les filtres sont indépendants et conservent leur sélection dans l’URL.
