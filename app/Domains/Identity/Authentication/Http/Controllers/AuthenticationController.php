<?php

declare(strict_types=1);

namespace App\Domains\Identity\Authentication\Http\Controllers;

use App\Domains\Identity\Authentication\DTOs\AuthenticationContext;
use App\Domains\Identity\Authentication\Exceptions\AuthenticationFailedException;
use App\Domains\Identity\Authentication\Exceptions\DeviceTrustException;
use App\Domains\Identity\Authentication\Http\Requests\AuthenticationRequest;
use App\Domains\Identity\Authentication\Services\SessionService;
use App\Domains\Identity\Authentication\Support\DeviceTrustCookie;
use App\Domains\Identity\Authentication\Workflows\AuthenticationWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticationController
{
    public function __construct(
        private readonly AuthenticationWorkflow $authenticationWorkflow,
        private readonly SessionService $sessionService,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user?->hasRole('customer')) {
                return redirect()->route($user->must_change_password
                    ? 'customer.password.force-change.edit'
                    : 'customer.dashboard');
            }

            if ($user?->must_change_password) {
                return redirect()->route('password.force-change.edit');
            }

            if ($user?->hasRole('delivery_carrier')) {
                return redirect()->route('delivery.missions.index');
            }

            if ($user?->hasRole('super_admin_root')) {
                return redirect()->route('root.backoffice.dashboard');
            }

            if ($user?->hasRole('user')) {
                return redirect()->route('user.dashboard');
            }

            if ($user?->hasAnyRole(['super_admin', 'cooperative_admin'])) {
                return redirect()->route('backoffice.dashboard');
            }

            abort(403);
        }

        return view('auth.login');
    }

    public function showCustomerLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            abort_unless(
                $user?->hasRole('customer')
                && ! $user?->hasAnyRole([
                    'super_admin_root',
                    'super_admin',
                    'cooperative_admin',
                    'user',
                ]),
                403,
            );

            URL::defaults(['locale' => null]);

            if ($user?->must_change_password) {
                return redirect()->route('customer.password.force-change.edit');
            }

            return redirect()->route('customer.dashboard');
        }

        return view('customer.auth.login');
    }

    public function login(AuthenticationRequest $request): JsonResponse|RedirectResponse
    {
        return $this->authenticate($request, customerOnly: false);
    }

    public function loginCustomer(AuthenticationRequest $request): JsonResponse|RedirectResponse
    {
        return $this->authenticate($request, customerOnly: true);
    }

    private function authenticate(
        AuthenticationRequest $request,
        bool $customerOnly,
    ): JsonResponse|RedirectResponse {
        $context = new AuthenticationContext(
            email: (string) $request->input('email'),
            password: (string) $request->input('password'),
            sessionId: $request->session()->getId(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            browser: $this->detectBrowser($request),
            device: $this->detectDevice($request),
            deviceTrustToken: $request->cookie(DeviceTrustCookie::NAME),
        );

        try {
            $authenticationSession = $this->authenticationWorkflow->execute(
                context: $context,
                sessionId: $context->sessionId,
                request: $request,
                customerOnly: $customerOnly,
            );
        } catch (AuthenticationFailedException|DeviceTrustException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $customerOnly ? __('customer.auth_failed') : 'Authentication failed.',
                ], 401);
            }

            return back()
                ->withErrors([
                    'email' => $customerOnly ? __('customer.auth_failed') : 'Authentication failed.',
                ])
                ->withInput($request->only('email'));
        }

        $user = Auth::user();

        if ($customerOnly) {
            URL::defaults(['locale' => null]);
        }

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $customerOnly ? __('customer.auth_failed') : 'Authentication failed.',
                ], 401);
            }

            return back()
                ->withErrors([
                    'email' => $customerOnly ? __('customer.auth_failed') : 'Authentication failed.',
                ])
                ->withInput($request->only('email'));
        }

        if ($request->expectsJson()) {
            $response = response()->json([
                'message' => 'Authentication successful.',
                'user' => [
                    'id' => $user->getKey(),
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'display_name' => $user->display_name,
                    'email' => $user->email,
                ],
                'session' => [
                    'id' => $authenticationSession->getKey(),
                    'authenticated_at' => $authenticationSession->authenticated_at,
                    'last_activity_at' => $authenticationSession->last_activity_at,
                ],
            ], 200);

            return $this->attachDeviceTrustCookie($response, $request);
        }

        /*
         * Keep the session lifecycle managed by the existing workflow.
         * Do not regenerate or revoke sessions here without synchronizing
         * the Laravel session ID with the Identity authentication session.
         */
        if ($user->must_change_password) {
            return $this->attachDeviceTrustCookie(
                redirect()->route($customerOnly
                    ? 'customer.security.password.edit'
                    : 'password.force-change.edit'),
                $request,
            );
        }

        if ($user->hasRole('delivery_carrier')) {
            return $this->attachDeviceTrustCookie(redirect()->route('delivery.missions.index'), $request);
        }

        if ($user->hasRole('super_admin_root')) {
            return $this->attachDeviceTrustCookie(redirect()->route('root.backoffice.dashboard'), $request);
        }

        if ($user->hasRole('customer')) {
            return $this->attachDeviceTrustCookie(redirect()->route('customer.dashboard'), $request);
        }

        if ($user->hasRole('user')) {
            return $this->attachDeviceTrustCookie(redirect()->route('user.dashboard'), $request);
        }

        if ($user->hasAnyRole(['super_admin', 'cooperative_admin'])) {
            return $this->attachDeviceTrustCookie(redirect()->route('backoffice.dashboard'), $request);
        }

        abort(403);
    }

    public function logout(
        Request $request,
    ): JsonResponse|RedirectResponse {
        $user = Auth::user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return $request->routeIs('customer.logout')
                ? redirect()->route('customer.login', ['locale' => 'fr'])
                : redirect()->route('authentication.login');
        }

        abort_if(
            $user->hasRole('customer') && ! $request->routeIs('customer.logout'),
            403,
        );

        /*
         * Revoke only the current Identity authentication session when it
         * exists. A missing/stale Identity record must never keep the
         * Laravel web session authenticated.
         */
        $authenticationSessionId = $request->session()->get(
            'authentication_session_id',
        );

        if (is_string($authenticationSessionId) && $authenticationSessionId !== '') {
            $authenticationSession = $this->sessionService->findActiveById(
                user: $user,
                authenticationSessionId: $authenticationSessionId,
            );

            if ($authenticationSession !== null) {
                $this->sessionService->revoke(
                    session: $authenticationSession,
                    reason: 'logout',
                );
            }
        }

        Auth::logout();

        $request->session()->forget('authentication_session_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Logout successful.',
            ], 200);
        }

        return redirect()->route(
            $user->hasRole('customer') ? 'customer.login' : 'authentication.login',
            $user->hasRole('customer') ? ['locale' => (in_array($user->locale, ['fr', 'ar', 'en'], true) ? $user->locale : 'fr')] : [],
        );
    }

    /**
     * Revoke every web session and API token belonging to the authenticated user.
     */
    public function logoutEverywhere(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->route('authentication.login');
        }

        $revoked = $this->sessionService->revokeAllAccessForUser($user);

        Auth::logout();

        $request->session()->forget('authentication_session_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Déconnexion globale effectuée.',
                'revoked' => $revoked,
            ], 200);
        }

        return redirect()
            ->route('authentication.login')
            ->with('success', 'Toutes les sessions et clés API de votre compte ont été révoquées.');
    }

    private function attachDeviceTrustCookie(
        Response $response,
        Request $request,
    ): Response {
        $token = $request->attributes->get(DeviceTrustCookie::REQUEST_ATTRIBUTE);

        if (! DeviceTrustCookie::isValid(is_string($token) ? $token : null)) {
            return $response;
        }

        $secure = config('session.secure');

        $response->headers->setCookie(cookie(
            DeviceTrustCookie::NAME,
            $token,
            60 * 24 * 400,
            '/',
            config('session.domain'),
            $secure === null ? $request->isSecure() : (bool) $secure,
            true,
            false,
            'lax',
        ));

        return $response;
    }

    private function detectBrowser(Request $request): ?string
    {
        $userAgent = strtolower((string) $request->userAgent());

        if ($userAgent === '') {
            return null;
        }

        return match (true) {
            str_contains($userAgent, 'edg') => 'Edge',
            str_contains($userAgent, 'chrome') => 'Chrome',
            str_contains($userAgent, 'firefox') => 'Firefox',
            str_contains($userAgent, 'safari') => 'Safari',
            str_contains($userAgent, 'opera')
                || str_contains($userAgent, 'opr') => 'Opera',
            default => 'Unknown',
        };
    }

    private function detectDevice(Request $request): ?string
    {
        $userAgent = strtolower((string) $request->userAgent());

        if ($userAgent === '') {
            return null;
        }

        return match (true) {
            str_contains($userAgent, 'iphone') => 'iPhone',
            str_contains($userAgent, 'ipad') => 'iPad',
            str_contains($userAgent, 'android')
                && str_contains($userAgent, 'mobile') => 'Android Phone',
            str_contains($userAgent, 'android') => 'Android Tablet',
            str_contains($userAgent, 'windows') => 'Windows',
            str_contains($userAgent, 'macintosh') => 'Mac',
            str_contains($userAgent, 'linux') => 'Linux',
            default => 'Unknown',
        };
    }
}
