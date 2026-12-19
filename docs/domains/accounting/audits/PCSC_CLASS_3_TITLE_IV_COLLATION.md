# Audit de collation — classe 3 PCSC (modèle normal)

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Source examinée : PDF PCSC complet de 302 pages transmis dans la conversation ; SHA-256 `f4238ef53522c5b23886285d84985182a685d0f8ccaccf32ac23c1518f4b303a`
- Titre IV : pages imprimées 167 à 171
- Fichier candidat : `docs/domains/accounting/data/pcsc_candidate_class_3.csv`
- État : **TITRE IV NORMAL + SIMPLIFIÉ ET TITRE V COLLATIONNÉS — APPROBATION COMPTABLE EN ATTENTE**

## 1. Résultat de la reconstruction

Le CSV a été reconstruit à partir des pages images du Titre IV. Il contient 130 lignes de nomenclature, classe et nœuds hiérarchiques inclus.

Familles couvertes :
- 31 — Stocks : marchandises, matières et fournitures consommables, produits en cours, produits intermédiaires et résiduels, produits finis.
- 34 — Créances de l'actif circulant : fournisseurs débiteurs, clients, personnel, État, coopérateurs, autres débiteurs et régularisation actif.
- 35 — Titres et valeurs de placement.
- 37 — Écarts de conversion actif des éléments circulants.
- 39 — Provisions pour dépréciation : stocks, créances circulantes, titres et valeurs de placement.

Les subdivisions de 312, 313, 314, 315, 345, 346 et 350 sont conservées comme niveaux hiérarchiques distincts.

## 2. Pages et traçabilité

| Page imprimée | Contenu |
|---:|---|
| 167 | Classe 3, 31, 311, 312 |
| 168 | 313, 314, 315, début de 341 |
| 169 | 342, 343, 345, 346 |
| 170 | 348, 349, 35, 37, 391 |
| 171 | 394 et 395 |

La pagination du scan correspond à la page numérique + 9. Les libellés ont été relus sur les images rendues, avec OCR comme aide et non comme preuve unique.

## 3. Contrôles de structure à exécuter localement

Avant d'utiliser le CSV, vérifier :
- parsing strict des 11 colonnes ;
- unicité des codes ;
- présence de chaque parent ;
- niveau hiérarchique égal au nombre de chiffres du code (à l'exception des classes/rubriques dont la structure doit être vérifiée selon le schéma) ;
- absence de comptes mouvementables supposés à partir du seul niveau.

## 4. Points de vigilance

- Les comptes 3111/3112 et plusieurs comptes de produits sont ventilés par groupes A/B : ne pas supprimer cette distinction.
- Les créances sur coopérateurs (346) sont séparées des clients (342) et des autres débiteurs (348).
- Les comptes 345 distinguent subventions, impôts, TVA et collectivités publiques, dont l'ODCO.
- Les comptes 39 sont des comptes de provisions pour dépréciation et non des actifs positifs.
- Les subdivisions 392 et 393 ne sont pas présentes dans les pages examinées ; aucune ligne n'a été inventée.
- Aucun sens débit/crédit, règle d'évaluation, mouvement de stock, ni événement de journal n'est activé à partir du seul Titre IV.

## 5. Modèle simplifié

Le cadre simplifié est conservé séparément. La page imprimée 155 est un cadre de présentation, non la nomenclature détaillée complète. Le Titre V indique que le fonctionnement est analogue au modèle normal, sous réserve du respect de la codification simplifiée. Il faut donc collationner les comptes de regroupement simplifiés sans fusionner les deux modèles.

## 6. Suite obligatoire — Titre V

La classe 3 n'est pas déclarée achevée. Il reste à relever dans le Titre V les règles de fonctionnement relatives aux stocks, créances, coopérateurs débiteurs, titres de placement, écarts de conversion et provisions pour dépréciation. Les éventuelles différences de codes ou de comptes de contrepartie doivent être consignées séparément.

## 7. Verdict

**Titre IV : transcription reconstruite sur les pages 167–171. Classe 3 : NON VALIDÉE tant que le Titre V, le modèle simplifié et les contrôles indépendants ne sont pas terminés.**

Aucun seeder, migration, activation de compte ou génération automatique d'écriture n'est autorisé par cet audit.


## 7. Statut final de collation de la source

Les 130 lignes normales des pages 167–171 et les 53 lignes simplifiées des pages 199–200 ont été relues visuellement sur le PDF complet. Le Titre V pages 240–254 a également été collationné (règles R3-01 à R3-11). L'anomalie 348/347 du modèle simplifié est confirmée et arbitrée sous A13 : le titre source 348 est conservé ; un parent technique virtuel 347 structure les comptes 3471, 3473, 3475, 34751, 34753–34756 et 3478. Aucun code source n'est renuméroté. L'approbation comptable indépendante et les tests d'intégration restent requis.
