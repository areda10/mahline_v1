# Audit — première agrégation du Bilan PCSC

## Portée livrée

- Mapper pur de soldes de clôture des comptes de classes 1 à 5 vers trois groupes techniques explicites : actif, capitaux propres et passif.
- Calculateur pur qui intègre le résultat de la période fourni explicitement aux capitaux propres.
- Contrôle de l'équation : total actif = capitaux propres + passif.
- Montants traités en centimes entiers ; chaînes décimales bornées à 13 chiffres entiers et deux décimales.
- Aucun posting, aucune écriture comptable créée et aucun mapping déduit automatiquement du préfixe.

## Garde-fous

- Chaque compte de classe 1 à 5 présent dans la balance doit avoir exactement un mapping.
- Doublons de comptes et de mappings rejetés.
- Les soldes débiteurs/créditeurs de clôture doivent être non négatifs et mutuellement exclusifs.
- Le sens du solde naturel provient du plan comptable ; un solde anormal réduit le groupe explicitement affecté.
- Les comptes des classes 6 et 7 sont refusés par ce mapper et ne sont pas utilisés comme postes d'actif/passif.
- Le résultat de période est une entrée explicite. Il doit être calculé par un CPC cohérent avec la même période, devise, coopérative et version de plan comptable avant intégration.

## Limites connues — non certifié

Cette livraison est une première agrégation technique, pas le Bilan PCSC détaillé. Les trois groupes ne remplacent pas les rubriques, postes, sous-totaux, comparatifs et ventilations de l'annexe PCSC. Aucun code de compte n'est associé à une rubrique réglementaire dans ce commit ; aucun mapping réglementaire n'est fourni ni approuvé. La génération complète devra attendre la collation de l'annexe PCSC et la validation comptable des mappings versionnés.

L'intégration au service de rapport de clôture devra récupérer les soldes de clôture de la balance générale, contrôler le même périmètre et consommer le résultat net du CPC généré avec son mapping approuvé. Il faudra également décider du traitement des soldes d'ouverture, des résultats antérieurs, des comptes de régularisation, des amortissements/provisions et des opérations dérogeant au principe d'exclusivisme.

## Tests

```bash
php artisan test --filter=PcscBalanceSheetCalculatorTest
```
