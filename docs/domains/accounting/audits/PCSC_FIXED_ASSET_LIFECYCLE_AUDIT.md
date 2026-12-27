# Audit du cycle de vie des immobilisations PCSC — état et plan de sécurisation

## État constaté sur `feature/Marketplace`

Le composant disponible est `PcscFixedAssetDisposalRegistry`, adossé à `accounting_fixed_asset_disposals`. Il permet de saisir une sortie, calculer la VNC à partir des montants fournis et vérifier l’écriture de sortie liée. Il ne constitue pas un registre historique de l’immobilisation.

## Risque métier majeur

Le service vérifie la cohérence arithmétique de la sortie (coût brut crédité en classe 2, amortissements cumulés débités en classe 28, dépréciations cumulées débitées en classe 29), mais il ne démontre pas que ces soldes sont les soldes historiques réels de l'actif à la date de cession. Une saisie manuelle peut être arithmétiquement correcte sans être soutenue par le grand livre historique.

Le rapport PCSC ne doit donc pas être présenté comme certifié ou prêt à publication. Le flag `publication_ready=false` et le statut `provisional_not_certified` sont à conserver.

## Première tranche codée : registre des acquisitions

Le registre `PcscFixedAssetAcquisitionRegistry` et la table `accounting_fixed_asset_acquisitions` sont ajoutés. Une acquisition exige une référence d’actif unique par coopérative, date, coût positif, compte classe 2 explicite, écriture postée de même coopérative et date, débit exact du compte immobilisation, compte validé/postable dans le plan comptable, preuve et hash SHA-256 référencés. La résolution ne retourne que les acquisitions approuvées ; l’approbation revalide l’écriture et les métadonnées. Les modèles empêchent les modifications/suppressions Eloquent après approbation.

Le registre de cession exige maintenant une acquisition approuvée correspondant à la même référence, au coût brut, au compte d’immobilisation et à une date d’acquisition antérieure ou égale à la cession. Le test de cession prépare donc désormais une acquisition comptabilisée et approuvée avant la sortie.

## Prochaine tranche de développement : registre historique

Avant d'automatiser davantage la VNC, construire une source de vérité par actif, avec événements append-only :

1. **Acquisition** : référence unique coopérative/actif, date, coût brut, compte classe 2 explicitement sélectionné, écriture comptabilisée correspondante, pièce justificative référencée et hash.
2. **Amortissement** : période, méthode/durée/taux paramétrés et validés, montant calculé en centimes entiers, compte de charge classe 6 et compte de cumul classe 28, écriture comptabilisée correspondante. Pas de double génération sur une même période/actif.
3. **Dépréciation et reprise** : événements explicites, bornes sur la valeur nette, comptes validés classe 29 et compte de résultat approprié, écriture comptabilisée liée.
4. **Cession** : interdire la sortie si l'actif n'est pas acquis et actif ; recalculer le coût brut, amortissements et dépréciations à partir des événements approuvés jusqu'à la date de cession ; rapprocher les montants de l'écriture de sortie ; marquer l'actif comme cédé et bloquer les événements postérieurs.
5. **Contrepassations** : tracer les liens aux écritures d'origine, neutraliser correctement les événements annulés et recalculer l'état historique à la date du rapport.
6. **Contrôle du grand livre** : rapprocher, par coopérative, plan comptable, compte et date, le registre auxiliaire des soldes classes 2/28/29. Toute différence doit bloquer la VNC automatique plutôt que produire un chiffre estimé.
7. **Sécurité et preuves** : policies/permissions d'approbation, vérification du document et de son SHA-256 depuis le stockage réel, audit trail, protection DB contre les modifications directes, séparation saisisseur/approbateur.
8. **Tests** : isolation multi-coop, dates antérieures/postérieures, doublons, montants hors bornes, écritures non postées ou annulées, changement de plan comptable, amortissement après cession, cession double, reversal dans/hors période, écart grand livre/registres, immuabilité approuvée et concurrence/idempotence.

## Conditions de validation

