# Audit de l’intégration multilingue MAHLINE — 2026-12-04

Branche auditée : feature/Marketplace  
Langues cibles : fr / ar / en  
Langue par défaut : fr  
Périmètre : code ajouté pendant les lots L0 à L6, contrôle statique après écriture.

## 1. Synthèse

L’intégration est nettement avancée, mais **la V1 trilingue ne doit pas encore être déclarée prête pour production**. Les fondations de locale, les écrans principaux client, les espaces de navigation des rôles, les notifications ciblées et les premières traductions de contenu catalogue sont présents. La validation d’exécution reste à faire dans Laragon.

## 2. Résultats par lot

| Lot | État constaté | Résultat |
|---|---|---|
| L0 | Implémenté statiquement | Français par défaut dans config/app.php et .env.example ; locale privée résolue depuis le compte ; route publique explicite prioritaire. Vérifier le .env local. |
| L1 | Implémenté statiquement | ApplyUserLocale, formatage monétaire et numérique, dictionnaires de validation communs FR/AR/EN, tests de contrat ajoutés. |
| L2 | Partiel avancé | Panier/checkout, libellés de storefront, formats monétaires JS, HTML lang/dir, erreurs de validation et SEO hreflang/canonical publics. Les formulaires publics et messages JSON doivent encore être parcourus exhaustivement. |
| L3 | Partiel avancé | Langue persistante sélectionnable dans l’espace client ; navigation, dashboard, historique/détail des commandes, profil/adresses, factures et reçus traduits. Les autres pages client et les états secondaires doivent encore être inventoriés. |
| L4 | Partiel | Préférence de langue générique protégée pour les utilisateurs authentifiés ; layouts root/admin/user/carrier avec lang/dir et sélecteur ; dashboards principaux et missions transporteur traduits. Les écrans métiers internes restent nombreux et majoritairement français. |
| L5 | Partiel | Notifications de facture, reçu COD, annulation, préparation et prêt à expédier utilisent la locale du destinataire ; e-mails de changement d’adresse e-mail localisés. Le message/titre transmis par certains événements génériques et l’inventaire complet des événements restent à traiter. |
| L6 | Fondation implémentée | Colonnes JSON nullable translations pour products/categories/cooperatives ; formulaires de saisie AR/EN ; fallback non destructif vers le texte source ; affichage localisé du catalogue public ; canonical et hreflang. Variantes, autres contenus métier, sitemap multilingue et audit des URLs restent à compléter. |
| L7 | Tests ajoutés, exécution en attente | Tests de parité des dictionnaires, middleware, validation arabe, formatage, fallback catalogue, notification facture et SEO. PHPUnit, Pint, migration réelle et contrôle visuel non exécutés. |

## 3. Contrôles statiques réalisés

### Configuration et routage
- Les valeurs de repli de APP_LOCALE et APP_FALLBACK_LOCALE sont fr dans config/app.php et .env.example.
- ApplyUserLocale est ajouté au groupe web après les middlewares de session ; il ne remplace aucun middleware d’authentification ou d’autorisation.
- Les routes publiques avec locale explicite conservent la priorité.
- La préférence de langue générique exige auth et EnsureActiveAuthenticationSession.
- La préférence client reste dans le groupe protégé customer/profile.
- Aucun préfixe locale n’a été ajouté aux routes privées.

### Dictionnaires
Les dictionnaires suivants ont des clés de premier niveau alignées entre les trois langues et aucun doublon détecté lors du contrôle statique :
- customer : 171 clés
- storefront : 164 clés
- validation : 65 clés
- finance : 62 clés
- navigation : 51 clés
- notifications : 29 clés
- dashboard : 56 clés
- delivery : 58 clés
- catalogue : 9 clés

Les sous-tableaux customer.statuses, delivery.status et delivery.state ont également des clés alignées dans les tests ajoutés. Cette vérification ne garantit pas à elle seule la qualité linguistique de chaque phrase ni la couverture de toutes les règles personnalisées.

### Catalogue
- Les colonnes translations sont nullable et ne remplacent pas les champs sources existants.
- Les formulaires produits, catégories et coopératives permettent d’ajouter les traductions arabe et anglaise.
- Les champs de traduction des coopératives ne sont pas accordés au rôle cooperative_admin ; les règles d’écriture existantes restent restrictives.
- Les accessors localisés reviennent au texte source lorsque la traduction est vide ou absente.
- Les pages publiques produits et catégories utilisent les noms localisés ; la fiche produit utilise également la description localisée.

