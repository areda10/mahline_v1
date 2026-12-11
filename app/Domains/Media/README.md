# MAHLINE Media — Spécification technique V1

**Statut d’implémentation : EN COURS — les vagues 1, 2 et 3 sont déclarées vertes par l’utilisateur. Ne pas déclarer le domaine conforme tant que les autres écarts V1 ne sont pas fermés.**

## Périmètre fonctionnel V1

- Galerie de produits, une image principale au maximum et 10 images actives maximum par produit.
- Logo et galerie de photos de coopérative.
- Photo de profil privée, avec upload/remplacement/suppression depuis l'espace Customer et affichage via le flux privé authentifié.
- Documents privés PDF, JPG, JPEG et PNG ; catégories contrôlées : `identity`, `legal`, `administrative`, `certification`, `other`.
- Quota de 20 documents actifs maximum par propriétaire.
- Stockage physique privé pour les originaux et dérivés ; accès public uniquement via le contrôleur qui revérifie la visibilité à chaque requête.
- Suppression logique, rétention par défaut de 90 jours, purge physique progressive et reprenable.
- Audit complet append-only, chaîne cryptographique, incidents de sécurité et workflow de traitement.
- La documentation fonctionnelle de référence et les 74 décisions MEDIA V1 sont dans `docs/roadmap/FIRST_RELEASE_FUNCTIONAL_DISCOVERY.md`.

Les fonctionnalités non validées dans le cadrage V1 sont reportées à V2.

## Formats, limites et dimensions

| Catégorie | Formats | Taille maximale |
| --- | --- | ---: |
| Image produit | JPG, JPEG, PNG, WebP statique | 5 Mo |
| Logo coopérative | JPG, JPEG, PNG, WebP statique | 5 Mo |
| Photo coopérative | JPG, JPEG, PNG, WebP statique | 5 Mo |
| Photo de profil | JPG, JPEG, PNG, WebP statique | 5 Mo |
| Document privé | PDF, JPG, JPEG, PNG | 10 Mo |

- Validation serveur du MIME réel, de l’extension et de la signature du contenu.
- Dimensions maximales d’une image : 4000 × 4000 pixels ; limite de 16 millions de pixels.
- Les GIF et images animées, y compris WebP animé, sont refusés en V1.
- Orientation EXIF corrigée avant la génération des dérivés ; les métadonnées EXIF restantes, notamment GPS, ne sont pas réémises dans les dérivés.
- Les originaux sont conservés sans recompression.
- Dérivés obligatoires, sans agrandissement artificiel et avec conservation du ratio :
  - `thumbnail` : 150 × 150 maximum ;
  - `small` : 300 × 300 maximum ;
  - `medium` : 600 × 600 maximum ;
  - `large` : 1600 × 1600 maximum.
- Format des dérivés : JPEG vers WebP ; PNG transparent vers PNG ; PNG opaque vers WebP ; WebP vers WebP.
- Qualité cible des dérivés compressés : 85.

L’extension PHP GD avec WebP est requise ; l’extension EXIF est requise pour le traitement des JPEG orientés.

## Stockage et diffusion

Les disques sont configurables dans `config/media.php` :

- `MEDIA_PUBLIC_DISK` : disque de stockage des images publiques logiques (défaut `local`, non exposé directement).
- `MEDIA_PRIVATE_DISK` : disque des médias privés (défaut `local`).

Aucun original ni dérivé n’est servi par une URL physique du stockage. Les images publiques sont diffusées par `GET /media/{media}`, après vérification en base du média, du produit/catalogue/coopérative et de leur état. Les images publiques utilisent `public, no-cache, must-revalidate`; les médias privés utilisent `private, no-store`.

Les variantes disponibles sont `original`, `thumbnail`, `small`, `medium` et `large`. Les documents privés peuvent être affichés dans le navigateur ; `?download=1` demande le téléchargement.

## API web actuelle

Toutes les écritures et consultations privées nécessitent une session authentifiée active.

```http
POST /media
Content-Type: multipart/form-data

owner_type: product | cooperative | user
owner_id: ULID
category: product_image | cooperative_logo | cooperative_photo | profile_image | document
document_category: identity | legal | administrative | certification | other (obligatoire pour document)
file: fichier
```

