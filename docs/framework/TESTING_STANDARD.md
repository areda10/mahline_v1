# TESTING STANDARD

## MAHLINE Framework

### Version

1.0

### Statut

OFFICIEL

---

# Objectif

Ce document définit les standards de tests du framework **MAHLINE**.

Son objectif est de garantir que chaque composant du framework soit vérifié de manière fiable, reproductible et cohérente avant sa mise en production.

Les tests font partie intégrante du développement et sont obligatoires pour tous les composants du projet.

---

# Principes

Les tests doivent être :

* automatisés ;
* reproductibles ;
* indépendants ;
* rapides ;
* lisibles ;
* déterministes.

Chaque test doit vérifier un comportement précis.

---

# Organisation des tests

La structure officielle est la suivante :

```text id="9h74av"
tests/
├── Feature/
├── Framework/
│   ├── Unit/
│   └── Integration/
└── Unit/
```

## Description

### Framework

Tests des composants techniques du framework.

Exemples :

* BaseModel
* BaseService
* BaseAction
* BaseDTO
* BaseRequest
* BaseResource
* BasePolicy
* BaseException
* BaseValueObject

---

### Unit

Tests unitaires des composants métier.

Ils vérifient une classe isolée sans dépendances externes.

---

### Feature

Tests fonctionnels simulant des scénarios utilisateurs.

Ils valident le comportement global de l'application.

---

### Integration

Tests vérifiant la collaboration entre plusieurs composants.

Exemples :

* Service ↔ Repository
* Action ↔ Service
* API ↔ Base de données

---

# Nommage des tests

Chaque classe de test se termine par `Test`.

Exemples :

```text id="qtw6lm"
BaseModelTest
ProductServiceTest
CreateOrderActionTest
CountryRepositoryTest
```

Le fichier porte exactement le même nom que la classe.

---

# Structure d'un test

Chaque test suit le modèle **Arrange / Act / Assert**.

```text id="yb6utk"
Arrange
Act
Assert
```

## Arrange

Préparer les données.

## Act

Exécuter l'action.

## Assert

Vérifier le résultat.

---

# Règles

Chaque test doit :

* tester un seul comportement ;
* être indépendant des autres tests ;
* être facilement compréhensible ;
* ne contenir aucune logique métier.

---

# Données de test

Les données doivent être générées avec :

* Factories ;
* Seeders dédiés aux tests ;
* objets de test isolés.

Les données codées en dur doivent être limitées aux cas simples.

---

# Base de données

Les tests utilisant la base de données doivent garantir un état propre avant chaque exécution.

Les outils Laravel adaptés (par exemple, les mécanismes de rafraîchissement de la base) doivent être utilisés lorsque nécessaire.

---

# Couverture des tests

Chaque composant important doit disposer de tests.

## Foundation

* BaseModel
* BaseService
* BaseAction
* BaseDTO
* BaseRequest
* BaseResource
* BasePolicy
* BaseException
* BaseValueObject

## Domains

Chaque domaine possède ses propres tests unitaires, fonctionnels et d'intégration.

---

# Cas à tester

Les tests doivent couvrir notamment :

* les cas nominaux ;
* les cas limites ;
* les erreurs attendues ;
* les exceptions ;
* les autorisations ;
* les validations.

---

# Qualité des assertions

Les assertions doivent être :

* précises ;
* explicites ;
* minimales.

Une assertion doit vérifier un comportement observable.

---

# Performance

Les tests doivent rester rapides.

Les dépendances externes doivent être simulées (mockées ou remplacées par des doubles de test) lorsque cela est pertinent afin de limiter les temps d'exécution.

---

# Exécution

Exécuter l'ensemble des tests :

```bash id="2z24v2"
php artisan test
```

Exécuter un fichier :

```bash id="3l2pkm"
php artisan test tests/Framework/Unit/BaseServiceTest.php
```

Exécuter un répertoire :

```bash id="miv6oa"
php artisan test tests/Framework
```

---

# Critères de validation

Un composant est considéré comme terminé uniquement si :

* le développement est terminé ;
* les tests sont validés ;
* la documentation est rédigée ;
* les conventions sont respectées.

---

# Bonnes pratiques

* Écrire les tests en parallèle du développement.
* Utiliser des noms de méthodes de test explicites.
* Éviter les dépendances entre tests.
* Ne jamais ignorer un test en échec.
* Corriger les régressions avant d'ajouter de nouvelles fonctionnalités.

---

# Intégration continue

Avant chaque livraison :

