# Registre des anomalies et arbitrages — PCSC

- Dépôt : areda10/mahline_v1
- Branche : feature/Marketplace
- Source de travail : PDF PCSC scanné, 302 pages
- Date des contrôles : 16 décembre 2026
- Version machine-readable : data/pcsc_anomaly_register.csv
- Principe : transcription littérale PCSC ≠ rapprochement opérationnel ≠ référentiel interne MAHLINE.

## 1. Résultats des contrôles visuels ciblés

| ID | Classe / modèle | Pages imprimées | Conclusion | Statut |
|---|---|---:|---|---|
| A00 | 0 | 152, 155 | Aucun tableau de classe 0 dans les tableaux Titre IV normal/simplifié contrôlés ; Titre V couvre les classes 1 à 8. | Hors nomenclature PCSC |
| A01 | 1 normal | 158, 218 | 1158 au Titre IV / référence 1155 au Titre V. | **OUVERTE — vérification croisée Titre V requise** |
| A02 | 1 simplifié | 194–195 | Double occurrence source de 1169 (Excédents / Déficits). | **ARBITRÉE — fiche maîtresse ; mapping opérationnel approuvé** |
| A03 | 2 normal | 163 | 24813 sans libellé PCSC. | Rapprochement documenté |
| A04 | 2 normal | 165 | 2832/2833 correctement alignés ; 28331–28338 sous 2833. | Risque OCR seulement |
| A05 | 3 normal | 169, 249 | Série 3461/3462/3463/3464/3467/3468 cohérente sur les pages examinées. | Inversion non confirmée |
| A06 | 4 normal | 173, 260 | 4465 = ristournes à payer ; 4464 = opérations faites en commun. | Inversion non confirmée |
| A07 | 4 simplifié | 201 | Le simplifié utilise réellement 447x ; le normal utilise 448x. | Codes propres aux modèles |
| A08 | 5 simplifié | 203 | 5141 et 5146 sont deux lignes distinctes. | Pas d'anomalie confirmée |
| A09 | 6 normal | 177 | 61211/61212 et autres subdivisions à cinq chiffres sont réelles. | Préserver les codes |
| A10 | 7 normal | 185 | Des subdivisions à cinq chiffres existent réellement sous 712. | Préserver les codes |
| A11 | 8 normal | 190 | 8100/8110/8140/8300/8400 coexistent avec 8171/8179. | Pas de padding |
| A12 | 9 | — | Pas de nomenclature obligatoire de classe 9 confirmée. | Analytique configurable |

Les numéros indiqués sont les numéros imprimés en pied de page, non les indices numériques du PDF.

## 2. Détails et décisions

### Classe 0 — exclusion du catalogue PCSC

Les tableaux récapitulatifs du Titre IV, page imprimée 152 (modèle normal) et page 155 (modèle simplifié), présentent les classes 1 à 5 et aucune classe 0. Les tableaux détaillés du Titre IV et le Titre V couvrent les classes 1 à 8. La proposition de comptes 01 à 08 n'est donc pas attestée comme nomenclature PCSC par le document contrôlé.

Le fichier historique pcsc_candidate_class_0.csv est requalifié comme cadre interne non normatif : model=internal, source_type=internal_user_defined_non_pcsc, validation_status=NON_NORMATIF_HORS_PC_SC ; aucune page ni URL PCSC n'est attribuée. Ses 37 lignes ne doivent pas être chargées dans le catalogue réglementaire.

La recommandation de stocker les codes comme chaînes reste correcte : un code tel que 011 ne doit jamais devenir 111 par conversion numérique. La syntaxe de contrainte doit être adaptée au moteur SQL ; la syntaxe PostgreSQL avec tilde n'est pas portable vers MySQL. Le trou 07 ne peut être qualifié d'anomalie PCSC puisque la classe 0 n'est pas publiée dans les tableaux contrôlés.

### Classe 2 — 2832 / 2833

