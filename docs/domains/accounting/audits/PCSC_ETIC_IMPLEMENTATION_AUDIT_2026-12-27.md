# Audit ETIC — génération des annexes et disclosures

Date : 27 décembre 2026  
Branche : `feature/Marketplace`

## Périmètre codé

- Catalogue des 24 formulaires ETIC du modèle normal et des 11 formulaires du modèle simplifié.
- Registre de disclosures manuelles pour les formulaires non produits par les sous-grands-livres.
- Cycle draft / approbation maker-checker, références de sources, empreinte SHA-256, révisions successives et immutabilité des disclosures approuvées au niveau Eloquent.
- Génération en lecture seule des annexes B2 / S1, B2 bis / S1 bis et B3 / S2 à partir des registres approuvés d'immobilisations.
- Paramètres de cession HT, frais et TVA saisissables à la création puis modifiables sur un brouillon par un utilisateur autorisé de la coopérative ; les lignes approuvées restent immuables.
- Calcul indicatif de la VNC et de la plus/moins-value : prix HT − frais de cession − VNC ; la TVA est isolée et n'entre pas dans le calcul du résultat de cession.
- Contrôle du journal de vente lié : statut posté, date de cession, devise MAD, équilibre débit/crédit, concordance des lignes avec les totaux d'en-tête et rapprochement du débit global avec prix HT + TVA.
- Contrôle des dates, des références d'actifs, des montants, de la concordance des snapshots de sortie avec les événements approuvés et de la chronologie acquisition/amortissement/dépréciation/sortie.
- Les formulaires approuvés sont chargés uniquement pour la coopérative, le modèle et la période exacte demandés ; la révision la plus récente est retenue.
- Aucun mouvement comptable n'est généré et aucune écriture n'est postée.

## Règles de prudence intégrées

Les tableaux B2/S1 et B2 bis/S1 bis sont calculés à partir des acquisitions et événements présents dans les registres approuvés. Le code marque ces tableaux « incomplete » car le domaine ne dispose pas encore d'un import certifié des soldes d'ouverture, d'une gestion exhaustive des productions d'immobilisations par la coopérative, des transferts, réévaluations et autres mouvements statutaires. Le calcul arithmétique d'un tableau ne prouve donc pas son exhaustivité réglementaire.

Le tableau B3/S2 expose désormais le prix de cession HT, les frais, la TVA et l'identifiant de l'écriture de vente. La coopérative peut modifier ces paramètres tant que la sortie est au statut brouillon ; l'approbation rend le dossier immuable. Lorsque les trois montants et l'écriture postée sont présents, le service calcule la VNC et une plus/moins-value provisoire (prix HT − frais − VNC), en isolant la TVA. Le statut reste `pending_reconciliation`, même lorsque les totaux du journal de vente sont rapprochés. Le contrôle actuel vérifie l'équilibre et les totaux globaux de l'écriture de vente et, si les frais sont non nuls, de l'écriture séparée de charge/paiement. Il ne certifie pas encore l'affectation des lignes aux comptes de produits, TVA, charges et trésorerie/créances. En l'absence du prix, des frais, de la TVA ou de l'écriture postée, B3 reste `incomplete`.

Les autres formulaires peuvent recevoir une disclosure manuelle structurée et approuvée, accompagnée de références documentaires et d'un hash SHA-256. La validation générique garantit la forme JSON, la taille, les références et la séparation des tâches ; elle ne remplace pas la validation métier spécifique de chaque annexe, le contrôle de la pièce source ni la revue comptable. Une disclosure approuvée n'est pas présentée comme une certification réglementaire.

## Points restant avant production comptable

1. Ajouter les champs métier et validateurs propres à chaque formulaire A1–C5 / S1–S10 (pas uniquement un payload JSON générique).
2. Ajouter les écrans, contrôleurs, policies et routes d'accès coopératif avec permissions de consultation, saisie, approbation et export.
3. Le rattachement des pièces ETIC au registre de justificatifs privés est maintenant intégré : le contrôleur de pièces accepte `etic_disclosure`, l'annexe ne peut recevoir des pièces que tant qu'elle est en brouillon, et l'approbation vérifie le SHA-256 du fichier réellement stocké. Les triggers MySQL protègent les disclosures approuvées contre UPDATE/DELETE direct. Il reste à livrer l'interface de saisie des disclosures et à tester le parcours HTTP complet.
4. Étendre le registre d'immobilisations aux soldes d'ouverture certifiés, catégories PCSC, productions internes, transferts et tous les mouvements requis.
5. Terminer le rapprochement B3/S2 : le service contrôle désormais statut posté, date, MAD, cohérence lignes/en-tête, équilibre et débit global = prix HT + TVA pour la vente ; les frais non nuls exigent une seconde écriture postée et rapprochée au montant déclaré. Il distingue `reconciliation_failed` de `pending_reconciliation`. Restent les mappings PCSC approuvés par coopérative, la vérification de chaque ligne (produit, TVA, créance/encaissement, charge et règlement), puis la concordance de la plus/moins-value avec le CPC. La migration `2026_12_27_000004` relie l'écriture de frais à la sortie ; les trois écritures (sortie, vente, frais) doivent être distinctes et leur statut/date/coopérative sont revalidés à l'approbation. Les tests doivent couvrir ces cas et l'isolation coopérative.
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
