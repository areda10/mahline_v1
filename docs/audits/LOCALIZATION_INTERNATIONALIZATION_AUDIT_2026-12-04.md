# Audit d'intégration multilingue MAHLINE — 2026-12-04

## 1. Périmètre et méthode

Audit statique du dépôt `areda10/mahline_v1`, branche `feature/Marketplace`, tête examinée : `5fa83d672fa6c48d5d9939d757cf1272e0a542ca`.

Décisions produit retenues :
- Langues V1 : français (`fr`), arabe (`ar`) et anglais (`en`).
- Langue publique par défaut : français.
- Routes publiques localisées sous `/{locale}`.
- Arabe en RTL ; français et anglais en LTR.
- Parcours d'accès client inclus : connexion, inscription, vérification e-mail et réinitialisation du mot de passe.
- Les espaces privés doivent rester protégés ; ils ne doivent pas être rendus publics ni indexables par le simple ajout d'un préfixe de langue.

Méthode : inspection des routes, configuration Laravel, middleware, fichiers de langue, vues, contrôleurs, notifications et tests. Cet audit n'est pas une exécution de l'application. Aucun test PHPUnit, Pint ou parcours navigateur n'a été exécuté sur Laragon.

## 2. Synthèse

**Conclusion : intégration partielle — non prête pour une mise en production multilingue complète.**

La base technique du storefront et des pages d'accès client est présente et les trois langues ont des jeux de clés cohérents dans les namespaces existants. En revanche, la localisation ne couvre pas encore l'ensemble de l'application : les espaces privés client et les espaces internes restent principalement en français, plusieurs notifications et e-mails restent monolingues, le format monétaire serveur est fixe et le contenu catalogue n'a pas de modèle de traduction.

## 3. Points conformes

### 3.1 Routage public
- Les routes publiques principales sont regroupées sous `/{locale}` avec contrainte `fr|ar|en`.
- Le middleware `SetStorefrontLocale` valide la langue, applique `app()->setLocale()` et définit le paramètre de génération d'URL.
- La racine `/` redirige un visiteur vers le storefront français.
- Une langue non prise en charge comme `/es` est rejetée.
- Des redirections 301 existent pour plusieurs anciennes URL publiques et anciennes URL d'accès client.
- Les paramètres de requête des anciens liens de vérification et de réinitialisation sont conservés par les redirections.
- Le panier et le checkout utilisent le groupe de routes localisées.

### 3.2 Accès client
- Les écrans de connexion, inscription, avis de vérification, oubli et réinitialisation du mot de passe ont des routes localisées.
- Les middlewares `guest` et les limitations `throttle` sont conservés sur les endpoints concernés.
- Les routes privées du client (tableau de bord, commandes, profil, sécurité) restent hors du groupe public localisé et continuent d'exiger authentification, session active et rôle client.
- Les pages d'accès client ont `noindex,nofollow`.
- La langue choisie à l'inscription est enregistrée dans `users.locale`.
- Les e-mails de vérification et de réinitialisation du mot de passe client utilisent les traductions FR/AR/EN et des URL localisées.

### 3.3 Cohérence des dictionnaires existants
Comparaison des clés de premier niveau dans les fichiers existants :
- `customer.php` : 55 clés dans chacune des trois langues, sans clé manquante.
- `storefront.php` : 157 clés dans chacune des trois langues, sans clé manquante.
- `validation.php` : 13 clés dans chacune des trois langues, sans clé manquante.

Cette parité confirme la cohérence structurelle des dictionnaires présents ; elle ne prouve pas que toutes les chaînes affichées dans l'application utilisent ces dictionnaires.

## 4. Anomalies et écarts

### P0 — Configuration par défaut incohérente
Fichier : `config/app.php`

- `APP_LOCALE` retombe actuellement sur `en`.
- `APP_FALLBACK_LOCALE` retombe actuellement sur `en`.
- La décision produit est pourtant le français par défaut.