- Aucune VNC issue de valeurs arbitraires saisies par l'appelant dans le chemin automatisé.
- Toutes les données proviennent d'événements approuvés liés à des écritures postées.
- Le solde auxiliaire et le grand livre sont rapprochés à la date de coupe.
- Un actif ne peut être cédé qu'une fois, et aucun amortissement ne peut être enregistré après sa sortie.
- Le rapport reste explicitement provisoire jusqu'à revue métier/réglementaire et validation des pièces.

## Audit du code actuel — limites à ne pas masquer

- Le registre de cession ne vérifie pas la preuve d'acquisition d'origine.
- Les amortissements/dépréciations cumulés sont des valeurs déclarées, pas un agrégat du registre historique.
- La référence et l'empreinte documentaire sont conservées mais le fichier réel n'est pas téléchargé ni hashé par le service.
- La validation par ULID n'est pas encore reliée à une policy.
- Les hooks Eloquent ne protègent pas contre SQL/Query Builder direct.
- Les règles de classe de compte sont partiellement basées sur le préfixe ; la validation comptable doit rester liée au plan publié et aux mappings explicites.
- Le cycle acquisition, amortissement, dépréciation/reprise, sortie et rapprochement auxiliaire-grand livre reste à compléter et à tester.

## Audit complémentaire — acquisition et cession

- L'acquisition vérifie le débit exact du compte d'immobilisation dans une écriture postée et l'approbation revalide ce lien. La preuve reste une référence + empreinte déclarative, non vérifiée depuis le fichier stocké.
- La cession est désormais liée à une acquisition approuvée, mais elle ne recalculait pas encore les amortissements/dépréciations à partir d'événements historiques. Le coût et les cumuls restent des entrées à rapprocher.
- Les approbations sont des contrôles de service et hooks Eloquent : aucune garantie contre un accès SQL/Query Builder privilégié. Les identifiants ULID d'acteur ne prouvent pas l'autorisation applicative.
- Les préfixes classe 2/28/29 sont des validations métier additionnelles, pas un remplacement de la validation du compte dans la version publiée du plan comptable.
- L'approbation d'une cession ne doit pas être considérée comme un état de sortie fiable tant que la source historique complète et le rapprochement GL ne sont pas en place.

## Tranche suivante ajoutée : registre d'événements d'amortissement

La migration `2026_12_20_000010_create_accounting_fixed_asset_depreciation_events_table.php`, le modèle `AccountingFixedAssetDepreciationEvent` et le service `PcscFixedAssetDepreciationRegistry` ajoutent un événement lié à un actif acquis et approuvé, à une période et à une écriture postée.

Contrôles intégrés :
- Coopérative et référence liées à une acquisition approuvée ; période débutant au plus tôt à la date d'acquisition.
- Pas d'amortissement sur une période incluant ou suivant une cession approuvée.
- Montant positif, montant cumulé approuvé plafonné au coût brut.
- Compte de charge classe 6 et cumul classe 28, validés/postables dans le plan de l'écriture.
- Écriture postée même coopérative, datée à la fin de période, débit exact de la charge et crédit exact du cumul.
- Preuve référencée et empreinte SHA-256 au format, saisisseur/approbateur ULID, approbation séparée, immuabilité Eloquent.
- Résolution des seuls événements approuvés dans la période de rapport.

Cette tranche **ne calcule pas encore** l'annuité légale : méthode, durée, date de mise en service, valeur résiduelle, prorata temporis et règles de PCSC restent à définir explicitement et à valider. Elle ne remplace pas le rapprochement auxiliaire-grand livre. La cession doit encore consommer l'historique approuvé plutôt que des cumuls manuels.

## Revue de code après tests cession/amortissement (20-12-2026)

### Correction de fixture cession
Le scénario de test qui altérait le crédit du compte d'immobilisation créait auparavant une écriture non équilibrée. La ligne de contrepartie a été ajustée à 2 999,99 DH lorsque le crédit d'immobilisation est de 9 999,99 DH, afin que le total débit/crédit soit équilibré et que l'erreur attendue porte uniquement sur le montant du compte d'actif. Le service reste strict : le crédit du compte d'actif doit correspondre au coût brut enregistré.

