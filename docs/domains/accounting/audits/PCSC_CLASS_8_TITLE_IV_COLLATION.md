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

Les comptes de classe 8 sont des soldes/intermédiaires de gestion. Ils ne doivent pas être traités comme des comptes de vente ou d'encaissement. Leur calcul dépend des comptes des classes 6 et 7 et des règles de regroupement, de clôture et de présentation du PCSC. Aucune formule de calcul ni écriture de clôture n'est activée sur la seule base du Titre IV.

## Modèle simplifié

Le cadre simplifié doit être étudié séparément. Il ne faut pas supposer que les comptes de résultats simplifiés sont obtenus en tronquant les codes du modèle normal.

## Verdict

**Les 26 lignes normales (p.190–191), les 26 lignes simplifiées (p.209–210) et les règles Titre V R8-01 à R8-10 (p.294–296) sont collationnées. Le rapprochement est documenté ; tests techniques, moteur de calcul et approbation comptable restent à valider.**
