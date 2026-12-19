# Arbitrages PCSC — décisions opérationnelles du 17 décembre 2026

Branche : `feature/Marketplace`.

## Principe de séparation des couches

Les arbitrages ci-dessous déterminent le **référentiel opérationnel** et les mappings utilisés par MAHLINE. Ils ne réécrivent pas les transcriptions littérales du PDF. Les occurrences 1169 (Excédents), 7037 et 7551 restent dans la couche de preuve source pour audit, mais ne sont pas chargées dans le catalogue opérationnel lorsqu'une autre décision est explicitement retenue. Le registre de préservation des numéros n'est donc jamais amputé.

## Décisions approuvées

| Sujet | Référentiel opérationnel retenu | Traitement de la source |
|---|---|---|
| 1169 simplifié | **1169 — Résultats nets en instance d'affectation (Déficits)** ; sens débiteur (–). | Les deux occurrences source 1169 (Excédents et Déficits) sont conservées ; seule la définition Déficits est chargée opérationnellement. |
| 2515 | **Parts sociales dans d'autres coopératives et unions** : parts souscrites auprès d'une union, fédération ou autre coopérative (crédit, approvisionnement, commercialisation, etc.). | Le libellé Titre IV brut « Autres titres de participation » reste dans la transcription ; mapping opérationnel explicite. |
| 2518 | **Autres titres de participation** : actions/parts détenues durablement dans des sociétés commerciales classiques (SA, SARL, SAS, etc.). | Libellé Titre IV brut conservé ; définition opérationnelle distincte. |
| 7037 | **7307 — Produits financiers divers**, enfant de 730. | 7037 reste uniquement dans la preuve de transcription ; il est interdit dans le catalogue opérationnel et les écritures. |
| ESG — modèle normal | **716**, notamment 7161/7168, ajouté à la valeur ajoutée pour l'EBE/IBE. | Référence Titre V 715 conservée documentairement mais non utilisée dans la formule. |
| ESG — modèle simplifié | **7108** et ses éventuelles subdivisions à cinq chiffres comme rattachement des subventions d'exploitation dans le modèle simplifié. | Mapping opérationnel communiqué ; contrôler le catalogue simplifié avant import. |
| 715 | Exclu de la formule EBE/IBE ; aucun compte opérationnel créé à partir de cette référence. | Référence du Titre V conservée comme trace documentaire. |
| 7123 | Exclu du référentiel officiel Titre IV et du mapping CPC/ESG. | Référence Titre V p.286 conservée uniquement dans le registre documentaire. |
| Reprises de subventions d'investissement — normal | **7577** pour l'exercice ; **7578** pour les exercices antérieurs, sous 757. | 7551 n'est pas chargé opérationnellement ; sa lecture Titre V reste conservée dans la piste source. |
| Reprises de subventions d'investissement — simplifié | **7507** selon l'équivalence simplifiée communiquée. | Ne pas transposer automatiquement 7577/7578 dans le modèle simplifié. |

## Règles d'implémentation

1. Les codes sont stockés comme chaînes ; aucun zéro ni chiffre terminal n'est ajouté ou retiré automatiquement.
2. La clé d'occurrence source reste `source_occurrence_id`. La clé de compte opérationnel est distincte et ne doit pas importer les occurrences conflictuelles.
3. Un mapping opérationnel doit contenir modèle, classe, code source, code opérationnel, libellé opérationnel, statut d'approbation et justification.
4. Le compte 7307 doit satisfaire le préfixe parent-enfant : parent 730, code enfant 7307.
5. La formule EBE/IBE doit être paramétrée par modèle : normal = 7161/7168 ; simplifié = 7108 et ses subdivisions documentées ; 715 exclu.
6. Le Titre IV prévaut pour le catalogue réglementaire et le mapping CPC/ESG. Les références Titre V absentes du Titre IV ne créent pas de comptes réglementaires.
7. Le mapping 2515/2518 doit être validé par des tests de non-confusion : les deux comptes ont des définitions et justificatifs différents.

## Contrôles de validation encore nécessaires

