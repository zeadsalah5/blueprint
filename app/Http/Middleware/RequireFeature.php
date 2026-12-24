<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Core\Enums\PanelFeature;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A panel nobody has opened yet answers as if it did not exist. */
class RequireFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(PanelFeature::from($feature)->isOpen(), 404);

        return $next($request);
    }
}
