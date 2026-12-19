# Collation PCSC — Classe 8, modèle simplifié (Titre IV)

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Source : PDF de travail complet, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Pages imprimées : **209–210** (pages numériques 200–201 du PDF)
- Modèle : **simplifié**, distinct du modèle normal
- Statut : **TITRE IV SIMPLIFIÉ ET TITRE V COLLATIONNÉS — TESTS ET APPROBATION COMPTABLE EN ATTENTE**

## Résultat

Le fichier `data/pcsc_class_8_simplified_title_iv.csv` contient **26 lignes**, hiérarchie comprise, selon le schéma standard à 11 colonnes.

| Rubrique | Subdivisions transcrites |
|---|---|
| 81 — Résultat d'exploitation | 810/8100, 811/8110, 814/8140, 817/8171 et 8179 |
| 83 — Résultat financier | 830/8300 |
| 84 — Résultat courant | 840/8400 |
| 85 — Résultat non courant | 850/8500 |
| 86 — Résultat avant impôts | 860/8600 |
| 88 — Résultat après impôts | 880/8800 |

## Contrôle de la source

Les pages 209 et 210 du scan ont été lues visuellement. Les codes 8171 (« Excédent brut d'exploitation (créditeur) ») et 8179 (« Insuffisance brute d'exploitation (débiteur) ») sont conservés comme deux comptes distincts. Les six rubriques de résultat du tableau introductif sont reprises sans créer de rubriques 82 ou 87 absentes de la page.

## Limites

Les règles de calcul, l'ordre de solde, le caractère facultatif des postes et les écritures de clôture sont désormais collationnés au Titre V (p.294–296). Le rapprochement normal/simplifié est documenté : mêmes 26 codes et parents, seul le libellé du regroupement 817 diffère. Le moteur pur `PcscResultCalculator` est implémenté pour 8100/8300/8400/8500/8600/8800 et 8110 facultatif ; il ne poste aucune écriture. Les indicateurs 8140 et 8171/8179 relèvent des calculateurs spécialisés. La validation CI reste à effectuer.

**Décision :** les 26 lignes simplifiées sont collationnées visuellement sur les pages 209–210 ; le Titre V est également collationné. Le moteur de calcul pur est implémenté ; tests CI et approbation comptable indépendante restent requis. L'écriture de clôture et l'affectation du résultat ne sont pas automatisées.
