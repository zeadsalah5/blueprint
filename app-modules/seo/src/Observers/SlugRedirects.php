<?php

declare(strict_types=1);

namespace Finishing\Seo\Observers;

use Finishing\Core\Contracts\HasSeo;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Models\Redirect;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes a 301 whenever a record's slug changes.
 *
 * "Changing a slug auto-creates a 301 redirect" is one of the non-negotiable
 * rules in CLAUDE.md, and the reason is that a slug change is invisible to
 * the person making it: the new page works, so nothing looks broken, while
 * every link and every ranking the old URL had quietly dies.
 *
 * One row per locale, because Arabic and English are different paths to the
 * same record. The observer is generic — it only knows `HasSeo` — and each
 * module registers it on its own models, so `seo` never names a catalog
 * class.
 *
 * It is careful in three ways: it does nothing unless the slug really moved,
 * it refuses a redirect that would point at itself, and it reverses any
 * existing redirect *into* the old slug so a record renamed twice does not
 * leave a chain.
 */
final class SlugRedirects
{
    public function updated(Model $record): void
    {
        if (! $record instanceof HasSeo) {
            return;
        }

        if (! $record->isDirty('slug')) {
            return;
        }

        $old = $record->getOriginal('slug');
        $new = $record->getAttribute('slug');

        if (! is_string($old) || ! is_string($new) || $old === '' || $old === $new) {
            return;
        }

        foreach (Locales::SUPPORTED as $locale) {
            $this->write($record, $old, $new, $locale);
        }
    }

    private function write(HasSeo $record, string $oldSlug, string $newSlug, string $locale): void
    {
        $parameters = $record->seoRouteParameters();

        $to = Redirect::normalise($this->url($record, $parameters, $locale));
        $from = Redirect::normalise($this->url($record, self::swapSlug($parameters, $newSlug, $oldSlug), $locale));

        if ($from === $to || $from === '') {
            return;
        }

        Redirect::query()->updateOrCreate(
            ['from_path' => $from],
            [
                'to_path' => $to,
                'status' => 301,
                'source' => Redirect::SOURCE_AUTO,
                'is_active' => true,
            ],
        );

        // A record renamed a second time would otherwise leave
        // first -> second -> third. Repointing the earlier hop keeps every
        // old URL one redirect from the live page, which is what crawlers
        // and browsers both prefer.
        Redirect::query()
            ->where('to_path', $from)
            ->where('from_path', '!=', $to)
            ->update(['to_path' => $to]);
    }

    /**
     * @param  array<string, mixed>|string|int  $parameters
     */
    private function url(HasSeo $record, array|string|int $parameters, string $locale): string
    {
        return lroute($record->seoRouteName(), $parameters, $locale);
    }

    /**
     * The same route parameters with this record's slug put back to what it
     * was.
     *
     * A landing page's parameters name two records, and only one of them
     * moved — so the swap is by value rather than by guessing which key
     * belongs to which.
     *
     * @param  array<string, mixed>|string|int  $parameters
     * @return array<string, mixed>|string
     */
    public static function swapSlug(array|string|int $parameters, string $newSlug, string $oldSlug): array|string
    {
        if (! is_array($parameters)) {
            return $oldSlug;
        }

        $out = [];

        foreach ($parameters as $key => $value) {
            $out[$key] = $value === $newSlug ? $oldSlug : $value;
        }

        return $out;
    }
}
