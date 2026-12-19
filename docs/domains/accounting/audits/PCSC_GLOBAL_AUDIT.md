# MAHLINE — Audit global de couverture du PCSC

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Date : 16 décembre 2026
- Périmètre : classes 0 à 9 du Plan comptable spécifique aux coopératives (PCSC)
- Verdict : **NON VALIDÉ — catalogue incomplet et source intégrale officielle non collationnée**
- Usage autorisé : documentation et préparation de transcription uniquement
- Usage interdit à ce stade : seeder de production, activation dans un exercice comptable, génération automatique d'écritures à partir de ce catalogue candidat.

## 1. Conclusion exécutive

Des fichiers candidats existent désormais pour les dix classes, mais leur niveau de maturité varie : classes 1 et 2 issues d'une copie secondaire, classes 3 à 8 constituées à partir des éléments fournis et de comparaisons documentaires, et classe 9 représentée par un cadre analytique indicatif.

La présence d'un fichier pour chacune des dix classes ne signifie pas que le PCSC est intégralement transcrit ni validé. Les classes 0 et 3 à 8 restent des candidats à collationner; la classe 9 doit rester configurable et ne pas être présentée comme une nomenclature obligatoire. Le statut global demeure NON VALIDÉ.

## 2. Base réglementaire et sources

### 2.1 Source institutionnelle

Le ministère des Finances référence le Plan comptable des coopératives parmi les normes adoptées par le Conseil national de la comptabilité ; il indique une adoption le 17 janvier 2001 et une mise en vigueur par l'arrêté n° 441-01 du 26 février 2001.

L'ODCO publie l'arrêté. Son article premier impose la tenue de la comptabilité conformément au document annexé à l'original de l'arrêté, intitulé « Plan comptable spécifique aux coopératives ».

Liens :
- Ministère des Finances : https://www.finances.gov.ma/fr/Nos-metiers/Pages/cnc-normes.aspx
- ODCO — arrêté : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- ODCO — page de téléchargement : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/

### 2.2 Copie de travail secondaire

Une copie scannée complète de 302 pages a été transmise dans la conversation et vérifiée directement (empreinte SHA-256 : `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`). Elle reprend le titre PCSC et contient les pages imprimées jusqu'à la page 296 pour le titre V, puis le titre VI. Une copie de travail est également repérée sur un hébergement tiers :
https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

Cette copie complète permet désormais l'audit fonctionnel et la préparation de la transcription. Son hébergement n'est pas institutionnel : elle ne constitue pas à elle seule une preuve d'authenticité réglementaire.

### 2.3 Limite bloquante

Le document ODCO consulté confirme l'arrêté n° 441-01 et son article premier, mais le PDF institutionnel accessible est l'arrêté et ne permet pas de certifier l'authenticité de la copie scannée de 302 pages transmise ici. La pagination complète du scan a été vérifiée. Le statut reste donc : source de travail complète, authentification institutionnelle de l'annexe à confirmer avant certification du catalogue.

## 3. Couverture des classes

| Classe | Intitulé | État dans le dépôt |
|---|---|---|
| 0 | Comptes spéciaux | Candidate partielle — 37 lignes |
| 1 | Comptes de financement permanent | Candidate partielle — 19 lignes |
| 2 | Comptes d'actif immobilisé | Candidate transcrite — 154 lignes |
| 3 | Actif circulant hors trésorerie | Candidate partielle — 15 lignes |
| 4 | Passif circulant hors trésorerie | Candidate partielle — 12 lignes |
| 5 | Trésorerie | Candidate partielle — 9 lignes |
| 6 | Charges | Candidate partielle — 8 lignes |
| 7 | Produits | Candidate partielle — 6 lignes |
| 8 | Comptes de résultats | Candidate partielle — 26 lignes |
| 9 | Comptes analytiques | Cadre indicatif configurable — 11 lignes |

Le détail machine-readable est maintenu dans `docs/domains/accounting/data/pcsc_class_coverage.csv`.

## 4. Contrôles disponibles

### Classe 1

- Fichier présent : `data/pcsc_candidate_class_1.csv`.
- 19 lignes candidates au total, classe et hiérarchie comprises.
- Statut de toutes les lignes : `NON_VALIDE_SOURCE_SECONDAIRE`.
- L'exhaustivité et la comparaison à l'annexe officielle ne sont pas démontrées.
- Aucun contrôle comptable de nature de solde, de compte mouvementable ou de mapping d'état n'est déclaré.

### Classe 2

- Fichier présent : `data/pcsc_candidate_class_2.csv`.
- 154 lignes de données.
- 154 codes uniques ; aucun doublon détecté.
- Aucune référence parent manquante dans le contrôle structurel documenté.
- Les lignes se pars ent avec les 11 colonnes du schéma CSV.
- Tous les enregistrements sont marqués `secondary_copy` et `NON_VALIDE_SOURCE_SECONDAIRE`.
- Le code 2510 fourni dans une première proposition n'est pas retrouvé dans la nomenclature détaillée transcrite ; le code 2511 (« Titres de participation à des organismes coopératifs ») est présent.
- Le code 24813 est conservé avec un libellé à contrôler, sans invention de libellé.
- Rapport détaillé : `audits/CLASS_2_PCSC_AUDIT.md`.

