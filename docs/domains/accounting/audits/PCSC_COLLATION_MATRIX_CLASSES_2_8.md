# Matrice de collation PCSC — classes 2 à 8, modèles normal et simplifié

- Dépôt : `areda10/mahline_v1`
- Branche de travail : `feature/Marketplace`
- Source primaire : PDF PCSC scanné transmis dans la conversation (`plan-comptable-des-coppératives.pdf`)
- Périmètre : Titre IV, classes 2 à 8, deux modèles conservés séparément.
- Principe : transcription officielle ≠ rapprochement ≠ traduction.

## 1. Inventaire des transcriptions présentes

Les nombres ci-dessous sont les lignes CSV totales, incluant titres de classe, rubriques et nœuds hiérarchiques. Ils ne représentent donc pas uniquement des comptes mouvementables.

| Classe | Modèle normal — fichier / lignes | Pages imprimées | Modèle simplifié — fichier / lignes | Pages imprimées |
|---:|---|---:|---|---:|
| 2 | `pcsc_candidate_class_2.csv` — 154 | 162–167 | `pcsc_class_2_simplified_title_iv.csv` — 49 | 196–198 |
| 3 | `pcsc_candidate_class_3.csv` — 130 | 167–171 | `pcsc_class_3_simplified_title_iv.csv` — 53 | 199–200 |
| 4 | `pcsc_candidate_class_4.csv` — 74 | 173–175 | `pcsc_class_4_simplified_title_iv.csv` — 34 | 201–202 |
| 5 | `pcsc_candidate_class_5.csv` — 33 | 176–177 | `pcsc_class_5_simplified_title_iv.csv` — 24 | 203 |
| 6 | `pcsc_candidate_class_6.csv` — 255 | 178–185 | `pcsc_class_6_simplified_title_iv.csv` — 76 | 204–206 |
| 7 | `pcsc_candidate_class_7.csv` — 160 | 186–190 | `pcsc_class_7_simplified_title_iv.csv` — 51 | 207–208 |
| 8 | `pcsc_candidate_class_8.csv` — 26 | 191–192 | `pcsc_class_8_simplified_title_iv.csv` — 26 | 209–210 |

## 2. Contrôles structurels exécutés sur les 14 CSV

- Encodage CSV et en-têtes : fichiers lisibles avec les colonnes attendues.
- Modèle : chaque fichier normal porte exclusivement `normal`; chaque fichier simplifié exclusivement `simplified`.
- Unicité des codes à l'intérieur de chaque fichier : aucune duplication détectée pour les classes 2 à 8.
- Intégrité référentielle des parents : aucun `parent_code` absent détecté.
- Séparation des modèles : les 14 fichiers restent distincts ; aucune conversion par troncature ou fusion des codes n'a été opérée.

Ces contrôles valident la structure des fichiers, pas l'exactitude de chaque libellé par rapport à l'image, ni le fonctionnement comptable du Titre V.

## 3. Constats de collation à conserver

### Classe 2 — compte 24813

La page imprimée 163 du scan affiche le code `24813` sans libellé. La transcription officielle doit donc conserver un libellé source vide. « Bons d'équipement » est conservé uniquement comme rapprochement CGNC dans le champ de rapprochement, avec le statut `CROSSWALK_LABEL_FROM_CGNC_NOT_PRINTED_IN_PCSC_SCAN`. Ne pas présenter cette expression comme une transcription PCSC.

### Classe 3 — modèle simplifié, page imprimée 200

Le contrôle direct de l'image confirme que le titre est littéralement `348. DÉBITEURS DIVERS`, tandis que les lignes suivantes sont codées `3471`, `3473`, `3475`, `34751`, `34753`, `34754`, `34755`, `34756` et `3478`. Il s'agit d'une anomalie visible dans la source, pas d'une erreur OCR. Conserver les codes et l'intitulé tels qu'imprimés ; ne pas corriger en 347/348 sans rapprochement normatif indépendant.

### Classe 6 — modèle normal

Le CSV de 255 lignes a fait l'objet d'une réparation structurelle antérieure (en-tête et pagination). Le regroupement `613/614` est conservé tel qu'imprimé. Cette réparation ne constitue pas une validation exhaustive de chaque libellé.

### Classe 8 — deux modèles

Les comptes de résultats sont maintenus selon les codes et niveaux propres à chaque modèle. Les rapprochements entre les comptes synthétiques ne doivent pas conduire à fusionner les nomenclatures.

## 4. Séparation obligatoire des trois couches

Pour chaque compte, la suite de la collation doit maintenir les champs distincts suivants :

1. **Source PCSC** : code, libellé littéral français, parent/niveau littéral, modèle, page imprimée, référence d'image.
2. **Rapprochement** : libellé normalisé éventuel, correspondance CGNC, correction éditoriale proposée, justification, statut et source indépendante. Une correction ne remplace jamais la source.
3. **Traduction** : libellé arabe et libellé anglais, traducteur/réviseur, statut de validation par langue. Aucun libellé traduit ne doit être injecté dans le champ français source.

États de validation recommandés : `NOT_REVIEWED`, `OCR_ASSISTED`, `VISUALLY_CHECKED`, `RECONCILIATION_REQUIRED`, `TRANSLATION_DRAFT`, `TRANSLATION_REVIEWED`, `APPROVED`.

## 5. Ce qui reste à terminer avant validation

- Relecture visuelle individuelle de chaque ligne des classes 2 à 8, dans les deux modèles, avec contrôle des codes, accents, ponctuation, intitulés, parents et niveaux.
- Vérification des pages imprimées et références d'image pour chaque ligne, pas seulement par plage de pages.
- Collation des règles du Titre V compte par compte, avec comptes de contrepartie, sens débit/crédit, conditions d'utilisation et cas particuliers.
- Construction des rapprochements séparés pour les écarts éditoriaux et les correspondances CGNC.
- Création puis révision professionnelle des traductions arabe et anglaise à partir du français source validé.
- Tests d'intégration après validation normative ; aucun test d'intégration n'est déclaré exécuté par la présente matrice.

## 6. Verdict

**NON VALIDÉ POUR LA PRODUCTION.** Les 14 fichiers des deux modèles existent et leurs contrôles structurels de base sont verts. La revue visuelle par plages de pages du Titre V des classes 1 à 8 est désormais effectuée. Les règles spécifiques des classes 3 à 8 ont été ajoutées au registre, mais la certification ligne par ligne du Titre IV, la validation comptable de chaque règle du Titre V, le rapprochement normal/simplifié, les mappings/postings, les tests d'intégration et les traductions arabe/anglaise restent incomplets.

