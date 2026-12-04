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
| L2 | À réaliser | Storefront et accès client : toutes les validations et erreurs, formulaires POST, messages JSON, sélecteur de langue, RTL réel, cohérence des prix navigateur/serveur. |
| L3 | À réaliser | Espace client privé : dashboard, commandes, annulations, profil, adresses, sécurité, factures, reçus, historique et notifications. Langue du compte conservée après connexion ; balises HTML et direction dynamiques. |
| L4 | À réaliser | Espaces root, super administrateur, administrateur coopérative, collaborateur et transporteur. Dictionnaires partagés puis dictionnaires par domaine ; ne modifier aucune policy ni permission. |
| L5 | À réaliser | E-mails et notifications : changement d'e-mail, commandes, préparation, livraison, finance, sécurité, invitations. Résolution explicite de locale du destinataire dans les jobs et notifications en queue. |
| L6 | À réaliser | Contenu multilingue du catalogue avec langue source, traductions facultatives et fallback non destructif ; SEO hreflang/canonical/sitemap pour les seules pages publiques indexables. |
| L7 | À réaliser | Tests de parité, tests de routes et formulaires, tests d'e-mails/notifications, validation RTL desktop/mobile, formats date/nombre/devise, Pint, suite PHPUnit complète et contrôle navigateur. |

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
