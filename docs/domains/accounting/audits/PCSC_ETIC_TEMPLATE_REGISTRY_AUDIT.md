# Audit initial — structure ETIC du PCSC marocain

- Branche : `feature/Marketplace`
- Source de travail : Plan comptable spécifique aux coopératives, arrêté n° 441-01, BO n° 4888 du 5 avril 2001.
- Source consultée : copie complète du PCSC reproduisant le BO, hébergée par CKF ; l'authenticité institutionnelle du fichier de travail demeure à confirmer indépendamment.
- Portée de ce lot : transcription de la structure et des identifiants des états ETIC ; aucune génération de montant ni validation réglementaire finale.

## 1. Règles communes ETIC

Le PCSC décrit l'ETIC comme un état indissociable des autres états de synthèse, qui les complète et les commente. Il combine des informations qualitatives et quantitatives, principalement extraites de la comptabilité, mais aussi des informations extérieures aux comptes. Les informations non significatives au regard de l'image fidèle ne doivent pas être présentées.

Conséquences d'architecture :
- les valeurs chiffrées issues de la comptabilité doivent être rapprochées des états source ;
- les informations qualitatives doivent être saisies avec justification et preuve ;
- l'ETIC ne doit pas reproduire mécaniquement les totaux déjà affichés au bilan, CPC, ESG ou tableau de financement ;
- les états et leurs règles restent propres au modèle normal ou simplifié.

## 2. Structure modèle normal

La liste détaillée des formulaires du modèle normal (Titre II, pages imprimées 64 à 90) donne 24 états :
- A1 à A3 : principes et méthodes comptables ;
- B1 à B14, avec B2.Bis et B12.Bis : compléments au bilan et au CPC ;
- C1 à C5 : autres informations complémentaires.

Point de collation important : le sommaire synthétique du chapitre (page 53) présente B12 comme le passage du résultat net comptable au résultat net fiscal. La liste détaillée et le formulaire de la page 64 distinguent cependant :
- B12 : ventilation des opérations exonérées et des opérations soumises à l'impôt sur les résultats ;
- B12 bis : passage du résultat net comptable au résultat net fiscal.

Le registre conserve cette distinction explicite issue du formulaire détaillé ; la divergence de présentation du sommaire doit rester signalée à la revue de la source papier/PDF.

## 3. Structure modèle simplifié

Le PCSC énumère 11 états : S1, S1.Bis et S2 à S10. Les formulaires sont identiques ou rapprochés des formulaires du modèle normal suivants :
- S1 → B2 ; S1.Bis → B2.Bis ;
- S2 → B3 ; S3 → B5 ; S4 → B6 ; S5 → B7 ; S6 → B8 ;
- S7 → B11 ; S8 → B14 ; S9 → C1 ; S10 → C2.

Le modèle simplifié ne reprend pas A1-A3, B1, B4, B9-B10, B12-B13 ni C3-C5 dans la liste des formulaires à fournir. Le registre ne les ajoute donc pas au modèle simplifié.

## 4. Implémentation de ce lot

`PcscEticTemplateRegistry` fournit les identifiants, sections, intitulés et équivalences des formulaires par modèle. Il ne calcule aucun montant, ne crée aucune donnée déclarative et n'affirme pas qu'un formulaire est applicable ou significatif pour une coopérative donnée.

Tests ajoutés :
- 24 formulaires du modèle normal, avec distinction B12/B12.Bis ;
- 11 formulaires du modèle simplifié, avec correspondances explicites ;
- rejet d'un modèle inconnu.

## 5. Limites et prochaine étape

Ce lot ne constitue pas encore un ETIC généré. Les formulaires quantitatifs nécessitent des extracteurs rapprochés aux registres métiers (immobilisations, amortissements, provisions, créances, dettes, sûretés, engagements, crédit-bail, CPC, TVA, capital et affectation des résultats). Les formulaires qualitatifs exigent des saisies datées, historisées, justifiées et validées.

Avant de calculer ou de publier ces états, il faut :
1. collationner visuellement chaque formulaire et ses colonnes/pages ;
2. relier les formulaires aux sources de données exactes et aux périodes N/N-1 ;
3. implémenter les extracteurs sans double comptage ;
4. gérer les informations qualitatives, pièces et approbations ;
5. ajouter les contrôles de cohérence inter-états et le gel du snapshot ;
6. tester les deux modèles séparément sur MySQL.

**Statut : structure transcrite techniquement ; ETIC réglementaire non implémenté et non certifié.**
