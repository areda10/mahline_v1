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
6. Après publication du produit (produit actif, coopérative active et catalogue actif associé), l'image principale apparaît dans la liste de la boutique et la galerie complète sur la fiche publique.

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

Les médias de catégorie `product_image` restent de visibilité logique publique pour le catalogue publié. Pour éviter qu'un brouillon soit exposé, le endpoint média exige une session authentifiée et `MediaPolicy.view` lorsque les conditions de publication ne sont pas réunies. Cette réponse utilise `Cache-Control: private, no-store`. Un visiteur anonyme reçoit 404. Le flux public des produits publiés conserve les contrôles de publication existants.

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
