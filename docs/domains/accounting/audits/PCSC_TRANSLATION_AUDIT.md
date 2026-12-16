# Audit de traduction du PCSC — MAHLINE

- Dépôt : `areda10/mahline_v1`
- Branche : `feature/Marketplace`
- Date : 16 décembre 2026
- Source de référence : `plan-comptable-des-coppératives.pdf`, scan de 302 pages fourni dans la conversation.
- Langue source : français.
- Langues cibles du produit : arabe (`ar`) et anglais (`en`).
- Statut : **TRADUCTION PCSC ABSENTE — AUDIT QUALITÉ NON EXÉCUTABLE À CE STADE**.

## 1. Résultat de l'inspection du dépôt

L'arborescence `lang/fr`, `lang/ar` et `lang/en` contient des fichiers de traduction applicative (finance, catalogue, trésorerie, etc.), mais aucun catalogue de comptes PCSC dédié n'a été trouvé.

Les fichiers `lang/*/finance.php` contrôlés concernent les factures, reçus, commandes et paiements. Ils ne constituent pas la traduction de la nomenclature comptable. Il n'existe donc pas de paire de libellés français/arabe/anglais par code PCSC permettant de faire un contrôle de fidélité, de cohérence terminologique ou de complétude.

**Conclusion importante :** il serait incorrect de déclarer les traductions PCSC « vérifiées » ou « conformes ». Le contrôle révèle une absence de référentiel de traduction, et non une traduction déjà validée.

## 2. Périmètre réglementaire à traduire

Le PCSC de référence présente les classes 1 à 8 dans les modèles normal et simplifié. Les deux modèles doivent rester autonomes : la traduction ne doit ni fusionner leurs comptes, ni ajouter dans le modèle simplifié les subdivisions du modèle normal.

- Classes 1 à 8 : nomenclature PCSC à traduire après collation française.
- Classe 0 : candidate interne non confirmée dans les tableaux PCSC contrôlés ; ne pas la présenter comme classe réglementaire.
- Classe 9 : cadre analytique configurable, non confirmé comme classe PCSC réglementaire ; ne pas la présenter comme nomenclature officielle.

La traduction arabe et anglaise doit être construite à partir des libellés français effectivement validés sur le PDF, jamais à partir d'une traduction automatique d'une transcription candidate incertaine.

## 3. Contrôles obligatoires pour chaque libellé

Chaque ligne de traduction doit être auditée selon les critères suivants :

1. Même sens comptable que le libellé français source.
2. Distinction correcte entre actif, passif, charge, produit, résultat, réserve, provision, amortissement et dépréciation.
3. Distinction explicite entre membre/coopérateur, organisme coopérateur, tiers et client/fournisseur lorsque le contexte PCSC l'exige.
4. Conservation du degré de précision du libellé : ne pas élargir un compte spécialisé en terme générique.
5. Terminologie uniforme entre comptes parents, comptes enfants, écrans, journaux et états.
6. Conservation des codes, numéros, signes, variables et références légales sans traduction ni altération.
7. Arabe comptable professionnel, formulation naturelle et prise en charge RTL.
8. Anglais comptable professionnel, sans calque littéral qui change le sens.
9. Relecture bilingue indépendante et statut de validation traçable.

## 4. Modèle de données recommandé

Créer un catalogue distinct des fichiers de traduction d'interface, avec au minimum :

| Champ | Règle |
|---|---|
| `catalog_version` | Version du PCSC source |
| `model` | `normal` ou `simplified` |
| `code` | Code source exact, chaîne de caractères |
| `label_fr_source` | Libellé français fidèle au PDF |
| `label_ar` | Proposition arabe ou valeur nulle |
| `label_en` | Proposition anglaise ou valeur nulle |
| `source_page` | Page imprimée du PDF |
| `translation_status_ar` | `missing`, `draft`, `reviewed`, `approved` |
| `translation_status_en` | `missing`, `draft`, `reviewed`, `approved` |
| `translator_note` | Justification des choix terminologiques |
| `reviewer_note` | Résultat de la relecture |

Ne pas écraser le libellé français officiel par une traduction. Les traductions sont des libellés d'affichage associés à un code immuable. Une traduction non relue ne doit pas être affichée comme libellé réglementaire validé.

## 5. Terminologie sensible à contrôler

Les termes suivants ne doivent pas être traduits de façon interchangeable :

- `Réserve` ≠ `Provision`.
- `Amortissement` ≠ `Dépréciation`.
- `Excédent` / `Déficit` ≠ bénéfice / perte commerciale sans examen du contexte coopératif.
- `Parts sociales` ≠ actions.
- `Organisme coopérateur` ≠ membre individuel.
- `Compte de liaison` ≠ compte bancaire.
- `Écart de conversion` ≠ différence de caisse.
- `Produits` au sens comptable ≠ produits/articles vendus.
- `Charges` comptables ≠ dépenses au sens courant uniquement.

Les équivalents arabes et anglais doivent être consignés dans un glossaire approuvé, puis réutilisés de façon identique dans les classes 1 à 8.

## 6. Anomalies source qui bloquent aussi la traduction

Les anomalies ci-dessous doivent être résolues ou conservées explicitement comme ambiguïtés avant d'approuver les traductions des comptes concernés :

- Classe 1 simplifiée : code 1169 imprimé deux fois avec deux libellés différents (excédents et déficits).
- Classe 1 : divergence de référence 1158 au Titre IV / 1155 au Titre V.
- Classe 2 : libellé du compte 24813 à relire sur la page source.
- Classe 3 simplifiée : lecture du nœud 348 face aux subdivisions 347x à confirmer.
- Classe 6 normal : alignement CSV réparé, mais cette réparation structurelle ne certifie pas les libellés ligne par ligne.
- Classes 2 à 8 : les règles du Titre V doivent être reliées aux comptes exacts avant d'approuver les notes explicatives traduites.

Ne pas choisir arbitrairement un code pour rendre la traduction « cohérente ».

## 7. Verdict et conditions de sortie

| Domaine | Résultat |
|---|---|
| Présence d'un catalogue PCSC français dédié et versionné | À établir / collationner |
| Catalogue de traduction arabe PCSC | Absent |
| Catalogue de traduction anglaise PCSC | Absent |
| Cohérence des traductions par code | Non évaluable |
| Glossaire comptable PCSC trilingue | À créer |
| Validation bilingue indépendante | Non effectuée |
| Autorisation d'affichage comme nomenclature officielle | Refusée à ce stade |

**Verdict : NON VALIDÉ.** Le dépôt ne contient pas actuellement les traductions des comptes PCSC en arabe et en anglais. Les traductions d'interface existantes ne peuvent pas servir de preuve.

Ordre recommandé : finaliser la collation française des classes 1 à 8 sur les deux modèles, créer le glossaire trilingue, produire les traductions par code, effectuer une revue comptable et linguistique indépendante, puis ajouter des tests garantissant l'identité des codes et la complétude des clés de traduction. Les classes 0 et 9 restent hors nomenclature PCSC réglementaire tant que leur statut n'est pas établi.
