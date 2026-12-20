# Audit d'implémentation — génération CPC depuis la balance générale

- Branche : `feature/Marketplace`
- Composant : `PcscCpcReportService`
- Statut : orchestration technique en lecture seule ; non certifiée réglementairement.

## Flux

1. Appelle `AccountingReportService::trialBalance()` avec la coopérative, la période et la devise demandées.
2. Vérifie que le périmètre retourné correspond exactement à la demande.
3. Bloque si les mouvements de la période ne sont pas équilibrés.
4. Bloque une balance vide ou qui mélange plusieurs versions du plan comptable.
5. Transmet les mouvements de période et les correspondances explicites au mapper CPC, puis au calculateur CPC/classe 8.
6. Retourne les métadonnées de périmètre, de plan comptable et de version de mapping.

## Audit des risques

- **Isolation coopérative / période / devise** : les filtres sont délégués au rapport comptable existant ; le service vérifie aussi les métadonnées de périmètre retournées.
- **Équilibre** : le service exige `is_period_balanced === true`; une valeur absente ou fausse bloque.
- **Version du plan** : plusieurs `chart_version_id` sont refusés pour éviter d'agréger des comptes homonymes provenant de plans différents.
- **Mapping incomplet** : le mapper existant bloque tout compte de classe 6/7 non associé explicitement à une rubrique.
- **Sens naturel** : la nature débit/crédit provient de la balance issue du plan comptable ; elle n'est pas inférée par ce service.
- **Écritures** : aucune écriture, clôture ou mutation n'est créée.

## Limites

- Le mapping versionné peut désormais être résolu depuis le registre persistant via `generateWithApprovedMapping()` ; le service vérifie l'association au `chart_version_id` réellement présent dans le même snapshot de balance, le statut approuvé et le modèle comptable. Le service ne vérifie pas encore le statut de publication du plan : il s'appuie sur le fait que la balance source ne contient que des écritures comptabilisées.
- La balance source est limitée aux écritures comptabilisées et à la devise demandée.
- Le service n'atteste pas que les rubriques choisies correspondent à l'annexe PCSC officielle. Une validation par un expert-comptable marocain reste requise.
- Le service bloque une balance sans compte : aucun CPC vide n'est présenté comme un état valide.

## Tests locaux à exécuter

```bash
php artisan test --filter=PcscCpcReportServiceTest
php artisan test --filter=PcscCpcMappingRegistryTest
php artisan test --filter=PcscCpcAccountMapperTest
php artisan test --filter=PcscCpcCalculatorTest
php artisan test --filter=AccountingReportServiceTest
```

Les tests n'ont pas été exécutés dans l'environnement Laragon depuis cette session.
