# Audit — agrégation et génération initiale du Bilan PCSC

## Portée livrée

- Mapper des soldes de clôture des comptes de classes 1 à 5 vers trois groupes techniques explicites : actif, capitaux propres et passif.
- Calculateur pur intégrant le résultat net de la période fourni par le CPC.
- Service de rapport qui lit la balance générale une seule fois, contrôle le périmètre et l'équilibre de clôture, puis transmet exactement le même snapshot au service CPC.
- Le résultat net utilisé dans les capitaux propres provient du CPC calculé avec un mapping CPC persistant approuvé et lié à la même version du plan comptable.
- Contrôle de l'équation : total actif = capitaux propres + passif.
- Montants traités en centimes entiers ; chaînes décimales bornées à 13 chiffres entiers et deux décimales ; additions protégées contre les dépassements.
- Aucun posting et aucune écriture comptable créée.

## Garde-fous

- Chaque compte de classe 1 à 5 présent dans la balance doit avoir un mapping explicite fourni à l'appel.
- Doublons de comptes et de mappings rejetés.
- Les soldes débiteurs/créditeurs de clôture doivent être non négatifs et mutuellement exclusifs.
- Le sens du solde naturel provient du plan comptable ; un solde anormal réduit le groupe explicitement affecté.
- Les comptes des classes 6 et 7 ne sont pas classés comme postes du Bilan ; ils alimentent le CPC qui fournit le résultat net.
- Le périmètre coopérative, dates, devise et version du plan sont contrôlés.
- La balance de clôture doit être équilibrée ; le CPC exige également une balance de mouvements équilibrée.
- Les rapports CPC et Bilan utilisent le même snapshot de balance, évitant un écart entre deux lectures concurrentes.

## Limites connues — non certifié

Cette livraison est une première agrégation technique, pas le Bilan PCSC détaillé. Les trois groupes ne remplacent pas les rubriques, postes, sous-totaux, comparatifs et ventilations de l'annexe PCSC. Aucun code de compte n'est associé à une rubrique réglementaire dans ce commit ; aucun mapping Bilan persistant ou workflow d'approbation n'est fourni. Le paramètre balanceMappingVersion est un identifiant déclaré par l'appelant, pas une preuve d'approbation. La liste de mappings est explicite, mais doit être contrôlée et versionnée avant exposition en production.

La génération complète devra attendre la collation de l'annexe PCSC et la validation comptable des mappings détaillés. Il faudra aussi traiter les résultats antérieurs, les comptes de régularisation, les amortissements/provisions, les comparatifs N-1 et les ventilations coopératives prévues par les textes.

## Tests

```bash
php artisan test --filter=PcscBalanceSheetCalculatorTest
php artisan test --filter=PcscBalanceSheetReportServiceTest
php artisan test --filter=PcscCpcReportServiceTest
php artisan test --filter=PcscCpcMappingRegistryTest
```
