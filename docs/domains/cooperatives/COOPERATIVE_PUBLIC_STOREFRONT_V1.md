# Cooperative public storefront — V1

## Scope

Each published cooperative has a dedicated public page inside the localized MAHLINE storefront:

- `/{locale}/cooperatives/{cooperative}`
- `/{locale}/cooperatives/{cooperative}/categories/{category}`

The page reuses the existing storefront layout and the existing product detail route. Product cards link to `storefront.products.show`; cart and checkout behavior are unchanged.

## Sections

- **Products**: active, orderable products belonging to the current cooperative only.
- **Categories**: active global or cooperative categories that contain at least one visible product from this cooperative. A category page lists only this cooperative's products assigned to that category.
- **About us**: localized introduction, phone number, address and a Google Maps search link. Coordinates are preferred when available; otherwise the address text is used.

## Publication and isolation

The cooperative must be active and have `marketplace_published_at`. Inactive, unpublished, deleted or unknown cooperatives return 404. Products must be active and satisfy the existing storefront orderability conditions (valid simple-product unit/price or at least one valid active variant). No product from another cooperative can appear on the page.

## Images and content

The hero uses the first cooperative gallery photo (`cooperative_photo`), falling back to the cooperative logo. The public introduction is stored in `cooperatives.translations` under `fr.introduction`, `ar.introduction` and `en.introduction`. Back-office and Root cooperative forms expose these fields; cooperative administrators can edit the public introduction without changing legal identity fields.

## Localization and SEO

The storefront supports French, Arabic (RTL) and English. Section query state is preserved in alternate-language links. Cooperative pages use the standard storefront canonical and Open Graph metadata.

## Verification

Feature coverage added to `tests/Feature/Domains/Products/ProductStorefrontTest.php` for cooperative product isolation, category isolation and filtering, introduction/contact/address rendering and Google Maps linking. Run locally:

```bash
php artisan optimize:clear
php artisan test tests/Feature/Domains/Products/ProductStorefrontTest.php
php artisan test tests/Feature/Domains/Cooperatives
php artisan test tests/Feature/Domains/Media
```


## Role shortcuts and editing entry points

- `cooperative_admin`: a dashboard shortcut opens the edit form for the administrator's own cooperative directly. The existing service and controller restrictions remain in force; only public introduction translations, contact details and address can be changed.
- `super_admin`: a dashboard shortcut opens the assigned-cooperatives directory. Each accessible cooperative row has a direct **Manage cooperative storefront** action to open its edit form.
- `super_admin_root`: a dashboard shortcut opens the global cooperative directory. Each cooperative row has a direct **Manage cooperative storefront** action to open its edit form.
- Dashboard and directory labels are translated in French, Arabic and English. No new permission is granted by these shortcuts; existing policies authorize the edit action.


## Public storefront access from role workspaces

- The cooperative directory available to `super_admin` and the Root cooperative directory expose a **View storefront** action on each active, published cooperative row.
- The cooperative administrator dashboard exposes the same action beside each cooperative in that administrator's accessible scope (normally its own cooperative).
- The action opens the existing localized public route using the current application locale. Unpublished or inactive cooperatives display an explicit unavailable label instead of a link that would lead to the storefront's intentional 404 response.
- This is read-only navigation and does not grant publication, editing or cross-cooperative permissions.
