<?php

declare(strict_types=1);

use Finishing\Core\Support\Locales;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('lroute')) {
    /**
     * A named public route in a given locale, defaulting to the active one.
     *
     * The public routes are registered once per locale with a `ar.` / `en.`
     * name prefix, so every template can ask for a path by name and never
     * assemble one by hand. That is also what makes the hreflang pair cheap:
     * the same name in the other locale is the alternate.
     *
     * @param  array<string, mixed>|Model|string|int  $parameters
     */
    function lroute(string $name, array|Model|string|int $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (! Locales::isSupported($locale)) {
            $locale = Locales::DEFAULT;
        }

        return route("{$locale}.{$name}", $parameters);
    }
}
