<?php

declare(strict_types=1);

namespace Finishing\Catalog\Observers;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Models\Redirect;
use Illuminate\Database\Eloquent\Model;

/**
 * Redirects for the service x area URLs a renamed slug takes with it.
 *
 * `SlugRedirects` in the seo module covers a record's own page, which it can
 * do knowing only `HasSeo`. A landing page has no slug of its own: its URL is
 * built from two other records, so renaming either one breaks every landing
 * URL containing it — and nothing in `seo` can know those pages exist.
 *
 * This observer is the catalog's half of the rule. It runs on the same event
 * and writes one redirect per published landing page per locale.
 */
final class LandingSlugRedirects
{
    public function updated(Model $record): void
    {
        if (! $record->isDirty('slug')) {
            return;
        }

        $old = $record->getOriginal('slug');
        $new = $record->getAttribute('slug');

        if (! is_string($old) || ! is_string($new) || $old === '' || $old === $new) {
            return;
        }

        $pages = match (true) {
            $record instanceof Service => LandingPage::query()->published()->where('service_id', $record->id)->with(['service', 'area'])->get(),
            $record instanceof Area => LandingPage::query()->published()->where('area_id', $record->id)->with(['service', 'area'])->get(),
            default => collect(),
        };

        foreach ($pages as $page) {
            $service = $page->service;
            $area = $page->area;

            if ($service === null || $area === null) {
                continue;
            }

            $now = ['service' => $service->slug, 'area' => $area->slug];
            $before = $now;

            // Whichever of the two just moved goes back to its old value.
            foreach ($before as $key => $value) {
                if ($value === $new) {
                    $before[$key] = $old;
                }
            }

            foreach (Locales::SUPPORTED as $locale) {
                $to = Redirect::normalise(lroute('landing.show', $now, $locale));
                $from = Redirect::normalise(lroute('landing.show', $before, $locale));

                if ($from === $to || $from === '') {
                    continue;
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
            }
        }
    }
}