- Vérifier et corriger la transcription Titre IV simplifiée pour 7108 et ses éventuelles subdivisions avant activation du mapping ou import dans le catalogue. Le contrôle actuel ne trouve pas 7108.
- Vérifier que 7507 existe bien dans la nomenclature simplifiée Titre IV avant de l'utiliser comme compte de grand livre.
- Implémenter les formules ESG dans un moteur versionné et tester les deux modèles sur des balances de référence.
- Ajouter tests d'intégrité : 7307 enfant de 730 ; interdiction opérationnelle de 7037, 7551, 7123 et 715 en formule EBE ; unicité opérationnelle de 1169 ; séparation 2515/2518.
- Exécuter les tests Laravel et une revue comptable finale. Aucun test d'exécution applicative n'a été lancé dans cette mise à jour documentaire.

**Statut : arbitrages documentaires intégrés ; validation technique du moteur comptable et validation professionnelle encore requises. NON VALIDÉ POUR LA PRODUCTION.**


## Résultat du contrôle des fichiers Titre IV simplifiés

Contrôle structurel effectué sur `pcsc_class_7_simplified_title_iv.csv` après intégration :

- `7507` est présent sous le parent `750` dans la nomenclature simplifiée (libellé source imprimé : « Produits non courants divers »). L'affectation opérationnelle à la reprise de subventions d'investissement est donc un override de libellé fonctionnel, pas une transcription du libellé source.
- `7106` n'est pas un compte à utiliser et a été retiré des mappings et règles ESG. L'arbitrage opérationnel cible `7108` et ses subdivisions, mais `7108` est absent du CSV Titre IV simplifié actuellement collationné. Le mapping 7108 est donc marqué en attente de rapprochement source et ne doit pas être activé dans le grand livre. Le fichier de mapping le signale explicitement.
- La transcription Titre IV simplifiée actuellement collationnée contient un groupe `716` avec `7161`, `7162`, `7163`, `7166` et `7168`, mais ne contient pas `7108`. Cette divergence avec l'arbitrage opérationnel 7108 doit être résolue par vérification visuelle de la page imprimée 208 avant toute activation ; les lignes sources existantes ne sont pas supprimées ni renumérotées.
- `7037` reste littéralement dans le CSV de transcription, mais le mapping opérationnel sélectionne uniquement `7307` sous `730`. Le catalogue opérationnel ne doit jamais importer `7037`.

Ce contrôle confirme la cohérence du mapping parent de 7307 et la présence de 7507. Il ne valide pas encore le rattachement simplifié 7108, absent de la transcription Titre IV courante. Le calcul ESG accepte la règle 7108, mais le catalogue simplifié reste bloqué jusqu'à résolution de la divergence documentaire.


## Addendum — arbitrage ESG simplifié 7108

L'utilisateur confirme que, dans le modèle simplifié du Titre IV, les subventions d'exploitation relèvent de **7108 — Autres produits d'exploitation**, ou de subdivisions à cinq chiffres sous 7108. Le compte 7106 n'existe pas dans cette nomenclature et ne doit être ni créé ni utilisé.

Mise à jour appliquée sur `feature/Marketplace` :
- mapping opérationnel remplacé par 7108, avec statut `approved_esg_mapping_pending_source_reconciliation` ;
- règles R7-06, R7-12 et R8-06 mises à jour pour le modèle simplifié ;
- calculateur ESG pur ajouté, sans écriture ni posting : EBE/IBE = valeur ajoutée + subventions d'exploitation − impôts et taxes − charges de personnel ;
- modèle normal : 7161/7168 ; modèle simplifié : 7108 et descendants documentés ; 715 exclu ;
- calcul en centimes entiers, sans float, et prévention du double comptage d'un compte parent et de ses subdivisions ;
- tests unitaires ajoutés pour les deux modèles, l'isolation des comptes, l'exclusion de 715, la précision monétaire et l'intégrité du mapping.

**Blocage documentaire :** le fichier `pcsc_class_7_simplified_title_iv.csv` de la branche ne contient actuellement ni 7108 ni 7106 ; il présente un groupe 716 et ses subdivisions. Le test d'intégrité vérifie explicitement que 7108 n'est pas activé tant que la transcription source n'est pas réconciliée. Il faut vérifier la page imprimée 208 du scan avant de modifier la transcription littérale.

Les tests ont été ajoutés mais n'ont pas été exécutés dans un environnement Laravel/PHP depuis GitHub. Le calculateur n'est pas un moteur d'écritures comptables.


## Addendum — maintien des deux postes 716 et 718 sous l'agrégat 7108

