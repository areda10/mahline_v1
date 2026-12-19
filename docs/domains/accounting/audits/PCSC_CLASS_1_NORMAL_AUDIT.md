# MAHLINE — Audit de transcription PCSC — Classe 1 (modèle normal)

- Source : PDF complet `plan-comptable-des-coppératives.pdf` (302 pages ; SHA-256 vérifié).
- Catalogue Titre IV normal : pages imprimées 158 à 160 (pages numériques 150 à 152).
- Audit fonctionnel Titre V : pages imprimées 213 à 224 (pages numériques 204 à 215).
- Modèle : NORMAL uniquement.
- Fichier catalogue Titre IV : `data/pcsc_class_1_normal_title_v.csv` (nom historique contenant « title_v » ; ses lignes sources sont bien les pages Titre IV 158–160).
- Statut : les 75 lignes du catalogue Titre IV sont collationnées visuellement ; les règles Titre V sont auditées séparément. L'approbation comptable/juridique reste requise.

## 1. Périmètre et résultat

La page imprimée 213 énumère six rubriques : 11 capitaux propres ; 13 capitaux propres assimilés ; 14 dettes de financement ; 15 provisions durables pour risques et charges ; 16 comptes de liaison des établissements et succursales ; 17 écarts de conversion-passif.

Le CSV contient les 75 lignes de la classe 1 normale transcrites depuis le Titre IV (pages imprimées 158–160) ; son nom de fichier est historique et ne doit pas faire confondre cette source avec les pages du Titre V. Les règles fonctionnelles résumées ci-dessous proviennent du Titre V (pages 213–224). Les codes sont classés par longueur/niveau selon la structure PCSC : classe (1 chiffre), rubrique (2), poste (3), compte principal (4). Un nœud de regroupement n'est pas automatiquement un compte mouvementable.

## 2. Comptes transcrits

### 11 — Capitaux propres (pages 214–219)

- 111 Capital : 1111 Capital ; 1112 Fonds de dotation ; 1119 Coopérateurs, capital souscrit non exigé.
- 112 Primes d'admission, de fusion et d'apport : 1121 Primes d'admission ; 1122 Primes de fusion ; 1123 Primes d'apport.
- 113 Écarts de réévaluation : 1130 Écarts de réévaluation.
- 114 Réserve légale : 1140 Réserve légale.
- 115 Autres réserves : 1151 Réserves statutaires ou contractuelles ; 1152 Réserves facultatives ; 1153 Fonds d'éducation et de formation coopérative des membres ; 1154 Provisions spéciales pour absorption de déficits éventuels ; 1155 référence Titre V confirmée en prose p.218, sans libellé autonome (non activable comme compte).
- 116 Report à nouveau : 1161 Report à nouveau (sur excédents) ; 1169 Report à nouveau (sur déficits).
- 118 Résultats nets en instance d'affectation : 1181 Excédents ; 1189 Déficits.
- 119 Résultat net de l'exercice : 1191 Excédents ; 1199 Déficits.

### 13 — Capitaux propres assimilés (pages 219–220)

- 131 Subventions d'investissement : 1311 Subventions d'investissement reçues ; 1319 Subventions d'investissement inscrites au compte de produits et de charges.
- 135 Provisions réglementées : 1351 amortissements dérogatoires ; 1352 plus-values en instance d'affectation ; 1353 absorption de déficits éventuels ; 1354 investissements ; 1355 reconstitution de gisements ; 1356 acquisition et construction de logements ; 1357 fonds d'éducation et de formation coopérative des membres ; 1358 autres provisions réglementées.

### 14 — Dettes de financement (page 221)

- 1410 Emprunts obligataires.
- 148 Autres dettes de financement : 1481 établissements de crédit ; 1482 avances de l'État ; 1483 dettes rattachées à des participations ; 1484 billets de fonds ; 1485 avances reçues et comptes courants bloqués ; 1486 fournisseurs d'immobilisations ; 1487 dépôts et cautionnements reçus ; 1488 dettes de financement diverses.

### 15 — Provisions durables pour risques et charges (pages 222–223)

- 151 Provisions pour risques : 1511 litiges ; 1512 garanties données aux clients ; 1513 propre assureur ; 1514 pertes sur marchés à terme ; 1515 amendes, doubles droits, pénalités ; 1516 pertes de change ; 1518 autres provisions pour risques.
- 155 Provisions pour charges : 1551 impôts ; 1552 pensions de retraite et obligations similaires ; 1555 charges à répartir sur plusieurs exercices ; 1558 autres provisions pour charges.

### 16 et 17 (page 224)

- 1601 Comptes de liaison du siège ; 1605 Comptes de liaison des établissements.
- 1710 Augmentation des créances immobilisées ; 1720 Diminution des dettes de financement.

## 3. Règles de fonctionnement à encoder

