<?php

declare(strict_types=1);

namespace App\Support\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

final class SetStorefrontLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless(in_array($locale, ['fr', 'ar', 'en'], true), 404);

        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        if (
            $request->isMethod('GET')
            && (
                in_array($request->query('view'), ['welcome', 'diagnostic'], true)
                || (string) $request->query('status') === '200'
            )
        ) {
            $query = $request->query();
            unset($query['view'], $query['status']);

            $target = $request->url();

            if ($query !== []) {
                $target .= '?'.http_build_query($query);
            }

            return redirect()->to($target, 301);
        }

        return $next($request);
    }
}
