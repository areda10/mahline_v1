# MAHLINE — Audit complet du PCSC, classes 0 à 9

- Dépôt : `areda10/mahline_v1`
- Branche auditée : `feature/Marketplace` (aucune modification de `main`)
- Date : 16 décembre 2026
- Source primaire de travail : PDF fourni dans la conversation, `plan-comptable-des-coppératives.pdf`
- Empreinte SHA-256 vérifiée : `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Pagination du fichier : 302 pages
- Objet : vérifier le périmètre PCSC, les modèles normal et simplifié, les CSV présents, leur hiérarchie, leurs métadonnées et les règles de fonctionnement déjà extraites.
- Verdict : **NON VALIDÉ POUR LA PRODUCTION**. Le dépôt contient une base substantielle, mais plusieurs défauts documentaires et techniques bloquent la certification.

## 1. Résumé exécutif

L'audit confirme que le Titre IV du document présente les classes comptables 1 à 8 dans les modèles normal et simplifié. Les classes 0 et 9 des fichiers candidats du dépôt ne sont pas établies comme classes réglementaires du PCSC par les tableaux de nomenclature contrôlés : elles doivent rester hors catalogue PCSC obligatoire.

Les fichiers du dépôt couvrent actuellement :

| Classe | Normal | Simplifié | Total de lignes de données |
|---|---:|---:|---:|
| 1 | 75 | 14 | 89 |
| 2 | 154 | 49 | 203 |
| 3 | 130 | 53 | 183 |
| 4 | 74 | 34 | 108 |
| 5 | 33 | 24 | 57 |
| 6 | 255 | 76 | 331 |
| 7 | 160 | 51 | 211 |
| 8 | 26 | 26 | 52 |
| **Total classes 1–8** | **907** | **327** | **1 234** |
| 0 (candidate interne) | 37 | — | 37 |
| 9 (analytique configurable) | 11 | — | 11 |

**Attention :** ces nombres sont les lignes présentes dans les CSV récupérés sur `feature/Marketplace`, pas un décompte certifié des comptes de l'annexe. Les nœuds de regroupement sont inclus. La présence d'une ligne ne prouve pas qu'elle est complète ou fidèle au scan.

## 2. Périmètre du document source

### 2.1 Titre IV — nomenclature

Le scan montre les tableaux du modèle normal pour les classes 1 à 8, puis les tableaux du modèle simplifié pour les mêmes classes. Les tableaux doivent être traités comme deux nomenclatures autonomes : ne jamais injecter les subdivisions du modèle normal dans le modèle simplifié.

Le contrôle visuel des pages du scan a permis d'identifier :
- le bloc normal des classes 1 à 8 dans la séquence du Titre IV ;
- le bloc simplifié commençant par la classe 1 à la page imprimée 194 (PDF numérique page 185) ;
- la suite simplifiée des classes 2 à 8 dans les pages imprimées suivantes ;
- aucune classe 0 ou 9 dans les tableaux de nomenclature normal/simplifié examinés.

La pagination inscrite dans certains CSV n'est pas fiable partout. En particulier, le CSV simplifié de classe 1 indique page imprimée 155 alors que le tableau correspondant est visiblement à la page imprimée 194 (PDF numérique page 185). Cette métadonnée doit être corrigée.

### 2.2 Titre V — fonctionnement

Le Titre V commence après le Titre IV et donne les règles de fonctionnement du modèle normal. Son introduction indique que les comptes simplifiés fonctionnent dans des conditions analogues, en tenant compte de leurs propres codifications et des comptes de regroupement correspondants.

Conséquences :
1. les règles fonctionnelles peuvent être reprises par analogie ;
2. les codes à utiliser restent ceux du modèle effectivement tenu ;
3. l'analogie ne permet pas de recréer des sous-comptes absents du modèle simplifié ;
4. toute exception ou divergence explicite du texte doit être conservée comme anomalie source et arbitrée, pas corrigée silencieusement.

## 3. Audit par classe

### Classe 0 — « Comptes spéciaux »

**Constat source :** la classe 0 candidate n'est pas confirmée par les tableaux de nomenclature Titre IV normal et simplifié contrôlés.

**Fichier :** `data/pcsc_candidate_class_0.csv` — 37 lignes.

**Résultat des contrôles techniques :** 11 colonnes, codes uniques, parents présents, niveaux déclarés cohérents avec la longueur des codes.

**Anomalies / risques :**
- les libellés et codes sont marqués comme fournis par l'utilisateur ;
- aucune page imprimée source n'est renseignée ;
- le fichier cite une copie secondaire, sans preuve d'inclusion dans la nomenclature PCSC obligatoire ;
- l'intitulé « comptes spéciaux » ne suffit pas à établir une classe réglementaire.

**Décision :** conserver éventuellement comme module interne de comptes d'ordre / engagements, sous un espace de codification distinct et explicitement non-PCSC. Ne pas l'importer comme classe réglementaire.

### Classe 1 — Comptes de financement permanent

**Fichiers :**
- normal : `data/pcsc_class_1_normal_title_v.csv` — 75 lignes ;
- simplifié : `data/pcsc_class_1_simplified_title_iv.csv` — 14 lignes.

**Normal :** le catalogue comprend notamment les capitaux propres, primes, réserves, reports/résultats en instance, résultat net, capitaux propres assimilés, dettes de financement, provisions durables, comptes de liaison et écarts de conversion. La transcription normal est plus avancée que les autres classes, mais son statut demeure à finaliser.

**Simplifié :** le CSV de 14 lignes est incomplet par rapport au tableau visible. La page imprimée 194 montre des comptes détaillés tels que 1111, 1112, 1119, 1120, 1130, 1161, 1169, 1168, 1181/1189 et les subdivisions 1171, 1172, 1173, 1175, 1176 et 1178. La page imprimée 195 montre notamment 1191/1199, 1300, 1400 et 1500. Le fichier simplifié actuel ne contient que les regroupements de premier niveau et omet une partie des comptes réellement imprimés.

**Divergence source importante :**
- Titre IV normal, page imprimée 158 : 1158 « Autres réserves réglementées » ;
- Titre V, page imprimée 218 : renvoi 1155 pour le même libellé et dans les mouvements.
- Le modèle simplifié utilise des subdivisions propres, dont 1178 « Autres réserves ».

**Règles fonctionnelles / contrôles :**
- distinguer capital souscrit, appelé et non appelé ;
- rattacher les mouvements de capital au registre des membres et aux décisions juridiquement valides ;
- isoler les parts à rembourser aux membres sortants ;
- suivre séparément subventions d'investissement, dettes de financement et provisions durables ;
- contrôler les comptes de liaison réciproques et les écarts de conversion ;
- ne pas automatiser les dispositions historiques du PCSC qui reposent sur l'ancienne loi 24-83 sans vérification au regard de la loi 112-12 en vigueur.

**Décision :** normal à corriger/valider ; simplifié à compléter intégralement ; divergence 1158/1155 bloquante pour toute règle automatisée qui utiliserait ce compte.

### Classe 2 — Comptes d'actif immobilisé

**Fichiers :**
- normal : `data/pcsc_candidate_class_2.csv` — 154 lignes ;
- simplifié : `data/pcsc_class_2_simplified_title_iv.csv` — 49 lignes.

**Couverture fonctionnelle :** immobilisations en non-valeurs, incorporelles, corporelles, financières, titres, écarts de conversion actif, amortissements et provisions pour dépréciation.

**Points de contrôle :**
- les rubriques 21 à 29 doivent rester hiérarchisées et distinctes ;
- les groupes 23x/24x/25x ne doivent pas être confondus avec les comptes mouvementables ;
- le code 2510 n'est pas confirmé dans la transcription consultée : le catalogue fait apparaître 2511 « Titres de participation à des organismes coopératifs » et 2515 « Autres titres de participation » ;
- le libellé de 24813 reste à relire sur l'image source et ne doit pas être inventé ;
- les codes 24/25 et 294/295 nécessitent une vérification de la règle de niveau : le contrôle mécanique « longueur du code = niveau » ne convient pas nécessairement à tous les nœuds de regroupement.

**Règles fonctionnelles / contrôles :**
- entrée à la valeur d'apport, coût d'acquisition ou coût de production ;
- amortissements via 28x et dépréciations via 29x ;
- sortie simultanée de la valeur brute et des amortissements/provisions correspondants ;
- cession avec valeur nette comptable et produit de cession séparés ;
- capitalisation des frais de R&D uniquement sous conditions documentées et exceptionnelles ;
- registre des immobilisations avec justificatifs, durée, méthode, dépréciation et historique de sortie.

**Décision :** couverture substantielle, mais revue ligne par ligne des libellés et des niveaux encore nécessaire ; 24813 reste non résolu.

### Classe 3 — Comptes d'actif circulant hors trésorerie

**Fichiers :**
- normal : `data/pcsc_candidate_class_3.csv` — 130 lignes ;
- simplifié : `data/pcsc_class_3_simplified_title_iv.csv` — 53 lignes.

**Couverture fonctionnelle :** stocks, créances, comptes de coopérateurs débiteurs, autres débiteurs, titres/valeurs de placement, écarts de conversion actif et provisions pour dépréciation.

**Anomalie à résoudre :** le tableau simplifié semble afficher un nœud « 348 » « Débiteurs divers » alors que plusieurs comptes détaillés sont codés 347x. Le CSV conserve cette lecture comme anomalie. Ne pas remplacer automatiquement 348 par 347 sans confrontation visuelle haute résolution de la page source.

**Règles fonctionnelles / contrôles :**
- inventaire physique, valorisation et variation de stock par catégorie ;
- séparation des stocks de marchandises, matières/fournitures, en-cours, intermédiaires/résiduels et produits finis ;
- comptes 34 réservés aux créances et tiers débiteurs ;
- reclassement des soldes anormalement créditeurs vers les comptes de passif appropriés ;
- rapprochement des comptes de coopérateurs avec le registre Membership ;
- suivi des subventions à recevoir, régularisations et dépréciations.

**Décision :** couverture des deux modèles présente, mais anomalie 348/347 non arbitrée et Titre V à rattacher compte par compte.

### Classe 4 — Comptes de passif circulant hors trésorerie

**Fichiers :**
- normal : `data/pcsc_candidate_class_4.csv` — 74 lignes ;
- simplifié : `data/pcsc_class_4_simplified_title_iv.csv` — 34 lignes.

**Couverture fonctionnelle :** fournisseurs, clients créditeurs, personnel, organismes sociaux, État, coopérateurs/créditeurs divers, autres créanciers, comptes de régularisation, provisions et écarts de conversion passif.

**Règles fonctionnelles / contrôles :**
- la rubrique 44 porte des tiers créditeurs ;
- les soldes anormalement débiteurs doivent être reclassés vers les comptes d'actif correspondants, sans compensation silencieuse ;
- rapprocher fournisseurs et avances, clients et avances reçues, paie, charges sociales et dettes fiscales ;
- le compte 4461 doit isoler les sommes à rembourser aux membres sortants ;
- distinguer dettes sur immobilisations, produits constatés d'avance, charges à payer et provisions.

**Décision :** les deux fichiers existent et passent les contrôles structurels simples ; collation détaillée des libellés et mapping auxiliaire restent à finaliser.

### Classe 5 — Comptes de trésorerie

**Fichiers :**
- normal : `data/pcsc_candidate_class_5.csv` — 33 lignes ;
- simplifié : `data/pcsc_class_5_simplified_title_iv.csv` — 24 lignes.

**Couverture fonctionnelle :** trésorerie actif, trésorerie passif et provisions pour dépréciation.

**Règles fonctionnelles / contrôles :**
- distinguer chèques/effets en attente d'encaissement, comptes bancaires débiteurs, caisse et régies ;
- utiliser les comptes de passage des transferts internes et les solder à la clôture ;
- distinguer les banques à solde créditeur et crédits de trésorerie ;
- rapprocher les relevés bancaires et les écritures ;
- un transfert entre comptes de trésorerie n'est jamais un produit ni une charge.

**Décision :** structure candidate cohérente ; validation des codes et des cas de fonctionnement du Titre V à achever avant automatisation.

### Classe 6 — Comptes de charges

**Fichiers :**
- normal : `data/pcsc_candidate_class_6.csv` — 255 lignes ;
- simplifié : `data/pcsc_class_6_simplified_title_iv.csv` — 76 lignes.

**Couverture fonctionnelle :** charges d'exploitation, financières, non courantes et impôts sur les résultats.

**Défaut technique bloquant du CSV normal :** les lignes ont un décalage de colonnes. La valeur de page source (ex. 178, 179, 180, 181, 182, 183, 184, 185) apparaît dans la colonne `model`, tandis que la colonne `source_printed_page` est vide. Certaines lignes contiennent un champ supplémentaire. Le fichier ne respecte donc pas le schéma sémantique annoncé même si les lignes ont été lues avec 11 colonnes par un parseur naïf. Il faut normaliser les champs, renseigner `model=normal` et remettre la page dans `source_printed_page`.

**Regroupement spécial :** le nœud `613/614` est conservé comme imprimé et ses subdivisions 613x/614x lui sont rattachées. Il s'agit d'une exception de codification à traiter explicitement dans le validateur hiérarchique, et non à rejeter comme un compte ordinaire à longueur différente.

**Règles fonctionnelles / contrôles :**
- charges d'exploitation, financières, non courantes et impôts séparés ;
- comptabilisation hors taxes récupérables ;
- rattachement à l'exercice de consommation ;
- factures non parvenues et charges constatées d'avance traitées en inventaire ;
- distinguer charges de personnel, charges externes, achats, dotations et opérations faites en commun ;
- ne pas classer une charge en non courant uniquement en raison de son montant.

**Décision :** CSV normal techniquement non fiable en l'état et à corriger avant toute importation ; simplifié structurellement plus cohérent mais toujours à collationner.

### Classe 7 — Comptes de produits

**Fichiers :**
- normal : `data/pcsc_candidate_class_7.csv` — 160 lignes ;
- simplifié : `data/pcsc_class_7_simplified_title_iv.csv` — 51 lignes.

**Couverture fonctionnelle :** produits d'exploitation, variations de stocks, production immobilisée, subventions, produits financiers, produits non courants et reprises/transferts.

**Règles fonctionnelles / contrôles :**
- séparer ventes de marchandises, ventes de biens/services produits et variations de stocks ;
- distinguer production immobilisée et chiffre d'affaires ;
- distinguer subventions d'exploitation, d'investissement et d'équilibre ;
- séparer produits financiers, cessions d'immobilisations et reprises ;
- rattacher les produits à l'exercice et à la pièce justificative ;
- préserver la dimension coopérateur / organisme coopératif / tiers pour les états de synthèse.

**Décision :** les deux modèles sont présents ; les libellés et comptes doivent être collationnés ligne par ligne et reliés aux règles du Titre V avant validation.

### Classe 8 — Comptes de résultats

**Fichiers :**
- normal : `data/pcsc_candidate_class_8.csv` — 26 lignes ;
- simplifié : `data/pcsc_class_8_simplified_title_iv.csv` — 26 lignes.

**Couverture fonctionnelle :** résultat d'exploitation, marge brute, valeur ajoutée, EBE/IBE, résultat financier, courant, non courant, avant impôts et après impôts.

**Règles fonctionnelles / contrôles :**
- comptes de calcul et de détermination des soldes, pas des comptes ordinaires de saisie métier ;
- soldes intermédiaires facultatifs à paramétrer explicitement ;
- calculs reproductibles à partir des classes 6 et 7 ;
- clôture versionnée, équilibrée, idempotente et traçable ;
- affectation du résultat reliée aux comptes 119x et à la décision compétente.

**Décision :** deux modèles présents ; la validation doit confirmer que les deux fichiers respectent strictement les comptes imprimés et les règles de clôture.

### Classe 9 — Comptabilité analytique

**Constat source :** la classe 9 du fichier est inspirée d'un cadre analytique générique et non démontrée comme classe réglementaire obligatoire du PCSC.

**Fichier :** `data/pcsc_candidate_class_9.csv` — 11 lignes.

**Résultat technique :** codes uniques, parents présents, hiérarchie interne cohérente.

**Décision :** conserver comme référentiel analytique configurable séparé du PCSC financier. Les axes (activité, produit, projet, site, membres/tiers) doivent être configurables sans imposer une nomenclature réglementaire fictive.

## 4. Contrôles techniques transversaux des CSV

Les 18 fichiers de classes 0 à 9 récupérés sur la branche ont été contrôlés sur les éléments suivants :
- présence de 11 colonnes dans l'en-tête ;
- codes uniques à l'intérieur de chaque fichier ;
- présence des parents déclarés ;
- cohérence élémentaire entre niveaux et codes, avec exceptions de regroupement à examiner.

Résultats :
- aucun doublon de code détecté dans les fichiers contrôlés ;
- aucun parent absent détecté ;
- exception attendue à formaliser pour le nœud `613/614` ;
- anomalies de colonnes/métadonnées dans le CSV normal de classe 6 ;
- métadonnées de pagination erronées/incomplètes dans la classe 1 simplifiée ;
- le contrôle structurel ne prouve ni l'exhaustivité ni la fidélité de chaque libellé à l'image.

Le contrôle précédent qui déclarait les CSV valides parce qu'ils contenaient 11 champs était insuffisant : il ne détectait pas les champs décalés lorsque le nombre de séparateurs restait identique.

## 5. Règles fonctionnelles transversales à imposer dans MAHLINE

1. Chaque écriture doit être reliée à un événement source, une pièce, un exercice, un modèle PCSC et une version de règle.
2. Les domaines métier ne doivent pas écrire directement dans le grand livre ; ils publient des événements, le moteur comptable produit les écritures.
3. Une même source métier ne peut générer qu'une seule écriture logique (idempotence).
4. Les modèles normal et simplifié doivent avoir des comptes, des validations et des mappings séparés.
5. Les comptes de regroupement et les comptes mouvementables doivent être distingués.
6. Les auxiliaires coopérateurs, fournisseurs, clients, personnel, État et banques doivent être réconciliables.
7. Les soldes anormaux de classes 3/4 ne doivent pas être compensés ; ils doivent être reclassés.
8. Les inventaires physiques et valorisations doivent alimenter les mouvements de stocks et leurs variations par catégorie.
9. Les comptes de trésorerie de passage doivent être soldés ou justifiés à la clôture.
10. Les immobilisations exigent un registre et des pièces de preuve ; R&D et fonds commercial nécessitent une validation particulière.
11. Les subventions doivent être classées selon leur nature et convention.
12. Les comptes de classe 8 sont calculés lors de la clôture, pas alimentés par les écrans opérationnels.
13. Les règles légales actuelles doivent être séparées des textes historiques reproduits dans le PCSC de 2001.
14. Toute anomalie source (notamment 1158/1155 et 348/347) doit être conservée dans un registre d'écarts et arbitrée.

## 6. Écarts et actions bloquantes

| ID | Gravité | Écart | Action requise |
|---|---|---|---|
| PCSC-001 | Critique | Classe 0 non démontrée comme classe PCSC | Exclure du catalogue réglementaire ; isoler comme comptes d'ordre internes si requis |
| PCSC-002 | Critique | Classe 9 candidate CGNC, non PCSC confirmé | Isoler comme analytique configurable |
| PCSC-003 | Haute | Classe 1 simplifiée tronquée et page source erronée | Refaire la transcription complète depuis pages imprimées 194–195 |
| PCSC-004 | Haute | Divergence 1158 (Titre IV) / 1155 (Titre V) | Conserver les deux lectures et demander arbitrage professionnel |
| PCSC-005 | Haute | Classe 2 : libellé 24813 non résolu | Relire le scan haute résolution, sans inventer |
| PCSC-006 | Haute | Classe 3 simplifiée : anomalie 348/347 | Vérifier visuellement le code et documenter la décision |
| PCSC-007 | Critique | Classe 6 normal : colonnes CSV décalées | Corriger le CSV et ajouter un validateur de schéma strict |
| PCSC-008 | Haute | Titre V pas encore relié compte par compte aux deux modèles | Construire la matrice règles → compte normal → compte simplifié → page |
| PCSC-009 | Haute | Comptes mouvementables et comptes de regroupement pas encore qualifiés partout | Ajouter le type d'usage et sa preuve source pour chaque ligne |
| PCSC-010 | Haute | Authenticité de l'annexe complète non certifiée par la source institutionnelle | Conserver l'empreinte du scan et obtenir confirmation ODCO/CNC avant certification |

## 7. Conditions de sortie de l'audit et interdictions

Le présent audit est un audit documentaire et technique de la base existante. Il ne vaut pas validation réglementaire ou certification par un expert-comptable.

Avant de passer à la construction des règles d'écritures :
- compléter la classe 1 simplifiée ;
- corriger le CSV normal de classe 6 ;
- résoudre 24813 et 348/347 ;
- contrôler chaque libellé/code restant sur les images source à haute résolution ;
- établir la matrice de correspondance des modèles ;
- rattacher chaque règle Titre V à ses comptes et à ses pages ;
- faire relire les points juridiques et comptables par un professionnel marocain.

**Décision finale : REFUS DE MISE EN PRODUCTION.** Aucun seeder, import comptable, génération automatique d'écritures ni activation de ce catalogue dans un exercice réel n'est autorisé à partir des fichiers actuels.

La prochaine étape reste la correction documentaire des écarts de ce rapport. Ne pas commencer les scénarios d'écritures et les tests d'intégration tant que les classes 1 à 8 ne sont pas entièrement collationnées.


## Addendum de correction — classe 1 simplifiée et classe 6 normal

### Classe 1 — modèle simplifié (Titre IV, pages imprimées 194–195)

Les pages 194 et 195 du PDF fourni ont été rendues et vérifiées visuellement. Le CSV `pcsc_class_1_simplified_title_iv.csv` a été remplacé par une transcription de 34 lignes de données (nœuds de classe, rubrique, poste et comptes détaillés), avec les pages sources 194 ou 195.

La transcription comprend notamment :
- 1111, 1112, 1119 ;
- 1120, 1130 ;
- 1161, 1169 (excédents), 1168 et une seconde occurrence imprimée de 1169 (déficits) ;
- 1171, 1172, 1173, 1175, 1176, 1178 ;
- 1191, 1199 ;
- 1300, 1400, 1500.

**Anomalie source maintenue :** la page 194 imprime deux fois le code 1169, une fois pour les résultats nets en instance d’affectation (excédents) et une fois pour les déficits. Le CSV conserve les deux lignes avec le statut `SOURCE_CODE_DUPLICATE_UNRESOLVED`. Ne pas importer ce doublon comme catalogue actif avant arbitrage documentaire. Le code 1174 n’apparaît pas ; 1175 est conservé tel qu’imprimé.

La pagination erronée 155 a été remplacée par 194–195.

### Classe 6 — modèle normal (CSV restructuré)

Le fichier `pcsc_candidate_class_6.csv` a été restructuré sur ses 255 lignes de données :
- champ `model` fixé à `normal` ;
- champ `source_printed_page` renseigné avec la page imprimée extraite de l'ancien champ mal utilisé ;
- autres colonnes conservées dans leur ordre et leur champ d'origine ;
- pages imprimées réparties ainsi : 178 (29 lignes), 179 (34), 180 (40), 181 (31), 182 (38), 183 (28), 184 (31), 185 (24).

Contrôles après restructuration :
- 255 lignes de données conservées ;
- 11 colonnes sur chaque ligne ;
- `model=normal` sur toutes les lignes ;
- aucune page source vide et toutes les pages source sont numériques ;
- nœud `613/614` conservé comme code composé tel qu'imprimé.

Cette correction répare l'alignement des colonnes ; elle ne constitue pas à elle seule une nouvelle certification de tous les libellés ou des règles du Titre V.


Contrôle complémentaire après réécriture classe 6 : un second en-tête CSV identique était présent comme première ligne de données ; il a été supprimé. Le fichier contient maintenant exactement un en-tête et 255 lignes de données. Le contrôle des colonnes porte sur les 11 champs, pas uniquement sur le nombre de séparateurs.


## Addendum — contrôle des traductions et état actuel (16 décembre 2026)

L'inspection de l'arborescence `lang/fr`, `lang/ar` et `lang/en` ne révèle aucun catalogue dédié aux libellés des comptes PCSC. Les fichiers `finance.php` existants sont des traductions d'interface relatives aux factures, reçus et paiements ; ils ne traduisent pas la nomenclature comptable.

Le verdict de traduction est donc **ABSENTE / NON ÉVALUABLE**, et non « traduction vérifiée ». Un audit détaillé est consigné dans `PCSC_TRANSLATION_AUDIT.md`.

Les classes 1 à 8 doivent être traitées comme deux nomenclatures autonomes (normal et simplifié). Les classes 0 et 9 restent hors nomenclature PCSC réglementaire dans l'état des preuves actuelles. La traduction ne doit commencer sur une ligne qu'après validation de son libellé français et de sa page source.

État actualisé après corrections déjà intégrées :
- classe 1 simplifiée : 34 lignes, pages imprimées 194–195 ; doublon source 1169 conservé comme anomalie non résolue ;
- classe 6 normal : 255 lignes, colonnes réalignées, en-tête dupliqué supprimé ; les libellés ne sont pas pour autant certifiés individuellement.

**Décision : NON VALIDÉ POUR LA PRODUCTION.** Aucun catalogue multilingue PCSC ne doit être activé ni présenté comme officiel avant collation française complète, traduction arabe/anglaise revue et validation comptable indépendante.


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


## Addendum — registre consolidé après contrôles visuels ciblés (16 décembre 2026)

Le registre détaillé est ajouté dans audits/PCSC_REGISTER_ANOMALIES_CLASSES_0_9.md et sa version machine-readable dans data/pcsc_anomaly_register.csv.

Corrections à la synthèse initiale :
- Classe 0 : les tableaux Titre IV normal p.152 et simplifié p.155 contrôlés n'affichent pas de classe 0 ; le Titre V couvre les classes 1 à 8. Les 37 lignes candidates sont requalifiées comme cadre interne non normatif, sans source PCSC ni pagination officielle.
- 2832/2833 : p.165 visuellement claire ; 28331–28338 sont sous 2833. Risque OCR, pas décalage source.
- 346 : Titre IV p.169 et Titre V p.249 reprennent la série 3461/3462/3463/3464/3467/3468 ; inversion non constatée sur les pages examinées.
- 446 : Titre IV p.173 et Titre V p.260 confirment 4465 — Ristournes à payer ; 4464 = opérations faites en commun.
- 448/447 : normal p.173 utilise 448x, simplifié p.201 utilise réellement 447x ; conserver chaque codification dans son modèle.
- 5141/5146 : deux comptes distincts confirmés p.203.
- 611/612 et 711/712 : les codes à cinq chiffres, dont 61211/61212 et 71211/71212/71241, sont de vraies subdivisions. Aucun nettoyage automatique des chiffres finaux.
- Classe 8 : conserver les codes littéraux, y compris 8171 et 8179 ; ne pas compléter mécaniquement par un zéro terminal.

Le code compte est une chaîne (VARCHAR/STRING) dans toutes les couches. Les règles SQL doivent être écrites pour MySQL, pas copiées depuis PostgreSQL.

**Verdict global maintenu : NON VALIDÉ POUR LA PRODUCTION.** Ces contrôles ciblés ne remplacent pas la collation exhaustive ni la validation professionnelle.