### 3.1 Capital et adhérents

- 1111 est crédité de la valeur nominale des parts souscrites par chaque membre, par le débit de 3461. L'écriture est appuyée par le document attestant que l'adhésion de chaque membre est juridiquement acquise.
- 1111 est crédité lors de la constitution ou d'une augmentation du capital, dans les conditions décrites par le PCSC et les décisions compétentes.
- Le solde de 1111 doit rester cohérent avec le registre des membres.
- Lors du départ ou du décès d'un membre, 1111 est débité de la valeur nominale des parts, avec contrepartie 4461 selon les modalités applicables.
- 1119 est débité par le crédit de 3461 pour la fraction souscrite non exigée ; il est crédité par le débit de 3462 lorsque les parts deviennent exigibles et non versées, ou lors du traitement prévu pour les coopérateurs sortants. Son solde apparaît en déduction du capital au passif du bilan.
- Conséquence MAHLINE : une fiche membre créée, un compte utilisateur ou une demande d'adhésion non validée ne génère jamais une écriture de capital. Déclencheur : admission juridiquement acquise + souscription documentée. Séparer souscription, appel, versement et remboursement.

### 3.2 Primes, réserves et résultats

- 1121 : droit d'adhésion éventuellement demandé lors d'une augmentation de capital liée à l'admission de nouveaux membres ; fixé annuellement par l'assemblée générale et perçu une seule fois lors de l'adhésion.
- 1122 : différence entre la valeur des éléments reçus en apport et le montant de l'augmentation du capital de la coopérative absorbante.
- 1123 : primes concernant les parts supplémentaires souscrites.
- 1130 : écarts issus d'opérations de réévaluation ayant le caractère de capitaux propres.
- 1151 : réserves constituées en vertu de dispositions statutaires ou contractuelles ; les prélèvements sont limités aux cas décrits par le PCSC et les décisions légales/réglementaires.
- 1152 : réserves décidées par l'assemblée générale pour une fin en rapport avec l'objet de la coopérative, hors affectations relevant des comptes 1153, 1154 et 1155.
- 1154 : fraction des excédents affectée à une provision spéciale destinée à absorber des déficits éventuels ; utilisation sur décision de l'assemblée générale après constatation du déficit, avec articulation au compte 1189.
- 1155 : référence documentaire mentionnée dans la transcription candidate du Titre V ; son libellé exact dans le PCSC n'est pas confirmé par les extraits publics indexés. Le CGNC associe 1155 à « Réserves réglementées », mais cette correspondance externe ne prouve pas le contenu du PCSC. A01 est clôturée avec réserve documentaire ; 1158 demeure le seul code principal Titre IV et opérationnel (p.158). Ne pas créer ni activer 1155.
- 1161/1169 distinguent le report excédentaire du report déficitaire. Le report à nouveau représente le résultat dont l'affectation a été reportée par l'assemblée générale.
- 1181/1189 portent les résultats nets antérieurs en instance d'affectation à la clôture ; 1191/1199 soldent le compte 8800 selon que le résultat après impôts est excédentaire ou déficitaire.

### 3.3 Réserves : règle juridique actuelle à distinguer du texte historique

Le PCSC reproduit des références à la loi 24-83, notamment pour l'affectation de 10 % à 1140 et de 2 % à 1153. La loi 112-12 a abrogé la loi 24-83. L'article 69 de la loi 112-12 prévoit l'affectation de 10 % des excédents nets à la réserve légale jusqu'à ce qu'elle atteigne le montant du capital, puis encadre l'affectation du solde.

Décision de conception :
- conserver les comptes 1140, 1153 et 1357 dans la transcription source PCSC ;
- ne pas automatiser une affectation de 2 % à 1153 sur la seule base de la référence historique ;
- paramétrer l'affectation annuelle à partir de la loi actuelle, des statuts et de la décision d'assemblée ;
- conserver la preuve juridique et la décision d'affectation avec l'écriture ;
- soumettre le traitement des comptes réglementés à une validation par un expert-comptable marocain.

### 3.4 Subventions d'investissement et provisions réglementées

- 1311 est crédité de la subvention reçue par le débit du compte de tiers ou financier intéressé.
- 1311 et 1319 présentent au bilan le montant des subventions jusqu'à ce qu'elles soient reprises sur plusieurs exercices. Le PCSC prévoit la reprise de 1319 par 7571 selon les modalités relatives aux amortissements des immobilisations subventionnées ou aux clauses d'inaliénabilité.
- Les dotations aux provisions réglementées sont enregistrées par débit de 6594 et crédit du compte de provision concerné. Les reprises sont enregistrées par crédit de 7594 et débit des comptes concernés (sous réserve des exceptions décrites dans le texte).
- Les sous-comptes 1351 à 1358 ne doivent pas être activés sans condition juridique/fiscale documentée et contrôle de la nature exacte de la provision.

