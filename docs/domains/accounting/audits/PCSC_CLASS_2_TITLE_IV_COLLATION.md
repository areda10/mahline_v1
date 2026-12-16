# Audit de collation — classe 2 PCSC (modèle normal)

## Source
- Arrêté ODCO n° 441-01 et annexe PCSC, confrontés au scan transmis.
- Titre IV, pages imprimées 162 à 167 (pages numériques 153 à 158).
- Fichier : `docs/domains/accounting/data/pcsc_candidate_class_2.csv`
- Lignes : 154.

## Périmètre nomenclature
- 21 — Immobilisations en non-valeurs.
- 22 — Immobilisations incorporelles.
- 23 — Immobilisations corporelles.
- 24/25 — Immobilisations financières.
- 27 — Écarts de conversion actif.
- 28 — Amortissements des immobilisations.
- 29 — Provisions pour dépréciation des immobilisations.

## Points de contrôle particuliers
- Les comptes 231 à 235 sont des postes de regroupement ; les comptes détaillés sont leurs subdivisions.
- Le scan distingue 2511 « Titres de participation à des organismes coopératifs » et 2515 « Autres titres de participation ».
- Le code 24813 est visible dans la liste mais son libellé n'est pas lisible dans l'extraction disponible : il doit rester à contrôler, sans inventer un intitulé.
- La rubrique 24/25 est une présentation de regroupement ; ne pas créer de compte imputable fictif pour la remplacer.
- Les comptes 28 et 29 portent respectivement les amortissements et provisions pour dépréciation ; leurs règles de calcul et de contrepartie ne sont pas déduites de la nomenclature.

## Contrôles structurels
- Doublons de codes : aucun.
- Parents manquants : aucun.
- Lignes : 154.

## Verdict
**Titre IV normal collationné comme candidat structuré, mais classe 2 NON VALIDÉE globalement.** Restent le modèle simplifié, le Titre V, la vérification visuelle des libellés OCR et les correspondances/contrôles indépendants. Aucun comportement comptable ne doit être activé à partir de ce seul fichier.
