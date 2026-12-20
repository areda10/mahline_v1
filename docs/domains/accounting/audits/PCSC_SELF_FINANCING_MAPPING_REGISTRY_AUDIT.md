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

## Extraction des journaux — ajout

Le service `PcscSelfFinancingJournalExtractor` extrait maintenant, pour une coopérative, une période, une devise et une version de plan comptable déterminées, les composantes CAF classées dans un mapping approuvé :

- produits de cession ;
- dotations éligibles aux amortissements et provisions ;
- reprises éligibles ;
- reprises sur subventions d'investissement ;
- distributions et retraits.

L'extraction ne lit que les écritures comptabilisées et conserve les identifiants des écritures/lignes, les dates, journaux, comptes, catégories d'opération et montants utilisés. Elle refuse les mélanges de plans comptables, les doublons de mapping, les montants inscrits du côté opposé au côté approuvé et les contrepassations dont l'écriture d'origine est hors période. Les paires de contrepassation entièrement comprises dans la période sont neutralisées ensemble.

Le rapport PCSC peut désormais recevoir l'identifiant d'un mapping CAF approuvé et remplacer les montants des composantes issues des journaux par l'extraction. Le résultat net du CPC peut désormais être calculé à partir du même snapshot de balance et d'un mapping CPC approuvé, lorsque l'identifiant `currentCpcMappingSetId` est fourni au service du tableau de financement. Le calcul réutilise `PcscCpcReportService::generateWithApprovedMappingFromTrialBalance` : aucun second chargement de balance ni mapping libre n'est accepté dans ce chemin. Sans cet identifiant, l'ancien contrat accepte encore un résultat net fourni par l'appelant et doit être considéré comme un chemin de compatibilité non autonome. La VNC des immobilisations cédées reste une entrée externe issue du registre des immobilisations et des événements de sortie. Les détails d'extraction et la version du mapping sont conservés dans le résultat du rapport.

## Limites et risques restants

- L'identifiant ULID de l'approbateur n'est pas encore relié à une policy/permission applicative ; le service ne prouve pas que l'acteur a le rôle habilité.
- Les événements Eloquent ne protègent pas contre les mises à jour SQL/Query Builder directes. Des protections DB et une gouvernance des privilèges restent nécessaires.
- Le registre ne constitue pas une preuve que toutes les opérations ont été classifiées. Il manque un contrôle de complétude contre les comptes et catégories effectivement utilisés.
- Le résultat net est automatisable via un mapping CPC approuvé, mais l'appelant doit encore fournir explicitement l'identifiant de ce mapping ; les événements de sortie d'immobilisations, la VNC et les pièces justificatives ne sont pas encore réconciliés automatiquement.
- Le modèle ne permet pas encore de déclarer des dates d'effet ou de révoquer proprement une version approuvée.

## Décision

**Registre et extraction des composantes journalisées implémentés ; calcul CAF/AF encore partiellement automatisé.** Le rapport exige toujours un résultat net fourni depuis le CPC et une liste explicite de VNC issues des sorties d'immobilisations. La génération doit rester provisoire et non publiable tant que les rapprochements CPC/immobilisations/pièces justificatives, les contrôles de complétude et la validation métier ne sont pas terminés.
