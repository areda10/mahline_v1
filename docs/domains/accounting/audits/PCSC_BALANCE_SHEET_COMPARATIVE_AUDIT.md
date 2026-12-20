# Audit — Bilan PCSC comparatif N / N-1

## Périmètre livré

- Calcul comparatif entre deux Bilans agrégés déjà générés par `PcscBalanceSheetReportService`.
- Chaque exercice utilise son propre snapshot de balance générale, sa propre version de plan comptable et ses propres jeux de mappings Bilan/CPC approuvés.
- Comparaison limitée aux trois groupes techniques actuels : actifs, capitaux propres et passifs.
- Variations exprimées en MAD (ou devise explicitement demandée) : montant N moins montant N-1.
- Vérification de la coopérative, de la devise, des périodes valides et non chevauchantes et de l'équilibre des deux Bilans.
- Calcul en centimes entiers, sans flottants, avec validation de bornes numériques.
- Aucun mouvement comptable n'est créé.

## Contrôles et limites

- Les périodes sont générées séparément : il s'agit de deux lectures comptables indépendantes, pas d'un snapshot transactionnel commun entre les deux exercices.
- Les versions de plan comptable peuvent différer entre N et N-1 ; les mappings approuvés doivent être fournis séparément et restent attachés à leur version respective.
- Le niveau de présentation reste `provisional_aggregate_comparative`. Il ne constitue pas le Bilan PCSC réglementaire détaillé.
- Aucune variation en pourcentage n'est fournie dans cette première version afin d'éviter les divisions par zéro et les erreurs d'arrondi non spécifiées.
- Les rubriques réglementaires détaillées, les comparatifs ETIC, les retraitements de changement de méthode et les règles de reclassement inter-exercices restent à spécifier à partir du référentiel PCSC officiel validé.
- Les contrôles d'autorisation métier doivent être appliqués par la couche Policy/HTTP appelante ; ce service n'autorise pas lui-même un utilisateur.

## Tests à exécuter

```bash
php artisan test --filter=PcscBalanceSheetComparativeCalculatorTest
php artisan test --filter=PcscBalanceSheetReportServiceTest
php artisan test --filter=PcscBalanceSheetMappingRegistryTest
```