## 7. Arbitrages opérationnels ajoutés après retour métier

Les décisions suivantes sont intégrées sans modifier les transcriptions brutes :

- **Classe 3 simplifiée, p. 200 :** création d'un parent technique virtuel `347` pour la hiérarchie relationnelle des comptes 3471, 3473, 3475 et 3478. Les codes et le poste officiel `348 — Débiteurs divers` restent littéralement conservés. Les subdivisions 34751–34756 restent rattachées à 3475. Le mapping est dans `data/pcsc_reconciliation_operational_mappings.csv`.
- **Classe 2, compte 24813 :** le libellé source PCSC reste vide ; le libellé d'affichage opérationnel devient `[Libellé absent du PCSC] Bons d'équipement (rapprochement CGNC)`. Il n'est pas injecté dans la transcription officielle.

Ces choix règlent la représentation opérationnelle, mais ne constituent pas une validation juridique du texte officiel ni une certification de la collation exhaustive.


## 8. Contrôles complémentaires des anomalies ciblées — 16 décembre 2026

Registre détaillé : audits/PCSC_REGISTER_ANOMALIES_CLASSES_0_9.md ; données : data/pcsc_anomaly_register.csv.

- p.165 : 2832/2833 correctement alignés ; 28331–28338 sous 2833.
- p.169 Titre IV et p.249 Titre V : série 3461/3462/3463/3464/3467/3468 cohérente sur les pages examinées.
- p.173 Titre IV et p.260 Titre V : 4465 = ristournes à payer ; 4464 = opérations faites en commun.
- p.201 simplifié : 447x réellement imprimé ; p.173 normal : 448x. Ne pas fusionner les modèles.
- p.203 : 5141 et 5146 distincts.
- p.177 et p.185 : les codes 61211/61212 et plusieurs subdivisions 712x à cinq chiffres sont réellement imprimés. Ne pas supprimer les chiffres finaux.
- p.190 : conserver 8171/8179 sans normalisation automatique vers un zéro terminal.

Les pages imprimées 152 et 155 ne présentent pas de classe 0. Le candidat de 37 lignes est reclassé hors PCSC comme cadre interne paramétrable. La classe 9 reste également hors nomenclature obligatoire.

Les transcriptions source ne sont pas modifiées par ces rapprochements. Verdict : **NON VALIDÉ POUR LA PRODUCTION**.


## 9. Contrôle de qualité CSV après correction — 16 décembre 2026

Le contrôle des 16 fichiers de nomenclature (classes 1 à 8, modèles normal et simplifié) confirme :
- 8 fichiers normal et 8 fichiers simplifié présents ;
- chaque fichier contient exclusivement son modèle attendu ;
- aucun parent manquant dans les fichiers contrôlés ;
- aucun doublon de code, sauf le doublon documentaire 1169 en classe 1 simplifiée ;
- une ligne mal formée dans le CSV normal de classe 2 a été corrigée (24813) ; après correction, les 154 lignes ont 11 colonnes.

**Blocage de production :** le code 1169 apparaît deux fois en classe 1 simplifiée. Cette anomalie doit rester dans la transcription source, mais le catalogue opérationnel ne peut pas utiliser `(model, code)` comme clé unique avant arbitrage. Prévoir un identifiant d'occurrence dans la table de transcription et une table de comptes opérationnels sans doublon.

Le registre structuré de 30 règles de fonctionnement (classes 2 à 8) est disponible dans `data/pcsc_account_operating_rules.csv`. Il est explicitement non validé pour exécution automatique.


## 10. Classe 2 — collation visuelle Titre IV terminée

Le contrôle direct du PDF a achevé la collation des deux modèles :
- normal : 154 lignes, pages imprimées 161–166, références de pages corrigées ;
- simplifié : 49 lignes, pages imprimées 196–198, 49 lignes vérifiées.

Les codes du modèle simplifié restent distincts et ne sont pas dérivés du modèle normal. Le libellé vide de 24813 reste exclusivement source PCSC. Voir `PCSC_CLASS_2_TITLE_IV_COLLATION.md` pour la répartition des pages et les limites restantes.

**Statut classe 2 : Titre IV vérifié visuellement ; Titre V, règles détaillées, tests et validation comptable restent à clôturer.**


## 11. Classe 3 — revue visuelle Titre IV (16 décembre 2026)

Le scan a été relu sur les pages imprimées 167–171 (modèle normal) et 199–200 (modèle simplifié). Les fichiers contiennent respectivement 130 et 53 lignes. Les plages de pages sont cohérentes avec les tableaux inspectés. Cette revue visuelle de plage ne vaut pas encore certification ligne par ligne des 183 couples code/libellé/parent/niveau.

Constats confirmés sur les images :
- Modèle normal : les comptes 3481, 3482, 3487 et 3488 apparaissent sous « 348. Autres débiteurs » (p. 170).
- Modèle simplifié : le titre imprimé est « 348. Débiteurs divers », mais les enfants sont 3471, 3473, 3475, 34751, 34753–34756 et 3478 (p. 200). Le décalage est matériel et visible ; il ne s'agit pas d'une correction OCR.
- Les autres rubriques visibles couvrent 31 stocks, 34 créances, 35 titres et valeurs de placement, 37 écarts de conversion actif et 39 provisions.

Décision : conserver les codes imprimés du modèle simplifié et le parent technique virtuel 347 déjà décrit dans le registre de rapprochement. Ne pas renuméroter la source. Les statuts des deux CSV indiquent une revue visuelle des plages, pas une approbation ligne par ligne. Le Titre V classe 3 a depuis été relu visuellement sur les pages imprimées 240–254 ; les règles R3-06 à R3-11 sont extraites, sans approbation comptable.


## 12. Repérage des plages Titre IV restantes — classes 4 à 8 (16 décembre 2026)

Un balayage visuel des pages numérisées a permis de repérer les plages des tableaux. Ce repérage sert à planifier la collation ; il ne certifie pas encore chaque ligne code/libellé/parent/niveau.

| Classe | Modèle normal — pages imprimées | Modèle simplifié — pages imprimées | État de ce balayage |
|---|---:|---:|---|
| 4 | 172–174 | 201–202 | Plages localisées ; collation ligne par ligne à faire |
| 5 | 175–176 | 203 | Plages localisées ; collation ligne par ligne à faire |
| 6 | 177–184 | 204–206 | Plages localisées ; collation ligne par ligne à faire |
| 7 | 185–189 | 207–208 | Plages localisées ; collation ligne par ligne à faire |
| 8 | 190–191 | 209–210 | Plages localisées ; collation ligne par ligne à faire |

Les pages 184–185 du fichier numérique contiennent la transition de chapitre et le début du modèle simplifié ; il faut toujours utiliser le numéro imprimé au pied de page pour renseigner les CSV. Les miniatures utilisées pour ce repérage ne sont pas une preuve suffisante de fidélité des libellés. Aucun statut de validation des CSV des classes 4 à 8 n'est modifié par ce repérage.


## 13. Classes 4 et 5 — contrôles de pagination Titre IV (16 décembre 2026)

### Classe 4 — modèle normal

Les pages imprimées 172, 173 et 174 ont été relues. Le CSV normal avait une pagination décalée d'une page sur les 74 lignes : les comptes de la première page étaient marqués 173 au lieu de 172, ceux de la deuxième 174 au lieu de 173, et ceux de la troisième 175 au lieu de 174. Les 74 lignes ont été réaffectées à la page où le code apparaît effectivement : 172 (classe et comptes 441–444), 173 (445–449) et 174 (450 et 470). Le statut indique une vérification visuelle de plage, pas une certification intégrale de chaque libellé.

### Classe 5 — modèle normal

Les pages imprimées 175 et 176 ont été relues. Le CSV normal avait également un décalage d'une page : 51–5165 appartiennent à la page 175 ; 55–5900 à la page 176. Les 33 lignes ont été corrigées et marquées comme visuellement revues. Les comptes 5141 « Banques (soldes débiteurs) » et 5146 « Chèques postaux » sont deux comptes distincts sur la page 175.

Le modèle simplifié de classe 4 est réparti sur les pages 201–202 ; celui de classe 5 sur la page 203. Leurs CSV existent, mais le contrôle individuel Titre IV reste à terminer. Le Titre V des classes 4 et 5 a depuis été relu sur les pages imprimées 255–264 et 265–267, et des règles spécifiques ont été ajoutées.


## 14. Classes 4 à 8 — contrôles de structure et pagination (16 décembre 2026)

### Classes 4 et 5

- Classe 4 normal : 74 lignes, pagination source corrigée sur les pages imprimées 172–174. Contrôle de structure : 11 colonnes, modèle normal unique, aucun code dupliqué, aucun parent manquant.
- Classe 4 simplifiée : 34 lignes, pages 201–202 ; plage visuelle relue, mais contrôle individuel des libellés/parents et Titre V restent à faire.
- Classe 5 normal : 33 lignes, pagination source corrigée sur les pages imprimées 175–176. Contrôle de structure : 11 colonnes, modèle normal unique, aucun code dupliqué, aucun parent manquant.
- Classe 5 simplifiée : 24 lignes, page 203 ; plage visuelle relue, mais contrôle individuel des libellés/parents et Titre V restent à faire.

### Classes 6 à 8 — correction des références de page

Les références de pages des trois CSV normaux étaient décalées d'une page (+1) par rapport aux numéros imprimés du scan. Elles ont été recalées : classe 6 sur 177–184, classe 7 sur 185–189, classe 8 sur 190–191. Les lignes ont été conservées ; les statuts précisent que le contrôle individuel reste à faire. Les CSV simplifiés de ces classes n'ont pas été modifiés dans cette opération.

### Défaut CSV et hiérarchie classe 6

Le fichier normal de classe 6 contenait une ligne vide finale, retirée ; il reste 255 lignes de données et 11 colonnes. Le contrôle a également identifié `parent_code=613/614` sur 6137, 6141, 6143, 6144 et 6149. Ce parent n'existe pas comme code autonome dans la nomenclature. Il est inscrit comme anomalie PCSC-A15 : aucune correction ou création de parent virtuel ne sera faite avant inspection de la page imprimée et vérification de la hiérarchie source.

### Contrôles de structure des classes 4 à 8

Sur les fichiers contrôlés : les modèles normal/simplifié sont séparés, les codes sont sans doublons à l'intérieur de chaque fichier, et aucun parent manquant n'est détecté sauf le cas de parent composite 613/614 (classe 6, à traiter séparément). Les CSV classes 4 et 5 ont une largeur cohérente de 11 colonnes. Le fichier classe 6 normal a été assaini de sa ligne vide ; les contrôles structurels ne constituent pas une collation ligne par ligne.

**Statut classes 4 à 8 : NON VALIDÉES.** Le Titre V a été relu visuellement par plages pour les classes 1 à 8, mais les libellés et parents du Titre IV ne sont pas tous certifiés ligne par ligne ; les règles de comptabilisation restent à approuver par un professionnel et les tests d'intégration ne sont pas complets.


## 15. Revue visuelle ciblée classes 6 à 8 — anomalies de transcription corrigées (17 décembre 2026)

### Classe 6 normal — pages imprimées 179–180

- La page 179 montre 6137 et 6141–6144 au même niveau de poste sous 61 ; la page 180 poursuit 6145–6149 au même niveau.
- Aucun code ou regroupement imprimé 613, 614 ou 613/614 n'apparaît sur ces pages.
- Correction de hiérarchie dans `pcsc_candidate_class_6.csv` : `parent_code=61` pour 6137 et 6141–6149. Les subdivisions 61371/61378 restent enfants de 6137 ; 61411–61416 restent enfants de 6141.
- PCSC-A15 est clôturée par collation visuelle. Cette correction de parent ne certifie pas tous les libellés des 255 lignes de classe 6.

### Classe 7 simplifiée — page imprimée 208

- La source imprime littéralement `7037 — Produits financiers divers` dans la rubrique `730 — Produits financiers`.
- Le CSV contenait auparavant `7307`, erreur de transcription, et portait à tort une note de confirmation visuelle.
- Le code a été corrigé en `7037`, sans normalisation. PCSC-A16 enregistre le préfixe atypique et exige un arbitrage comptable avant mapping ou écriture automatique.

### Classes 7 et 8 — revue OCR/visuelle de plage

- Pages normal classe 7 : imprimées 185–189 ; simplifié : 207–208.
- Pages normal classe 8 : imprimées 190–191 ; simplifié : 209–210.
- Les tableaux et plages sont repérés. La vérification OCR et visuelle ciblée ne remplace pas encore le contrôle ligne par ligne de chaque code, libellé, parent, niveau et page dans les CSV.
- Le Titre V des classes 1–8 a fait l'objet d'une revue visuelle par plages. Les règles détaillées, le mapping normal/simplifié, les validations comptables, les traductions et les tests d'intégration restent à achever.

**Verdict inchangé : NON VALIDÉ POUR LA PRODUCTION.**


## 16. Contrôle visuel complémentaire classes 7 et 8 — 17 décembre 2026

### Sources relues

- Classe 7 normal : pages imprimées 185–189 (PDF numérique 177–181), les cinq pages du tableau ont été rendues en haute résolution et parcourues.
- Classe 7 simplifiée : pages imprimées 207–208 (PDF numérique 198–199), deux pages relues.
- Classe 8 normal : pages imprimées 190–191 (PDF numérique 182–183), deux pages relues.
- Classe 8 simplifiée : pages imprimées 209–210 (PDF numérique 200–201), deux pages relues.

### Constat de transcription confirmé

- Classe 7 simplifiée p.208 : code `7037 — Produits financiers divers` imprimé sous rubrique `730 — Produits financiers`. Le CSV a été corrigé de 7307 en 7037 ; le code atypique reste source-littéral et mapping/posting bloqué (PCSC-A16).
- Classe 7 normal p.185 : le PCSC imprime `7126 — Redevances pour brevets, marques droits et valeurs similaires` sans virgule après « marques ». La transcription actuelle ajoute une virgule. Il faut conserver la ponctuation source dans la couche PCSC, et déplacer la ponctuation éditoriale dans la couche normalisée.
- Classe 7 normal : plusieurs différences de niveau et de détail avec le simplifié sont visibles et attendues (subdivisions 7121x/7122x, comptes de variation et transferts de charges). Ne pas dériver le simplifié du normal.
- Classe 8 : le normal et le simplifié affichent les comptes de résultats avec des codes de groupe et comptes terminaux distincts. Le 8171/8179 est source-littéral dans les deux modèles ; aucune conversion en 81710/81790 n'est autorisée.

### Portée et limite

Cette opération confirme les pages sources, la structure générale et les anomalies ciblées. Elle ne constitue pas encore un certificat ligne par ligne signé de chaque code, libellé, parent, niveau et ponctuation des 237 lignes classes 7 et 8, ni une approbation comptable des règles du Titre V. Les statuts des CSV restent donc `VISUAL_PAGE_RANGE_REVIEWED_TITLE_IV_ROW_AUDIT_PENDING` (ou équivalent en attente), sans marquer les comptes `APPROVED`.

**Verdict inchangé : NON VALIDÉ POUR LA PRODUCTION.**


## 17. Titre V classe 7 — extraction des règles et conflits documentaires (17 décembre 2026)

Pages imprimées 283–286 (PDF numérique 274–277) relues visuellement.

### Règles métier extraites

- Classe 7 enregistre les produits de l’exercice par nature : exploitation (71), financiers (73), non courants (75), y compris produits calculés et produits d’exercices antérieurs non enregistrés auparavant. Les encaissements de créances et emprunts ne sont pas des produits.
- Reconnaissance du produit : livraison des fournitures ou exécution de la prestation. Cut-off de clôture : produits anticipés sur biens non livrés/prestations non réalisées à éliminer via 4491 ; produits acquis non encore facturés à constater via 3427.
- Les ventes 7121–7125 sont ventilées selon nature/territoire ; 7126 concerne les redevances de droits ; 7127 les activités annexes ; 7128 les exercices antérieurs ; 7129 les réductions commerciales accordées après facture.
- Les réductions commerciales déjà déduites sur facture ne sont pas comptabilisées séparément. Les escomptes de règlement sont traités en charges financières, non en réduction du produit.
- Les postes 711–714 sont utilisés pour la valeur ajoutée ; le Titre V cite 715 pour l’EBE/IBE, puis 718–719 pour le résultat d’exploitation. Le calcul automatique reste bloqué par le conflit 715/716.

Règles structurées ajoutées dans `data/pcsc_account_operating_rules.csv` : R7-05 à R7-09. Elles sont extraites du scan mais restent en attente de validation comptable et de réconciliation des modèles.

### Anomalies nouvellement consignées

- **PCSC-A17 — 715/716 :** Titre IV utilise 716 « Subventions d’exploitation » (normal p.186 et simplifié p.208) ; Titre V p.284 cite 715 pour le calcul de l’EBE/IBE. Ne pas renuméroter ni automatiser le SIG avant arbitrage.
- **PCSC-A18 — 7123 :** Titre V p.286 cite 7123 « Ventes de terrains et immeubles », absent des nomenclatures Titre IV normal et simplifié contrôlées (les tableaux passent de 7122 à 7124). Ne pas créer de compte source ni d’écriture automatique sans arbitrage.

**Statut classe 7 :** Titre IV visuellement revu sur la plage de pages ; anomalies et ponctuation source ciblées corrigées/documentées. Titre V pages 283–293 relues visuellement et règles R7-05 à R7-15 extraites ; mapping, arbitrages et approbation comptable restent requis.
**Statut classe 8 :** Titre IV visuellement revu sur les pages 190–191 et 209–210 ; Titre V et règles de calcul des résultats à collationner.

**Verdict global : NON VALIDÉ POUR LA PRODUCTION.**


## 18. Décision métier — conservation et signalement explicite des doublons (17 décembre 2026)

Décision utilisateur : **les doublons présents dans le PCSC doivent être conservés**. Il est interdit de supprimer, fusionner, renuméroter ou réécrire une occurrence pour rendre artificiellement les codes uniques.

- Chaque ligne source répétée reçoit un `source_occurrence_id` stable et conserve son code/libellé littéral, son modèle, son titre/section, sa page imprimée, sa position et sa preuve visuelle.
- Chaque occurrence du groupe est explicitement marquée **DOUBLON** et renvoie aux autres occurrences du même groupe.
- La clé d'unicité de la transcription est l'identifiant d'occurrence, pas `(model, code)`.
- Le registre `data/pcsc_anomaly_register.csv` porte la politique générale PCSC-A19. Les cas connus 1169 (classe 1 simplifiée) et 2515/2518 (classe 2 normal, divergence Titre IV/Titre V à conserver) restent documentés individuellement.
- Les mappings et écritures automatiques d'un groupe ambigu restent bloqués jusqu'à arbitrage comptable écrit. L'arbitrage ne modifie jamais la transcription source.

Les anciens contrôles qui indiquent « aucun doublon » décrivent seulement les fichiers et la date où ils ont été exécutés ; ils ne constituent pas une règle de suppression ni une validation de l'unicité normative. Un audit futur doit compter et signaler les répétitions, pas les corriger silencieusement.

## 19. Titre V classe 8 — comptes de résultats et chaîne de clôture (17 décembre 2026)

### Sources contrôlées

- Classe 8 Titre V : pages imprimées 294–296 (PDF numérique 285–287), inspection visuelle haute résolution.
- La page 294 définit les rubriques de résultats : 81 exploitation, 83 financier, 84 courant, 85 non courant, 86 avant impôts et 88 après impôts.
- La page 295 décrit 8100 résultat d'exploitation, 8110 marge brute facultative, 8140 valeur ajoutée facultative, 8171 (ou 8179) EBE/IBE facultatif, puis 8300 résultat financier et 8400 résultat courant.
- La page 296 décrit 8500 résultat non courant, 8600 résultat avant impôts et 8800 résultat après impôts ; 8800 est soldé vers 1191 en cas d'excédent ou 1199 en cas de déficit.

### Règles structurées ajoutées

Huit règles complémentaires R8-03 à R8-10 ont été ajoutées dans `data/pcsc_account_operating_rules.csv` :
- 8100 : solde des produits 71 et charges 61 ;
- 8110 : marge brute facultative, postes 711 et 611 ;
- 8140 : valeur ajoutée facultative, postes 711 à 714, 612 et 613/614 ;
- 8171 ou 8179 : EBE/IBE facultatif ; références explicites à 814, 716, 616, 617 puis à 8100, 718, 719, 618 et 619 ;
- 8300 : solde des produits 73 et charges 63 ;
- 8400 : somme algébrique des résultats 8100 et 8300 ;
- 8500 : solde des produits 75 et charges 65 ; 8600 : résultat avant impôts après 8400 et 8500 ;
- 8800 : résultat après impôts, puis solde vers 1191 (excédent) ou 1199 (déficit).

Ces règles sont des extractions documentaires, pas des écritures de production approuvées. Les comptes facultatifs 8110, 8140 et 8171/8179 doivent rester désactivés tant qu'une politique de présentation n'est pas choisie et validée. Les formules, signes, comptes de contrepartie, arrondis, impôts et écritures d'affectation doivent être testés et approuvés avant automatisation.

### Conservation stricte des numéros et conflit 715/716

- Le Titre V p.295 imprime explicitement `8171 (ou 8179)` : conserver cette alternative, sans ajout de zéro ni normalisation.
- Le Titre V p.295 cite `716 — Subventions d'exploitation` dans la chaîne EBE/IBE ; le Titre V p.284 cite `715` pour le même poste, tandis que le Titre IV normal p.186 et simplifié p.208 imprime `716`.
- PCSC-A17 est complétée avec cette contradiction interne du Titre V. Les deux références 715 et 716 restent conservées dans leurs contextes ; le calcul automatique de l'EBE/IBE demeure bloqué.
- Le renvoi `613/614` p.295 est conservé comme renvoi composite littéral. Il ne crée pas de compte 613/614 et n'autorise aucune renumérotation de 6137 ou 6141–6149.

