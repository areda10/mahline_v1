# MAHLINE V1 — Domaine Inventory

- **Statut au 7 décembre 2026 :** socle Inventory et intégrations principales présents ; tests ciblés et concurrence confirmés verts localement par l'utilisateur ; validation globale V1 encore ouverte.
- **Suivi d'implémentation :** [INVENTORY_V1_IMPLEMENTATION_TRACKER.md](../../../docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_TRACKER.md).
- **Spécification initiale :** [INVENTORY_V1_SPECIFICATION.md](../../../docs/domains/marketplace/INVENTORY_V1_SPECIFICATION.md).
- **Décisions validées faisant foi :** [INVENTORY_V1_DECISIONS_2026-11-21.md](../../../docs/domains/marketplace/INVENTORY_V1_DECISIONS_2026-11-21.md).
- **Architecture :** ADR-009, ADR-011, ADR-012, ADR-017 et ADR-021.

## Responsabilité

Inventory est l'unique propriétaire du stock physique, des soldes, mouvements, réservations, quantités en quarantaine et calcul de disponibilité nette.

La disponibilité V1 doit tenir compte des réservations, de la quarantaine non autorisée à la vente et des quantités en quarantaine explicitement autorisées. Le stock normal est prélevé en priorité. Les quantités de quarantaine autorisées restent identifiées séparément.

## Frontières

Inventory ne possède ni produits/variantes/unités de référence (Products), ni commandes et statuts commerciaux (Orders), ni panier (Sales), ni expéditions/retours physiques (Delivery), ni comptes/rôles (Identity), ni fichiers (Media), ni journal transversal (Audit).

Aucun autre domaine n'écrit directement dans les tables Inventory. Les intégrations utilisent des contrats/DTO publics et des identifiants logiques.

## Intégrations V1

- **Products :** identité produit/variante et unité canonique via contrat public.
- **Orders :** pré-évaluation de disponibilité au checkout sans mutation ; réservation atomique uniquement à la confirmation coopérative ; réservation confirmée conservée sans expiration automatique jusqu'à consommation lors de l'exécution ou libération autorisée.
- **Catalog / Sales :** consultation de l'état de disponibilité sans exposer les quantités internes.
- **Identity / Cooperatives :** contexte d'acteur, rôles, permissions et périmètre coopératif via contrats publics.
- **Delivery :** contrat public futur pour inspection des retours ; Inventory reste seul décideur des mouvements de stock.
- **Media :** stockage privé des preuves jointes aux signalements via l'API propriétaire de Media.
- **Audit :** journalisation des opérations sensibles via `AuditWriter`.
- **Notifications :** notifications in-app V1 pour alertes de stock et sécurité, sans dépendance Eloquent directe à Identity.

## Règles V1 essentielles

- Un stock logique par coopérative et par produit simple ou variante ; pas de transfert inter-coopératives ni de multi-emplacements en V1.
- Quantités physiques en pièces entières ; le registre Inventory (stocks, mouvements et réservations) utilise exclusivement l'unité canonique `u`.
- L'unité commerciale (`kg`, `g`, `l`, `ml`, `u`) et `reference_value` décrivent le contenu d'une pièce, sans conversion du nombre de pièces en stock. `reference_value` est un entier strictement positif pour `kg`, `g`, `l`, `ml` et `u`.
- Aucun stock négatif ; transactions et verrous de ligne obligatoires.
- Mouvements append-only ; correction par mouvement compensatoire.
- Aucune réservation au checkout ni pendant l'attente de réponse coopérative.
- Réservation intégrale à la confirmation de la sous-commande, après revalidation et verrouillage des soldes ; aucune réservation partielle.
- Une réservation confirmée reste active sans expiration automatique jusqu'à consommation lors de l'exécution ou libération explicite.
- Le décrément physique intervient lors de la consommation de la réservation, pas au checkout ni à la simple confirmation.
- Quarantaine, autorisation de vente conditionnelle et inventaires physiques avec blocage sélectif.
- Rapports PDF uniquement en V1.

