# MAHLINE — Architecture SEO et suivi d’implémentation

**Version :** 1.0  
**Date :** 4 décembre 2026  
**Projet :** MAHLINE V1 — Maroc  
**Branche cible :** `feature/Marketplace`  
**Domaine principal prévu :** `https://mahline.com` (à acquérir)  
**Langues V1 :** français (`fr`), arabe (`ar`), anglais (`en`)

> Référentiel de suivi. Les statuts « À auditer » ne signifient pas que la fonctionnalité est absente : ils doivent être confirmés par inspection du dépôt et tests locaux.

## 1. Objectifs

- Positionner MAHLINE comme système d’information intégral des coopératives et marketplace.
- Référencer les pages publiques utiles au Maroc en français, arabe et anglais.
- Éviter l’indexation des espaces privés et des parcours transactionnels.
- Assurer des URLs stables, des métadonnées uniques, des données structurées valides et un sitemap fiable.
- Ne jamais exposer de données privées ni contourner les règles métier pour améliorer le référencement.

## 2. Principes d’architecture

### 2.1 Séparation des espaces

| Espace | Exemples | Indexation |
|---|---|---|
| Institutionnel public | Accueil, solution, fonctionnalités, tarifs, contact | Indexable si contenu utile |
| Marketplace | Boutique, catégories, produits, coopératives | Selon publication et traduction réelle |
| Éditorial public | Guides, actualités, dossiers régionaux | Indexable après validation |
| Authentification client | Connexion, inscription, vérification, récupération | `noindex, nofollow` |
| Espace client | Dashboard, commandes, profil, factures | Non indexable |
| Gestion | Root, super-admin, coop-admin, utilisateur, transporteur | Non indexable |
| Transactionnel | Recherche interne, panier, checkout | Non indexable |

### 2.2 Multilingue

- Les pages publiques utilisent les préfixes `/fr`, `/ar`, `/en`; `/` redirige vers `/fr`.
- `fr` et `en` utilisent LTR ; `ar` utilise RTL.
- Chaque locale publiée possède son propre title, description, canonical et liens `hreflang`.
- Ne jamais déclarer une traduction inexistante : l’interface traduite et le contenu saisi par les coopératives sont deux sujets distincts.
- Une fiche dont le contenu n’est pas traduit dans une langue ne doit pas être présentée comme traduite dans cette langue.

### 2.3 Indexabilité et sécurité

- Indexer uniquement les pages publiques, accessibles sans authentification et présentant un contenu utile.
- Exclure les pages privées, les pages de compte, le panier, le checkout et les recherches internes sans valeur SEO.
- `robots.txt` n’est pas un mécanisme de sécurité : les routes privées restent protégées par authentification et autorisation.
- Les pages supprimées, inactives ou non publiables ne doivent pas rester dans le sitemap.
- Les données structurées, métadonnées et balises Open Graph ne doivent jamais contenir d’informations privées.

## 3. Architecture des pages publiques à couvrir

Les chemins ci-dessous sont des cibles fonctionnelles à rapprocher des routes réelles avant développement.

### 3.1 Site institutionnel

| Page cible | Objectif | Priorité | Statut |
|---|---|---:|---|
| `/{locale}` — Accueil | Présentation de MAHLINE | P0 | À auditer |
| `/{locale}/solution` | Système d’information coopératif | P1 | À auditer |
| `/{locale}/fonctionnalites` | Présentation des modules | P1 | À auditer |
| `/{locale}/tarifs` | Plans et conditions | P1 | À auditer |
| `/{locale}/a-propos` | Mission et projet | P2 | À auditer |
| `/{locale}/contact` | Prise de contact | P1 | À auditer |
| `/{locale}/partenaires` | Partenariats institutionnels | P2 | À auditer |
| `/{locale}/faq` | Questions fréquentes | P2 | À auditer |

### 3.2 Marketplace

| Page cible | Objectif | Priorité | Statut |
|---|---|---:|---|
| `/{locale}/boutique` | Entrée du catalogue | P0 | À auditer |
| `/{locale}/boutique/categories` | Index des catégories | P1 | À auditer |
| `/{locale}/boutique/categories/{slug}` | Landing page catégorie | P0 | À auditer |
| Fiche produit localisée | Présentation et commande | P0 | À auditer |
| `/{locale}/cooperatives` | Annuaire public | P0 | À auditer |
| `/{locale}/cooperatives/{slug}` | Fiche publique coopérative | P0 | À auditer |