### Défauts repérés et correction du registre amortissement
- Un amortissement pouvait être approuvé alors qu'une cession de l'actif avait été approuvée entre la création du brouillon et son approbation. L'approbation recontrôle désormais la cession et refuse une période se terminant à la date de cession ou après.
- Deux périodes d'amortissement approuvées pouvaient se chevaucher tout en ayant des dates de fin différentes. Le service vérifie maintenant le chevauchement avec les événements approuvés à la création et à l'approbation.
- La validation est sérialisée via verrouillage de l'acquisition en transaction pour limiter les courses concurrentes sur un actif existant.

### Limites et risques encore ouverts
- Aucun calcul d'amortissement statutaire n'est implémenté : durée, méthode, prorata temporis, date de mise en service, valeur résiduelle et règles PCSC doivent être explicitement spécifiés.
- L'approbation du registre amortissement revalide encore surtout le statut et la date de l'écriture ; elle ne refait pas le contrôle intégral des lignes de journal. À compléter pour une défense en profondeur.
- Les montants cumulés sont plafonnés au coût brut, mais l'amortissement devrait aussi être plafonné à la valeur amortissable nette de la dépréciation et valeur résiduelle documentées.
- Les preuves restent des références et empreintes déclaratives, sans vérification de contenu stocké.
- Les contrôles d'approbation sont au niveau service/modèle, pas des permissions utilisateur, et les hooks Eloquent ne couvrent pas les accès SQL directs.
- Les registres acquisition/amortissement/cession ne sont pas encore rapprochés automatiquement des soldes du grand livre par compte et par actif.
- La cession peut encore être enregistrée plus d'une fois pour une même référence d'actif ; un verrou d'état/contrainte unique de cession approuvée reste à ajouter.
- Les événements sont liés par coopérative + référence et écriture ; une FK vers coopérative ou une contrainte de cohérence inter-table dédiée reste à envisager selon le schéma ULID de la coopérative.

### Validation
Les fichiers ont été revus depuis la branche GitHub. PHPUnit et migrations ne sont pas exécutés par cette revue distante ; les tests locaux restent la validation de runtime.

## Rapprochement des registres approuvés et écritures comptables

Ajout du service read-only `PcscFixedAssetLedgerReconciliationService`. Il examine les acquisitions, amortissements et cessions approuvés d'une coopérative et vérifie que leurs écritures liées sont encore postées, de la même coopérative, à la date prévue et portent les montants/comptes attendus. Il renvoie `reconciled` ou `discrepancies_found` avec les références de registre concernées ; il ne modifie aucune écriture.

Test ajouté dans `PcscFixedAssetDepreciationRegistryTest` pour acquisition + amortissement approuvés et écriture postée.

**Limite importante :** ce contrôle rapproche chaque pièce de son écriture d'origine, mais ne prétend pas rapprocher l'ensemble des soldes du Grand Livre classe 2/28/29. Ce rapprochement global par compte nécessitera un lien fiable entre chaque ligne et la référence d'immobilisation, et une gestion explicite des sorties, reclassements, dépréciations et soldes d'ouverture. Les montants hors format déclenchent une erreur. Tests non exécutés à distance.

## Audit complémentaire — prévention des doubles sorties (20-12-2026)

L'approbation d'une sortie revalide maintenant l'acquisition approuvée liée (référence, date antérieure ou égale, compte classe 2 et coût brut) ainsi que l'écriture postée. Elle refuse aussi une seconde sortie approuvée pour le même actif. L'acquisition est verrouillée en transaction avant le contrôle d'unicité afin de sérialiser les approbations concurrentes utilisant le registre comme point de verrouillage.

Test ajouté : deux brouillons de sortie du même actif sont préparés, le premier est approuvé, et l'approbation du second doit échouer. Le verrou applicatif ne remplace pas une contrainte DB unique conditionnelle (non portable entre moteurs SQL) ni la protection contre les modifications directes SQL ; l'accès privilégié DB reste à sécuriser séparément.

Validation locale requise :
`php artisan test --filter=PcscFixedAssetDisposalRegistryTest`

### Correctif après exécution du test — unicité au niveau du brouillon

Le test a révélé que la migration impose déjà une clé unique sur `(cooperative_id, asset_reference)`, quel que soit le statut. Deux brouillons ne peuvent donc pas coexister : l'exception SQL observée était la contrainte métier correctement appliquée par MySQL, mais remontée sous une forme technique.

