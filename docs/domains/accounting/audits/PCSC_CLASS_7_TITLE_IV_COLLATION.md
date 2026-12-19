# Audit de collation — classe 7 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Titre IV : pages imprimées 185 à 189 (pages numériques 177 à 181 du PDF)
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_7.csv`
- Source : PDF de travail complet, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- État : **TITRE IV NORMAL + SIMPLIFIÉ ET TITRE V COLLATIONNÉS — RAPPROCHEMENT ET SIGN-OFF COMPTABLE À TERMINER**

## Résultat

Le CSV contient 160 lignes de hiérarchie et de comptes candidats. Il couvre :
- 71 — Produits d'exploitation : ventes de marchandises, ventes de biens et services, variations de stocks, immobilisations produites, subventions d'exploitation, autres produits et reprises/transferts.
- 73 — Produits financiers : revenus de participations, gains de change, intérêts et autres produits financiers, reprises financières.
- 75 — Produits non courants : cessions d'immobilisations, subventions d'équilibre, reprises sur subventions d'investissement, autres produits non courants et reprises/transferts.

Les comptes 716 et 718 sont bien présents dans le Titre IV du PCSC consulté. Leur présence n'est donc pas déduite du PCGE.

## Pagination

| Page imprimée | Contenu |
|---:|---|
| 185 | 711 et début 712 |
| 186 | Fin 712, 713, 714, 716 |
| 187 | 718, 719, 732, 733 |
| 188 | 738, 739, 751, 756 |
| 189 | 757, 758, 759 |

## Corrections après collation visuelle

- La page imprimée 187 confirme **71967 — TCE. charges du personnel** (point après `TCE`) ; le candidat 71977 était erroné. Aucun code 71977 n'est déduit du compte générique 7197 du Titre V.
- Les libellés source des comptes 7512/7513/7514/7518 sont les abréviations **PC** ; 75911/75912/75913 conservent **RAE** ; 75962/75963 conservent **RNC**. Les développements sont placés séparément dans les mappings opérationnels.
- Les graphies non accentuées des intitulés en capitales, « Etudes » (71242/71252) et « plus values » (75942) sont reproduites telles qu'imprimées.

## Limites et verdict

Le Titre IV normal (160 lignes, p.185–189), le Titre IV simplifié (51 lignes, p.207–208) et le Titre V (p.283–293, règles R7-01 à R7-15) sont collationnés visuellement. Le rapprochement fonctionnel normal/simplifié est documenté dans le registre dédié ; les tests automatisés et les contrôles techniques indépendants restent à effectuer. **Classe 7 : source collationnée, validation globale et approbation comptable encore requises.**
