# Media V1 — audit d'implémentation

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Statut : cartographie des 25 fichiers PHP du domaine, migrations, contrôleurs, services et tests ; vérification opérationnelle VPS et recette navigateur à poursuivre

## 1. Responsabilité et propriétaires

Media possède le stockage et le cycle de vie des fichiers, les validations de sécurité, dérivés d'images, métadonnées, catégories de médias, médias principaux, incidents de sécurité Media, nettoyage, rétention et audit des accès.

Les ressources métier restent possédées par leurs domaines : Product (Products), Cooperative (Cooperatives), User (Identity), MediaIncident (Media). Les médias sont reliés par une relation polymorphique mediable_type/mediable_id. Media ne doit pas devenir propriétaire des entités métier.

## 2. Catégories et règles

MediaCategory contient :
- product_image : Product ; public ; galerie ;
- cooperative_logo : Cooperative ; public ; média unique ;
- cooperative_photo : Cooperative ; public ; galerie ;
- profile_image : User ; privé ; média unique ;
- document : Product, Cooperative ou User ; privé ;
- incident_attachment : MediaIncident ou propriétaire implémentant PrivateMediaAttachmentOwner ; privé.

Limites par catégorie :
- images : 5 Mo maximum ;
- documents et pièces jointes incident : 10 Mo maximum ;
- images : JPG/JPEG, PNG, WebP ;
- documents : PDF, JPG/JPEG, PNG ;
- sous-catégories de documents : identity, legal, administrative, certification, other.

Configuration media.php :
- galerie produit : 10 images actives ;
- documents par propriétaire : 20 ;
- rétention : 90 jours ;
- sécurité avant purge orphelin : au moins 24 heures ;
- disques public/private configurables séparément.

## 3. Validation des fichiers

MediaValidationService vérifie le fichier uploadé, extension, MIME réel via Fileinfo, cohérence extension/MIME, contenu image, dimensions, animation et signature PDF/EOF. Le nom original est réduit à basename et limité à 255 caractères.

MediaImageProcessor :
- nécessite PHP GD avec support WebP ;
- corrige l'orientation EXIF des JPEG et nécessite l'extension EXIF ;
- génère thumbnail 150×150, small 300×300, medium 600×600, large 1600×1600 ;
- convertit JPEG/WebP vers WebP ; PNG transparent reste PNG, PNG opaque peut devenir WebP ;
- conserve l'alpha et respecte les proportions.

L'upload stocke l'original et les dérivés, conserve les checksums SHA-256 et les chemins en métadonnées. En cas d'échec, MediaService tente de supprimer les objets écrits avant de relancer l'exception. Les opérations sont transactionnelles et auditées.

## 4. Stockage et diffusion

Les catégories product_image, cooperative_logo et cooperative_photo utilisent le disque public logique ; profile_image, document et incident_attachment utilisent le disque privé logique. Les disques sont configurables par MEDIA_PUBLIC_DISK et MEDIA_PRIVATE_DISK.

Le navigateur ne choisit jamais un chemin de stockage. MediaController résout le propriétaire depuis le type autorisé et l'ID ULID, puis appelle MediaService. Les URLs renvoient vers des contrôleurs de streaming, jamais vers un chemin de stockage brut.

- Public : Content-Type, Content-Disposition inline, X-Content-Type-Options nosniff et Cache-Control public, no-cache, must-revalidate.
- Privé : accès via MediaPolicy, journalisation des accès/refus et Cache-Control private, no-store.
- Un média de brouillon public-logique n'est pas accessible à un visiteur anonyme ; un acteur authentifié doit passer MediaPolicy.view et le cache reste privé.

## 5. Visibilité Marketplace — correction du 7 décembre

ProductStorefrontController expose les produits actifs d'une coopérative active et approuvée Root, sans exiger de catalogue actif. Le contrôleur Media doit appliquer la même condition de publication à l'image du produit.

L'audit a trouvé une incohérence : MediaController exigeait un catalogue actif pour diffuser l'image, et ne vérifiait pas marketplace_published_at pour les images produit et coopérative. Un produit pouvait donc être visible dans la boutique sans son image, et un média direct pouvait être diffusé pour une coopérative active mais non approuvée.

