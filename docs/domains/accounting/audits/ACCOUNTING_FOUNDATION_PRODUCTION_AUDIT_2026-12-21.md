# Audit de production — fondation comptable MAHLINE

- Date : 21 décembre 2026
- Branche : `feature/Marketplace`
- Dépôt : `areda10/mahline_v1`
- Périmètre de cette tranche : configuration comptable, périodes, écritures, lecture, exports d'écritures, grand livre/balance, immutabilité SQL et dépendances PCSC.
- Méthode : lecture des sources de la branche, migrations, routes, vues, tests et audits réglementaires déjà présents. Aucun environnement Laragon/MySQL local n'est accessible depuis cette revue.

## Verdict exécutif

**NON PRÊT POUR UNE MISE EN PRODUCTION COMPTABLE.**

La fondation d'écritures est avancée : plan versionné, journaux coopératifs, périodes, validation des comptes, écritures équilibrées, idempotence, numérotation, contrepassation, immutabilité des écritures comptabilisées sur MySQL/MariaDB, consultation, filtres, pagination et export CSV détaillé sont présents.

Ce verdict n'invalide pas les fonctions déjà développées. Il distingue le noyau technique de la conformité opérationnelle et réglementaire. Le domaine complet ne peut pas être déclaré prêt tant que les blocages P0/P1 ci-dessous ne sont pas levés, les tests locaux exécutés et les règles PCSC validées par une source officielle et un professionnel compétent.

## Corrections de cette tranche

### 4. Pré-contrôle de clôture des périodes

- Calcul non destructif des écritures brouillon/comptabilisées dans la période.
- Totaux débit/crédit agrégés par devise, sans compensation entre devises.
- Comparaison exacte des décimales en unités monétaires mineures, sous forme de chaînes pour éviter les débordements entiers.
- La clôture appelle elle-même le pré-contrôle dans sa transaction et refuse les anomalies ; le contrôle UI n'est qu'indicatif.
- Diagnostics affichés dans l'espace comptable, avec bouton désactivé en présence de blocages.
- Tests ajoutés pour le caractère non destructif, les devises et le refus de clôture déséquilibrée.

### 1. Consultation des écritures

- Liste coopérative avec filtres journal, période, dates, compte PCSC et état.
- Pagination de 25 éléments et conservation des filtres.
- Consultation du détail avec lignes, auxiliaires, totaux et liens de contrepassation.
- Requêtes de liste et détail contraintes par `cooperative_id`.
- Autorisation contrôlée par `accounting.reports.view`, puis vérification du rôle et du périmètre coopératif.

### 2. Export CSV détaillé

- Export de lignes comptables, pas seulement des totaux d'en-tête : date, journal, numéro, libellé, ligne, compte PCSC, libellé de ligne, auxiliaires, débit, crédit, devise et état.
- Filtres identiques à la consultation ; la sélection d'une écriture par compte conserve toutes ses lignes pour permettre de reconstituer l'écriture complète.
- Traitement par lots de 500 écritures avec chargement des lignes, afin d'éviter de charger l'ensemble du fichier en mémoire.
- Montants exportés depuis les décimaux SQL sans conversion flottante.
- BOM UTF-8, séparateur point-virgule, cache privé/no-store et protection contre l'injection de formules sur les colonnes textuelles.
- Contrôle d'accès identique à la consultation et journalisation de l'acteur, de la coopérative et des filtres.
- Correction de type : `response()->streamDownload()` retourne `Symfony\\Component\\HttpFoundation\\StreamedResponse`, pas `Illuminate\\Http\\StreamedResponse`.

### 3. Tests ajoutés

- Export accessible et contenu filtré par coopérative.
- Refus d'export d'une autre coopérative.
- Vérification du type de contenu et des en-têtes privés.
- Présence des comptes des lignes et des montants.
- Protection contre une formule injectée dans le libellé.
- Les tests doivent encore être exécutés localement dans Laragon ; la revue de code ne vaut pas exécution PHPUnit.

## Contrôles techniques observés

