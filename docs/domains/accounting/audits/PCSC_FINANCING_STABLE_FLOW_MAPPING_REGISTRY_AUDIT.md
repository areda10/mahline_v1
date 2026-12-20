# Audit — registre des mappings des flux stables PCSC

## Objectif

Cette étape prépare la classification contrôlée des ressources et emplois stables du tableau de financement. Elle ne calcule pas encore les flux depuis les journaux : elle établit d'abord un référentiel versionné, lié à une version publiée du plan comptable et soumis à approbation.

## Livré

- Migration des tables `accounting_pcsc_financing_stable_flow_mapping_sets` et `accounting_pcsc_financing_stable_flow_mappings`.
- Modèles Eloquent avec immutabilité des versions approuvées.
- Relation depuis `AccountingChartVersion`.
- Service `PcscFinancingStableFlowMappingRegistry` : création, remplacement d'un brouillon, approbation et résolution d'un mapping approuvé.
- Tests feature de création/approbation, doublons, classes de comptes non admissibles, compte hors plan et immutabilité.

## Contrat de mapping

Chaque ligne identifie explicitement :

- le compte PCSC ;
- le code d'opération comptable (un caractère), afin de ne pas classifier indistinctement toutes les écritures d'un compte ;
- le code et le libellé du flux ;
- le type `resource` ou `use` ;
- le côté du montant à retenir (`debit` ou `credit`).

Le registre accepte uniquement les comptes postables et validés des classes 1, 2, 6 et 7 appartenant au plan sélectionné. Les classes 3, 4 et 5, qui alimentent les masses du bilan fonctionnel, sont exclues de ce mapping de flux stables. La clé fonctionnelle est le couple compte + code d'opération ; un même compte peut donc être classé différemment selon la nature explicite de l'opération.

Aucun code de flux n'est déduit du préfixe du compte. Aucun code d'opération ni aucune nature de flux n'est pré-rempli automatiquement.

## Contrôles

- Plan comptable publié et validé requis.
- Créateur et approbateur validés comme ULID ; preuve d'approbation non vide.
- Code de version et empreinte SHA-256 validés.
- Codes de compte présents dans le plan exact, postables et validés.
- Type de flux et côté de montant limités aux valeurs autorisées.
- Unicité du couple compte + code d'opération dans une version.
- Revalidation complète des lignes au moment de l'approbation.
- Résolution réservée à une version approuvée liée au plan comptable demandé.
- Les protections d'immuabilité Eloquent bloquent la modification et la suppression des versions et lignes approuvées.

## Risques et limites résiduels

- Le registre n'extrait pas encore les flux depuis `accounting_journal_lines`. Il ne doit donc pas être présenté comme un calcul automatique du tableau de financement.
- L'extraction future devra joindre uniquement les écritures `posted`, filtrer par coopérative, période, devise et version exacte du plan comptable, et utiliser le compte + code d'opération comme clé de classification.
- Les écritures de contrepassation doivent être incluses avec leur signe comptable opposé afin de neutraliser l'écriture initiale dans les totaux, sans effacer la piste d'audit.
- Les transferts internes, virements entre comptes de trésorerie et reclassements ne doivent pas être classés comme ressources ou emplois stables. Ils resteront exclus tant qu'une règle explicite et testée de neutralisation n'existe pas.
- Les écarts de change ne doivent pas être assimilés automatiquement à des flux de trésorerie ou à des ressources/emplois stables ; ils nécessitent une catégorie dédiée et une règle PCSC validée.
- La CAF/autofinancement ne peut pas être calculée par simple somme des mouvements d'un compte isolé. Elle nécessitera une construction cohérente à partir du résultat et des retraitements non monétaires, avec mapping CPC approuvé.
- Les hooks Eloquent sont contournables par SQL/Query Builder direct ; une protection au niveau base de données et une couche de permissions/Policy restent nécessaires.
- Les identifiants créateur/approbateur ne disposent pas encore de FK vers la table d'identité.

## Étape suivante

Construire l'extracteur read-only des flux à partir des lignes d'écritures comptabilisées, en consommant exclusivement ce registre approuvé. L'extracteur devra produire les lignes ressources/emplois avec références aux écritures et lignes sources, conserver les contrepassations, empêcher le double comptage des deux côtés d'une même opération et exclure les mouvements internes et écarts de change non qualifiés. La CAF doit rester séparée jusqu'à l'implémentation de ses retraitements PCSC.
