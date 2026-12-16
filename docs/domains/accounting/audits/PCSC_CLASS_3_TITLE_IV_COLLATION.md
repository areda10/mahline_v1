# Audit de collation — classe 3 PCSC (modèle normal)

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Source examinée : PDF PCSC scanné transmis dans la conversation
- Titre IV : pages imprimées 167 à 170
- Statut : **COLLATION EN COURS — CSV candidat incomplet**
- Fichier candidat actuel : `docs/domains/accounting/data/pcsc_candidate_class_3.csv`

## 1. Nomenclature de classe confirmée par le Titre IV

La page de tête de la classe 3 donne les rubriques :
- 31 Stocks ;
- 34 Créances de l'actif circulant ;
- 35 Titres et valeurs de placement ;
- 37 Écarts de conversion — actif (éléments circulants) ;
- 39 Provisions pour dépréciation des comptes de l'actif circulant.

Le titre de classe est « Comptes d'actif circulant (hors trésorerie) ».

## 2. Comptes et subdivisions lisibles dans les pages du Titre IV

### 31 — Stocks (pages imprimées 167–168)

- 311 Marchandises : 3111, 3112, 3116, 3118.
- 312 Matières et fournitures consommables : 3121, 31211, 31212, 3122, 31221, 31222, 31223, 31224, 31225, 31226, 31227, 3123, 31231, 31232, 31233, 3125, 3126, 3128.
- 313 Produits en cours : 3131, 31311, 31312, 31317, 3134, 31341, 31342, 31343, 3135, 3138.
- 314 Produits intermédiaires et produits résiduels : 3141, 31411, 31412, 3145, 31451, 31452, 31453, 3148.
- 315 Produits finis : 3151, 3152, 3155, 3156, 3158.

### 34 — Créances de l'actif circulant (pages imprimées 168–170)

- 341 Fournisseurs débiteurs, avances et acomptes : 3411, 3413, 3417, 3418.
- 342 Clients et comptes rattachés : 3421, 3423, 3424, 3425, 3427, 3428.
- 343 Personnel débiteur : 3431, 3438.
- 345 État débiteur : 3451, 34511, 34512, 34513, 3453, 3454, 34541, 34542, 34543, 34545, 34546, 3455, 34551, 34552, 3456, 3458.
- 346 Comptes de coopérateurs débiteurs : 3461, 3462, 3463, 3464, 3467, 3468.
- 348 Autres débiteurs : 3481, 3482, 3487, 3488.
- 349 Comptes de régularisation — actif : 3491, 3493, 3495, 3497.

### 35, 37 et 39 (page imprimée 170 et suite à collationner)

- 350 Titres et valeurs de placement : 3501, 3502, 3504, 3506, 35061, 35062, 3508.
- 370 Écarts de conversion — actif (éléments circulants) : 3701, 3702.
- 391 Provisions pour dépréciation des stocks : 3911, 3912, 3913, 3914, 3915.

**Attention :** la page imprimée 170 continue après 3915. Les subdivisions ultérieures de la classe 39 doivent être relevées sur les pages suivantes avant de déclarer la classe 3 exhaustive.

## 3. Écart avec le CSV candidat

Le fichier candidat actuel est annoncé à 15 lignes seulement. Il ne peut pas représenter la nomenclature du Titre IV : les familles 312 détaillée, 313, 314, 315, 342, 343, 345, 348, 349, 350, 370 et 391 sont absentes ou très incomplètes.

Les codes 3411, 3413 et les comptes de coopérateurs présents dans le CSV ne suffisent pas à valider la classe. Le CSV doit être reconstruit depuis les pages imprimées 167–170, puis complété par les pages suivantes du Titre IV.

## 4. Règles métier à ne pas déduire à ce stade

- Les comptes de coopérateurs débiteurs doivent être distingués des clients et autres tiers ; ne pas les fusionner dans un compte client générique.
- Les comptes d'État distinguent les subventions à recevoir, acomptes sur impôts, collectivités publiques et TVA récupérable.
- Les stocks sont ventilés par nature de produits et parfois par groupes A/B ; MAHLINE ne doit pas écraser ces subdivisions dans une seule catégorie générique.
- Les comptes 39 sont des corrections de valeur et ne doivent pas être traités comme des stocks ou créances positifs.
- Aucun sens débit/crédit, compte mouvementable, événement de journal ou automatisme de dépréciation n'est activé sur la seule base de cette transcription.

## 5. Modèle simplifié

Le cadre comptable du modèle simplifié est présenté séparément dans le Titre IV. La page imprimée 155 est un cadre de situation, non une liste détaillée de tous les comptes. Le Titre V précise que les comptes du modèle simplifié fonctionnent de façon analogue au modèle normal, sous réserve de respecter la codification simplifiée. Les comptes de regroupement ne doivent donc pas être générés par simple troncature ou renommage non documenté.

## 6. Verdict

**Classe 3 : NON VALIDÉE.** Les pages imprimées 167–170 confirment une nomenclature beaucoup plus riche que le CSV actuel. Il faut reconstruire le CSV normal complet, poursuivre la collation des comptes 39 sur les pages suivantes, puis documenter les règles du Titre V avant toute règle d'écriture. Aucun seeder, migration ou activation en production.
