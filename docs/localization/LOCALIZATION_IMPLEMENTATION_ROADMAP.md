# Feuille de route d'implémentation multilingue MAHLINE

Branche de travail : feature/Marketplace  
Langues V1 : français (fr), arabe (ar), anglais (en).  
Langue par défaut : français. Arabe : RTL. Français et anglais : LTR.

## Principes non négociables

- La langue ne constitue jamais une autorisation. Aucun rôle, middleware d'accès, scope métier ou contrôle de propriété ne doit être affaibli pour localiser un écran.
- Les routes publiques indexables restent sous /{locale}. Les espaces privés ne deviennent pas publics et ne sont pas indexables.
- La locale d'un compte est limitée aux langues prises en charge. Une valeur inconnue retombe sur la langue par défaut.
- Les notifications et tâches asynchrones utilisent la locale du destinataire, jamais une locale globale héritée d'une requête antérieure.
- Le contenu métier (noms de coopératives, produits, descriptions, motifs et données utilisateur) n'est pas traduit automatiquement ni écrasé par les traductions de l'interface.
- Toute modification est développée et testée sur feature/Marketplace, sans merge vers main.

## Lots et critères de sortie

| Lot | État | Périmètre / critères |
|---|---|---|
| L0 | Code poussé — tests locaux en attente | Français par défaut dans la configuration et le modèle d'environnement ; stabilité de la locale ; vérifier le .env réel et les appels de génération d'URL. |
| L1 | Socle poussé — extension progressive | Middleware de résolution de locale, format monétaire serveur, dictionnaires de validation communs FR/AR/EN et tests de contrat. Compléter les règles métier et les formats JS/dates au fil des écrans. |
| L2 | Partiel avancé | Panier/checkout, libellés storefront, validation, format monétaire JS, RTL global, canonical/hreflang ; compléter les formulaires et erreurs JSON. |
| L3 | Partiel avancé | Sélecteur de langue persistant, layout, dashboard, commandes, profil/adresses, factures et reçus ; poursuivre l’inventaire des pages client restantes. |
| L4 | Partiel | Layouts et navigation des rôles, dashboards principaux et missions transporteur ; traduire les écrans métiers restants sans modifier les policies. |
| L5 | Partiel | E-mails changement d'adresse, facture, reçu COD, annulation, préparation et prêt à expédier ; terminer les événements génériques et l’inventaire complet. |
| L6 | Fondation partielle | Champs JSON facultatifs, formulaires AR/EN, fallback source et affichage public produits/catégories/coopératives ; traduire les variantes et contrôler le sitemap. |
| L7 | Tests ajoutés — exécution en attente | Parité dictionnaires, middleware, validation, formats, catalogue, notification facture et SEO ; exécuter PHPUnit, Pint, migration et contrôle RTL local. |

## Ordre d'exécution

1. Exécuter les tests L0/L1 dans Laragon et corriger toute régression avant d'étendre les vues.
2. Terminer L2 puis L3 ; cela valide le parcours commercial public et l'expérience du client connecté.
3. Traiter L4 rôle par rôle, en conservant strictement les matrices d'accès MAHLINE.
4. Traiter L5 avec une matrice événement → destinataire → canal → locale.
5. Décider et implémenter le modèle de contenu du L6 avant d'ajouter des champs de traduction dans les formulaires coopératives.
6. Clore par L7 ; ne déclarer la V1 trilingue terminée qu'après tests et contrôle visuel.

## Validation locale L0/L1

Depuis C:\laragon\www\Mahline_v1 :

    git status --short
    git branch --show-current
    git pull origin feature/Marketplace

Vérifier dans le fichier .env local :

    APP_LOCALE=fr
    APP_FALLBACK_LOCALE=fr

Puis exécuter :

    php artisan optimize:clear
    php artisan test tests/Feature/Domains/Products/StorefrontLocaleRoutingTest.php
    vendor/bin/pint --test

En cas d'échec, transmettre la sortie complète avant de poursuivre les lots suivants. Ensuite, lancer la suite complète avec php artisan test lorsque les tests ciblés sont verts.


## Audit après implémentation

Le rapport de contrôle statique après L0 à L6 est disponible dans docs/audits/LOCALIZATION_IMPLEMENTATION_AUDIT_2026-12-04.md. Il distingue les lots partiels des lots réellement clôturés et donne les commandes de validation Laragon. Aucun test n'a été exécuté par l'assistant et aucun merge vers main.


## Lot L8 — Sélecteur de langue et URL propres (4 décembre 2026)

- Sélecteur natif déroulant partagé dans la boutique, les écrans d'accès client et les espaces privés (client, utilisateur, transporteur, administrateur et super-administrateur).
- Libellés complets : Français, العربية, English ; attributs de langue conservés et RTL appliqué par la locale serveur.
- Sur les pages publiques, le sélecteur conserve la route courante ; seuls les filtres de la boutique sont transmis à la page boutique. Les paramètres de diagnostic ne sont pas recopiés dans les liens hreflang.
- Les paramètres de diagnostic connus (view=welcome, view=diagnostic, status=200) sont retirés par redirection 301 sur les routes publiques localisées en GET. Les paramètres fonctionnels d'autres routes (ex. statut de commande, token et email de réinitialisation) ne sont pas supprimés.
- Dans les espaces privés, la préférence reste enregistrée sur le compte et le retour s'effectue sur la page courante via un chemin local validé ; aucune règle d'accès n'est modifiée.
- Le stockage local du sélecteur de la page de connexion professionnelle ne peut plus écraser la langue serveur des autres pages.
- Tests ajoutés dans StorefrontLocaleRoutingTest. Exécution PHPUnit/Pint locale requise avant clôture ; aucun test Laragon n'est exécuté à distance.


## Addendum de synchronisation — état au 7 décembre 2026

Le dossier app/Domains/Localization contient actuellement Country, Address, MoroccanRegion, AddressPolicy, AddressService, CheckoutAddressSnapshotService et les contrats/DTO associés. Il ne contient pas de modèles Language, Currency ou Timezone. La couche d'internationalisation fr/ar/en (middleware, dictionnaires, layouts, URLs et RTL) est distribuée dans les couches Laravel et les domaines consommateurs ; elle ne doit pas être assimilée au périmètre des deux modèles Localization.

Le carnet d'adresses V1 est documenté dans docs/domains/localization/ADDRESS_BOOK_V1.md et la cartographie du code/liaisons dans docs/domains/localization/LOCALIZATION_V1_IMPLEMENTATION_AUDIT.md. La migration MySQL 2026_11_17_000001 remplace l'ancien CHECK par des triggers et est irréversible via down(). Validation MySQL vierge et contrôle des triggers restent nécessaires même après la suite PHPUnit rapportée verte.