Correctif publié sur feature/Marketplace :
- product_image public si le produit est actif ET sa coopérative est active ET marketplace_published_at non nul ;
- cooperative_logo/photo public si la coopérative est active ET marketplace_published_at non nul ;
- la présence/activité/suppression logique d'un catalogue n'est pas une condition de diffusion ;
- une coopérative active mais non approuvée ne diffuse pas publiquement ses médias.

Les tests MediaControllerTest ont été mis à jour pour couvrir ces règles. Leur exécution locale est en attente.

## 6. Autorisations

MediaPolicy vérifie le compte autorisé, l'adéquation category/owner, le statut de suppression et le périmètre :
- Product : Root, super_admin affecté, cooperative_admin de la coopérative ; user peut lire si products.view mais ne gère pas ;
- Cooperative : Root, super_admin affecté, cooperative_admin de la coopérative ; user peut lire si cooperatives.view mais ne gère pas ;
- User : l'utilisateur accède à ses propres médias ; Root/super_admin peuvent consulter certains médias selon users.view et périmètre ;
- MediaIncident : accès Root uniquement.
- `PrivateMediaAttachmentOwner` : `InventorySecurityReport` est un propriétaire concret. Le reporter peut uploader pendant l'état draft ; `MediaPolicy.view()` reste Root-only pour ce contrat. Le reporter et les managers peuvent consulter le signalement selon leurs permissions, mais seuls les Root peuvent lire les fichiers joints.

La restauration d'un média supprimé est Root-only. Les documents privés de coopérative conservés après suppression ne sont restaurés que par super_admin_root autorisé, après vérification d'intégrité et dans la période de rétention.

## 7. Cycle de vie du propriétaire

MediaOwnerObserver est enregistré dans AppServiceProvider pour Product, Cooperative et User :
- suppression logique du propriétaire : audit du cycle de vie des médias ; les documents privés de coopérative sont supprimés logiquement ;
- suppression définitive : les médias actifs sont supprimés logiquement et audités avant purge ;
- restauration : vérifie les fichiers conservés et ne restaure pas les médias manquants/corrompus ;
- restauration d'une coopérative : les documents privés retenus ne sont restaurés que par Root autorisé.

La règle de suppression du compte super_admin_root appartient à Identity ; l'observer Media évite d'émettre des événements avant le refus Identity.

## 8. Incidents Media

MediaIncident est une entité du domaine Media avec référence, reporter, assigné, description, résolution et dates de transition. MediaIncidentService est Root-only :
- OPEN → IN_PROGRESS ;
- IN_PROGRESS → RESOLVED, résolution obligatoire ;
- RESOLVED → CLOSED ;
- RESOLVED ou CLOSED → OPEN par réouverture motivée ;
- aucun ajout de pièce jointe après CLOSED.

Les pièces jointes sont privées et passent par MediaService. Les opérations sont auditées ; les Root reçoivent des notifications. Le contrôleur expose API JSON, export CSV avec neutralisation des cellules potentiellement exécutables et accès aux pièces jointes.

## 9. Protection contre l'énumération et audit Root

MediaEnumerationGuard observe les 404 par IP hashée sur 10 minutes ; à partir de 5 tentatives, il journalise, tente un événement Audit si la chaîne est intègre et notifie les Root selon le seuil. Les identifiants demandés et IP sont hashés dans les métadonnées de sécurité.

MediaRootAccessAuditMiddleware refuse les opérations Root aux acteurs non Root/ non autorisés et tente de journaliser le refus si la chaîne Audit est valide.

## 10. Nettoyage et rétention

MediaCleanupService purge les médias soft-deleted au-delà de MEDIA_RETENTION_DAYS (90 jours par défaut), verrouille la ligne, vérifie l'intégrité de la chaîne Audit et supprime uniquement les chemins gérés sous media/. Si des fichiers ne peuvent pas être supprimés, le record reste pour reprise ultérieure.

MediaOrphanCleanupService repère les fichiers non référencés, les enregistre dans media_orphan_candidates, attend la période de sécurité (minimum 24 h), re-vérifie la référence en base juste avant suppression et supprime uniquement les chemins gérés. La purge ne doit pas être exécutée manuellement sans contrôle des disques configurés.

## 11. Vidéo — socle non intégré au téléversement

MediaVideoInspector, FfprobeMediaVideoInspector et MediaVideoValidationService sont présents et testables. La validation accepte MP4, MOV, WebM, contrôle MIME/signature/conteneur réel, durée max 60 secondes, taille max 20 Mo et résolution max 1080p.