Le serveur détermine la collection, le disque, la visibilité, le chemin et les dérivés. Le client ne fournit jamais de chemin physique. Pour le profil Customer, l'interface utilise `POST /customer/profile/photo` et `DELETE /customer/profile/photo` ; ces routes dédiées réutilisent `MediaService` et imposent le rôle `customer`, une session active et l'isolation du compte Customer. Le flux générique `POST /media` reste disponible selon les Policies Media.

```http
GET    /media/{media}
GET    /media/{media}?variant=small
GET    /media/{media}/private
GET    /media/{media}/private?download=1
PUT    /media/{media}/primary
PATCH  /media/{media}/order
DELETE /media/{media}
```

## Autorisations

- `super_admin_root` : périmètre global.
- `super_admin` : coopératives affectées uniquement.
- `cooperative_admin` : sa coopérative uniquement.
- `user` : consultation des images publiques uniquement pour les médias de produits ; aucun droit de gestion des images de produits.
- Le propriétaire d’une photo de profil peut gérer sa propre photo ; les documents privés sont soumis aux Policies et au périmètre du propriétaire. Le parcours Customer expose uniquement sa propre photo et la diffuse par `GET /media/{media}/private?variant=thumbnail` ; aucun fichier ni dérivé n'est public.
- Les journaux d’audit complets sont réservés à `super_admin_root`.

Les contrôles d’autorisation sont toujours exécutés côté serveur et ne sont jamais remplacés par les contrôles d’interface.

## Rétention et purge

- `MEDIA_RETENTION_DAYS` : valeur par défaut 90 jours ; une valeur absente/null, invalide ou négative désactive la purge.
- La rétention commence à `deleted_at`.
- La commande `php artisan media:purge-expired` est planifiée quotidiennement à 02:00 et sans chevauchement.
- La purge ne supprime la ligne MEDIA qu’après suppression de l’original et de tous les dérivés ; les suppressions incomplètes sont reprises lors d’une exécution ultérieure.
- `MEDIA_ORPHAN_SAFETY_HOURS` : délai de sécurité des fichiers orphelins, minimum 24 heures même si la configuration est inférieure ou invalide. Les candidats sont persistés ; les fichiers sont rescannés sur les disques configurés et leurs références sont revérifiées avant suppression.
- La commande `php artisan media:cleanup-orphans` est planifiée quotidiennement à 02:30, après la purge de rétention de 02:00, sans chevauchement.

## État des corrections techniques