| Domaine | Constat | État |
|---|---|---|
| Équilibre des écritures | Normalisation en centimes entiers, au moins deux lignes, débit/crédit équilibrés | Présent |
| Comptes | Vérification par le plan publié et les dimensions de ligne avant comptabilisation | Présent |
| Idempotence | Clé coopérative + hash de payload, relecture après verrou coopératif | Présent |
| Numérotation | Verrou coopératif et unicité coopérative/journal/numéro | Présent, optimisation à prévoir |
| Contrepassation | Contre-écriture exacte, lien à l'original, unicité DB du lien | Présent |
| Périodes | Pas de chevauchement, blocage à la demande, approbation indépendante, refus motivé, snapshot détaillé SHA-256, historique append-only et immutabilité à la clôture | Implémenté techniquement, tests locaux à exécuter |
| Immutabilité | Hooks Eloquent et triggers MySQL/MariaDB pour écritures et lignes postées | Présent sous réserve du moteur |
| Lecture | Liste, filtres, détail et pagination | Présent |
| Export des écritures | CSV détaillé, filtré, coopérativement cloisonné et journalisé | Implémenté, tests locaux à exécuter |
| Grand livre / balance | Services read-only sur écritures postées, filtrage coopérative/devise | Présent |
| Pièces justificatives | Pas de workflow générique de dépôt, vérification de hash depuis le stockage, revue et liaison obligatoire démontrés ici | Manquant |
| Audit trail immuable | Le log applicatif de l'export n'est pas un registre d'audit inviolable et consultable | Manquant |
| États PCSC | Plusieurs calculateurs/mappings présents, mais couverture réglementaire non validée | Bloquant |
| ETIC / dossier de clôture | Pas démontré comme workflow complet | Manquant |

## Constats et risques à traiter avant production

### P0 — Référentiel PCSC non certifié

Les audits `PCSC_GLOBAL_AUDIT.md` et `PCSC_AUDIT_COMPLET_CLASSES_0_9.md` maintiennent le catalogue au statut non validé : exhaustivité et libellés des classes, modèles normal/simplifié, comptes mouvementables et règles de fonctionnement ne sont pas démontrés à partir d'une annexe officielle authentifiée. Ne pas activer ce catalogue comme référentiel réglementaire de production ni générer des écritures automatiques depuis des mappings candidats.

**Condition de levée :** collation exhaustive à l'annexe officielle complète, versionnement immuable, revue indépendante et validation professionnelle marocaine.

### P0 — États de synthèse non publiables

Les états PCSC et le tableau de financement comportent encore des limites documentées : mappings et extractions à compléter, neutralisations métier, sous-rubriques, ETIC et rapprochements auxiliaires. Le statut provisoire/non certifié doit rester visible ; aucune publication réglementaire ne doit être annoncée.

### P1 — Clôture comptable (workflow à deux acteurs implémenté, dossier encore incomplet)

La clôture suit désormais un workflow maker-checker transactionnel :
- demande par un premier utilisateur avec motif obligatoire ;
- passage à l'état `closure_pending`, qui bloque immédiatement toute nouvelle comptabilisation ;
- approbation ou refus motivé par un autre utilisateur ; l'auto-approbation est rejetée côté service ;
- nouveau pré-contrôle sous verrou coopératif et verrou de période au moment de l'approbation ;
- génération d'un snapshot contenant les écritures postées, leurs lignes, les versions de plan, les liens de contrepassation et les totaux par compte en MAD ;
- calcul d'une empreinte SHA-256 sur une représentation JSON canonique, avec fonction de vérification exposée dans l'espace comptable ;
- journal d'événements dédié (demande, approbation, refus), append-only par triggers MySQL ;
- période clôturée protégée par hooks Eloquent et triggers MySQL contre modification/suppression ;
- refus qui rouvre la période tout en conservant la décision dans l'historique.

Les tests couvrent la séparation demandeur/approbateur, le blocage des écritures pendant l'attente, le refus motivé, la revalidation au moment de l'approbation, le contenu du snapshot, la vérification de son hash et l'immutabilité applicative/SQL sur MySQL.