Mais MediaCategory ne contient pas de catégorie VIDEO, MediaController.store ne propose pas video et MediaService.upload ne stocke pas de flux vidéo. Le socle est donc un validateur/inspecteur isolé, pas une fonctionnalité de téléversement/diffusion vidéo livrée. Les binaires FFmpeg/FFprobe ne sont pas garantis installés sur Laragon ou le VPS ; configuration et workers restent opérationnels à mettre en place.

## 12. Migrations et tests

Tables observées : media, media_orphan_candidates, media_incidents. Les migrations sont dans database/migrations. L'index calculé garantit au plus un média principal actif par propriétaire/catégorie.

L'arbre contient 12 fichiers de tests Media (migrations, modèles, policy, services, contrôleurs, incidents, nettoyage, validation vidéo, cycle de vie propriétaire). L'utilisateur a rapporté la suite complète php artisan test verte le 7 décembre 2026 avant les corrections de visibilité publique. Les tests Media modifiés doivent être réexécutés localement.

## 13. Écarts et contrôles ouverts

1. Exécuter les tests MediaControllerTest, MediaServiceTest, MediaOwnerLifecycleTest, MediaIncidentControllerTest, MediaVideoValidationServiceTest.
2. Tester les disques public/private réellement configurés sur le VPS, permissions, sauvegardes, liens, cache et streaming.
3. Vérifier GD WebP et EXIF sur l'environnement cible ; l'upload image échoue si les extensions nécessaires manquent.
4. Vérifier la planification effective des commandes de purge et le monitoring des erreurs de stockage.
5. Mettre en place antivirus/inspection avancée si retenu pour V2 ; aucune intégration antivirus n'est constatée ici.
6. Compléter le flux vidéo : catégorie, stockage privé, modèle/métadonnées, job de conversion, dérivés, streaming, quotas, purge des originaux et permissions.
7. Vérifier la recette navigateur des galeries produit, logos/photos coopératives, profil, documents privés et incidents Root.
8. Les anciennes recommandations de découplage de MEDIA dans l'audit du 19 novembre restent une cible d'architecture, pas une preuve qu'elles ont été réalisées.

## 14. Références et épuration

- Ce rapport devient la cartographie actuelle du code Media.
- docs/domains/products/PRODUCT_IMAGES_V1.md reste la spécification du parcours image produit.
- docs/architecture/MEDIA_VIDEO_IMPLEMENTATION_STATUS.md reste la note ciblée sur le validateur vidéo isolé.
- docs/architecture/MEDIA_DOMAIN_BOUNDARY_AUDIT.md est un audit daté de novembre, à lire comme historique.
- Les règles d'accès utilisateur/coopérative restent dans Identity/Cooperatives ; ne pas les recopier intégralement.

Aucune table, migration ou classe Media n'a été supprimée.


## 15. Audit des contrôles opérationnels et du cycle de vie — 7 décembre 2026

### Contrôle public/privé

- Le point d'accès public ne sert que product_image, cooperative_logo et cooperative_photo avec visibility=public. Le propriétaire doit exister, ne pas être soft-deleted et respecter le type autorisé.
- Image produit publique : Product actif + Cooperative active + marketplace_published_at non nul. L'association à un catalogue actif n'est pas une condition.
- Image/logo/photo coopérative publique : Cooperative active + marketplace_published_at non nul.
- Si le propriétaire n'est pas publié, seul un utilisateur authentifié autorisé par MediaPolicy peut voir le média ; le cache reste private, no-store.
- Les documents, images de profil et pièces d'incident passent par showPrivate, Gate MediaPolicy et Cache-Control private, no-store. Les accès autorisés et refusés sont tracés.
- Les réponses utilisent X-Content-Type-Options nosniff ; les documents peuvent être téléchargés, les images sont inline.

### Commandes planifiées

routes/console.php planifie :
- media:purge-expired quotidien à 02:00 ;
- media:cleanup-orphans quotidien à 02:30 ;
- media:verify-audit quotidien à 03:00 ;
avec withoutOverlapping. Le code de planification existe ; l'exécution réelle dépend du cron/scheduler Laravel en production et reste à vérifier sur VPS.

### Cycle de vie du propriétaire