**Statut classe 8 Titre V :** pages 294–296 relues et règles R8-01 à R8-08 extraites. Validation comptable, réconciliation de modèles, collation intégrale ligne par ligne du Titre IV, mapping et tests d'intégration restent requis.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**


## 20. Titre V classe 7 — collation visuelle des pages 287 à 293 (17 décembre 2026)

Les pages imprimées 287–293 (PDF numérique 278–284) ont été relues visuellement. Cette plage complète la lecture précédente des pages 283–286 et permet d’extraire les subdivisions et règles suivantes, sans normaliser les numéros :

- **p.287 :** variation de stocks/production stockée et déstockée via 7131 à 7134 ; renvoi explicite de 7135 et 7136 aux commentaires des comptes 3135 et 3155 ; immobilisations produites par la coopérative 7141, 7142, 7143 et 7148 ; subventions d’exploitation 7161 et 7168.
- **p.288 :** autres produits d’exploitation 7181, 7182, 7185, 7186 et 7188 ; reprises/transferts d’exploitation 7191 à 7198. Le texte précise que 7197 n’est pas un compte de correction des erreurs d’imputation et que les éléments à immobiliser passent par 714.
- **p.289 :** précisions de fonctionnement des reprises d’amortissements/provisions et transferts 719x ; produits de participations et titres immobilisés 7321, 7325, 7328.
- **p.290 :** gains de change 7331 et 7338 ; intérêts et autres produits financiers 7381, 7383, 7384, 7385, 7386, 7388 ; reprises/transferts financiers 7391 à 7398.
- **p.291 :** produits de cession d’immobilisations 7512, 7513, 7514, 7518 ; le texte distingue le traitement de 7514 pour les droits de propriété.
- **p.292 :** subventions d’équilibre 7561 et 7568 ; sous le titre 757, les codes imprimés sont littéralement 7551 et 7578 ; autres produits non courants 7581, 7582, 7583, 7585, 7586, 7588.
- **p.293 :** reprises non courantes et transferts de charges 7591, 7594, 7595, 7596, 7597 et 7598.