**Règles catalogue :**
- Une fiche produit doit respecter les règles existantes d’activité, publication et visibilité.
- Une traduction doit exister et être validée avant d’afficher le contenu comme disponible dans cette langue.
- Les variantes doivent disposer de libellés compréhensibles dans la langue affichée.
- Les règles SEO ne remplacent jamais les politiques d’accès, le stock ou les règles de publication.

### 3.3 Contenu éditorial à planifier

| Page cible | Objectif | Priorité | Statut |
|---|---|---:|---|
| `/{locale}/guides` et `/guides/{slug}` | Ressources utiles | P2 | À planifier |
| `/{locale}/actualites` et `/actualites/{slug}` | Actualités | P3 | À planifier |
| `/{locale}/regions/{slug}` | Contenu régional original | P2 | À planifier |

Créer ces pages uniquement si MAHLINE peut fournir un contenu original, utile et maintenu. Éviter les pages automatiques pauvres ou dupliquées.

## 4. Pages à exclure

| Groupe | Exemples | Directive |
|---|---|---|
| Auth client | Login, inscription, vérification, reset | `noindex, nofollow` |
| Client | Dashboard, commandes, profil, adresses, factures | `noindex, nofollow` |
| Commerce | Panier, checkout, confirmation privée | `noindex, nofollow` |
| Gestion | Tous les espaces par rôle | `noindex, nofollow` |
| Technique | Endpoints, paramètres, erreurs, recherche interne | Non indexables selon le cas |

## 5. Lots d’implémentation

| Lot | Périmètre | Livrables | Priorité | Statut |
|---|---|---|---:|---|
| A | Socle SEO | Configuration, conventions, composant/helper SEO, valeurs par défaut | P0 | À auditer |
| B | Métadonnées | Title, description, canonical, robots par type de page | P0 | À auditer |
| C | Sitemap XML | Génération dynamique, locales disponibles, exclusions privées | P0 | À auditer |
| D | URLs et slugs | Stabilité, unicité, localisation si nécessaire, redirections | P0 | À auditer |
| E | Pages coopératives | Annuaire, fiches publiques, règles de publication | P0 | À auditer |
| F | Catégories | Landing pages utiles, pagination et canonical | P1 | À auditer |
| G | Données structurées | Schema.org : Organization, Product, BreadcrumbList, Article si applicable | P1 | À auditer |
| H | SEO multilingue | hreflang, canonical par locale, disponibilité réelle des traductions | P1 | À auditer |
| I | Partage social | Open Graph et Twitter/X cards | P2 | À auditer |
| J | Performance | Images, CSS/JS, cache et Core Web Vitals | P1 | À auditer |
| K | Tests et sécurité SEO | Routes, metas, sitemap, locales, pages privées, JSON-LD | P0 | À auditer |

### Ordre recommandé

1. Audit des routes et fichiers SEO existants.
2. A — Socle SEO.
3. B — Métadonnées, canonical et robots.
4. D — URLs et slugs.
5. E — Pages coopératives.
6. F — Catégories.
7. C — Sitemap XML, alimenté par les pages publiques éligibles.
8. H — Multilingue et hreflang.
9. G — Données structurées.
10. I — Open Graph.
11. J — Performance.
12. K — Tests finaux et non-régression.

L’ordre peut être ajusté selon les dépendances réelles, sans affaiblir la sécurité ni les règles métier.

## 6. Exigences par page indexable

Selon le type de page, vérifier :

- Un H1 descriptif et cohérent avec le contenu.
- Un title et une meta description uniques et localisés.
- Une URL canonical absolue sur le domaine principal.
- Un attribut `lang` et une direction `dir` corrects.
- Des liens `hreflang` uniquement vers les versions réellement disponibles et indexables.
- Des liens internes crawlables vers les pages parentes et connexes.
- Des images optimisées avec un texte alternatif pertinent.
- Des données structurées qui correspondent au contenu visible.
- Un code HTTP adapté : 200, 301, 404 ou 410 selon le cas.

### Canonical et hreflang

- Chaque version linguistique indexable doit normalement avoir une canonical vers elle-même.
- Les versions traduites se référencent mutuellement via `hreflang`.
- Ne pas canonicaliser toutes les langues vers le français.
- Ne pas référencer une traduction absente, non publiée ou non indexable.
- Définir explicitement le traitement des filtres, paramètres, tris et paginations.