MediaOwnerObserver intervient sur la restauration de Product, Cooperative ou User. Il vérifie l'intégrité de la chaîne Audit ; les fichiers absents/corrompus ne sont pas réactivés et un événement d'audit est émis. Le cycle de vie conserve les médias valides et garde les propriétaires dans leur domaine d'origine.

### Sécurité des fichiers

- MediaValidationService vérifie fichier valide, extension autorisée par catégorie, MIME réel, signature, taille et dimensions ; les images sont décodées puis dérivées via GD/WebP.
- MediaImageProcessor exige GD avec WebP ; l'upload échoue explicitement si ces fonctions manquent.
- Les chemins sont générés côté serveur et bornés à media/ ; le navigateur ne fournit pas de chemin de stockage.
- MediaEnumerationGuard détecte une série de 404 par hash IP et identifiant, journalise et notifie Root selon le seuil ; il ne remplace pas un WAF/rate limiter global.
- MediaRootAccessAuditMiddleware interdit et trace les opérations Root non autorisées.
- Aucun antivirus ni scanner externe n'est intégré.

### Points ouverts

1. Vérifier que le scheduler Laravel tourne effectivement chaque minute sur VPS et que les tâches Media sont supervisées.
2. Tester les disques public/private distincts, les sauvegardes, les droits d'accès, les erreurs readStream et la restauration depuis backup.
3. Vérifier la rétention effective 90 jours et l'absence de purge avant délai ; la configuration doit rester positive.
4. Confirmer la configuration GD/WebP/EXIF et FFmpeg/FFprobe sur les environnements.
5. Vérifier que les notifications sécurité Root sont envoyées et que l'intégrité Audit reste valide.
6. Vidéo reste un validateur isolé ; aucune route upload/stream vidéo n'est livrée.



## 16. Concordance des routes et des limites réelles — 7 décembre 2026

### API et routes effectivement exposées

- Public : GET /media/{media} et /media/{media}/{variant}, protégés par `media.enumeration` et `throttle:media-public` ; variantes original/thumbnail/small/medium/large.
- Authentifié : POST /media, GET /media/{media}/private, PUT /media/{media}/primary, PATCH /media/{media}/order, DELETE /media/{media}, POST /media/{media}/restore, GET historique propriétaire et historique de remplacement.
- Incidents Root : index JSON paginé, création, détail, changement de statut, réouverture, pièce jointe et export CSV. Le groupe utilise auth + session active + media.root-audit + role:super_admin_root.
- Le contrôleur résout seulement owner_type product/cooperative/user/incident et exige un ULID de 26 caractères. Le navigateur ne peut pas transmettre un chemin disque.

### Validation et traitement image/document

- Extension et MIME réel Fileinfo doivent correspondre exactement à la catégorie.
- Images limitées à 4000×4000 pixels et 16 millions de pixels ; WebP animé refusé ; le contenu est décodé avant dérivés.
- PDF : signature `%PDF-` et marqueur `%%EOF` obligatoires. Documents acceptés : PDF/JPG/JPEG/PNG ; WebP interdit pour document.
- Images : JPG/JPEG/PNG/WebP, 5 Mo ; documents et pièces incident : 10 Mo. Nom original réduit à basename et 255 caractères.
- Le processeur GD génère 4 dérivés ; il exige GD/WebP et EXIF pour orientation JPEG. Les images originales et dérivées ont checksums SHA-256 stockés en métadonnées.

### Cycle incident et écarts fonctionnels

- Les statuts sont OPEN, IN_PROGRESS, RESOLVED, CLOSED. Résolution et réouverture exigent un motif ; les transitions sont verrouillées et auditées.
- Aucune pièce jointe après CLOSED. Les incidents et pièces jointes sont accessibles au Root uniquement dans le code MediaIncident/MediaPolicy.
- Le modèle contient `assigned_to` et la relation assignee, mais aucun endpoint/service d'affectation d'incident n'a été trouvé dans les routes et méthodes auditées. L'affectation n'est donc pas une fonction opérationnelle exposée à ce HEAD.
- L'export CSV neutralise les cellules commençant par des caractères de formule ; consultation, export et mutations vérifient l'intégrité de la chaîne Audit.

### Nettoyage, sécurité et risques