### 3.5 Dettes de financement

- 1410 enregistre les emprunts obligataires pour leur montant total, primes de remboursement incluses ; la contrepartie des primes est 2130.
- Les dettes de financement sont celles dont l'exigibilité initiale est présumée supérieure à douze mois et non liées aux opérations courantes.
- 1482 concerne les avances remboursables de l'État assimilées à de véritables emprunts.
- 1483 est réservé aux dettes financières liées aux participations, à l'exclusion des dettes d'exploitation.
- 1484 traite les billets de fonds assimilés à des emprunts ; les intérêts courus non échus sont enregistrés au compte de régularisation passif (poste 449).
- Les comptes 1481 et 1485 à 1488 doivent être utilisés selon leur objet documenté et l'échéance réelle.

### 3.6 Provisions durables pour risques et charges

- Elles couvrent les risques et charges dont la réalisation est prévue à plus de douze mois à la clôture.
- Les dotations sont enregistrées par débit de 6195 (exploitation), 6393 (financier) ou 6595 (non courant), selon la nature, et crédit du compte de provision.
- À chaque clôture, la provision est réestimée : dotation complémentaire si elle augmente ; reprise par 7195, 7393 ou 7595 si elle diminue ou devient sans objet.
- À la réalisation du risque ou de la charge, la provision est soldée par reprise et la charge réelle est comptabilisée dans le compte approprié de classe 6.
- 1555 ne doit couvrir que des charges importantes, non annuelles, qui ne sont pas de simples frais courants d'entretien/réparation, et doit être appuyé par une prévision de fréquence des grosses réparations.

### 3.7 Liaison et conversion

- 1601 et 1605 sont réservés aux coopératives ayant des établissements ou succursales avec comptabilités distinctes ; ils assurent les liaisons entre ces comptabilités et celle du siège. Ils doivent être soldés en fin d'exercice et ne figurent pas au bilan.
- 1710 et 1720 enregistrent les écarts de conversion passif à la clôture sur créances immobilisées et dettes de financement libellées en devises. Les écritures de conversion sont contre-passées à l'ouverture de l'exercice suivant.

## 4. Points de contrôle et limites

1. La transcription couvre les comptes explicitement listés dans les pages 213–224 du modèle normal ; elle ne constitue pas encore la nomenclature exhaustive du modèle simplifié.
2. Les pages du titre IV (tableaux de nomenclature) doivent être utilisées pour contrôler la correspondance exacte des comptes du modèle normal et relever séparément les regroupements simplifiés.
3. Les niveaux ont été déterminés selon la structure décimale PCSC ; les nœuds intermédiaires ajoutés pour rattacher les comptes doivent être comparés au tableau de nomenclature du titre IV avant validation finale.
4. Les règles de mouvementabilité, de sens de solde, d'exigibilité et de présentation bilan doivent être stockées comme attributs vérifiables, pas déduites seulement du code.
5. Aucune écriture ne doit être produite automatiquement par les événements Membership, Finance ou Treasury tant que le mapping n'est pas approuvé et testé.
6. Les modèles normal et simplifié doivent rester deux référentiels distincts, avec version de source, date d'effet et règles de conversion explicites.

## 5. Contrôles structurels effectués sur le CSV

- 73 lignes, classe et hiérarchie comprises.
- 11 colonnes par ligne.
- Codes uniques.
- Aucun parent manquant dans la hiérarchie transcrite.
- Les comptes sont tous marqués `NON_VALIDE_A_COLLATIONNER` : ce contrôle structurel ne vaut pas validation réglementaire.

## 6. Décision

Classe 1 modèle normal : **TRANSCRIPTION CANDIDATE EFFECTUÉE À PARTIR DES PAGES 213–224**. Elle doit encore être rapprochée de la nomenclature du titre IV et du modèle simplifié. Pas de migration, seeder ni écriture automatique en production à ce stade.


## Addendum — réserve 1155 / 1158

A01 est **CLÔTURÉE AVEC RÉSERVE DOCUMENTAIRE**. Le compte 1158 reste le code principal littéralement imprimé au Titre IV, page 158, et l'unique code principal opérationnel. La référence 1155 est conservée uniquement comme renvoi documentaire non confirmé (`ref_titre_v=1155`, `statut=cloturee_sous_reserve_documentaire`). Le CGNC associe 1155 à « Réserves réglementées », mais cette information externe ne confirme ni le libellé ni le fonctionnement de 1155 dans le Titre V du PCSC. Le champ `page_titre_v` reste vide : aucune page ni aucun libellé PCSC n'est présenté comme vérifié. Aucun compte opérationnel 1155 n'est créé/activé et aucune fusion avec 1158 n'est autorisée. Réouverture de A01 uniquement si le fascicule PCSC original est directement vérifié et apporte un élément nouveau.