### Sitemap XML

- Inclure uniquement les URLs publiques, canoniques, indexables et répondant en 200.
- Inclure uniquement les locales réellement disponibles.
- Exclure login, pages privées, panier, checkout, recherche interne et URLs redirigées.
- Répercuter publication, modification de slug, dépublication et suppression.
- Valider le XML, les URLs absolues et les réponses HTTP.

## 7. Référentiel de tests

| ID | Vérification | Résultat attendu | Statut |
|---|---|---|---|
| SEO-001 | Accueil fr/ar/en | Routes, langue et direction correctes | À faire |
| SEO-002 | Title et description | Présents, uniques et localisés | À faire |
| SEO-003 | Canonical | Absolue et correcte | À faire |
| SEO-004 | Hreflang | Locales réellement publiées uniquement | À faire |
| SEO-005 | Sitemap | XML valide, pages publiques uniquement | En cours — code ajouté, validation locale requise |
| SEO-006 | Pages privées | Non indexables et accès protégé | À faire |
| SEO-007 | Panier/checkout | Non indexables | À faire |
| SEO-008 | Produit publié | Fiche accessible et métadonnées cohérentes | À faire |
| SEO-009 | Produit non publiable | Absent du sitemap et non exposé publiquement | À faire |
| SEO-010 | Catégories | Canonical et pagination cohérentes | À faire |
| SEO-011 | Coopératives | Annuaire et fiche conformes à la visibilité | À faire |
| SEO-012 | Traduction absente | Aucun faux contenu traduit ni hreflang erroné | À faire |
| SEO-013 | Arabe | lang=ar, RTL cohérent desktop/mobile | À faire |
| SEO-014 | JSON-LD | Valide et fidèle au contenu visible | À faire |
| SEO-015 | Open Graph | Métadonnées de partage localisées | À faire |
| SEO-016 | Slug modifié | Redirection maîtrisée, sans chaîne | À faire |
| SEO-017 | Sécurité | Aucune donnée privée dans HTML, sitemap ou JSON-LD | À faire |
| SEO-018 | Performance | Optimisations et mesures documentées | À faire |

## 8. Tableau de suivi opérationnel

Un lot ne passe à « Terminé » qu’après revue du code, tests locaux réussis et documentation mise à jour.

| Lot | Audit code | Développement | Tests locaux | Documentation | Statut global |
|---|---|---|---|---|---|
| A — Socle SEO | À faire | À faire | À faire | À faire | À auditer |
| B — Metas/canonical/robots | À faire | À faire | À faire | À faire | À auditer |
| C — Sitemap XML | À faire | À faire | À faire | À faire | À auditer |
| D — Slugs/URLs | À faire | À faire | À faire | À faire | À auditer |
| E — Pages coopératives | À faire | À faire | À faire | À faire | À auditer |
| F — Catégories | À faire | À faire | À faire | À faire | À auditer |
| G — Schema.org | À faire | À faire | À faire | À faire | À auditer |
| H — Multilingue/hreflang | À faire | À faire | À faire | À faire | À auditer |
| I — Open Graph | À faire | À faire | À faire | À faire | À auditer |
| J — Performance | À faire | À faire | À faire | À faire | À auditer |
| K — Tests finaux | À faire | À faire | À faire | À faire | À auditer |

**Légende :**
- **À auditer** : conformité non vérifiée.
- **À faire** : absence confirmée après audit.
- **En cours** : développement commencé.
- **À tester** : code développé, validation locale en attente.
- **Bloqué** : dépendance ou décision manquante, documentée.
- **Terminé** : code revu, tests locaux réussis et documentation mise à jour.
- **Non applicable** : décision justifiée et consignée.

## 9. Procédure pour chaque lot

1. Inspecter routes, contrôleurs, modèles, vues, middlewares et tests.
2. Classer chaque élément : conforme, incomplet, absent ou à risque.
3. Présenter le constat et les fichiers concernés avant toute modification structurante.
4. Implémenter le périmètre validé sans modifier les permissions ni les règles métier.
5. Ajouter ou adapter les tests PHPUnit.
6. Fournir les commandes de validation locale sous Laragon.
7. Attendre les résultats locaux et corriger les échecs.
8. Mettre à jour ce référentiel et le journal.
9. Commiter sur `feature/Marketplace`. Aucun merge dans `main` sans demande explicite.

