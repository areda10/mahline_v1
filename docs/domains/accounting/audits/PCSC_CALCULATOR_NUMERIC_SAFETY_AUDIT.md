# PCSC — audit complémentaire de sécurité numérique

Après revue des calculateurs VA, EBE/IBE et résultat classe 8, un défaut commun a été relevé : les montants décimaux étaient validés par regex puis convertis directement en int PHP. Une entrée très longue pouvait dépasser la capacité entière et entraîner une conversion imprécise ou un résultat incorrect.

## Correction

Les trois calculateurs limitent désormais les montants entiers à 13 chiffres, tout en conservant les décimales sur deux chiffres et les soldes signés lorsque permis. Cette borne évite le cast hors plage au niveau d'un montant individuel et garde une marge de sécurité pour les agrégations usuelles.

## Tests ajoutés

PcscCalculatorNumericSafetyTest vérifie que chacun des trois calculateurs rejette un montant hors plage avec InvalidArgumentException.

## Limites résiduelles

Cette protection valide le format et la plage de chaque montant. Les entrées restent supposées être issues d'une balance validée et non de données arbitraires non fiables. Les états réglementaires (CPC, bilan, tableau de financement, ETIC) nécessitent encore des mappings PCSC contrôlés; aucun mapping n'est improvisé ici.