Les règles détaillées **R7-10 à R7-15** ont été ajoutées au registre `data/pcsc_account_operating_rules.csv`. Elles restent des extractions documentaires soumises à validation comptable ; les contreparties et automatisations sensibles ne sont pas réputées approuvées.

### Nouvelle anomalie PCSC-A20 — code 7551 sous le titre 757

Le scan p.292 imprime `7551` puis `7578` sous le titre de poste `757`. Le numéro `7551` est conservé tel quel. Aucune correction supposée en `7571` n’est autorisée. L’anomalie bloque le mapping et le posting automatiques des subdivisions jusqu’à arbitrage écrit.

### Décision de numérotation rappelée

Tous les numéros, y compris ceux qui semblent atypiques, répétés, absents d’une autre nomenclature ou en désaccord avec un titre de regroupement, restent inchangés dans la transcription PCSC. La couche de rapprochement peut signaler un conflit, jamais réécrire le numéro source.

**Statut classe 7 Titre V :** pages 283–293 relues visuellement ; règles R7-05 à R7-15 extraites. Le rapprochement des modèles, l’arbitrage des anomalies A17, A18 et A20, l’approbation comptable et les tests d’intégration restent requis.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**

## 21. Titre V classe 6 — collation visuelle des pages 268 à 282 (17 décembre 2026)

