# Implémentation — destinations EBE/IBE de la classe 8

Date : 22 décembre 2026  
Branche : `feature/Marketplace`

## Source de référence dans le dépôt

Les transcriptions PCSC de classe 8 distinguent :
- `8171` — Excédent brut d'exploitation (créditeur) ;
- `8179` — Insuffisance brute d'exploitation (débiteur).

Cette distinction apparaît dans le catalogue normal `pcsc_candidate_class_8.csv` et dans le Titre IV simplifié `pcsc_class_8_simplified_title_iv.csv`. Les deux modèles conservent donc les mêmes comptes de destination, avec le même sens économique.

## Changement réalisé

`PcscManagementStatementsService` réutilise désormais le montant EBE/IBE signé calculé par `PcscEsgCalculator`, puis expose dans le résultat de classe 8 :
- `8171` avec le montant positif lorsque l'EBE est excédentaire ;
- `8179` avec la valeur absolue lorsque l'IBE est déficitaire ;
- aucune destination 8171/8179 lorsque le résultat est nul ;
- `ebe_ibe_classification` (`excedent`, `insuffisance`, `zero`).

Le montant EBE/IBE signé original reste conservé dans `esg.ebe_ibe`. Les comptes 8171/8179 sont des destinations de présentation et ne sont pas ajoutés une seconde fois au résultat après impôts 8800. Aucun journal, mouvement ou écriture n'est créé.

## Tests ajoutés

`PcscManagementStatementsServiceTest` couvre les trois cas : excédent, insuffisance et zéro, en plus des tests d'orchestration existants.

## Limites

Cette intégration ne remplace pas une validation réglementaire indépendante de l'ensemble des états PCSC. Les transcriptions source du dépôt et les mappings doivent encore faire l'objet de la revue globale et de la certification documentaire prévues dans l'audit comptable.
