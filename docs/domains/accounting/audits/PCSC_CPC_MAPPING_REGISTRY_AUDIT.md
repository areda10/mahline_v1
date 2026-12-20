# Audit — registre persistant des mappings PCSC/CPC

## Portée

Le registre conserve des versions de mappings CPC rattachées à une version publiée et validée du plan comptable. Il distingue les brouillons des versions approuvées et interdit la modification d'une version approuvée.

## Modèle de données

- `accounting_pcsc_cpc_mapping_sets` : plan comptable, code de version, statut, source, empreinte SHA-256, créateur, approbateur, date et preuve d'approbation.
- `accounting_pcsc_cpc_mappings` : correspondance compte → rubrique, unicité par version et compte.
- Les anciennes versions sont conservées ; une correction doit créer une nouvelle version, jamais modifier une version approuvée.

## Règles appliquées

- Création uniquement sur un plan comptable publié et validé.
- Chaque compte référencé doit appartenir à ce plan, être validé et être imputable.
- Rubrique strictement contrôlée et cohérente avec la famille de compte ; la rubrique fiscale est limitée à la famille 670 (pas à toute la classe 67).
- Doublons interdits.
- Approbation bloquée tant qu'un compte imputable de classe 6/7 du plan n'est pas mappé.
- Approbation exige un identifiant ULID d'approbateur et une preuve.
- Les mappings sont revalidés au moment de l'approbation ; une évolution d'un compte du plan entre le brouillon et l'approbation ne passe pas inaperçue.
- Les modèles Eloquent bloquent modification et suppression des versions approuvées ainsi que de leurs lignes.
- Lecture CPC possible uniquement avec un identifiant de mapping approuvé et la même version du plan.

## Limites / points à auditer ensuite

- Les identifiants `created_by` / `approved_by` sont des ULID d'acteurs applicatifs, mais les contraintes FK vers la table utilisateur ne sont pas imposées ici pour ne pas présumer du modèle d'identité exact.
- La séparation des rôles et permissions autorisés à approuver doit être ajoutée à la couche HTTP/Policy avant exposition UI.
- Les rubriques restent une taxonomie technique explicite, à valider contre l'annexe PCSC officielle par un expert-comptable marocain.
- Le service conserve la preuve d'approbation mais ne vérifie pas cryptographiquement un document externe ; le SHA-256 source est facultatif sur les brouillons.
- Les états historiques déjà générés doivent conserver l'identifiant de mapping approuvé utilisé ; la persistance des snapshots de rapports est une étape ultérieure.
- Les hooks d'immutabilité sont applicatifs (Eloquent) : une écriture SQL directe ou un Query Builder contournant les modèles peut les contourner. Une protection au niveau base/permissions SQL reste un durcissement futur.
- L'approbateur ULID n'est pas encore relié par FK à la table d'identité et l'autorisation métier d'approuver doit être contrôlée par Policy/permissions.

## Tests

```bash
php artisan test --filter=PcscCpcMappingRegistryTest
php artisan test --filter=PcscCpcCalculatorTest
php artisan test --filter=PcscCpcReportServiceTest
php artisan test --filter=PcscCpcAccountMapperTest
```