La page imprimée 165 distingue 2832 — Amortissements des constructions et 2833 — Amortissements des installations techniques, matériel et outillage. Les subdivisions 28321, 28323, 28325, 28327 et 28328 sont sous 2832 ; 28331, 28332, 28333 et 28338 sont sous 2833. L'alignement est lisible sur le scan. Ne pas corriger le code ou le libellé sur la base d'un OCR isolé.

### Classe 3 — 346

La page imprimée 169 du Titre IV donne 3461, 3462, 3463, 3464, 3467 et 3468. La page imprimée 249 du Titre V reprend cette série et ses fonctions principales. Aucune inversion n'a été constatée sur les pages contrôlées.

### Classe 4 — 446 et 448/447

La page imprimée 173 du Titre IV normal et la page imprimée 260 du Titre V confirment 4465 — Coopérateurs - Ristournes à payer ; 4464 désigne les opérations faites en commun.

Le modèle simplifié, page imprimée 201, porte 447 — Créanciers divers et ses subdivisions 447x. Le modèle normal, page imprimée 173, porte 448 — Autres créanciers et ses subdivisions 448x. Il s'agit de codifications propres aux modèles, non d'une coquille à corriger dans le simplifié.

### Classes 5 à 8 — préserver les codes littéraux

- Page 203 : 5141 Banques (soldes débiteurs) et 5146 Chèques postaux sont distincts.
- Page 177 : 61211 et 61212 sont de véritables subdivisions de 6121 ; plusieurs codes à cinq chiffres sont visibles.
- Page 185 : les subdivisions à cinq chiffres de 7121, 7122, 7124 et 7125 sont imprimées dans le tableau.
- Page 190 : 8171 et 8179 sont imprimés tels quels à côté de comptes terminés par zéro.

Aucun nettoyage OCR ne doit supprimer automatiquement un chiffre final. Un appel de note ne peut être retiré que s'il est visuellement identifié comme tel.

## 3. Modèle de données

1. source_pcsc : code/libellé littéral, modèle, parent, niveau et page imprimée ;
2. reconciliation : correspondance, libellé opérationnel, parent virtuel, justification et statut ;
3. internal : comptes hors PCSC, notamment comptes spéciaux internes et comptabilité analytique configurable.

Le code compte est toujours une chaîne. Le modèle simplifié ne doit jamais être obtenu par troncature du modèle normal.

## 4. Verdict

Les anomalies ciblées ont été contrôlées sur les pages mentionnées. Plusieurs propositions initiales sont des risques OCR ou des différences légitimes entre modèles, pas des erreurs du texte imprimé. Les anomalies visibles (1155/1158, 1169 doublé, 24813 vide et 348/347 simplifié) restent séparées dans leurs couches source et rapprochement. A01 demeure ouverte. A02 est la fiche maîtresse du doublon source 1169 ; A21 est conservée comme alias historique de A02 et n'est pas comptée comme anomalie distincte.

**Statut global : NON VALIDÉ POUR LA PRODUCTION.** Ce contrôle ciblé ne vaut pas certification exhaustive ligne par ligne des classes 1 à 8, ni validation professionnelle du PCSC.

 
### Classe 3 simplifiée — 348 / 347x

La page imprimée 200 confirme l'anomalie source : le poste est titré 348 — Débiteurs divers, tandis que les lignes détaillées portent 3471, 3473, 3475, 34751 à 34756 et 3478. La transcription officielle conserve ces codes et le titre 348. Pour l'arbre opérationnel, le parent virtuel 347 reste retenu ; il n'est pas une ligne officielle et les codes enfants ne sont pas renumérotés en 348x.

## Revue séquentielle — classe 0 (19 décembre 2026)

**Décision : A00 clôturée pour le périmètre PCSC ; classe 0 exclue du catalogue réglementaire.**