Le service vérifie désormais l'existence d'un enregistrement avant insertion et renvoie une `InvalidArgumentException` explicite. Le test couvre donc la règle réellement imposée par le schéma : un seul enregistrement de cession par immobilisation, dès la création du brouillon. La vérification lors de l'approbation est conservée comme défense supplémentaire. La clé unique en base reste l'arbitre final en cas de concurrence.


## Revue complémentaire — approbation des amortissements et tests de rapprochement

L'audit a relevé que la création d'un brouillon d'amortissement vérifiait précisément les lignes du journal, mais que l'approbation ne répétait pas ce contrôle. Le service a été renforcé : à l'approbation, il revalide désormais la période par rapport à l'acquisition, les comptes classe 6/28, leur statut validé/postable dans le plan du journal, ainsi que les totaux débit/crédit exacts des lignes du journal posté. Cela protège contre une divergence introduite entre la création et l'approbation du brouillon.

Deux scénarios de test de rapprochement sont maintenant ajoutés :
- acquisition + amortissement approuvés rapprochés à leurs écritures postées ;
- acquisition + sortie approuvées rapprochées à leurs écritures postées.

Ces tests sont ajoutés au dépôt, mais doivent encore être exécutés dans l'environnement local Windows/Laragon. Ils ne constituent pas une preuve d'exécution réussie tant que le résultat PHPUnit local n'a pas été confirmé.

Le rapprochement reste volontairement un contrôle pièce-vers-écriture. Il ne calcule pas encore un solde auxiliaire complet par actif ni ne certifie les soldes globaux du grand livre.


## Audit complémentaire — cohérence du rapprochement et détection d'écarts

Le service de rapprochement des registres approuvés exécute désormais ses lectures dans une transaction afin de réduire le risque d'un rapport incohérent si des écritures ou registres changent pendant l'analyse. Les trois familles de registres sont parcourues dans un ordre déterministe par identifiant.

Un test négatif a été ajouté : il altère volontairement le coût enregistré d'une acquisition approuvée par un chemin de modification direct, puis vérifie que le rapprochement retourne `discrepancies_found` et identifie l'acquisition fautive. Ce scénario complète le test de rapprochement nominal.

À noter : ce service est un outil d'intégrité du lien registre-vers-écriture. Il ne doit pas être présenté comme une certification comptable ou un rapprochement intégral des soldes du Grand Livre. Le calcul des soldes de classe et la traçabilité analytique par actif restent des travaux distincts.


## Tranche de calcul ajoutée — amortissement linéaire explicite

Le service pur `PcscFixedAssetDepreciationCalculator` calcule un échéancier prévisionnel en centimes entiers à partir de paramètres fournis explicitement : coût, valeur résiduelle, durée en années, date de mise en service et date de calcul. Il applique une méthode linéaire, des périodes annuelles d'anniversaire, un prorata temporis au nombre réel de jours de la période, un arrondi au centime et absorbe le reliquat d'arrondi sur la dernière année complète. Les anniversaires du 29 février sont ramenés au dernier jour de février lorsque l'année cible n'est pas bissextile.

**Limites à conserver :**
- Ce calculateur est un outil de simulation/prévision, non une décision sur la durée, le taux ou la méthode réglementaire applicable à une immobilisation.
- Il n'est pas encore intégré au formulaire d'amortissement ni au registre d'approbation ; le montant enregistré reste contrôlé contre l'écriture comptable postée.
- Il ne génère aucune écriture et ne modifie aucun registre.
- Il ne prend pas encore en compte une dépréciation, une reprise, une réévaluation, une composante, une cession en cours d'exercice ou une règle fiscale/statutaire particulière.
- La politique comptable applicable (méthodes autorisées, date de départ, convention de prorata, valeur résiduelle et durées par catégorie) doit être formellement définie et validée avant toute automatisation comptabilisée.

Tests unitaires ajoutés pour la valeur résiduelle, les années complètes, le prorata, l'année bissextile, l'anniversaire du 29 février, l'arrondi du dernier exercice et les entrées invalides. Exécution locale PHPUnit encore requise.


