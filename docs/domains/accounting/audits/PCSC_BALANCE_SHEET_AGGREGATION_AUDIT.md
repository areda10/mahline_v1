# Audit — agrégation et registre de mappings du Bilan PCSC

## Portée livrée

- Mapper les soldes de clôture des comptes de classes 1 à 5 vers trois groupes techniques explicites : actif, capitaux propres et passif.
- Calculateur pur intégrant le résultat net de la période fourni par le CPC.
- Registre persistant de mappings Bilan : brouillon, remplacement des mappings en brouillon, validation et approbation.
- Chaque mapping est lié à une version publiée et validée du plan comptable.
- L'approbation exige que tous les comptes postables validés de classes 1 à 5 de cette version du plan soient couverts.
- L'approbation exige un approbateur ULID et une preuve non vide ; le set approuvé et ses lignes sont immuables via les événements Eloquent.
- Le service de rapport ne propose plus de génération par liste de mappings libre : il exige un set Bilan approuvé et un set CPC approuvé, tous deux rattachés à la même version du plan comptable.
- Le CPC et le Bilan utilisent le même snapshot de balance générale ; la coopérative, les dates, la devise et l'unicité de version du plan sont contrôlées.
- La balance de clôture doit être équilibrée ; le CPC vérifie également l'équilibre des mouvements.
- Contrôle de l'équation : total actif = capitaux propres + passif.
- Montants traités en centimes entiers ; chaînes décimales bornées à 13 chiffres entiers et deux décimales ; additions protégées contre les dépassements.
- Aucun posting et aucune écriture comptable créée.

## Garde-fous

- Doublons de comptes et de mappings rejetés.
- Les mappings ne peuvent référencer que des comptes postables validés présents dans le plan choisi.
- Les soldes débiteurs/créditeurs de clôture doivent être non négatifs et mutuellement exclusifs.
- Le sens du solde naturel provient du plan comptable ; un solde anormal réduit le groupe explicitement affecté.
- Les comptes des classes 6 et 7 ne sont pas classés au Bilan ; ils alimentent le CPC qui fournit le résultat net.
- Les sets approuvés ne peuvent pas être résolus pour une autre version du plan.

## Limites connues — non certifié

Cette livraison reste une première agrégation technique, pas le Bilan PCSC détaillé. Les trois groupes ne remplacent pas les rubriques, postes, sous-totaux, comparatifs et ventilations de l'annexe PCSC. Le workflow de mapping est persistant et approuvé, mais ses trois groupes sont encore des catégories techniques provisoires ; aucun mapping de compte vers les rubriques réglementaires détaillées n'est fourni. L'approbation technique n'est pas une certification réglementaire. Les rubriques officielles doivent être transcrites depuis une source PCSC faisant autorité et validées par un professionnel comptable.

Les événements Eloquent bloquent les modifications usuelles après approbation, mais les mises à jour SQL directes / Query Builder peuvent contourner ces hooks. Une protection par triggers ou permissions SQL reste à étudier. Les identifiants créateur/approbateur sont validés comme ULID, mais ne sont pas encore reliés par FK à la table d'identité ni à une Policy d'autorisation.

Restent également à traiter : résultats antérieurs, comptes de régularisation, amortissements/provisions, comparatifs N-1, détail des postes et règles de ventilation réglementaires.

## Tests

```bash
php artisan migrate
php artisan test --filter=PcscBalanceSheetMappingRegistryTest
php artisan test --filter=PcscBalanceSheetReportServiceTest
php artisan test --filter=PcscBalanceSheetCalculatorTest
php artisan test --filter=PcscCpcReportServiceTest
php artisan test --filter=PcscCpcMappingRegistryTest
```