### Commandes de contrôle

```bash
git branch --show-current
git status --short
php artisan route:list
php artisan test
vendor/bin/pint --test
```

Exécuter ensuite les tests ciblés sur les fichiers concernés. Ne pas utiliser `migrate:fresh` sur la base locale.

## 10. Journal des décisions et interventions

| Date | Lot | Décision / intervention | Commit | Résultat tests locaux |
|---|---|---|---|---|
| 2026-12-04 | Référentiel | Architecture et tableau de suivi SEO créés | À renseigner | Non exécutés |

## 11. Points à confirmer pendant l’audit initial

- Inventaire réel des routes publiques localisées.
- Structure des slugs produits et catégories.
- Existence et règles de publication des fiches publiques coopératives.
- Existence et génération du sitemap XML.
- Gestion actuelle de canonical, robots, hreflang et Open Graph.
- Présence et validité des données structurées.
- Traitement des filtres, recherches, paginations et paramètres.
- État du SEO technique et des performances.
- Disponibilité effective des traductions dans les trois langues.
- Configuration du domaine principal après acquisition de `mahline.com`.

**Prochaine étape :** auditer les routes et fichiers SEO du dépôt, renseigner les statuts réels, puis développer les lots manquants dans l’ordre convenu.


## 12. Audit initial ciblé — pages prioritaires (4 décembre 2026)

**Périmètre inspecté :** `routes/web.php`, `resources/views/layouts/storefront.blade.php`, `resources/views/welcome.blade.php`, `resources/views/storefront/products/index.blade.php`, `resources/views/storefront/products/show.blade.php`, `app/Domains/Products/Http/Controllers/ProductStorefrontController.php`.

### 12.1 Ordre de traitement retenu

| Rang | Page | Situation constatée | Priorité opérationnelle |
|---:|---|---|---|
| 1 | Accueil `/{locale}` | Route et vue présentes | P0 — finaliser contenu et SEO on-page |
| 2 | Boutique `/{locale}/boutique` | Route, contrôleur, filtres et vue présents | P0 — indexabilité, pagination et contenu SEO |
| 3 | Fiche produit `/{locale}/boutique/produits/{product}` | Route et vue présentes ; identifiant ULID dans l’URL | P0 — métadonnées, contenu localisé, URL partageable |
| 4 | Fiche coopérative | Aucun parcours public dédié identifié dans l’extrait de routes audité | P0 — à concevoir après vérification des routes complètes |
| 5 | Landing page catégorie | Catégories actuellement exposées comme filtres/ancres de boutique ; route dédiée non identifiée dans l’extrait | P1 — créer une vraie page indexable si contenu suffisant |

### 12.2 Constats techniques confirmés

| ID | Constat | État | Action prévue |
|---|---|---|---|
| PSEO-01 | Le layout storefront fournit title et meta description par défaut | Présent | Vérifier unicité et pertinence page par page |
| PSEO-02 | Le layout définit `lang` et `dir` selon la locale | Présent | Vérifier rendu arabe sur toutes les pages P0 |
| PSEO-03 | Canonical construit à partir de l’URL courante | Présent, à contrôler | Vérifier paramètres, pagination et URLs canoniques |
| PSEO-04 | Hreflang `fr-MA`, `ar-MA`, `en-MA` est généré systématiquement | Risque confirmé | Ne publier que les traductions réellement disponibles et indexables |
| PSEO-05 | Le layout n’exclut explicitement du SEO que le panier/checkout dans l’extrait inspecté | Incomplet | Définir robots par type de route et vérifier auth/privé |
| PSEO-06 | La page produit renseigne title et meta description depuis le contenu localisé | Présent | Corriger/valider la cohérence du H1 et des champs affichés |
| PSEO-07 | Le H1 de la fiche produit utilise encore `$product->name` alors que le titre utilise `localized_name` | Écart confirmé | Utiliser le contenu de la locale active après validation de disponibilité |
| PSEO-08 | Les fiches produit utilisent un ULID dans l’URL, pas un slug éditorial | Présent | Décider si un slug SEO localisé est justifié et définir redirections/canonical |
| PSEO-09 | La boutique propose filtres et pagination avec query string | Présent | Définir stratégie d’indexation des filtres et pages paginées |
| PSEO-10 | Les catégories et coopératives sont actuellement présentées dans la navigation comme ancres/filtres | Présent | Évaluer et créer des pages publiques dédiées |
| PSEO-11 | Le layout inspecté ne montre pas de balises Open Graph/Twitter Card ni JSON-LD | À confirmer dans les autres inclusions | Ajouter après stabilisation des métadonnées de base |

