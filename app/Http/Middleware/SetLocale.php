<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Core\Support\Locales;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the application locale from the route group the request landed in.
 *
 * Routes are registered twice — once at the root for Arabic, once behind /en
 * for English — and each group passes its own locale as a middleware
 * parameter. The URL is therefore the only source of locale: no Accept-Language
 * sniffing, no session, nothing that would make one URL serve two languages and
 * hand Google a duplicate.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = Locales::DEFAULT): Response
    {
        if (! Locales::isSupported($locale)) {
            $locale = Locales::DEFAULT;
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
