# Audit du site public et du storefront — MAHLINE V1

- Branche : feature/Marketplace
- Date : 7 décembre 2026
- Portée : routes publiques localisées, pages institutionnelles, contact, boutique, panier et isolation des parcours Customer.

## 1. Site public

| URL localisée | Vue / route | État |
|---|---|---|
| /fr, /ar, /en | welcome | accueil traduit, lang/dir correct |
| /{locale}/tarifs | storefront.pricing | page tarifs statique |
| /{locale}/a-propos | storefront.institutional | contenu page about |
| /{locale}/solution | storefront.institutional | contenu solution |
| /{locale}/fonctionnalites | storefront.institutional | contenu fonctionnalités |
| /{locale}/faq | storefront.institutional | FAQ statique |
| /{locale}/partenaires | storefront.institutional | page partenaires |
| /{locale}/contact | storefront.contact | formulaire de contact |

La racine `/` redirige vers `/fr`. Les locales admises sont fr/ar/en ; SetStorefrontLocale rejette toute autre locale. Le HTML déclare lang et dir (ar RTL). Le sélecteur de langue conserve les filtres boutique autorisés et retire les paramètres de debug. Les pages publiques exposent canonical/hreflang ; les routes privées Customer restent non indexables et hors des routes localisées publiques.

## 2. Contact et anti-spam

- GET contact public ; POST protégé par throttle 3 requêtes / 10 minutes.
- Validation stricte name/phone/email/subject/message.
- Honeypot website ; durée de remplissage minimale 3 secondes et maximale 24 heures.
- Les bots probables reçoivent le même message de succès sans envoi email.
- Destinataire vient de config mail privée, jamais exposé dans la page ; mail envoyé de façon synchrone.
- Aucun stockage de lead/contact dans une table MAHLINE ; pas de workflow CRM ou suivi de statut.

## 3. Boutique publique

ProductStorefrontController index/show :
- produits actifs seulement ;
- coopérative active et marketplace approuvée Root ;
- produit simple vendable ou au moins une variante active vendable ;
- unité et prix requis pour l'offre vendable ;
- catégories actives ;
- filtres recherche, catégorie, coopérative, prix min/max et tri newest/price_asc/price_desc/name.
- images publiques suivent la même règle d'approbation ; un catalogue actif n'est pas requis.

Les images et médias sont propriétaires du domaine Media. Les produits, variantes, prix, unités et catégories restent propriétaires de Products/Categories.

## 4. Panier et checkout

- Page panier accessible en navigation publique ; panier invité possible.
- Les mutations de panier et le checkout sont gérés par Sales.
- Checkout/commande exige Customer authentifié et actif/vérifié ; les rôles back-office ne doivent pas entrer dans le parcours d'achat.
- Les commandes sont ensuite gérées par Orders, le stock par Inventory, les missions/COD par Delivery et les documents par Finance.

## 5. Customer

Les écrans Customer comprennent inscription, vérification email, connexion, dashboard, profil, adresses, image de profil, changement email, commandes, détails, factures PDF, reçus COD HTML et centre de notifications. Les routes sont protégées par rôle/customer guard et session métier.

Les factures sont téléchargeables en PDF privé ; les reçus COD n'ont pas de PDF. Pas de moyen de paiement en ligne, gestion de paiement ou historique de transaction bancaire.

## 6. Tests identifiés

- StorefrontContactTest : 4 scénarios (locales, envoi, honeypot, validation).
- StorefrontInstitutionalPagesTest et StorefrontPricingPageTest.
- StorefrontLocaleRoutingTest : locales, direction RTL, canonical/hreflang, liens, traductions, redirections legacy et private routes.
- ProductStorefrontTest : visibilité/publication/filtrage.
- SalesCustomerCheckoutFlowsTest et StorefrontCartPageTest : paniers/checkout.
- CustomerRegistrationTest, CustomerProfileTest, CustomerEmailChangeTest et CustomerAuthenticationIsolationTest.

## 7. Limites et recette

- Les pages institutionnelles sont statiques ; aucun CMS éditorial.
- Contact est envoyé par email, sans CRM, persistance ou suivi.
- Pas de reviews/favorites/coupons malgré les anciens flags config/mahline.php.
- Pas de recherche full-text dédiée, ni analytics storefront.
- Les tests Feature ne remplacent pas QA navigateur desktop/mobile/RTL, accessibilité clavier, e-mails, PDF, performance et SEO réel.
- Les capacités de Mailer/Queue et les limites anti-spam doivent être vérifiées sur VPS.

## 8. Références propriétaires et épuration

- Customer : docs/domains/marketplace/CUSTOMER_V1_IMPLEMENTATION_AUDIT.md
- Products : docs/domains/products/PRODUCTS_V1_IMPLEMENTATION_AUDIT.md
- Sales : docs/domains/marketplace/SALES_V1_IMPLEMENTATION_AUDIT.md
- Media : docs/domains/media/MEDIA_V1_IMPLEMENTATION_AUDIT.md
- Identity : docs/domains/identity/IDENTITY_V1_IMPLEMENTATION_AUDIT.md

Ce rapport est l'index du site public, pas une nouvelle spécification métier. Les règles détaillées ne doivent pas être copiées ici.
