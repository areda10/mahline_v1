# Audit — séparation des balances par version de plan comptable

- Branche : `feature/Marketplace`
- Domaine : Accounting / Grand Livre et Balance générale
- Périmètre : correction d'intégrité des balances avant le CPC détaillé
- Statut : correction implémentée ; tests locaux à exécuter

## 1. Constat

La balance générale agrégeait les écritures par seul `account_code`. Or une coopérative peut changer de version de plan comptable au cours de la période. Deux versions peuvent réutiliser un même code avec un libellé, un sens normal ou une définition différents.

Dans ce cas, l'agrégation par code fusionnait des comptes de référentiels distincts et les expressions `MAX(label)` / `MAX(normal_balance)` pouvaient retourner une définition arbitraire. Cela rendait le détail de balance impropre à une alimentation fiable des états PCSC.

## 2. Correction

`AccountingReportService::trialBalance()` :
- sélectionne désormais `chart_version_id` ;
- groupe les mouvements par couple `chart_version_id + account_code` ;
- restitue `chart_version_id` sur chaque ligne de balance ;
- conserve les totaux globaux de débit/crédit, qui restent agrégés au niveau du rapport.

Aucun compte n'est fusionné entre deux versions du plan. Les filtres de période, de coopérative et de devise restent appliqués à la requête existante.

## 3. Test de non-régression ajouté

`AccountingReportServiceTest::test_trial_balance_keeps_accounts_separated_when_chart_version_changes()` :
- crée et publie deux versions du plan ;
- utilise les mêmes codes de comptes dans les deux versions, avec des libellés distincts ;
- comptabilise des écritures avant et après le changement de version ;
- vérifie que la balance restitue quatre lignes distinctes, les deux identifiants de version, les libellés propres à chaque version et des totaux équilibrés.

## 4. Conséquence pour le CPC détaillé

Toute future correspondance compte → rubrique CPC devra être liée à la version exacte du plan comptable. Une correspondance fondée uniquement sur le code du compte ou sur un préfixe est insuffisante.

Les mappings PCSC actuellement présents dans les fichiers documentaires ne doivent pas être chargés automatiquement comme mappings réglementaires validés : leur statut et leurs réserves de validation comptable restent applicables. Le CPC détaillé depuis le Grand Livre n'est donc pas déclaré prêt pour la production à ce stade.

## 5. Vérification locale

À exécuter dans l'environnement MAHLINE :

```bash
php artisan test --filter=AccountingReportServiceTest
php artisan test --filter=PcscCpcCalculatorTest
php artisan test --filter=PcscResultCalculatorTest
```

L'auteur n'a pas exécuté PHPUnit dans l'environnement local Windows/Laragon du projet. La validation du correctif dépend du résultat de ces commandes.
