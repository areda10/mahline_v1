# MAHLINE — Stratégie et plan d'implémentation SEO V1

- **Branche de travail :** `feature/Marketplace`
- **Domaine canonique retenu :** `https://mahline.com` (achat et disponibilité non confirmés)
- **Marché initial :** Maroc
- **Langues V1 :** français (`fr`), arabe (`ar`) et anglais (`en`)
- **État au démarrage :** application en développement local ; aucune indexation publique possible depuis localhost.
- **Méthode :** lots successifs, tests locaux, revue et mise à jour documentaire. Aucun merge vers `main` sans demande explicite.

> Ce document distingue les constats de l'audit statique, les décisions de conception et les fonctionnalités non encore implémentées. La présence d'une tâche dans la feuille de route ne signifie pas qu'elle est livrée.

## 1. Objectifs et règles

1. Référencer uniquement les pages réellement publiques, accessibles sans authentification et présentant un contenu utile.
2. Conserver les contrôles Laravel, Policies et règles Media comme seule frontière de sécurité ; les directives SEO ne remplacent jamais l'autorisation.
3. Ne jamais publier dans le sitemap les paniers, checkouts, comptes, profils privés, commandes, factures privées, back-offices, médias privés ou URLs de recherche/tri.
4. Utiliser des URLs absolues sur le domaine canonique `https://mahline.com` en production. Ne jamais générer des URLs canoniques `localhost`.
5. Pour les versions linguistiques, produire un contenu traduit réel, des URLs distinctes et des liens réciproques `hreflang`. Ne pas déclarer une traduction qui n'existe pas.
6. Ne pas rediriger automatiquement les robots ou utilisateurs uniquement selon leur adresse IP ou leur langue du navigateur ; proposer un sélecteur de langue et une stratégie de repli explicite.
7. Le domaine `.com` est le choix du propriétaire, mais son enregistrement, sa disponibilité et les droits sur la marque MAHLINE restent à vérifier.

## 2. Audit statique initial

Audit effectué sur l'arbre Git de `feature/Marketplace` au commit de référence `be80f8d397483457338a77c7c7f30358e95231f6`. Il ne constitue ni une recette navigateur, ni une exécution PHPUnit.

| Élément | Constat vérifié | Suite |
|---|---|---|
| Boutique publique | Routes `/boutique` et `/boutique/produits/{product}` présentes | Conserver et améliorer |
| Visibilité produit | Contrôleur filtre les produits actifs et applique les règles de publication | Tester les cas limites |
| Slug produit | Champ slug présent mais route actuelle contrainte par ULID | Concevoir migration d'URL et redirections |
| Coopératives | Affichées dans le filtre de la boutique ; page publique individuelle non identifiée dans le périmètre examiné | Créer les vitrines publiques |
| Catégories | Filtre par catégorie présent ; page SEO dédiée non identifiée | Créer les pages dédiées |
| Title / description | Sections Blade présentes sur les pages boutique et produit | Rendre localisées et robustes |
| Canonical | Balise non identifiée dans le layout inspecté | Ajouter |
| Open Graph / Twitter | Balises non identifiées dans le layout inspecté | Ajouter |
| Données structurées | JSON-LD non identifié | Ajouter après validation des données |
| Sitemap | Générateur ou route sitemap non identifié | Créer sitemap dynamique |
| robots.txt | Fichier statique présent, sans déclaration sitemap avant Lot A | Déclarer sitemap canonique |
| Multilingue SEO | Le layout inspecté utilise `lang="fr"`, sans architecture URL localisée identifiée | Concevoir avant déploiement |
| Tests SEO | Suite dédiée non identifiée dans le périmètre examiné | Ajouter par lot |

## 3. Décisions d'architecture SEO

### 3.1 Langues et URLs

Stratégie cible recommandée :
- `/fr/...` pour le français ;
- `/ar/...` pour l'arabe ;
- `/en/...` pour l'anglais.