Impact : hors du middleware du storefront, les messages Laravel, validations non couvertes, e-mails génériques et pages internes peuvent retomber en anglais. Le comportement réel dépend aussi des valeurs présentes dans le `.env`, qui n'ont pas été inspectées.

Correction recommandée : définir le français comme valeur par défaut et comme fallback explicite, puis vérifier les éventuelles surcharges d'environnement.

### P1 — Les espaces privés ne sont pas multilingues
Fichiers représentatifs :
- `resources/views/layouts/customer.blade.php`
- `resources/views/customer/dashboard.blade.php`
- `resources/views/customer/orders/*`
- `resources/views/customer/profile/*`
- `resources/views/finance/*`
- `resources/views/orders/*`
- `resources/views/identity/*`

Constats :
- Le layout client déclare explicitement `lang="fr"` et les libellés de navigation sont écrits en français.
- Le tableau de bord client contient des chaînes françaises directement dans Blade.
- La langue stockée dans `users.locale` n'est pas appliquée au layout privé du client.
- Aucun sélecteur de langue n'est visible dans le layout client.
- Les espaces root, super administrateur, responsable de coopérative, collaborateur et transporteur n'ont pas de couche de traduction commune identifiée dans les vues inspectées.

Impact : un client inscrit en arabe ou en anglais retrouve un espace privé français après connexion. Les utilisateurs internes ne disposent pas d'une interface complète en trois langues.

Correction recommandée : étendre progressivement la localisation aux espaces privés sans exposer leurs routes, en appliquant la langue du compte à la requête authentifiée et en gardant les contrôles de rôle/session existants.

### P1 — Notifications et e-mails métier majoritairement monolingues
Fichiers inspectés :
- `CustomerEmailChangeNotification.php`
- `CustomerEmailChangedNotification.php`
- `CustomerOrderLifecycleNotification.php`
- `CustomerOrderCancelledNotification.php`
- `OrderPreparationStartedNotification.php`
- `OrderReadyForShipmentNotification.php`
- `InvoiceIssuedNotification.php`
- `CodReceiptIssuedNotification.php`

Constats :
- Les e-mails de vérification et de réinitialisation client sont localisés.
- Les e-mails de changement d'adresse e-mail restent en français.
- Les notifications de cycle de commande, d'annulation, de préparation, d'expédition et de finance contiennent des titres/messages français codés en dur.
- Les notifications de commande utilisent un titre et un message construits en amont ; la langue du destinataire n'est pas appliquée de manière centralisée.

Impact : l'interface peut être en arabe ou anglais tandis que les notifications reçues restent en français.

Correction recommandée : définir un catalogue d'événements et de clés de notification traduisibles, puis résoudre la langue à partir du destinataire au moment de la génération. Ne pas traduire les noms, références, motifs saisis par les utilisateurs ou données métier comme s'il s'agissait de libellés d'interface.

### P1 — Contenu catalogue non traduisible
Fichiers représentatifs : vues storefront produit et catalogue.

Constats :
- Les libellés de l'interface sont traduits.
- Les valeurs dynamiques `product.name`, descriptions, labels de variantes, noms/descriptions de catégories et noms/descriptions de coopératives sont affichés directement depuis les données métier.
- Aucun mécanisme de contenu multilingue (table de traduction, JSON localisé ou champs par langue) n'a été identifié dans le périmètre inspecté.

Impact : sélectionner /ar ou /en ne traduit pas le contenu fourni par les coopératives. Le storefront est trilingue pour son interface, pas pour son catalogue.

Correction recommandée : décider d'un modèle de contenu multilingue, avec langue source et traductions facultatives, règles de fallback et gestion par les coopératives. Ne pas écraser les données métier existantes.

### P1 — Format monétaire incohérent selon le rendu
Fichier : `app/Core/Helpers/helpers.php`

