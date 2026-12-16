# Audit de collation — classe 7 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : scan PCSC transmis dans la conversation
- Titre IV : pages imprimées 186 à 190
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_7.csv`
- État : **TRANSCRIPTION DU TITRE IV RECONSTRUITE — TITRE V À COLlationner**

## Résultat

Le CSV contient 160 lignes de hiérarchie et de comptes candidats. Il couvre :
- 71 — Produits d'exploitation : ventes de marchandises, ventes de biens et services, variations de stocks, immobilisations produites, subventions d'exploitation, autres produits et reprises/transferts.
- 73 — Produits financiers : revenus de participations, gains de change, intérêts et autres produits financiers, reprises financières.
- 75 — Produits non courants : cessions d'immobilisations, subventions d'équilibre, reprises sur subventions d'investissement, autres produits non courants et reprises/transferts.

Les comptes 716 et 718 sont bien présents dans le Titre IV du PCSC consulté. Leur présence n'est donc pas déduite du PCGE.

## Pagination

| Page imprimée | Contenu |
|---:|---|
| 186 | 711 et début 712 |
| 187 | Fin 712, 713, 714, 716 |
| 188 | 718, 719, 732, 733 |
| 189 | 738, 739, 751, 756 |
| 190 | 757, 758, 759 |

## Anomalies à vérifier visuellement

- Une ligne OCR du Titre V / Titre IV semble lire `71967` pour les transferts de charges du personnel, alors que la série des subdivisions 7197 et la structure attendue peuvent faire penser à `71977`. Le CSV provisoire retient `71977`, mais cette lecture n'est pas certifiée : comparer le glyphe sur la page image avant publication.
- Le libellé exact de certaines abréviations (« PC », « RAE », « RNC », « TCE ») est conservé en version développée dans le CSV lorsque la lecture est suffisamment claire ; les intitulés abrégés doivent être comparés à l'image avant certification.

## Limites et verdict

Le Titre V, le modèle simplifié et les contrôles indépendants restent à effectuer. **Classe 7 : Titre IV reconstitué, classe non validée.** Les comptes 7 ne doivent pas déclencher automatiquement des écritures de vente, de subvention ou de clôture avant validation des règles de fonctionnement.
