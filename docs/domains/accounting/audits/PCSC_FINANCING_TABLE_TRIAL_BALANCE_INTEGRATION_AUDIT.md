# Audit — intégration du tableau de financement aux balances générales

## Livrables

- `PcscFinancingBalanceMapper` : agrège les soldes de clôture des comptes de classes 1 à 5 vers les six masses fonctionnelles, en utilisant les mappings explicites approuvés.
- `PcscFinancingTableReportService` : lit les balances de clôture N-1 et N, vérifie leur périmètre et leur équilibre, résout pour chacune le mapping approuvé lié à la version du plan comptable, puis appelle le calculateur du tableau de financement.
- `PcscFinancingMappingRegistry::resolveApproved` expose également le modèle comptable du plan afin d'interdire une comparaison entre modèles normal et simplifié.
- Tests d'intégration du mapper et du service de rapport.

## Contrôles ajoutés

1. Chaque balance doit correspondre exactement à la coopérative, période et devise demandées.
2. Chaque balance de clôture doit être équilibrée et provenir d'une seule version du plan comptable.
3. Le mapping résolu doit être approuvé et lié à cette version précise du plan.
4. Les deux exercices doivent utiliser le même modèle comptable.
5. Les comptes de classes 1 à 5 présents dans la balance doivent tous disposer d'un mapping explicite.
6. Les soldes débit/crédit négatifs, simultanés ou opposés au sens de solde validé sont refusés. Aucun reclassement silencieux n'est effectué.
7. Les comptes du plan sans mouvement et absents de la balance ne sont pas ajoutés artificiellement : le registre approuvé assure déjà leur couverture dans le plan, et leur absence de la balance est traitée comme une absence de position.
8. Les calculs monétaires restent en centimes entiers dans le calculateur existant.

## Limites comptables explicites

- Les masses sont construites à partir des soldes de clôture, mais les comptes à solde atypique sont refusés. Un futur workflow de reclassement approuvé sera nécessaire pour les comptes correcteurs, découverts bancaires, soldes inversés et situations particulières.
- Les mappings des classes 4 et 5 restent une décision comptable explicite entre actif/passif, et non une classification automatique.
- Les flux stables sont extraits en montants bruts par code et sens effectif ; les contrepassations restent identifiables en sens opposé. Les mouvements non-flux doivent faire l'objet de règles explicites de neutralisation. La CAF/AF PCSC n'est pas encore implémentée ; le tableau ne doit pas être présenté comme réglementaire.
- Les deux périodes font l'objet de deux lectures indépendantes de la balance générale ; aucune photographie transactionnelle atomique inter-exercices n'est garantie.
- Le tableau reste une présentation fonctionnelle provisoire, pas une certification réglementaire PCSC/CGNC. La validation du référentiel, des reclassements et des flux doit être effectuée par une personne compétente.
- Les protections d'immuabilité du registre sont Eloquent ; SQL direct/Query Builder peut les contourner. Une protection DB et les Policies/permissions restent à ajouter.

## Tests à exécuter

```bash
php artisan test --filter=PcscFinancingMappingRegistryTest
php artisan test --filter=PcscFinancingTableReportServiceTest
php artisan test --filter=PcscFinancingTableCalculatorTest
php artisan test --filter=PcscFinancingStableFlowMappingRegistryTest
php artisan test --filter=PcscFinancingStableFlowExtractorTest
```

## Suite recommandée

Tester les mappings réels PCSC, définir la neutralisation documentée des transferts internes et écarts de conversion, puis construire la CAF à partir du CPC approuvé et des retraitements non monétaires.