### Sécurité et régressions à surveiller
- Les sélecteurs de langue ne modifient que la locale du compte connecté.
- La locale ne confère aucun rôle ni permission.
- Les routes de changement de langue sont protégées.
- La modification du contenu traduit passe par les contrôleurs/services métier et les snapshots d’audit.
- Aucun contrôle d’accès, policy, scope coopérative, flux de commande, stock ou livraison n’a été volontairement relâché.
- Vérifier que les routes de retour et les notifications ne génèrent pas d’URL avec un paramètre locale parasite.

## 4. Réserves et défauts encore ouverts

1. Le fichier .env de Laragon n’est pas accessible ici. APP_LOCALE et APP_FALLBACK_LOCALE doivent y être vérifiés.
2. Les écrans internes root, super_admin, cooperative_admin, user et delivery_carrier ne sont pas tous traduits ; les layouts et dashboards ne suffisent pas à rendre chaque écran trilingue.
3. CustomerOrderLifecycleNotification reçoit encore un titre/message déjà construits par ses appelants ; leur traduction complète nécessite l’audit des call-sites événement par événement.
4. Les e-mails/notifications non listés dans ce lot doivent être recensés, notamment sécurité, invitations, finance et événements d’inventaire.
5. Les libellés de variantes de produits ne disposent pas encore de stockage de traduction.
6. Les contenus historiques des commandes restent des snapshots métier ; ils ne doivent pas être réécrits lorsque la langue du compte change.
7. Le SEO a canonical et hreflang sur les pages publiques indexables ; un contrôle sitemap multilingue, redirections et liens externes reste à faire.
8. RTL : les directions globales et quelques règles logiques sont ajoutées, mais un contrôle visuel mobile/desktop est indispensable pour les tableaux, modales, formulaires et icônes.
9. Les tests ajoutés n’ont pas été exécutés. Aucune migration n’a été appliquée sur Laragon ; aucun test PHPUnit, Pint ou build frontend n’a été lancé ici.

## 5. Validation locale obligatoire

Dans C:\laragon\www\Mahline_v1 :

    git branch --show-current
    git pull origin feature/Marketplace

Dans .env :

    APP_LOCALE=fr
    APP_FALLBACK_LOCALE=fr

Puis :

    php artisan optimize:clear
    php artisan migrate --pretend
    php artisan migrate
    php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
    vendor\bin\pint --test

Après succès des tests ciblés :

    php artisan test

Ne pas utiliser migrate:fresh. Si une commande échoue, transmettre la sortie complète avant de poursuivre.

## 6. Décision de clôture

L0/L1 sont prêts pour validation locale. L2/L3/L4/L5/L6 sont des implémentations partielles à auditer par parcours métier. L7 n’est pas clôturé tant que les tests locaux, Pint, la migration et le contrôle visuel RTL ne sont pas verts.

Aucun test n’a été exécuté sur Laragon. Aucun merge vers main.


## Addendum — validation locale — 7 décembre 2026

L'utilisateur confirme que la suite complète `php artisan test` est verte sur son environnement Laragon. Les tests présents dans cette suite valident les assertions automatisées actuelles, mais ne remplacent pas la relecture linguistique native FR/AR/EN, la QA RTL sur appareils, la vérification de tous les emails/PDF ni le contrôle des URLs canonical/hreflang et sitemap. La conclusion « non prête pour production » de cet audit reste donc applicable tant que ces contrôles ne sont pas terminés.


## Addendum de synchronisation avec le HEAD du 7 décembre 2026

Ce rapport est une photographie statique du 4 décembre. Depuis, l'audit consolidé du domaine est disponible dans docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md. Les mécanismes d'adresse et les contrats CheckoutAddressSnapshotService/AddressService doivent être lus dans ce rapport et le code actuel. La migration 2026_11_17_000001 remplace l'ancien CHECK d'unicité de propriétaire par des triggers MySQL et son down() est volontairement irréversible. Les statuts d'exécution des tests indiqués dans ce rapport restent historiques ; l'utilisateur a depuis rapporté la suite complète php artisan test verte le 7 décembre, sans que cela certifie les triggers MySQL ni le rollback.