Les pages imprimées 268–282 (PDF numérique 259–273) ont été inspectées visuellement. La classe 7 commence p.283 ; la plage Titre V classe 6 est donc p.268–282.

- **p.268–270 :** principes de classement des charges par nature ; ventilation 61/63/65/67 ; rattachement à l’exercice ; charges constatées d’avance 3491, charges à payer 4491, fournisseurs factures non parvenues 4417 ; renvois de transferts de charges vers 714, 7197, 7397 et 7597.
- **p.271–273 :** inventaire permanent ou inventaire intermittent ; achats 6111, 6112, 6114, 6118, 6119 et 6121, 6122, 6123, 6124, 6125, 6126, 6128, 6129 ; règles TVA récupérable/non récupérable et variation de stocks.
- **p.274–275 :** charges externes 6131–6137 et 6141–6149 ; impôts/taxes 6161, 6165, 6167, 6168 ; distinction des frais de mission des administrateurs courants/non courants (6184/6584).
- **p.276–277 :** personnel 6171, 6174, 6176, 6178 ; autres charges 6181, 6182, 6184, 6185, 6186, 6188 ; dotations d’exploitation 6191–6196 et 6198 ; contreparties d’amortissements/provisions.
- **p.278–279 :** charges financières 6311, 6318, 6331, 6338, 6382, 6385, 6386, 6388, 6391–6396 et 6398 ; traitement des escomptes accordés et des pertes de change.
- **p.280–281 :** charges non courantes 6512, 6513, 6514, 6518 ; subventions accordées 6561/6568 ; autres charges non courantes 6581–6588 selon subdivisions imprimées ; dotations non courantes 6591, 6594, 6595, 6596 et 6598.
- **p.282 :** impôts sur les résultats 6701, 6705 et 6708 ; les pénalités des rappels d’impôts sur les résultats sont renvoyées au poste 658.