- `mahline_money()` utilise toujours `number_format($amount, 2, '.', ',')`, indépendamment de la langue.
- Le JavaScript du storefront utilise `toLocaleString()` avec `fr-MA`, `ar-MA` ou `en-MA`, mais ajoute ensuite le suffixe fixe `DH`.

Impact : les prix rendus côté serveur et côté navigateur peuvent avoir des conventions différentes sur une même page. Les nombres, séparateurs et devise ne sont pas centralisés par locale.

Correction recommandée : centraliser le formatage monétaire côté serveur et navigateur, conserver MAD/DH selon une convention décidée, et tester les trois locales.

### P1 — Traductions de validation incomplètes
Fichiers : `lang/{fr,ar,en}/validation.php`

- Chaque fichier contient seulement 13 clés de premier niveau.
- Les règles communes présentes incluent notamment `required`, `email`, `string`, `numeric`, `integer`, `confirmed`, `unique`, `regex`, `min`, `max` et `between`.
- Les règles Laravel utilisées ailleurs dans l'application peuvent retomber sur les traductions framework par défaut.
- Les attributs personnalisés ne couvrent actuellement qu'un petit ensemble de champs client/adresse.

Impact : les formulaires peuvent mélanger arabe/français/anglais au sein du même message d'erreur.

Correction recommandée : inventorier les règles réellement utilisées dans les Form Requests et compléter les traductions par langue, y compris les attributs métiers et les messages personnalisés.

### P1 — RTL seulement déclaré, pas validé visuellement
Fichiers : `layouts/storefront.blade.php` et vues d'accès client.

- Les documents publics et les pages d'accès définissent bien `dir="rtl"` pour l'arabe.
- Les champs e-mail et mot de passe sont volontairement en LTR, ce qui est adapté.
- Aucun jeu de règles RTL dédié ni tests visuels automatisés n'ont été identifiés.
- Les feuilles de style comportent des propriétés physiques (par exemple gauche/droite) qui nécessitent une vérification en arabe.

Impact : l'attribut HTML est correct, mais cela ne garantit pas que menus, tableaux, icônes, formulaires, alignements et composants soient réellement utilisables en RTL.

Correction recommandée : ajouter des règles logiques CSS (`margin-inline`, `padding-inline`, `inset-inline`) et une recette de contrôle RTL sur mobile et desktop.

### P2 — SEO multilingue incomplet
Fichier : `resources/views/layouts/storefront.blade.php`

- Le titre et la meta description du storefront sont traduits.
- Les liens du sélecteur de langue portent `hreflang` comme attribut HTML de lien, mais aucun `<link rel="alternate" hreflang="…">` n'est défini dans le `<head>`.
- Aucun canonical localisé n'est visible dans le layout inspecté.
- Les pages panier/checkout et accès client sont correctement marquées noindex dans les vues/layouts inspectés ; les pages privées ne sont pas destinées à l'indexation.

Impact : Google ne reçoit pas encore les signaux SEO complets pour les variantes linguistiques des pages publiques.

Correction recommandée : générer les alternates hreflang et canonical uniquement pour les pages publiques indexables, et relier les variantes équivalentes FR/AR/EN. Ne jamais publier de sitemap d'URL privées.

### P2 — Couverture de tests trop étroite
Fichier : `tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php`

Tests présents :
- redirection racine vers FR ;
- code langue et direction HTML sur la page d'accueil ;
- rejet d'une langue inconnue ;
- absence des routes privées client sous préfixe de langue ;
- redirections d'anciennes URL ;
- affichage de quelques écrans d'accès client dans plusieurs langues ;
- noindex sur les pages d'accès.

Manques :
- parité automatique de toutes les clés de traduction ;
- tests de chaque route localisée et de ses formulaires POST ;
- conservation des filtres et paramètres lors du changement de langue ;
- tests des e-mails réellement générés dans chaque langue ;
- tests des notifications par langue du destinataire ;
- tests de locale du client après authentification ;
- tests des formats monétaires/dates ;
- tests RTL au-delà de l'attribut `dir` ;
- tests des traductions des erreurs de validation et des réponses JSON.

