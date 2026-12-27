<?php

use App\Domains\Accounting\Http\Controllers\AccountingReportsController;
use App\Domains\Accounting\Http\Controllers\AccountingSupportingDocumentController;
use App\Domains\Accounting\Http\Controllers\AccountingWorkspaceController;
use App\Domains\Accounting\Http\Controllers\FixedAssetWorkspaceController;
use App\Domains\Accounting\Http\Controllers\JournalEntryReadController;
use App\Domains\Accounting\Http\Controllers\JournalEntryWriteController;
use App\Domains\Catalog\Http\Controllers\CatalogController;
use App\Domains\Catalog\Http\Controllers\CatalogProductController;
use App\Domains\Categories\Http\Controllers\CategoryController;
use App\Domains\Cooperatives\Http\Controllers\CooperativeController;
use App\Domains\Cooperatives\Http\Controllers\CooperativeStorefrontController;
use App\Domains\Dashboard\Http\Controllers\BackOfficeDashboardController;
use App\Domains\Dashboard\Http\Controllers\UserDashboardController;
use App\Domains\Delivery\Http\Controllers\DeliveryCarrierManagementController;
use App\Domains\Delivery\Http\Controllers\DeliveryMissionController;
use App\Domains\Finance\Http\Controllers\CarrierCodRemittanceController;
use App\Domains\Finance\Http\Controllers\FinanceDocumentController;
use App\Domains\Identity\Authentication\Http\Controllers\ApiTokenManagementController;
use App\Domains\Identity\Authentication\Http\Controllers\AuthenticationController;
use App\Domains\Identity\Authentication\Http\Controllers\AuthenticationLockoutController;
use App\Domains\Identity\Authentication\Http\Controllers\AuthenticationSessionController;
use App\Domains\Identity\Authentication\Http\Controllers\DeviceTrustController;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Customer\Http\Controllers\CustomerDashboardController;
use App\Domains\Identity\Customer\Http\Controllers\CustomerProfileController;
use App\Domains\Identity\Customer\Http\Controllers\CustomerRegistrationController;
use App\Domains\Identity\Customer\Http\Middleware\EnsureCustomerAccount;
use App\Domains\Identity\Password\Http\Controllers\ForcedPasswordChangeController;
use App\Domains\Identity\Password\Http\Controllers\PasswordResetController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\CatalogController as SuperAdminRootCatalogController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\CatalogProductController as SuperAdminRootCatalogProductController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\CooperativeCategoryController as SuperAdminRootCooperativeCategoryController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\CooperativeController as SuperAdminRootCooperativeController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\CooperativeMarketplacePublicationController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\DashboardController as SuperAdminRootDashboardController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\GlobalCategoryController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\ProductController as SuperAdminRootProductController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\ProductVariantController as SuperAdminRootProductVariantController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\RootOperationsController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\UserApiTokenController;
use App\Domains\Identity\SuperAdminRoot\Http\Controllers\UserManagementController as SuperAdminRootUserManagementController;
use App\Domains\Identity\UserManagement\Http\Controllers\SuperAdminCooperativeAssignmentController;
use App\Domains\Identity\UserManagement\Http\Controllers\UserInvitationController;
use App\Domains\Identity\UserManagement\Http\Controllers\UserManagementController;
use App\Domains\Identity\Users\Http\Controllers\LocalePreferenceController;
use App\Domains\Identity\Users\Http\Controllers\PersonalAddressController;
use App\Domains\Identity\Users\Http\Controllers\UserProfileController;
use App\Domains\Inventory\Http\Controllers\InventoryCountController;
use App\Domains\Inventory\Http\Controllers\InventoryCountWorkspaceController;
use App\Domains\Inventory\Http\Controllers\InventoryQuarantineController;
use App\Domains\Inventory\Http\Controllers\InventoryReportController;
use App\Domains\Inventory\Http\Controllers\InventorySecurityReportController;
use App\Domains\Inventory\Http\Controllers\InventoryStockController;
use App\Domains\Inventory\Http\Controllers\InventoryThresholdController;
use App\Domains\Inventory\Http\Controllers\InventoryWorkspaceController;
use App\Domains\Media\Http\Controllers\MediaController;
use App\Domains\Media\Http\Controllers\MediaIncidentController;
use App\Domains\Membership\Http\Controllers\MembershipController;
use App\Domains\Notifications\Http\Controllers\NotificationCenterController;
use App\Domains\Orders\Http\Controllers\CooperativeOrderController;
use App\Domains\Orders\Http\Controllers\CustomerOrderHistoryController;
use App\Domains\Orders\Http\Controllers\OrderAvailabilityController;
use App\Domains\Orders\Http\Controllers\OrderSafetyHoldController;
use App\Domains\Products\Http\Controllers\ProductController;
use App\Domains\Products\Http\Controllers\ProductStorefrontController;
use App\Domains\Products\Http\Controllers\ProductVariantController as BackofficeProductVariantController;
use App\Domains\Sales\Http\Controllers\SalesCartController;
use App\Domains\Sales\Http\Controllers\SalesCartPageController;
use App\Domains\Treasury\Http\Controllers\TreasuryController;
use App\Support\Http\Controllers\SitemapController;
use App\Support\Http\Controllers\StorefrontContactController;
use App\Support\Http\Middleware\SetStorefrontLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::prefix('authentication')
    ->name('authentication.')
    ->group(function (): void {
        /*
         * Display authentication endpoint.
         */
        Route::get(
            '/login',
            [AuthenticationController::class, 'showLogin']
        )->name('login');

        /*
         * Authenticate user.
         */
        Route::post(
            '/login',
            [AuthenticationController::class, 'login']
        )->name('login.store');

        /*
         * Logout authenticated user.
         */
        Route::post(
            '/logout',
            [AuthenticationController::class, 'logout']
        )->name('logout');
    });

/*
|--------------------------------------------------------------------------
| Customer registration and email verification
|--------------------------------------------------------------------------
*/
Route::prefix('customer')
    ->name('customer.')
    ->group(function (): void {
        // Customer access screens are localized; all original security middleware and
        // throttles are preserved. Private customer workspace routes remain unlocalized.
        Route::get('email/change/verify', [CustomerProfileController::class, 'verifyEmailChange'])
            ->middleware('throttle:10,1')
            ->name('email.change.verify');

        Route::post('logout', [AuthenticationController::class, 'logout'])
            ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
            ->name('logout');

        Route::prefix('security/devices')
            ->name('security.devices.')
            ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
            ->group(function (): void {
                Route::get('/', [DeviceTrustController::class, 'index'])->name('index');
                Route::delete('{device}', [DeviceTrustController::class, 'destroy'])->name('destroy');
                Route::post('{device}/replace', [DeviceTrustController::class, 'replace'])->name('replace');
            });

        Route::prefix('security/password')
            ->name('security.password.')
            ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
            ->group(function (): void {
                Route::get('/', [ForcedPasswordChangeController::class, 'edit'])->name('edit');
                Route::put('/', [ForcedPasswordChangeController::class, 'update'])->name('update');
            });

        Route::prefix('password/change-required')
            ->name('password.force-change.')
            ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
            ->group(function (): void {
                Route::get('/', [ForcedPasswordChangeController::class, 'edit'])->name('edit');
                Route::put('/', [ForcedPasswordChangeController::class, 'update'])->name('update');
            });
    });

Route::get('/sitemap.xml', [SitemapController::class, '__invoke'])->name('seo.sitemap');
Route::get('/sitemap/{type}/{page}.xml', [SitemapController::class, 'chunk'])
    ->whereIn('type', ['static', 'cooperatives', 'products', 'categories'])
    ->whereNumber('page')
    ->name('seo.sitemap.chunk');

Route::permanentRedirect('/contact', '/fr/contact');
Route::permanentRedirect('/tarifs', '/fr/tarifs');
Route::permanentRedirect('/a-propos', '/fr/a-propos');
Route::permanentRedirect('/solution', '/fr/solution');
Route::permanentRedirect('/fonctionnalites', '/fr/fonctionnalites');
Route::permanentRedirect('/faq', '/fr/faq');
Route::permanentRedirect('/partenaires', '/fr/partenaires');
Route::permanentRedirect('/boutique', '/fr/boutique');
Route::permanentRedirect('/boutique/produits/{product}', '/fr/boutique/produits/{product}')->whereUlid('product');
Route::permanentRedirect('/panier', '/fr/panier');
Route::permanentRedirect('/customer/login', '/fr/customer/login');
Route::permanentRedirect('/customer/register', '/fr/customer/register');
Route::permanentRedirect('/customer/password/forgot', '/fr/customer/password/forgot');
Route::permanentRedirect('/customer/verification/notice', '/fr/customer/verification/notice');
Route::get('/customer/verification/verify', function (): RedirectResponse {
    return redirect('/fr/customer/verification/verify?'.http_build_query(request()->query()), 301);
})->middleware('throttle:10,1');
Route::get('/customer/password/reset', function (): RedirectResponse {
    return redirect('/fr/customer/password/reset?'.http_build_query(request()->query()), 301);
});