* tous les tests doivent réussir ;
* aucune régression ne doit être introduite ;
* les nouveaux composants doivent être accompagnés de leurs tests.

---

# Conclusion

Les tests sont une exigence fondamentale du framework MAHLINE.

Ils garantissent la stabilité de la Foundation, sécurisent les évolutions et facilitent la maintenance du projet sur le long terme.

---

# Historique

## Version 1.0

* Définition des standards officiels de tests.
* Organisation des tests Framework, Unit, Feature et Integration.
* Adoption du modèle Arrange / Act / Assert.
* Formalisation des critères de validation des composants.
* Publication de la première version officielle.


# Addendum — organisation observée et stratégie de validation — 7 décembre 2026

L'arbre Git courant contient des tests `Feature/Domains`, `Unit/Domains`, `Unit/Core`, `Framework` et `Support`. Le dépôt ne suit donc pas uniquement l'arborescence simplifiée présentée dans la version 1.0 ci-dessus. Les tests Feature couvrent des parcours HTTP/métier, les tests Unit isolent des composants, et les tests Framework vérifient les fondations et mécanismes transversaux. Les tests d'intégration peuvent être rangés selon le sujet technique plutôt que dans un dossier `Integration/` unique.

Le code comprend des tests de concurrence Inventory nécessitant des capacités de processus (`pcntl`) et une base compatible. Sur Windows/Laragon, un test peut être conditionnellement ignoré si `pcntl` n'est pas disponible ; un tel skip doit être reporté séparément d'un test exécuté et réussi. Les tests MySQL doivent utiliser une base de test dédiée, jamais la base métier `mahline`. Toute validation de migration vierge/rollback doit se faire sur une base jetable isolée.

État communiqué par l'utilisateur le 7 décembre 2026 : la suite `php artisan test` est verte. Ce document ne certifie pas que cette exécution a été reproduite par l'audit GitHub. `vendor/bin/pint --test`, migration MySQL vierge, rollback, QA navigateur et contrôles de production restent indépendants et ne sont pas couverts par la seule réussite PHPUnit.

La commande de référence reste `php artisan test`. Pour diagnostiquer, lancer d'abord le fichier ou le répertoire concerné, puis la suite complète après correction. Ne jamais modifier la configuration pour faire pointer les tests vers la base de production/développement.


## Addendum — exécution et environnement des tests — 7 décembre 2026

`phpunit.xml` déclare trois suites : Unit (`tests/Unit`), Feature (`tests/Feature`) et Framework (`tests/Framework`). Il configure par défaut MySQL, `DB_DATABASE=mahline_test`, cache array, mail array, queue sync et session file. Les variables DB ne portent pas `force=true` : un environnement de processus préexistant peut donc remplacer les valeurs XML. En cas de doute, vérifier la configuration effective dans le processus de test et s'assurer que la base est dédiée et jetable avant toute migration destructive.

La suite complète `php artisan test` est rapportée verte par l'utilisateur le 7 décembre 2026 avant les derniers correctifs Identity/Products/Media. Les tests correspondants doivent être relancés après pull. Pint, migration vierge/rollback MySQL et QA navigateur restent des validations séparées.


## Scheduler — validation requise — 7 décembre 2026

`routes/console.php` planifie les tokens, devices, purge Media, vérification Audit, expirations/réconciliation Inventory et escalades Orders. L'exécution réelle dépend du cron/scheduler VPS ; les tests PHPUnit ne prouvent pas la planification système. Les commandes détaillées sont listées dans `CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md`.


## Addendum — isolation stricte de la base PHPUnit — 10 décembre 2026

L'audit transversal du 10 décembre a confirmé que les variables `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_URL` étaient déclarées dans `phpunit.xml` sans `force="true"`. Une variable déjà présente dans l'environnement du processus pouvait donc remplacer la cible MySQL de test. Cela rendait la configuration locale non déterministe et exposait à un risque de lancer les tests sur une base de développement si `DB_DATABASE` ou `DB_URL` était hérité.

Correction appliquée sur `feature/Marketplace` : les six variables de connexion ci-dessus imposent maintenant leurs valeurs de test, notamment `DB_DATABASE=mahline_test` et `DB_URL=""`. `DB_PASSWORD` reste volontairement surchargeable par l'environnement afin que GitHub Actions puisse utiliser le mot de passe du service MySQL. Cette modification protège la sélection de la base, mais ne remplace pas la vérification de la configuration effective avant toute migration destructive.

La correction est enregistrée ; les suites GitHub Actions déclenchées par le commit doivent encore confirmer la validation complète.