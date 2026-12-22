# Révalidation des anomalies PCSC — 22 décembre 2026

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Objet : recontrôler les anomalies documentaires connues et fiabiliser les contrôles structurels.
- Verdict : **NON CERTIFIÉ — aucune décision comptable finale prise**.

## 1. Constatations vérifiées sur les fichiers actuels

| Sujet | Constat sur la branche | Traitement immédiat |
|---|---|---|
| Classe 6 normale — colonnes prétendument décalées | `pcsc_candidate_class_6.csv` a l'en-tête attendu à 11 colonnes, 255 lignes de données, et `model=normal` sur toutes les lignes contrôlées. | L'ancien constat de décalage ne décrit plus le fichier actuel. Conserver l'historique et corriger la documentation obsolète après revue complète. |
| Classe 6 simplifiée | `pcsc_class_6_simplified_title_iv.csv` a 11 colonnes, 76 lignes et `model=simplified`. | Pas de correction structurelle déduite de ce contrôle. |
| Classe 1 normale | `pcsc_class_1_normal_title_v.csv` contient 75 lignes, modèle normal, pages Titre IV 158–160. Le nom du fichier mentionne `title_v`, mais les données identifient le Titre IV. | Anomalie de nommage. Ne pas renommer avant de rechercher toutes les références dans le dépôt. |
| Ancien candidat classe 1 | `pcsc_candidate_class_1.csv` porte explicitement `SUPERSEDED_NOT_AUTHORITATIVE` et indique qu'il est remplacé. | Exclu du jeu canonique d'audit; ne pas l'importer. Le fichier historique reste conservé. |
| Classe 1 simplifiée | Le CSV contient 34 lignes et 11 colonnes. Son champ `source_url` contient un nom de fichier, pas une URL. | Métadonnée de provenance à clarifier; ne pas remplacer par une URL supposée. |
| Classe 2, compte 24813 | Le registre d'anomalies A03 précise que le libellé source est vide. | Conserver le libellé vide dans la transcription; un éventuel libellé opérationnel doit rester séparé et explicitement non officiel. |
| Classe 3 simplifiée | A13 décrit la rupture entre le poste 348 et les subdivisions 347x. | Préserver la transcription littérale et le parent virtuel uniquement dans la couche opérationnelle. |
| Classe 1 simplifiée, code 1169 | A02/A21 documentent deux occurrences source avec libellés opposés. | Conserver les deux occurrences; ne pas dédupliquer la preuve source. |

## 2. Contrôle automatisable ajouté

Le script `tools/accounting/audit_pcsc_catalog.py` contrôle les fichiers canoniques des classes 1 à 8 pour les deux modèles, sans modifier les données :

- schéma CSV exact à 11 colonnes;
- lignes mal formées et colonnes supplémentaires;
- cohérence du niveau hiérarchique avec le type de compte;
- numéro de page source numérique;
- provenance vide ou non URL signalée;
- codes répétés signalés, jamais supprimés;
- parent absent signalé comme avertissement, car certains regroupements/parents virtuels doivent être arbitrés manuellement;
- exclusion du fichier historique de classe 1 explicitement supersédé.

Commande depuis la racine du dépôt :

```bash
python tools/accounting/audit_pcsc_catalog.py
```

Pour inclure les CSV historiques et auxiliaires :

```bash
python tools/accounting/audit_pcsc_catalog.py --all-csv
```

Le code de sortie 1 indique des erreurs structurelles; les avertissements exigent une revue humaine. Un résultat sans erreur ne constitue jamais une validation PCSC.

## 3. Anomalies à trancher après la revue de preuve

1. **Nommage classe 1 normale** : corriger le nom et toutes ses références ou conserver le nom historique avec un alias documenté.
2. **Provenance classe 1 simplifiée** : identifier la source réellement utilisée et enregistrer une URL/empreinte vérifiable uniquement si elle est confirmée.
3. **24813** : conserver le libellé source vide; décider séparément si un libellé d'affichage non réglementaire est nécessaire.
4. **348/347x** : maintenir le parent virtuel proposé ou adopter une autre représentation hiérarchique après revue de l'image source.
5. **1169 simplifié** : conserver deux occurrences de transcription et une seule définition opérationnelle selon l'arbitrage déjà consigné, sous réserve de confirmation comptable.
6. **Classe 6 normale** : confirmer que l'ancien rapport de décalage est obsolète et que toutes les références utilisent bien le fichier corrigé.

## 4. Limites

Ce travail est un audit de cohérence interne des fichiers présents sur GitHub. Il ne remplace pas une nouvelle collation indépendante avec l'annexe PCSC officielle authentifiée. Il ne certifie ni les libellés, ni les codes, ni les sens débit/crédit, ni les règles Titre V, ni les états financiers.

**Aucun changement n'est apporté aux codes et libellés sources dans cette étape. Aucun catalogue ne doit être activé en production sur la seule base de ce script.**