La suite locale complète et Pint restent à exécuter après les dernières corrections de syntaxe déjà poussées sur la branche.

## 5. Risques de routage et sécurité

Points positifs :
- Les routes publiques localisées sont séparées des routes privées client.
- Les endpoints d'authentification client conservent leurs contrôles `guest`, `throttle`, rôle, session et vérification.
- L'ajout de préfixes linguistiques n'a pas été appliqué aux dashboards privés.
- Les pages d'accès client et le panier/checkout ne sont pas destinés à l'indexation.

Points à surveiller :
- Les routes nommées `customer.login`, `customer.password.*` et `customer.verification.*` exigent désormais le paramètre `locale` lorsqu'aucun défaut d'URL n'est défini. Tous les appels depuis les contrôleurs, vues, notifications, tests et tâches asynchrones doivent fournir une locale explicite ou s'exécuter dans un contexte localisé.
- Le middleware définit des URL defaults pour la requête localisée. Les redirections vers les routes privées doivent continuer à neutraliser ce défaut afin d'éviter que `locale` ne soit ajouté par erreur à une URL privée.
- Les tâches en queue doivent toujours recevoir explicitement la locale du destinataire ; elles ne doivent pas dépendre de la locale globale de la requête web.

## 6. Plan de remédiation recommandé

| Lot | Périmètre | Livrable attendu |
|---|---|---|
| L0 | Configuration et stabilité | Français par défaut/fallback, syntaxe PHP valide, URLs de routes sans locale implicite cassée |
| L1 | Couche i18n commune | Résolution de locale par requête/utilisateur, dictionnaires complets, fallback explicite, helpers de formatage |
| L2 | Storefront + accès client | Finaliser formulaires, validations, RTL, prix, erreurs JSON et tests de parcours |
| L3 | Espace client privé | Dashboard, commandes, profil/adresses, sécurité, factures, reçus, notifications |
| L4 | Espaces internes | Root, super_admin, cooperative_admin, user et delivery_carrier, sans changer les politiques d'accès |
| L5 | Communications métier | E-mails, notifications database/mail, invitations, sécurité, finance et livraison |
| L6 | Contenu et SEO | Traductions de catalogue, hreflang, canonical, sitemap localisé des seules pages publiques indexables |
| L7 | Validation finale | Tests de parité, tests fonctionnels FR/AR/EN, tests RTL, Pint, suite complète et vérification navigateur |

## 7. Critères de sortie avant déclaration « multilingue V1 terminée »

- Français, arabe et anglais sont complets sur tous les écrans du périmètre V1 décidé.
- Aucun texte d'interface codé en dur ne subsiste dans les vues de ce périmètre.
- Chaque clé de traduction existe dans les trois langues.
- La langue du compte client est conservée et appliquée dans l'espace privé.
- Les e-mails et notifications métier sont rendus dans la langue du destinataire.
- Les erreurs de validation et les réponses visibles côté navigateur sont localisées.
- Les montants, nombres et dates ont un format cohérent dans les trois langues.
- L'arabe est visuellement RTL sur desktop et mobile.
- Les routes privées restent protégées et non indexables.
- Les pages publiques ont canonical/hreflang corrects.
- Tests ciblés, Pint et suite complète passent localement.

## 8. État de validation

- Audit statique du code de la branche : effectué.
- Tests exécutés par cet audit : aucun.
- Tests Laragon : à exécuter par le développeur.
- Déploiement / validation sur domaine public : non effectué.
- Aucun merge vers `main`.


---

## 9. Contrôle après implémentation L0/L1 — 2026-12-04

### 9.1 Modifications constatées sur feature/Marketplace

