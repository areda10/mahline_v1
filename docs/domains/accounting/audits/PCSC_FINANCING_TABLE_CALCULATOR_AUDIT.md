# Audit — calculateur initial du tableau de financement PCSC

## Référence normative examinée

Plan comptable spécifique aux coopératives (PCSC), arrêté du ministre de l'Économie, des Finances, de la Privatisation et du Tourisme n° 441-01 du 2 hija 1421 (26 février 2001), Bulletin officiel n° 4888 du 5 avril 2001.

La section « VI — Tableau de financement » décrit :
- la synthèse des masses du bilan : fonds de roulement fonctionnel (FRF), besoin de financement global (BFG) et trésorerie nette (TN) ;
- l'identité de contrôle : FRF - BFG = TN (équivalente à FRF - BFG - TN = 0) ;
- le tableau des emplois et ressources : flux stables d'une part, variations nettes du BFG et de la trésorerie d'autre part ;
- la règle de classement des variations : hausse du FRF = ressource et baisse = emploi ; hausse du BFG = emploi et baisse = ressource ; hausse de la trésorerie nette = emploi et baisse = ressource ;
- le contrôle horizontal : variation FRF - variation BFG = variation TN ;
- la séparation des flux stables bruts et des variations nettes de bilan pour le BFG et la trésorerie ;
- l'égalité finale entre le total des ressources et le total des emplois.

## Portée technique livrée

Fichier : `PcscFinancingTableCalculator.php`.

Le calculateur pur reçoit deux périodes et six masses fonctionnelles explicites par période :
- financement permanent ;
- actif immobilisé ;
- actif circulant hors trésorerie ;
- passif circulant hors trésorerie ;
- trésorerie-actif ;
- trésorerie-passif.

Il calcule :
- FRF = financement permanent - actif immobilisé ;
- BFG = actif circulant hors trésorerie - passif circulant hors trésorerie ;
- TN = trésorerie-actif - trésorerie-passif ;
- les variations N - N-1 ;
- les ressources et emplois liés aux variations du BFG et de la trésorerie ;
- les totaux du tableau des emplois et ressources et leur rapprochement.

Les flux stables (autofinancement, cessions, apports, nouveaux emprunts, investissements, remboursements, distributions, etc.) sont fournis sous forme de lignes explicites et positives. Aucun classement n'est déduit des préfixes de comptes.

## Contrôles et audit numérique

- Coopérative et devise identiques entre périodes.
- Périodes valides, chronologiques et non chevauchantes.
- Présence des six masses fonctionnelles pour chaque période.
- Montants décimaux en chaînes, au plus 13 chiffres entiers et 2 décimales.
- Calculs en centimes entiers, sans flottants.
- Rejet des masses négatives, des lignes négatives, des codes de flux dupliqués et des identités FRF/BFG/TN non équilibrées.
- Calcul du rapprochement final sans créer ni poster d'écriture.

## Limites explicites — calculateur non réglementaire complet

Cette livraison n'est pas encore un générateur PCSC complet :
- les masses fonctionnelles doivent être produites par un futur mapping réglementaire approuvé et rattaché à la version du plan comptable ;
- les flux stables sont encore fournis explicitement, ils ne sont pas extraits du grand livre ;
- la CAF et l'autofinancement ne sont pas encore calculés dans ce module ni automatiquement repris de l'ESG ;
- les neutralisations des virements internes, écarts de conversion et mouvements sans flux ne sont pas implémentées ;
- le comparatif des colonnes d'exercice précédent doit respecter les retraitements et règles de continuité des méthodes ;
- aucune validation réglementaire ou certification comptable n'est revendiquée.

Le calculateur retourne `is_reconciled=false` si les flux stables fournis ne permettent pas de rapprocher les variations fonctionnelles. Il ne force jamais artificiellement l'équilibre.

## Tests

```bash
php artisan test --filter=PcscFinancingTableCalculatorTest
```

Les tests couvrent les calculs FRF/BFG/TN, les variations ressources/emplois, le rapprochement, les périodes incompatibles, les masses non équilibrées et les flux dupliqués.


## Correctif d'audit — scénario de variation incohérent

Le test initial « baisse du BFG et baisse de la trésorerie nette avec FRF constant » était mathématiquement impossible au regard de FRF - BFG = TN. Il fournissait notamment FRF = 400, BFG = 150 et TN = 350, alors que la trésorerie nette cohérente devait être 250.

Le scénario a été remplacé par un jeu de données cohérent :
- N-1 : FRF 400, BFG 150, TN 250 ;
- N : FRF 400, BFG 100, TN 300 ;
- variation BFG : -50 (ressource) ;
- variation TN : +50 (emploi) ;
- variation FRF : 0 ;
- les variations s'équilibrent sans flux stable supplémentaire.

Un test distinct vérifie qu'un flux stable absent ou insuffisant produit `is_reconciled=false`, sans ajustement artificiel. Le calculateur conserve donc le contrôle strict ; seule la fixture contradictoire a été corrigée.

Référence de formule et de classement : Code général de normalisation comptable, section « Tableau de financement », accessible notamment via le Conseil régional de l'Ordre des experts-comptables de Casablanca : https://oec-casablanca.ma/img/uploads/Code_general_de_la_normalisation_comptable.pdf (voir également la présentation du tableau de financement dans le PCSC des coopératives).
