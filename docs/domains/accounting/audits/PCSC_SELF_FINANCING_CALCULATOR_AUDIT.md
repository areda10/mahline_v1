# Audit d'implémentation — CAF et autofinancement PCSC

## Référentiel
PCSC, Titre I, chapitre III, section V (ESG), paragraphe 2 « Capacité d'autofinancement ou autofinancement », et section VI « Tableau de financement ». Arrêté n° 441-01 du 26 février 2001.

La méthode additive part du résultat net :
- retrancher les produits de cession d'immobilisations ;
- ajouter les valeurs nettes d'amortissement des immobilisations cédées ou retirées ;
- ajouter les dotations éligibles hors actifs/passifs circulants et trésorerie ;
- retrancher les reprises éligibles sur amortissements/provisions et sur subventions d'investissement.
L'autofinancement = CAF - distributions ou retraits durant l'exercice.

## Livré
- Calculateur pur PcscSelfFinancingCalculator.
- Familles de retraitements distinctes et explicites.
- Intégration dans PcscFinancingTableReportService : AF comme ressource stable dans le modèle normal ; CAF seule dans le formulaire simplifié.
- Chaînes décimales, centimes entiers, contrôles de plage et sommes sûres.
- Résultats déficitaires acceptés.
- Détail des lignes restitué pour audit.
- Aucune inférence par préfixe et aucune écriture générée.
- Tests unitaires couvrant formule, déficit, doublons, montants invalides et dépassement numérique.

## Limites
Le calculateur n'est pas encore alimenté automatiquement par le grand livre. Le rapport accepte ces montants explicites et vérifie la cohérence du modèle comptable, mais les valeurs ne sont pas encore garanties par un mapping de comptes approuvé ni une extraction automatique. Les montants doivent provenir de rubriques PCSC approuvées. Les dotations/reprises sur actifs et passifs circulants, y compris trésorerie, sont exclues. Produits de cession et VNC doivent être reliés à la même opération et à ses pièces. Distributions/retraits doivent être justifiés par les écritures d'affectation et les décisions de la coopérative.

La méthode soustractive depuis l'EBE est un contrôle analytique distinct, non substitutif à la méthode additive officielle.

Avant qualification réglementaire globale, il faut encore un registre de mapping CAF/AF versionné et approuvé, extraction comptable traçable, rapprochement des produits de cession et VNC par immobilisation, neutralisation des non-flux et écarts de conversion, intégration des rubriques officielles A-H pour le modèle normal, et contrôles de clôture/ETIC. Le modèle simplifié doit conserver sa présentation officielle distincte : CAF et synthèse des masses, sans tableau détaillé emplois/ressources.

## Statut
Socle de calcul de la formule additive PCSC documentée ; intégration comptable et conformité globale du tableau non achevées. Ne pas qualifier l'état de réglementaire certifié à ce stade.
