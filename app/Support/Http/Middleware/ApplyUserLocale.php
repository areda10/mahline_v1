<?php

declare(strict_types=1);

namespace App\Support\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the UI locale without changing route parameters or authorization.
 *
 * Authenticated back-office pages follow the language saved on the account.
 * Guests follow an explicit localized route or query-string preference.
 */
final class ApplyUserLocale
{
    private const SUPPORTED_LOCALES = ['fr', 'ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $userLocale = $request->user()?->locale;

        if (is_string($userLocale) && in_array($userLocale, self::SUPPORTED_LOCALES, true)) {
            app()->setLocale($userLocale);

            return $next($request);
        }

        $routeLocale = $request->route('locale');

        if (is_string($routeLocale) && in_array($routeLocale, self::SUPPORTED_LOCALES, true)) {
            app()->setLocale($routeLocale);

            return $next($request);
        }

        $queryLocale = $request->query('locale');

        if (is_string($queryLocale) && in_array($queryLocale, self::SUPPORTED_LOCALES, true)) {
            app()->setLocale($queryLocale);

            return $next($request);
        }

        app()->setLocale((string) config('app.locale', 'fr'));

        return $next($request);
    }
}
