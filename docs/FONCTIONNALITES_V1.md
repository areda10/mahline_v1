# MAHLINE — Registre des fonctionnalités V1

- Branche de référence : feature/Marketplace
- Date de synchronisation : 7 décembre 2026
- Référence détaillée : docs/IMPLEMENTATION_STATUS_2026-12-02.md
- Portée : état documenté du code, et non promesse de recette ou de validation de production.

## Légende

- **Présent / raccordé** : le parcours ou le mécanisme est décrit comme implémenté dans le dépôt.
- **Partiel / à valider** : une partie existe, mais le périmètre complet, les tests ou la recette ne sont pas certifiés.
- **Non livré / V2** : ne pas exposer comme fonction V1 disponible.

## 1. Fonctionnalités V1 par domaine

| Domaine | Fonctionnalités V1 présentes | Limites / validation restante |
|---|---|---|
| Identity | Authentification, rôles internes, comptes Customer, périmètres d'accès, gestion de profils et sécurité | Audit exhaustif des routes, policies, services et vues de tous les rôles à terminer |
| Cooperatives | Gestion des coopératives, affectations et accès selon périmètre | Rejouer les tests d'isolation et de cycle de vie |
| Catalog / Products | Catalogue public, produits, variantes, prix MAD, unités, disponibilité et gestion des produits | Cas historiques et parcours complets à revalider |
| Media | Photos produits, logos/couvertures et photos de profil avec règles d'accès | Antivirus différé ; vérification VPS et QA média à faire |
| Localization | Pays/régions du Maroc, adresses Customer et coopératives, carnet Customer et snapshots | Tests de non-régression après les derniers changements |
| Sales | Achat direct, panier, aperçu checkout, adresse ajoutée/sélectionnée, confirmation et frais de livraison par coopérative | Rejouer tests de parcours et cohérence des montants |
| Orders | Commande globale, sous-commandes par coopérative, décisions, motifs, historique, agrégation, annulation ciblée, préparation | Propositions de réduction/remplacement et réponse client reportées |
| Inventory | Registre de stock par produit simple ou variante, quantités physiques en pièces (u), initialisation, réception, ajustement motivé, comptage physique, quarantaine, réservations, consommation/libération, seuils, alertes et rapports raccordés aux commandes | Pas de multi-entrepôts/transferts/fournisseurs ; historique détaillé des épisodes d'alerte à exposer dans une UI dédiée si retenu pour V1 ; recette navigateur à terminer |
| Delivery | Espace transporteur, missions, suivi des états opérationnels et événements COD | API transporteurs, retours, litiges et preuve avancée non livrés |
| Finance | Factures par sous-commande, PDF facture, reçus COD partiels/final, contrôle montant exact et accès autorisés | Commissions, transferts, reversements, remboursements, ledger et rapprochements non livrés |
| Notifications | Centre, cloche, compteur, lecture et isolation des notifications par compte ; événements métier raccordés | Matrice exhaustive par domaine/rôle et tests d'idempotence à terminer |
| Statistics | Périmètre et spécification de KPI documentés | Ne pas considérer les projections et KPI V1 comme terminés sans audit dédié |
| Responsive UI | CSS responsive partagé inclus dans les layouts principaux | QA navigateur aux largeurs mobiles/tablette/desktop non exécutée |

## 2. Parcours client V1

1. Consulter la boutique publique et les produits publiés.
2. Commander directement un produit ou ajouter plusieurs produits au panier.
3. Consulter le panier et les frais de livraison calculés par sous-commande coopérative.
4. Se connecter/créer un compte Customer et choisir ou ajouter une adresse de livraison.
5. Confirmer le checkout en paiement à la livraison (COD).
6. Consulter la commande globale, ses sous-commandes, leur chronologie et les statuts autorisés.
7. Consulter les factures et télécharger les PDF des factures.
8. Consulter les reçus COD disponibles et les notifications liées au compte.

## 3. Cycle de vie V1 des commandes

