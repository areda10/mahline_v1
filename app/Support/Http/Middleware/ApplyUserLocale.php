<?php

declare(strict_types=1);

namespace App\Support\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the UI locale without changing route parameters or authorization.
 *
 * Explicit public locale routes take precedence. Private authenticated areas
 * use the locale stored on the account, with the application default as fallback.
 */
final class ApplyUserLocale
{
    private const SUPPORTED_LOCALES = ['fr', 'ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $routeLocale = $request->route('locale');

        if (is_string($routeLocale) && in_array($routeLocale, self::SUPPORTED_LOCALES, true)) {
            app()->setLocale($routeLocale);

            return $next($request);
        }

        $queryLocale = $request->query('locale');

        if (! $request->user() && is_string($queryLocale) && in_array($queryLocale, self::SUPPORTED_LOCALES, true)) {
            app()->setLocale($queryLocale);

            return $next($request);
        }

        $userLocale = $request->user()?->locale;
        $locale = is_string($userLocale) && in_array($userLocale, self::SUPPORTED_LOCALES, true)
            ? $userLocale
            : (string) config('app.locale', 'fr');

        app()->setLocale(in_array($locale, self::SUPPORTED_LOCALES, true) ? $locale : 'fr');

        return $next($request);
    }
}
