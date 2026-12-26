<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Seo\Support\Robots;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Says noindex on everything, files included, until indexing is allowed from the panel. */
class KeepOutOfSearch
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! Robots::allowsIndexing()) {
            $response->headers->set('X-Robots-Tag', Robots::BLOCKED);
        }

        return $response;
    }
}
