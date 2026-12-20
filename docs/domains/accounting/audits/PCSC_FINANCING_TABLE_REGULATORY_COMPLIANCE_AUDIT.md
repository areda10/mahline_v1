# Audit réglementaire — tableau de financement PCSC

## Référentiel juridique et comptable

- Arrêté n° 441-01 du 26 février 2001 : rend obligatoire le Plan comptable spécifique aux coopératives (PCSC).
- Loi n° 112-12, article 71 : la comptabilité de la coopérative est tenue conformément au plan comptable des coopératives.
- PCSC, Titre I, chapitre III, section VI « Tableau de financement », et Titre II, modèles normal et simplifié : prescriptions de construction et de présentation du tableau.
- PCSC, ESG : le tableau de détermination de l'autofinancement produit la CAF et l'AF nécessaires au tableau de financement.

## Structure réglementaire à implémenter

Dans le modèle normal, le tableau de financement comporte deux tableaux complémentaires :

1. **Synthèse des masses du bilan** : montants nets des bilans d'ouverture et de clôture, FRF, BFG et trésorerie nette, avec contrôle vertical FRF - BFG - TN = 0 et classification réglementaire des variations en ressources/emplois.
2. **Tableau des emplois et ressources** : ressources stables et emplois stables présentés en flux bruts, puis variation nette du BFG et variation nette de trésorerie. Le total général des ressources doit être égal au total général des emplois.

Les modèles normal et simplifié ont des présentations distinctes. Le modèle normal comprend cinq états (bilan, CPC, ESG, TF, ETIC) ; son TF comprend la synthèse des masses et le tableau des emplois/ressources. Le modèle simplifié comprend quatre états (bilan, CPC, TF, ETIC) ; son formulaire TF présente la CAF et la synthèse des masses, sans le tableau détaillé emplois/ressources du modèle normal. Le moteur doit donc sélectionner la structure en fonction du modèle comptable publié.

## Règles de calcul issues du PCSC

- FRF = financement permanent - actif immobilisé.
- BFG = actif circulant hors trésorerie - passif circulant hors trésorerie.
- TN = trésorerie-actif - trésorerie-passif.
- Contrôle vertical : FRF - BFG - TN = 0.
- Les augmentations du FRF sont des ressources et ses diminutions des emplois.
- Les augmentations du BFG sont des emplois et ses diminutions des ressources.
- Les augmentations de trésorerie nette sont des emplois et ses diminutions des ressources.
- Les ressources/emplois stables doivent être présentés en mouvements bruts extraits du grand livre.
- Les virements de compte à compte et les mouvements qui ne constituent pas des flux doivent être neutralisés.
- Les écarts de conversion doivent être annulés dans les comptes concernés.
- La CAF est calculée par méthode additive depuis le résultat net : ajouter les dotations éligibles, retrancher les reprises éligibles et neutraliser le résultat de cession (produit de cession retranché, valeur nette comptable ajoutée). L'autofinancement = CAF - ristournes/distributions ou retraits de l'exercice.
- La méthode soustractive à partir de l'EBE constitue un contrôle indépendant recommandé, et non un substitut silencieux au calcul PCSC additif.

## État de conformité réel de MAHLINE

Le code actuel est un socle technique et ne doit pas être présenté comme un état réglementaire certifié.

- Le calculateur des masses du bilan couvre les six masses fonctionnelles et les contrôles FRF/BFG/TN.
- Les registres de mapping Bilan et financement sont versionnés, approuvés et liés au plan comptable.
- L'extracteur de flux stables ne doit jamais compenser des opérations distinctes par simple code de flux. Les contrepassations exactes à l'intérieur de la même période sont maintenant neutralisées avec leur écriture d'origine ; une contrepassation d'une période antérieure bloque l'extraction jusqu'à reclassification PCSC explicite. Les autres mouvements non-flux doivent être neutralisés sur la base d'une relation métier vérifiable.
- Les mappings actuels ne suffisent pas à distinguer tous les flux PCSC, les virements internes, les acquisitions/cessions, les remboursements d'emprunts, les apports, les ristournes, les écarts de conversion et les écritures de régularisation.
- Le calculateur additif CAF/AF et son intégration au rapport sont présents. Les montants sont toutefois encore fournis explicitement : l'extraction automatique depuis le grand livre, les mappings CAF/AF approuvés et le rapprochement des produits de cession avec la VNC par immobilisation restent à développer.
- La séparation de présentation normal/simplifié est implémentée dans le service de rapport. Les rubriques détaillées A à H du modèle normal ne sont pas encore imposées dans le registre de flux et doivent être reliées aux comptes et opérations PCSC.
- Les balances d'ouverture/clôture doivent intégrer les écritures d'inventaire, amortissements, provisions, régularisations et rattachements avant génération.
- Le contrôle de cohérence final doit démontrer l'égalité ressources = emplois et fournir un état des écarts non résolus ; aucun ajustement automatique d'équilibrage n'est autorisé.

## Contrôles logiciels obligatoires avant activation réglementaire

1. Exiger une clôture comptable validée et des balances d'ouverture/clôture issues des écritures d'inventaire.
2. Verrouiller la permanence des méthodes et documenter les changements de mapping et de présentation dans l'ETIC.
3. Exiger une preuve d'approbation des mappings PCSC par un responsable comptable habilité.
4. Distinguer les flux bruts des variations nettes et neutraliser seulement les mouvements identifiés comme non-flux.
5. Alimenter automatiquement la CAF/AF depuis le CPC/ESG et les retraitements approuvés, avec piste d'audit compte par compte et rapprochement des cessions/VNC.
6. Compléter les sous-rubriques officielles de B à H et leur ventilation compte/opération dans le modèle normal ; conserver A comme ligne CAF/AF calculée.
7. Produire le formulaire normal ou simplifié applicable sans mélanger leurs structures, puis bloquer la publication si les contrôles propres au modèle échouent.
8. Conserver la traçabilité de chaque montant jusqu'au compte, à la ligne de journal et à la pièce justificative.
9. Faire valider les règles, mappings et états imprimés par un expert-comptable marocain connaissant le PCSC avant toute qualification de conformité réglementaire.

## Source de référence consultée

- Arrêté n° 441-01 sur le site de l'ODCO : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- Plan comptable spécifique aux coopératives, édition reproduisant l'arrêté n° 441-01, Titre I chapitre III et Titre II : https://www.nyb.ma/wp-content/uploads/2020/08/plan-comptable-des-copp%C3%A9ratives.pdf

## Décision d'audit

**Statut : non certifié / en cours de mise en conformité.** Le code ne peut pas être présenté comme tableau de financement PCSC réglementaire tant que CAF/AF, neutralisations, flux bruts, présentation normal/simplifié, rubriques détaillées, contrôles de clôture et validation professionnelle ne sont pas achevés.
