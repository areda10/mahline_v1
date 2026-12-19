# Audit de collation — classe 3 PCSC, modèle simplifié

- Source : scan PCSC fourni, Titre IV, modèle simplifié.
- Pages imprimées : 199–200 (pages numériques 190–191).
- Fichier : `docs/domains/accounting/data/pcsc_class_3_simplified_title_iv.csv`.
- Lignes : 53, classe et hiérarchie incluses.

## Nomenclature transcrite
- 31 Stocks : 311/3111 et 3171 à 3178.
- 34 Créances de l'actif circulant : 3421, 3423–3428 ; comptes coopérateurs 3461, 3462, 3464, 3467, 3468 ; débiteurs divers et régularisation ; 3475 et ses subdivisions 34751, 34753–34756.
- 35 Titres et valeurs de placement : 350/3500.
- 39 Provisions pour dépréciation : stocks, créances et titres/valeurs de placement.

## Contrôles
- Codes uniques dans la transcription : oui.
- Les codes simplifiés sont distincts du modèle normal ; aucune conversion automatique par troncature n'est autorisée.
- La hiérarchie de la zone « Débiteurs divers » doit être revue sur l'image haute définition : le tableau affiche 348 comme intitulé de regroupement, tandis que les comptes détaillés commencent par 347. La transcription conserve cette anomalie apparente et ne la corrige pas par supposition.
- Le début de la ligne 39 et les niveaux du tableau doivent être confirmés par revue visuelle indépendante.

## Réserves
Le Titre V de la classe 3 a été collationné sur les pages 240–254. Les traitements de stock, créances douteuses, TVA, placements et provisions sont documentés dans les règles R3-01 à R3-11 ; l'approbation comptable indépendante et les tests d'intégration restent requis.

## Verdict
**Modèle simplifié — 53 lignes Titre IV collationnées ; Titre V p.240–254 collationné.** A13 est clôturée : conserver 348 source et utiliser 347 comme parent technique virtuel ; ne renuméroter aucun compte.


## 6. Contrôle visuel complémentaire — page imprimée 200

La page imprimée 200 a été rendue en image depuis le PDF fourni et relue directement. L'anomalie n'est donc pas un artefact OCR : le titre de regroupement imprimé est bien **« 348. DÉBITEURS DIVERS »**, alors que les lignes qui suivent portent les codes **3471, 3473, 3475, 34751, 34753, 34754, 34755, 34756 et 3478**. Le compte 3478 est visuellement aligné comme compte de même niveau que les autres subdivisions de 348, sans correction éditoriale explicite dans le document.

**Décision de collation :** conserver exactement les codes imprimés et le libellé 348 dans la transcription officielle. Ne pas renuméroter 3471–3478 en 3481–3488 et ne pas remplacer 348 par 347. Ajouter un rapprochement distinct si une source normative indépendante établit une correction, sans altérer la transcription PCSC.

La page porte le numéro imprimé **200** (page numérique 191 du PDF). La revue visuelle confirme aussi la présence de 3491, 3493, 3497, 3500, 3910, 3942, 3946, 3947 et 3950 telle qu'elle apparaît dans le CSV, sous réserve de la revue ligne par ligne de l'ensemble de la classe.

## 7. Statut après contrôle

- Anomalie 348/347 : **CONFIRMÉE SUR IMAGE SOURCE ET ARBITRÉE SOUS A13**.
- Transcription officielle : conserver la lecture littérale.
- Rapprochement : parent virtuel 347 documenté dans les mappings opérationnels ; transcription source 348 préservée.
- Traduction arabe/anglais : non commencée / non validée.
- Classe 3 simplifiée : **NON VALIDÉE POUR PRODUCTION** ; le contrôle visuel ciblé ne vaut pas certification exhaustive de toutes les lignes ni du Titre V.

## 8. Rapprochement hiérarchique opérationnel accepté

L'arbitrage fonctionnel distingue désormais la fidélité documentaire de la hiérarchie relationnelle exploitable. Le CSV officiel reste inchangé : le poste imprimé `348 — Débiteurs divers` et les codes imprimés `3471`, `3473`, `3475`, `34751` à `34756`, `3478` restent fidèlement transcrits.

Pour la base opérationnelle, le choix retenu est de créer un **parent technique virtuel 347**, rattaché à 34, puis de rattacher 3471, 3473, 3475 et 3478 à ce parent ; les subdivisions 34751–34756 restent sous 3475. Ce parent virtuel n'est pas présenté comme une ligne du PCSC officiel. Cette option conserve tous les codes imprimés et évite de les renuméroter artificiellement en 3481, 3483, 3485 et 3488.

Le mapping est isolé dans `data/pcsc_reconciliation_operational_mappings.csv`. Le champ `parent_code` de la transcription brute ne doit pas être modifié pour simuler cette correction.

**Statut :** anomalie éditoriale documentée ; hiérarchie opérationnelle résolue par parent virtuel ; validation comptable/réglementaire finale toujours requise.
