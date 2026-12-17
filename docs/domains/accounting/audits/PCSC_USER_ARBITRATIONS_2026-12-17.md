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
| ESG — modèle simplifié | **7106** comme équivalent ESG simplifié de 716. | Mapping opérationnel communiqué ; contrôler le catalogue simplifié avant import. |
| 715 | Exclu de la formule EBE/IBE ; aucun compte opérationnel créé à partir de cette référence. | Référence du Titre V conservée comme trace documentaire. |
| 7123 | Exclu du référentiel officiel Titre IV et du mapping CPC/ESG. | Référence Titre V p.286 conservée uniquement dans le registre documentaire. |
| Reprises de subventions d'investissement — normal | **7577** pour l'exercice ; **7578** pour les exercices antérieurs, sous 757. | 7551 n'est pas chargé opérationnellement ; sa lecture Titre V reste conservée dans la piste source. |
| Reprises de subventions d'investissement — simplifié | **7507** selon l'équivalence simplifiée communiquée. | Ne pas transposer automatiquement 7577/7578 dans le modèle simplifié. |

## Règles d'implémentation

1. Les codes sont stockés comme chaînes ; aucun zéro ni chiffre terminal n'est ajouté ou retiré automatiquement.
2. La clé d'occurrence source reste `source_occurrence_id`. La clé de compte opérationnel est distincte et ne doit pas importer les occurrences conflictuelles.
3. Un mapping opérationnel doit contenir modèle, classe, code source, code opérationnel, libellé opérationnel, statut d'approbation et justification.
4. Le compte 7307 doit satisfaire le préfixe parent-enfant : parent 730, code enfant 7307.
5. La formule EBE/IBE doit être paramétrée par modèle : normal = 716 ; simplifié = 7106 ; 715 exclu.
6. Le Titre IV prévaut pour le catalogue réglementaire et le mapping CPC/ESG. Les références Titre V absentes du Titre IV ne créent pas de comptes réglementaires.
7. Le mapping 2515/2518 doit être validé par des tests de non-confusion : les deux comptes ont des définitions et justificatifs différents.

## Contrôles de validation encore nécessaires

- Vérifier dans la nomenclature simplifiée la présence matérielle du compte 7106 avant de l'importer comme compte de grand livre ; à défaut, conserver le mapping ESG dans une couche de présentation sans créer un compte de saisie.
- Vérifier que 7507 existe bien dans la nomenclature simplifiée Titre IV avant de l'utiliser comme compte de grand livre.
- Implémenter les formules ESG dans un moteur versionné et tester les deux modèles sur des balances de référence.
- Ajouter tests d'intégrité : 7307 enfant de 730 ; interdiction opérationnelle de 7037, 7551, 7123 et 715 en formule EBE ; unicité opérationnelle de 1169 ; séparation 2515/2518.
- Exécuter les tests Laravel et une revue comptable finale. Aucun test d'exécution applicative n'a été lancé dans cette mise à jour documentaire.

**Statut : arbitrages documentaires intégrés ; validation technique du moteur comptable et validation professionnelle encore requises. NON VALIDÉ POUR LA PRODUCTION.**


## Résultat du contrôle des fichiers Titre IV simplifiés

Contrôle structurel effectué sur `pcsc_class_7_simplified_title_iv.csv` après intégration :

- `7507` est présent sous le parent `750` dans la nomenclature simplifiée (libellé source imprimé : « Produits non courants divers »). L'affectation opérationnelle à la reprise de subventions d'investissement est donc un override de libellé fonctionnel, pas une transcription du libellé source.
- `7106` est absent du CSV Titre IV simplifié actuellement collationné. En conséquence, **7106 reste un mapping ESG/presentation-only** : ne pas créer de compte de grand livre 7106 ni l'importer dans le catalogue réglementaire tant qu'une source Titre IV validée ne confirme pas son existence. Le fichier de mapping le signale explicitement.
- Le Titre IV simplifié contient bien un groupe `716` avec `7161`, `7162`, `7163`, `7166` et `7168`. Ce sont les comptes littéralement transcrits et ils ne sont pas remplacés dans la source.
- `7037` reste littéralement dans le CSV de transcription, mais le mapping opérationnel sélectionne uniquement `7307` sous `730`. Le catalogue opérationnel ne doit jamais importer `7037`.

Ce contrôle confirme la cohérence du mapping parent de 7307 et la présence de 7507, mais ne valide pas l'existence réglementaire de 7106. Le moteur ESG doit appliquer le mapping simplifié 7106 uniquement à la couche de calcul jusqu'à preuve documentaire supplémentaire.