Les règles détaillées **R6-05 à R6-14** sont ajoutées au registre des règles de fonctionnement. Elles sont extraites du scan et restent soumises à validation comptable. Les écritures types ne sont pas encore approuvées pour automatisation.

### Règle transversale de conservation

Les renvois composites (notamment 613/614) restent des renvois littéraux du Titre V. Ils ne créent aucun numéro de compte supplémentaire et ne modifient pas les comptes individuels transcrits au Titre IV. Les références 714, 7197, 7397, 7597, 3491, 4491 et 4417 sont conservées telles qu’imprimées.

**Statut classe 6 Titre V :** pages 268–282 relues visuellement ; règles R6-05 à R6-14 extraites. Les règles R6-01 à R6-04 restent génériques ; validation comptable, rapprochement normal/simplifié, intégration et tests restent à effectuer.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**

## 22. Titre V classe 5 — collation visuelle des pages 265 à 267 (17 décembre 2026)

Les pages imprimées 265–267 (PDF numérique 256–258) ont été inspectées visuellement.

- **p.265 :** trésorerie actif/passif et corrections de valeur 59 ; chèques/valeurs à encaisser 5111, 5113, 5115 et 5118. 5111/5113 restent en transit jusqu’au crédit bancaire ; 5115 est un compte de passage à solder.
- **p.266 :** banques et assimilés débiteurs 5141, 5143, 5146, 5148 ; caisses/régies 5161 et 5165. Le poste 514 ne regroupe que les comptes à solde débiteur.
- **p.267 :** crédits d’escompte 5520, crédits de trésorerie 5530, banques créditeurs 5541, autres établissements financiers créditeurs 5548 ; dépréciation des comptes de trésorerie 5900, dotée par 6396 et reprise par 7396.

Les règles détaillées **R5-04 à R5-06** ont été ajoutées. Les numéros 5141/5146 et 5520/5530/554x/5900 restent distincts ; aucune fusion n’est autorisée.

**Statut classe 5 Titre V :** pages 265–267 relues visuellement ; règles spécifiques extraites. Validation comptable et rapprochement des modèles restent requis.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**

## 23. Titre V classe 4 — collation visuelle des pages 255 à 264 (17 décembre 2026)

Les pages imprimées 255–264 (PDF numérique 246–255) ont été inspectées visuellement.

- **p.255–256 :** fournisseurs 4411, 4413, 4415, 4417, 4418 ; FNP 4417 contrepassées à l’ouverture ; retenues de garantie et effets à payer.
- **p.257 :** clients créditeurs 4421, 4425, 4427, 4428 ; personnel créditeur 4432, 4433, 4434, 4437, 4438.
- **p.258 :** organismes sociaux 4441, 4443, 4445, 4447, 4448 ; charges sociales à payer 4447 contrepassées à l’ouverture.
- **p.259–260 :** État créditeur 4452, 4454, 4455, 4456, 4457, 4458 ; reclassement du solde débiteur de 4456 vers 3456 ; comptes de coopérateurs 4461, 4462, 4463, 4464, 4465, 4468.
- **p.261–262 :** autres créanciers 4481, 4483, 4484, 4485, 4487, 4488 ; régularisations passif 4491, 4493, 4495, 4497. 4497 est exceptionnel et doit être apuré/soldé.
- **p.263 :** provisions à court terme 4501, 4502, 4505, 4506, 4507, 4508 ; dotations/reprises par 6195/6393/6595 et 7195/7393/7595.
- **p.264 :** écarts de conversion passif sur éléments circulants 4701 et 4702.

Les règles détaillées **R4-07 à R4-14** ont été ajoutées au registre. La procédure de remboursement 4461 renvoie explicitement à 1111, 1119, 3462, 1169, 1189 et 4465 ; ces numéros restent inchangés et la procédure doit être validée au regard du droit coopératif actuel.

**Statut classe 4 Titre V :** pages 255–264 relues visuellement ; règles spécifiques extraites. Les modèles normal/simplifié, validation comptable et tests restent à effectuer.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**

## 24. Titre V classe 3 — collation visuelle des pages 240 à 254 (17 décembre 2026)

Les pages imprimées 240–254 (PDF numérique 231–245) ont été inspectées visuellement.