## Comparaison indicative du simulateur avec les événements approuvés (21-12-2026)

Le simulateur de la page de création d'amortissement affiche maintenant, en lecture seule, les événements auxiliaires approuvés pour l'actif et la coopérative sélectionnés, à la date d'arrêté :
- total et nombre d'amortissements approuvés dont la fin de période est antérieure ou égale à la date d'arrêté ;
- total et nombre de dépréciations approuvées à cette date ;
- écart entre le cumul théorique du simulateur et les amortissements auxiliaires approuvés ;
- VNC auxiliaire indicative calculée comme coût d'acquisition approuvé moins amortissements et dépréciations approuvés.

Les brouillons et événements postérieurs à la date d'arrêté sont exclus. Les montants sont agrégés en centimes entiers et la simulation ne crée ni ne modifie aucun événement ou écriture.

**Limites à conserver :** cette comparaison n'est pas un rapprochement du grand livre. Elle ne traite pas encore les reprises, réévaluations, composants, contrepassations ni mouvements partiellement couverts par une période se terminant après la date d'arrêté. Elle ne détermine pas non plus la politique PCSC applicable et ne doit pas être utilisée comme calcul certifié de VNC. Une VNC auxiliaire négative déclenche un avertissement visible, mais n'est pas corrigée automatiquement.

Le test d'espace de travail vérifie l'affichage de cette comparaison pour un actif sans événement approuvé. Les scénarios avec mouvements réels, événements hors date, isolation coopérative et valeurs négatives doivent être ajoutés/validés par exécution PHPUnit locale. La revue distante ne constitue pas une preuve d'exécution des tests.

## Correctif V1 — rapprochement des montants de cession (27-12-2026)

Le registre de cession contrôle maintenant les montants des écritures liées aux conditions financières, aux trois étapes du cycle (création du brouillon, modification des conditions et approbation) :

- **Prix de cession et TVA** : les totaux débit et crédit de l'écriture de vente doivent chacun être égaux au prix hors TVA déclaré augmenté de la TVA déclarée.
- **Frais de cession** : lorsqu'ils sont non nuls, les totaux débit et crédit de l'écriture de frais doivent chacun correspondre exactement aux frais déclarés.
- Les contrôles utilisent les lignes réellement postées, les montants sont comparés en centimes entiers et les écritures doivent rester distinctes de l'écriture de sortie de l'immobilisation.
- Les écritures liées doivent toujours être postées, appartenir à la même coopérative et être datées du jour de la cession.
- Deux tests négatifs couvrent un montant de vente/TVA et un montant de frais différents des montants déclarés.

**Limite V1 explicite :** ce correctif certifie le rapprochement des totaux d'écritures, pas l'affectation comptable de chaque ligne. Il ne déduit aucun numéro PCSC et ne prouve pas encore, ligne par ligne, que le débit correspond au compte de créance, que le crédit correspond au produit de cession, que la TVA est portée au compte de TVA à reverser, ou que les frais et leur règlement utilisent les comptes attendus. Ces rôles nécessitent un mapping B3 explicite, approuvé et lié à la version du plan comptable de la coopérative. Tant que ce mapping et le rapprochement ligne-par-ligne ne sont pas implémentés, B3 reste provisoire et non certifié.

Tests ajoutés dans `PcscFixedAssetDisposalRegistryTest`. L'exécution PHPUnit, Pint et la suite Accounting doit être confirmée dans l'environnement local ; la revue GitHub ne constitue pas une preuve d'exécution.

## Mapping PCSC V1 des cinq rôles comptables de cession (27-12-2026)

Un registre `PcscFixedAssetDisposalAccountMappingRegistry` et son modèle versionnent désormais les cinq comptes par version publiée du plan comptable :

1. Créance sur cession : compte de la famille PCSC 3481, au débit pour le montant TTC.
2. Produit de cession : compte de la famille 7512, 7513 ou 7514, au crédit pour le prix HT. Le compte précis est choisi dans le plan publié de la coopérative ; il n'est pas déduit automatiquement d'un code d'immobilisation non arbitré.
3. TVA à reverser : compte de la famille 4455, au crédit pour la TVA déclarée.
4. Frais de cession : compte de charge classe 6 validé et postable, au débit pour le montant des frais. Le compte doit être choisi selon la nature réelle des frais ; le code de test 6999 est uniquement synthétique et n'est pas une recommandation PCSC.
5. Règlement des frais : compte de trésorerie classe 5 validé et postable, au crédit pour le montant réglé.