- La commande globale est ventilée en sous-commandes, une par coopérative.
- Chaque coopérative traite uniquement ses propres sous-commandes.
- Root peut intervenir sur une sous-commande selon les règles d'administration, avec motif et historique ; super_admin affecté intervient selon le délai métier et son périmètre.
- La confirmation déclenche la réservation Inventory ; le checkout seul ne réserve pas le stock.
- Le démarrage de préparation et le passage à « prête à l'expédition » passent par les services Orders/Inventory/Delivery.
- « Prête à l'expédition » déclenche la création de la mission Delivery.
- Le transporteur effectue le flux standard d'expédition/livraison.
- Root peut exceptionnellement confirmer la livraison d'une mission existante après vérification transporteur, avec motif obligatoire et montant COD exact.
- L'annulation Root concerne uniquement une sous-commande éligible, jamais la commande globale ; elle doit déclencher les compensations métier nécessaires et conserver l'historique.
- Le statut global est agrégé depuis les sous-commandes.

## 4. Règles de quantité et de livraison

- Les quantités de stock, réservation, comptage, quarantaine, panier et commande sont des nombres entiers de pièces physiques, quelle que soit l'unité commerciale du produit.
- Le registre Inventory, ses mouvements et ses lignes de réservation utilisent exclusivement l'unité canonique u.
- L'unité commerciale (kg, g, L, ml, u) et reference_value décrivent le contenu d'une pièce ; elles ne changent jamais le nombre de pièces en stock.
- La valeur de référence est un entier strictement positif pour kg, g, L, ml et u. Les quantités de stock et de commande restent toujours entières.
- Aucun calcul de stock ne doit multiplier ou diviser une quantité par reference_value.
- Le tarif initial de livraison validé est de 40 MAD par expédition coopérative ; deux coopératives donnent 80 MAD, trois donnent 120 MAD.
- Le montant COD doit correspondre exactement au montant attendu ; aucun écart silencieux n'est accepté.

## 5. Fonctionnalités non livrées ou reportées en V2

- Retours, workflow RETURNED et remboursements.
- Propositions de réduction/remplacement d'une ligne et acceptation/refus client.
- Gestion des sessions web Customer et révocation individuelle depuis son espace.
- Préférences de notifications Customer.
- Connecteurs/API transporteurs et automatisations avancées.
- Multi-entrepôts, transferts inter-entrepôts et gestion fournisseurs.
- Paiement en ligne et gestion de moyens de paiement en ligne.
- Contrats complets versionnés de commissions, transferts transporteur, reversements coopératives, ledger et rapprochements.
- PDF des reçus COD.
- KPI/Statistics complets tant que leur implémentation, périmètre et tests ne sont pas validés.
- Antivirus Media, planifié pour V2.

## 6. Règles de sécurité et d'intégrité non négociables

- Customer seul utilise le panier, checkout, adresses de livraison et historique d'achat.
- user, cooperative_admin, super_admin et super_admin_root ne suivent pas le parcours d'achat Customer.
- super_admin est limité aux coopératives qui lui sont affectées ; cooperative_admin et user restent limités à leur coopérative et à leurs capacités.
- Les changements de statut ne sont jamais de simples modifications de texte : ils passent par les services métier propriétaires.
- Toute intervention administrative sensible exige un acteur identifiable, un motif lorsque requis et un historique.
- Les mouvements de stock, factures émises, reçus et journaux d'audit conservent leur intégrité ; les corrections utilisent les mécanismes compensatoires prévus.
- Les statuts parent sont agrégés ; les opérations de sous-commande restent ciblées.
- Aucune autorisation ne doit reposer uniquement sur le masquage d'un bouton dans l'interface.

## 7. Validation avant release

À exécuter sur l'environnement local avant de déclarer V1 prête :

- Tests ciblés Sales, Orders, Inventory, Delivery, Finance, Identity, Localization, Media et Notifications.
- Suite complète : php artisan test.
- Style : vendor/bin/pint --test.
- Migrations et scénarios transactionnels/concurrents sur MySQL.
- Parcours navigateur Customer, cooperative_admin, user, super_admin, Root et transporteur.
- Vérification responsive 360, 390, 768, 1024 et 1440 px.
- Vérification PDF facture, contrôle d'accès, isolation inter-coopératives et idempotence COD.

**État des tests à cette date :** ce document ne déclare pas PHPUnit, Pint, migrations ou QA navigateur exécutés par cette mise à jour documentaire. Les résultats doivent être enregistrés avec la commande, le résultat réel et le commit testé.

## 8. Documents complémentaires

