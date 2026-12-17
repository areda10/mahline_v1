# Audit — Fondation du catalogue PCSC versionné

**Branche :** `feature/Marketplace`  
**État :** socle technique ajouté — catalogue réglementaire non publié  
**Date :** 17 décembre 2026

## 1. Changements livrés

- `accounting_chart_versions` conserve le modèle (normal/simplifié), le statut, les dates d'effet, la source documentaire, son SHA-256 et les éléments de validation.
- `accounting_chart_accounts` conserve les codes comme chaînes, les libellés FR/AR, le parent explicite, le niveau, le type de compte, la nature du solde, le caractère mouvementable, les exigences auxiliaires et la page source.
- `AccountingChartVersion` expose les comptes et ne considère une version publiée que si elle possède un statut publié, une date et un auteur de validation ainsi qu'une empreinte source.
- `AccountingChartAccount` distingue l'éligibilité au mouvement de la simple existence dans le catalogue.
- `ChartAccountPostingGuard` refuse les comptes absents, non mouvementables, non validés ou rattachés à une version non publiée.
- `cooperative_settings` peut désormais référencer son modèle et sa version de catalogue. Ces champs sont nullable tant qu'une version publiable n'existe pas.

## 2. Décision de sécurité documentaire

Aucun CSV candidat n'est importé dans les tables comme catalogue officiel. Les fichiers contiennent des statuts hétérogènes, notamment des transcriptions issues de copies secondaires et des contrôles encore en attente. Les publier exposerait les écritures à des codes ou libellés non certifiés.

Les champs de validation et la source sont donc obligatoires au niveau du processus de publication, et les libellés vides sont préservables pour ne pas réécrire les anomalies de la source.

## 3. Tests ajoutés

`tests/Feature/Domains/Accounting/ChartAccountPostingGuardTest.php` couvre :
1. acceptation d'un compte validé et mouvementable dans une version publiée ;
2. rejet d'un compte transcrit mais non validé ;
3. rejet d'un compte de regroupement non mouvementable.

## 4. Limites restantes — ne pas déclarer prêt pour la production

- Le catalogue PCSC complet normal et simplifié n'est pas encore importé.
- Les lignes candidates doivent être contrôlées par rapport à l'annexe et à la validation comptable.
- Il reste à créer un service transactionnel de sélection de version pour une coopérative, avec contrôle de concordance du modèle.
- Le garde-fou n'est pas encore branché au service de comptabilisation des journaux : cela sera fait après la sélection du catalogue par coopérative et les tests d'intégration correspondants.
- Les périodes comptables, numérotations séquentielles, journaux autorisés et clôtures restent à implémenter.

## 5. Validation locale requise

Exécuter sur l'environnement MAHLINE :

```bash
php artisan migrate
php artisan test tests/Feature/Domains/Accounting
```

Les migrations et tests n'ont pas été exécutés depuis GitHub. L'état de production reste **NON VALIDÉ** jusqu'à la transcription complète, la validation réglementaire et les tests d'intégration.
