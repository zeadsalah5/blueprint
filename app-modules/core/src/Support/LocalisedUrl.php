<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The same page in the reader's language.
 *
 * An editor pastes one address for both languages, and slugs are shared
 * across them (ADR 26), so the other language is the same route under its
 * own prefix. Anything that is not a public page of this site comes back as
 * it was typed.
 */
final class LocalisedUrl
{
    public static function for(string $url, string $locale): string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['host'] ?? null) !== parse_url(URL::to('/'), PHP_URL_HOST)) {
            return $url;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpExceptionInterface) {
            return $url;
        }

        [$from, $name] = [...explode('.', (string) $route->getName(), 2), ''];

        if ($from === $locale || ! Locales::isSupported($from) || ! Route::has("{$locale}.{$name}")) {
            return $url;
        }

        return route("{$locale}.{$name}", $route->parameters())
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
