# Audit — registre et extraction des flux stables PCSC

## Objectif

Classer les ressources et emplois stables du tableau de financement à partir des écritures comptables comptabilisées, avec un mapping versionné, approuvé et lié à une version publiée du plan comptable. Le calcul reste en lecture seule : aucune écriture n'est créée ou modifiée.

## Livré

- Tables accounting_pcsc_financing_stable_flow_mapping_sets et accounting_pcsc_financing_stable_flow_mappings.
- Modèles Eloquent avec immuabilité des versions approuvées.
- Relation depuis AccountingChartVersion.
- PcscFinancingStableFlowMappingRegistry : création, remplacement d'un brouillon, approbation et résolution d'un mapping approuvé.
- PcscFinancingStableFlowExtractor : extraction des mouvements à partir des lignes de journaux posted.
- PcscFinancingTableReportService::generateWithApprovedMappingsAndStableFlows() : intégration des flux extraits dans le tableau comparatif.
- Tests feature du registre, de l'extraction, des contrepassations et de l'intégration au rapport.

## Contrat de mapping

Chaque ligne identifie explicitement :

- le compte PCSC ;
- le code d'opération comptable (un caractère) ;
- le code et le libellé du flux ;
- le type resource ou use ;
- le côté de montant attendu (debit ou credit).

Le registre accepte uniquement les comptes postables et validés des classes 1, 2, 6 et 7 appartenant au plan sélectionné. Les classes 3, 4 et 5, qui alimentent les masses du bilan fonctionnel, sont exclues de ce mapping de flux stables. La clé fonctionnelle est le couple compte + code d'opération. Aucun préfixe de compte ne détermine la nature d'un flux. Un même code de flux ne peut pas désigner plusieurs libellés ou plusieurs types resource/use dans un mapping approuvé.

## Extraction et contrôles

- Seules les écritures posted de la coopérative, de la période et de la devise demandées sont considérées.
- Les écritures sans chart_version_id, ou associées à plusieurs versions de plan dans le périmètre, provoquent un rejet. Le mapping doit correspondre exactement à la version du plan portée par les écritures et le snapshot de balance.
- Seules les lignes correspondant exactement au compte + code d'opération approuvés sont sélectionnées. La contrepartie non mappée n'est pas comptée une seconde fois.
- Le montant est signé par rapport au côté attendu du mapping. Les flux sont agrégés en montants bruts par code et sens effectif (ressource/emploi). Une contrepassation exacte reste donc visible en sens opposé ; elle ne fait pas disparaître les deux flux bruts. Les mouvements sans flux (virements internes, reclassements, écarts de conversion) doivent être neutralisés par des règles dédiées et prouvées, pas par une compensation arbitraire par code.
- Les totaux sont calculés en centimes entiers, avec contrôles de dépassement numérique.
- Le rapport journalier est exécuté dans une transaction afin de garder les lectures cohérentes sous le niveau d'isolation MySQL REPEATABLE READ par défaut.
- Les flux de la période courante sont intégrés au tableau ; les masses comparatives proviennent des deux balances de clôture et de leurs mappings approuvés.

## Risques et limites résiduels

- Le registre ne prouve pas à lui seul la pertinence économique d'une catégorie. Une mauvaise décision lors de l'approbation peut classifier un transfert interne, un reclassement ou une différence de change comme flux stable. Ces opérations doivent rester non mappées tant qu'une règle PCSC explicite, revue et testée n'existe pas.
- L'extracteur ne neutralise pas automatiquement les virements entre banques/caisse, les transferts internes, les reclassements ou les écarts de change. Il ne faut pas créer de mapping générique pour ces opérations.
- La CAF/autofinancement réglementaire n'est pas calculée. Le PCSC prescrit la méthode additive depuis le résultat net, avec dotations/reprises éligibles et neutralisation du résultat de cession ; AF = CAF diminuée des ristournes/distributions ou retraits. L'ESG et ses rubriques approuvées doivent être intégrés.
- L'extracteur refuse les écritures d'une période portant plusieurs versions de plan. Un changement de plan en cours de période exige une stratégie de consolidation et de correspondance versionnée qui n'est pas encore implémentée.
- Les deux balances comparatives restent deux lectures de périodes distinctes. La transaction garantit un snapshot cohérent pour la lecture courante et les journaux sur les moteurs/niveaux d'isolation qui fournissent cette garantie ; elle ne rend pas les deux exercices atomiques.
- Le tableau demeure une présentation fonctionnelle provisoire, pas un état réglementaire PCSC certifié. La structure officielle exige les deux tableaux (synthèse des masses et tableau des emplois/ressources), les flux stables bruts, CAF/AF, neutralisation des non-flux et écarts de conversion, et la présentation propre au modèle normal ou simplifié.
- Les hooks Eloquent d'immuabilité restent contournables par SQL/Query Builder direct ; une protection au niveau base de données et une couche de permissions/Policy sont encore nécessaires.
- Les identifiants créateur/approbateur ne disposent pas encore de FK vers la table d'identité.

## Suite recommandée

1. Tester les mappings réels PCSC sur des journaux représentatifs, en particulier les apports, emprunts, acquisitions/cessions d'immobilisations et charges/produits de cession.
2. Définir et valider séparément la neutralisation des transferts internes et des différences de change.
3. Construire la CAF à partir du CPC approuvé et des retraitements documentés.
4. Compléter les règles réglementaires et les contrôles avant toute présentation comme tableau de financement PCSC définitif.
