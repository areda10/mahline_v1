# Audit ETIC — génération des annexes et disclosures

Date : 27 décembre 2026  
Branche : `feature/Marketplace`

## Périmètre codé

- Catalogue des 24 formulaires ETIC du modèle normal et des 11 formulaires du modèle simplifié.
- Registre de disclosures manuelles pour les formulaires non produits par les sous-grands-livres.
- Cycle draft / approbation maker-checker, références de sources, empreinte SHA-256, révisions successives et immutabilité des disclosures approuvées au niveau Eloquent.
- Génération en lecture seule des annexes B2 / S1, B2 bis / S1 bis et B3 / S2 à partir des registres approuvés d'immobilisations.
- Contrôle des dates, des références d'actifs, des montants, de la concordance des snapshots de sortie avec les événements approuvés et de la chronologie acquisition/amortissement/dépréciation/sortie.
- Les formulaires approuvés sont chargés uniquement pour la coopérative, le modèle et la période exacte demandés ; la révision la plus récente est retenue.
- Aucun mouvement comptable n'est généré et aucune écriture n'est postée.

## Règles de prudence intégrées

Les tableaux B2/S1 et B2 bis/S1 bis sont calculés à partir des acquisitions et événements présents dans les registres approuvés. Le code marque ces tableaux « incomplete » car le domaine ne dispose pas encore d'un import certifié des soldes d'ouverture, d'une gestion exhaustive des productions d'immobilisations par la coopérative, des transferts, réévaluations et autres mouvements statutaires. Le calcul arithmétique d'un tableau ne prouve donc pas son exhaustivité réglementaire.

Le tableau B3/S2 ne calcule pas les plus-values ou moins-values : le registre de sortie ne stocke pas encore le prix de cession, les frais et la TVA. Ces champs sont explicitement retournés à null et le formulaire reste incomplet.

Les autres formulaires peuvent recevoir une disclosure manuelle structurée et approuvée, accompagnée de références documentaires et d'un hash SHA-256. La validation générique garantit la forme JSON, la taille, les références et la séparation des tâches ; elle ne remplace pas la validation métier spécifique de chaque annexe, le contrôle de la pièce source ni la revue comptable. Une disclosure approuvée n'est pas présentée comme une certification réglementaire.

## Points restant avant production comptable

1. Ajouter les champs métier et validateurs propres à chaque formulaire A1–C5 / S1–S10 (pas uniquement un payload JSON générique).
2. Ajouter les écrans, contrôleurs, policies et routes d'accès coopératif avec permissions de consultation, saisie, approbation et export.
3. Ajouter le stockage privé des pièces ETIC, leur vérification d'intégrité à la lecture et les protections SQL append-only pour les lignes approuvées.
4. Étendre le registre d'immobilisations aux soldes d'ouverture certifiés, catégories PCSC, productions internes, transferts et tous les mouvements requis.
5. Enregistrer les produits de cession, frais, TVA et rapprochements pour achever B3/S2.
6. Construire les extracteurs comptables validés pour B1, B4–B14 et C1–C5, avec rapprochement au grand livre, CPC, bilan, ESG et états de financement.
7. Obtenir une collation visuelle et une validation professionnelle/institutionnelle du modèle PCSC complet avant d'affirmer la conformité réglementaire.

## Tests à exécuter localement

```bash
php artisan test tests/Unit/Domains/Accounting/PcscEticTemplateRegistryTest.php
php artisan test tests/Unit/Domains/Accounting/PcscEticReportServiceTest.php
php artisan test tests/Feature/Domains/Accounting --filter=Etic
php vendor/bin/pint --test
```

Les tests feature ETIC ne seront exécutables qu'après ajout des tests d'intégration DB du nouveau registre. Aucun résultat PHPUnit local n'est revendiqué par cet audit.

## Verdict

**Socle ETIC implémenté, domaine ETIC non prêt pour production ni dépôt réglementaire.** Le registre de formulaires, les disclosures génériques maker-checker et les premiers tableaux d'immobilisations sont codés. Les formulaires manuels ne disposent pas encore de schémas métier spécifiques et les tableaux calculés affichent leurs limites au lieu de masquer les données manquantes.
