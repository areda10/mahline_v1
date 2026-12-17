# Registre de préservation des numéros PCSC — classes 1 à 8

## Règle non négociable

Ce registre recense les occurrences littérales des codes du Titre IV dans les deux modèles. Les codes sont conservés comme chaînes de caractères. Aucun remplissage de zéro, suppression de suffixe, renumérotation, fusion, correction OCR ou expansion de plage n'est appliqué. Les doublons et divergences entre modèles sont des occurrences distinctes. Chaque ligne reçoit un `source_occurrence_id` stable ; les doublons sont marqués et groupés sans déduplication.

Le registre est une copie d'audit dérivée des CSV de transcription ; il ne remplace pas les fichiers sources. Les colonnes `code_literal`, `parent_literal`, `page_literal` et `source_file` gardent la valeur telle que transcrite.

## Sources et dénombrement

| Modèle | Classe | Fichier | Lignes | Codes | Doublons internes |
|---|---:|---|---:|---:|---|
| normal | 1 | `pcsc_class_1_normal_title_v.csv` | 75 | 75 | aucun |
| normal | 2 | `pcsc_candidate_class_2.csv` | 154 | 154 | aucun |
| normal | 3 | `pcsc_candidate_class_3.csv` | 130 | 130 | aucun |
| normal | 4 | `pcsc_candidate_class_4.csv` | 74 | 74 | aucun |
| normal | 5 | `pcsc_candidate_class_5.csv` | 33 | 33 | aucun |
| normal | 6 | `pcsc_candidate_class_6.csv` | 255 | 255 | aucun |
| normal | 7 | `pcsc_candidate_class_7.csv` | 160 | 160 | aucun |
| normal | 8 | `pcsc_candidate_class_8.csv` | 26 | 26 | aucun |
| simplified | 1 | `pcsc_class_1_simplified_title_iv.csv` | 34 | 34 | 1169×2 |
| simplified | 2 | `pcsc_class_2_simplified_title_iv.csv` | 49 | 49 | aucun |
| simplified | 3 | `pcsc_class_3_simplified_title_iv.csv` | 53 | 53 | aucun |
| simplified | 4 | `pcsc_class_4_simplified_title_iv.csv` | 34 | 34 | aucun |
| simplified | 5 | `pcsc_class_5_simplified_title_iv.csv` | 24 | 24 | aucun |
| simplified | 6 | `pcsc_class_6_simplified_title_iv.csv` | 76 | 76 | aucun |
| simplified | 7 | `pcsc_class_7_simplified_title_iv.csv` | 51 | 51 | aucun |
| simplified | 8 | `pcsc_class_8_simplified_title_iv.csv` | 26 | 26 | aucun |

## Limites

- Le contrôle vérifie l'exhaustivité des lignes présentes dans les fichiers de transcription, pas l'exhaustivité par rapport au scan page par page.
- Les références du Titre V, renvois narratifs, plages et codes cités dans les anomalies sont traités dans leurs registres respectifs ; ils ne sont pas transformés en nouveaux comptes Titre IV.
- Les modèles normal et simplifié ne sont jamais fusionnés.
- La classe 0 et la classe 9 ne sont pas ajoutées au PCSC réglementaire : elles restent séparées selon les constats déjà consignés.

**Statut : inventaire des occurrences créé ; collation intégrale source et approbation comptable encore requises.**


## Doublon source conservé — classe 1 simplifiée

Le code `1169` apparaît deux fois sur la page imprimée 194, avec deux libellés distincts : résultat net en instance d’affectation (Excédents) et (Déficits). Les deux lignes restent présentes et identifiées séparément dans le registre des occurrences. L’anomalie **PCSC-A21** interdit de choisir ou fusionner un libellé par automatisme.

## Références numériques du Titre V

Un second registre, `pcsc_title_v_number_reference_register.csv`, conserve littéralement la chaîne `account_codes` de chacune des règles du Titre V, avec son identifiant de règle, sa classe, son modèle, ses pages et son statut. Les listes séparées par `;` et les plages restent telles qu'écrites : elles ne sont ni dédupliquées ni développées en comptes inventés. Les numéros cités dans les textes narratifs ou les renvois d'anomalies restent également visibles dans leurs documents sources.

## Résultat du contrôle d'occurrences (17 décembre 2026)

- Titre IV modèle normal : **907 occurrences** sur les classes 1 à 8.
- Titre IV modèle simplifié : **347 occurrences** sur les classes 1 à 8.
- Total Titre IV : **1 254 occurrences**, chacune avec un identifiant stable `source_occurrence_id`.
- Titre V : **96 références de règles** conservées dans un registre distinct.
- Un doublon interne confirmé dans la transcription : code `1169` en classe 1 simplifiée, deux lignes et deux libellés différents, documenté par **PCSC-A21**.
- Contrôle des fichiers : 14 colonnes cohérentes pour le registre Titre IV, 11 pour le registre Titre V, 10 pour le registre d'anomalies et 12 pour les règles ; aucun identifiant de règle dupliqué.

### Fichier de référence pour la classe 1 normale

Pour la classe 1 du modèle normal, le registre utilise `pcsc_class_1_normal_title_v.csv` (75 lignes). Le fichier historique `pcsc_candidate_class_1.csv` ne contient que 19 lignes et est exclu de l'inventaire de référence afin de ne pas tronquer la classe. Il est conservé dans le dépôt comme artefact historique, non comme source complète.

Ces résultats sont des contrôles de structure et de conservation des fichiers. Ils ne certifient pas que les 1 254 lignes sont toutes conformes au scan original ni que les écritures sont validées.


## Arbitrages opérationnels du 17 décembre 2026

Les décisions utilisateur sont intégrées dans `pcsc_reconciliation_operational_mappings.csv`, `pcsc_account_operating_rules.csv` et `pcsc_anomaly_register.csv`.

- 1169 simplifié : définition opérationnelle retenue = « Résultats nets en instance d'affectation (Déficits) », sens débiteur (–). Les deux occurrences source 1169 restent conservées dans la transcription et dans le registre des occurrences ; l'occurrence Excédents n'est pas chargée comme définition opérationnelle.
- 2515 : libellé opérationnel « Parts sociales dans d'autres coopératives et unions ». 2518 : titres détenus durablement dans des sociétés commerciales classiques. Les libellés source Titre IV restent intacts dans la couche littérale.
- 7037 : exclu du catalogue opérationnel ; 7307 est le compte opérationnel retenu sous 730. Le code 7037 reste uniquement dans la preuve documentaire du scan.
- EBE/IBE : modèle normal = 716 (dont 7161/7168) ajouté à la valeur ajoutée ; modèle simplifié = 7106 comme équivalent ESG ; 715 exclu de la formule.
- 7123 : exclu du référentiel officiel Titre IV ; référence Titre V conservée uniquement pour audit.
- Reprises sur subventions d'investissement : modèle normal = 7577 exercice et 7578 exercices antérieurs sous 757 ; modèle simplifié = 7507. 7551 exclu du référentiel principal et conservé uniquement dans la preuve Titre V.

La séparation source/opérationnel est obligatoire : aucune de ces décisions ne supprime ni ne réécrit les numéros littéraux conservés pour traçabilité.

Référence complète : `PCSC_USER_ARBITRATIONS_2026-12-17.md`.
