# Audit — registre des mappings du tableau de financement PCSC

## Périmètre livré

Cette étape ajoute un registre persistant de mappings fonctionnels, lié à une version publiée et validée du plan comptable :

- migration des tables `accounting_pcsc_financing_mapping_sets` et `accounting_pcsc_financing_mappings` ;
- modèles Eloquent pour les versions et les lignes ;
- relation depuis `AccountingChartVersion` ;
- service `PcscFinancingMappingRegistry` pour créer un brouillon, remplacer ses lignes, approuver et résoudre une version approuvée ;
- contrat de résolution exposant aussi `accounting_model`, lu depuis la version du plan comptable liée au mapping ;
- intégration du registre au mapper et au service de rapport du tableau de financement, avec rejet d'une comparaison entre modèles normal et simplifié ;
- tests de création, approbation, exhaustivité, cohérence classe/masse/sens, doublons, rattachement au plan et immutabilité Eloquent.

## Masses et règles explicites

Chaque compte postable validé des classes 1 à 5 doit être affecté exactement une fois à une masse :

| Masse | Classes admises | Sens de solde affecté |
|---|---|---|
| Financement permanent | 1 | crédit |
| Actif immobilisé | 2 | débit |
| Actif circulant hors trésorerie | 3 ou 4 | débit |
| Passif circulant hors trésorerie | 4 | crédit |
| Trésorerie-actif | 5 | débit |
| Trésorerie-passif | 5 | crédit |

Le registre n'infère jamais la masse depuis un préfixe seul : la ligne de mapping porte explicitement la masse et le sens. Les contraintes de classe servent à rejeter les affectations structurellement incohérentes. Les comptes de classe 4 et 5 exigent une décision explicite entre actif et passif selon leur nature et leur solde attendu.

## Contrôles

- Le plan comptable doit être publié et validé.
- Chaque compte doit appartenir exactement à la version de plan sélectionnée, être postable et validé.
- Les codes sont uniques par version de mapping.
- Les masses et sens autorisés sont contrôlés.
- L'approbation exige un approbateur ULID et une preuve non vide.
- L'approbation revalide les lignes et exige la couverture complète des comptes postables validés des classes 1 à 5.
- Une version approuvée ne peut plus être modifiée ou supprimée via les événements Eloquent.
- La résolution exige le statut approuvé et la même version du plan comptable.

## Limites et risques résiduels

- Le registre est désormais consommé par `PcscFinancingBalanceMapper` et `PcscFinancingTableReportService` : les masses sont agrégées depuis deux balances de clôture indépendantes, chacune avec son mapping approuvé lié à la version exacte du plan comptable.
- Il ne constitue pas à lui seul un tableau de financement PCSC réglementaire complet.
- Le sens déclaré est une classification validée par le préparateur/approbateur ; il ne remplace pas une analyse des soldes réels. Les soldes débiteurs/créditeurs atypiques, comptes correcteurs et reclassements doivent être traités explicitement dans le futur mapper de balance.
- Les flux stables (CAF, cessions, acquisitions, apports, remboursements, etc.) sont encore fournis explicitement au service de rapport ; leur extraction depuis les journaux et leur propre registre de mapping restent à construire.
- Les protections d'immuabilité sont des garde-fous Eloquent. Une requête SQL/Query Builder directe peut les contourner ; une défense au niveau base de données et une couche Policy/permissions restent à mettre en place.
- Les identifiants créateur/approbateur sont validés comme ULID mais ne sont pas encore reliés par FK à la table d'identité.

## Contrat de résolution et contrôle du modèle

`resolveApproved()` retourne `mapping_version`, `chart_version_id`, `accounting_model` et `account_mappings`. Le modèle comptable provient de la relation `chartVersion` effectivement chargée et liée au mapping approuvé ; il n'est pas fourni par l'appelant. Le service comparatif vérifie que les deux versions approuvées déclarent le même modèle avant de calculer les variations. Le test de résolution doit donc vérifier explicitement cette propriété.

## Prochaine étape recommandée

Construire un registre distinct et traçable des flux stables (CAF, cessions, acquisitions, apports, remboursements, etc.), puis leur extraction depuis les journaux avec neutralisation documentée des transferts internes et écarts de change.