### Classes 0 et 3 à 9

- Des fichiers candidats existent maintenant pour les classes 0 et 3 à 8; un cadre indicatif configurable existe pour la classe 9.
- Les contrôles structurels CSV des classes 0 et 3 à 9 sont documentés dans les audits dédiés; ils ne constituent pas une collation réglementaire.
- Les classes 0 et 8 ont des candidats issus des éléments utilisateur, avec contrôles hiérarchiques.
- La classe 9 reprend des rubriques analytiques génériques inspirées du CGNC; elle ne doit pas être traitée comme une nomenclature PCSC obligatoire.
- Les comptes de classe 8 sont des comptes de résultats/soldes; les comptes de classe 0 sont des comptes spéciaux/hors bilan. Ne pas en déduire des écritures de gestion automatiques sans les règles de fonctionnement.

## 5. Contrôles globaux de conformité — résultat

| Contrôle | Résultat | Commentaire |
|---|---|---|
| Présence des dix classes | Fichiers candidats présents pour les dix classes | Présence de données candidates ≠ exhaustivité ni validation |
| Exhaustivité des comptes | ÉCHEC | Classes 0 et 3 à 8 candidates partielles; classe 9 cadre indicatif; classe 1 non prouvée exhaustive |
| Unicité globale des codes | NON ÉVALUABLE | Catalogue incomplet |
| Cohérence parent/enfant globale | NON ÉVALUABLE | Catalogue incomplet |
| Fidélité des libellés à l'annexe officielle | NON VALIDÉE | Source secondaire uniquement |
| Comptes mouvementables | NON VALIDÉ | À confirmer depuis les règles du PCSC |
| Sens débit/crédit | NON VALIDÉ | Ne pas déduire du seul intitulé |
| Ventilation membres/organismes coopérateurs/tiers | À implémenter et valider | Règle PCSC à contrôler dans le document complet |
| Mapping BL/CPC/ESG/TF/ETIC | NON VALIDÉ | Aucun mapping complet audité |
| Modèle normal et simplifié | NON VALIDÉ | Les deux modèles doivent être transcrits et collationnés séparément; classe 9 reste configurable |
| Validation par expert-comptable marocain | NON EFFECTUÉE | Revue professionnelle requise |

## 6. Risques à ne pas introduire

1. Ne pas mélanger le PCSC coopératives avec le PCGE général ou un plan comptable d'un autre secteur.
2. Ne pas compléter les classes manquantes par analogie avec le PCGE.
3. Ne pas traiter chaque rubrique ou poste comme un compte mouvementable.
4. Ne pas inventer les libellés, niveaux, sens de solde ou règles de fonctionnement.
5. Ne pas fusionner les modèles normal et simplifié.
6. Ne pas importer le catalogue candidat dans les données de production.
7. Ne pas générer d'écritures depuis Finance, Treasury, Sales ou Inventory avant validation des comptes et des règles de mapping.

## 7. Conditions de validation finale

Le catalogue ne pourra être déclaré validé qu'après réalisation de toutes les étapes suivantes :

1. Obtenir l'annexe PCSC complète auprès de l'ODCO, du CNC ou une copie officielle certifiée conforme.
2. Vérifier les 10 classes, les modèles normal et simplifié, la pagination, les titres et les annexes.
3. Transcrire toutes les lignes de comptes et de hiérarchie avec page source.
4. Réaliser une comparaison indépendante, page par page, entre source et CSV.
5. Contrôler les codes dupliqués, parents manquants, cycles, niveaux, longueurs et libellés.
6. Vérifier les comptes mouvementables, les sens de solde, les auxiliaires et les ventilations à partir des règles de fonctionnement.
7. Vérifier les correspondances aux états de synthèse et les éventuelles dispositions sectorielles.
8. Faire signer ou tracer la revue par un professionnel comptable marocain.
9. Publier une version immuable du catalogue validé et seulement ensuite préparer l'import de production.

## 8. Décision d'audit

**Décision : REFUS DE VALIDATION À CE STADE.**

Ce refus ne signifie pas que les deux fichiers candidats sont inutilisables pour la transcription ; il signifie qu'ils ne constituent pas encore un PCSC complet et certifié. La couverture actuelle est partielle et la source primaire intégrale n'a pas été authentifiée.

Aucune migration, aucun seeder de production et aucune activation de plan comptable ne sont autorisés par le présent audit.

## 9. Prochaine dépendance indispensable

