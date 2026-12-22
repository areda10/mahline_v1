# MAHLINE — Plan de vérification indépendante et de préparation à la certification PCSC

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Statut : **PLAN DE CONTRÔLE — NON CERTIFIÉ**
- Référentiel réglementaire : arrêté n° 441-01 du 26 février 2001 et annexe « Plan comptable spécifique aux coopératives »
- Périmètre : catalogue PCSC, modèles normal et simplifié, règles de fonctionnement, états de synthèse, moteur de calcul, clôture et preuves d'audit.

## 1. Objet et limites

Ce plan organise les travaux nécessaires pour rendre le domaine Accounting vérifiable, traçable et présentable à une revue indépendante.

Il ne constitue ni une certification délivrée par l'ODCO, ni une opinion d'expert-comptable, ni une attestation de conformité fiscale. MAHLINE ne peut pas s'auto-certifier. Le statut « certifié » ne pourra être utilisé qu'après obtention des preuves externes et signatures des personnes compétentes, dans le périmètre exact de leur mission.

## 2. Références réglementaires primaires

1. Arrêté n° 441-01 du 26 février 2001. Son article premier rend obligatoire le document annexé à l'original de l'arrêté, intitulé « Plan comptable spécifique aux coopératives ». Publication indiquée : Bulletin officiel n° 4888 du 5 avril 2001.
2. Loi n° 112-12 relative aux coopératives, notamment :
   - article 68 : inventaire et établissement des comptes annuels à la clôture, présentation à l'assemblée générale annuelle et dépôt des documents ;
   - article 71 : tenue de la comptabilité conformément au plan comptable des coopératives et responsabilité des dirigeants/gestionnaires.
3. Les textes consolidés et éventuelles modifications applicables à la date de chaque exercice doivent être confirmés par le conseil juridique/comptable chargé de la revue.

Sources institutionnelles de départ :
- ODCO — arrêté n° 441-01 : https://www.odco.gov.ma/download/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives/
- ODCO — PDF de l'arrêté : https://www.odco.gov.ma/wp-content/uploads/2023/09/arrete-n-441-01-relatif-au-plan-comptable-aplicabe-aux-cooperatives.pdf
- ODCO — cadre juridique et loi 112-12 : https://www.odco.gov.ma/service/cadre-juridique/
- Bulletin officiel n° 4888 : https://www.sgg.gov.ma/BO/bo_fr/2001/bo_4888_fr.pdf
- Ministère des Finances — normes adoptées par le CNC : https://www.finances.gov.ma/fr/Nos-metiers/Pages/cnc-normes.aspx

**Limite déjà identifiée :** le PDF institutionnel ODCO consulté permet de vérifier le texte de l'arrêté, mais la copie accessible ne prouve pas à elle seule l'authenticité de l'intégralité de l'annexe PCSC de travail de 302 pages. La copie tierce ou fournie par un utilisateur est une source de collation provisoire, jamais une preuve d'authenticité.

## 3. Conditions d'obtention de la source authentique

Avant d'approuver une ligne de compte ou une règle de fonctionnement :

- demander à l'ODCO ou au Conseil national de la comptabilité une copie intégrale de l'annexe PCSC attachée à l'original de l'arrêté 441-01, ou une attestation écrite confirmant l'identité et l'intégrité du document communiqué ;
- demander que soient identifiés le modèle normal, le modèle simplifié, les titres, annexes, pages et éventuels errata ;
- conserver le courriel/courrier de transmission, le nom et la qualité de l'émetteur, la date de réception et le fichier original en lecture seule ;
- calculer SHA-256 du fichier reçu, conserver le fichier sans recompression et enregistrer ses métadonnées ;
- rapprocher le document reçu du texte publié au Bulletin officiel et documenter chaque différence ;
- si l'administration ne délivre pas de copie certifiée, consigner explicitement cette limite et faire confirmer par écrit la source de référence retenue par l'expert-comptable chargé de la revue. Ne jamais transformer une copie secondaire en « source officielle » par simple présence sur le site d'un tiers.

## 4. Registre de preuves obligatoire

Créer et maintenir un dossier versionné par campagne de vérification :