Route::prefix('{locale}')->where(['locale' => 'fr|ar|en'])->middleware(SetStorefrontLocale::class)->group(function (): void {
    Route::middleware('guest')->prefix('authentication')->name('authentication.localized.')->group(function (): void {
        Route::get('login', [AuthenticationController::class, 'showLogin'])->name('login');
    });

    Route::middleware('guest')->prefix('customer')->name('customer.')->group(function (): void {
        Route::get('login', [AuthenticationController::class, 'showCustomerLogin'])->name('login');
        Route::post('login', [AuthenticationController::class, 'loginCustomer'])->middleware('throttle:5,1')->name('login.store');
        Route::get('register', [CustomerRegistrationController::class, 'create'])->name('register');
        Route::post('register', [CustomerRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
        Route::get('password/forgot', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
        Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
        Route::get('password/reset', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
        Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    });

    Route::prefix('customer')->name('customer.')->group(function (): void {
        Route::get('verification/notice', [CustomerRegistrationController::class, 'notice'])->name('verification.notice');
        Route::get('verification/verify', [CustomerRegistrationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
        Route::post('verification/resend', [CustomerRegistrationController::class, 'resend'])->middleware('throttle:10,1')->name('verification.resend');
    });

    Route::view('/', 'welcome')->name('storefront.home');
    Route::get('/contact', [StorefrontContactController::class, 'show'])->name('storefront.contact.show');
    Route::view('/tarifs', 'storefront.pricing')->name('storefront.pricing');
    Route::view('/a-propos', 'storefront.institutional', ['page' => 'about'])->name('storefront.about');
    Route::view('/solution', 'storefront.institutional', ['page' => 'solution'])->name('storefront.solution');
    Route::view('/fonctionnalites', 'storefront.institutional', ['page' => 'features'])->name('storefront.features');
    Route::view('/faq', 'storefront.institutional', ['page' => 'faq'])->name('storefront.faq');
    Route::view('/partenaires', 'storefront.institutional', ['page' => 'partners'])->name('storefront.partners');
    Route::post('/contact', [StorefrontContactController::class, 'store'])->middleware('throttle:3,10')->name('storefront.contact.store');
    Route::get('/boutique', [ProductStorefrontController::class, 'index'])->name('storefront.products.index');
    Route::get('/boutique/produits/{product}', [ProductStorefrontController::class, 'show'])->whereUlid('product')->name('storefront.products.show');
    Route::get('/cooperatives/{cooperative}', [CooperativeStorefrontController::class, 'show'])->whereUlid('cooperative')->name('storefront.cooperatives.show');
    Route::get('/cooperatives/{cooperative}/categories/{category}', [CooperativeStorefrontController::class, 'category'])->whereUlid('cooperative')->whereUlid('category')->name('storefront.cooperatives.categories.show');
    Route::get('/panier', [SalesCartPageController::class, 'show'])->name('sales.cart.page');

    Route::prefix('cart')->name('sales.cart.')->group(function (): void {
        Route::get('/', [SalesCartController::class, 'show'])
            ->middleware('throttle:120,1')
            ->name('show');
        Route::post('/items', [SalesCartController::class, 'addItem'])
            ->middleware('throttle:60,1')
            ->name('items.store');
        Route::post('/items/{itemId}/accept-current', [SalesCartController::class, 'acceptCurrentChanges'])
            ->whereUlid('itemId')
            ->middleware('throttle:30,1')
            ->name('items.accept-current');
        Route::patch('/items/{itemId}', [SalesCartController::class, 'updateItem'])
            ->whereUlid('itemId')
            ->middleware('throttle:60,1')
            ->name('items.update');
        Route::delete('/items/{itemId}', [SalesCartController::class, 'removeItem'])
            ->whereUlid('itemId')
            ->middleware('throttle:60,1')
            ->name('items.destroy');
        Route::delete('/', [SalesCartController::class, 'clear'])
            ->middleware('throttle:20,1')
            ->name('clear');

        Route::middleware([
            'auth',
            EnsureActiveAuthenticationSession::class,
            'role:customer',
            EnsureCustomerAccount::class,
        ])->group(function (): void {
            Route::get('/checkout', [SalesCartController::class, 'checkoutPage'])
                ->name('checkout.page');
            Route::post('/checkout/direct', [SalesCartController::class, 'startDirectCheckout'])
                ->middleware('throttle:20,1')
                ->name('checkout.direct.start');
            Route::get('/checkout/direct/{cartId}', [SalesCartController::class, 'directCheckoutPage'])
                ->whereUlid('cartId')
                ->name('checkout.direct');
            Route::get('/checkout/preview', [SalesCartController::class, 'checkoutPreview'])
                ->middleware('throttle:30,1')
                ->name('checkout.preview');
            Route::post('/checkout/confirm', [SalesCartController::class, 'checkoutConfirm'])
                ->middleware('throttle:10,1')
                ->name('checkout.confirm');
        });
    });
});

Route::middleware([
    'auth',
    EnsureActiveAuthenticationSession::class,
    'role:super_admin_root,super_admin,cooperative_admin,user,customer',
])->prefix('orders')->name('orders.')->group(function (): void {
    Route::get('{orderId}/availability', [OrderAvailabilityController::class, 'show'])
        ->whereUlid('orderId')
        ->name('availability.show');
});

Route::prefix('notifications')
    ->name('notifications.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root,super_admin,cooperative_admin,user,customer,delivery_carrier'])
    ->group(function (): void {
        Route::get('/', [NotificationCenterController::class, 'index'])->name('index');
        Route::get('/{notificationId}/open', [NotificationCenterController::class, 'open'])
            ->whereUuid('notificationId')->name('open');
        Route::post('/read-all', [NotificationCenterController::class, 'markAllRead'])->name('read-all');
        Route::post('/{notificationId}/read', [NotificationCenterController::class, 'markRead'])
            ->whereUuid('notificationId')->name('read');
    });

/*
|--------------------------------------------------------------------------
| Password Reset
|--------------------------------------------------------------------------
*/
Route::prefix('password')
    ->name('password.')
    ->group(function (): void {
        // Display the forgot-password form.
        Route::get(
            '/forgot',
            [PasswordResetController::class, 'showForgotForm']
        )->name('request');

        // Send the password-reset email.
        Route::post(
            '/forgot',
            [PasswordResetController::class, 'forgot']
        )->middleware('throttle:5,1')->name('email');

        // Display the password-reset form.
        Route::get(
            '/reset',
            [PasswordResetController::class, 'showResetForm']
        )->name('reset');

        // Apply the new password.
        Route::post(
            '/reset',
            [PasswordResetController::class, 'reset']
        )->middleware('throttle:10,1')->name('update');
    });

Route::prefix('password/change-required')
    ->name('password.force-change.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root,super_admin,cooperative_admin,user,delivery_carrier'])
    ->group(function (): void {
        Route::get('/', [ForcedPasswordChangeController::class, 'edit'])->name('edit');
        Route::put('/', [ForcedPasswordChangeController::class, 'update'])->name('update');
    });

Route::get('/security/password', [ForcedPasswordChangeController::class, 'edit'])
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root,super_admin,cooperative_admin,user,delivery_carrier'])
    ->name('security.password.edit');

/*
|--------------------------------------------------------------------------
| Application
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('storefront.home', ['locale' => 'fr']);
    }

    $user = auth()->user();

    if ($user->hasRole('customer')) {
        return redirect()->route($user->must_change_password
            ? 'customer.password.force-change.edit'
            : 'customer.dashboard');
    }

    if ($user->must_change_password) {
        return redirect()->route('password.force-change.edit');
    }

    if ($user->hasRole('delivery_carrier')) {
        return redirect()->route('delivery.missions.index');
    }

    if ($user->hasRole('super_admin_root')) {
        return redirect()->route('root.backoffice.dashboard');
    }

    if ($user->hasRole('user')) {
        return redirect()->route('user.dashboard');
    }

    if ($user->hasAnyRole(['super_admin', 'cooperative_admin'])) {
        return redirect()->route('backoffice.dashboard');
    }

    abort(403);
});

Route::get('/user/dashboard', [UserDashboardController::class, '__invoke'])
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:user'])
    ->name('user.dashboard');

Route::prefix('customer/orders')
    ->name('customer.orders.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
    ->group(function (): void {
        Route::get('/', [CustomerOrderHistoryController::class, 'index'])->name('index');
        Route::get('/{orderId}', [CustomerOrderHistoryController::class, 'show'])
            ->whereUlid('orderId')
            ->name('show');
        Route::post('/{orderId}/cooperatives/{cooperativeOrderId}/cancel', [CustomerOrderHistoryController::class, 'cancelSuborder'])
            ->whereUlid('orderId')
            ->whereUlid('cooperativeOrderId')
            ->middleware('throttle:10,1')
            ->name('cooperative-orders.cancel');
    });

Route::get('/customer/dashboard', [CustomerDashboardController::class, '__invoke'])
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
    ->name('customer.dashboard');

Route::prefix('customer/profile')
    ->name('customer.profile.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
    ->group(function (): void {
        Route::get('/', [CustomerProfileController::class, 'edit'])->name('edit');
        Route::patch('locale', [CustomerProfileController::class, 'updateLocale'])->name('locale.update');
        Route::put('/', [CustomerProfileController::class, 'update'])->name('update');
        Route::post('photo', [CustomerProfileController::class, 'uploadProfileImage'])
            ->middleware('throttle:10,1')
            ->name('photo.store');
        Route::delete('photo', [CustomerProfileController::class, 'deleteProfileImage'])
            ->middleware('throttle:10,1')
            ->name('photo.destroy');
        Route::post('addresses', [CustomerProfileController::class, 'storeAddress'])->name('addresses.store');
        Route::patch('addresses/{address}', [CustomerProfileController::class, 'updateAddress'])->name('addresses.update');
        Route::patch('addresses/{address}/primary', [CustomerProfileController::class, 'setPrimaryAddress'])->name('addresses.primary');
        Route::delete('addresses/{address}', [CustomerProfileController::class, 'deleteAddress'])->name('addresses.destroy');
        Route::post('email', [CustomerProfileController::class, 'requestEmailChange'])
            ->middleware('throttle:5,1')
            ->name('email.change');
    });

Route::post('/customer/security/sessions/extend', [AuthenticationSessionController::class, 'extend'])
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
    ->name('customer.security.sessions.extend');

Route::get('/user/invitation/accept', [UserInvitationController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('user-invitations.show');

Route::post('/user/invitation/accept', [UserInvitationController::class, 'accept'])
    ->middleware('throttle:5,1')
    ->name('user-invitations.accept');

Route::prefix('root/back-office')
    ->name('root.backoffice.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root'])
    ->group(function (): void {
        Route::get('dashboard', [SuperAdminRootDashboardController::class, '__invoke'])
            ->name('dashboard');

        Route::get('dashboard/orders', [SuperAdminRootDashboardController::class, 'orders'])
            ->name('dashboard.orders');
        Route::get('delivery-missions', [RootOperationsController::class, 'deliveryMissions'])->name('delivery-missions.index');
        Route::post('delivery-missions/{mission}/delivered', [RootOperationsController::class, 'confirmDelivery'])
            ->whereUlid('mission')
            ->middleware('throttle:20,1')
            ->name('delivery-missions.delivered');

        Route::get('cooperative-publications', [CooperativeMarketplacePublicationController::class, 'index'])
            ->name('cooperative-publications.index');
        Route::patch('cooperative-publications/{cooperative}/publish', [CooperativeMarketplacePublicationController::class, 'publish'])
            ->whereUlid('cooperative')
            ->name('cooperative-publications.publish');
        Route::patch('cooperative-publications/{cooperative}/unpublish', [CooperativeMarketplacePublicationController::class, 'unpublish'])
            ->whereUlid('cooperative')
            ->name('cooperative-publications.unpublish');
        Route::get('cod-receipts', [RootOperationsController::class, 'codReceipts'])->name('cod-receipts.index');

        Route::get('profile/address', [PersonalAddressController::class, 'edit'])->name('profile.address.edit');
        Route::put('profile/address', [PersonalAddressController::class, 'update'])->name('profile.address.update');
        Route::put('users/{user}/address', [PersonalAddressController::class, 'updateUser'])->name('users.address.update');

        Route::get('security/authentication-lockouts', [AuthenticationLockoutController::class, 'index'])
            ->name('security.authentication-lockouts.index');
        Route::post('security/authentication-lockouts/unlock', [AuthenticationLockoutController::class, 'unlock'])
            ->name('security.authentication-lockouts.unlock');
        Route::post('security/authentication-lockouts/emergency-lock', [AuthenticationLockoutController::class, 'emergencyLock'])
            ->name('security.authentication-lockouts.emergency-lock');
        Route::post('security/authentication-lockouts/emergency-unlock', [AuthenticationLockoutController::class, 'releaseEmergencyLock'])
            ->name('security.authentication-lockouts.emergency-unlock');

        Route::get('security/sessions', [AuthenticationSessionController::class, 'rootIndex'])
            ->name('security.sessions.index');
        Route::post('security/sessions/extend', [AuthenticationSessionController::class, 'extend'])
            ->name('security.sessions.extend');
        Route::post('security/sessions/logout-everywhere', [AuthenticationController::class, 'logoutEverywhere'])
            ->name('security.sessions.logout-everywhere');
        Route::delete('security/sessions/{session}', [AuthenticationSessionController::class, 'revokeOwn'])
            ->name('security.sessions.destroy');

        Route::prefix('security/devices')
            ->name('security.devices.')
            ->group(function (): void {
                Route::get('/', [DeviceTrustController::class, 'index'])->name('index');
                Route::delete('{device}', [DeviceTrustController::class, 'destroy'])->name('destroy');
                Route::post('{device}/replace', [DeviceTrustController::class, 'replace'])->name('replace');
            });

        Route::get('security/api-tokens', [ApiTokenManagementController::class, 'index'])
            ->name('security.api-tokens.index');
        Route::post('security/api-tokens', [ApiTokenManagementController::class, 'store'])
            ->name('security.api-tokens.store');
        Route::delete('security/api-tokens', [ApiTokenManagementController::class, 'destroyAll'])
            ->name('security.api-tokens.destroy-all');
        Route::delete('security/api-tokens/{token}', [ApiTokenManagementController::class, 'destroy'])
            ->name('security.api-tokens.destroy');

        Route::delete('users/{user}/sessions/{session}', [AuthenticationSessionController::class, 'revokeForUser'])
            ->name('users.sessions.destroy');

        Route::post('users/{user}/api-tokens', [UserApiTokenController::class, 'storeForUser'])
            ->name('users.api-tokens.store');
        Route::delete('users/{user}/api-tokens', [UserApiTokenController::class, 'destroyAllFromBackOffice'])
            ->name('users.api-tokens.destroy-all');
        Route::delete('users/{user}/api-tokens/{token}', [UserApiTokenController::class, 'destroyFromBackOffice'])
            ->name('users.api-tokens.destroy');

        Route::get('users', [SuperAdminRootUserManagementController::class, 'index'])
            ->name('users.index');
        Route::get('users/create', [SuperAdminRootUserManagementController::class, 'create'])
            ->name('users.create');
        Route::get('users/{user}/edit', [SuperAdminRootUserManagementController::class, 'edit'])
            ->name('users.edit');
        Route::put('users/{user}', [SuperAdminRootUserManagementController::class, 'update'])
            ->name('users.update');
        Route::post('users', [SuperAdminRootUserManagementController::class, 'store'])
            ->name('users.store');
        Route::get('users/{user}', [SuperAdminRootUserManagementController::class, 'show'])
            ->name('users.show');
        Route::patch('users/{user}/activate', [SuperAdminRootUserManagementController::class, 'activate'])
            ->name('users.activate');
        Route::patch('users/{user}/activate-and-verify', [SuperAdminRootUserManagementController::class, 'activateAndVerify'])
            ->name('users.activate-and-verify');
        Route::patch('users/{user}/activate-and-verify-genpass', [SuperAdminRootUserManagementController::class, 'activateAndVerifyWithGenericPassword'])
            ->name('users.activate-and-verify-genpass');
        Route::patch('users/{user}/deactivate', [SuperAdminRootUserManagementController::class, 'deactivate'])
            ->name('users.deactivate');
        Route::patch('users/{user}/suspend', [SuperAdminRootUserManagementController::class, 'suspend'])
            ->name('users.suspend');
        Route::patch('users/{user}/archive', [SuperAdminRootUserManagementController::class, 'archive'])
            ->name('users.archive');
        Route::patch('users/{user}/restore', [SuperAdminRootUserManagementController::class, 'restore'])
            ->name('users.restore');
        Route::delete('users/{user}', [SuperAdminRootUserManagementController::class, 'destroy'])
            ->name('users.destroy');
        Route::patch('users/{user}/restore-deleted', [SuperAdminRootUserManagementController::class, 'restoreDeleted'])
            ->name('users.restore-deleted');
        Route::post('users/{user}/resend-invitation', [SuperAdminRootUserManagementController::class, 'resendInvitation'])
            ->name('users.resend-invitation');
        Route::post('users/{user}/send-password-reset', [SuperAdminRootUserManagementController::class, 'sendPasswordReset'])
            ->name('users.send-password-reset');

        Route::get('users/{superAdmin}/cooperatives', [SuperAdminCooperativeAssignmentController::class, 'index'])
            ->name('users.cooperatives.index');
        Route::post('users/{superAdmin}/cooperatives/{cooperative}', [SuperAdminCooperativeAssignmentController::class, 'store'])
            ->name('users.cooperatives.store');
        Route::delete('users/{superAdmin}/cooperatives/{cooperative}', [SuperAdminCooperativeAssignmentController::class, 'destroy'])
            ->name('users.cooperatives.destroy');

        Route::resource('cooperatives', SuperAdminRootCooperativeController::class)
            ->except(['destroy'])
            ->names('cooperatives');

        Route::delete('cooperatives/{cooperative}', [SuperAdminRootCooperativeController::class, 'destroy'])
            ->name('cooperatives.destroy');
        Route::patch('cooperatives/{cooperative}/restore-deleted', [SuperAdminRootCooperativeController::class, 'restoreDeleted'])
            ->name('cooperatives.restore-deleted');

        foreach (['activate', 'deactivate', 'suspend', 'archive'] as $action) {
            Route::patch(
                'cooperatives/{cooperative}/'.$action,
                [SuperAdminRootCooperativeController::class, $action],
            )->name('cooperatives.'.$action);
        }

        Route::prefix('cooperatives/{cooperative}')
            ->name('cooperatives.')
            ->group(function (): void {
                Route::resource(
                    'categories',
                    SuperAdminRootCooperativeCategoryController::class,
                )
                    ->except(['show'])
                    ->names('categories');

                Route::resource(
                    'catalogs',
                    SuperAdminRootCatalogController::class,
                )
                    ->except(['destroy'])
                    ->names('catalogs');

                Route::get('catalogs/{catalog}/pdf', [SuperAdminRootCatalogController::class, 'downloadPdf'])
                    ->name('catalogs.pdf');

                Route::delete(
                    'catalogs/{catalog}',
                    [SuperAdminRootCatalogController::class, 'destroy'],
                )->name('catalogs.destroy');

                Route::post(
                    'catalogs/{catalog}/products',
                    [SuperAdminRootCatalogProductController::class, 'store'],
                )->name('catalogs.products.store');

                Route::delete(
                    'catalogs/{catalog}/products/{product}',
                    [SuperAdminRootCatalogProductController::class, 'destroy'],
                )->name('catalogs.products.destroy');

                Route::resource(
                    'products',
                    SuperAdminRootProductController::class,
                )->names('products');

                Route::patch(
                    'products/{product}/reactivate',
                    [SuperAdminRootProductController::class, 'reactivate'],
                )->name('products.reactivate');

                Route::patch(
                    'products/{product}/restore',
                    [SuperAdminRootProductController::class, 'restore'],
                )->name('products.restore');

                Route::prefix('products/{product}/variants')
                    ->name('products.variants.')
                    ->group(function (): void {
                        Route::get('create', [SuperAdminRootProductVariantController::class, 'create'])
                            ->whereUlid('product')->name('create');
                        Route::post('/', [SuperAdminRootProductVariantController::class, 'store'])
                            ->whereUlid('product')->name('store');
                        Route::get('{variant}/edit', [SuperAdminRootProductVariantController::class, 'edit'])
                            ->whereUlid('product')->whereUlid('variant')->name('edit');
                        Route::put('{variant}', [SuperAdminRootProductVariantController::class, 'update'])
                            ->whereUlid('product')->whereUlid('variant')->name('update');
                        Route::patch('{variant}/activate', [SuperAdminRootProductVariantController::class, 'activate'])
                            ->whereUlid('product')->whereUlid('variant')->name('activate');
                        Route::patch('{variant}/deactivate', [SuperAdminRootProductVariantController::class, 'deactivate'])
                            ->whereUlid('product')->whereUlid('variant')->name('deactivate');
                        Route::patch('{variant}/restore', [SuperAdminRootProductVariantController::class, 'restore'])
                            ->whereUlid('product')->whereUlid('variant')->name('restore');
                        Route::delete('{variant}', [SuperAdminRootProductVariantController::class, 'destroy'])
                            ->whereUlid('product')->whereUlid('variant')->name('destroy');
                    });
            });

        Route::resource('categories', GlobalCategoryController::class)
            ->except(['show'])
            ->names('categories');
    });

Route::prefix('back-office/profile')
    ->name('backoffice.profile.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin,cooperative_admin,user'])
    ->group(function (): void {
        Route::get('/', [UserProfileController::class, 'edit'])->name('edit');
        Route::put('/', [UserProfileController::class, 'update'])->name('update');
        Route::post('/photo', [UserProfileController::class, 'storePhoto'])
            ->middleware('throttle:10,1')
            ->name('photo.store');
        Route::delete('/photo', [UserProfileController::class, 'deletePhoto'])
            ->middleware('throttle:10,1')
            ->name('photo.destroy');
    });

/*
|--------------------------------------------------------------------------
| Personal security sessions
|--------------------------------------------------------------------------
|
| Every authenticated active user may manage only their own web sessions.
| The controller enforces session ownership; this group does not grant
| access to back-office user or cooperative management routes.
|
*/
Route::prefix('back-office')
    ->name('backoffice.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin,cooperative_admin,user'])
    ->group(function (): void {
        Route::get('profile/address', [PersonalAddressController::class, 'edit'])->name('profile.address.edit');
        Route::put('profile/address', [PersonalAddressController::class, 'update'])->name('profile.address.update');
        Route::put('users/{user}/address', [PersonalAddressController::class, 'updateUser'])->name('users.address.update');

        Route::get('security/sessions', [AuthenticationSessionController::class, 'index'])
            ->name('security.sessions.index');
        Route::post('security/sessions/extend', [AuthenticationSessionController::class, 'extend'])
            ->name('security.sessions.extend');
        Route::post('security/sessions/logout-everywhere', [AuthenticationController::class, 'logoutEverywhere'])
            ->name('security.sessions.logout-everywhere');
        Route::delete('security/sessions/{session}', [AuthenticationSessionController::class, 'revokeOwn'])
            ->name('security.sessions.destroy');

        Route::prefix('security/devices')
            ->name('security.devices.')
            ->group(function (): void {
                Route::get('/', [DeviceTrustController::class, 'index'])->name('index');
                Route::delete('{device}', [DeviceTrustController::class, 'destroy'])->name('destroy');
                Route::post('{device}/replace', [DeviceTrustController::class, 'replace'])->name('replace');
            });

        Route::get('security/api-tokens', [ApiTokenManagementController::class, 'index'])
            ->name('security.api-tokens.index');
        Route::post('security/api-tokens', [ApiTokenManagementController::class, 'store'])
            ->name('security.api-tokens.store');
        Route::delete('security/api-tokens', [ApiTokenManagementController::class, 'destroyAll'])
            ->name('security.api-tokens.destroy-all');
        Route::delete('security/api-tokens/{token}', [ApiTokenManagementController::class, 'destroy'])
            ->name('security.api-tokens.destroy');

        // Cooperative staff may consult their own product catalogue; mutations
        // remain in the administrator-only route group below and are policy-guarded.
        Route::get('cooperatives/{cooperative}/products', [ProductController::class, 'index'])
            ->whereUlid('cooperative')
            ->name('products.index');
        Route::get('cooperatives/{cooperative}/products/{product}', [ProductController::class, 'show'])
            ->whereUlid('cooperative')
            ->whereUlid('product')
            ->name('products.show');
    });

Route::prefix('back-office')
    ->name('backoffice.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin,cooperative_admin'])
    ->group(function (): void {

        Route::get('dashboard', [BackOfficeDashboardController::class, '__invoke'])
            ->name('dashboard');

        Route::post('cooperative-context', [BackOfficeDashboardController::class, 'selectCooperative'])
            ->middleware('throttle:20,1')
            ->name('cooperative-context.select');

        Route::get('users', [UserManagementController::class, 'index'])
            ->name('users.index');

        Route::get('users/create', [UserManagementController::class, 'create'])
            ->name('users.create');

        Route::post('users', [UserManagementController::class, 'store'])
            ->name('users.store');

        Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])
            ->name('users.edit');

        Route::put('users/{user}', [UserManagementController::class, 'update'])
            ->name('users.update');

        Route::get('users/{user}', [UserManagementController::class, 'show'])
            ->name('users.show');

        Route::patch('users/{user}/activate', [UserManagementController::class, 'activate'])
            ->name('users.activate');

        Route::patch('users/{user}/deactivate', [UserManagementController::class, 'deactivate'])
            ->name('users.deactivate');

        Route::patch('users/{user}/suspend', [UserManagementController::class, 'suspend'])
            ->name('users.suspend');

        Route::patch('users/{user}/archive', [UserManagementController::class, 'archive'])
            ->name('users.archive');

        Route::patch('users/{user}/restore', [UserManagementController::class, 'restore'])
            ->name('users.restore');

        Route::delete('users/{user}', [UserManagementController::class, 'destroy'])
            ->name('users.destroy');

        Route::patch('users/{user}/restore-deleted', [UserManagementController::class, 'restoreDeleted'])
            ->name('users.restore-deleted');

        Route::post('users/{user}/resend-invitation', [UserManagementController::class, 'resendInvitation'])
            ->name('users.resend-invitation');
        Route::post('users/{user}/send-password-reset', [UserManagementController::class, 'sendPasswordReset'])
            ->name('users.send-password-reset');

        Route::prefix('super-admins/{superAdmin}')
            ->name('super-admins.')
            ->group(function (): void {
                Route::get(
                    'cooperatives',
                    [SuperAdminCooperativeAssignmentController::class, 'index'],
                )->name('cooperatives.index');

                Route::post(
                    'cooperatives/{cooperative}',
                    [SuperAdminCooperativeAssignmentController::class, 'store'],
                )->name('cooperatives.store');

                Route::delete(
                    'cooperatives/{cooperative}',
                    [SuperAdminCooperativeAssignmentController::class, 'destroy'],
                )->name('cooperatives.destroy');
            });

        Route::resource('cooperatives', CooperativeController::class)
            ->except(['destroy'])
            ->names('cooperatives');

        Route::delete('cooperatives/{cooperative}', [CooperativeController::class, 'destroy'])
            ->name('cooperatives.destroy');

        foreach (['activate', 'deactivate', 'suspend', 'archive'] as $action) {
            Route::patch(
                'cooperatives/{cooperative}/'.$action,
                [CooperativeController::class, $action],
            )->name('cooperatives.'.$action);
        }

        Route::prefix('cooperatives/{cooperative}')
            ->group(function (): void {

                // Catalogues
                Route::resource('catalogs', CatalogController::class)
                    ->except(['destroy'])
                    ->names('catalogs');

                Route::get('catalogs/{catalog}/pdf', [CatalogController::class, 'downloadPdf'])
                    ->name('catalogs.pdf');

                Route::delete(
                    'catalogs/{catalog}',
                    [CatalogController::class, 'destroy'],
                )->name('catalogs.destroy');

                // Gestion des produits associés à un catalogue
                Route::post(
                    'catalogs/{catalog}/products',
                    [CatalogProductController::class, 'store'],
                )->name('catalogs.products.store');

                Route::delete(
                    'catalogs/{catalog}/products/{product}',
                    [CatalogProductController::class, 'destroy'],
                )->name('catalogs.products.destroy');

                // Catégories
                Route::resource('categories', CategoryController::class)
                    ->except(['show'])
                    ->names('categories');

                // Produits
                Route::resource('products', ProductController::class)
                    ->except(['index', 'show'])
                    ->names('products');

                Route::patch(
                    'products/{product}/reactivate',
                    [ProductController::class, 'reactivate'],
                )->name('products.reactivate');

                Route::patch(
                    'products/{product}/restore',
                    [ProductController::class, 'restore'],
                )->name('products.restore');

                Route::prefix('products/{product}/variants')
                    ->name('products.variants.')
                    ->group(function (): void {
                        Route::get('create', [BackofficeProductVariantController::class, 'create'])->whereUlid('product')->name('create');
                        Route::post('/', [BackofficeProductVariantController::class, 'store'])->whereUlid('product')->name('store');
                        Route::get('{variant}/edit', [BackofficeProductVariantController::class, 'edit'])->whereUlid('product')->whereUlid('variant')->name('edit');
                        Route::put('{variant}', [BackofficeProductVariantController::class, 'update'])->whereUlid('product')->whereUlid('variant')->name('update');
                        Route::patch('{variant}/activate', [BackofficeProductVariantController::class, 'activate'])->whereUlid('product')->whereUlid('variant')->name('activate');
                        Route::patch('{variant}/deactivate', [BackofficeProductVariantController::class, 'deactivate'])->whereUlid('product')->whereUlid('variant')->name('deactivate');
                        Route::delete('{variant}', [BackofficeProductVariantController::class, 'destroy'])->whereUlid('product')->whereUlid('variant')->name('destroy');
                        Route::patch('{variant}/restore', [BackofficeProductVariantController::class, 'restore'])->whereUlid('product')->whereUlid('variant')->name('restore');
                    });
            });
    });

