# Audit de collation — classe 5 PCSC (modèle normal)

- Branche : `feature/Marketplace`
- Source : PDF complet transmis dans la conversation, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Titre IV : pages imprimées 176–177
- CSV : `docs/domains/accounting/data/pcsc_candidate_class_5.csv`
- État : **TITRE IV NORMAL + SIMPLIFIÉ ET TITRE V COLLATIONNÉS — APPROBATION COMPTABLE EN ATTENTE**

## Résultat

Le CSV contient 33 lignes, hiérarchie comprise :
- 51 — Trésorerie actif : chèques et valeurs à encaisser (511), banques et organismes assimilés débiteurs (514), caisses et régies (516).
- 55 — Trésorerie passif : crédits d'escompte (552), crédits de trésorerie (553), banques à soldes créditeurs (554).
- 59 — Provisions pour dépréciation des comptes de trésorerie (590).

Les subdivisions de chèques, effets et caisses sont conservées.

## Pagination

| Page imprimée | Contenu |
|---:|---|
| 176 | 511, 514 et 516 |
| 177 | 552, 553, 554 et 590 |

## Contrôles fonctionnels à préserver

- Séparer les banques à soldes débiteurs (514) des banques à soldes créditeurs (554).
- Distinguer chèques et effets en portefeuille, à encaisser ou à l'encaissement.
- Distinguer caisse centrale, succursale/agence A et succursale/agence B.
- Les comptes 59 sont correcteurs de valeur et ne sont pas des disponibilités.
- Ne pas déduire automatiquement le sens débit/crédit d'une banque à partir de son libellé sans appliquer les règles de fonctionnement du Titre V.

## Limites et verdict

Le Titre V, le modèle simplifié et les contrôles indépendants restent à effectuer. **Classe 5 : Titre IV reconstruit, classe non validée.** Aucun automatisme de rapprochement bancaire, caisse ou génération d'écriture ne doit être activé sur cette seule transcription.
