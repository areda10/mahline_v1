# Audit de collation — classe 8 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : PDF de travail complet, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Titre IV : pages imprimées 190 à 191 (pages numériques 182 à 183 du PDF)
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_8.csv`
- État : **TITRE IV NORMAL ET SIMPLIFIÉ + TITRE V COLLATIONNÉS — TESTS ET APPROBATION COMPTABLE EN ATTENTE**

## Résultat

Le CSV contient 26 lignes :
- 81 — Résultat d'exploitation : résultat d'exploitation, marge brute, valeur ajoutée et excédent/insuffisance brut(e) d'exploitation.
- 83 — Résultat financier.
- 84 — Résultat courant.
- 85 — Résultat non courant.
- 86 — Résultat avant impôts.
- 88 — Résultat après impôts.

Les comptes terminaux 8100, 8110, 8140, 8171, 8179, 8300, 8400, 8500, 8600 et 8800 sont séparés des rubriques et postes.

## Limites fonctionnelles

Les comptes de classe 8 sont des soldes/intermédiaires de gestion, pas des comptes de vente ou d'encaissement. Les formules de calcul et l'ordre de clôture ont été collationnés au Titre V (p.294–296). `PcscResultCalculator` implémente désormais les soldes 8100, 8300, 8400, 8500, 8600 et 8800, ainsi que le calcul facultatif 8110. Il retourne 1191 ou 1199 selon le signe du résultat, sans créer ni poster d'écriture. Les indicateurs 8140 et 8171/8179 sont couverts par `PcscValueAddedCalculator` et `PcscEsgCalculator`. Le workflow d'écriture de clôture, l'approbation comptable et l'affectation juridique du résultat restent à valider.

## Modèle simplifié

Le modèle simplifié a été collationné dans un fichier séparé. Les deux modèles ont les mêmes 26 codes et parents ; seul le libellé du regroupement 817 diffère. Voir le rapprochement normal/simplifié.

## Verdict

**Les 26 lignes normales (p.190–191), les 26 lignes simplifiées (p.209–210) et les règles Titre V R8-01 à R8-10 (p.294–296) sont collationnées. Le moteur de calcul pur est implémenté ; tests CI et approbation comptable indépendante restent à réussir. Aucune écriture de clôture n'est automatisée.**