Fournir ou obtenir le PDF intégral officiel du PCSC (annexe complète, pas uniquement l'arrêté). Il permettra la collation ligne par ligne des classes candidates, la vérification de la classe 1 et de la classe 2, et la séparation formelle des modèles normal et simplifié.


## 10. Mise à jour — candidats des classes 3 à 7 (16 décembre 2026)

À la suite des éléments transmis par l'utilisateur, des CSV candidats ont été créés pour les classes 3 à 7. Ils ne sont pas présentés comme une transcription réglementaire certifiée.

| Classe | Fichier | Lignes | Contrôle CSV |
|---|---|---:|---|
| 3 | `data/pcsc_candidate_class_3.csv` | 15 | 11 colonnes, codes uniques, parents présents |
| 4 | `data/pcsc_candidate_class_4.csv` | 12 | 11 colonnes, codes uniques, parents présents |
| 5 | `data/pcsc_candidate_class_5.csv` | 9 | 11 colonnes, codes uniques, parents présents |
| 6 | `data/pcsc_candidate_class_6.csv` | 8 | 11 colonnes, codes uniques, parents présents |
| 7 | `data/pcsc_candidate_class_7.csv` | 6 | 11 colonnes, codes uniques, parents présents |

Contrôles exécutés après récupération des fichiers depuis GitHub :
- chaque fichier des classes 3 à 7 contient exactement 11 colonnes par ligne ;
- aucun code dupliqué dans chaque classe ;
- aucun parent manquant dans la hiérarchie candidate ;
- les cinq fichiers ont été relus depuis la branche cible.

Ces résultats sont des contrôles structurels des CSV, pas une vérification de la fidélité des comptes à l'annexe officielle. Les lignes portent `NON_VALIDE_A_COLLATIONNER`.

La classe 7 appelle une vigilance particulière : le compte 716 « Subventions d'exploitation » est attesté dans le PCGE marocain, mais cela ne suffit pas à établir sa présence et ses subdivisions exactes dans le PCSC. Il reste explicitement à collationner au PCSC.

La table de couverture a été mise à jour : les classes 3 à 7 sont maintenant en état `CANDIDATE_PARTIAL_USER_INPUT`. Les classes 0, 8 et 9 restent non transcrites.

**Verdict global inchangé : NON VALIDÉ.** Le catalogue reste incomplet, la source intégrale officielle n'est pas collationnée, les modèles normal et simplifié doivent être transcrits séparément et une revue professionnelle demeure nécessaire. Aucun seeder, migration ou activation en production n'est autorisé.


## 11. Mise à jour — intégration des classes 0, 8 et 9 (16 décembre 2026)

Trois nouveaux fichiers ont été créés sur `feature/Marketplace` :
- `data/pcsc_candidate_class_0.csv` : 37 lignes, nomenclature candidate fournie par l'utilisateur.
- `data/pcsc_candidate_class_8.csv` : 26 lignes, nomenclature candidate fournie par l'utilisateur; les nœuds hiérarchiques intermédiaires nécessaires aux comptes détaillés ont été ajoutés et doivent être collationnés.
- `data/pcsc_candidate_class_9.csv` : 11 lignes, squelette 90–99 de comptabilité analytique inspiré du CGNC. Ce fichier est expressément un cadre indicatif configurable, pas un plan obligatoire du PCSC.

Contrôles structurels exécutés après récupération des trois fichiers depuis GitHub : 11 colonnes par ligne, codes uniques et aucun parent manquant. Résultats : classe 0 = 37 lignes; classe 8 = 26; classe 9 = 11. Ces contrôles ne prouvent pas l'exactitude réglementaire.

La classe 8 est corroborée dans le CGNC marocain pour les soldes d'exploitation, financier, courant, non courant, avant impôts et après impôts. La classe 9 est laissée configurable dans MAHLINE; les axes analytiques peuvent distinguer activités, produits/services, projets et opérations avec coopérateurs, organismes coopératifs et tiers. La classe 0 doit être collationnée sans extrapolation depuis le PCGE.

Rapport détaillé : `audits/PCSC_CLASSES_0_8_9_AUDIT.md`.

**Verdict global inchangé : NON VALIDÉ.** Les dix classes disposent désormais d'un fichier candidat ou d'un cadre analytique, mais le catalogue n'est pas exhaustif ni validé sur l'annexe officielle intégrale. Aucun seeder, migration ou usage en production n'est autorisé.


## 12. Mise à jour — source intégrale vérifiée et audit fonctionnel du titre V (16 décembre 2026)

La copie PDF transmise par l'utilisateur a été vérifiée directement avec les métadonnées PDF : **302 pages**, taille 16 647 983 octets, SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`. Le titre V commence à la page imprimée 211 et se termine à la page imprimée 296. L'affirmation antérieure selon laquelle le fichier s'arrêtait à la page imprimée 156 provenait d'une lecture partielle de l'index et est remplacée par cette vérification du fichier complet.

Le document `audits/PCSC_TITLE_V_FUNCTIONAL_AUDIT.md` a été ajouté à la branche. Il synthétise les règles de fonctionnement des classes 1 à 8, les liens avec les domaines MAHLINE, les contrôles à prévoir et les lacunes des CSV candidats.

### Résultats fonctionnels majeurs

- Classe 1 : le compte 1111 dépend de l'admission juridiquement acquise et doit rester cohérent avec le registre des membres ; 3461/3462/1119 distinguent apport, capital appelé et non appelé ; 4461 porte le remboursement des parts.
- Classe 2 : la capitalisation R&D (2210) est exceptionnelle et conditionnelle ; les amortissements, dépréciations, sorties et produits de cession doivent suivre les comptes de contrepartie PCSC.
- Classe 3 : le stock est ventilé en marchandises, matières/fournitures, produits en cours, intermédiaires/résiduels et produits finis ; les variations de stocks sont distinctes par catégorie.
- Classe 4 : comptes auxiliaires fournisseurs, clients, personnel, organismes sociaux, État et coopérateurs ; reclassement des soldes anormaux débiteurs/créditeurs entre classes 3 et 4.
- Classe 5 : chèques en circulation, virements de fonds, banques, caisse, régies, crédits et soldes créditeurs ; comptes de passage à solder.
- Classes 6 et 7 : séparation exploitation, financier et non courant, avec rattachement à l'exercice et comptes dédiés aux variations de stocks, subventions, immobilisations produites, reprises et transferts.
- Classe 8 : comptes de calcul des résultats du CPC/ESG ; 8110 et 8140 sont facultatifs, 8171/8179 sont facultatifs, et 8800 est soldé vers 1191/1199 selon le signe du résultat.
- Le modèle simplifié doit rester séparé du modèle normal ; le titre V renvoie aux regroupements spécifiques du modèle simplifié.

### Écart juridique détecté

Le PCSC de 2001 contient des références à l'ancienne loi 24-83, notamment une affectation de 2 % au fonds d'éducation et de formation. L'article 106 de la loi 112-12 abroge la loi 24-83. L'article 69 actuel maintient l'affectation de 10 % à la réserve légale jusqu'à ce qu'elle atteigne le montant du capital, puis permet les affectations du solde qu'il énumère. Il ne reprend pas l'obligation générale de 2 % telle que décrite dans le PCSC au regard de l'ancienne loi. MAHLINE doit conserver le compte 1153 dans le référentiel source, mais ne pas appliquer automatiquement ce prélèvement de 2 %.

Références légales :
- ODCO, arrêté 441-01 : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- ODCO, loi 112-12, articles 68, 69, 71 et 106 : https://www.odco.gov.ma/wp-content/uploads/2023/09/loi-n-112.12-relative-aux-cooperatives-VF.pdf

**Verdict inchangé : NON VALIDÉ.** Le titre V est désormais audité fonctionnellement, mais les fichiers CSV restent incomplets et doivent être transcrits/collationnés compte par compte, en séparant les modèles normal et simplifié. Aucun seeder, aucune migration de catalogue et aucune activation en production ne sont autorisés avant validation.

## 12. Avancement de la collation directe du scan — 16 décembre 2026

Les CSV du modèle normal des classes 3, 4, 5, 7 et 8 ont été reconstruits depuis les images du Titre IV du scan transmis dans la conversation. Cette reconstruction ne vaut pas validation réglementaire finale.

| Classe | Lignes | Pages imprimées du Titre IV | État |
|---|---:|---:|---|
| 3 | 130 | 167–171 | Titre IV reconstruit ; Titre V et simplifié à faire |
| 4 | 74 | 173–175 | Titre IV reconstruit ; Titre V et simplifié à faire |
| 5 | 33 | 176–177 | Titre IV reconstruit ; Titre V et simplifié à faire |
| 7 | 160 | 186–190 | Titre IV reconstruit ; Titre V et simplifié à faire |
| 8 | 26 | 191–192 | Titre IV reconstruit ; Titre V et simplifié à faire |

Contrôles CSV relancés sur les cinq fichiers depuis `feature/Marketplace` :
- nombre de colonnes : 11 pour chaque ligne ;
- codes dupliqués : aucun ;
- parents manquants : aucun.

Ces contrôles démontrent la cohérence technique de la hiérarchie déclarée, mais ne garantissent pas l'exactitude de chaque transcription. Une lecture OCR de la subdivision 71967/71977 de la classe 7 reste à vérifier visuellement.

Les classes 0, 1, 2 et 6 n'ont pas encore été reconstruites intégralement selon cette méthode directe. Les modèles simplifiés des classes 2 à 8 restent à collationner séparément. Les règles de fonctionnement du Titre V doivent encore être relevées pour les classes 3 à 8.

**Verdict global inchangé : NON VALIDÉ.** Aucun seeder, aucune migration comptable, aucune génération automatique d'écriture et aucune activation en production.

## 9. Mise à jour de collation — 16 décembre 2026 (session en cours)

Les transcriptions du Titre IV ont été reprises directement sur le scan fourni, avec les deux modèles séparés :

| Classe | Modèle normal | Modèle simplifié | État |
|---|---|---|---|
| 0 | Aucun tableau de classe 0 identifié dans les tableaux du Titre IV | Aucun tableau de classe 0 identifié | Hors nomenclature PCSC confirmée ; éventuel usage interne distinct |
| 1 | 75 lignes, pages 159–161 | 14 lignes, page 155 (fichier existant, à reprendre visuellement) | Normal collationné ; simplifié et Titre V à vérifier |
| 2 | 154 lignes, pages 162–167 | 49 lignes, pages 196–198 | Deux modèles transcrits séparément ; Titre V et correspondances à vérifier |
| 3–8 | Candidats normaux reconstruits dans les fichiers dédiés | À transcrire séparément | Titre V restant à relever |
| 9 | Aucun tableau de classe 9 identifié | Aucun tableau de classe 9 identifié | Cadre analytique configurable, non normatif |

### Corrections documentées
- Classe 1 : correction des références de pages qui pointaient à tort vers le Titre V ; corrections 1111, 1158 ; retrait des codes 1353 et 1357 non présents dans le tableau vérifié ; ajout des nœuds hiérarchiques manquants 141, 160, 171 et 172.
- Classe 2 : modèle normal référencé aux pages imprimées 162–167 ; modèle simplifié nouvellement transcrit aux pages 196–198. Le code 24813 reste à contrôler sur l'image, sans libellé inventé.
- Classes 0 et 9 : le Titre IV du scan ne présente pas ces classes comme classes réglementaires des modèles normal et simplifié. Le fichier classe 0 reste un candidat interne non normatif ; la classe 9 reste analytique configurable.

Les statuts de couverture machine-readable sont dans `docs/domains/accounting/data/pcsc_class_coverage.csv`. Le verdict global demeure **NON VALIDÉ** : il reste à collationner les modèles simplifiés des autres classes et le Titre V pour toutes les classes concernées.

## 10. Avancement — classe 3 modèle simplifié

Le tableau du modèle simplifié de la classe 3 a été transcrit séparément dans `docs/domains/accounting/data/pcsc_class_3_simplified_title_iv.csv` (53 lignes, pages imprimées 199–200). Le rapport associé est `docs/domains/accounting/audits/PCSC_CLASS_3_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription relève une anomalie apparente à ne pas corriger par supposition : le libellé de regroupement « Débiteurs divers » est associé au code 348, alors que les comptes détaillés visibles portent des codes 3471, 3473, 3475, 34751, etc. Une revue visuelle indépendante doit confirmer si le code de regroupement est 347 ou 348. La classe 3 ne sera pas déclarée validée avant résolution et collation du Titre V.


## 11. Avancement — classe 4 modèle simplifié

Le Titre IV de la classe 4 du modèle simplifié a été transcrit dans `docs/domains/accounting/data/pcsc_class_4_simplified_title_iv.csv` (**34 lignes**, pages imprimées **201–202**). Le rapport dédié est `docs/domains/accounting/audits/PCSC_CLASS_4_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription comprend les rubriques 44 (dettes du passif circulant) et 45 (autres provisions pour risques et charges), avec les postes 441, 446, 447, 449 et 450. Les subdivisions 44752, 44754, 44755, 44756 et 44758 sont rattachées au compte 4475 selon l'indentation visible du tableau.

Le modèle normal et le modèle simplifié restent distincts. Le Titre V, les correspondances entre modèles et les contrôles opérationnels ne sont pas encore collationnés pour cette classe. Aucun sens de solde, règle d'écriture ou comportement automatique n'est déduit de cette nomenclature.

**Verdict global inchangé : NON VALIDÉ.** Le travail continue sur les classes simplifiées restantes avant de passer à l'étape suivante.


## 12. Avancement — classe 5 modèle simplifié

Le Titre IV de la classe 5 du modèle simplifié a été transcrit dans `docs/domains/accounting/data/pcsc_class_5_simplified_title_iv.csv` (**24 lignes**, page imprimée **203**). Le rapport dédié est `docs/domains/accounting/audits/PCSC_CLASS_5_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription couvre 51 (trésorerie - actif : 511, 514, 516), 55 (trésorerie - passif : 552, 554) et 59 (provisions pour dépréciation des comptes de trésorerie : 590/5900). Le modèle normal et le modèle simplifié sont conservés séparément.

Le Titre V reste à collationner pour les règles de fonctionnement, notamment les rapprochements, comptes de passage et contrôles de clôture. Ces règles ne sont pas déduites des seuls intitulés du Titre IV.

**Verdict global inchangé : NON VALIDÉ.**


## 13. Avancement — classe 6 modèle simplifié

Le Titre IV de la classe 6 du modèle simplifié a été transcrit dans `docs/domains/accounting/data/pcsc_class_6_simplified_title_iv.csv` (**76 lignes**, pages imprimées **204–206**). Le rapport dédié est `docs/domains/accounting/audits/PCSC_CLASS_6_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription couvre les charges d'exploitation (61), financières (63), non courantes (65) et les impôts sur les résultats (67). Le regroupement imprimé `613/614` est conservé comme tel, sans le normaliser arbitrairement. Le modèle normal (255 lignes candidates) et le modèle simplifié (76 lignes) restent séparés.

Le Titre V et les correspondances entre modèles restent à collationner. Les règles de débit/crédit, de stock, d'amortissement, de provision, de taxes et de clôture ne sont pas déduites de la nomenclature seule.

**Verdict global inchangé : NON VALIDÉ.**


## 14. Avancement — classe 7 modèle simplifié

Le Titre IV de la classe 7 du modèle simplifié a été transcrit dans `data/pcsc_class_7_simplified_title_iv.csv` (**51 lignes**, pages imprimées **207–208**). Le rapport dédié est `audits/PCSC_CLASS_7_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription couvre les produits d'exploitation (71 : ventes de marchandises, biens et services, variations de stocks, immobilisations produites par la coopérative pour elle-même, subventions, autres produits et reprises/transferts), les produits financiers (73) et les produits non courants (75). Le code **7307 — Produits financiers divers** a été vérifié visuellement ; l'OCR initial avait confondu les chiffres.

Le modèle normal (160 lignes candidates) et le modèle simplifié (51 lignes) restent séparés. Le Titre V et les correspondances entre modèles restent à collationner. Aucun compte mouvementable, sens de solde ou schéma d'écriture n'est déduit du seul Titre IV.

**Verdict global inchangé : NON VALIDÉ.** La classe 7 a désormais ses deux transcriptions du Titre IV, mais les règles Titre V et les contrôles croisés restent à achever.


## 15. Avancement — classe 8 modèle simplifié

Le Titre IV de la classe 8 du modèle simplifié a été transcrit dans `data/pcsc_class_8_simplified_title_iv.csv` (**26 lignes**, pages imprimées **209–210**). Le rapport dédié est `audits/PCSC_CLASS_8_SIMPLIFIED_TITLE_IV_COLLATION.md`.

La transcription couvre les résultats d'exploitation (81 : résultat d'exploitation, marge brute, valeur ajoutée, excédent/insuffisance brut d'exploitation), financier (83), courant (84), non courant (85), avant impôts (86) et après impôts (88). Les comptes 8171 et 8179 restent distincts, conformément au tableau.

Les modèles normal et simplifié disposent désormais chacun d'une transcription du Titre IV pour la classe 8. Les règles de calcul, les comptes facultatifs, les soldes et les écritures de clôture restent à contrôler dans le Titre V et les correspondances entre modèles.

**Verdict global inchangé : NON VALIDÉ.** Les transcriptions simplifiées des classes 1 à 8 sont désormais présentes dans des fichiers séparés ; le Titre V, les correspondances, les contrôles transversaux et les anomalies résiduelles doivent encore être vérifiés avant toute validation.


## 14. Addendum — classe 1, revue fonctionnelle du Titre V (16 décembre 2026)

La fiche dédiée `PCSC_CLASS_1_TITLE_V_FUNCTIONAL_AUDIT.md` a été ajoutée sur `feature/Marketplace`. Elle reprend les règles fonctionnelles de la classe 1 déjà extraites dans l'audit Titre V et les transforme en contrôles d'acceptation MAHLINE : admission juridiquement validée avant capital, séparation souscrit/appelé/libéré, gestion contrôlée des sorties et remboursements, traitement des subventions, provisions, dettes de financement, comptes de liaison et écarts de conversion.

Correction de nomenclature à préserver : le compte « Autres réserves réglementées » du modèle normal est **1158**, pas 1155. Le modèle simplifié reste distinct (notamment 116, 117, 1300, 1400 et 1500) ; ne pas injecter les subdivisions du modèle normal dans son catalogue.

Point juridique : la loi 112-12, article 69, prévoit l'affectation de 10 % des excédents nets à la réserve légale jusqu'à concurrence du montant du capital et la reprise du prélèvement si la réserve repasse sous ce montant. L'article 106 abroge la loi 24-83. Les règles historiques du PCSC faisant référence à cette ancienne loi ne doivent donc pas être exécutées automatiquement sans base juridique actuelle.

**Statut de la classe 1 :** nomenclature Titre IV présente pour les deux modèles ; extraction Titre V documentée ; validation finale suspendue à la revue visuelle de toutes les pages de la source intégrale et à la validation comptable/juridique. Aucun seeder, migration ni moteur d'écritures n'est activé.

**Limite de cet addendum :** le tableau et les constats des sections précédentes sont un instantané historique et contiennent des états de couverture qui doivent être relus à la lumière des mises à jour de `pcsc_class_coverage.csv`. Ne pas utiliser leurs anciens décomptes comme état actuel.


## 15. Addendum — audit transversal des classes 0 à 9 (16 décembre 2026)

Le rapport de référence détaillé est désormais `audits/PCSC_AUDIT_COMPLET_CLASSES_0_9.md`. Il remplace les anciens tableaux d'avancement historiques lorsqu'ils divergent des fichiers actuellement présents.

Constats importants confirmés sur `feature/Marketplace` :
- les classes 1 à 8 possèdent maintenant chacune un fichier candidat normal et un fichier simplifié, mais leur présence ne vaut pas validation ;
- classe 0 : aucun tableau de classe 0 identifié dans les tableaux Titre IV contrôlés ; candidat interne non normatif ;
- classe 9 : squelette analytique inspiré du CGNC, configurable et non obligatoire dans le catalogue PCSC ;
- classe 1 simplifiée : CSV actuel tronqué (14 lignes) et mauvaise pagination ; les pages imprimées 194–195 du scan contiennent davantage de subdivisions ;
- classe 1 : divergence interne 1158 au Titre IV / 1155 au Titre V, à conserver et arbitrer ;
- classe 2 : libellé 24813 non résolu ;
- classe 3 simplifiée : anomalie de regroupement 348/347 non résolue ;
- classe 6 normal : colonnes décalées, la page source est placée dans le champ `model` ; fichier non importable avant correction ;
- classe 6 : le regroupement imprimé `613/614` doit être géré explicitement par le validateur hiérarchique.

Un contrôle structurel des 18 CSV présents a trouvé des codes uniques et aucun parent absent dans les données analysées. Ce contrôle a aussi révélé qu'un simple comptage de colonnes ne détectait pas le décalage sémantique de la classe 6. Les validations de schéma doivent donc être faites par nom de colonne et par valeur attendue, pas seulement par nombre de champs.

La couverture machine-readable a été actualisée dans `data/pcsc_class_coverage.csv`. Les nombres de lignes sont des volumes de fichiers candidats, non des comptes certifiés de l'annexe.

**Décision : NON VALIDÉ POUR LA PRODUCTION.** Corriger la transcription simplifiée de classe 1, le schéma CSV normal de classe 6 et résoudre les anomalies ouvertes avant de construire les règles d'écritures et les tests d'intégration. Ne pas avancer à l'étape moteur comptable tant que ces corrections documentaires ne sont pas faites.


## 16. Corrections documentaires — classe 1 simplifiée et classe 6 normal

Le rapport détaillé `PCSC_AUDIT_COMPLET_CLASSES_0_9.md` a été mis à jour.

- Classe 1 simplifiée : transcription portée à 34 lignes de données, sur les pages imprimées 194–195 vérifiées visuellement. La double occurrence du code 1169 est conservée et signalée comme anomalie source bloquante ; 1175 est transcrit tel qu'imprimé, sans créer 1174.
- Classe 6 normal : les 255 lignes du CSV ont été réalignées. Toutes portent désormais `model=normal`, la colonne `source_printed_page` contient les pages 178–185, et les autres champs sont replacés dans leur colonne prévue. Le nœud `613/614` reste conservé.

La couverture machine-readable a été mise à jour. Ces corrections ne lèvent pas le statut global NON VALIDÉ POUR LA PRODUCTION : les anomalies source, la collation complète Titre V et les autres écarts du rapport restent à traiter.


Contrôle complémentaire après réécriture classe 6 : un second en-tête CSV identique était présent comme première ligne de données ; il a été supprimé. Le fichier contient maintenant exactement un en-tête et 255 lignes de données. Le contrôle des colonnes porte sur les 11 champs, pas uniquement sur le nombre de séparateurs.


## Addendum — audit de traduction (16 décembre 2026)

Un contrôle de l'arborescence des traductions `lang/fr`, `lang/ar` et `lang/en` a été effectué. Aucun dictionnaire dédié aux comptes PCSC n'est présent. Les fichiers `finance.php` trouvés concernent l'interface de facturation et les reçus, pas les libellés comptables du PCSC.

Le statut exact est donc : **traductions PCSC arabe et anglaise absentes ; qualité de traduction non évaluable**. Le rapport détaillé `audits/PCSC_TRANSLATION_AUDIT.md` définit le modèle de données, les contrôles terminologiques et les conditions de validation.

Le périmètre reste : classes 1 à 8, avec modèles normal et simplifié distincts. Les classes 0 et 9 ne sont pas confirmées comme classes réglementaires. Les anomalies 1169, 1158/1155, 24813 et 348/347 doivent rester visibles et ne pas être corrigées par traduction.

Les corrections précédentes sont maintenues : classe 1 simplifiée = 34 lignes (pages imprimées 194–195) ; classe 6 normal = 255 lignes, structure CSV corrigée et doublon d'en-tête retiré. Cela ne constitue pas une validation exhaustive de tous les libellés.

**Verdict maintenu : NON VALIDÉ POUR LA PRODUCTION.** Ne pas activer ni importer le catalogue avant collation intégrale, traduction contrôlée et validation comptable.


## Addendum — arbitrage documenté des comptes 1155/1158 et 24813 (16 décembre 2026)

### Classe 1 — poste 115 « Autres réserves »

La confrontation visuelle du scan fourni confirme deux lectures différentes :
- Titre IV, page imprimée 158 : le tableau affiche littéralement `1158 — Autres réserves réglementées` ;
- Titre V, page imprimée 218 : le texte de fonctionnement indique que sont portées au crédit du compte `1155` les réserves autres que la réserve légale et celles inscrites aux comptes 1153 et 1154 ; le même paragraphe indique que les comptes 1151, 1152 et 1155 sont débités lors des prélèvements.

La règle de rapprochement proposée et retenue pour le référentiel opérationnel MAHLINE est désormais :
- `1155 — Réserves réglementées` : compte fonctionnel associé aux réserves constituées en vertu de dispositions légales/réglementaires, sur la base du Titre V ;
- `1158 — Autres réserves` : compte distinct de réserves diverses, sans confondre son libellé opérationnel avec la lecture littérale du scan.

**Traçabilité impérative :** le CSV de transcription source conserve la lecture littérale du Titre IV. La réconciliation opérationnelle est isolée dans `data/pcsc_class_1_reserve_reconciliation.csv`. Ainsi, le rapport ne prétend pas que le scan Titre IV imprime 1155, ni que le libellé littéral imprimé en 1158 est « Autres réserves ». La qualification de « coquille matérielle de l'édition » est l'explication retenue pour arbitrage, mais elle doit rester documentée comme interprétation de rapprochement, pas comme altération silencieuse de la source.

### Classe 2 — compte 24813

La vérification visuelle de la page imprimée 163 du Titre IV confirme la séquence :
- 2481 — Titres immobilisés (droits de créance) ;
- 24811 — Obligations ;
- 24813 — code imprimé sans libellé sur le scan fourni ;
- 24818 — Bons divers.

Le libellé `Bons d'équipement` est maintenant enregistré comme **libellé de rapprochement issu du CGNC**, et non comme transcription littérale d'un libellé visible sur la page PCSC. Le CSV classe 2 porte le statut `CROSSWALK_LABEL_FROM_CGNC_NOT_PRINTED_IN_PCSC_SCAN` et une note explicite sur cette provenance. Le rattachement hiérarchique 24813 → 2481 est conservé.

### Conséquence sur l'audit

Les anciens constats « 1158/1155 non résolu » et « 24813 libellé inconnu » sont remplacés par des décisions de rapprochement documentées. Les écarts ne sont pas effacés : la différence entre transcription littérale et libellé opérationnel reste traçable. Les deux décisions ne suffisent pas à elles seules à certifier l'intégralité des classes 1 et 2 ni le PCSC pour la production.


## Addendum — état documentaire de la classe 6 après réinspection du regroupement 613/614 (19 décembre 2026)

La réinspection haute résolution du PDF complet de 302 pages a confirmé que la page imprimée 178 porte explicitement le regroupement « 613/614 — AUTRES CHARGES EXTERNES ». Les comptes 6131–6137 et 6141–6149 en dépendent dans les deux modèles. L'ancienne anomalie A15, qui rattachait 6137 et 6141–6149 directement à 61 dans le modèle normal, était une mauvaise interprétation de la hiérarchie et a été corrigée.

Les corrections sont synchronisées dans le candidat normal, le registre de préservation des occurrences, le registre des anomalies, les rapports de collation et le test `PcscReferenceIntegrityTest`. Le rapprochement de classe 6 est maintenant de 255 lignes normales et 76 simplifiées, avec 194 codes uniquement normaux, 15 uniquement simplifiés, 3 divergences de libellé et **aucune divergence de parent**. Les 14 règles R6 du Titre V restent en attente d'approbation comptable indépendante.

Un contrôle CI du commit précédent a échoué à l'étape de formatage PHP à cause de trois chaînes de test mal délimitées par des apostrophes. Ces chaînes ont été corrigées dans le commit suivant ; un nouveau contrôle CI est en cours. Le statut global reste **NON VALIDÉ POUR LA PRODUCTION** jusqu'à réussite des tests, contrôle du catalogue réellement importé, validation des autres classes et approbation comptable/juridique requise.


## Addendum — état de collation, registre et calculateurs (19 décembre 2026)

### Source et transcription

Le PDF complet de 302 pages a été matérialisé et son SHA-256 vérifié : `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`. La classe 6 a été corrigée sur le regroupement source `613/614` : 6131–6137 et 6141–6149 en dépendent dans les deux modèles ; A15 est requalifiée et le rapprochement de classe 6 compte désormais zéro divergence de parent.

La classe 7 conserve le code source `71967` et son libellé exact « TCE. charges du personnel » (point après TCE). La classe 8 conserve 26 codes dans chaque modèle, mêmes parents et une seule divergence de libellé au regroupement 817.

La classe 1 normale utilise le catalogue canonique `pcsc_class_1_normal_title_v.csv` (nom historique, contenu Titre IV p.158–160). Le code 1123 est transcrit « primes d'apport » avec p minuscule. Le fichier `pcsc_candidate_class_1.csv` est un ancien doublon secondaire désormais marqué `SUPERSEDED_NOT_AUTHORITATIVE`; les 18 lignes qu'il faisait apparaître dans le fichier des lignes non validées ont été retirées. Le fichier explicite des lignes non validées ne contient plus de données.

### Registre de préservation des occurrences

Huit lignes d'en-tête parasites ont été retirées du registre et huit occurrences manquantes restaurées : 2958, 2940, 6708 dans les deux modèles, 7598, 7509 et 8800 dans les deux modèles. Le registre reste à **1 254 occurrences**, sans en-tête parasite ni identifiant dupliqué ; les 16 groupes (classes 1 à 8, normal et simplifié) correspondent aux catalogues Titre IV sur code, libellé, parent, niveau, type, page et statut. Les deux occurrences simplifiées du code 1169 restent distinctes.

### Calculs et limites

`PcscEsgCalculator` utilise désormais des listes exactes de comptes Titre IV ; le code de rapprochement CGNC 61615 est exclu et le code PCSC littéral 61515 est conservé pour le modèle normal. `PcscResultCalculator` implémente les soldes 8100, 8300, 8400, 8500, 8600 et 8800, le 8110 facultatif, ainsi que le compte indicatif 1191/1199 selon le signe. Il ne poste aucune écriture. Les calculateurs 8140 et 8171/8179 restent spécialisés.

Le contrôle CI complet est en cours après les corrections de tests et de calculateurs. Le domaine ne doit pas être déclaré validé pour la production avant réussite de la suite complète, validation des écritures de clôture et approbation comptable/juridique indépendante. L'affectation du résultat doit respecter le droit coopératif actuel et les décisions valides de la coopérative.
