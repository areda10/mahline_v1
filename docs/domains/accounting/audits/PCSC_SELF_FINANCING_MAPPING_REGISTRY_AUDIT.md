# Audit du registre de mapping CAF/AF PCSC

## Périmètre implémenté

Le registre `PcscSelfFinancingMappingRegistry` crée, remplace et approuve des versions de mapping CAF/AF attachées à une version publiée du plan comptable. Chaque mapping associe un compte validé/postable et une catégorie d'opération à une composante CAF, un côté débit/crédit et un libellé.

Composantes autorisées :
- `DISPOSAL_PROCEEDS` : produits de cessions.
- `ELIGIBLE_DOTATIONS` : dotations éligibles.
- `ELIGIBLE_REVERSALS` : reprises éligibles.
- `INVESTMENT_SUBSIDY_REVERSALS` : reprises sur subventions d'investissement.
- `DISTRIBUTIONS_AND_WITHDRAWALS` : distributions et retraits.

Le résultat net doit provenir du CPC validé. La valeur nette comptable des immobilisations cédées n'est volontairement pas mappée à un compte : elle doit être issue du registre des immobilisations et d'un événement de sortie rapprochant valeur brute et amortissements cumulés.

## Contrôles

- Plan comptable publié et validé obligatoire.
- Version du mapping unique par plan comptable.
- Compte de classe 1, 2, 6 ou 7, validé et postable.
- Catégorie d'opération unique par compte.
- Composantes limitées à une liste fermée.
- Côté débit/crédit explicite.
- Libellé cohérent pour chaque composante.
- Preuve et approbateur ULID requis à l'approbation.
- Réédition interdite après approbation via événements Eloquent.
- Remplacement autorisé uniquement pour un brouillon.

## Limites et risques restants

- L'identifiant ULID de l'approbateur n'est pas encore relié à une policy/permission applicative ; le service ne prouve pas que l'acteur a le rôle habilité.
- Les événements Eloquent ne protègent pas contre les mises à jour SQL/Query Builder directes. Des protections DB et une gouvernance des privilèges restent nécessaires.
- Le registre ne constitue pas une preuve que toutes les opérations ont été classifiées. Il manque un contrôle de complétude contre les comptes et catégories effectivement utilisés.
- Aucun extracteur de journaux n'est encore branché sur ce registre.
- Le CPC validé, les événements de sortie d'immobilisations et les pièces justificatives ne sont pas encore réconciliés automatiquement avec les composantes CAF.
- Le modèle ne permet pas encore de déclarer des dates d'effet ou de révoquer proprement une version approuvée.

## Décision

**Socle de gouvernance des mappings implémenté ; calcul CAF/AF automatique non terminé.** La génération du tableau de financement doit rester provisoire et non publiable tant que l'extraction, les rapprochements et les contrôles de complétude ne sont pas développés et validés.