La langue par défaut visible peut être le français pour le marché marocain, mais ce choix doit être implémenté explicitement. Toute page traduite doit avoir une URL canonique dans sa propre langue et un ensemble cohérent de liens `hreflang` (`fr-MA`, `ar-MA`, `en`, ainsi qu'un éventuel `x-default` uniquement si une page de sélection neutre existe). Ne pas utiliser `hreflang` vers une traduction absente.

Les slugs peuvent être localisés à terme. La première livraison peut conserver des slugs stables partagés entre langues si les URLs restent distinctes et les métadonnées/contenus traduits.

### 3.2 Pages publiques indexables cibles

- Accueil et pages institutionnelles.
- Liste publique des coopératives et vitrines individuelles actives.
- Boutique, pages produits publiés et actifs.
- Pages catégories actives avec contenu éditorial distinct.
- Guides/articles publics si un module éditorial est livré.

Les paramètres de recherche, tri, pagination et filtres ne doivent pas créer une infinité de pages indexables. Une politique de canonical/noindex sera définie pour chaque famille d'URL.

### 3.3 Pages non indexables

- Connexion, inscription, réinitialisation et vérification de compte.
- Panier, checkout, confirmation et endpoints d'actions.
- Dashboard, profils, commandes, factures et données client.
- Root, super_admin, cooperative_admin, user et espaces transporteur.
- Endpoints privés/API, notifications, ressources privées Media.
- Pages d'erreur, prévisualisations et environnements de test.

La directive `noindex` devra être renvoyée par le serveur (meta robots ou en-tête X-Robots-Tag selon le type de réponse) lorsque nécessaire. Ne pas compter sur `robots.txt` pour empêcher l'indexation.

## 4. Lots de réalisation

| Lot | Contenu | Critère de sortie |
|---|---|---|
| A — Socle et audit | Décisions, robots, domaine canonique, registre des constats | Documenté ; robots référence le sitemap prévu |
| B — Fondation multilingue | Locale, préfixes de langue, sélecteur, traductions de navigation et pages publiques prioritaires | Tests de résolution locale, fallback et URLs |
| C — Métadonnées | Title, description, canonical, robots, Open Graph, Twitter Cards, lang/dir | Tests HTML pour chaque locale |
| D — Sitemap et crawl | Sitemap XML dynamique, robots par environnement, exclusion des contenus privés | Tests inclusion/exclusion et URLs absolues |
| E — URLs métier | Slugs produits, pages catégories, vitrines coopératives et redirections | Tests de collision, visibilité, 404/301 |
| F — Données structurées | Organization, WebSite, BreadcrumbList, Product et Offer selon données réellement disponibles | JSON-LD valide et conforme au HTML visible |
| G — Performance et images | Dimensions, alt, formats, chargement, cache, Core Web Vitals | Mesures et non-régression |
| H — Mise en ligne et indexation | Domaine, HTTPS, Search Console, Bing, sitemap, Analytics/consentement | Contrôles de production et suivi |

## 5. Sécurité et règles métier de publication

- Un produit n'est publiable que si le contrôleur public le considère visible selon les règles métier actuelles.
- Une coopérative inactive ou non publiable ne doit pas avoir de page indexable.
- Une image produit ne doit être exposée que par le flux Media public autorisé ; aucune URL privée ne doit être injectée dans les métadonnées ou JSON-LD.
- Les données structurées doivent refléter le prix, la devise, la disponibilité et le nom réellement affichés ; ne jamais inventer une note, un avis, un stock ou un prix.
- Les coordonnées d'une coopérative ne sont publiées que si elles sont explicitement destinées à l'espace public.
- Les pages authentifiées restent protégées par les middlewares et Policies, indépendamment de leur statut SEO.

## 6. Tests à ajouter

- `SeoLocaleRoutingTest`
- `SeoLocalizedMetadataTest`
- `SeoCanonicalUrlTest`
- `SeoRobotsPolicyTest`
- `SeoSitemapTest`
- `SeoProductVisibilityTest`
- `SeoCooperativeVisibilityTest`
- `SeoCategoryVisibilityTest`
- `SeoPrivatePagesNoIndexTest`
- `SeoStructuredDataTest`
- `SeoHreflangTest`

Les tests doivent vérifier les statuts HTTP, le contenu HTML/XML et l'absence de fuite d'identifiants ou de médias privés. Les tests écrits ne sont pas réputés validés avant exécution locale.

## 7. Procédure locale puis production

### Local
1. Développer et tester les routes et contenus localisés.
2. Vérifier le HTML avec le navigateur et les tests HTTP.
3. Vérifier que les URLs de production sont générées uniquement avec une configuration de test dédiée, jamais comme domaine public réellement accessible.
4. Exécuter les tests ciblés, Pint et la suite locale selon le périmètre du lot.

### Production
1. Enregistrer `mahline.com) au nom du titulaire légitime et activer le renouvellement automatique.
2. Configurer DNS, HTTPS et `APP_URL=https://mahline.com`.
3. Vérifier redirections HTTP vers HTTPS et domaine canonique.
4. Vérifier robots.txt, sitemap, locales, canonical, hreflang et réponses noindex.
5. Vérifier la propriété du domaine dans Google Search Console et Bing Webmaster Tools.
6. Soumettre le sitemap puis suivre couverture, impressions, clics, erreurs et pages exclues.

## 8. État du Lot A

- [x] Choix du domaine canonique documenté : `https://mahline.com`.
- [x] Marché Maroc et langues fr/ar/en confirmés.
- [x] Audit statique initial documenté.
- [x] Déclaration du sitemap cible dans `public/robots.txt`.
- [ ] Générateur sitemap : Lot D.
- [ ] URLs localisées : Lot B.
- [ ] Balises canonical/hreflang/OG : Lot C.
- [ ] Tests applicatifs SEO : Lots B à F.
- [ ] Achat domaine et indexation : après déploiement.

**Validation Lot A :** préparation documentaire et directive robots uniquement. Aucun test Laravel/PHPUnit ni test navigateur n'a été exécuté par cette modification.


## Lot B — socle de routage multilingue

Statut : implémentation initiale du routage public livrée sur `feature/Marketplace`, validation locale requise.

- Français par défaut : `/` redirige vers `/fr` pour les visiteurs.
- Accueils publics : `/fr`, `/ar`, `/en`.
- Boutique, fiches produits, panier et endpoints du panier utilisent le préfixe de langue.
- Les anciennes URL publiques `/boutique`, `/boutique/produits/{product}` et `/panier` redirigent en 301 vers leurs chemins français.
- Le middleware `SetStorefrontLocale` limite les locales à `fr`, `ar`, `en`, applique la locale Laravel et fournit le paramètre aux liens nommés.
- Le layout public expose `lang` et `dir` dynamiques : arabe RTL, français et anglais LTR.
- Les écrans d'accès client (connexion, inscription, vérification e-mail, mot de passe oublié/réinitialisation) sont inclus dans le groupe localisé. Le tableau de bord, les commandes, le profil, la finance et les autres espaces authentifiés restent hors de ce groupe.

Les vues d'accueil, boutique, fiche produit, panier, checkout et accès client disposent maintenant de contenus FR/AR/EN. Les écrans d'accès et les parcours transactionnels sont `noindex,nofollow`. Les pages catégories et coopératives dédiées ne sont pas encore des routes existantes. Canonical/hreflang seront traités au Lot C ; sitemap au Lot D.


### Validation locale du Lot B — 3 décembre 2026

Validation communiquée après exécution sur Laragon par le développeur :

- `php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php` : **PASS**.
- `php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php` : **PASS**.
- Le test des fiches produits a confirmé la correction de la signature du contrôleur localisé : `show(string $locale, string $product)`. Le paramètre de langue n'est plus utilisé comme identifiant produit.
- Les règles de visibilité/publication du catalogue n'ont pas été assouplies.
- Commit de correction testé : `72d3256d84ca63f60df5701956836034703a5327`.

Périmètre de validation : ces deux fichiers de tests uniquement. La suite complète, Pint, la traduction exhaustive et la vérification navigateur restent à effectuer.


### Extension du Lot B — traduction des pages et accès client

Code ajouté sur `feature/Marketplace` :

- Routage localisé des écrans client : `/{locale}/customer/login`, `register`, `password/forgot`, `password/reset`, `verification/notice`, `verification/verify` et `verification/resend`.
- Traductions PHP FR/AR/EN pour les écrans d'accès client, les textes de la boutique, des fiches produit, du panier, du checkout et les principaux messages de validation.
- E-mails de vérification et de réinitialisation du mot de passe client traduits selon la langue enregistrée du compte.
- Direction `rtl` pour l'arabe et `ltr` pour le français/anglais ; sélecteurs de langue sur les écrans client.
- Les liens de vérification et de réinitialisation sont générés avec la langue du compte. La configuration `app.password_reset_url` reste prise en compte.
- Les anciennes URL GET d'accès client redirigent vers leur équivalent français.
- Les pages d'accès, panier et checkout portent `noindex,nofollow`. Les routes du tableau de bord, commandes, profil, finance et back-office ne sont pas déplacées sous le préfixe de langue.
- Les middlewares `guest`, les limitations `throttle`, la validation des jetons, l'expiration des liens et les règles d'activation restent en place.

**Validation à effectuer par le développeur localement :** les nouveaux tests de routage client, les tests Identity/password/registration, la suite complète, Pint et les parcours navigateur FR/AR/EN. Aucun de ces résultats n'est déclaré PASS par cette mise à jour distante.