## État technique

Le domaine comporte maintenant les modèles et migrations de stock, mouvements, réservations, quarantaines, inventaires physiques, seuils/alertes et signalements de sécurité. Les services correspondants sont enregistrés dans `InventoryServiceProvider`.

Les intégrations présentes comprennent :
- checkout / Orders : preview sans réservation ; réservation persistante à la confirmation coopérative, consommation lors de l'exécution, libération sur annulation de sécurité ; expiration des seules réservations temporaires ;
- Identity : contexte d'acteur, permissions et notifications in-app ;
- Media : preuves privées des signalements ;
- Orders : blocages de sécurité et résolution humaine ;
- PDF : rapports complets ou simplifiés selon le rôle.

Les routes JSON/PDF et les espaces Blade Inventory sont présents. L'utilisateur confirme verts le 7 décembre : `InventoryStockServiceTest.php`, `InventoryStockConcurrencyTest.php` et l'ensemble `tests/Feature/Domains/Inventory`. Les suites Orders et Sales sont également confirmées vertes. La suite PHPUnit complète, Pint, les migrations sur base vierge et la recette navigateur restent à valider. Voir le [suivi d'implémentation](../../../docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_TRACKER.md).

Une fonction ne sera déclarée terminée qu'après inspection du code, tests réellement exécutés, vérification des frontières inter-domaines et documentation synchronisée.

## Disponibilité des sous-commandes

- Avant la confirmation de la coopérative, la disponibilité est calculée depuis les soldes de stock réellement disponibles : stock physique moins quarantaines et réservations normales, augmenté du stock de quarantaine autorisé non réservé.
- Une session d'inventaire active rend les lignes concernées indisponibles.
- Après confirmation, l'indicateur repose sur la réservation persistante active (ou consommée) ; une réservation libérée, expirée ou retournée pour sécurité n'est plus disponible.
- La réservation reste distincte de la disponibilité consultative : le checkout ne réserve jamais le stock.


> **Registre d'implémentation courant (2 décembre 2026) :** consulter [`docs/IMPLEMENTATION_STATUS_2026-12-02.md`](../../docs/IMPLEMENTATION_STATUS_2026-12-02.md) pour l'état consolidé du code, les limites V1/V2 et les validations restantes. Les spécifications historiques restent des décisions/contrats et ne valent pas preuve d'implémentation.



## Rectification du statut — 2 décembre 2026

Le statut initial « socle et intégrations en cours de vérification » doit être lu comme un constat antérieur. Le socle Inventory est maintenant raccordé au cycle Orders : réservation atomique à la confirmation, consommation lors de la livraison et libération sur annulation éligible. La clôture reste conditionnée aux tests locaux MySQL/concurrence, suite complète et Pint. Le tracker est la référence de détail ; ne pas reprendre les états d'absence des sections initiales comme état courant.


## Statut consolidé — 7 décembre 2026

La migration de normalisation est exécutée sur la base locale : les tables de registre utilisent `u` et les anciens codes sont conservés dans `legacy_unit_code`. Le précontrôle a examiné 32 colonnes quantitatives sans détecter de quantité fractionnaire. Les quantités historiques n'ont pas été converties. Les services de mutation exigent désormais le registre canonique. Les détails de validation et les limites restantes sont consignés dans le tracker et l'audit Inventory daté du 6 décembre, avec errata du 7 décembre.

## Rectification — valeurs de référence — 10 décembre 2026

**Règle métier en vigueur : toutes les valeurs de référence sont des entiers strictement positifs, sans exception selon l'unité.** Les unités `kg`, `g`, `L` (code `l`), `ml` et `u` refusent toutes les décimales. Toute mention antérieure indiquant que `g` ou `ml` acceptent des décimales est annulée.

Exemples valides : `1 kg`, `500 g`, `250 ml`, `1 L`, `2 u`.
Exemples invalides : `1.5 kg`, `500.5 g`, `250.5 ml`, `0.5 L`, `2.5 u`.

Le code Products applique cette règle dans `ProductReferenceValue::normalize()`, dans les validations HTTP des produits et variantes, et dans les services de création/mise à jour. Les formulaires utilisent `min=1` et `step=1`. La représentation SQL historique `DECIMAL(...,3)` et le suffixe technique `.000` ne permettent pas les fractions.

Cette règle concerne uniquement le contenu de référence d'une pièce. Le stock, les réservations, les mouvements, le panier et les commandes restent comptabilisés en nombres entiers de pièces ; le ledger Inventory conserve l'unité canonique `u`. Les prix restent monétaires et affichés avec deux décimales.


## Référence d'implémentation consolidée — 7 décembre 2026

Voir docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_AUDIT.md pour la cartographie des services, contrats, providers, migrations, transactions, liaisons Orders/Sales/Delivery/Products/Identity/Media, tests et contrôles restants. Le présent README conserve les règles essentielles et les instructions du domaine ; éviter de recopier la cartographie complète ici.


## Addendum affichage stock — 7 décembre 2026

Les quantités de stock sont des pièces entières. Les écrans Produits Root et coopératif affichent maintenant un entier, et le calcul est centralisé dans InventoryStock::availablePieces(). Les colonnes DECIMAL restent pour compatibilité du schéma, non pour autoriser les fractions.



## Note sur la représentation SQL

Les champs DECIMAL(15,3) et les casts decimal:3 sont conservés pour compatibilité de schéma. Les quantités sont validées comme pièces entières ; l'affichage utilise mahline_quantity et l'unité canonique u. Le calcul commun de disponibilité est InventoryStock::availablePieces(). Les conversions internes milli encore présentes dans certains services ne changent pas la règle métier.


## Synchronisation Products/Inventory — 7 décembre 2026

Le changement de l'unité commerciale (contenu par pièce) est autorisé après initialisation du stock ; il ne convertit jamais le nombre de pièces, réservations ou mouvements. Le ledger Inventory reste `u`. La valeur de référence demeure verrouillée après stock par Products via StockUnitChangeGuard. Cette distinction est décrite dans INVENTORY_V1_IMPLEMENTATION_AUDIT.md ; ne pas présenter StockUnitChangeGuard comme un verrouillage global de unit_id.


## Addendum audit — idempotence des retours et rapports PDF — 10 décembre 2026

- Une même source de retour (stock_id, source_type, source_id) ne peut être reçue qu'une seule fois, même si un appel répété utilise une nouvelle clé d'idempotence. Le service renvoie un conflit métier InventoryReservationConflict avant toute nouvelle augmentation du stock ; la contrainte SQL unique reste la protection finale.
- Les rapports PDF complets conservent des plafonds de volume pour préserver la génération Dompdf : 5 000 mouvements, 1 000 alertes, 100 sessions d'inventaire et 1 000 quarantaines. Le service calcule les totaux disponibles et le PDF signale explicitement les sections tronquées avec le nombre affiché / total. Ces limites ne doivent pas être interprétées comme une rétention ou une suppression de l'historique.


## Contrat de quantité — confirmation du 10 décembre 2026

- `reference_value` : entier strictement positif pour chacune des unités `kg`, `g`, `l`, `ml`, `u`.
- Quantités de stock/panier/commande : entiers de pièces, jamais des fractions de kilogramme, gramme, litre ou millilitre.
- Prix : deux décimales au maximum.
- Aucun arrondi silencieux et aucune conversion automatique entre le contenu de référence et le nombre de pièces.

La documentation Products de référence est `docs/domains/products/PRODUCT_REFERENCE_VALUES_V1.md`. Toute évolution de validation, formulaire, affichage ou snapshot doit rester alignée sur ce contrat.
