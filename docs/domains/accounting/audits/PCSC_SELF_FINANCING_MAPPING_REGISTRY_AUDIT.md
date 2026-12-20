# Audit du registre de mapping CAF/AF PCSC

## Périmètre implémenté

Le registre `PcscSelfFinancingMappingRegistry` crée, remplace et approuve des versions de mapping CAF/AF attachées à une version publiée du plan comptable. Chaque mapping associe un compte validé/postable et une catégorie d'opération à une composante CAF, un côté débit/crédit et un libellé.

Composantes autorisées :
- `DISPOSAL_PROCEEDS` : produits de cessions.
- `ELIGIBLE_DOTATIONS` : dotations éligibles.
- `ELIGIBLE_REVERSALS` : reprises éligibles.
- `INVESTMENT_SUBSIDY_REVERSALS` : reprises sur subventions d'investissement.
- `DISTRIBUTIONS_AND_WITHDRAWALS` : distributions et retraits.

Le résultat net doit provenir du CPC validé. La valeur nette comptable des immobilisations cédées n'est volontairement pas mappée à un compte : elle est calculée dans un registre de sorties à partir du coût brut et des amortissements cumulés, puis rapprochée des lignes de sortie comptabilisées.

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


## Registre des sorties d'immobilisations — ajout

Le service `PcscFixedAssetDisposalRegistry` et la table `accounting_fixed_asset_disposals` introduisent un registre de sorties par coopérative et référence d'immobilisation :

- le brouillon reçoit le coût d'acquisition brut, les amortissements cumulés, la date de sortie, les comptes d'immobilisation et d'amortissements cumulés, ainsi que l'écriture comptable de sortie ;
- la VNC n'est jamais acceptée en entrée : elle est calculée en centimes entiers par `coût brut - amortissements cumulés - dépréciations/provisions cumulées` ;
- l'écriture liée doit être comptabilisée, appartenir à la même coopérative et porter la même date ;
- les comptes doivent être validés et postables dans le plan comptable de l'écriture ;
- les lignes doivent créditer exactement le coût brut sur le compte d'immobilisation (classe 2), débiter exactement les amortissements cumulés (classe 28) et les dépréciations/provisions cumulées (classe 29) ;
- une preuve documentaire est référencée par chemin/référence et empreinte SHA-256 ; l'approbation requiert un ULID d'approbateur et un justificatif d'approbation ;
- seules les sorties approuvées de la coopérative et de la période demandées sont transmises au calcul CAF ;
- une sortie approuvée est immuable via Eloquent ; une référence d'immobilisation ne peut être enregistrée qu'une fois par coopérative.

Lorsque `currentCpcMappingSetId` est fourni au rapport PCSC, le service remplace la liste de VNC de l'appelant par les sorties approuvées du registre. Le rapport conserve les références des sorties et le total de VNC utilisé.

### Limites restantes du registre d'immobilisations

Ce composant est un **registre de sorties contrôlées**, pas encore un cycle de vie complet des immobilisations. Il ne prouve pas à ce stade que le coût brut provient de l'écriture d'acquisition d'origine ni que les amortissements cumulés correspondent à l'intégralité de l'historique des dotations/reprises depuis l'acquisition. L'empreinte SHA-256 est stockée mais le service ne télécharge pas le document et ne vérifie pas son contenu dans le stockage documentaire. Les rôles d'approbation ne sont pas encore reliés à une policy/permission ; l'immuabilité Eloquent peut être contournée par SQL/Query Builder direct. Ces contrôles sont nécessaires avant toute publication réglementaire.

## Limites et risques restants

- L'identifiant ULID de l'approbateur n'est pas encore relié à une policy/permission applicative ; le service ne prouve pas que l'acteur a le rôle habilité.
- Les événements Eloquent ne protègent pas contre les mises à jour SQL/Query Builder directes. Des protections DB et une gouvernance des privilèges restent nécessaires.
- Le registre ne constitue pas une preuve que toutes les opérations ont été classifiées. Il manque un contrôle de complétude contre les comptes et catégories effectivement utilisés.
- Le résultat net est automatisable via un mapping CPC approuvé ; l'appelant doit fournir l'identifiant de ce mapping. La VNC est automatiquement calculée à partir des sorties approuvées et des lignes de journal correspondantes, mais l'historique complet des acquisitions/amortissements et la vérification du document source restent à construire.
- Le modèle ne permet pas encore de déclarer des dates d'effet ou de révoquer proprement une version approuvée.

## Décision

**Registres de mapping, extraction des composantes journalisées et registre contrôlé des sorties d'immobilisations implémentés ; calcul CAF/AF partiellement automatisé.** Avec un mapping CPC approuvé, le résultat net et la VNC proviennent désormais des sources comptables/du registre approuvé. Le rapport reste provisoire et non publiable tant que l'historique complet des immobilisations, la vérification des pièces, les contrôles de complétude, les permissions et la validation métier ne sont pas terminés.
