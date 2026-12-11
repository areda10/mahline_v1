# Gestion des images produit — MAHLINE V1

- Date : 1 décembre 2026
- Branche cible : `feature/Marketplace`
- Périmètre : galerie d'images des produits dans les espaces Back-office coopératif et Root, puis affichage dans la boutique publique.
- Statut : intégration UI réalisée sur le contrat Media existant ; validation locale requise.

## Parcours fonctionnel

1. Créer le produit et enregistrer ses informations métier.
2. Ouvrir la fiche du produit.
3. Ajouter une ou plusieurs images depuis la section « Images du produit ».
4. La première image ajoutée devient automatiquement l'image principale.
5. Définir une autre image comme principale, ou supprimer une image. La suppression est logique ; MediaService promeut automatiquement une image restante lorsque l'image principale est supprimée.
6. Après publication du produit (produit actif, coopérative active et approuvée par Root ; l'association à un catalogue actif n'est pas une condition de visibilité publique du produit), l'image principale apparaît dans la liste de la boutique et la galerie complète sur la fiche publique.

## Contraintes MEDIA préservées

- 10 images actives maximum par produit.
- JPG, JPEG, PNG et WebP statique ; 5 Mo maximum par fichier.
- Validation serveur du contenu réel, MIME, extension, signature, dimensions et animation.
- Dérivés `thumbnail`, `small`, `medium`, `large` générés par MediaService.
- Aucun chemin de stockage fourni par le navigateur ; aucun accès direct au disque.
- Audit append-only, verrouillage des mutations de galerie, suppression logique et rétention 90 jours.
- Pas de changement de modèle Product, de migration, de stock, de prix ou de variantes.

## Autorisations

| Rôle | Consulter | Ajouter | Image principale | Supprimer |
|---|---:|---:|---:|---:|
| super_admin_root | Toutes les coopératives | Oui | Oui | Oui |
| super_admin | Coopératives affectées | Oui | Oui | Oui |
| cooperative_admin | Sa coopérative | Oui | Oui | Oui |
| user | Images des produits de sa coopérative | Non | Non | Non |
| customer / visiteur | Images publiées uniquement | Non | Non | Non |

L'autorisation effective reste contrôlée par MediaPolicy et ProductPolicy côté serveur. Les contrôles Blade et JavaScript ne sont que des aides d'interface.

## Visibilité des brouillons

Les médias de catégorie `product_image` restent de visibilité logique publique lorsque le produit est actif et que sa coopérative est active et approuvée par Root. La présence d'un catalogue, son état actif ou sa suppression logique ne conditionnent pas l'accès à l'image, conformément au storefront qui expose les produits sans exiger de catalogue. Pour éviter qu'un brouillon soit exposé, le endpoint média exige une session authentifiée et `MediaPolicy.view` lorsque les conditions de publication ne sont pas réunies. Cette réponse utilise `Cache-Control: private, no-store`. Un visiteur anonyme reçoit 404. Le flux public des produits publiés conserve les contrôles de publication existants.

## Fichiers intégrés

- `resources/views/backoffice/products/_images.blade.php` : composant partagé de gestion de galerie.
- `resources/views/backoffice/products/show.blade.php` : fiche commune cooperative_admin / user (lecture seule pour user), avec photo principale et conditionnement.
- `resources/views/backoffice/products/index.blade.php` : catalogue de produits dans le layout User en lecture seule.
- `resources/views/super-admin-root/cooperatives/products/show.blade.php` : intégration Root.
- `app/Domains/Media/Http/Controllers/MediaController.php` : accès authentifié aux images de brouillon avec cache privé.
- `app/Domains/Media/README.md` : spécification MEDIA mise à jour.

## Vérifications locales requises

```bash
php artisan test tests/Framework/Domains/Media/Http/MediaControllerTest.php
php artisan test tests/Framework/Domains/Media
php artisan test tests/Feature/Domains/Products
php artisan test tests/Feature/Domains/Identity/SuperAdminRoot/Http/Controllers/ProductControllerTest.php
php vendor/bin/pint --test
php artisan test
```

Ne pas déclarer cette fonctionnalité clôturée avant le passage des tests ciblés, de Pint et de la suite complète sur `feature/Marketplace`.


## Addendum — validation — 7 décembre 2026

La suite complète `php artisan test` est rapportée verte par l'utilisateur. Cette validation automatisée ne remplace pas la recette navigateur de l'upload, du remplacement de l'image principale, de la suppression logique, de l'ordre de galerie et de l'affichage public. Les contrôles de stockage privé, d'accès aux brouillons et de cache doivent également être vérifiés sur la configuration VPS cible avant clôture Media/Products V1.


## Addendum — alignement visibilité image / storefront — 7 décembre 2026

L'audit a détecté une incohérence : ProductStorefrontController et ProductStorefrontTest autorisent un produit actif d'une coopérative active/approuvée sans catalogue actif, alors que MediaController refusait son image sans catalogue actif et ne vérifiait pas l'approbation Root de la coopérative. Le contrôleur Media a été corrigé : l'accès public aux images produit et aux médias coopératifs exige désormais le statut active ET marketplace_published_at non nul, sans dépendance à un catalogue. Des tests couvrent l'image sans catalogue, avec catalogue inactif/supprimé et le refus pour une coopérative non approuvée. Exécution locale en attente.


## Synchronisation Media — 7 décembre 2026

Le contrôle d'accès image publique est aligné sur le storefront : produit actif + coopérative active et approuvée, ou coopérative active et approuvée ; aucun catalogue actif requis. Les documents, profils et incidents restent privés/no-store. Les tâches purge, nettoyage orphelins et vérification Audit sont planifiées à 02:00, 02:30 et 03:00, mais le scheduler VPS doit être activé. Le validateur vidéo MP4/MOV/WebM n'est pas un flux upload/stream vidéo.


## Synchronisation de la responsabilité Products — 7 décembre 2026

Ce document ne définit que la galerie et les règles d'accès aux médias produit. Le produit reste propriétaire des champs descriptifs, du type, des variantes, du prix et des unités ; Media reste propriétaire des fichiers et de leur stockage. La visibilité d'une image publique suit le même périmètre que le storefront : produit actif et coopérative active/approuvée Root ; un catalogue actif n'est pas requis. La politique de médias privés/brouillons et les incidents restent décrits dans docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md.
