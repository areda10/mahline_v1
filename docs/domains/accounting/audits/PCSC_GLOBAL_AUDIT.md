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

Une copie complète de 297 pages est repérée sur un hébergement tiers :
https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

Elle reprend le titre PCSC et l'arrêté 441-01 et permet d'identifier la structure et certaines pages du plan. Son hébergement n'est pas institutionnel. Elle est utilisable comme support de transcription candidate, pas comme preuve de conformité réglementaire.

### 2.3 Limite bloquante

Le document institutionnel consulté confirme l'arrêté mais l'extraction disponible ne donne pas l'annexe complète. Le téléchargement ODCO est annoncé comme un fichier unique de 266 Ko, mais il n'a pas été possible de vérifier que ce fichier contient l'intégralité de l'annexe de 297 pages. La source officielle complète doit être obtenue et collationnée avant validation.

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