- docs/IMPLEMENTATION_STATUS_2026-12-02.md — registre technique consolidé.
- docs/roadmap/MAHLINE_V1_MODULE_BLUEPRINT.md — plan directeur et journal d'évolution.
- docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md — décisions fonctionnelles validées.
- docs/domains/marketplace/SALES_V1_SPECIFICATION.md
- docs/domains/marketplace/ORDERS_V1_LIFECYCLE_AUDIT.md
- docs/domains/marketplace/INVENTORY_V1_IMPLEMENTATION_TRACKER.md
- docs/domains/marketplace/DELIVERY_V1_SPECIFICATION.md
- docs/domains/marketplace/FINANCE_V1_SPECIFICATION.md

Aucune fusion vers main n'est effectuée par cette mise à jour.


## Audit exhaustif du référentiel Markdown

Le classement des 129 fichiers Markdown présents au début de l'audit, les contradictions détectées et les actions recommandées sont consignés dans [MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md](audits/MARKDOWN_DOCUMENTATION_AUDIT_2026-12-02.md). Le rapport est un audit documentaire/statique et ne certifie pas les tests applicatifs.


## 7. Référencement naturel (SEO) — préparation V1

- **Décision validée :** marché initial Maroc ; langues V1 français, arabe et anglais ; domaine canonique cible `https://mahline.com` (enregistrement non confirmé).
- **Lot A livré dans le dépôt :** audit statique initial documenté et déclaration du sitemap cible dans `public/robots.txt`.
- **Déjà présent dans le code audité :** boutique publique `/boutique`, fiches produit publiques, title et meta description Blade.
- **À développer dans les lots suivants :** URLs localisées, sélecteur de langue, canonical, hreflang, Open Graph, sitemap XML dynamique, pages publiques dédiées coopératives/catégories, slugs produits SEO, JSON-LD, tests SEO.
- **Sécurité :** seuls les contenus publics éligibles seront indexables ; les espaces privés restent protégés par Laravel et ne seront jamais ajoutés au sitemap.
- **Limite actuelle :** application locale ; pas d'indexation Google possible depuis localhost. Domaine et Search Console à configurer après déploiement.
- **Validation :** Lot A est documentaire + robots ; aucun test PHPUnit/Pint/navigateur n'est déclaré exécuté.
- **Référence :** `docs/SEO/SEO_V1_IMPLEMENTATION_PLAN.md`.


### SEO / localisation — état du Lot B

- [x] Routage public préfixé `/fr`, `/ar`, `/en` pour accueil, boutique, fiches produits et panier.
- [x] Redirection de la racine vers l'accueil français pour les visiteurs.
- [x] Direction RTL pour l'arabe et LTR pour le français/anglais dans le layout public.
- [x] Redirections 301 des anciennes URL publiques de boutique et panier vers les URL françaises.
- [x] Traductions FR/AR/EN ajoutées pour accueil, boutique, fiche produit, panier, checkout et écrans d'accès client.
- [x] Connexion, inscription, vérification e-mail et récupération/réinitialisation du mot de passe client sous préfixe `/fr`, `/ar`, `/en`.
- [x] Écrans d'accès, panier et checkout marqués `noindex,nofollow` ; espaces authentifiés privés conservés hors des routes localisées.
- [ ] Vérification exhaustive des messages de validation et des parcours navigateur dans les trois langues.
- [ ] Canonical, hreflang, Open Graph et données structurées (Lot C).
- [ ] Sitemap dynamique (Lot D).


### SEO / localisation — validation locale du Lot B (3 décembre 2026)

- [x] `StorefrontLocaleRoutingTest.php` exécuté localement : PASS.
- [x] `ProductStorefrontTest.php` exécuté localement : PASS.
- [ ] Suite complète, Pint et vérification navigateur responsive.
- [ ] Traductions exhaustives des contenus et parcours.
- [ ] Métadonnées SEO du Lot C.

Résultats communiqués par le développeur après test sur le commit applicatif `72d3256d84ca63f60df5701956836034703a5327`.


### SEO / localisation — extension du Lot B (3 décembre 2026)

Le routage et les traductions des vues existantes ont été étendus à l'accueil, la boutique, les fiches produits, le panier, le checkout et les écrans d'accès client. Les liens e-mail de vérification et de réinitialisation reprennent la langue du compte. Les espaces privés du client et les back-offices restent hors du préfixe public. Les tests ciblés nouvellement ajoutés restent à exécuter sur Laragon ; aucune validation n'est présumée.


- Les e-mails de vérification et de réinitialisation du mot de passe client sont traduits selon la langue enregistrée du compte ; les autres flux de réinitialisation conservent leur contenu actuel.


