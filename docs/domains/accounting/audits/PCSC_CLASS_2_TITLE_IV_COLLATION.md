# Classe 2 — collation Titre IV : arbitrage du compte 24813

- Branche : `feature/Marketplace`
- Source : scan PCSC de 302 pages fourni dans la conversation.
- Page contrôlée : page imprimée 163 (page numérique 155 du PDF de travail).
- Modèle : normal.

## Constat visuel

Sous le poste `248 — AUTRES CRÉANCES FINANCIÈRES`, la page imprime :

| Code | Libellé lu sur le scan |
|---|---|
| 2481 | Titres immobilisés (droits de créance) |
| 24811 | Obligations |
| 24813 | Aucun libellé imprimé visible après le code |
| 24818 | Bons divers |

Le rattachement hiérarchique de 24813 au compte 2481 est confirmé par sa position dans la liste.

## Décision de rapprochement

Le libellé `Bons d'équipement` est retenu pour 24813 comme libellé de rapprochement hérité du CGNC, conformément à l'arbitrage communiqué pour le référentiel MAHLINE. Il ne doit pas être présenté comme un libellé littéralement imprimé dans le PCSC scanné.

Dans `data/pcsc_candidate_class_2.csv`, la ligne 24813 porte le statut `CROSSWALK_LABEL_FROM_CGNC_NOT_PRINTED_IN_PCSC_SCAN` et précise la provenance dans la note.

## Contrôles à conserver

- code 24813 conservé comme chaîne ;
- parent 2481 conservé ;
- voisinage 24811 / 24818 conservé ;
- source PCSC et libellé de rapprochement distingués ;
- pas de fusion avec 24818 « Bons divers ».

**Statut :** anomalie de libellé résolue par rapprochement documentaire, mais le libellé n'est pas une lecture littérale du scan PCSC. La validation réglementaire finale reste soumise à la source institutionnelle authentifiée et à une revue comptable.

## 5. Libellé opérationnel non vide — sans altérer la source

L'arbitrage MAHLINE retient un libellé d'affichage opérationnel non vide pour éviter qu'un compte exploitable apparaisse sans désignation dans les journaux, balances ou états :

`[Libellé absent du PCSC] Bons d'équipement (rapprochement CGNC)`.

Cette valeur est exclusivement un libellé opérationnel de rapprochement. La transcription officielle conserve le libellé source vide pour 24813, conformément au scan. Le compte n'est donc ni masqué ni renommé dans la source. Le mapping est enregistré dans `data/pcsc_reconciliation_operational_mappings.csv` avec la provenance et le statut explicites.

L'application doit distinguer au minimum `label_source_pcsc` (vide pour ce cas) et `display_label_fr` (non vide). Il ne faut pas remplacer le premier par le second lors d'un export de conformité.
