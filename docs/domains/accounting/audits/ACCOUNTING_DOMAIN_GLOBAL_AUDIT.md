# Audit global du domaine Accounting — MAHLINE

Date de l'audit : 20 décembre 2026  
Branche examinée : `feature/Marketplace`  
Périmètre : arborescence Accounting, services, modèles, migrations, tests feature/unit, routes et état PCSC connu dans le dépôt.

## Conclusion exécutive

Le domaine dispose d'un noyau comptable backend déjà conséquent : plan comptable versionné, journaux, périodes, écritures équilibrées, validation des comptes, idempotence, contrepassations, grand livre/balance, calculateurs PCSC et registres de mapping approuvés.

Il ne constitue toutefois pas encore un domaine Accounting complet exploitable de bout en bout. L'arborescence inspectée expose essentiellement des modèles et services ; aucun contrôleur Accounting n'apparaît dans `app/Http/Controllers`, aucune route Accounting n'a été identifiée dans `routes/web.php`, et il manque encore les workflows applicatifs de clôture, de justification, d'ETIC, de publication et d'interface. Le présent audit est donc un audit du noyau backend et de ses frontières visibles, pas une certification exhaustive de toutes les dépendances de l'application.

## Inventaire du noyau existant

### Infrastructure comptable
- Versions de plan comptable et comptes : `AccountingChartVersion`, `AccountingChartAccount`.
- Configuration du plan comptable par coopérative.
- Journaux configurables et préfixes de numérotation.
- Périodes comptables avec contrôle de chevauchement et statut ouvert/fermé.
- Écritures et lignes, contrôle d'équilibre, idempotence et contrepassation.
- Protection des écritures comptabilisées et des plans publiés par contraintes/triggers SQL.
- Balance et grand livre à partir des écritures comptabilisées.

### États PCSC existants
- CPC : calculateur, mapper, registre versionné et service de rapport.
- Bilan : calculateur, mapper, registre versionné, rapport et comparatif.
- ESG : valeur ajoutée, EBE/IBE et résultat.
- Tableau de financement : masses FRF/BFG/TN, mapping des masses, extraction des flux stables, mapping versionné, CAF/AF additif, registre CAF versionné (sans extracteur à ce stade) et séparation normal/simplifié.
- Référentiels d'audit réglementaire et tests unitaires/fonctionnels associés.

## Constatations et risques

### P0 — États PCSC pas encore publiables
Le code du tableau de financement maintient volontairement `publication_ready=false`. La CAF/AF reçoit encore des montants explicitement classifiés ; un premier registre approuvé de mapping CAF/AF existe désormais pour les composantes issues des comptes, mais l'extraction automatique et son intégration au rapport ne sont pas encore réalisées. Les cessions et VNC ne sont pas rapprochées immobilisation par immobilisation. Les neutralisations des virements internes et écarts de conversion ne sont pas automatisées sur une relation métier vérifiable. Les sous-rubriques détaillées B-H et les annexes ETIC restent à compléter.

### P0 — Parcours applicatif absent ou non démontré
L'inventaire Accounting examiné ne contient pas de contrôleurs dédiés. Aucune route Accounting n'a été identifiée dans les routes web examinées. Les services ne suffisent pas à prouver l'existence d'un parcours utilisateur sécurisé pour configurer les journaux, gérer les périodes, saisir/consulter les écritures, lancer les états et approuver les mappings. À implémenter : contrôleurs, Form Requests, policies/permissions, routes, vues, exports et tests HTTP.

### P1 — Clôture comptable incomplète
`AccountingPeriodService::close()` effectue la transition de statut et enregistre l'acteur/la note, mais le workflow de clôture ne démontre pas encore les contrôles d'inventaire, de rapprochement, de pièces manquantes, de balance finale, de verrouillage de publication et de réouverture contrôlée. La clôture doit devenir un workflow explicite, idempotent et auditable, et non un simple changement de statut.

### P1 — Justificatifs et piste d'audit
Les écritures conservent les identifiants source et les détails des lignes ; cependant, le périmètre inspecté ne montre pas de registre Accounting de pièces justificatives, d'exigence de pièce par type d'opération, ni de workflow de revue/approbation attaché à une pièce. Les exports réglementaires devront tracer chaque montant jusqu'à la ligne de journal et à sa pièce.