### 12.3 Découpage de la première séquence de travail

1. **Page accueil :** H1, contenu, title, description, canonical, hreflang conditionnel, liens internes et CTA.
2. **Page boutique :** title/description propres, H1, contenu introductif utile, gestion des filtres et pagination, indexabilité.
3. **Fiche produit :** H1 localisé, title/description, canonical, disponibilité de traduction, image principale/alt, fil d’Ariane, données structurées Product si les données requises sont fiables.
4. **Fiche coopérative :** audit des modèles et règles de visibilité, puis route et page publique si elles n’existent pas.
5. **Page catégorie :** route et page dédiées si une description/contenu propre existe ; sinon conserver la catégorie comme filtre non indexable.

### 12.4 Garde-fous

- Ne pas générer de hreflang vers une langue dans laquelle le produit, la catégorie ou la fiche coopérative n’est pas réellement disponible.
- Ne pas afficher le nom/description d’une autre langue comme une traduction.
- Ne pas indexer les paramètres de filtres sans décision explicite et tests anti-duplication.
- Ne pas exposer les informations privées des coopératives ou des clients.
- Ne pas modifier les règles d’accès, de publication, de stock ou de commande pour des raisons SEO.

**Validation locale :** aucun test PHPUnit, Pint ou contrôle navigateur n’a été exécuté par cet audit distant. Les changements de code restent à implémenter et à valider localement.



## 13. Lot P0-Accueil — première implémentation (4 décembre 2026)

**Périmètre traité sur `feature/Marketplace` :**
- Le message principal de l’accueil présente désormais MAHLINE comme système d’information des coopératives marocaines, avec marketplace intégrée.
- H1, accroche, introduction et meta description sont localisés en français, arabe et anglais.
- Le layout storefront utilise des variables SEO communes pour rendre title et description sans dépendre d’une chaîne de titre par défaut non personnalisable.
- Ajout des métadonnées Open Graph (type, nom du site, titre, description, URL et locale) et Twitter Card de type `summary`.
- La canonical et les liens hreflang existants de l’accueil sont conservés.
- Les métadonnées sociales ne sont pas émises pour le panier et le checkout ; leurs règles `noindex,nofollow` sont conservées.
- Ajout d’un test de rendu pour les titres, descriptions, H1 et cartes sociales dans les trois locales.

| Élément | État code | Validation locale |
|---|---|---|
| H1 et contenu d’accueil FR/AR/EN | Implémenté | À exécuter |
| Meta title et description FR/AR/EN | Implémenté | À exécuter |
| Open Graph et Twitter Card | Implémenté | À exécuter |
| Canonical et hreflang accueil | Existant, conservé | À exécuter |
| Non-régression panier/checkout | Règles existantes conservées | À exécuter |

**Commandes à exécuter sous Laragon :**
```bash
php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
vendor/bin/pint --test lang/fr/storefront.php lang/ar/storefront.php lang/en/storefront.php tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
```

Aucun test PHPUnit ni Pint n’a été exécuté à distance. Le lot sera marqué « Terminé » après réception des résultats locaux.

## 14. Règles d'URL publiques et changement de langue

- Les URL de base restent /fr, /en et /ar ; / redirige vers /fr.
- Les paramètres de diagnostic connus (view=welcome, view=diagnostic, status=200) sont retirés des routes publiques localisées en GET par redirection permanente. Ils ne sont jamais propagés dans le sélecteur de langue ni dans les liens hreflang.
- Sur la boutique, seuls les filtres réellement fonctionnels (q, category_id, cooperative_id, min_price, max_price, sort, page) peuvent accompagner le changement de langue.
- Les routes de panier/commande, les tokens de réinitialisation et les tokens d'invitation conservent uniquement les paramètres nécessaires à leur parcours.
- Les balises canonical continuent de viser l'URL courante sans chaîne de requête.


## 15. Lot P1-Contact — première implémentation (4 décembre 2026)

**Routes publiques localisées :**
- `/{locale}/contact` : affichage du formulaire.
- `POST /{locale}/contact` : traitement limité à 3 envois par période de 10 minutes par limiteur Laravel.

