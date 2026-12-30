<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Analytics\Actions\RecordVisit;
use Finishing\Analytics\Data\PageView;
use Finishing\Analytics\Support\VisitChannel;
use Finishing\Analytics\Support\VisitLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Hands each public page view to the visit log, after the page has left.
 *
 * A customer's own links (a quotation, a warranty) go without it: their
 * address is the key to the document, and is nobody's to read in a report.
 */
class LogVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $channel = VisitChannel::read($request->headers->get('referer'), $request->query(), $request->getHost());

        // For a call or a WhatsApp press later in the visit.
        if ($request->isMethod('GET') && $channel->source->isChannel()) {
            $request->session()->put(VisitLog::CHANNEL_KEY, $channel->source->value);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // A prefetched page is one nobody has looked at yet.
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200 || str_contains((string) $request->headers->get('Sec-Purpose'), 'prefetch')) {
            return;
        }

        // The page is already on its way. A log that cannot be written must not become an error.
        try {
            // Staff checking their own site are not visitors.
            if (VisitLog::isOn() && ! Auth::guard('web')->check()) {
                app(RecordVisit::class)->handle(self::describe($request, '/'.ltrim(rawurldecode($request->path()), '/')));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    public static function describe(Request $request, string $path): PageView
    {
        return new PageView(
            path: mb_scrub($path),
            host: $request->getHost(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
            referrer: $request->headers->get('referer'),
            query: $request->query(),
        );
    }
}
