# Audit de collation — classe 8 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : scan PCSC transmis dans la conversation
- Titre IV : pages imprimées 191 à 192
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_8.csv`
- État : **TRANSCRIPTION DU TITRE IV RECONSTRUITE — Titre V à collationner**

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

**Titre IV : transcription reconstruite. Classe 8 : NON VALIDÉE avant collation du Titre V, du modèle simplifié, des correspondances aux états de synthèse et des règles de calcul.**
