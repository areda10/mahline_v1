# MAHLINE — Audit fonctionnel PCSC — Classe 1 (Titre V)

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Source de règles : Titre V du PCSC, classe 1 « Comptes de financement permanent », pages imprimées 213–224.
- Source de nomenclature : Titre IV, modèle normal pages 158–160 ; modèle simplifié cadre p.155 et nomenclature détaillée p.194–195.
- Statut : **TITRE V P.213–224 COLLATIONNÉ VISUELLEMENT — VALIDATION COMPTABLE INDÉPENDANTE EN ATTENTE**
- Référence institutionnelle : arrêté ODCO n° 441-01 ; la loi 112-12 encadre les règles actuelles des coopératives.

## 1. Périmètre de la classe

La classe 1 regroupe :
- 11 — Capitaux propres ;
- 13 — Capitaux propres assimilés ;
- 14 — Dettes de financement ;
- 15 — Provisions durables pour risques et charges ;
- 16 — Comptes de liaison des établissements et succursales ;
- 17 — Écarts de conversion passif.

Le modèle simplifié conserve ses propres regroupements : notamment 116, 117, 130, 140 et 150. Il ne faut pas importer directement les subdivisions du modèle normal dans le catalogue simplifié. Le Titre V décrit le fonctionnement du modèle normal et indique que les comptes simplifiés fonctionnent dans des conditions analogues ; les regroupements et codes simplifiés restent ceux du Titre IV.

## 2. Règles fonctionnelles extraites

### 2.1 Capital coopératif et comptes des membres

- 1111 « Capital de la coopérative » enregistre les parts souscrites par les membres. La contrepartie identifiée par le PCSC est 3461 « Coopérateurs — comptes d’apport à la coopérative ».
- L’enregistrement suppose que l’admission soit juridiquement acquise et que la souscription soit justifiée. Une simple création de profil, demande d’adhésion ou préinscription ne constitue pas un événement comptable de capital.
- 1119 suit le capital souscrit non exigé. 3461 et 3462 distinguent les comptes d’apport et le capital souscrit/exigé non versé : ne pas confondre souscription, appel et libération.
- Lors du retrait, de l’exclusion ou du décès d’un membre, le mécanisme de sortie mobilise 4461 « Coopérateurs — Capital à rembourser ». Le remboursement doit tenir compte des éléments du dossier du membre et des règles légales/statutaires applicables ; le déclenchement d’un statut « sorti » dans Membership ne doit pas payer automatiquement le capital.

### 2.2 Primes

- 1121 : primes d’admission ; 1122 : primes de fusion ; 1123 : primes d’apport.
- La prime d’admission est liée à la décision annuelle de l’assemblée générale et est perçue une seule fois lors de l’adhésion selon la règle décrite par le PCSC.
- Ne pas assimiler la prime à une part sociale ni la calculer à partir d’un paramètre non approuvé.

### 2.3 Réserves, reports et résultat

- 1130 porte les écarts de réévaluation ayant le caractère de capitaux propres.
- 1140 porte la réserve légale.
- Le Titre IV (modèle normal, page imprimée 158) donne 1158 « Autres réserves réglementées ». Le Titre V (page imprimée 218) emploie pourtant 1155 dans ses modalités de fonctionnement et cite 1151, 1152 et 1155 comme comptes débités. Il existe donc une divergence interne au PCSC : conserver 1158 dans le catalogue Titre IV, ne pas créer 1155 par déduction, et enregistrer une anomalie de référence à résoudre par interprétation comptable/juridique documentée.
- 1161/1169 portent les reports à nouveau excédentaire/déficitaire ; 1181/1189 les résultats en instance d’affectation ; 1191/1199 le résultat net de l’exercice.
- 1191 ou 1199 reprend le solde du compte 8800 selon le signe du résultat.
- Les réserves et résultats en attente ne doivent pas être distribués par une automatisation de routine : l’affectation dépend de la loi en vigueur, des statuts et des décisions des organes compétents.

