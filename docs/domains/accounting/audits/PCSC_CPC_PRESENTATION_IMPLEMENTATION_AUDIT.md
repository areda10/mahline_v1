# Audit d'implémentation — présentation CPC PCSC

- Branche : `feature/Marketplace`
- Périmètre : calculateur de présentation CPC en lecture seule
- Statut : implémentation technique initiale ; mappings détaillés de comptes vers rubriques CPC non certifiés pour la production

## 1. Réalisation

`PcscCpcCalculator` reçoit des soldes déjà classés explicitement dans les rubriques suivantes :
- produits et charges d'exploitation (71 / 61) ;
- produits et charges financiers (73 / 63) ;
- produits et charges non courants (75 / 65) ;
- impôts sur les résultats (670).

Il délègue le calcul des soldes 8100, 8300, 8400, 8500, 8600 et 8800 à `PcscResultCalculator`. Le résultat affiché par section est donc réconcilié avec le calcul de classe 8 existant.

## 2. Contrôles réalisés dans le code

- Le modèle `normal` ou `simplified` est validé par le calculateur de classe 8.
- Les clés de rubriques inconnues sont rejetées.
- Les montants suivent la validation numérique et la limite de précision du calculateur de classe 8.
- Les calculs restent en lecture seule ; aucune écriture ni clôture n'est générée.
- Les sections de synthèse intermédiaires (résultat courant et avant impôts) ne réinventent pas les montants bruts produits/charges : leurs champs bruts sont explicitement null.
- Le modèle simplifié ne reçoit pas de section ESG.

## 3. Limites et risques résiduels

1. Le calculateur ne reçoit pas directement les lignes du grand livre et ne choisit aucun compte à partir de son préfixe.
2. Le classement des comptes dans les rubriques 71, 61, 73, 63, 75, 65 et 670 doit être fourni par un mapping PCSC explicite, versionné et validé.
3. Les sous-rubriques CPC détaillées, les libellés réglementaires et les états distincts prévus par la loi ne sont pas encore générés.
4. Les soldes doivent être préalablement agrégés selon les règles de sens comptable et de compensation PCSC ; ce calculateur ne déduit pas le sens d'un compte.
5. Les sources documentaires et mappings PCSC du dépôt restent soumis à validation comptable indépendante. Cette implémentation ne constitue donc pas une certification réglementaire.

## 4. Tests à exécuter localement

```bash
php artisan test --filter=PcscCpcCalculatorTest
php artisan test --filter=PcscResultCalculatorTest
php artisan test --filter=PcscCalculatorNumericSafetyTest
```

L'exécution locale n'a pas été effectuée par l'auteur de ce commit. La validation finale dépend du résultat PHPUnit sur l'environnement du projet.

## 5. Correctif CPC — marge sur marchandises 8110

Audit complémentaire du 22 décembre 2026 :

- Le calculateur de classe 8 acceptait déjà les deux entrées explicites `merchandise_sales_711` et `resale_purchases_611`, mais le mapper et le registre CPC ne les autorisaient pas.
- Le mapper et le registre acceptent désormais ces deux rubriques, avec contrôle strict des familles de comptes 711 et 611.
- Pour une ligne classée explicitement dans l'une de ces rubriques, le mapper alimente également le total de classe correspondant (`operating_products_71` ou `operating_expenses_61`). Il ne s'agit pas d'un second mapping ni d'un second mouvement : c'est une agrégation de présentation du même solde.
- Le calculateur CPC expose une section `merchandise_margin` avec produits, achats pour revente et résultat 8110.
- Les deux familles doivent être présentes dans la version de mapping. Si l'une des familles n'a aucun mouvement dans l'extrait de balance, son solde est initialisé à zéro, de même que les agrégats opérationnels 71/61 correspondants. Une version ne contenant qu'une seule famille est refusée.
- Le résultat 8110 est une sous-analyse des ventes de marchandises et achats pour revente ; il ne remplace jamais le résultat 8100. Le 8100 est calculé sur l'ensemble des agrégats opérationnels 71/61. Les deux montants ne coïncident que si les comptes 711/611 représentent à eux seuls tous les mouvements opérationnels concernés.
- Le test d'intégration vérifie que 8110 et 8100 se réconcilient sans double comptage.

### Contrôles ajoutés

- Rubrique 711 ne peut recevoir qu'un compte de famille 711 ; rubrique 611 qu'un compte de famille 611.
- Approbation du mapping refusée si la paire 711/611 est incomplète.
- Solde zéro explicite pour le côté sans mouvement, afin de ne pas faire échouer le calcul 8110.
- Les codes comptes restent uniques dans le mapping ; aucun compte n'est dupliqué pour alimenter deux rubriques.
- Les montants sont toujours calculés en centimes entiers et le rapport demeure en lecture seule.

### Limites persistantes

Cette extension ne constitue pas le CPC détaillé complet. Les autres sous-rubriques réglementaires, leurs libellés exacts, les ventilations par modèle normal/simplifié et la validation officielle du mapping restent à établir à partir de l'annexe PCSC authentifiée. Le mapping de comptes de classe 6/7 doit être complet, approuvé et lié à la version du plan comptable utilisée par la balance.