| Preuve | Contenu minimum | Condition de clôture |
|---|---|---|
| SRC-01 | Arrêté et référence du BO | Référence et version confirmées |
| SRC-02 | Annexe PCSC intégrale | Origine et intégrité établies |
| SRC-03 | Empreinte SHA-256 et métadonnées | Recalcul indépendant identique |
| COL-01 | Transcription ligne par ligne | Chaque occurrence reliée à page et zone |
| COL-02 | Deuxième transcription / contrôle indépendant | Écarts tous arbitrés |
| ANO-01 | Registre des anomalies et doublons | Aucun blocage non arbitré |
| RULE-01 | Règles de fonctionnement Titre V | Toutes les règles pertinentes référencées |
| MAP-01 | Mapping des états et comptes | Approbation comptable signée |
| TEST-01 | Rapport tests automatisés | Suite ciblée et intégration verte |
| TEST-02 | Jeux de données comptables de référence | Résultats attendus validés indépendamment |
| AUD-01 | Rapport de revue indépendante | Réserves closes ou explicitement acceptées |
| REL-01 | Dossier de publication | Version, hash, approbateurs et date |

Chaque preuve porte un identifiant stable, une version, un propriétaire, un horodatage, un SHA-256 si fichier, un statut et les références des preuves parentes.

## 5. Contrôle de la transcription PCSC

Les modèles normal et simplifié sont deux référentiels distincts. Ne jamais combiner leurs comptes ni compléter l'un par analogie avec l'autre.

Pour chaque occurrence de la source, conserver :
- identifiant stable d'occurrence ;
- modèle et titre ;
- code littéral et libellé littéral ;
- classe, parent et niveau tels qu'ils sont établis par la source ;
- page PDF et page imprimée ;
- coordonnées/zone ou capture de preuve ;
- empreinte de la source ;
- statut : à transcrire, transcrit, double-contrôlé, arbitré, validé.

Contrôles bloquants :
1. exhaustivité page par page, y compris titres, notes, tableaux et annexes ;
2. comparaison indépendante de chaque code et libellé ;
3. conservation des doublons source, avec lien entre occurrences ;
4. parent manquant, cycle, niveau ou classe incohérents ;
5. anomalie OCR ou ambiguïté visuelle non résolue ;
6. différence entre Titre IV (nomenclature) et Titre V (fonctionnement) ;
7. distinction entre rubrique, poste, compte principal et compte mouvementable ;
8. distinction entre nomenclature réglementaire et extensions internes MAHLINE.

Aucun code ne doit être corrigé, fusionné, dédupliqué ou renommé silencieusement. Toute décision est consignée, justifiée et approuvée.

## 6. Revue des règles comptables

Un expert-comptable marocain indépendant doit examiner et approuver, au minimum :

- nature et sens normal des comptes, conditions de mouvementabilité ;
- auxiliaires obligatoires et ventilation membres / organismes coopérateurs / tiers ;
- parts sociales, souscriptions, appels, libérations, retraits et remboursements ;
- stocks, inventaire physique, méthode de valorisation et dépréciations ;
- immobilisations, amortissements, cessions et dépréciations ;
- subventions, provisions, charges à payer et produits constatés d'avance ;
- opérations dérogeant au principe d'exclusivisme et états distincts requis ;
- opérations de vente, commissions, marketplace, remboursements, COD et reversements ;
- TVA et autres obligations fiscales, en distinguant règles comptables et règles fiscales ;
- écritures d'inventaire, résultat, réserves, excédents et affectation ;
- report à nouveau, ouverture, clôture et comparatifs.

Toute règle sans référence de source ou sans validation doit rester désactivée pour le posting automatique.

## 7. Vérification des cinq états de synthèse

Chaque état doit avoir un mapping versionné, ligne par ligne, qui référence :
- la ligne/rubrique officielle et sa page source ;
- les comptes et sens de solde inclus/exclus ;
- les règles de signe et de compensation ;
- le modèle normal ou simplifié ;
- les colonnes exercice N et N-1 ;
- les sous-totaux et formules ;
- les ventilations obligatoires ;
- les contrôles de rapprochement ;
- l'approbateur et la date.

États à couvrir : bilan (BL), compte de produits et charges (CPC), état des soldes de gestion (ESG) lorsque requis par le modèle applicable, tableau de financement (TF), état des informations complémentaires (ETIC).

Le modèle simplifié ne doit pas afficher un état absent de son référentiel comme obligatoire. L'applicabilité de chaque état doit être confirmée à partir du PCSC authentifié et du statut de la coopérative.

## 8. Tests comptables de référence

Créer des scénarios de référence avec résultats calculés indépendamment par le professionnel validateur :

- balance équilibrée et balance volontairement déséquilibrée ;
- solde débiteur/créditeur anormal ;
- opérations par catégories coopératives ;
- soldes d'ouverture et comparatifs N/N-1 ;
- immobilisation acquise, amortie, dépréciée et cédée ;
- inventaire de stocks et variation ;
- facture, avoir, paiement partiel, remboursement et encaissement ;
- transfert interne de trésorerie sans produit/charge ;
- subvention, provision, régularisation et opérations de clôture ;
- coopérative avec opérations dérogeant à l'exclusivisme ;
- absence de mapping, mapping ambigu, doublon d'événement et retry ;
- isolation inter-coopératives et droits par rôle ;
- export PDF/CSV et cohérence exacte des montants.

