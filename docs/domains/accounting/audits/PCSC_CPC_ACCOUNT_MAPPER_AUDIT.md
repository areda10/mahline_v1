# Audit d'implémentation — mapping des comptes vers le CPC PCSC

- Branche : `feature/Marketplace`
- Composant : `PcscCpcAccountMapper`
- Statut : couche technique d'agrégation explicite ; aucun mapping réglementaire réel n'est livré ni présumé validé.

## Fonctionnement

Le service reçoit :
1. un identifiant de version de mapping ;
2. les soldes de balance par compte, avec mouvements débit/crédit de la période (`period_debit`, `period_credit`) et sens normal issus du plan comptable validé ;
3. une liste de correspondances exactes `account_code -> rubric`.

Il agrège les mouvements nets de la période selon le sens normal du compte et renvoie les rubriques agrégées utilisables par `PcscCpcCalculator` et `PcscResultCalculator`. `PcscCpcCalculator::calculateFromTrialBalance()` orchestre désormais les deux étapes et retourne la version du mapping ainsi que les codes effectivement pris en compte.

## Contrôles et audit

- Aucun mapping par préfixe ou par heuristique : la correspondance reste toujours une ligne explicite `account_code -> rubric`. Le contrôle de famille vérifie seulement qu'une correspondance déclarée ne relie pas, par exemple, un compte 71 à une rubrique 73.
- Les rubriques techniques admises couvrent les agrégats 71/61, 73/63, 75/65, 670 et les deux sous-rubriques explicites 711/611 de la marge 8110.
- Un compte ne peut être associé qu'à une seule rubrique dans une version donnée.
- La famille du code est contrôlée contre la rubrique déclarée (71, 61, 73, 63, 75, 65 ou 67) ; ce contrôle ne crée aucune correspondance.
- Les doublons de comptes dans la balance sont rejetés.
- Tout compte de classe 6 ou 7 non mappé bloque l'agrégation : aucun montant pertinent n'est silencieusement écarté.
- Les comptes hors classes 6 et 7 sont ignorés par ce mapper.
- Les mouvements débit/crédit de la période (et non les soldes de clôture) ainsi que les montants sont validés ; la précision est limitée à deux décimales et 13 chiffres entiers.
- Les sommes agrégées utilisent une addition contrôlée contre les dépassements d'entiers PHP.
- Le service est pur et ne crée ni écriture, ni clôture, ni modification de balance.

## Limites résiduelles

1. Le stockage persistant et l'administration des versions de mapping ne sont pas encore implémentés ; le numéro de version fourni à l'appel doit être lié à un mapping réellement validé par l'appelant.
2. Aucun mapping PCSC de production n'est fourni : les correspondances doivent être transcrites depuis l'annexe officielle et validées par un professionnel comptable marocain.
3. Le service attend les mouvements de période déjà filtrés sur un seul tenant, exercice, version de plan et devise ; l'appelant doit garantir ce périmètre.
4. La conversion des soldes débiteurs/créditeurs en solde naturel dépend de la nature du compte issue du catalogue validé. Le mapper ne déduit jamais cette nature.
5. La ventilation des comptes par catégories coopératives et les états distincts prévus par les textes restent hors périmètre.

## Tests à exécuter localement

```bash
php artisan test --filter=PcscCpcAccountMapperTest
php artisan test --filter=PcscCpcCalculatorTest
php artisan test --filter=PcscResultCalculatorTest
php artisan test --filter=PcscCalculatorNumericSafetyTest
```

L'exécution PHPUnit locale n'a pas été effectuée depuis cette session. La validation du code doit être confirmée sur l'environnement Laragon du projet.
