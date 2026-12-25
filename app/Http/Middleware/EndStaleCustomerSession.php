<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Support\CustomerSession;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Signs out a customer whose address was changed after they signed in, so they are asked again. */
class EndStaleCustomerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = auth('customer');
        $customer = $guard->user();

        if ($guard instanceof SessionGuard && $customer instanceof Customer && ! CustomerSession::isCurrent($customer)) {
            $guard->logoutCurrentDevice();
            CustomerSession::end();
        }

        return $next($request);
    }
}