// Route::get('/_debug/auth-session', function () {
//     return response()->json([
//         'authenticated' => auth()->check(),
//         'user_id' => auth()->id(),
//         'laravel_session_id' => session()->getId(),
//         'authentication_session_id' => session()->get(
//             'authentication_session_id'
//         ),
//     ]);
// });

Route::prefix('back-office/membership')
    ->name('backoffice.membership.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:cooperative_admin,super_admin,super_admin_root'])
    ->group(function (): void {
        Route::get('/', [MembershipController::class, 'index'])->name('index');
        Route::get('/{memberId}', [MembershipController::class, 'show'])->whereUlid('memberId')->name('show');

        Route::middleware('role:cooperative_admin')->group(function (): void {
            Route::get('/create', [MembershipController::class, 'create'])->name('create');
            Route::post('/', [MembershipController::class, 'store'])->name('store');
            Route::patch('/{memberId}/status', [MembershipController::class, 'changeStatus'])->whereUlid('memberId')->name('status');
        });
    });

Route::prefix('backoffice/accounting')
    ->name('backoffice.accounting.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:cooperative_admin,super_admin,super_admin_root'])
    ->group(function (): void {
        Route::get('/{cooperativeId}/documents', [AccountingSupportingDocumentController::class, 'index'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.documents.view')->name('documents.index');
        Route::post('/{cooperativeId}/documents', [AccountingSupportingDocumentController::class, 'store'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.documents.manage', 'throttle:10,1'])->name('documents.store');
        Route::get('/{cooperativeId}/reports', [AccountingReportsController::class, 'index'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.reports.view')->name('reports');
        Route::get('/{cooperativeId}/reports/export', [AccountingReportsController::class, 'export'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.reports.view')->name('reports.export');
        Route::get('/{cooperativeId}/entries/export', [JournalEntryReadController::class, 'export'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.reports.view')->name('entries.export');
        Route::get('/{cooperativeId}/entries/create', [JournalEntryWriteController::class, 'create'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.entries.create')->name('entries.create');
        Route::post('/{cooperativeId}/entries', [JournalEntryWriteController::class, 'store'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.entries.create', 'throttle:20,1'])->name('entries.store');
        Route::get('/{cooperativeId}/entries', [JournalEntryReadController::class, 'index'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.reports.view')->name('entries.index');
        Route::get('/{cooperativeId}/entries/{entryId}', [JournalEntryReadController::class, 'show'])
            ->whereUlid('cooperativeId')->whereUlid('entryId')
            ->middleware('can:accounting.reports.view')->name('entries.show');
        Route::get('/{cooperativeId}', [AccountingWorkspaceController::class, 'index'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.configuration.view')->name('index');
        Route::post('/{cooperativeId}/journals', [AccountingWorkspaceController::class, 'storeJournal'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.journals.manage', 'throttle:20,1'])->name('journals.store');
        Route::patch('/{cooperativeId}/journals/{journalId}', [AccountingWorkspaceController::class, 'updateJournal'])
            ->whereUlid('cooperativeId')->whereUlid('journalId')
            ->middleware(['can:accounting.journals.manage', 'throttle:20,1'])->name('journals.update');
        Route::post('/{cooperativeId}/periods', [AccountingWorkspaceController::class, 'openPeriod'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.periods.manage', 'throttle:10,1'])->name('periods.store');
        Route::post('/{cooperativeId}/periods/{periodId}/request-closure', [AccountingWorkspaceController::class, 'requestPeriodClosure'])
            ->whereUlid('cooperativeId')->whereUlid('periodId')
            ->middleware(['can:accounting.periods.close', 'throttle:10,1'])->name('periods.request-closure');
        Route::post('/{cooperativeId}/periods/{periodId}/approve-closure', [AccountingWorkspaceController::class, 'approvePeriodClosure'])
            ->whereUlid('cooperativeId')->whereUlid('periodId')
            ->middleware(['can:accounting.periods.close', 'throttle:10,1'])->name('periods.approve-closure');
        Route::post('/{cooperativeId}/periods/{periodId}/reject-closure', [AccountingWorkspaceController::class, 'rejectPeriodClosure'])
            ->whereUlid('cooperativeId')->whereUlid('periodId')
            ->middleware(['can:accounting.periods.close', 'throttle:10,1'])->name('periods.reject-closure');
        Route::get('/{cooperativeId}/periods/{periodId}/verify-closure-snapshot', [AccountingWorkspaceController::class, 'verifyPeriodClosureSnapshot'])
            ->whereUlid('cooperativeId')->whereUlid('periodId')
            ->middleware('can:accounting.configuration.view')->name('periods.verify-closure-snapshot');
    });

Route::prefix('backoffice/accounting/fixed-assets')
    ->name('backoffice.accounting.fixed-assets.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:cooperative_admin,super_admin,super_admin_root', 'can:accounting.fixed_assets.view'])
    ->group(function (): void {
        Route::get('/{cooperativeId}', [FixedAssetWorkspaceController::class, 'index'])
            ->whereUlid('cooperativeId')->name('index');
        Route::get('/{cooperativeId}/reconciliation', [FixedAssetWorkspaceController::class, 'reconciliation'])
            ->whereUlid('cooperativeId')->name('reconciliation');
        Route::get('/{cooperativeId}/acquisitions/create', [FixedAssetWorkspaceController::class, 'createAcquisition'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.fixed_assets.create')->name('acquisitions.create');
        Route::post('/{cooperativeId}/acquisitions', [FixedAssetWorkspaceController::class, 'storeAcquisition'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.fixed_assets.create', 'throttle:10,1'])->name('acquisitions.store');
        Route::post('/{cooperativeId}/acquisitions/{acquisitionId}/approve', [FixedAssetWorkspaceController::class, 'approveAcquisition'])
            ->whereUlid('cooperativeId')->whereUlid('acquisitionId')
            ->middleware(['can:accounting.fixed_assets.approve', 'throttle:10,1'])->name('acquisitions.approve');
        Route::get('/{cooperativeId}/acquisitions/{acquisitionId}/evidence', [FixedAssetWorkspaceController::class, 'acquisitionEvidence'])
            ->whereUlid('cooperativeId')->whereUlid('acquisitionId')->name('acquisitions.evidence');
        Route::get('/{cooperativeId}/depreciations/create', [FixedAssetWorkspaceController::class, 'createDepreciation'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.fixed_assets.depreciation.create')->name('depreciations.create');
        Route::post('/{cooperativeId}/depreciations', [FixedAssetWorkspaceController::class, 'storeDepreciation'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.fixed_assets.depreciation.create', 'throttle:10,1'])->name('depreciations.store');
        Route::post('/{cooperativeId}/depreciations/{depreciationId}/approve', [FixedAssetWorkspaceController::class, 'approveDepreciation'])
            ->whereUlid('cooperativeId')->whereUlid('depreciationId')
            ->middleware(['can:accounting.fixed_assets.depreciation.approve', 'throttle:10,1'])->name('depreciations.approve');
        Route::get('/{cooperativeId}/depreciations/{depreciationId}/evidence', [FixedAssetWorkspaceController::class, 'depreciationEvidence'])
            ->whereUlid('cooperativeId')->whereUlid('depreciationId')->name('depreciations.evidence');
        Route::get('/{cooperativeId}/impairments/create', [FixedAssetWorkspaceController::class, 'createImpairment'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.fixed_assets.impairment.create')->name('impairments.create');
        Route::post('/{cooperativeId}/impairments', [FixedAssetWorkspaceController::class, 'storeImpairment'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.fixed_assets.impairment.create', 'throttle:10,1'])->name('impairments.store');
        Route::post('/{cooperativeId}/impairments/{impairmentId}/approve', [FixedAssetWorkspaceController::class, 'approveImpairment'])
            ->whereUlid('cooperativeId')->whereUlid('impairmentId')
            ->middleware(['can:accounting.fixed_assets.impairment.approve', 'throttle:10,1'])->name('impairments.approve');
        Route::get('/{cooperativeId}/impairments/{impairmentId}/evidence', [FixedAssetWorkspaceController::class, 'impairmentEvidence'])
            ->whereUlid('cooperativeId')->whereUlid('impairmentId')->name('impairments.evidence');
        Route::get('/{cooperativeId}/disposals/create', [FixedAssetWorkspaceController::class, 'createDisposal'])
            ->whereUlid('cooperativeId')->middleware('can:accounting.fixed_assets.disposal.create')->name('disposals.create');
        Route::post('/{cooperativeId}/disposals/account-mappings', [FixedAssetWorkspaceController::class, 'storeDisposalAccountMapping'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.fixed_assets.disposal.create', 'throttle:10,1'])->name('disposals.account-mappings.store');
        Route::post('/{cooperativeId}/disposals/account-mappings/{mappingSetId}/approve', [FixedAssetWorkspaceController::class, 'approveDisposalAccountMapping'])
            ->whereUlid('cooperativeId')->whereUlid('mappingSetId')
            ->middleware(['can:accounting.fixed_assets.disposal.approve', 'throttle:10,1'])->name('disposals.account-mappings.approve');
        Route::post('/{cooperativeId}/disposals', [FixedAssetWorkspaceController::class, 'storeDisposal'])
            ->whereUlid('cooperativeId')->middleware(['can:accounting.fixed_assets.disposal.create', 'throttle:10,1'])->name('disposals.store');
        Route::patch('/{cooperativeId}/disposals/{disposalId}/financial-terms', [FixedAssetWorkspaceController::class, 'updateDisposalFinancialTerms'])
            ->whereUlid('cooperativeId')->whereUlid('disposalId')
            ->middleware(['can:accounting.fixed_assets.disposal.create', 'throttle:10,1'])->name('disposals.financial-terms.update');
        Route::post('/{cooperativeId}/disposals/{disposalId}/approve', [FixedAssetWorkspaceController::class, 'approveDisposal'])
            ->whereUlid('cooperativeId')->whereUlid('disposalId')
            ->middleware(['can:accounting.fixed_assets.disposal.approve', 'throttle:10,1'])->name('disposals.approve');
        Route::get('/{cooperativeId}/disposals/{disposalId}/evidence', [FixedAssetWorkspaceController::class, 'disposalEvidence'])
            ->whereUlid('cooperativeId')->whereUlid('disposalId')->name('disposals.evidence');
    });

Route::prefix('back-office/treasury')
    ->name('backoffice.treasury.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:cooperative_admin'])
    ->group(function (): void {
        Route::get('/', [TreasuryController::class, 'index'])->name('index');
        Route::post('/accounts', [TreasuryController::class, 'storeAccount'])->name('accounts.store');
        Route::post('/categories', [TreasuryController::class, 'storeCategory'])->name('categories.store');
        Route::post('/income', [TreasuryController::class, 'storeIncome'])->name('income.store');
        Route::post('/expenses', [TreasuryController::class, 'storeExpense'])->name('expenses.store');
    });

Route::prefix('root/back-office/orders/cooperative')
    ->name('root.backoffice.orders.cooperative.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root'])
    ->group(function (): void {
        Route::get('/', [CooperativeOrderController::class, 'index'])->name('index');
        Route::get('/{cooperativeOrderId}', [CooperativeOrderController::class, 'show'])->whereUlid('cooperativeOrderId')->name('show');
        Route::post('/{cooperativeOrderId}/administrative-decision', [CooperativeOrderController::class, 'administrativeDecision'])->whereUlid('cooperativeOrderId')->name('administrative-decision');
        Route::post('/{cooperativeOrderId}/extend-deadline', [CooperativeOrderController::class, 'extendDeadline'])->whereUlid('cooperativeOrderId')->name('extend-deadline');
        Route::patch('/{cooperativeOrderId}/order-status', [CooperativeOrderController::class, 'rootUpdateOrderStatus'])->whereUlid('cooperativeOrderId')->name('order-status');
        Route::patch('/{cooperativeOrderId}/suborder-status', [CooperativeOrderController::class, 'rootUpdateSuborderStatus'])->whereUlid('cooperativeOrderId')->name('suborder-status');
    });

Route::prefix('back-office/orders/cooperative')
    ->name('backoffice.orders.cooperative.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin,cooperative_admin,user'])
    ->group(function (): void {
        Route::get('/', [CooperativeOrderController::class, 'index'])->name('index');
        Route::get('/{cooperativeOrderId}', [CooperativeOrderController::class, 'show'])->whereUlid('cooperativeOrderId')->name('show');
        Route::post('/{cooperativeOrderId}/start-preparation', [CooperativeOrderController::class, 'startPreparation'])->whereUlid('cooperativeOrderId')->name('start-preparation');
        Route::post('/{cooperativeOrderId}/ready-for-shipment', [CooperativeOrderController::class, 'markReadyForShipment'])->whereUlid('cooperativeOrderId')->name('ready-for-shipment');
    });

Route::prefix('back-office/orders/cooperative')
    ->name('backoffice.orders.cooperative.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:cooperative_admin'])
    ->group(function (): void {
        Route::post('/{cooperativeOrderId}/confirm', [CooperativeOrderController::class, 'confirm'])->whereUlid('cooperativeOrderId')->name('confirm');
        Route::post('/{cooperativeOrderId}/refuse', [CooperativeOrderController::class, 'refuse'])->whereUlid('cooperativeOrderId')->name('refuse');
    });

Route::prefix('back-office/orders/cooperative')
    ->name('backoffice.orders.cooperative.')
    ->middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin'])
    ->group(function (): void {
        Route::post('/{cooperativeOrderId}/administrative-decision', [CooperativeOrderController::class, 'administrativeDecision'])->whereUlid('cooperativeOrderId')->name('administrative-decision');
        Route::post('/{cooperativeOrderId}/extend-deadline', [CooperativeOrderController::class, 'extendDeadline'])->whereUlid('cooperativeOrderId')->name('extend-deadline');
    });

Route::post('/orders/safety-holds/{holdId}/resolve', [OrderSafetyHoldController::class, 'resolve'])
    ->middleware([
        'auth',
        EnsureActiveAuthenticationSession::class,
        'role:super_admin_root,super_admin,cooperative_admin',
    ])
    ->whereUlid('holdId')
    ->name('orders.safety-holds.resolve');

/*
|--------------------------------------------------------------------------
| Inventory PDF reports
|--------------------------------------------------------------------------
*/

Route::get('/cooperatives/{cooperativeId}/inventory/report.pdf', [InventoryReportController::class, '__invoke'])
    ->middleware([
        'auth',
        EnsureActiveAuthenticationSession::class,
        'role:super_admin_root,super_admin,cooperative_admin,user',
    ])
    ->whereUlid('cooperativeId')
    ->name('inventory.reports.pdf');

Route::get('/inventory/security-reports', [InventorySecurityReportController::class, 'index'])
    ->middleware([
        'auth',
        EnsureActiveAuthenticationSession::class,
        'role:super_admin_root,super_admin,cooperative_admin,user',
    ])
    ->name('inventory.security-reports.index');

Route::prefix('cooperatives/{cooperativeId}/inventory/security-reports')
    ->name('inventory.security-reports.')
    ->middleware([
        'auth',
        EnsureActiveAuthenticationSession::class,
        'role:super_admin_root,super_admin,cooperative_admin,user',
    ])
    ->whereUlid('cooperativeId')
    ->group(function (): void {
        Route::get('/create', [InventorySecurityReportController::class, 'create'])->name('create');
        Route::post('/', [InventorySecurityReportController::class, 'store'])->name('store');
    });

Route::prefix('inventory/security-reports/{reportId}')
    ->name('inventory.security-reports.')
    ->middleware([
        'auth',
        EnsureActiveAuthenticationSession::class,
        'role:super_admin_root,super_admin,cooperative_admin,user',
    ])
    ->whereUlid('reportId')
    ->group(function (): void {
        Route::get('/', [InventorySecurityReportController::class, 'show'])->name('show');
        Route::patch('/close', [InventorySecurityReportController::class, 'close'])->name('close');
        Route::patch('/reopen', [InventorySecurityReportController::class, 'reopen'])->name('reopen');
    });

/*
|--------------------------------------------------------------------------
| Media
|--------------------------------------------------------------------------
*/

// Public product and cooperative images may be streamed without exposing
// their physical storage location. Private media requires an authenticated
// owner/administrator and is authorized by MediaPolicy.
Route::get('/media/{media}', [MediaController::class, 'show'])
    ->middleware(['media.enumeration', 'throttle:media-public'])
    ->whereUlid('media')
    ->name('media.show');

Route::get('/media/{media}/{variant}', [MediaController::class, 'show'])
    ->middleware(['media.enumeration', 'throttle:media-public'])
    ->whereUlid('media')
    ->whereIn('variant', ['original', 'thumbnail', 'small', 'medium', 'large'])
    ->name('media.variant');

Route::middleware(['auth', EnsureActiveAuthenticationSession::class])
    ->prefix('media')
    ->name('media.')
    ->group(function (): void {
        Route::prefix('incidents')
            ->name('incidents.')
            ->middleware(['media.root-audit', 'role:super_admin_root'])
            ->group(function (): void {
                Route::get('/', [MediaIncidentController::class, 'index'])->name('index');
                Route::post('/', [MediaIncidentController::class, 'store'])->name('store');
                Route::get('/export', [MediaIncidentController::class, 'export'])->name('export');
                Route::get('/{incident}', [MediaIncidentController::class, 'show'])
                    ->whereUlid('incident')->name('show');
                Route::patch('/{incident}/status', [MediaIncidentController::class, 'transition'])
                    ->whereUlid('incident')->name('status');
                Route::post('/{incident}/reopen', [MediaIncidentController::class, 'reopen'])
                    ->whereUlid('incident')->name('reopen');
                Route::post('/{incident}/attachments', [MediaIncidentController::class, 'attach'])
                    ->whereUlid('incident')->name('attachments.store');
            });
        Route::get('{media}/private', [MediaController::class, 'showPrivate'])
            ->middleware('throttle:media-public')
            ->whereUlid('media')
            ->name('private');
        Route::post('/', [MediaController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('store');
        Route::put('{media}/primary', [MediaController::class, 'primary'])
            ->whereUlid('media')
            ->name('primary');
        Route::patch('{media}/order', [MediaController::class, 'reorder'])
            ->whereUlid('media')
            ->name('reorder');
        Route::get('owners/{ownerType}/{ownerId}/history', [MediaController::class, 'ownerHistory'])
            ->whereIn('ownerType', ['product', 'cooperative', 'user', 'incident'])
            ->whereUlid('ownerId')
            ->middleware(['media.root-audit', 'role:super_admin_root'])
            ->name('owners.history');
        Route::get('{media}/replacements', [MediaController::class, 'replacementHistory'])
            ->whereUlid('media')
            ->name('replacements');
        Route::post('{media}/restore', [MediaController::class, 'restore'])
            ->whereUlid('media')
            ->name('restore');
        Route::delete('{media}', [MediaController::class, 'destroy'])
            ->whereUlid('media')
            ->name('destroy');
    });

Route::middleware([
    'auth',
    EnsureActiveAuthenticationSession::class,
    'role:super_admin_root,super_admin,cooperative_admin,user',
])->prefix('backoffice/inventory')->name('backoffice.inventory.')->group(function (): void {
    Route::get('/', [InventoryWorkspaceController::class, '__invoke'])->name('index');
    Route::get('/stocks', [InventoryStockController::class, 'index'])
        ->name('stocks.index.all');
    Route::get('/cooperatives/{cooperativeId}/stocks', [InventoryStockController::class, 'index'])
        ->whereUlid('cooperativeId')
        ->name('stocks.index');
    Route::get('/stocks/{stockId}', [InventoryStockController::class, 'show'])
        ->whereUlid('stockId')
        ->name('stocks.show');
    Route::post('/cooperatives/{cooperativeId}/stocks/initialize', [InventoryStockController::class, 'initialize'])
        ->whereUlid('cooperativeId')
        ->name('stocks.initialize');
    Route::post('/cooperatives/{cooperativeId}/stocks/receive', [InventoryStockController::class, 'receive'])
        ->whereUlid('cooperativeId')
        ->name('stocks.receive');
    Route::post('/cooperatives/{cooperativeId}/stocks/adjust', [InventoryStockController::class, 'adjust'])
        ->whereUlid('cooperativeId')
        ->name('stocks.adjust');

    Route::post('/stocks/{stockId}/threshold', [InventoryThresholdController::class, 'update'])
        ->whereUlid('stockId')
        ->name('stocks.threshold.update');

    Route::get('/count-sessions/{sessionId}', [InventoryCountController::class, 'show'])
        ->whereUlid('sessionId')
        ->name('count-sessions.show');
    Route::get('/count-sessions/{sessionId}/workspace', [InventoryCountWorkspaceController::class, '__invoke'])
        ->whereUlid('sessionId')
        ->name('count-sessions.workspace');
    Route::get('/cooperatives/{cooperativeId}/count-sessions', [InventoryCountController::class, 'index'])
        ->whereUlid('cooperativeId')
        ->name('count-sessions.index');
    Route::post('/cooperatives/{cooperativeId}/count-sessions', [InventoryCountController::class, 'create'])
        ->whereUlid('cooperativeId')
        ->name('count-sessions.create');
    Route::post('/count-sessions/{sessionId}/items/{itemId}/count', [InventoryCountController::class, 'record'])
        ->whereUlid('sessionId')
        ->whereUlid('itemId')
        ->name('count-sessions.items.count');
    Route::post('/count-sessions/{sessionId}/validate', [InventoryCountController::class, 'validateSession'])
        ->whereUlid('sessionId')
        ->name('count-sessions.validate');
    Route::post('/count-sessions/{sessionId}/cancel', [InventoryCountController::class, 'cancel'])
        ->whereUlid('sessionId')
        ->name('count-sessions.cancel');

    Route::get('/cooperatives/{cooperativeId}/quarantines', [InventoryQuarantineController::class, 'index'])
        ->whereUlid('cooperativeId')
        ->name('quarantines.index');
    Route::post('/cooperatives/{cooperativeId}/quarantines/receive', [InventoryQuarantineController::class, 'receive'])
        ->whereUlid('cooperativeId')
        ->name('quarantines.receive');
    Route::post('/quarantines/{quarantineId}/inspect', [InventoryQuarantineController::class, 'inspect'])
        ->whereUlid('quarantineId')
        ->name('quarantines.inspect');
    Route::post('/quarantines/{quarantineId}/authorize-sale', [InventoryQuarantineController::class, 'authorizeSale'])
        ->whereUlid('quarantineId')
        ->name('quarantines.authorize-sale');
    Route::post('/quarantine-authorizations/{authorizationId}/revoke', [InventoryQuarantineController::class, 'revokeSale'])
        ->whereUlid('authorizationId')
        ->name('quarantine-authorizations.revoke');
});

/*
|--------------------------------------------------------------------------
| Delivery carrier workspace and root configuration
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:delivery_carrier'])
    ->prefix('delivery')
    ->name('delivery.')
    ->group(function (): void {
        Route::post('/security/sessions/extend', [AuthenticationSessionController::class, 'extend'])
            ->name('security.sessions.extend');
        Route::get('/missions', [DeliveryMissionController::class, 'index'])->name('missions.index');
        Route::get('/cod-remittances', [CarrierCodRemittanceController::class, 'carrierIndex'])->name('cod-remittances.index');
        Route::post('/cod-remittances', [CarrierCodRemittanceController::class, 'store'])->middleware('throttle:10,1')->name('cod-remittances.store');
        Route::get('/missions/{missionId}', [DeliveryMissionController::class, 'show'])->whereUlid('missionId')->name('missions.show');
        Route::get('/missions/{missionId}/delivery-note', [DeliveryMissionController::class, 'pdf'])->whereUlid('missionId')->name('missions.delivery-note');
        Route::post('/missions/{missionId}/picking', [DeliveryMissionController::class, 'picking'])
            ->whereUlid('missionId')->middleware('throttle:20,1')->name('missions.picking');
        Route::post('/missions/{missionId}/delivered', [DeliveryMissionController::class, 'delivered'])
            ->whereUlid('missionId')->middleware('throttle:20,1')->name('missions.delivered');
    });

Route::middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:super_admin_root'])
    ->prefix('root/back-office')
    ->name('root.backoffice.')
    ->group(function (): void {
        Route::get('/delivery-carrier', [DeliveryCarrierManagementController::class, 'create'])
            ->name('delivery-carrier.create');
        Route::post('/delivery-carrier', [DeliveryCarrierManagementController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('delivery-carrier.store');
        Route::get('/finance/carrier-cod-remittances', [CarrierCodRemittanceController::class, 'adminIndex'])
            ->middleware('can:finance.carrier_cod_remittances.confirm')
            ->name('carrier-cod-remittances.index');
        Route::post('/finance/carrier-cod-remittances/{remittanceId}/confirm', [CarrierCodRemittanceController::class, 'confirm'])
            ->whereUlid('remittanceId')->middleware(['can:finance.carrier_cod_remittances.confirm', 'throttle:20,1'])
            ->name('carrier-cod-remittances.confirm');
    });

Route::patch('/preferences/locale', [LocalePreferenceController::class, 'update'])
    ->middleware(['auth', EnsureActiveAuthenticationSession::class])
    ->name('preferences.locale.update');

/*
|--------------------------------------------------------------------------
| Finance documents
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureActiveAuthenticationSession::class, 'role:customer', EnsureCustomerAccount::class])
    ->prefix('customer/finance')
    ->name('customer.finance.')
    ->group(function (): void {
        Route::get('/invoices', [FinanceDocumentController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoiceId}', [FinanceDocumentController::class, 'invoice'])->whereUlid('invoiceId')->name('invoices.show');
        Route::get('/invoices/{invoiceId}/pdf', [FinanceDocumentController::class, 'invoicePdf'])->whereUlid('invoiceId')->name('invoices.pdf');
        Route::get('/receipts', [FinanceDocumentController::class, 'receipts'])->name('receipts.index');
        Route::get('/receipts/{receiptId}', [FinanceDocumentController::class, 'receipt'])->whereUlid('receiptId')->name('receipts.show');
        Route::get('/receipts/{receiptId}/pdf', [FinanceDocumentController::class, 'receiptPdf'])->whereUlid('receiptId')->name('receipts.pdf');
    });

Route::middleware([
    'auth',
    EnsureActiveAuthenticationSession::class,
    'role:super_admin_root,super_admin,cooperative_admin',
    'can:finance.invoices.view',
])->prefix('backoffice/finance')->name('backoffice.finance.')->group(function (): void {
    Route::get('/invoices', [FinanceDocumentController::class, 'invoices'])->name('invoices.index');
    Route::get('/invoices/{invoiceId}', [FinanceDocumentController::class, 'invoice'])->whereUlid('invoiceId')->name('invoices.show');
    Route::get('/invoices/{invoiceId}/pdf', [FinanceDocumentController::class, 'invoicePdf'])->whereUlid('invoiceId')->name('invoices.pdf');
});

Route::middleware([
    'auth',
    EnsureActiveAuthenticationSession::class,
    'role:super_admin_root,super_admin,cooperative_admin',
    'can:finance.receipts.view',
])->prefix('backoffice/finance')->name('backoffice.finance.')->group(function (): void {
    Route::get('/receipts', [FinanceDocumentController::class, 'receipts'])->name('receipts.index');
    Route::get('/receipts/{receiptId}', [FinanceDocumentController::class, 'receipt'])->whereUlid('receiptId')->name('receipts.show');
    Route::get('/receipts/{receiptId}/pdf', [FinanceDocumentController::class, 'receiptPdf'])->whereUlid('receiptId')->name('receipts.pdf');
});
