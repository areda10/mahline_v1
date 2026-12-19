# MAHLINE — Audit fonctionnel du titre V du PCSC

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Source : `plan-comptable-des-coppératives.pdf`
- PDF vérifié : 302 pages ; titre V imprimé p. 211–296
- SHA-256 : `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Verdict : **audit fonctionnel effectué ; catalogue candidat non validé et non utilisable en production**

## 1. Périmètre et méthode

Le titre V « Contenu et modalités de fonctionnement des comptes » décrit les comptes principaux du modèle normal. Son introduction précise que les comptes du modèle simplifié fonctionnent de manière analogue, mais qu'il faut utiliser les regroupements et codifications propres au modèle simplifié. En cas de doute, le texte recommande de se reporter au modèle normal pour comprendre le contenu des comptes regroupés.

Correspondance numérique / pagination imprimée : page PDF 203 = page imprimée 212 (écart +9).

| Classe | Pages imprimées | Domaine |
|---|---:|---|
| 1 | 213–224 | Financement permanent |
| 2 | 225–239 | Actif immobilisé |
| 3 | 240–254 | Actif circulant hors trésorerie |
| 4 | 255–264 | Passif circulant hors trésorerie |
| 5 | 265–267 | Trésorerie |
| 6 | 268–282 | Charges |
| 7 | 284–293 | Produits |
| 8 | 294–296 | Comptes de résultats |

Le document est un scan. Les lectures OCR douteuses doivent être revérifiées sur les images avant validation d'une ligne de compte. La copie est complète sur le plan de la pagination, mais son hébergement n'est pas institutionnel. L'arrêté ODCO n° 441-01 demeure la référence institutionnelle qui rend le PCSC applicable.

## 2. Règles transversales

1. **Un code présent dans l'arborescence n'est pas automatiquement mouvementable.** Distinguer classe, rubrique, poste, compte principal, divisionnaire et sous-compte.
2. **Rattachement à l'exercice.** Gérer charges constatées d'avance, factures non parvenues, produits à recevoir, charges à payer, intérêts courus, comptes transitoires et contrepassations.
3. **Deux modèles séparés.** Le modèle simplifié utilise des regroupements particuliers, notamment des codes terminés par 0 et des postes spécifiques avec le chiffre 7 en troisième position. Le titre IV donne les exemples 317 « Stocks divers » et 630 « Charges financières ». Ne jamais mélanger les deux modèles.
4. **Ventilation coopérative.** Code 1 : opérations avec les membres ; code 2 : organismes coopératifs ; code 3 : tiers ; code 0 : regroupement. Le code 0 ne remplace pas une ventilation obligatoire. Conserver la dimension dans le grand livre et les états.

## 3. Audit fonctionnel par classe

### Classe 1 — Financement permanent

Rubriques : capitaux propres (11), capitaux propres assimilés (13), dettes de financement (14), provisions durables pour risques et charges (15), comptes de liaison (16) et écarts de conversion passif (17).

- **1111 ↔ 3461** : les parts souscrites sont enregistrées au capital seulement lorsque l'admission est juridiquement acquise et justifiée. Une fiche adhérent, une demande d'adhésion ou une préinscription ne suffit pas.
- **1119 / 3461 / 3462** : distinguer capital souscrit non exigé, apports des membres et capital souscrit/exigé non versé. Ne jamais fusionner souscription, appel et libération.
- **1121/1122/1123** : primes d'admission, de fusion et d'apport. La prime d'admission dépend de la décision de l'assemblée générale et ne doit pas être perçue plusieurs fois pour la même admission.
- **1130** : écarts de réévaluation ayant le caractère de capitaux propres.
- **1140** : réserve légale. Le PCSC 2001 contient des références historiques ; l'affectation active doit suivre la loi 112-12, notamment son article 69.
- **Divergence à traiter :** Titre IV normal p.158 : 1158 « Autres réserves réglementées » ; Titre V p.218 : 1155 pour le même libellé, et renvoi 1151/1152/1155 dans les mouvements. Le catalogue suit le Titre IV (1158) ; le Titre V doit conserver son renvoi tel qu'imprimé. Ne pas fusionner ni corriger sans arbitrage.
- **1161/1169**, **1181/1189**, **1191/1199** : report à nouveau, résultats en instance d'affectation, résultat net de l'exercice. 1191/1199 soldent 8800 selon le signe du résultat.
- **1311/1319** : subventions d'investissement reçues et fraction virée au CPC. L'étalement doit être relié à l'immobilisation financée, à son amortissement ou à la durée d'inaliénabilité applicable.
- **1351/1352/1354/1355/1356/1358** : provisions réglementées ; aucune base juridique actuelle ne doit être déduite du seul libellé du compte.
- **1410, 1481–1488** : emprunts obligataires et autres dettes de financement. Les dettes dont l'échéance initiale dépasse douze mois restent dans leur compte d'entrée jusqu'à extinction, sauf changement affectant les conditions initiales.
- **151x/155x** : provisions durables pour risques et charges ; réexamen à chaque clôture, reprise en cas de disparition ou de réalisation du risque et constatation de la charge réelle dans le compte approprié.
- **1601/1605** : liaison siège/établissements pour comptabilités distinctes ; contrôle de réciprocité et solde à la clôture.
- **1710/1720** : écarts de conversion passif sur éléments stables, contrepassés à l'ouverture suivante selon le traitement PCSC.

**Intégration MAHLINE :** Membership–Accounting doit être lié par événements juridiquement validés, pièces justificatives et identifiants idempotents. Une sortie de membre ouvre un calcul de remboursement contrôlé ; 4461 constate la dette à rembourser, tandis que le paiement constitue une étape distincte. Le modèle simplifié conserve ses propres regroupements (notamment 116, 117, 1300, 1400 et 1500) et ne doit pas recevoir les subdivisions du modèle normal.

**Contrôles et limites :** réconcilier le registre des membres, les parts souscrites/appelées/libérées, les auxiliaires 346x et les soldes 111x ; exiger décision/approbation avant remboursement ; tracer conventions de subvention, contrats de financement, calculs de provisions, comptes de liaison et écarts de conversion. L'article 69 de la loi 112-12 prévoit l'affectation de 10 % des excédents nets à la réserve légale jusqu'à atteindre le montant du capital, avec reprise du prélèvement si la réserve redescend sous ce montant. Les anciennes dispositions du PCSC liées à la loi 24-83 ne doivent pas être exécutées automatiquement.

Fiche détaillée : `PCSC_CLASS_1_TITLE_V_FUNCTIONAL_AUDIT.md`. Statut : extraction fonctionnelle reprise de l'audit existant ; revue visuelle intégrale et validation comptable finale encore requises.

### Classe 2 — Actif immobilisé

- 21 : non-valeurs ; 22 : immobilisations incorporelles ; 23 : corporelles ; 24 : financières ; 25 : titres ; 27 : écarts de conversion actif ; 28 : amortissements ; 29 : provisions pour dépréciation.
- À l'entrée : enregistrer la valeur d'apport, le coût d'acquisition ou le coût de production. À la cession : sortir valeur d'entrée et amortissements, enregistrer la valeur nette en 6512/6513/6514, le produit en 7512/7513/7514 et la créance éventuelle en 3481.
- **2210 R&D** est exceptionnel : principe de prudence, projet individualisé, coût distinctement établi, chances sérieuses de réussite technique et rentabilité commerciale/financière. Contrepartie citée : 7142. Pas de capitalisation automatique des coûts de développement.
- **2220** : brevets, marques, droits et valeurs similaires. Pour un brevet issu de R&D, la valeur d'entrée est plafonnée à la fraction non amortie des frais correspondants en 2210.
- Le texte précise que les coopératives ne peuvent juridiquement être propriétaires d'un fonds commercial, tout en décrivant certains droits incorporels acquis. Traitement de 223 à faire valider avant automatisation.
- Les amortissements relèvent de 28 ; les dépréciations de 29. Les dotations/reprises passent par les comptes de classe 6/7 correspondants. Le PCSC prévoit en principe un délai maximal de cinq exercices pour frais préliminaires/charges à répartir et R&D, sauf cas exceptionnel justifié dans l'ETIC.

**Intégration MAHLINE :** registre des immobilisations avec origine, date, valeur, durée/méthode, amortissements, dépréciations, sorties et justificatifs. La capitalisation du logiciel développé en interne doit passer par une décision documentée selon les critères PCSC.

### Classe 3 — Actif circulant hors trésorerie

- Rubriques : stocks (31), créances (34), titres/valeurs de placement (35), écarts de conversion actif (37), dépréciations (39).
- Stocks : marchandises (311), matières/fournitures (312), produits en cours (313), intermédiaires/résiduels (314), produits finis (315). Les variations utilisent notamment 6114, 6124, 7131, 7132, 7134, 7135 et 7136.
- Stock initial repris à l'ouverture ; stock final établi après inventaire physique et valorisation. La variation est calculée par catégorie, hors provisions de dépréciation.
- La rubrique 34 ne contient que des tiers débiteurs. Un solde normalement débiteur devenu créditeur à la clôture est viré vers la classe 4.
- **341x** : avances fournisseurs, emballages à rendre, avoirs à recevoir. **342x** : clients, retenues de garantie, douteux/litigieux, effets, factures à établir. **3451** : subventions à recevoir, contrepartie 1311 (investissement), 7161 (exploitation) ou 7561 (équilibre).
- **3461/3462/3463/3464/3467/3468** : comptes de coopérateurs débiteurs. Pour le PCSC, est coopérateur celui qui détient une part du capital de la coopérative ou de l'union.
- **349x** : régularisations d'actif ; 3497 est exceptionnel et doit être soldé à la clôture. **350x** : titres/valeurs de placement. **3701/3702** : conversion actif, contrepassée à l'ouverture. **391x/394x/3950** : dépréciations.

**Intégration MAHLINE :** Inventory doit distinguer les familles de stocks PCSC, rattacher les inventaires physiques aux variations et conserver les quantités/valorisations de clôture. Un compte de stock générique unique ne suffit pas au CPC.

### Classe 4 — Passif circulant hors trésorerie

- Rubriques : dettes (44), autres provisions pour risques et charges (45), écarts de conversion passif circulant (47).
- La rubrique 44 ne contient que des tiers créditeurs. Un solde normalement créditeur devenu débiteur à la clôture doit être reclassé vers les comptes parallèles de classe 3.
- **441x** : fournisseurs, retenues de garantie, effets à payer, factures non parvenues. Rapprochements avec 3411/3413, charges et TVA récupérable.
- **442x** : avances clients, consignations, avoirs à établir et autres clients créditeurs.
- **443x/444x** : rémunérations, dépôts, oppositions, charges de personnel, CNSS, retraites, mutuelles et charges sociales à payer.
- **445x** : dettes fiscales et TVA. Réconcilier 3455/3456/4455/4456 à partir des déclarations ; reclasser un crédit de TVA en 3456 lorsque 4456 devient débiteur.
- **4461** : capital à rembourser aux membres sortants/décédés/exclus. Le calcul décrit tient compte des parts, ristournes, versements, capital non appelé et pertes. **4462** : versements sur augmentation de capital ; **4463** : comptes courants créditeurs ; **4464** : opérations faites en commun ; **4465** : ristournes à payer.
- **448x** : dettes sur acquisitions d'immobilisations/titres et autres créanciers. **449x** : produits constatés d'avance, intérêts à payer, répartition périodique, comptes d'attente créditeurs. **450x** : provisions. **4701/4702** : conversion passif, contrepassée à l'ouverture.

**Intégration MAHLINE :** Accounts Payable, Sales, Payroll, Tax et Membership alimentent le même grand livre avec auxiliaires distincts. Les soldes anormaux ne doivent jamais être compensés silencieusement.

### Classe 5 — Trésorerie

- 51 : trésorerie actif ; 55 : trésorerie passif ; 5900 : dépréciation.
- **5111/5113** : chèques/effets reçus ou remis mais non encore crédités par la banque. **5115** : compte de passage des transferts entre comptes de trésorerie, à solder en fin d'exercice.
- **514x** : comptes dont le solde est débiteur ; entrées au débit, sorties au crédit. **5161** : caisse, solde débiteur ou nul. **5165** : régies d'avances/accréditifs avec justificatifs.
- **5520** : effets non échus remis à l'escompte ; **5530** : crédits de trésorerie court terme ; **554x** : banques à solde créditeur. **5900** : dépréciation de trésorerie.

**Intégration MAHLINE :** rapprochement bancaire, chèques en circulation, transferts internes, caisse et régies. Un transfert n'est jamais un produit/une charge ; les comptes de passage sont contrôlés à la clôture.

### Classe 6 — Charges

Rubriques : exploitation (61), financières (63), non courantes (65), impôts sur les résultats (67). Les charges sont enregistrées hors taxes récupérables.

- **611/612** : achats revendus et achats consommés, avec achats, variations de stocks, achats d'exercices antérieurs et réductions commerciales.
- **613/614** : locations, crédit-bail, entretien, assurance, personnel extérieur, honoraires, redevances, études, transports, missions, publicité, télécommunications, cotisations, dons, services bancaires.
- **616** : impôts/taxes à charge de la coopérative, hors TVA récupérable et impôts sur les résultats.
- **617** : rémunérations, charges sociales patronales et autres charges du personnel ; retenues salariales via 444/445.
- **618** : autres charges d'exploitation, pertes irrécouvrables et opérations faites en commun ; 6185/6186 raccordés à 4464.
- **619** : dotations d'exploitation. **631/633/638/639** : charges financières, change, escomptes et dotations. **651/656/658/659** : valeurs nettes cédées, subventions accordées, autres charges et dotations non courantes. **670** : impôts sur les résultats.
- Les charges sont rattachées à l'exercice de consommation. Les factures non parvenues passent notamment par 4417 ; les écritures d'inventaire sont contrepassées à l'ouverture. Les charges non courantes sont classées selon leur nature/circonstances, pas seulement leur montant.

**Intégration MAHLINE :** règles d'imputation par nature, exercice, TVA, caractère courant/non courant et dimension coopérative ; pas d'imputation automatique sur le seul libellé de facture.

### Classe 7 — Produits

Rubriques : exploitation (71), financiers (73), non courants (75).

- **711** : ventes de marchandises ; **712** : ventes de biens/services produits ; sous-comptes par destination, nature, ventes d'immeubles/services, redevances, accessoires, exercices antérieurs et réductions.
- **713** : variations de stocks des produits en cours, biens produits, services en cours, terrains/immeubles en cours et immeubles achevés.
- **714** : immobilisations produites pour soi-même (non-valeurs, incorporelles, corporelles) ; à distinguer d'une vente.
- **716** : subventions d'exploitation ; **718** : autres produits et opérations faites en commun ; **719** : reprises/transferts d'exploitation.
- **732/733/738/739** : revenus de participations, gains de change, intérêts, escomptes, reprises/transferts financiers.
- **751** : cessions d'immobilisations ; **756** : subventions d'équilibre ; **757** : reprises sur subventions d'investissement ; **758** : autres produits non courants ; **759** : reprises/transferts non courants.

**Intégration MAHLINE :** séparer chiffre d'affaires, variation de stock, production immobilisée, subventions d'investissement/exploitation/équilibre et produits non courants.

### Classe 8 — Comptes de résultats

Les comptes de classe 8 calculent les résultats du CPC et les soldes de gestion de l'ESG ; ce ne sont pas des comptes de saisie métier ordinaires.

- **8100** : résultat d'exploitation, solde les comptes des rubriques 71 et 61.
- **8110** : marge brute, usage facultatif ; rapproche 711 et 611.
- **8140** : valeur ajoutée, usage facultatif. Le Titre V énumère les postes 711, 712, 713, 714, 612 et 613/614. Le compte **8110** est lui-même facultatif et solde 711 avec 611 (marge commerciale). La formule opérationnelle cohérente est donc : **VA = (711 − 611) + 712 + 713 + 714 − 612 − 613 − 614**, ou, si 8110 est effectivement calculé : **VA = 8110 + 712 + 713 + 714 − 612 − 613 − 614**. Ne jamais soustraire 611 une seconde fois lorsque 8110 est déjà utilisé. Les soldes doivent être nets des réductions commerciales et variations, avec leur sens comptable ; le calcul doit se faire à partir des soldes débit/crédit des comptes mouvementables, pas des encaissements. Cette formule opérationnelle reste à valider compte par compte sur le catalogue complet avant automatisation.
- **8171 ou 8179** : excédent brut / insuffisance brute d'exploitation, usage facultatif ; rapproche 814, 716, 616 et 617.
- **8300** : résultat financier ; **8400** : résultat courant ; **8500** : résultat non courant ; **8600** : résultat avant impôts ; **8800** : résultat après impôts.
- **1191/1199** soldent 8800 selon le signe du résultat.

**Intégration MAHLINE :** comptes de calcul alimentés par une procédure de clôture versionnée. Les soldes intermédiaires facultatifs peuvent être activés sans modifier le résultat final.


### Contrôle spécifique — valeur ajoutée (8140)

Le compte 8140 ne doit pas être alimenté par une valeur arbitraire ni par le chiffre d'affaires seul. Le Titre V mentionne 711, 712, 713, 714, 612 et 613/614 ; le rapprochement facultatif 8110 solde préalablement 711 et 611. La formule de calcul doit donc être appliquée sous une seule des deux formes équivalentes :

- sans compte intermédiaire 8110 : (711 − 611) + 712 + 713 + 714 − 612 − 613 − 614 ;
- avec 8110 : 8110 + 712 + 713 + 714 − 612 − 613 − 614.

Les comptes de produits utilisent leur solde naturel crédit moins débit ; les comptes de charges utilisent débit moins crédit et sont retranchés. Les soldes créditeurs de comptes de charges et débiteurs de comptes de produits doivent donc réduire ou inverser leur contribution, sans être écrêtés à zéro. Les comptes parents et leurs subdivisions ne doivent jamais être additionnés ensemble.

**Limite d'implémentation :** les CSV de classe 6 et 7 sont encore des transcriptions candidates dont le statut reste à collationner/valider. Le calculateur de VA par code ne doit être ajouté qu'après contrôle des comptes mouvementables exacts des deux modèles, notamment les comptes de variation et les subdivisions des ventes/achats. En attendant, PcscEsgCalculator reste un calculateur EBE/IBE recevant une VA déjà calculée ; il ne constitue pas un calculateur complet de l'ESG.

## 4. Écarts des CSV candidats actuels

Les fichiers existants sont des candidats partiels, non des nomenclatures complètes :

| Classe | CSV candidat actuel | Diagnostic |
|---|---:|---|
| 1 | 19 lignes | Omet les rubriques 13, 14, 15, 16, 17 et plusieurs comptes de résultat/réserves |
| 2 | 154 lignes | À collationner compte par compte ; compléter les règles d'amortissement, sortie, dépréciation et R&D |
| 3 | 15 lignes | Très incomplet : stocks détaillés, créances, comptes coopérateurs, régularisations, placements, conversion, provisions |
| 4 | 12 lignes | Très incomplet : fournisseurs, clients créditeurs, personnel, organismes sociaux, État, coopérateurs, créanciers, régularisations, provisions |
| 5 | 9 lignes | Très incomplet : chèques/effets, transferts, Trésorerie Générale, chèques postaux, régies, crédits, banques créditrices, provisions |
| 6 | 8 lignes | Très incomplet : achats, charges externes, personnel, opérations en commun, dotations, charges financières/non courantes, impôts |
| 7 | 6 lignes | Très incomplet : ventes, variations de stocks, immobilisations produites, subventions, reprises, produits financiers/non courants |
| 8 | 26 lignes | Nœuds intermédiaires et comptes à vérifier ; soldes intermédiaires facultatifs |
| 0 et 9 | candidats séparés | À auditer selon le titre IV ; le titre V ne les développe pas comme les classes 1 à 8 |

## 5. Écart juridique majeur : anciennes références à la loi 24-83

Le PCSC de 2001 cite encore la loi 24-83 pour la réserve légale et le fonds d'éducation/formation. Or l'article 106 de la loi 112-12 abroge la loi 24-83.

L'article 69 actuel de la loi 112-12 prévoit 10 % des excédents nets à la réserve légale jusqu'à ce qu'elle atteigne le montant du capital. Le solde peut ensuite être réparti entre les membres au prorata des opérations/travail, affecté à une réserve spéciale, à une autre fin liée à l'objet coopératif ou reporté à nouveau. Il ne reprend pas l'obligation de 2 % au fonds d'éducation/formation telle que décrite dans le PCSC sous l'ancienne loi.

**Décision de conception :**
- conserver 1153 dans le catalogue source PCSC ;
- ne pas prélever automatiquement 2 % au titre de l'ancienne loi ;
- toute affectation à 1153 doit être justifiée par la base juridique actuelle, les statuts et la décision de l'AG ;
- faire valider les réserves/provisions réglementées par un expert-comptable marocain.

La loi 112-12, article 68, prévoit l'inventaire et les comptes annuels conformément au plan comptable des coopératives. Son article 71 impose ce plan et des états de synthèse faisant ressortir les opérations dérogeant au principe d'exclusivisme.

## 6. Architecture d'intégration recommandée

| Domaine | Événement source | Comptes à relier | Contrôle |
|---|---|---|---|
| Membership | admission validée + souscription | 3461 / 1111 ; 3462 / 1119 | registre, parts souscrites/exigées/libérées |
| Membership | retrait/décès/exclusion approuvé | 1111 / 4461, avec 4465, 4462, 1119 et pertes | décision, ristourne, dettes, calendrier légal |
| Inventory | réception/consommation/production | 31x, 611x, 612x, 713x | inventaire physique, catégorie, valorisation |
| Sales | vente facturée | 3421, 711x/712x, 4455 | facture, TVA, dimension membre/tiers |
| Purchasing | facture fournisseur | 61x, 3455, 4411 | réception, facture, TVA |
| Treasury | encaissement/décaissement | 511x, 514x, 516x, 554x | rapprochement, comptes de passage soldés |
| Grants | subvention | 1311/1319/757x, 716x, 756x, 3451 | objet et convention |
| Fixed Assets | acquisition/production/cession | 2xx, 28x, 29x, 651x, 751x, 3481 | pièce, origine, amortissement, sortie |
| Cooperative Operations | opérations en commun | 3464/4464, 6185/6186, 7185/7186 | partenaire et clé de répartition |
| Period Close | inventaire/clôture | 349x, 449x, 39x, 45x, 59xx, 8xxx, 119x | cut-off, contrepassation, états |

Les domaines opérationnels ne doivent pas écrire directement dans le grand livre. Le moteur de règles versionné produit des écritures idempotentes, liées à l'événement source, au justificatif, au modèle PCSC, à la dimension coopérative, à l'exercice et à la règle de mapping.

## 7. Tests d'acceptation à prévoir

1. Une fiche membre sans admission juridiquement validée ne génère aucune écriture de capital.
2. Une admission validée génère une seule écriture 3461/1111, traçable et idempotente.
3. L'appel de capital distingue souscrit, exigé et libéré via 3462/1119.
4. Une sortie bloque le remboursement tant que parts, pertes, ristournes, dettes et approbations ne sont pas calculés.
5. Un inventaire physique clôturé génère une variation par catégorie de stock.
6. Un transfert entre comptes de trésorerie n'est ni produit ni charge ; le compte de passage est soldé.
7. Facture sans livraison et livraison sans facture suivent deux traitements distincts.
8. 3455/4455/4456/3456 sont réconciliés avec la déclaration de TVA.
9. Une subvention d'investissement suit sa convention et n'est pas classée en subvention d'exploitation.
10. Les comptes de classe 8 sont postés uniquement par la clôture.
11. Les dimensions 1/2/3 sont conservées et les opérations non exclusives sont isolables.
12. Le modèle simplifié n'utilise pas les comptes détaillés du modèle normal lorsque le PCSC prévoit un regroupement spécifique.
13. Une même source métier ne génère jamais deux fois la même écriture après retry/outbox.

## 8. Verdict

Le titre V est exploitable comme base d'audit fonctionnel des classes 1 à 8. Les CSV candidats sont insuffisants pour la production ; l'écart juridique sur l'ancienne affectation de 2 % doit être traité dans les règles de répartition des excédents.

**NE PAS ACTIVER LE CATALOGUE CANDIDAT EN PRODUCTION.** La prochaine étape est la transcription exhaustive et séparée des modèles normal et simplifié, avec une ligne par compte, parent, niveau, type, page imprimée et statut de vérification, suivie d'une collation visuelle indépendante. Aucune migration/seeder de production avant validation.


### Addendum — vérification visuelle de la divergence 1158/1155

Le PDF fourni a été rendu directement : page PDF 150 (pagination imprimée 158) confirme visuellement le compte 1158 « Autres réserves réglementées » au Titre IV normal ; page PDF 209 (pagination imprimée 218) confirme visuellement les références 1155 au Titre V. La table simplifiée du Titre IV (page imprimée 155, page PDF 147) a également été vérifiée visuellement : elle regroupe les réserves dans 117 « Réserves diverses » et ne détaille pas 1155/1158. Les règles du Titre V s'appliquent donc au modèle simplifié par analogie selon l'introduction, mais les comptes à mouvementer doivent respecter les codes regroupés du modèle simplifié.


## Addendum — contrôle qualité structurel des 16 référentiels (16 décembre 2026)

Un contrôle automatisé de parsing a été relancé sur les fichiers du modèle normal (classes 1 à 8) et du modèle simplifié (classes 1 à 8). Résultats :
- modèle normal : 8 fichiers présents ; codes uniques par classe ; aucun parent manquant ; modèle déclaré homogène ;
- modèle simplifié : 8 fichiers présents ; codes uniques par classe sauf la classe 1 simplifiée qui conserve le doublon source 1169 ; aucun parent manquant ; modèle déclaré homogène ;
- les 16 fichiers ont été parsés selon leurs guillemets CSV ; les contrôles de largeur ont détecté une ligne mal formée dans la classe 2 normale (24813), causée par une virgule non protégée dans la note ;
- correction effectuée : champ `label_fr` de 24813 laissé vide comme dans la source, page imprimée fixée à 163, statut `SOURCE_LABEL_EMPTY_CROSSWALK_SEPARATE`, note correctement échappée ; le libellé d'affichage reste dans le fichier de rapprochement opérationnel séparé.

Le doublon 1169 en classe 1 simplifiée est une anomalie documentaire à préserver, mais il interdit une clé unique `(model, code)` tant qu'une décision formelle n'a pas été prise. Il doit être représenté dans la couche de transcription avec un identifiant d'occurrence/source et ne doit pas être chargé tel quel dans une table de comptes de production.

Ces contrôles sont structurels. Ils ne remplacent pas la collation visuelle exhaustive ligne par ligne, la validation des règles du Titre V, les tests d'écritures, ni la revue d'un professionnel comptable marocain.


## 9. Registre opérationnel structuré — classes 2 à 8

Le fichier `data/pcsc_account_operating_rules.csv` est ajouté comme registre de travail des règles extraites de l'audit fonctionnel. Il contient 30 règles regroupées par familles de comptes, avec :
- portée modèle normal/simplifié ;
- comptes concernés ;
- règle de fonctionnement ;
- direction d'écriture indicative ou réserve explicite ;
- événements déclencheurs ;
- pièces justificatives attendues ;
- pages du Titre V ;
- statut de validation.

**Tous les enregistrements portent le statut `EXTRACTED_PENDING_VISUAL_REVIEW_AND_ACCOUNTANT_APPROVAL`**, sauf le point 223 bloqué pour revue juridique. Ce registre n'est ni une autorisation de générer des écritures, ni un moteur de comptabilisation. Les règles doivent être vérifiées contre les pages exactes et chaque sous-compte avant implémentation.

### Bloquants identifiés avant activation

1. La règle de capitalisation 2210 et le traitement des droits incorporels 223 nécessitent validation juridique/comptable.
2. Les contreparties et sens exacts des amortissements, dépréciations, provisions, variations de stocks et cessions doivent être mappés compte par compte.
3. Les règles de TVA, paie, subventions et ristournes nécessitent une validation par régime et par texte marocain actuel.
4. Les formules exactes de classe 8 et leur lien avec CPC/ESG doivent être reproduits à partir des pages 294–296 et des états de synthèse.
5. Le modèle simplifié doit être lié à ses propres codes et comptes regroupés, jamais par copie des comptes normaux.

Le registre est un artefact de préparation à la validation, pas une preuve de collation exhaustive.


### Addendum — Titre V classe 2 contrôlé visuellement

Le Titre V classe 2 a été vérifié sur les pages imprimées 225 à 239 (PDF numérique 216–230). Les règles détaillées et écritures indicatives sont dans le registre des règles (R2-07 à R2-26). Deux blocages sont formellement identifiés : divergence 2515 au Titre IV contre 2518 au Titre V ; références légales R&D fondées sur la loi 24-83 abrogée, à requalifier au regard de la loi 112-12. Les règles restent à valider par un professionnel comptable/juridique.


## Décisions utilisateur intégrées — 17 décembre 2026

Les règles opérationnelles ont été alignées sur les arbitrages explicites :

- 1169 simplifié : Déficits, sens débiteur (–), seule définition opérationnelle ; les deux occurrences source sont préservées.
- 2515 : parts sociales dans d'autres coopératives et unions ; 2518 : titres durables dans des sociétés commerciales classiques.
- 7037 n'est pas chargé opérationnellement ; le compte opérationnel corrigé est 7307 sous 730.
- Pour l'ESG, 716 (normal) ou 7106 (simplifié) s'ajoute à la valeur ajoutée pour EBE/IBE ; 715 est exclu.
- 7123 n'est pas créé dans le référentiel officiel, le Titre IV primant.
- 7551 n'est pas créé ; normal = 7577/7578 ; simplifié = 7507.

Les règles R2-21, R7-06, R7-12 et R7-15 sont mises à jour. Les statuts PCSC-A02, A14, A16, A17, A18, A20 et A21 reflètent l'arbitrage. Les numéros source sont conservés dans la piste d'audit.

Les vérifications techniques suivantes restent ouvertes : présence et rattachement exacts de 7106 et 7507 dans le Titre IV simplifié ; implémentation et tests du calcul ESG ; validation du sens débiteur et du mapping de 1169 dans le moteur comptable.


## Addendum — collation visuelle ciblée des classes 6 et 7 (17 décembre 2026)

Le fichier source original a été contrôlé par lecture directe de ses propriétés PDF : **302 pages numériques**. Les pages de nomenclature ont été rendues depuis ce fichier, et les numéros imprimés ont été relevés dans les pieds de page.

### Pages du Titre IV contrôlées

- Modèle normal, classe 6 : pages imprimées 177 à 184 (PDF 169 à 176).
- Modèle normal, classe 7 : pages imprimées 185 à 189 (PDF 177 à 181).
- Modèle simplifié, classe 6 : pages imprimées 204 à 206 (PDF 195 à 197).
- Modèle simplifié, classe 7 : pages imprimées 207 à 208 (PDF 198 à 199).

Les quatre CSV existants contiennent respectivement 255, 160, 76 et 51 lignes de données ; aucune ligne mal formée n'a été détectée lors du parsing CSV. Ce contrôle structurel ne signifie pas que chaque libellé et chaque compte de toutes les classes 6 et 7 ont reçu une validation individuelle exhaustive.

### Observations de collation utiles au calcul ESG

1. En normal, la page imprimée 179 montre 6137 et 6141 à 6144 directement rattachés à 61, et non à des rubriques numériques 613 ou 614. La page 180 poursuit les comptes 6145 à 6149, puis 616 et 617.
2. En simplifié, 613/614 est bien une rubrique de regroupement ; ses comptes 6131 à 6137 et 6141 à 6149 sont détaillés sur les pages 204–205.
3. En normal, les comptes 6161, 6167, 6171, 6174 et 6176 possèdent des subdivisions. Le calcul EBE/IBE ne doit donc pas se limiter aux soldes des seuls comptes parents lorsque les écritures sont portées sur les subdivisions.
4. En simplifié, 6177 — Rémunération du Directeur est un compte distinct de la classe 6 ; le normal porte la rémunération du directeur dans la subdivision 61715 de 6171.
5. Les pages imprimées 185–186 confirment les postes normaux 711, 712, 713 et 714. La nomenclature ne contient pas 7123. Le Titre V peut citer ce code, mais il n'est pas ajouté au catalogue opérationnel du Titre IV.
6. Les comptes 7119 et 7129 sont des réductions accordées sur ventes ; leurs soldes doivent conserver leur sens réel (généralement débiteur) afin de réduire les produits sans écrêtage.

### Conséquence technique

- PcscValueAddedCalculator calcule la VA à partir des soldes des comptes détaillés des familles 711–714, diminués des familles 611–612 et 6131–6137 / 6141–6149. Il exclut explicitement 7123.
- PcscEsgCalculator agrège désormais aussi les subdivisions admissibles de 616 et 617, en plus des subdivisions 716 déjà prises en charge.
- Les deux calculateurs refusent le cumul d'un compte parent et de l'un de ses descendants dans une même entrée, afin d'éviter le double comptage.
- Les comptes de regroupement non numériques 613/614 et les postes de synthèse ne sont pas des comptes de mouvement.

**Limite restante :** ces calculateurs sont des fonctions pures de calcul de soldes, pas un moteur de comptabilité. Les listes d'admissibilité doivent encore être raccordées à un référentiel PCSC validé et les résultats doivent être couverts par les tests exécutés localement. Ne pas activer de génération d'écritures ou de clôture de production sur cette seule base.


## Classe 6 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 6 a été relu sur les pages imprimées 268 à 282 (PDF numérique 259 à 273). Les règles R6-01 à R6-14 du fichier pcsc_account_operating_rules.csv ont été rapprochées des pages correspondantes ; leur statut est passé à « VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL ». La revue confirme notamment :

- classification des charges en 61, 63, 65 et 67 ; charges hors taxes récupérables ; distinction entre charges, remboursements de dettes et immobilisations (p.268) ;
- rattachement à l'exercice de consommation, charges constatées d'avance 3491, charges à payer via le tiers concerné ou 4491, réimputation par 714/7197/7397/7597 et annulation des provisions par 719/739/759 (p.270–271) ;
- achats, TVA récupérable, stocks, réductions commerciales et cut-off factures/livraisons (p.272–274) ;
- charges externes, frais des administrateurs selon caractère courant/non courant, impôts et taxes (p.274–275) ;
- charges de personnel et dettes salariales/sociales (p.276) ; autres charges d'exploitation et contrepartie 4464 pour 6185/6186 (p.276–277) ;
- dotations 619, 639 et 659 avec les comptes correcteurs/provisions correspondants (p.277–281) ; charges financières, cessions, subventions accordées et charges non courantes (p.279–281) ;
- impôts sur les résultats 6701/6705/6708 et exclusion des pénalités du compte 6708 vers le poste 658 (p.282).

La pagination imprimée de la classe 6 s'arrête à la page 282 ; la page 283 ouvre la classe 7. Les codes 6196, 6396 et 6596 sont lisibles sur le scan et ne doivent pas être remplacés par les lectures OCR erronées contenant « % ». Le compte normal `61515` est inclus dans la règle R6-08 et le calcul EBE/IBE ; le `61615` du CGNC reste une correspondance externe, jamais un code PCSC.

**Limite :** cette collation confirme le texte et les règles décrites par le Titre V ; elle ne constitue pas une approbation d'expert-comptable, ni une validation de paramétrage automatique. Les règles anciennes qui renvoient à la loi 24-83 doivent être confrontées au droit coopératif actuel avant activation.


## Classe 7 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 7 a été collationné sur les pages imprimées **283 à 293** (PDF numérique 274 à 284). Les règles R7-01 à R7-15 du registre des règles de fonctionnement ont été rapprochées des pages originales. Les règles non arbitrées sont désormais marquées `VERIFIED_VISUALLY_PENDING_ACCOUNTANT_APPROVAL`; les arbitrages utilisateurs A17, A18, A20 et les règles R7-06, R7-09, R7-12, R7-15 restent préservés.

Points importants confirmés :
- rattachement des produits à l'exercice ; produits anticipés éliminés via 4491 et produits acquis non facturés constatés via 3427 (p.285) ;
- ventes de marchandises, ventes de biens et services, réductions postérieures à facture, et absence de comptabilisation séparée des réductions déjà sur facture (p.285–286) ;
- 7123 et 753 sont cités au Titre V mais absents du Titre IV ; ils restent exclus du catalogue opérationnel (A18 et A27) ;
- 7131–7134 : stock initial au débit, stock final au crédit ; 7135/7136 renvoient aux commentaires des comptes 3135/3155 (p.286–287) ; le libellé Titre V de 7135 diffère du Titre IV (A27) ;
- immobilisations produites par la coopérative (714), subventions d'exploitation (7161/7168), autres produits (718) et reprises/transferts (719) (p.287–289) ;
- 718 n'entre pas dans le calcul de la valeur ajoutée ; les produits d'exploitation 718/719 interviennent dans le résultat d'exploitation ; les règles de calcul ESG arbitrées pour 716 restent prioritaires (A17) ;
- produits financiers 732/733/738/739, dont 7386 pour les escomptes obtenus même déduits directement des factures d'achat (p.289–291) ;
- produits non courants : 751, 756, 757, 758, 759 ; le Titre V imprime 7551 sous 757, tandis que le Titre IV normal imprime 7571 (A20) ; 7514 est limité aux valeurs conférant un droit de propriété (postes 251 et 258) (p.291–293).

Le code 7197 est décrit comme transfert de charges générique au Titre V ; le Titre IV normal imprime la subdivision littérale 71967 pour les TCE charges du personnel (A26). Le Titre V ne permet pas de remplacer ce code par 71977.

**Limite :** les règles sont collationnées à la source, mais elles ne constituent pas une approbation d'expert-comptable ni une validation de paramétrage automatique. Le poste 753 et les variantes de libellés restent tracés dans A27.


## Classe 8 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 8 a été collationné sur les pages imprimées **294 à 296** (PDF numérique 285 à 287). Les règles R8-01 à R8-10 ont été rapprochées des pages originales ; elles sont marquées visuellement vérifiées, avec approbation comptable indépendante encore requise (R8-06 conserve l'arbitrage ESG).

Règles confirmées :
- **8100** solde les comptes de charges et produits d'exploitation 61/71 ; résultat d'exploitation positif ou négatif selon le solde (p.294) ;
- **8110** est facultatif et solde 711/611 ; **8140** est facultatif et agrège 8110 ou (711–611), puis 712, 713, 714, moins 612 et 613/614, sans double déduction de 611 (p.294–295) ;
- **8171/8179** sont facultatifs et distincts ; ils soldent 814, 716, 616 et 617 ; le résultat 8100 est ensuite complété par 718, 719, 618 et 619 (p.295) ;
- **8300** solde 73/63 ; **8400** solde 8100/8300 ; **8500** solde 75/65 ; **8600** solde 8400/8500 (p.295–296) ;
- **8800** solde 8600 et les comptes issus de 670, puis se solde vers 1191 (excédent) ou 1199 (déficit) (p.296).

Les postes optionnels 8110, 8140, 8171 et 8179 ne doivent pas être rendus obligatoires dans la configuration de toutes les coopératives. L'affectation ultérieure du résultat (réserves, ristournes, report) ne doit pas être automatisée sur la seule base de ce PCSC ancien ; elle dépend du droit coopératif en vigueur et des décisions régulièrement approuvées.


## Classe 2 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 2 a été collationné sur les pages imprimées **225 à 239** (PDF numérique 216 à 230). Les règles R2-01 à R2-26 ont été rapprochées des pages originales. Les règles de capitalisation, amortissement, dépréciation et cession sont documentées ; R2-04 et R2-15 restent bloquées pour revue juridique du fonds commercial, et R2-13 reste bloquée pour examen de la compatibilité des références historiques à la loi 24-83 avec le droit coopératif actuel.

Points confirmés :
- les immobilisations sont destinées à rester durablement dans la coopérative ; la durée est en principe supérieure à 12 mois ; un actif entièrement amorti reste au bilan tant qu'il subsiste, sauf non-valeurs ; la sortie impose le retrait simultané du coût, des amortissements et des provisions correspondants (p.225) ;
- les frais de transport, installation et montage sont inclus dans le coût d'entrée, pas dans 2121 ; 2121 se limite aux droits de mutation, honoraires/commissions et frais d'actes ; 2125 porte les frais d'émission d'emprunts (p.226–227) ;
- la prime de remboursement 2130 est la différence entre valeur de remboursement et prix d'émission (p.227) ;
- les cessions d'immobilisations incorporelles soldent la valeur d'entrée et amortissements ; la VNC est débitée en 6512, le produit crédité en 7512, contrepartie créance 3481 ou trésorerie (p.227) ;
- 2210 ne reçoit que les dépenses de R&D pour compte propre ; capitalisation exceptionnelle uniquement si projet individualisé, coût distinct et chances sérieuses de succès technique et de rentabilité ; 2220 est plafonné aux frais R&D non amortis (p.227–228) ;
- le Titre V énonce une restriction de propriété du fonds commercial pour les coopératives tout en permettant des droits incorporels distincts ; R2-04/R2-15 restent sous avis juridique (p.228) ;
- les immobilisations corporelles, financières, conversions actif, amortissements et dépréciations sont détaillés p.229–239 ; distinguer amortissement systématique et dépréciation réversible.

La nomenclature Titre IV normale contient 24813 sans libellé imprimé (p.163) ; A03 est clôturée avec le libellé source vide et le rapprochement opérationnel CGNC séparé. Les définitions opérationnelles 2515/2518 suivent l'arbitrage A14 et ne doivent pas altérer les libellés sources.


## Classe 3 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 3 a été collationné sur les pages imprimées **240 à 254** (PDF numérique 231 à 245). Les règles R3-01 à R3-11 sont visuellement vérifiées ; l'approbation comptable indépendante reste requise.

Points confirmés :
- stocks : inventaire physique, valorisation par famille, coût d'entrée et variations par catégorie ; ne pas fusionner marchandises, matières, emballages, terrains, produits en cours, intermédiaires, résiduels et finis (p.240–244) ;
- créances : fournisseurs débiteurs 341x, clients 342x, FAE 3427 et créances douteuses 3424 ; 3427 se contre-passe à l'ouverture ; soldes anormalement créditeurs à reclasser en classe 4 (p.245–247) ;
- personnel, État et coopérateurs : avances, subventions à recevoir, TVA, appels de capital et comptes individuels ; synchronisation Membership uniquement après admission/souscription juridiquement validée (p.248–250) ;
- débiteurs divers et régularisations : 3481/3482, 3491/3493/3495/3497 ; 3497 doit être apuré et soldé à la clôture (p.251–252) ;
- placements, écarts de conversion actif et provisions : 350x, 3701/3702, 391x/394x/3950 ; contrepasser les écarts à l'ouverture et distinguer dépréciation réversible et perte définitive (p.253–254).

A13 est clôturée : le Titre IV simplifié imprime 348 « Débiteurs divers » au-dessus des subdivisions littérales 3471, 3473, 3475, 34751, 34753–34756 et 3478. La transcription conserve 348 et les codes 347x ; le parent virtuel opérationnel 347 est documenté séparément, sans renumérotation.


## Classe 4 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 4 a été collationné sur les pages imprimées **255 à 264** (PDF numérique 246 à 255). Les règles R4-01 à R4-14 sont visuellement vérifiées ; R4-11 demeure bloquée pour revue juridique de la séquence de remboursement du capital des coopérateurs.

Points confirmés :
- fournisseurs 441x : factures, retenues de garantie, effets à payer et factures non parvenues ; 4417 se contre-passe à l'ouverture (p.255–256) ;
- clients créditeurs 442x : avances reçues, consignations d'emballages et avoirs à établir ; 4421 est apuré à la facturation, 4427 à l'émission de l'avoir (p.257) ;
- personnel et organismes sociaux 443x/444x : séparer rémunérations, oppositions, dépôts et charges sociales ; 4447 constate les charges sociales à payer et se contre-passe à l'ouverture (p.257–258) ;
- État/TVA 445x : rapprocher 4455 TVA facturée, 4456 TVA due et 3455/3456 TVA récupérable/crédit de TVA ; si 4456 devient débiteur, virer vers 3456 (p.259–260) ;
- coopérateurs créditeurs : 4464 = opérations faites en commun ; 4465 = ristournes à payer ; 4461 suit la sortie du coopérateur avec prise en compte du capital, pertes et ristournes (p.260–261) ; A06 est confirmée, A14 et la revue juridique restent applicables ;
- autres créanciers 448x en normal ; le modèle simplifié imprime 447x, différence de modèle confirmée par A07 (p.261–262) ;
- régularisations 449x, provisions à court terme 450x et écarts de conversion passif 4701/4702 (p.262–264) ; 4497 est transitoire et doit être soldé à la clôture.

Les codes 447x simplifiés ne doivent jamais être renumérotés en 448x normaux. Les provisions 450x doivent être distinguées des provisions durables de classe 1.


## Classe 5 — collation fonctionnelle visuelle du Titre V

Le Titre V de la classe 5 a été collationné sur les pages imprimées **265 à 267** (PDF numérique 256 à 258). Les règles R5-01 à R5-06 sont visuellement vérifiées ; l'approbation comptable indépendante reste requise.

Points confirmés :
- la trésorerie est strictement à court terme et se répartit entre actif (51), passif (55) et provisions pour dépréciation (59) (p.265) ;
- 5111 et 5113 enregistrent chèques et effets à encaisser ; 5115 est un compte de passage de transferts de fonds et doit être soldé en fin d'exercice (p.265–266) ;
- 5141 banques à solde débiteur et 5146 chèques postaux sont deux comptes distincts ; 514 regroupe uniquement les soldes débiteurs (p.266), conformément à A08 ;
- 5161 caisse et 5165 régies d'avances/accréditifs ont des fonctions distinctes ; les régies suivent les dépenses justifiées et les reversements (p.266) ;
- 5520 crédits d'escompte, 5530 crédits de trésorerie, 5541/5548 banques à soldes créditeurs sont classés en trésorerie-passif (p.267) ;
- 5900 provisions pour dépréciation des comptes de trésorerie : dotation 6396, reprise 7396 ; distinguer dépréciation réversible et perte définitive (p.267).