Limites restantes : ce snapshot fige les écritures et lignes comptables disponibles dans le grand livre ; il ne constitue pas encore un dossier réglementaire PCSC complet. Il manque les rapprochements bancaires et auxiliaires, le contrôle des pièces justificatives, les inventaires, les états PCSC validés, la signature/archivage externe et une procédure exceptionnelle de réouverture à double contrôle. Les triggers SQL d'immutabilité sont spécifiques à MySQL/MariaDB ; les autres moteurs ne bénéficient que des garde-fous applicatifs.

**À implémenter ensuite :** contrôles des rapprochements/pièces/inventaires, états PCSC certifiés, dossier documentaire complet, procédure exceptionnelle de réouverture et exports du dossier de clôture.

### P1 — Pièces justificatives et piste d'audit

Les écritures conservent les références source et les lignes, mais cela ne prouve pas l'existence ni l'intégrité du document source. Les références/hash déclarés des registres d'immobilisations ne remplacent pas un calcul SHA-256 du fichier effectivement stocké.

**À implémenter :** registre documentaire privé, hash calculé côté serveur à l'ingestion, contrôle d'accès, conservation/version, liaison écriture-ligne-document, règles de pièces obligatoires par origine, événements d'audit append-only et consultation des preuves.

### P1 — Export et reporting

L'export CSV détaillé des écritures est ajouté. Les exports formalisés du grand livre et de la balance, ainsi que les états PCSC avec leurs preuves et métadonnées de génération, restent à terminer. Les exports devront indiquer la coopérative, le plan comptable/version, la période, la devise, la date de génération et les filtres.

### P1 — Contrôle des droits et séparation des tâches

Les routes de lecture appliquent `accounting.reports.view` et le contrôleur vérifie le périmètre coopératif. Les workflows de validation des mappings et registres doivent toutefois prouver l'autorisation réelle de l'approbateur, l'interdiction d'auto-approbation lorsque requise et l'historique des décisions. Un identifiant d'approbateur fourni à un service ne constitue pas à lui seul une autorisation.

### P1 — Portabilité et immutabilité

Les triggers de protection des écritures sont créés sur MySQL/MariaDB. Sur un autre moteur, les hooks Eloquent ne protègent pas les écritures SQL/Query Builder directes. Le déploiement doit donc imposer et tester le moteur pris en charge, ou fournir une stratégie équivalente pour chaque moteur supporté. Les privilèges du compte DB de l'application doivent limiter les accès directs.

### P2 — Performance et exploitation

La génération des numéros de journal récupère les numéros existants pour calculer le maximum. Le verrou coopératif et la contrainte unique protègent la concurrence, mais cette lecture croît avec l'historique. Une table de séquences atomique par coopérative/journal sera préférable à grande échelle. Les exports volumineux et rapports devront être testés sur volumes représentatifs et, si nécessaire, exécutés en tâche asynchrone.

## Plan de finalisation — ordre impératif

1. **Terminer la fondation comptable** : tests d'intégration sur MySQL, autorisations négatives pour chaque rôle, exports du grand livre et de la balance, audit trail consultable.
2. **Dossier de clôture** : pré-contrôles, balance, rapprochements, pièces, approbation et verrouillage/réouverture contrôlée.
3. **Pièces justificatives** : stockage privé, hash réel, liaison et règles obligatoires.
4. **États PCSC** : terminer mappings/extracteurs/ETIC/comparatifs sans lever le statut provisoire tant que la source n'est pas validée.
5. **Immobilisations** : historique complet, rapprochement auxiliaire-grand livre et traitement des contrepassations.
6. **Audit final** : tests de concurrence, isolation multi-coop, permissions, migrations à blanc, restauration/backups, volumes, exports et revue réglementaire.

## Validation technique de cette tranche

- Branche modifiée : `feature/Marketplace` uniquement.
- Relecture après modifications : imports, type de retour Symfony, requête coopérative, filtres, export par lots, lignes détaillées, montants décimaux, protection CSV, journalisation et tests : contrôles statiques satisfaits.
- PHPUnit local : **non exécuté par cette revue**.
- CI : à vérifier après exécution du workflow.
- Production : **non autorisée à ce stade** selon les blocages P0/P1 ci-dessus.

