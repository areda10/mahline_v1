# Audit de transcription candidate — classes 0, 8 et 9 du PCSC

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Date : 16 décembre 2026
- Statut : **candidats non validés réglementairement**
- Modèles : classe 8 et classe 0 marquées « normal » comme hypothèse de travail; classe 9 est un cadre analytique indicatif/configurable.

## 1. Sources et force probante

- L'arrêté ODCO n° 441-01 confirme à son article premier que les coopératives doivent tenir leur comptabilité conformément au document annexé intitulé PCSC. Le PDF officiel accessible contient l'arrêté, mais l'annexe complète n'est pas extractible dans la source consultée.
- Pour la classe 8, la structure 81, 83, 84, 85, 86 et 88, ainsi que les comptes 8100, 8110, 8140, 8171, 8179, 8300, 8400, 8500, 8600 et 8800, est corroborée par le CGNC marocain. Cela ne remplace pas la collation avec l'annexe PCSC.
- Pour la classe 9, les rubriques 90 à 99 reprennent un cadre classique de comptabilité analytique décrit dans des ressources CGNC/PCGE. Ce cadre ne doit pas être traité comme une liste de comptes PCSC obligatoire et exhaustive : la structure analytique doit rester configurable selon la coopérative.
- Pour la classe 0, les comptes ont été transcrits depuis les éléments fournis par l'utilisateur. Leur numérotation, leur hiérarchie et leurs libellés doivent être vérifiés contre l'annexe PCSC; ne pas les compléter par analogie PCGE.

Sources :
- Arrêté ODCO n° 441-01 : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- CGNC marocain (copie de consultation) : https://www.befec.ma/documentation/comptabilite/Plan_comptable/CGNC/cgnc.pdf
- Copie secondaire de travail PCSC : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

## 2. Fichiers intégrés

| Classe | Fichier | Lignes candidates, classe incluse |
|---|---|---:|
| 0 | `data/pcsc_candidate_class_0.csv` | 37 |
| 8 | `data/pcsc_candidate_class_8.csv` | 26 |
| 9 | `data/pcsc_candidate_class_9.csv` | 11 |

Les lignes de classe 0 et 8 portent `NON_VALIDE_A_COLLATIONNER`. La classe 9 porte un statut de cadre indicatif non normatif à configurer. Les nœuds hiérarchiques intermédiaires de classe 8 (810, 811, 814, 830, 840, 850, 860, 880) ont été ajoutés uniquement pour relier les comptes détaillés; ils doivent être confirmés dans la source primaire.

## 3. Audit par classe

### Classe 0 — comptes spéciaux

Les rubriques candidates couvrent bilan d'ouverture, bilan de clôture, comptes d'ordre, engagements donnés, engagements reçus, crédit-bail et autres comptes spéciaux. Les libellés explicatifs fournis entre parenthèses sont conservés comme notes, et non comme règles de comptabilisation. Les engagements des membres, garanties et subventions notifiées ne doivent pas générer automatiquement une écriture de bilan ou un produit tant que les conditions de reconnaissance et le fonctionnement des comptes ne sont pas validés.

### Classe 8 — comptes de résultats

La nomenclature candidate correspond aux soldes d'exploitation, financiers, courant, non courant, avant impôts et après impôts. Les comptes de classe 8 servent à calculer/présenter les soldes; ils ne doivent pas être considérés comme comptes de saisie ordinaires sans validation des règles de fonctionnement et de clôture. Le transfert du résultat après impôts vers 1191 ou 1199 ne doit pas être automatisé sur la seule base de cette liste : il faut valider les écritures de clôture PCSC et les règles coopératives applicables.

### Classe 9 — analytique

La liste 90 à 99 est un squelette fonctionnel, pas un plan de comptes statutaire imposé à chaque coopérative. Pour MAHLINE, prévoir des axes analytiques et sections configurables : activité, produit/service, site, projet, canal, opérations avec coopérateurs, organismes coopératifs et tiers. Le suivi coopérateurs/non-coopérateurs doit être un axe de ventilation contrôlé; ne pas créer des sous-comptes obligatoires sans preuve normative. La comptabilité analytique doit se réconcilier avec la comptabilité générale sans altérer les écritures légales.

## 4. Contrôles structurels exécutés depuis GitHub

| Fichier | Lignes | Colonnes | Codes uniques | Parents manquants |
|---|---:|---:|---|---:|
| Classe 0 | 37 | 11 par ligne | Oui | 0 |
| Classe 8 | 26 | 11 par ligne | Oui | 0 |
| Classe 9 | 11 | 11 par ligne | Oui | 0 |

Ces contrôles valident le parsing CSV, l'unicité des codes et l'existence des parents déclarés dans chaque fichier. Ils ne prouvent ni l'exhaustivité, ni la fidélité réglementaire des libellés, ni le caractère mouvementable des comptes.

## 5. Verdict

**NON VALIDÉ — TRANSCRIPTION CANDIDATE / CADRE ANALYTIQUE INDICATIF.**

Aucun seeder, migration ou catalogue de production ne doit être construit à partir de ces fichiers avant collation page par page avec l'annexe officielle complète, distinction des modèles normal et simplifié, contrôle des règles de fonctionnement et revue par un professionnel comptable marocain.

## 6. Résultat de la vérification directe du Titre IV sur le scan fourni

La lecture des pages du chapitre « Plan de comptes — modèle normal » et du chapitre « Plan de comptes — modèle simplifié » confirme que les nomenclatures réglementaires présentées commencent à la classe I et vont jusqu'à la classe VIII. Les tableaux consultés ne présentent pas de classe 0 ni de classe 9 comme classes PCSC réglementaires.

Conséquences :
- **Classe 0** : le fichier `pcsc_candidate_class_0.csv` est un référentiel interne candidat, pas une nomenclature PCSC confirmée. Il ne doit pas être inclus dans le catalogue légal normal/simplifié ni présenté comme imposé par l'arrêté.
- **Classe 9** : le fichier `pcsc_candidate_class_9.csv` reste un cadre analytique configurable, hors nomenclature générale PCSC reproduite dans les tableaux du Titre IV. Les axes analytiques doivent être définis séparément et ne pas être confondus avec les classes légales.
- **Classe 8** : elle est bien présente au Titre IV du modèle normal (pages imprimées 191–192) et doit rester dans le périmètre de collation des classes PCSC. Le modèle simplifié sera contrôlé dans son tableau propre.

Cette conclusion est fondée sur les tableaux effectivement présents dans le scan transmis. Elle ne prétend pas qu'une coopérative ne puisse jamais utiliser des comptes internes ou analytiques hors plan général ; elle distingue leur usage interne de la nomenclature PCSC réglementaire.