| Domaine | État |
| --- | --- |
| Formats, tailles, catégories documentaires, dimensions | Vague 1 testée localement : tests MEDIA verts ; nouvelle exécution globale à prévoir après les corrections suivantes |
| Quotas galerie/documents | Vague 1 testée localement : tests MEDIA verts |
| Quatre dérivés et formats intelligents | Vague 1 testée localement : tests MEDIA verts |
| EXIF et animation | Vague 1 testée localement : tests MEDIA verts |
| Verrouillage et réorganisation atomique | Verrouillage applicatif enregistré ; tests de concurrence réels encore à compléter |
| Rétention 90 jours, planification 02:00 et purge reprenable | Vague 1 testée localement : tests MEDIA verts ; couverture de reprise à approfondir |
| Détection/nettoyage des fichiers orphelins | Implémenté et testé (vague 3 déclarée verte par l'utilisateur) : candidats persistés, délai minimum 24 h, disques configurés uniquement, recontrôle des références avant suppression et logs |
| Restauration des médias et cycle de vie des propriétaires | À implémenter ; accès root aux documents privés d’un propriétaire supprimé ajouté et testé dans la vague 2 |
| Audit exhaustif, intégrité avant écriture et vérification quotidienne | À implémenter / compléter ; journalisation de l’accès root aux documents d’un propriétaire supprimé ajoutée, tests en attente |
| Anti-énumération, incidents, notifications et pièces jointes | À implémenter |
| Suite de tests complète et Pint | Vagues 1 à 3 ciblées et Pint déclarés verts ; suite complète du projet encore requise avant clôture V1 |

## Tests

```bash
php artisan test tests/Feature/Domains/Identity/Customer/CustomerProfileTest.php
php artisan test tests/Framework/Domains/Media
php artisan test tests/Framework/Database/Migrations/MediaCategoryIndexMigrationTest.php
vendor/bin/pint --test
```

Ne déclarer MEDIA V1 conforme qu’après exécution réussie des tests ciblés, de la suite complète et de Pint sur la branche de travail.


## Intégration de la photo de profil Customer — 25 novembre 2026

- `CustomerProfileController` délègue l'upload et la suppression à `MediaService` ; aucune écriture directe de fichier ou de ligne `media` n'est ajoutée dans Identity.
- `POST /customer/profile/photo` accepte JPG, JPEG, PNG et WebP statique, avec une limite HTTP de 5 Mo ; le validateur MEDIA vérifie à nouveau le MIME réel, l'extension, la signature, les dimensions et l'animation.
- `MediaCategory::PROFILE_IMAGE` produit un média privé unique et principal. Le remplacement conserve l'ancien média en suppression logique et l'historique MEDIA.
- `DELETE /customer/profile/photo` effectue une suppression logique auditée.
- L'espace Customer affiche la variante `thumbnail` via la route privée authentifiée ; le stockage physique n'est jamais exposé.
- Les tests Feature couvrent upload, remplacement, suppression, refus de format non autorisé et affichage de la section photo. Ils doivent être exécutés localement avant de déclarer la fonctionnalité validée.


## Galerie produit — intégration Back-office V1 (1 décembre 2026)

- Les fiches produit du Back-office coopératif et du Back-office Root intègrent la gestion de la galerie via le contrat HTTP MEDIA existant ; Products ne stocke aucun chemin de fichier et ne crée aucune ligne MEDIA directement.
- Un gestionnaire autorisé peut téléverser des images JPG/JPEG, PNG ou WebP statiques, jusqu'à 10 images actives par produit. La validation réelle, le MIME, la taille (5 Mo), les dimensions, les dérivés, le stockage et l'audit restent sous la responsabilité de MediaService.
- La première image ajoutée devient principale automatiquement. Une image existante peut être définie comme principale ; la suppression est logique et MEDIA promeut automatiquement une image restante si l'image principale est supprimée.
- Les images d'un produit non publié sont consultables uniquement par un utilisateur authentifié autorisé par MediaPolicy. Ce flux utilise `Cache-Control: private, no-store`. Les visiteurs anonymes continuent à recevoir 404 tant que le produit, sa coopérative et un catalogue actif ne satisfont pas les règles de publication.
- Les images des produits publiés continuent d'utiliser le flux public avec les contrôles de publication existants.
- Les rôles autorisés à gérer la galerie restent ceux de MediaPolicy : Root global, super_admin affecté et cooperative_admin de sa coopérative. Le rôle `user` ne reçoit aucun droit d'upload, de modification ou de suppression.
- Le parcours de création du produit reste transactionnel et inchangé : les images sont ajoutées depuis la fiche produit après création. Aucune modification de stock, de prix ou de variante n'est impliquée.

La fonctionnalité doit être validée localement avec les tests Media, Products, les tests de vues, la suite complète et Pint avant clôture V1.



## Synchronisation du périmètre — 2 décembre 2026

Le statut d'ouverture « EN COURS » reste valable pour la clôture globale du domaine, mais ne signifie pas que toutes les fonctions Media V1 sont absentes. Les parcours d'images produits (galerie, image principale, accès brouillon privé), logos/couvertures et photos de profil Customer sont intégrés. Le périmètre vidéo doit être suivi séparément à partir de MEDIA_VIDEO_IMPLEMENTATION_STATUS.md : ne pas annoncer la chaîne complète de transcodage/diffusion comme livrée sans audit du code, tests FFmpeg et recette VPS. Antivirus/quarantaine antivirus restent différés V2. Les validations PHP/GD/WebP, suite complète et Pint restent à exécuter localement.


## Synchronisation de validation — 7 décembre 2026

La suite complète `php artisan test` est rapportée verte par l'utilisateur sur Laragon. Les vagues 1 à 3 précédemment déclarées vertes restent un résultat communiqué par l'utilisateur, et non une exécution indépendante dans cet audit. La conformité Media V1 n'est pas déclarée complète : restent à vérifier les flux de stockage privé sur le VPS, les en-têtes cache, les permissions par propriétaire, la purge/rétention, les échecs de stockage, la sécurité des fichiers, les limites réelles d'upload et la recette navigateur sur les différents rôles.
