# MAHLINE — Classe 1 PCSC — Modèle simplifié

- Source : `plan-comptable-des-coppératives.pdf`
- Titre IV : cadre comptable modèle simplifié
- Page imprimée contrôlée : 155
- Page numérique du fichier : 147
- Fichier : `data/pcsc_class_1_simplified_title_iv.csv`
- Statut : transcription candidate du tableau de nomenclature ; les pages de fonctionnement du titre V décrivent principalement le modèle normal.

## 1. Nomenclature lue sur le tableau

La colonne « Classe 1 — Financement permanent » du cadre comptable simplifié présente :

- 11 Capitaux propres
  - 111 Capital
  - 112 Primes d'admission, de fusion et d'apport
  - 113 Écarts de réévaluation
  - 116 Report à nouveau et résultats nets en instance d'affectation
  - 117 Réserves diverses
  - 119 Résultat net de l'exercice
- 13 Capitaux propres assimilés
  - 130 Capitaux propres assimilés
- 14 Dettes de financement
  - 140 Dettes de financement
- 15 Provisions durables pour risques et charges
  - 150 Provisions durables pour risques et charges

Les emplacements « 12 », « 18 » et « 19 » visibles dans la colonne ne portent pas d'intitulé exploitable dans le tableau scanné ; ils ne sont pas ajoutés comme comptes.

## 2. Distinction avec le modèle normal

Le modèle simplifié ne doit pas être obtenu en tronquant ou en copiant mécaniquement les comptes du modèle normal. Il comporte des regroupements explicites :
- 116 regroupe les comptes normaux 116 et 118 ;
- 117 regroupe les réserves de la classe 1 normale ;
- 130 regroupe les capitaux propres assimilés de la rubrique 13 normale ;
- 140 regroupe les dettes de financement de la rubrique 14 normale ;
- 150 regroupe les provisions durables pour risques et charges.

Les comptes de regroupement simplifiés doivent conserver leur identité de modèle et ne doivent pas coexister dans un même exercice avec les comptes détaillés du modèle normal.

## 3. Règles de fonctionnement

L'introduction du titre V (page imprimée 212) indique que les comptes du modèle simplifié fonctionnent dans des conditions analogues à ceux du modèle normal, tout en imposant les codifications et regroupements propres au modèle simplifié. En cas de doute sur le contenu d'un regroupement, le PCSC recommande de se reporter au modèle normal.

Par conséquent :
- appliquer aux regroupements simplifiés les règles fonctionnelles pertinentes du modèle normal, sans changer leur code de destination ;
- utiliser 111 pour le capital, avec le même contrôle d'admission juridiquement acquise et de souscription documentée que le compte normal 1111 ;
- utiliser 116 pour les reports à nouveau et résultats en instance d'affectation, en préservant la distinction excédent/déficit dans les auxiliaires ou attributs nécessaires ;
- utiliser 117 pour les réserves diverses, sans automatiser des affectations fondées sur les dispositions historiques de la loi 24-83 ;
- utiliser 130, 140 et 150 selon les regroupements du tableau, en gardant une piste d'audit permettant d'identifier la nature détaillée sous-jacente.

## 4. Limites et validations restantes

1. La page 155 est un tableau de cadre comptable, pas une fiche détaillée de fonctionnement ; les descriptions et règles détaillées doivent être héritées du modèle normal conformément à l'introduction du titre V.
2. La lecture du tableau est effectuée sur scan tourné ; les codes et intitulés ont été contrôlés visuellement, mais une seconde collation indépendante est nécessaire.
3. La correspondance exacte des sous-comptes internes utilisés pour le détail auxiliaire doit être conçue comme ventilation interne MAHLINE, pas comme comptes PCSC normatifs.
4. Aucun seeder ni mécanisme d'écritures automatiques ne doit être activé avant validation de la nomenclature et des règles par un professionnel comptable marocain.

## 5. Contrôle structurel

- 14 lignes de données, classe et hiérarchie comprises.
- 11 colonnes par ligne.
- Codes uniques ; aucun parent manquant.
- Toutes les lignes portent le statut `NON_VALIDE_A_COLLATIONNER`.

**Décision : modèle simplifié classe 1 transcrit séparément au niveau du cadre comptable ; statut candidat non validé.**