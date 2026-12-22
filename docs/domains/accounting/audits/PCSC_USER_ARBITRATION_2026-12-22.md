# Arbitrages utilisateur sur les anomalies PCSC — 22 décembre 2026

**Branche :** `feature/Marketplace`  
**État :** arbitrages opérationnels enregistrés; référentiel toujours non certifié.  
**Cadre légal mentionné par l'utilisateur :** loi n° 112-12 relative aux coopératives (qui remplace la loi n° 24-83) et loi n° 9-88 relative aux obligations comptables des commerçants. Leur application précise au cas de la coopérative et aux traitements proposés devra être confirmée par un professionnel; elles ne remplacent pas la preuve du libellé PCSC source.\n\n**Règle de séparation :** la transcription du Titre IV/Titre V est immuable et littérale; les libellés d'affichage, alias, codes opérationnels, regroupements et renvois externes sont stockés dans `pcsc_reconciliation_operational_mappings.csv`, jamais écrasés dans le catalogue source.

## Décisions et implémentation

| Anomalie | Décision enregistrée | Contrôle / réserve |
|---|---|---|
| 1 — 1158 / 1155 | 1158 reste le compte actif et imputable du Titre IV. 1155 est un renvoi documentaire Titre V, non imputable, non créé comme compte actif. | Aucune correction silencieuse ni ouverture de 1155 à la saisie. |
| 1 — 1169 simplifié | Définition opérationnelle unique : report à nouveau débiteur, pertes antérieures non encore imputées sur réserves ni absorbées par un excédent ultérieur. Sens débiteur. | Les deux occurrences sources Excédents/Déficits sont conservées par occurrence. |
| 2 — 24813 | Libellé PCSC source vide conservé. Aide d'affichage : « Bons d'équipement [Libellé restitué d'après le CGNC — omis au BO n° 4888] ». | Libellé d'affichage externe, jamais présenté comme libellé PCSC officiel. |
| 3 — 348 / 347x simplifié | Les codes 347x et les parents source sont préservés. Clé `poste_synthese_bilan=348` ajoutée pour chaque subdivision 347x connue. | Bilan agrège sous 348 — Autres débiteurs; aucun double comptage des détails et du total; 347 reste parent technique non imputable. |
| 2 — 2511 / 2515 / 2518 | Contrôle des CSV Titre IV : 2511 = titres de participation à des organismes coopératifs; 2515 = autres titres de participation; 2518 absent du fichier normal classe 2 actuel. | L'arbitrage utilisateur décrivant 2515 comme coopératives et 2518 comme autres titres diverge de la transcription actuelle. Un registre PCSC-A29 bloque cette partie jusqu'à nouvelle collation visuelle p.164. Aucun 2518 n'est créé ou imputable. |
| 6 — 61515 / 61615 | 61515 reste code PCSC source et seul code imputable sous 6161/616; 61615 n'est qu'un rapprochement externe CGNC. | CPC doit agréger le solde de 61515 sous poste 616 sans perte ni double comptage. |
| 6 — 613/614 | Le regroupement de présentation 613/614 est conservé. | Groupe documentaire non imputable; les comptes individuels restent les comptes de saisie et de calcul. |
| 7 — 7037 / 7307 simplifié | 7307 seul est actif et imputable sous 730. 7037 est conservé comme code source et alias de recherche/import documentaire. | Aucun compte 7037 n'est créé au grand livre; tout import utilisant l'alias doit produire une conversion tracée vers 7307. |
| 7 — 7123 | Référence Titre V uniquement, note d'audit sur 712, exclue du catalogue officiel Titre IV. | Ne pas créer de compte opérationnel 7123. |
| 7 — 7551 | Référence Titre V uniquement, note de contrôle sous 757. Compte opérationnel retenu : 7577. | Mention explicite de coquille rédactionnelle Titre V; 7551 ne devient pas un compte officiel Titre IV. |

## Fichiers modifiés

- `docs/domains/accounting/data/pcsc_reconciliation_operational_mappings.csv` : arbitrages, affichage explicatif, alias documentaire et clé de synthèse bilan `poste_synthese_bilan`.
- `docs/domains/accounting/data/pcsc_anomaly_register.csv` : statuts et traitements mis à jour selon l'arbitrage utilisateur.
- `tests/Unit/Domains/Accounting/PcscReferenceIntegrityTest.php` : test des mappings et des décisions, dont la clé 348 pour les comptes 347x.
- `docs/domains/accounting/audits/PCSC_USER_ARBITRATION_2026-12-22.md` : présent document.

## Bloqueurs avant validation

1. Exécuter le test PHPUnit et vérifier la lecture CSV après ajout de la colonne `poste_synthese_bilan`.
2. Auditer le mapper de CPC et le générateur de bilan pour confirmer qu'ils utilisent les mappings explicites et la clé de synthèse, sans déduire les codes par préfixe ni double compter.
3. Vérifier que l'alias 7037 ne crée jamais de compte imputable, et que les imports sont tracés et réversibles.
4. Faire confirmer les interprétations opérationnelles 2515/2518, la définition 1169, les notes externes 24813 et les regroupements par un expert-comptable marocain.
5. Résoudre PCSC-A29 par relecture visuelle haute résolution du Titre IV p.164 : la transcription actuelle affiche 2511/2515, tandis que l'arbitrage fourni mentionne 2515/2518. Ne pas publier ce mapping avant résolution.
6. Authentifier l'annexe PCSC intégrale et conserver sa preuve (source institutionnelle, version, date et empreinte).

**Verdict :** arbitrages utilisateur intégrés dans les données d'audit/mapping; aucune certification institutionnelle ou professionnelle n'est délivrée. Pas de publication du référentiel en production tant que les contrôles ci-dessus ne sont pas verts.