- config/app.php : les valeurs de repli de APP_LOCALE et APP_FALLBACK_LOCALE sont désormais fr.
- .env.example : les deux variables sont également définies à fr. Le fichier .env local de chaque environnement reste à vérifier séparément.
- Nouveau middleware App\Support\Http\Middleware\ApplyUserLocale : les routes avec un paramètre locale pris en charge conservent la priorité ; les requêtes privées utilisent ensuite users.locale si la valeur appartient à fr, ar ou en, sinon la langue de l'application. Aucun paramètre d'URL n'est ajouté par ce middleware.
- bootstrap/app.php : le middleware est ajouté au groupe web, sans remplacer ni retirer les middlewares d'authentification, de session, de rôle, de confiance appareil ou de protection des sessions.
- mahline_money() : le format numérique serveur dépend maintenant de la locale active ; NumberFormatter est utilisé lorsqu'il est disponible, avec un repli PHP sans dépendance à l'extension Intl. La devise est conservée et aucune conversion n'est effectuée.
- lang/{fr,ar,en}/validation.php : couverture étendue des règles Laravel communes, des variantes numériques/fichier/texte/tableau, des attributs métiers et des clés de messages personnalisés.
- StorefrontLocaleRoutingTest : ajout de tests de parité des clés de validation, de formatage monétaire, de résolution de langue du compte et de fallback sur une locale non prise en charge.

### 9.2 Résultat du contrôle statique

- La configuration, le middleware, son enregistrement, le helper et les trois dictionnaires ont été relus après écriture sur la branche.
- Les trois dictionnaires de validation ont la même structure de premier niveau et la même structure d'attributs.
- Les tests ajoutés couvrent le contrat du middleware et du helper, mais ils n'ont pas été exécutés dans l'environnement Laragon.
- Le .env local n'est pas accessible depuis cette inspection. S'il contient encore APP_LOCALE=en ou APP_FALLBACK_LOCALE=en, ces valeurs prévalent sur les valeurs de repli du fichier de configuration.
- La parité des clés n'est pas une preuve de qualité linguistique exhaustive. Les règles personnalisées utilisées par les Form Requests doivent encore être inventoriées et traduites au fil des lots.
- Le formatage du JavaScript storefront et les dates ne sont pas encore centralisés avec le helper PHP.
- Les pages privées n'ont pas encore toutes un html lang / dir dynamique ni leurs chaînes traduites ; cela relève des lots L3 et L4.

### 9.3 État actualisé

**L0 : implémenté statiquement, validation locale en attente.**

**L1 : socle commun implémenté, couverture à compléter au fil des formulaires et des écrans.** La résolution de langue des requêtes web, les valeurs par défaut, le format monétaire serveur et les dictionnaires de validation communs sont en place. Le catalogue de dates, les formats JavaScript, les attributs de validation spécifiques et le contexte de langue des tâches asynchrones restent à traiter dans les lots concernés.

Aucun test PHPUnit, Pint, build frontend ou parcours navigateur n'a été exécuté par cette modification. Aucun merge vers main.


## Addendum — tests automatisés — 7 décembre 2026

La suite complète `php artisan test` est rapportée verte par l'utilisateur sur Laragon. Cette information met à jour le statut des tests automatisés, mais ne transforme pas les contrôles statiques en recette visuelle ou linguistique. Les parcours FR/AR/EN doivent encore être parcourus dans le navigateur, en particulier le RTL, les emails, les documents PDF et les liens publics.


## Addendum de portée — 7 décembre 2026

Le présent document reste un audit i18n daté du 4 décembre et ne doit pas être utilisé comme état actuel exhaustif. L'implémentation a évolué depuis cette photographie. Voir docs/localization/LOCALIZATION_IMPLEMENTATION_ROADMAP.md pour le registre de progression et docs/audits/LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md avec son addendum daté. Pour le domaine d'adresses et les contrats, la référence de code est docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md.