**Champs :** nom complet, téléphone, e-mail, objet et message. Tous sont obligatoires et validés côté serveur (formats et longueurs bornés).

**Protections :**
- CSRF Laravel.
- Champ honeypot invisible ; les soumissions qui le remplissent sont ignorées sans révéler le mécanisme anti-spam.
- Délai minimum de 3 secondes entre l'affichage du formulaire et l'envoi, avec rejet silencieux des soumissions trop rapides ou trop anciennes.
- Limitation des envois par middleware `throttle`.
- Échappement Blade des données dans l'e-mail.
- Adresse destinataire configurée dans `CONTACT_FORM_RECIPIENT`, jamais affichée dans la page publique.
- Destinataire initial : `aredasri@gmail.com`. Le futur changement vers `contact@mahline.com` ne nécessitera qu'une modification de configuration sur le serveur.

**Fichiers ajoutés/modifiés :**
- `app/Support/Http/Controllers/StorefrontContactController.php`
- `app/Mail/StorefrontContactMessage.php`
- `resources/views/storefront/contact.blade.php`
- `resources/views/emails/storefront-contact.blade.php`
- `config/mail.php`, `.env.example`, `routes/web.php`
- dictionnaires storefront FR/AR/EN
- `tests/Feature/Support/StorefrontContactTest.php`

| Vérification | État du code | Validation locale |
|---|---|---|
| Formulaire FR/AR/EN et RTL | Implémenté | À exécuter |
| Validation des cinq champs | Implémentée | À exécuter |
| Honeypot et délai minimum | Implémentés | À exécuter |
| Limitation des envois | Implémentée | À exécuter |
| Destinataire non exposé | Implémenté et couvert par test | À exécuter |
| Envoi e-mail et Reply-To visiteur | Implémenté | À exécuter |

**Commandes de validation locale :**
```bash
php artisan optimize:clear
php artisan test tests/Feature/Support/StorefrontContactTest.php
php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
vendor/bin/pint --test app/Support/Http/Controllers/StorefrontContactController.php app/Mail/StorefrontContactMessage.php tests/Feature/Support/StorefrontContactTest.php
```

Les tests n'ont pas été exécutés à distance. Le lot reste « À tester » jusqu'à confirmation des résultats locaux.


## 16. Lot P1-Tarifs — première implémentation (4 décembre 2026)

**Décision tarifaire validée :** les trois tarifs de référence sont exprimés en HT, avec affichage complémentaire du TTC calculé sur une hypothèse de TVA à 20 %.

| Formule | Mensuel HT | TVA simulée (20 %) | Mensuel TTC |
|---|---:|---:|---:|
| START | 1 299 DH | 259,80 DH | 1 558,80 DH |
| PRO | 1 999 DH | 399,80 DH | 2 398,80 DH |
| BUSINESS | 2 999 DH | 599,80 DH | 3 598,80 DH |

**Précaution fiscale :** le taux de 20 % est une hypothèse de calcul pour la page tarifaire ; le taux applicable à la prestation SaaS devra être confirmé par le conseil comptable/fiscal avant facturation. Les montants HT restent les prix de référence décidés. Aucun contenu détaillé de fonctionnalités, quotas ou niveaux de service par formule n'est inventé à ce stade ; la page renvoie vers Contact pour obtenir un devis et précise que les périmètres seront détaillés dans les conditions commerciales.

**Implémentation :**
- route localisée /{locale}/tarifs, avec redirection /tarifs vers /fr/tarifs ;
- page resources/views/storefront/pricing.blade.php ;
- lien Tarifs dans la navigation publique ;
- montants et textes FR/AR/EN ;
- affichage du prix HT, du TTC et de la note fiscale ;
- test tests/Feature/Support/StorefrontPricingPageTest.php.

| Vérification | État du code | Validation locale |
|---|---|---|
| Tarifs HT et TTC exacts | Implémentés | À exécuter |
| Affichage FR/AR/EN et RTL | Implémenté | À exécuter |
| Navigation et route localisée | Implémentées | À exécuter |
| SEO title/description/canonical | Hérités du layout et localisés | À exécuter |
| Détail des fonctionnalités par formule | Non publié volontairement | Décision commerciale à compléter |