### 2.4 Subventions d’investissement et provisions réglementées

- 1311 enregistre les subventions d’investissement reçues ; 1319 suit la fraction virée au CPC.
- Le transfert en produits est étalé selon le rythme d’amortissement des immobilisations financées ; pour les immobilisations non amortissables, le PCSC prévoit un traitement lié à la durée d’inaliénabilité ou, à défaut, un étalement selon la règle décrite dans le texte. La convention et la nature de l’actif doivent être conservées.
- 1351 à 1358 recensent les provisions réglementées. Leur existence comptable ne suffit pas à établir leur base légale actuelle : chaque utilisation doit être reliée à une disposition applicable et à une validation comptable.

### 2.5 Dettes de financement

- 1410 concerne les emprunts obligataires.
- 1481 à 1488 regroupent les autres dettes de financement : établissements de crédit, avances de l’État, dettes rattachées à des participations, billets de fonds, avances/comptes courants bloqués, fournisseurs d’immobilisations, dépôts et cautionnements reçus et dettes diverses.
- Les dettes de financement dont le délai initial est supérieur à douze mois restent classées dans leur compte d’origine jusqu’à extinction, sauf changement affectant les conditions initiales, conformément à la logique fonctionnelle du PCSC.

### 2.6 Provisions durables, liaison et conversion

- 151x couvre les provisions durables pour risques ; 155x celles pour charges. Les provisions sont réexaminées à chaque clôture. À la réalisation du risque, la provision concernée est reprise et la charge réelle est constatée dans le compte approprié.
- 1601/1605 sont des comptes de liaison siège/établissements lorsque des comptabilités distinctes existent. Ils doivent être réciproques et soldés à la clôture ; ils ne constituent pas un financement externe à présenter comme dette ordinaire.
- 1710/1720 portent les écarts de conversion passif sur éléments stables et sont contrepassés à l’ouverture de l’exercice suivant selon le traitement PCSC.

## 3. Contrôles fonctionnels obligatoires dans MAHLINE

| Contrôle | Règle d’acceptation |
|---|---|
| Admission | Aucune écriture de capital avant validation juridique de l’admission et de la souscription. |
| Unicité | Une admission/souscription ne peut générer qu’une seule écriture comptable ; retry ou rejeu d’outbox idempotent. |
| Capital souscrit | Réconcilier le registre des membres, les parts souscrites et le solde 1111. |
| Capital non exigé | Isoler la fraction non appelée via le compte prévu par le modèle ; ne pas la confondre avec le capital exigé non versé. |
| Capital exigé non versé | Réconcilier les appels de capital et les versements avec les auxiliaires membres et 3462. |
| Sortie d’un membre | Exiger décision, date d’effet, situation des parts, pertes, ristournes et autres comptes du membre avant validation du remboursement. |
| Remboursement | 4461 représente une dette à rembourser ; le paiement en trésorerie est une étape distincte et autorisée. |
| Prime d’admission | Vérifier décision de l’AG, période applicable et absence de perception multiple pour la même admission. |
| Réserve légale | Calcul contrôlé à partir de l’excédent net légalement déterminé et du niveau de réserve par rapport au capital ; validation de l’AG et des règles légales en vigueur. |
| Subvention d’investissement | Conserver convention, actif financé, échéancier de reprise et justification des montants virés en 1319/CPC. |
| Provision | Exiger objet, fait générateur, estimation, approbation et réexamen à chaque clôture. |
| Dette de financement | Conserver contrat, échéancier, devise, taux, maturité initiale et rapprochement du principal/intérêts. |
| Comptes de liaison | Contrôle de réciprocité et solde nul à la clôture. |
| Écarts de conversion | Conserver la devise, le cours, la date de clôture et l’écriture de contrepassation attendue. |

## 4. Alerte juridique : PCSC 2001 et loi 112-12

Le PCSC 2001 conserve des libellés et renvois à l’ancienne loi 24-83, laquelle est abrogée par l’article 106 de la loi 112-12. Il faut donc séparer :
1. la conservation de la nomenclature PCSC source ;
2. la règle juridique actuelle de calcul/affectation ;
3. la décision de l’assemblée générale et les dispositions statutaires applicables.

