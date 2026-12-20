# Audit du modèle officiel du tableau de financement PCSC

## Source normative

Arrêté n° 441-01 du 26 février 2001, Plan comptable spécifique aux coopératives (PCSC), Titre I, chapitre III, sections V et VI, et Titre II, modèles normal et simplifié.

Copie du texte du PCSC consultée : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf
Publication de l'arrêté sur le site officiel de l'ODCO : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf

## Règle essentielle : les deux modèles ne présentent pas le même tableau

### Modèle normal

Les cinq états indissociables sont : bilan, CPC, ESG, tableau de financement et ETIC.

Le tableau de financement comporte :
1. Synthèse des masses du bilan.
2. Tableau des emplois et ressources.

Dans le second tableau, les rubriques réglementaires sont :

**I — Ressources stables de l'exercice**
- A. Autofinancement : CAF moins répartition/distribution des excédents.
- B. Cessions et réductions d'immobilisations : incorporelles, corporelles, financières ; récupérations sur créances immobilisées.
- C. Augmentation des capitaux propres et assimilés.
- D. Augmentation des dettes de financement, nettes des primes de remboursement des obligations.
- Total I : A+B+C+D.

**II — Emplois stables de l'exercice**
- E. Acquisitions et augmentations d'immobilisations : incorporelles, corporelles, financières ; augmentation des créances immobilisées.
- F. Diminution des capitaux propres et assimilés.
- G. Diminution des dettes de financement.
- H. Emplois en non-valeurs.
- Total II : E+F+G+H.

**III — Variation du besoin de financement global.**

**IV — Variation de la trésorerie.**

Le total général des emplois doit égaler celui des ressources. Les deux premières masses sont des flux bruts du grand livre ; les variations du BFG et de la trésorerie sont issues des soldes nets des bilans.

### Modèle simplifié

Le modèle simplifié comporte quatre états : bilan, CPC, tableau de financement et ETIC. Le formulaire du tableau de financement présente :
1. Le calcul de la CAF.
2. La synthèse des masses du bilan et ses variations.

Il ne comporte pas le tableau détaillé des emplois et ressources du modèle normal. Le logiciel ne doit donc ni imposer le mapping de flux stables détaillé à ce modèle, ni afficher artificiellement les rubriques A à H.

## Règles de calcul obligatoires

### CAF additive

CAF = résultat net
- produits de cessions d'immobilisations
+ valeurs nettes d'amortissement des immobilisations cédées ou retirées
+ dotations éligibles (hors actifs/passifs circulants et trésorerie)
- reprises éligibles sur amortissements/provisions
- reprises sur subventions d'investissement.

Autofinancement (modèle normal) = CAF - distributions ou retraits de l'exercice.

La méthode soustractive depuis l'EBE est un contrôle analytique recommandé, pas un remplacement automatique de la méthode additive.

### Synthèse des masses

- FRF = financement permanent - actif immobilisé.
- BFG = actif circulant hors trésorerie - passif circulant hors trésorerie.
- TN = trésorerie-actif - trésorerie-passif.
- Contrôle vertical : FRF - BFG - TN = 0.
- Variation FRF : hausse = ressource ; baisse = emploi.
- Variation BFG : hausse = emploi ; baisse = ressource.
- Variation TN : hausse = emploi ; baisse = ressource.
- Contrôle horizontal : variation FRF - variation BFG - variation TN = 0.

### Neutralisations

Les mouvements non constitutifs de flux, notamment les virements de compte à compte, doivent être neutralisés. Les écarts de conversion doivent être annulés dans les comptes concernés. Ces neutralisations doivent être basées sur des relations de journaux et opérations identifiables, jamais sur une compensation globale arbitraire par code.

## État d'implémentation MAHLINE

- Calculateur des masses fonctionnelles et contrôles FRF/BFG/TN : implémenté.
- Mappings approuvés des masses du bilan : implémentés.
- Mappings approuvés des flux stables : les codes de ligne officiels B à H sont maintenant imposés dans le registre ; B-D sont exclusivement des ressources et E-H exclusivement des emplois. La ligne A est réservée à l'autofinancement calculé par CAF/AF.
- Extraction des flux depuis les journaux comptabilisés : implémentée pour les rubriques B-H. Les contrepassations exactes dont l'original et la contrepassation sont dans la même période sont neutralisées ensemble ; une contrepassation dont l'original est hors période bloque l'extraction et exige une reclassification PCSC explicite. Les autres neutralisations non-flux et écarts de conversion restent incomplètes.
- Calculateur pur CAF/AF additive : implémenté avec entrées explicitement classifiées.
- Intégration CAF/AF au rapport : implémentée ; AF est présentée sous la ligne officielle A pour le modèle normal, CAF affichée pour le modèle simplifié.
- Présentation modèle normal vs simplifié : séparation ajoutée au service de rapport.
- Correction de validation : les ancres PCRE du registre et de l'extracteur sont désormais correctement interprétées ; les codes hors rubriques PCSC et les directions de flux incompatibles sont rejetés avant extraction.
- Registre CAF/AF versionné et approuvé : premier socle implémenté pour les composantes tirées des comptes et catégories d'opération (cessions, dotations, reprises, reprises de subventions d'investissement, distributions/retraits). L'extraction automatique et l'intégration au rapport ne sont pas encore implémentées.
- Valeur nette comptable des immobilisations cédées : exclue volontairement du mapping de comptes ; elle devra provenir du registre des immobilisations et d'un événement de sortie documenté, avec rapprochement de la valeur brute et des amortissements cumulés.
- Contrôles de clôture, sous-rubriques détaillées B-H, neutralisations des non-flux et ETIC : non terminés.

## Décision

L'implémentation actuelle est un socle de calcul et de présentation aligné sur plusieurs prescriptions du PCSC. Elle n'est pas encore un état de synthèse réglementaire complet ni certifié. Le statut de publication doit rester bloqué tant que les mappings CAF/AF ne sont pas approuvés, les retraitements et neutralisations automatisés et vérifiés, les rubriques officielles A-H intégrées pour le modèle normal, et les contrôles de clôture/ETIC satisfaits.

Une validation finale par un expert-comptable marocain connaissant le PCSC est requise avant toute commercialisation de la fonction comme conforme réglementaire.
