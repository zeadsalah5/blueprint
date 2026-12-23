<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Crm\Data\LeadAttribution;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Parks a visitor's first touch on their first page view.
 *
 * Without this, attribution could only ever be read off the request that
 * submitted the form — which is a POST to `/leads`, carrying no campaign and
 * no landing page. A visitor who arrives from an ad, reads three articles
 * over a week and then fills the form would be recorded as having come from
 * nowhere.
 *
 * Only GET page views are considered, and only the first one: once something
 * is parked it is left alone, because the *first* touch is the thing that
 * cannot be recovered later. The last touch is read fresh from each request.
 *
 * Nothing here identifies anybody. It is the campaign and the page, in the
 * visitor's own session, and it is not sent anywhere.
 */
class CaptureAttribution
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            $attribution = LeadAttribution::fromRequest($request);

            // Written once. The first touch is the fact that cannot be
            // recovered later, so nothing is allowed to overwrite it.
            if (! $request->session()->has(LeadAttribution::SESSION_KEY)) {
                $request->session()->put(
                    LeadAttribution::SESSION_KEY,
                    $attribution->forSession(),
                );
            }

            // Overwritten whenever the visitor arrives with a new channel, and
            // left alone when they are just moving around the site — an
            // internal link is not a touch.
            if (LeadAttribution::channelOf($request) !== null) {
                $request->session()->put(
                    LeadAttribution::LAST_TOUCH_KEY,
                    $attribution->forLastTouch(),
                );
            }
        }

        return $next($request);
    }
}