L’article 69 de la loi 112-12 impose l’affectation de 10 % des excédents nets à la réserve légale jusqu’à ce que celle-ci atteigne le montant du capital ; le prélèvement reprend si le fonds redescend sous ce montant. Le solde est affecté selon les possibilités légales et les décisions compétentes. Ne pas appliquer automatiquement les anciennes obligations PCSC relatives à un fonds de formation sans base juridique actuelle vérifiée.

**Décision MAHLINE :** conserver les comptes PCSC concernés dans le catalogue historique, mais versionner séparément la règle juridique d’affectation et ne jamais coder un prélèvement ancien comme règle active par défaut.

## 5. Séparation normal / simplifié

Le moteur doit sélectionner un modèle comptable au niveau de l’exercice. Les comptes du modèle normal (ex. 1151–1158, 1311/1319, 1410/148x, 151x/155x) ne doivent pas être proposés comme subdivisions du modèle simplifié lorsque celui-ci ne présente que les regroupements 117x, 1300, 1400 et 1500. Les auxiliaires métier (membre, prêt, subvention, provision) restent détaillés dans les sous-ledgers même lorsque le compte général est regroupé.

## 6. Statut et points restant à confirmer

- La règle 1111 ↔ 3461 et le mécanisme de sortie 4461 sont extraits de l’audit fonctionnel Titre V déjà présent dans le dépôt.
- La nomenclature Titre IV conserve 1158 « Autres réserves réglementées » (p.158). Le Titre V cite 1155 dans une phrase sur les réserves (p.218) sans libellé autonome : A01 est clôturée avec réserve documentaire, 1155 n'est pas un compte opérationnel.
- Le modèle simplifié doit rester limité à ses comptes propres et utiliser le contenu du modèle normal pour interpréter les regroupements.
- La revue visuelle du Titre V p.213–224 est terminée ; les correspondances détaillées et la revue par un professionnel comptable marocain restent nécessaires avant activation en production.

## 7. Sources

- PCSC, Titre IV, classe 1 normal : pages imprimées 158–160.
- PCSC, Titre IV, classe 1 simplifié : page imprimée 155.
- PCSC, Titre V, classe 1 : pages imprimées 213–224.
- Arrêté ODCO n° 441-01 du 26 février 2001 : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- Loi 112-12, articles 68 à 71 et article 106 : https://www.odco.gov.ma/wp-content/uploads/2023/09/loi-n-112.12-relative-aux-cooperatives-VF.pdf


## 8. Anomalie documentaire confirmée par comparaison visuelle des deux titres

- **Titre IV, modèle normal, page imprimée 158 (page PDF 150)** : ligne explicite « 1158. Autres réserves réglementées ».
- **Titre V, page imprimée 218 (page PDF 209)** : le texte indique « Sont portées au crédit du compte 1155 les réserves... » et précise « Les comptes 1151, 1152 et 1155 sont débités... ».
- **Décision de collation** : le catalogue de nomenclature reste fidèle au Titre IV et conserve 1158. Le Titre V est transcrit fidèlement avec son renvoi 1155. Une table de correspondance ne doit pas assimiler automatiquement 1155 et 1158. A01 est clôturée avec réserve documentaire ; aucun mapping opérationnel vers 1155 ne doit être activé.


## Addendum — statut A01 confirmé (19 décembre 2026)

Le renvoi Titre V 1155 est une référence croisée en attente, non un compte opérationnel validé. Le code principal Titre IV reste 1158. Contrôle requis : lecture directe du passage du poste 115 dans le volume II du fascicule imprimé ; relever le libellé exact, la page imprimée et joindre la preuve visuelle. Depuis la lecture directe de la page 218, `A01=CLOSED_WITH_DOCUMENTARY_RESERVATION` et `1155=ref_titre_v/prose_only_non_operational`.