- **p.240–244 :** stocks : 3111, 3112, 3116, 3118 ; 3121, 3122, 3123, 3125, 3126, 3128 ; 3131, 3134, 3135, 3138 ; 3141, 3145, 3148 ; 3151, 3152, 3155, 3156, 3158. Renvois aux variations 6114, 6124, 7131–7136 et à la production immobilisée 7143 ; règles immobilières spécifiques 31259/31359.
- **p.245–247 :** fournisseurs débiteurs 3411, 3413, 3417, 3418 ; clients 3421, 3423, 3424, 3425, 3427, 3428 ; cut-off et apurement des avances/consignations.
- **p.248–249 :** personnel 3431/3438 ; État débiteur 3451, 3453, 3454, 3455, 3456, 3458 ; coopérateurs débiteurs 3461, 3462, 3463, 3464, 3467, 3468.
- **p.250–252 :** autres débiteurs 3481, 3482, 3487, 3488 ; régularisations actives 3491, 3493, 3495, 3497 ; titres de placement 3501, 3502, 3504, 3506, 3508 ; écarts de conversion actif 3701 et 3702.
- **p.253–254 :** dépréciations des stocks 3911–3915 ; créances 3941, 3942, 3943, 3946, 3948 ; titres et valeurs de placement 3950, avec dotations/reprises 6394/7394.

Les règles spécifiques **R3-06 à R3-11** ont été ajoutées. Les comptes de stocks, de créances et de placement restent séparés ; les numéros spéciaux 31259 et 31359 sont conservés tels qu’imprimés.

**Statut classe 3 Titre V :** pages 240–254 relues visuellement ; règles spécifiques extraites. La validation comptable, le rapprochement normal/simplifié et les tests restent requis.

**Verdict global inchangé : NON VALIDÉ POUR LA PRODUCTION.**


## 17. Rapprochement normal / simplifié des classes 1 à 8 — 17 décembre 2026

Le rapport exhaustif de comparaison occurrence par occurrence est disponible dans `PCSC_RECONCILIATION_NORMAL_SIMPLIFIED_CLASSES_1_8.md`. Il compare les codes comme chaînes exactes et conserve les libellés littéraux. Résultats :

| Classe | Normal | Simplifié | Codes uniques normal | Codes uniques simplifié | Codes à libellé divergent | Codes à parent divergent |
|---:|---:|---:|---:|---:|---:|---:|
| 1 | 75 | 34 | 57 | 15 | 6 | 0 |
| 2 | 154 | 49 | 128 | 23 | 9 | 0 |
| 3 | 130 | 53 | 98 | 21 | 4 | 0 |
| 4 | 74 | 34 | 52 | 12 | 7 | 0 |
| 5 | 33 | 24 | 9 | 0 | 2 | 0 |
| 6 | 255 | 76 | 194 | 15 | 3 | 10 |
| 7 | 160 | 51 | 125 | 16 | 13 | 0 |
| 8 | 26 | 26 | 0 | 0 | 15 | 0 |

Les écarts de périmètre ne sont pas assimilés à des erreurs : les modèles normal et simplifié peuvent différer par granularité. Les divergences de libellé sont intégralement détaillées dans le rapport. Le rapprochement signale également que le registre d'occurrences conserve un parent simplifié composite `613/614` pour dix codes de classe 6 ; ce registre doit être resynchronisé depuis les CSV de classe avant usage opérationnel.

Le registre d'anomalies contient désormais 22 entrées, PCSC-A00 à PCSC-A21. La liste et les statuts sont reproduits dans le rapport de rapprochement. L'anomalie 1169 classe 1 simplifiée reste ouverte : les deux libellés imprimés (« Excédents » et « Déficits ») sont conservés ; la préférence exprimée pour « Déficits » est enregistrée comme proposition d'arbitrage, sans suppression de l'autre occurrence.

**Statut : rapprochement mécanique normal/simplifié réalisé ; certification visuelle ligne par ligne et arbitrages comptables toujours requis. NON VALIDÉ POUR LA PRODUCTION.**


## 12. Décision méthodologique confirmée — 19 décembre 2026

L'utilisateur valide la conservation des transcriptions littérales et la séparation des mappings opérationnels. Cette règle s'applique à toutes les classes et aux deux modèles.

- La transcription PCSC est conservée comme preuve source ; aucun arbitrage métier ne modifie les codes ou libellés bruts.
- Les anomalies et doublons restent visibles et traçables par occurrence.
- Les mappings, libellés fonctionnels et normalisations éventuelles vivent dans la couche opérationnelle, avec justification et statut.
- Le catalogue de saisie n'active que les comptes approuvés ; la présence d'une ligne dans la transcription ne suffit pas.

### Comptage exact du fichier des lignes explicitement en attente

Recomptage du fichier PCSC_EXPLICIT_UNVALIDATED_ROWS.csv sur la branche feature/Marketplace :

| Périmètre | Lignes en attente |
|---|---:|
| Classe 1 — normal, source secondaire à authentifier | 18 |
| Classe 6 — normal, audit individuel des lignes en attente | 255 |
| Classe 7 — normal, audit individuel des lignes en attente | 159 |
| Classe 8 — normal, audit individuel des lignes en attente | 26 |
| **Total** | **458** |

Les 440 lignes des classes 6 à 8 sont en attente d'audit individuel. Les 18 lignes de classe 1 restent en attente d'authentification de la source officielle. Ce fichier ne couvre pas les lignes simplifiées en attente de validation, notamment les 76 lignes de classe 6 simplifiée et les 51 lignes de classe 7 simplifiée signalées dans leurs rapports de collation.

### Écart de comptage à résoudre avant certification

L'écart apparent entre les 160 lignes de la classe 7 normale dans la matrice et les 159 lignes en attente est expliqué par une ligne déjà classée séparément dans le CSV source : le compte 7126 (libellé « Redevances pour brevets, marques droits et valeurs similaires », page imprimée 185), dont la lecture littérale et la ponctuation ont été visuellement confirmées (`SOURCE_LITERAL_VISUALLY_CONFIRMED_PUNCTUATION`). Cette ligne n'est donc pas dans le CSV des lignes en attente d'audit individuel. Le total 458 reste le décompte du fichier d'attente, pas une certification exhaustive du PCSC.

**Statut : méthode approuvée ; contrôles ligne par ligne et validation professionnelle toujours requis ; NON VALIDÉ POUR LA PRODUCTION.**