**Commandes locales :**
```bash
php artisan optimize:clear
php artisan test tests/Feature/Support/StorefrontPricingPageTest.php
vendor/bin/pint --test tests/Feature/Support/StorefrontPricingPageTest.php
```

Les tests n'ont pas été exécutés à distance ; le lot reste « À tester » jusqu'à confirmation des résultats sous Laragon.


## 17. Lots P1/P2 — pages institutionnelles (4 décembre 2026)

**Pages ajoutées sur `feature/Marketplace` :**
- `/{locale}/a-propos` — présentation et ambition de MAHLINE ;
- `/{locale}/solution` — système d’information coopératif ;
- `/{locale}/fonctionnalites` — domaines fonctionnels présentés ;
- `/{locale}/faq` — réponses aux questions fréquentes ;
- `/{locale}/partenaires` — possibilités de collaboration, sans prétendre qu'un partenariat est déjà conclu.

Les cinq pages sont disponibles en français, arabe et anglais. Elles utilisent un gabarit commun, des contenus localisés, le sens RTL pour l'arabe, les métadonnées du layout storefront et les routes nommées nécessaires au sélecteur de langue. Les URLs sans préfixe redirigent vers leur version française.

**Précautions de contenu :**
- La page Partenaires présente des pistes de collaboration ; aucun organisme n'est affiché comme partenaire officiel.
- Les réponses FAQ décrivent le périmètre V1 connu : marché marocain, interface trilingue, consultation de la boutique sans compte, compte client requis pour commander, paiement à la livraison et frais calculés par coopérative.
- Les pages ne détaillent pas des quotas ou des fonctions exclusives aux plans START/PRO/BUSINESS, qui restent à définir.
- Les pages légales ne sont pas encore publiées : elles nécessitent les informations exactes de l'entité juridique, de l'hébergeur des données et des traitements concernés.

| Vérification | État du code | Validation locale |
|---|---|---|
| 5 routes localisées | Implémentées | À exécuter |
| Contenus FR/AR/EN | Implémentés | À exécuter |
| Gabarit responsive et RTL | Implémenté | À exécuter |
| Navigation et pied de page | Mis à jour | À exécuter |
| Tests des routes, metas et directions | Ajoutés | À exécuter |
| Pages légales | Bloquées par informations juridiques à confirmer | Non commencées |

**Fichiers principaux :**
- `resources/views/storefront/institutional.blade.php`
- `resources/views/layouts/storefront.blade.php`
- `routes/web.php`
- `lang/fr/storefront.php`, `lang/ar/storefront.php`, `lang/en/storefront.php`
- `tests/Feature/Support/StorefrontInstitutionalPagesTest.php`

**Commandes locales :**
```bash
php artisan optimize:clear
php artisan test tests/Feature/Support/StorefrontInstitutionalPagesTest.php
vendor/bin/pint --test tests/Feature/Support/StorefrontInstitutionalPagesTest.php
```

Les tests n'ont pas été exécutés à distance ; ces pages restent « À tester » jusqu'à validation locale.


## Contrôle de publication des coopératives — décembre 2026

La visibilité Marketplace est désormais conditionnée par une approbation explicite de `super_admin_root`. Le statut `active` est nécessaire mais ne suffit pas.

- Métadonnées : `cooperatives.marketplace_published_at` et `cooperatives.marketplace_published_by`.
- Interface Root : `/root/back-office/cooperative-publications` (route `root.backoffice.cooperative-publications.index`).
- Actions protégées : `PATCH /root/back-office/cooperative-publications/{cooperative}/publish` et `PATCH /root/back-office/cooperative-publications/{cooperative}/unpublish`.
- Événements d'audit : `cooperatives.marketplace_published` et `cooperatives.marketplace_unpublished`.
- La boutique filtrée (`/{locale}/boutique`) et la fiche produit (`/{locale}/boutique/produits/{product}`) exigent une coopérative active ET approuvée.
- Les filtres de coopératives et catégories liées à une coopérative n'exposent que les coopératives approuvées.
- Les services Sales refusent l'ajout au panier et le checkout si la coopérative n'est plus approuvée ; les lignes existantes deviennent indisponibles.
- Point restant : `public/robots.txt` référence `/sitemap.xml`, mais aucun fichier ni route sitemap n'est présent. Le sitemap reste à implémenter avec le filtre de publication.
- Une désactivation, suspension, archivage ou suppression révoque l'approbation. Une réactivation ultérieure exige donc une nouvelle approbation Root.
- Les données privées et historiques sont conservées ; retirer la publication ne supprime ni coopérative, ni produit, ni commande.