Arbitrage utilisateur : **7108 — Autres produits d'exploitation** est compris comme un agrégat de présentation opérationnel correspondant à **716 (Subventions d'exploitation) + 718 (Autres produits d'exploitation)**. Les deux postes sources sont maintenus distinctement dans le référentiel détaillé ; aucun ne doit être supprimé, fusionné dans les données de saisie ou renommé en 7108.

Conséquences ESG :
- EBE/IBE : intégrer la composante 716 (7161/7168 et subdivisions documentées) ; exclure 718.
- Résultat d'exploitation : conserver 718 séparément et l'intégrer à l'étape correspondante du calcul, avec 719 et les charges associées selon les règles PCSC.
- 7108 sert uniquement d'agrégat de présentation/rapprochement 716 + 718 ; il ne remplace pas les postes détaillés.
- 7106 reste interdit.

Les tests de calcul simplifié vérifient désormais que 716 est inclus et que 718 est exclu de l'EBE/IBE. La transcription Titre IV simplifiée contient bien les deux postes 716 et 718 à la page imprimée 208. Le mapping 7108 reste une agrégation opérationnelle, à ne pas importer comme compte de saisie autonome.


## Addendum — validation du principe de conservation des sources (19 décembre 2026)

L'utilisateur valide explicitement le principe suivant : **conserver toutes les transcriptions littérales PCSC et séparer strictement les mappings opérationnels**.

### Règles désormais obligatoires

1. La couche de transcription est une preuve documentaire : code, libellé, modèle, titre/section, page imprimée, position, occurrence et référence visuelle sont conservés tels que relevés dans la source.
2. Une anomalie visible, un doublon ou un code atypique n'est jamais corrigé, supprimé, fusionné, renuméroté ou réécrit dans cette couche à la suite d'un arbitrage opérationnel.
3. Les décisions opérationnelles sont enregistrées séparément dans les fichiers de rapprochement/mapping, avec code source, code opérationnel, modèle, justification, statut et référence de décision.
4. Le catalogue comptable MAHLINE ne charge que les comptes dont l'admissibilité opérationnelle est explicitement établie. Une ligne conservée dans la preuve source n'est pas automatiquement un compte mouvementable.
5. Toute correction future de transcription exige une preuve visuelle traçable et une nouvelle validation documentaire ; elle ne peut pas être déduite d'un mapping opérationnel.
6. Les doublons de source sont identifiés par occurrence (source_occurrence_id) et non éliminés par une contrainte d'unicité sur le couple modèle/code.

### Périmètre de cette validation

Cette approbation valide la **méthode de travail**, pas l'exactitude juridique du PDF, la totalité des libellés, les règles du Titre V, les mappings en attente, ni l'aptitude du référentiel à être utilisé en production. Les statuts individuels de validation restent inchangés tant que les contrôles correspondants ne sont pas terminés.

Référence de suivi : PCSC_EXPLICIT_UNVALIDATED_ROWS.csv et PCSC_COLLATION_MATRIX_CLASSES_2_8.md.

**Statut : principe de conservation et de séparation approuvé par l'utilisateur le 19 décembre 2026 ; référentiel PCSC toujours NON VALIDÉ POUR LA PRODUCTION.**

## Addendum — consolidation du registre A01 / A02 / A21 (19 décembre 2026)

Décision de fiabilisation du registre :

- **A01 (1155 / 1158) reste ouverte.** 1158 est le code principal du Titre IV (p.158). 1155 est uniquement une référence croisée du Titre V (p.218), avec `ref_titre_v=1155` et `statut=a_verifier`. Ne pas créer/activer 1155 comme compte opérationnel et ne pas fusionner les entrées avant vérification directe du fascicule imprimé, volume II, avec page et preuve visuelle consignées.
- **A02 (1169 simplifié) est la fiche maîtresse arbitrée.** Les deux occurrences source (Excédents et Déficits) sont préservées séparément ; le mapping opérationnel unique retient 1169 Déficits, sens débiteur (–).
- **A21 est conservée comme alias historique de A02**, avec `duplicate_of=PCSC-A02` et statut `DUPLICATE_OF_A02`. Ne pas supprimer l'identifiant A21, mais l'exclure des compteurs d'anomalies maîtresses et des exports CSV de fiches maîtresses. Cette exclusion ne concerne jamais les deux occurrences brutes de la transcription PCSC.

Les identifiants d'occurrence source restent indépendants des identifiants d'anomalie. Le registre compte A01 comme une anomalie ouverte et A02 comme une fiche maîtresse arbitrée ; A21 n'ajoute aucune anomalie au décompte.