Les tests doivent tourner sur MySQL, moteur cible, et inclure des tests de non-régression. Une assertion de somme débit = somme crédit n'est pas une preuve suffisante de conformité d'un état.

## 9. Contrôles techniques et sécurité de publication

Avant publication du catalogue ou d'un état définitif :

- aucune donnée de candidat/non validé ne peut être activée ;
- une version publiée est immuable et liée au hash de sa source ;
- chaque coopérative et exercice référence exactement un modèle et une version autorisés ;
- chaque compte posté est mouvementable et appartient à la version activée ;
- aucun compte ou mapping n'est inféré par préfixe ;
- les écritures postées et clôtures sont immuables ;
- les opérations sont idempotentes et rapprochables avec leur domaine source ;
- l'accès et les exports respectent le périmètre coopératif ;
- les rapports provisoires sont visuellement distingués des états définitifs ;
- toute génération conserve l'identifiant de version, la date, le périmètre, les paramètres et les preuves de calcul.

## 10. Processus d'approbation et rôles

| Rôle | Responsabilité |
|---|---|
| MAHLINE Engineering | Implémentation, tests, sécurité, reproductibilité et dossier technique |
| Responsable comptable de la coopérative | Confirmation des données, pièces, inventaires et choix autorisés |
| Expert-comptable marocain indépendant | Revue de la transcription, règles, mappings et scénarios ; rapport signé dans le périmètre de mission |
| Conseil juridique/fiscal si nécessaire | Validation des textes, obligations et traitements fiscaux/juridiques |
| ODCO / CNC | Confirmation institutionnelle de la source ou clarification officielle dans le cadre de leurs attributions |

Le développeur ne valide pas seul les règles comptables qu'il a implémentées. Le validateur indépendant ne doit pas être l'auteur unique de la transcription qu'il approuve.

## 11. États de maturité à afficher dans MAHLINE

- **BROUILLON** : contenu en préparation, interdit au posting.
- **TRANSCRIT** : transcription effectuée, non contrôlée.
- **COLLATIONNÉ** : comparé à la source, anomalies ouvertes possibles.
- **REVU_COMPTABLEMENT** : revue professionnelle documentée, réserves éventuelles.
- **APPROUVÉ_POUR_TESTS** : utilisable uniquement dans un environnement de test.
- **VALIDÉ_POUR_PUBLICATION** : tous les contrôles bloquants clos, signatures et preuves présentes.
- **PUBLIÉ** : version immuable, hash enregistré, publication autorisée.
- **RETIRÉ** : version non sélectionnable pour les nouveaux exercices, historique conservé.

Ne pas employer « certifié PCSC » pour un simple statut de publication interne.

## 12. Verdict actuel et critères de levée

**Verdict au moment de la création : NON CERTIFIÉ — NON AUTORISÉ POUR LE POSTING DE PRODUCTION.**

Motifs bloquants connus :
- authentification de l'annexe complète officielle non démontrée ;
- plusieurs CSV sont des candidats partiels ou issus d'une copie secondaire ;
- les modèles normal et simplifié présentent des lacunes/anomalies de transcription à arbitrer ;
- les règles de fonctionnement et les mappings des états ne sont pas intégralement approuvés ;
- la revue indépendante d'un expert-comptable marocain n'est pas produite.

Le statut ne pourra être réévalué qu'avec les preuves SRC-02, COL-01/COL-02, RULE-01, MAP-01, TEST-01/02 et AUD-01 complètes. Toute réserve majeure maintient le verdict NON CERTIFIÉ.

## 13. Dossier à remettre à l'expert-comptable

Préparer un paquet de revue comprenant :
1. arrêté 441-01, BO et annexe authentifiée ;
2. PDF source original, empreinte SHA-256 et preuve d'origine ;
3. CSV/JSON de transcription normal et simplifié ;
4. matrice de collation avec pages et captures ;
5. registre des anomalies, doublons et arbitrages ;
6. règles de fonctionnement et références ;
7. mappings BL/CPC/ESG/TF/ETIC ;
8. architecture du moteur et règles d'imputation ;
9. scénarios de test, jeux de données et résultats ;
10. exports générés et rapprochements ;
11. liste des réserves ouvertes ;
12. formulaire de conclusion et signature du professionnel.

La conclusion de l'expert doit préciser explicitement le périmètre examiné, les textes et versions retenus, les tests réalisés, les réserves, les exclusions et la date. Elle ne doit pas être présentée comme une certification réglementaire de l'ODCO si aucune telle certification n'a été délivrée.
