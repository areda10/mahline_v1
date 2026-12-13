# MAHLINE V1 — Gate de stabilisation et de gel de version

- Date : 8 décembre 2026
- Branche de travail : `feature/Marketplace`
- Cible : V1 Maroc
- Décision actuelle : **NON VALIDÉE POUR GEL / PRODUCTION**
- Portée : état vérifiable du code et conditions de sortie ; ce document ne remplace pas les spécifications métier par domaine.

## 1. Règle de stabilisation

La V1 est déclarée stable uniquement lorsque :
1. les contrats métier et les périmètres d'accès sont cohérents entre domaines ;
2. les parcours critiques sont couverts par des tests d'intégration ;
3. les suites Unit, Feature et Framework passent sur MySQL dans un environnement propre ;
4. les migrations s'exécutent depuis une base vide et une base déjà migrée sans divergence ;
5. les événements, files, planificateurs, notifications et documents sont vérifiés en conditions réelles ;
6. les trois langues FR/AR/EN et le RTL sont validés sur les écrans V1 ;
7. la configuration de production, les sauvegardes, les journaux et les procédures de reprise sont documentés ;
8. les limites V1/V2 sont explicites et aucun bouton ou statut ne laisse croire qu'une fonction V2 est disponible.

Aucune validation ne doit être déduite de la seule présence d'une classe, d'une route, d'un statut, d'un événement ou d'une vue.

## 2. Socle métier V1 à geler

| Domaine | Responsabilité V1 | Condition de sortie |
|---|---|---|
| Identity / Authorization | Connexion, sessions, rôles, périmètres, affectations, sécurité client | Matrice des rôles vérifiée sur routes, contrôleurs, vues et tests |
| Cooperatives | Fiche coopérative, activation, paramètres et périmètre | Création/validation Root et séparation des données vérifiées |
| Localization | Adresses et locales FR/AR/EN | Formats, validation, fuseaux et RTL vérifiés |
| Products / Catalog / Categories | Produits, variantes, unités, catalogue et publication | Prix/snapshots et droits de modification cohérents |
| Inventory | Stock unitaire, mouvements, réservations, quarantaines | Quantités entières, idempotence, rollback et audit des mouvements vérifiés |
| Sales | Panier, panier direct, fusion invité, checkout | Idempotence, validation prix/stock/adresse et contrat vers Orders vérifiés |
| Orders | Commande parent, sous-commandes, décisions, annulations, statuts | Machine à états, concurrence, historique et agrégats vérifiés |
| Delivery | Mission globale, affectation, prise en charge, livraison et COD collecté | Affectation, transitions, preuve, reprise événementielle et droits transporteur vérifiés |
| Finance | Facture de sous-commande, notification et reçus COD | Accès, immutabilité, numérotation, montants et reprises vérifiés |
| Notifications | Centre, routage et préférences | Événements critiques livrés sans doublon et sans fuite inter-coopérative |
| Media / Audit | Fichiers privés, journaux et traçabilité | Accès privé, cache, conservation et audit vérifiés |

## 3. Contrats métier non négociables

- Les quantités de stock, panier et commande sont des **entiers strictement positifs**. Les saisies `1.0`, `1.000`, `1.5` et les floats sont refusés. Les colonnes DECIMAL historiques ne constituent pas une autorisation de fraction.
- Les valeurs de référence des unités suivent les règles validées dans le domaine Products ; elles ne doivent jamais être confondues avec les quantités de stock ou de panier.
- Sales possède le panier ; Orders possède la commande et son cycle de vie ; Inventory possède le stock et les réservations ; Delivery possède les missions ; Finance possède les factures et reçus.
- Le client ne voit que ses données ; cooperative_admin reste dans sa coopérative ; super_admin reste dans les coopératives affectées ; super_admin_root a le périmètre global ; le transporteur ne voit que ses missions.
- Le statut parent est agrégé à partir des sous-commandes ; les vues ne doivent pas inventer de transitions directes.
- Une fonction V2 non implémentée ne doit pas être présentée comme disponible en V1.

## 4. Corrections de stabilisation publiées récemment

- Orders : entrée de quantité entière stricte, DTO de checkout explicite et tests de rejet des notations décimales.
- Sales → Orders : normalisation des quantités stockées en DECIMAL vers une chaîne entière canonique avant l'appel inter-domaine.
- Orders → Delivery/Finance : snapshots logistiques limités aux lignes actives.
- Orders : disponibilité filtrée sur les lignes actives.
- Orders : escalades H+12/H+24 non marquées comme envoyées lorsqu'aucun destinataire éligible n'existe, afin de permettre la reprise.
- Orders : verrouillage Root harmonisé sous-commandes triées puis commande parent, aligné sur les workflows client et coopératif.
- Delivery : PDF de bon de livraison limité au transporteur de la mission et à une mission livrée ; événement COD Root sans dispatch en double.
- Inventory : suite de quarantaine déclarée verte par l'utilisateur après correction du test de consommation.
- CI : les suites Unit et Framework complètes sont désormais ajoutées au workflow de qualité, en plus des suites Feature déjà configurées.