Le mapping est lié à une version publiée du plan, créé en brouillon puis approuvé avec un acteur et une preuve. Les cinq comptes doivent être validés/postables dans cette version et distincts. Une fois approuvé, le mapping est immuable.

Le registre de cession exige ce mapping dès qu'un prix de cession est renseigné. À la création, à la modification des conditions et à l'approbation, les lignes postées sont contrôlées individuellement : compte de créance = débit TTC ; produit = crédit HT ; TVA = crédit TVA ; frais = débit frais ; règlement = crédit frais. Les écritures de vente et de frais doivent utiliser la même version de plan que le mapping, être postées, de la même coopérative et à la date de cession. Les totaux débit/crédit restent contrôlés en défense supplémentaire.

**Distinction importante :** les comptes 6512/6513/6514 mentionnés par l'analyse PCSC comme valeur nette comptable des immobilisations cédées ne sont pas utilisés par défaut comme compte des frais externes de cession. Le compte de frais est une sélection distincte en classe 6. Le mapping de la valeur nette comptable et la sortie des classes 2/28/29 restent dans l'écriture de sortie d'actif.

Les tests couvrent la validation d'une famille de compte invalide, les comptes non mappés, les montants incohérents et le scénario nominal avec approbation. L'exécution PHPUnit, Pint et la migration MySQL reste à confirmer localement ; le dépôt distant ne fournit pas une preuve d'exécution.

### Mise à disposition dans l’espace de travail

Le workspace des immobilisations expose maintenant la configuration du mapping : sélection des cinq comptes depuis le plan publié de la coopérative, création d'un brouillon, approbation indépendante, liste des versions approuvées et sélection du mapping lors de la saisie ou de la mise à jour des conditions financières. Les routes de création et d'approbation utilisent les permissions existantes `accounting.fixed_assets.disposal.create` et `accounting.fixed_assets.disposal.approve`. Le mapping est lié à la version du plan comptable des écritures de vente et de frais ; toute divergence de version bloque la validation.

Le compte de charge de frais est volontairement sélectionné dans la classe 6 plutôt que fixé à 6512 : le compte 6512/6513/6514 est utilisé pour la VNC de l'actif cédé selon la documentation fonctionnelle source, et ne doit pas être confondu automatiquement avec des honoraires, commissions, frais de publicité, frais juridiques ou autres frais externes. Le choix précis doit correspondre à la nature de la dépense et au plan validé.

**Statut d'exécution :** code, migrations, routes, contrôles de service et tests sont enregistrés sur `feature/Marketplace`. Aucun test PHP, migration MySQL ou Pint n'a encore été exécuté dans l'environnement Laragon depuis ces changements ; ne pas considérer la tranche comme certifiée avant les résultats locaux.

### Séparation modèle normal / modèle simplifié

Le contrôle du produit de cession tient compte du modèle du plan publié : pour le modèle normal, le compte doit appartenir aux familles 7512/7513/7514 décrites dans l'audit fonctionnel source ; pour le modèle simplifié, le compte doit être un compte postable de la famille 75 sélectionné explicitement et approuvé dans le mapping propre à cette version. Aucun sous-compte simplifié non collationné n'est prérempli ou inventé. Cette séparation évite de réutiliser automatiquement les comptes détaillés du modèle normal dans le modèle simplifié.

### Limite V1 sur les frais de cession

Le couple frais/règlement vérifie le même montant au débit du compte de charge et au crédit du compte de trésorerie. Cette écriture V1 couvre donc uniquement les frais réglés sans TVA récupérable distincte ni retenue à la source. Les factures avec TVA récupérable, retenue ou dette fournisseur à régler ultérieurement doivent rester dans le circuit Achats/TVA/Fournisseurs et ne doivent pas être présentées comme un règlement direct de frais par ce mapping.