Contrôle visuel direct du PDF source fourni :
- page imprimée 152 (page numérique PDF 144), tableau récapitulatif du modèle normal : les classes récapitulées commencent à 1 ; aucune classe 0 n'est présentée ;
- page imprimée 155 (page numérique PDF 147), tableau récapitulatif du modèle simplifié : les classes récapitulées commencent à 1 ; aucune classe 0 n'est présentée ;
- cohérence avec le périmètre du Titre V déjà collationné : règles couvrant les classes 1 à 8, sans classe 0.

Le fichier `data/pcsc_candidate_class_0.csv` contient **37 lignes candidates** (racine 0 et codes 01 à 082). Elles restent intégralement conservées comme cadre interne MAHLINE : `model=internal`, `source_type=internal_user_defined_non_pcsc`, `validation_status=NON_NORMATIF_HORS_PC_SC`. Elles ne doivent pas être importées dans le catalogue PCSC réglementaire, utilisées comme comptes PCSC officiels, ni recevoir une référence de page PCSC fictive.

Le code 07 absent de cette liste n'est pas une anomalie PCSC : aucune classe 0 PCSC n'étant établie par les tableaux contrôlés, il n'existe pas de séquence réglementaire de classe 0 à compléter. Les codes restent des chaînes afin de préserver les zéros initiaux (ex. 01, 011).

**Contrôles de sortie :** 37/37 lignes conservées ; aucune ligne candidate supprimée ou renumérotée ; aucune entrée classe 0 à créer dans le catalogue réglementaire ; séparation source/interne respectée.

**Limite :** cette conclusion établit uniquement que la classe 0 n'apparaît pas dans les tableaux récapitulatifs du PDF fourni. Elle ne certifie pas l'authenticité ni l'exhaustivité juridique de ce scan et ne valide pas les 37 comptes comme référentiel réglementaire.

**Statut classe 0 : TRAITÉE — HORS PCSC / CADRE INTERNE NON NORMATIF.** Prochaine étape : classe 1, avec contrôle séparé du Titre IV normal et simplifié, des occurrences source 1169 et du rapprochement 1155/1158.


## Addendum — fiabilisation du registre classe 1 (19 décembre 2026)

### A01 — 1155 / 1158 : ouverte

- **Code principal Titre IV :** 1158 — Autres réserves réglementées (page imprimée 158).
- **Référence croisée Titre V :** 1155 (page imprimée 218), conservée avec `ref_titre_v=1155` et `statut=a_verifier`.
- Ne pas créer/activer 1155 comme compte opérationnel et ne pas fusionner les deux entrées à ce stade.
- Contrôle obligatoire : relire directement dans le fascicule imprimé, volume II, l'entrée du poste 115 au Titre V ; consigner le libellé exact, le numéro de page imprimé et la preuve visuelle. Le statut reste **OUVERT** jusqu'à ce contrôle.

### A02 — 1169 simplifié : fiche maîtresse arbitrée

- Conserver les deux lignes brutes 1169 (Excédents et Déficits) comme deux occurrences source distinctes.
- Le mapping opérationnel unique approuvé retient 1169 — Résultats nets en instance d'affectation (Déficits), sens débiteur (–).
- Aucune occurrence brute n'est supprimée ou écrasée.

### A21 — alias de A02, non comptabilisé

- Conserver l'identifiant historique PCSC-A21 et son lien `duplicate_of=PCSC-A02`.
- A21 décrit exactement le même défaut source que A02 ; il est clôturé comme doublon de registre, pas supprimé.
- Exclure les fiches ayant `duplicate_of` non vide des compteurs d'anomalies maîtresses et des exports CSV de fiches maîtresses. L'occurrence source 1169 reste, elle, conservée dans la couche de transcription et n'est pas exclue des exports de transcription.

**Comptage classe 1 pour le registre :** A01 = 1 anomalie ouverte ; A02 = 1 fiche maîtresse arbitrée ; A21 = 0 anomalie supplémentaire (alias). Les deux occurrences source 1169 restent comptées dans la couche documentaire, indépendamment du nombre de fiches d'anomalies.