## Mise à jour Inventory — 7 décembre 2026

- La migration de normalisation des unités Inventory a été exécutée et vérifiée sur la base locale : les stocks, mouvements et lignes de réservation utilisent désormais u, avec conservation des anciens codes dans legacy_unit_code.
- Les quantités historiques n'ont pas été converties ; le précontrôle avait contrôlé 32 colonnes et n'avait détecté aucune quantité fractionnaire.
- Les services de réception, ajustement, disponibilité checkout et disponibilité de commande utilisent le registre canonique en pièces. Les unités commerciales restent des métadonnées de produit/commande.
- Réception et ajustement sont idempotents ; les tests dédiés couvrent le rejeu et le conflit de payload. Les tests de sécurité couvrent le périmètre coopératif et la permission de réception.
- L'utilisateur confirme verts : InventoryStockServiceTest.php, InventoryStockConcurrencyTest.php et l'ensemble tests/Feature/Domains/Inventory.
- La concurrence multi-processus testée couvre deux réceptions distinctes, deux réceptions concurrentes avec même clé d'idempotence et une réception concurrente avec un ajustement. La portée de cette validation reste limitée à ces scénarios et à l'environnement d'exécution utilisé.
- Restent à valider pour la release : suites Orders/Sales après les derniers changements, suite PHPUnit complète, Pint, migrations sur base vierge, QA navigateur/rôles et recette de déploiement.


## Mise à jour de validation — 7 décembre 2026

L'utilisateur confirme que la suite complète `php artisan test` est verte sur son environnement Laragon. Les tests ciblés Inventory, Orders, Sales, Dashboard et profil Identity ont également été rapportés verts. Cette validation automatisée ne certifie pas la recette visuelle de tous les rôles, la migration sur une base vierge, le rollback, Pint ou le déploiement de production.

Règle Inventory à jour : les quantités physiques de stock, mouvements, réservations, comptages, quarantaines, panier et commandes sont des nombres entiers de pièces (`u`). L'unité commerciale et la valeur de référence décrivent le contenu par pièce ; `reference_value` est un entier strictement positif pour `kg`, `g`, `L`, `ml` et `u`. Voir les décisions et le tracker Inventory actualisés.

## Rectification — valeurs de référence des produits — 7 décembre 2026

La ligne précédente qui autorisait des valeurs de référence décimales pour g et ml était incorrecte et est annulée. La règle appliquée par le code est un entier strictement positif pour les cinq unités commerciales kg, g, L, ml et u. Le service ProductReferenceValue::normalize() rejette toute décimale et normalise la représentation SQL en .000. Les quantités physiques de stock, de panier, de commande, de réservation, de mouvement et de comptage restent des entiers de pièces ; le ledger Inventory utilise u.


## Synchronisation des correctifs et audits — 7 décembre 2026

- Products : changement d'unité commerciale permis après initialisation du stock sans conversion des pièces ; valeur de référence toujours verrouillée après stock.
- Media : images produit et coopérative publiques uniquement si l'entité est active et la coopérative approuvée Root ; aucun catalogue actif n'est requis pour l'image, conformément au storefront.
- Identity : profil personnel super_admin aligné entre Policy et service ; activation Root ne définit plus de mot de passe partagé, elle envoie un lien de reset individuel.
- Sales/Orders/Inventory : checkout pré-évalue la disponibilité ; réservation seulement à confirmation coopérative ; annulation client V1 limitée à awaiting_cooperative.

Références d'implémentation par domaine : docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md. Les tests ajoutés/modifiés dans cette passe restent à exécuter localement.


## Références consolidées — 7 décembre 2026

Les états par domaine et leurs dépendances sont centralisés dans `docs/architecture/DOMAIN_ROADMAP_CURRENT_2026-12-07.md` et `docs/architecture/DOMAIN_DEPENDENCY_AUDIT_CURRENT_2026-12-07.md`. Les audits Core/Shared et site public sont respectivement `docs/architecture/CORE_SHARED_AND_APPLICATION_AUDIT_2026-12-07.md` et `docs/audits/PUBLIC_STOREFRONT_V1_IMPLEMENTATION_AUDIT_2026-12-07.md`. Les spécifications détaillées restent dans les dossiers propriétaires ; ce registre V1 ne doit pas recopier leurs règles internes.