## 13. Chaîne de preuve documentaire — vérification externe du 19 décembre 2026

Une vérification des publications accessibles en ligne distingue désormais trois niveaux de preuve :

1. **Bulletin officiel / Secrétariat général du gouvernement (source officielle)** : le BO n° 4888 du 5 avril 2001 publie l'arrêté n° 441-01. Le texte de l'article premier renvoie au document annexé à l'original, intitulé « Plan comptable spécifique aux coopératives ». Le PDF du BO consulté reproduit l'arrêté, mais pas l'annexe comptable complète.
2. **ODCO (site institutionnel)** : la page ODCO présente le téléchargement de l'arrêté ; le fichier PDF directement lié consulté ne contient que l'extrait du Bulletin officiel relatif à l'arrêté. Il ne fournit donc pas, dans ce fichier, les 297 pages de l'annexe.
3. **Copie complète de 297 pages hébergée sur nyb.ma** : elle contient le plan, les deux modèles, les titres IV et V et la pagination imprimée utilisée par la collation. Cette copie est utile pour les vérifications visuelles et la comparaison, mais son hébergement n'est pas celui du BO ni de l'ODCO ; elle reste une copie secondaire tant que son identité avec l'annexe originale n'est pas authentifiée.

Conséquence : la copie complète peut servir de support de contrôle visuel provisoire, mais elle ne suffit pas à lever le statut NON_VALIDE_SOURCE_SECONDAIRE de la classe 1 ni à déclarer le référentiel juridiquement certifié. Il faut obtenir ou faire confirmer l'annexe officielle complète par l'ODCO, le CNC, le SGG ou un professionnel compétent disposant de l'exemplaire authentique.

Références consultées :
- Bulletin officiel n° 4888, SGG : https://www.sgg.gov.ma/BO/bo_fr/2001/bo_4888_fr.pdf
- Page ODCO de l'arrêté : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/
- Copie complète secondaire de 297 pages : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

**Statut documentaire : arrêté publié officiellement ; annexe complète repérée en copie secondaire, authentification de l'annexe toujours en attente.**


## 18. Addendum — réinspection définitive du regroupement 613/614 (19 décembre 2026)

La réinspection haute résolution du PDF complet de 302 pages a invalidé l'interprétation historique A15 reproduite aux sections 14, 15 et 17 ci-dessus. La page imprimée 178 affiche explicitement le regroupement **« 613/614. AUTRES CHARGES EXTERNES »**. Les pages imprimées 179 et 180 montrent 6134–6137 et 6141–6149 alignés comme subdivisions de ce regroupement ; leurs subdivisions à cinq chiffres restent enfants de leur compte de niveau inférieur.

Corrections synchronisées sur `feature/Marketplace` :
- `pcsc_candidate_class_6.csv` : parent `613/614` restauré pour 6137 et 6141–6149 ;
- `pcsc_number_preservation_register.csv` : dix occurrences normales resynchronisées ;
- `pcsc_anomaly_register.csv` : A15 requalifiée en `CLOSED_SOURCE_GROUP_PARENT_RESTORED` ;
- `PCSC_CLASS_6_TITLE_IV_COLLATION.md` et `PCSC_RECONCILIATION_NORMAL_SIMPLIFIED_CLASSES_1_8.md` : interprétation corrigée ;
- `PcscReferenceIntegrityTest.php` : assertions de parent normal/simplifié corrigées et statut A15 contrôlé.

Après synchronisation, les 255 lignes normales et 76 lignes simplifiées de classe 6 ont **zéro divergence de parent** dans le rapprochement mécanique ; les 3 divergences de libellé et les différences de périmètre (194 codes uniquement normaux, 15 uniquement simplifiés) restent documentées. Les anciens constats de parent divergent à 10 dans les sections datées du 17 décembre sont conservés comme historique et sont supersédés par le présent addendum.

Le contrôle structurel du CSV normal après correction donne 255 lignes de données, 11 colonnes, aucun code dupliqué, aucun parent manquant et aucune ligne de classe 6 dans le fichier des lignes explicitement non validées. Cela ne remplace pas l'exécution de PHPUnit sur le dépôt ni l'approbation comptable indépendante ; le domaine n'est donc pas encore déclaré validé pour la production.

## 19. Addendum — synchronisation du registre et corrections de transcription (19 décembre 2026)

Le registre pcsc_number_preservation_register.csv a été contrôlé contre les 16 catalogues Titre IV (classes 1 à 8, modèles normal et simplifié). Huit lignes d'en-tête répétées ont été retirées et huit occurrences restaurées : 2958 (classe 2 normal), 2940 (classe 2 simplifié), 6708 (classe 6 normal et simplifié), 7598 (classe 7 normal), 7509 (classe 7 simplifié) et 8800 (classe 8 normal et simplifié). Le registre contient toujours **1 254 occurrences** ; aucun en-tête parasite ni identifiant dupliqué ; les 16 groupes correspondent exactement aux CSV sources sur code, libellé, parent, niveau, type, page et statut.

Corrections connexes :
- Classe 6 : A15 corrigée ; le parent commun imprimé « 613/614 » est conservé pour 6131–6137 et 6141–6149 ; zéro divergence de parent entre modèles.
- Classe 7 : 71967 porte le libellé littéral « TCE. charges du personnel », avec le point après TCE ; 12 divergences de libellé normal/simplifié.
- Classe 8 : une seule divergence de libellé normal/simplifié, au regroupement 817 ; les 26 codes et parents sont identiques.
- Classe 1 : le catalogue normal canonique est pcsc_class_1_normal_title_v.csv (nom historique, données Titre IV p.158–160) ; 1123 est transcrit « primes d'apport » avec p minuscule. Le fichier secondaire pcsc_candidate_class_1.csv est marqué supersédé et le fichier des lignes explicitement non validées est vide.

Le rapprochement normal/simplifié a été corrigé : classe 6 = 0 divergence de parent ; classe 7 = 12 divergences de libellé ; classe 8 = 1 divergence de libellé. Les tests couvrent désormais l'intégrité intégrale du registre de préservation, la ponctuation de 71967 et le libellé 817.

PcscEsgCalculator applique des listes exactes de comptes Titre IV et exclut le crosswalk CGNC 61615. PcscResultCalculator implémente les soldes de classe 8 et le calcul facultatif 8110, sans poster d'écritures. La suite CI complète et l'approbation comptable/juridique restent à réussir ; ce travail ne constitue pas encore une validation de production.