### P1 — États PCSC incomplets
Le CPC, bilan et ESG possèdent des composants de calcul et de mapping, mais l'ETIC complet, les annexes spécifiques coopératives, les comparatifs complets des états, la permanence des méthodes et le dossier de clôture ne sont pas démontrés comme implémentés. La matrice des états doit être vérifiée ligne par ligne contre les modèles normal et simplifié du PCSC.

### P1 — Autorisation et isolation
Les services prennent des identifiants de coopérative ; l'autorisation de l'utilisateur courant et la sélection de coopérative doivent être imposées au niveau des contrôleurs/policies. Ne jamais considérer un identifiant de coopérative fourni par le navigateur comme une autorisation. Les mappings approuvés sont protégés au niveau Eloquent, mais les écritures directes SQL/Query Builder peuvent contourner les événements de modèle ; les contraintes DB et les privilèges d'accès doivent compléter cette protection.

### P2 — Gouvernance des mappings
Les registres CPC, bilan et financement sont versionnés et approuvés. Il reste à standardiser les preuves d'approbation, les rôles habilités, les dates d'effet, les révocations/remplacements et l'historique des changements. L'identifiant d'approbateur ne remplace pas une vérification d'autorisation.

### P2 — Tests et validation
Les tests feature/unit présents couvrent une part importante du noyau. Ils doivent être complétés par des tests d'intégration bout en bout, de concurrence, de cloisonnement inter-coopératives, de permissions, de migrations propres, de compatibilité MySQL, de régression et d'exports PDF/Excel. Aucun test local n'a été exécuté par cet audit distant ; les nouveaux tests doivent être exécutés dans Laragon avant de déclarer le lot vert.

## Correction commencée dans ce lot

- Le registre des flux stables impose maintenant les codes PCSC B à H au lieu de codes métier libres.
- B, C et D sont obligatoirement des ressources ; E, F, G et H sont obligatoirement des emplois.
- A est réservé à l'autofinancement issu du calcul CAF/AF et n'est pas accepté comme flux journal ordinaire.
- Le rapport présente l'autofinancement sous la ligne A.
- Les tests du registre, de l'extracteur et du rapport ont été adaptés aux lignes PCSC officielles.
- L'extracteur neutralise maintenant une contrepassation exacte avec son écriture d'origine lorsque les deux sont dans la même période ; une contrepassation dont l'origine est hors période bloque la génération au lieu d'être classée arbitrairement dans le sens opposé.
- Le rapport trie les lignes selon l'ordre réglementaire A à H, y compris lorsque l'autofinancement A est ajouté après l'extraction des flux.
- Les ancres PCRE du registre et de l'extracteur ont été corrigées ; des tests couvrent les codes non PCSC et les directions de flux incompatibles. Le test de remplacement de mapping a également été corrigé pour conserver un libellé unique par rubrique.
- Un registre CAF/AF versionné et approuvé est ajouté, lié à la version du plan comptable, avec validation des comptes postables/validés, des catégories d'opération, des composantes autorisées et de l'immuabilité Eloquent après approbation. La VNC des immobilisations cédées reste hors mapping de comptes et devra venir d'un événement du registre des immobilisations.
- Les sous-rubriques B-H ne sont pas encore modélisées ; cette correction impose les grandes lignes réglementaires, sans prétendre finaliser le tableau.

## Plan d'implémentation du domaine

1. Finaliser les états PCSC : sous-rubriques B-H, registre CAF/AF approuvé, extraction et rapprochements, neutralisations explicites, ETIC, comparatifs et dossier de clôture.
2. Compléter le cycle comptable : brouillons, validation, comptabilisation, contrepassation, pièces justificatives, lettrage/auxiliaires si requis, verrouillage et clôture contrôlée.
3. Construire la couche applicative : routes, contrôleurs, Form Requests, policies, permissions, contexte coopérative, écrans et exports.
4. Durcir la base : contraintes d'intégrité, immutabilité même hors Eloquent, index et tests MySQL/concurrence.
5. Exécuter l'ensemble des tests Accounting et les tests transverses Finance/Treasury ; corriger chaque régression avant le lot suivant.
6. Faire vérifier les états imprimés, les mappings et les règles par un expert-comptable marocain PCSC avant toute revendication de conformité réglementaire.

## Décision

**État : noyau backend avancé, domaine incomplet, PCSC non certifié.** Le lot présent améliore l'alignement des flux du tableau de financement avec les grandes rubriques B-H, mais ne valide pas à lui seul le domaine Accounting dans son ensemble.