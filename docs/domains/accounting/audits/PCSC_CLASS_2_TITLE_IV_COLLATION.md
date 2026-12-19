# Classe 2 — collation Titre IV : arbitrage du compte 24813

- Branche : `feature/Marketplace`
- Source : PDF complet transmis dans la conversation, 302 pages ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`.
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


## 10. Collation visuelle complète du Titre IV — classe 2

Le PDF fourni a été rendu et contrôlé visuellement, en distinguant pagination numérique et pagination imprimée.

### Modèle normal — pages imprimées 161 à 166

Pages PDF 153 à 158 du fichier fourni :
- p.161 : comptes 2, 21, 211, 212, 213 et début des incorporelles jusqu'à 2220 ;
- p.162 : 223/2230, 228/2285, immobilisations corporelles 231 à 234 ;
- p.163 : 235, 238, 239, rubrique 24/25, prêts, autres créances financières jusqu'à 24818 ;
- p.164 : 2483 à 2588, écarts de conversion, début des amortissements jusqu'à 28118 ;
- p.165 : 2812 à 28355 ;
- p.166 : suite des amortissements corporels et provisions 29.

Les 154 lignes du CSV normal ont été contrôlées contre ces pages. Les numéros de page source ont été corrigés selon le pied de page imprimé (les valeurs antérieures étaient décalées sur plusieurs groupes). Tous les codes ont été affectés à une page imprimée contrôlée. Le compte 24813 reste vide en libellé source à la p.163.

### Modèle simplifié — pages imprimées 196 à 198

Pages PDF 187 à 189 :
- p.196 : classe 2, non-valeurs, incorporelles, début des corporelles et écart de conversion facultatif ;
- p.197 : suite des corporelles, immobilisations financières, amortissements ;
- p.198 : provisions pour dépréciation.

Les 49 lignes du CSV simplifié ont été contrôlées visuellement ; leur statut est passé à `VERIFIED_VISUALLY_TITLE_IV_SIMPLIFIED_PAGES_196_198`.

### Anomalies / décisions

- La nomenclature simplifiée est bien distincte du modèle normal : les comptes 2101/2102/2103, 2230, 2270, 2310, 2320, 2330, 2340, 237x, 2400, 2810, 2823/2827, 2831–2837 et 2940 ne doivent pas être remplacés par des comptes normaux.
- Le modèle simplifié ne détaille pas les postes du modèle normal au même niveau ; cette différence est voulue et doit être conservée.
- Le code 24813 du modèle normal est imprimé sans libellé ; aucun équivalent ne doit être inventé dans la transcription PCSC.
- La collation Titre IV de la classe 2 est désormais **VERIFIED VISUALLY** pour les deux modèles. Cela ne vaut pas encore validation des règles Titre V, des écritures, de l'intégration ni de la revue professionnelle.


## 11. Contrôle visuel détaillé du Titre V — classe 2 (pages imprimées 225 à 239)

Les 15 pages du Titre V ont été rendues et examinées visuellement (PDF numérique 216–230). Les règles R2-07 à R2-26 ont été ajoutées au registre structuré.

- p.225 : durée supérieure à 12 mois en principe ; corrections de valeur 28/29 ; maintien des actifs totalement amortis tant qu'ils existent (sauf non-valeurs) ; sortie simultanée du coût, amortissements et provisions ; immobilisation reçue gratuitement à valeur actuelle contre 1311.
- p.226 : frais préliminaires ; 2116/2117 limités aux activités nouvelles ou perfectionnements susceptibles de bénéficier à plus d'un exercice ; 2121 exclut transport, installation et montage, inclus dans le coût d'entrée.
- p.227 : calcul de 2130 ; cession d'incorporels via 6512/7512 et 3481 ou trésorerie ; R&D propre uniquement, commandes de tiers exclues.
- p.228 : critères R&D et contrepartie 7142 ; limite de valeur d'un brevet issu de R&D ; interdiction de propriété du fonds commercial mais possibilité d'acquérir certains droits incorporels.
- p.229 : 2285 ; coût d'entrée des corporels ; cession corporels via 6513/7513 et 3481 ou trésorerie.
- p.230–233 : terrains, constructions, installations, matériel, informatique, mobilier, cheptel, plantations ; avances 2397 ; production propre créditée à 7143.
- p.234–235 : 2411 salarié contre 2415 adhérent ; 2481/2483/2486 ; participation coopérative 2511 ; cession titres via 6514/7514.
- p.236 : 2710/2720 contrepassés à l'ouverture ; amortissement des non-valeurs, cinq exercices au maximum.
- p.237–238 : dotations 6191/6391/6591, 6192/6591, 6193/6591 ; traitement des R&D échouées, marques, brevets, terrains de gisements et plantations.
- p.239 : provisions 29 ; dotations 6194/6392/6596 ; reprises 7194/7392/7596 ; provision soldée à la sortie.

### Divergence source à bloquer — 2515 / 2518

Le Titre IV normal p.164 imprime 2515 — Autres titres de participation. Le Titre V p.235 décrit 2518 — Autres titres de participation. Les deux lectures sont conservées dans leurs couches respectives. Aucun mapping opérationnel ni posting ne doit arbitrer cette divergence sans décision écrite du responsable comptable et validation juridique/réglementaire.

### Réserves juridiques — R&D et fonds commercial

Les critères techniques R&D sont transcrits, mais les objectifs du projet cités renvoient à la loi 24-83. La compatibilité avec la loi 112-12 doit être validée avant activation. Pour 2230, distinguer propriété d'un fonds commercial et acquisition de droits incorporels distincts ; aucune écriture automatique sans qualification juridique.

**Statut classe 2 :** Titre IV normal/simplifié et Titre V vérifiés visuellement ; restent la validation professionnelle, la résolution 2515/2518, la validation juridique 2210/223, l'implémentation, les tests et contrôles de clôture.


## 12. Hypothèse métier complémentaire sur 2515 / 2518 — non prouvée

Le retour métier propose que le doublon « Autres titres de participation » soit une coquille de duplication de mise en page : le code terminal 8 serait résiduel et le libellé 2515 aurait été écrasé. Il évoque comme possibilité une catégorie de participations dans d'autres organismes coopératifs ou mutualistes/financiers.

Cette explication est cohérente comme hypothèse de travail, mais elle n'est pas démontrée par les deux pages PCSC examinées. En l'absence de brouillon officiel, erratum, circulaire ou confirmation institutionnelle, MAHLINE ne doit pas inventer le libellé de 2515 ni le présenter comme officiel. Décision conservatoire :
- conserver la transcription Titre IV : 2515 — « Autres titres de participation » ;
- conserver séparément la règle Titre V qui vise 2518 sous le même libellé ;
- conserver l'hypothèse dans le registre d'anomalies, avec statut non résolu ;
- ne pas activer de mapping ni d'écriture automatique entre 2515 et 2518 avant arbitrage écrit.

### Contrainte de données

Ne jamais imposer une unicité sur `label_fr` seul. L'identité normative doit s'appuyer sur le code et le modèle (et, dans la couche de transcription brute, sur un identifiant d'occurrence/source afin de tolérer les duplications documentaires). L'unicité `(model, code)` ne convient qu'au catalogue opérationnel après résolution des doublons source, notamment 1169 en classe 1 simplifiée. Les libellés peuvent être identiques entre codes, niveaux ou occurrences.