- Le purgeur des médias supprimés vérifie Audit, verrouille le média, supprime les fichiers originaux/dérivés et forceDelete le record. Si le stockage réussit mais que la transaction DB échoue ensuite, le record peut survivre avec un fichier manquant : surveiller les erreurs et disposer d'une procédure de reprise/réconciliation.
- Le purgeur orphelin re-vérifie les références avant suppression et attend au moins 24 h ; il ne doit agir que sous le préfixe `media/`.
- L'énumération compte les 404 par IP hashée sur 10 minutes ; c'est un signal de détection, pas un remplacement du WAF, du rate limit global ou de la protection réseau.
- Aucun antivirus/scanner externe n'est présent. La validation MIME/signature et GD ne remplacent pas un antivirus.
- Le validateur vidéo accepte MP4/MOV/WebM, limite 20 Mo/60 s/1080p et utilise FFprobe, mais aucun modèle/route/catégorie vidéo ou pipeline de stockage/dérivés/streaming n'est exposé.

### Épuration des références

- Le présent rapport est la référence d'implémentation Media.
- `PRODUCT_IMAGES_V1.md` décrit le parcours fonctionnel des images produit ; ne pas y recopier les règles techniques génériques de sécurité Media.
- `MEDIA_VIDEO_IMPLEMENTATION_STATUS.md` décrit seulement le validateur vidéo isolé ; la feuille de route d'intégration vidéo reste dans le présent rapport.
- `MEDIA_DOMAIN_BOUNDARY_AUDIT.md` est un instantané d'architecture historique, pas une seconde spécification vivante.


## 17. Rectification du contrat de pièces jointes privées — 7 décembre 2026

Le contrôle croisé du dépôt confirme que `InventorySecurityReport` implémente `PrivateMediaAttachmentOwner`. Le flux d'upload est consommé par Inventory : le reporter peut joindre des fichiers pendant l'état draft, avant le passage à open. La politique de lecture autorise Root uniquement pour ce type d'entité ; le reporter n'obtient pas le droit de télécharger les pièces jointes. La politique d'upload vérifie maintenant les deux identifiants du contrat : reporter courant et coopérative courante doivent correspondre au propriétaire. La politique n'accorde toujours pas de lecture reporter et réserve les pièces au Root. Un test dédié couvre l'upload pendant draft et la lecture Root-only. Toute évolution de visibilité doit préciser si le reporter peut relire les pièces et vérifier explicitement le périmètre coopératif.

## Addendum — interprétation des avertissements de rétention et vérification Scheduler — 7 décembre 2026

Le journal fourni montre les avertissements `MEDIA purge skipped because retention configuration is invalid` sur le canal `testing`. Ils correspondent aux deux cas négatifs explicites de `MediaCleanupServiceTest` : rétention `null` et valeur non entière `30.5`. Le service refuse alors la purge et retourne zéro ; ces avertissements ne prouvent pas que la configuration de l'environnement local ou de production est invalide.

Configuration attendue : `MEDIA_RETENTION_DAYS=90` (entier strictement positif). La valeur effective doit être vérifiée dans l'environnement réellement utilisé, après prise en compte du cache de configuration. Ne jamais lancer la purge de production uniquement pour tester une configuration.

Le test d'orphelins couvre la détection, le délai de sécurité minimum de 24 heures, la revalidation des références et la suppression. Les journaux de détection/suppression consultés proviennent également du canal `testing`.

Le Scheduler contient les commandes Media quotidiennes à 02:00, 02:30 et 03:00. La sortie `schedule:run -v` du 7 décembre à 06:56 confirme l'exécution de quatre autres tâches minute, mais ne constitue pas une preuve d'exécution des tâches Media quotidiennes ni des deux tâches Inventory planifiées toutes les cinq minutes. Le contrôle des tâches à cinq minutes doit être effectué à une échéance multiple de cinq ; les tâches quotidiennes doivent être vérifiées dans leur fenêtre d'exécution. La présence d'une tâche dans `schedule:list` ne prouve pas que le déclencheur Windows Task Scheduler ou cron tourne en continu.


## Addendum rectificatif — propriétaire concret Inventory — 7 décembre 2026

Rectification de la section 17 précédente : `InventorySecurityReport` implémente bien `PrivateMediaAttachmentOwner`. Le domaine Inventory est donc un consommateur concret du contrat. La politique Media réserve toutefois la lecture des pièces jointes au Root ; le reporter peut uploader pendant draft mais ne peut pas relire les fichiers. Les managers coopératifs voient les informations du rapport sans les pièces jointes. Un test de politique confirme ces limites. L'ancien constat « aucune classe concrète » est obsolète.