Les commits de code et les détails sont consignés dans les audits par domaine et dans l'historique de `feature/Marketplace`.

## 5. Bloquants / validations encore nécessaires

### P0 — avant gel V1

- [ ] Exécuter les suites Unit, Feature et Framework sur MySQL propre ; conserver les logs complets et corriger chaque régression.
- [ ] Exécuter les migrations depuis une base vide, puis vérifier `migrate:status` et l'absence de migrations concurrentes ou dupliquées.
- [ ] Valider ensemble les suites Sales, Orders, Inventory, Delivery et Finance, pas uniquement séparément.
- [ ] Ajouter/exécuter un test MySQL multi-connexion pour l'idempotence concurrente du checkout Sales/Orders ; une collision de clé unique doit relire et retourner le résultat existant ou rejeter proprement le hash divergent.
- [ ] Décider du contrat de `acceptedInventoryFingerprint` : le champ est transmis mais son usage effectif dans Orders n'est pas établi. Le supprimer s'il est inutile ou l'implémenter et le tester ; ne pas le présenter comme une garantie de stock.
- [ ] Ajouter un outbox durable pour l'émission COD Delivery → Finance, ou définir et tester un mécanisme de replay supervisé avec alerte et reprise.
- [ ] Rendre le dispatch email facture récupérable si l'enqueue échoue après insertion du marqueur ; le marqueur actuel peut empêcher un nouvel essai.
- [ ] Retirer les écritures de réconciliation du GET client Finance ou déplacer le backfill vers une commande/job idempotent.
- [ ] Tester la matrice des statuts agrégés parent avec les combinaisons mixtes (livré/refusé, expédié/annulé, préparation/expiration, tout annulé).
- [ ] Vérifier qu'une annulation après facture émise ne modifie jamais le document ; formaliser l'absence d'avoir/remboursement en V1.
- [ ] Vérifier le traitement fiscal : les snapshots de taxe actuellement à zéro ne constituent pas un calcul TVA. La politique fiscale V1 doit être explicitement validée avant émission de factures en production.
- [ ] Exécuter une recette manuelle FR/AR/EN, RTL arabe, parcours mobile et desktop pour chaque rôle.
- [ ] Vérifier les tâches planifiées réellement actives en production (scheduler/cron), les workers de queue, les retries et les alertes ; la présence d'une commande planifiée dans le code ne prouve pas son exécution.

### P1 — à fermer avant exploitation commerciale élargie

- [ ] Ajouter des tests de concurrence réels pour les transitions de commande, réservations, annulations et séquences de factures.
- [ ] Définir rétention et purge des paniers expirés et tentatives Sales.
- [ ] Définir la reprise des notifications/événements critiques et les alertes en cas d'échec.
- [ ] Formaliser les procédures de sauvegarde/restauration MySQL, fichiers Media, vérification d'intégrité et exercice de restauration.
- [ ] Vérifier la configuration de production : `APP_DEBUG=false`, secrets, HTTPS, stockage privé, cache, session, mail, queue, scheduler, logs et sauvegardes externes.
- [ ] Vérifier les en-têtes HTTP, rate limits, politiques d'accès, liens de téléchargement et absence de données sensibles dans les logs.

## 6. Fonctions explicitement hors périmètre V1 / à planifier V2

- Propositions de remplacement/réduction avec réponse client : le modèle ne prouve pas l'existence d'un workflow complet.
- Retours, litiges, refus de livraison, remboursements, avoirs et reversements.
- Paiement en ligne et passerelle bancaire.
- Comptabilité générale en partie double, rapprochement bancaire et rapprochement COD complet.
- Commissions, paiements coopératives et gestion avancée des créances.
- Outbox généralisé et supervision événementielle complète si non livré dans la phase de stabilisation.
- Antivirus Media et traitements avancés de fichiers si reportés.
- Sélection libre du transporteur par la coopérative ; V1 conserve le transporteur global automatique.

## 7. Règle de décision finale

La V1 ne passe à **STABLE** que lorsque toutes les cases P0 sont closes, que les suites complètes sont vertes sur la branche cible, que la recette des rôles et des langues est signée et que les opérations de production sont prêtes.

Le statut reste **EN STABILISATION** tant que des validations locales ou opérationnelles sont manquantes. Aucun merge vers `main` n'est effectué par cette procédure.


## Addendum — contrôle de l'isolation PHPUnit — 10 décembre 2026

- [x] Verrouiller les paramètres de connexion de test dans `phpunit.xml` : `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_URL` utilisent maintenant `force="true"`. La base ciblée est donc `mahline_test` même si le processus local possède des variables concurrentes. Le mot de passe reste fourni par l'environnement (CI) ou la configuration locale.
- [ ] Confirmer par les suites CI que les tests Unit, Feature et Framework passent après cette correction.
- [ ] Refaire la vérification MySQL vierge/rollback et conserver les logs ; le verrouillage de l'environnement PHPUnit ne prouve pas à lui seul l'intégrité des migrations.

La correction est commitée sur `feature/Marketplace`. La V1 reste **NON VALIDÉE POUR GEL / PRODUCTION** jusqu'à fermeture des autres points P0 et recette opérationnelle.