<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Finishing\Analytics\Settings\AnalyticsSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The headers that tell a browser what this site never does.
 *
 * `unsafe-eval` is there for Alpine, which evaluates the expressions in the
 * markup. Inline scripts still need this request's nonce, which is what stops
 * an injected one. Styles stay `unsafe-inline`: the templates use the style
 * attribute, and a nonce does not cover attributes.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        // The one page made to be shown inside other sites.
        if (self::isWidget($request)) {
            unset($headers['X-Frame-Options']);
        }

        if (app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        // The dev server is another origin, and Laravel's debug page is all
        // inline scripts. Neither exists in production.
        if (! Vite::isRunningHot() && ! (config('app.debug') && $response->getStatusCode() >= 500)) {
            $headers['Content-Security-Policy'] = $this->policy($nonce, $request);
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        // PHP adds this one itself, outside the response object.
        header_remove('X-Powered-By');

        return $response;
    }

    private function policy(string $nonce, Request $request): string
    {
        $script = ["'self'", "'nonce-{$nonce}'", "'unsafe-eval'"];
        $image = ["'self'", 'data:', 'blob:'];
        $connect = ["'self'"];
        $frame = ["'self'"];

        // Google is trusted only while a container is configured.
        if ($this->measures()) {
            $script[] = 'https://www.googletagmanager.com';
            $frame[] = 'https://www.googletagmanager.com';
            $image = [...$image, 'https://www.googletagmanager.com', 'https://*.google-analytics.com'];
            $connect = [...$connect, 'https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com'];
        }

        // Filament draws staff initials with this service.
        if ($request->is('admin', 'admin/*', 'field', 'field/*', 'portal', 'portal/*')) {
            $image[] = 'https://ui-avatars.com';
        }

        $directives = [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            "style-src 'self' 'unsafe-inline'",
            'img-src '.implode(' ', $image),
            "font-src 'self' data:",
            'connect-src '.implode(' ', $connect),
            'frame-src '.implode(' ', $frame),
            // The panel's image preview runs in a worker built from a blob.
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            self::isWidget($request) ? 'frame-ancestors *' : "frame-ancestors 'self'",
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    private static function isWidget(Request $request): bool
    {
        return $request->routeIs('*.price-index.embed');
    }

    /** An unreachable settings table must not turn an error page into a second error. */
    private function measures(): bool
    {
        try {
            return trim((string) app(AnalyticsSettings::class)->gtm_container_id) !== '';
        } catch (Throwable) {
            return false;
        }
    }
}