État de validation : code intégré sur `feature/Marketplace`, tests ajoutés mais à exécuter localement. Ne pas considérer cette fonctionnalité comme validée en production avant migration, tests ciblés et audit SEO de déploiement.


## 13. Lot C — Sitemap XML dynamique (18 décembre 2026)

Code ajouté sur `feature/Marketplace` : route `/sitemap.xml`, contrôleur dynamique et tests feature. Le sitemap cible les pages institutionnelles localisées, la boutique, les fiches produits admissibles et les coopératives publiées actives. Les catégories sont ajoutées lorsqu'elles sont actives et associées à des produits de coopératives publiées. L'URL de base provient de `APP_URL` (`config('app.url')`).

**Validation locale en attente :** tests `SitemapTest`, liste de route, syntaxe/Pint, puis tests storefront de non-régression. Ne pas considérer le lot terminé avant les résultats verts.


## 18. Lot B/H — Canonical et hreflang conditionnel (18 décembre 2026)

**Implémentation sur `feature/Marketplace` :**
- Les canonical du storefront utilisent désormais `APP_URL` comme domaine principal et reconstruisent l'URL de route sans paramètres de recherche, filtres, tri ni pagination.
- L'URL Open Graph utilise également le domaine configuré et le chemin courant sans query string.
- Les pages institutionnelles statiques conservent leurs hreflang FR/AR/EN, car leurs contenus sont disponibles dans les trois dictionnaires.
- Les fiches produits ne publient que les hreflang correspondant à une traduction non vide du nom du produit ; le français représente le contenu source.
- Les fiches coopératives ne déclarent que les langues disposant d'une traduction du nom de la coopérative. Les pages de catégorie coopérative appliquent aussi le contrôle de traduction du nom de la catégorie.
- Ajout de tests ciblés pour canonical sur domaine principal, exclusion des paramètres et hreflang de fiche coopérative.

**Fichier principal :** `resources/views/layouts/storefront.blade.php`  
**Test ajouté :** `tests/Feature/Support/StorefrontSeoCanonicalHreflangTest.php`

| Vérification | État code | Validation locale |
|---|---|---|
| Canonical domaine APP_URL | Implémenté | À exécuter |
| Canonical sans query string | Implémenté | À exécuter |
| Open Graph URL domaine principal | Implémenté | À exécuter |
| Hreflang produit selon traduction | Implémenté | À exécuter |
| Hreflang coopérative/catégorie selon traduction | Implémenté | À exécuter |
| Tests canonical/hreflang | Ajoutés | À exécuter |

**Commandes locales :**
```bash
php artisan optimize:clear
php artisan test tests/Feature/Support/StorefrontSeoCanonicalHreflangTest.php
php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
php artisan test tests/Feature/Support/SitemapTest.php
vendor/bin/pint --test resources/views/layouts/storefront.blade.php tests/Feature/Support/StorefrontSeoCanonicalHreflangTest.php
```

Tests et Pint non exécutés à distance ; lot en attente de validation Laragon.


### Contrôle complémentaire — éligibilité des URLs du sitemap (18 décembre 2026)

Le sitemap a été renforcé pour éviter les URLs de fiches sans traduction réelle et les pages catégories qui ne correspondent pas au périmètre public de la coopérative :

- Les fiches coopératives n'ajoutent que le français source et les langues dont le nom traduit est renseigné.
- Les fiches produits suivent la disponibilité des traductions du produit, conformément à la règle hreflang de la fiche.
- Les catégories doivent être actives, reliées à au moins un produit réellement visible selon les mêmes critères de publication, d'activité, d'unité et de prix que la boutique.
- Une catégorie propre à une coopérative ne peut être rattachée dans le sitemap qu'à des produits de cette coopérative ; une catégorie globale peut être proposée pour chaque coopérative disposant d'un produit visible.
- Les URLs de catégorie ne sont générées que pour l'intersection des langues disponibles de la catégorie et de la coopérative.

Un test vérifie désormais qu'une fiche coopérative sans traduction arabe/anglaise n'est pas ajoutée dans ces langues. Validation PHPUnit et Pint locale encore requise ; le code ne doit pas être considéré comme validé avant exécution sous Laragon.
