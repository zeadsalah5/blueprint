<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Seo\Listeners\ClearSeoCaches;
use Finishing\Seo\Settings\SeoSettings;
use Finishing\Seo\Support\Robots;
use Illuminate\Support\Facades\DB;

/**
 * Lets search engines index this site, or keeps them out.
 *
 * The permission names the domain it was given on, so a copy of the live
 * database restored onto a preview is closed there.
 */
final class AllowIndexing implements Action
{
    public function __construct(
        private readonly SeoSettings $settings,
        private readonly ClearSeoCaches $caches,
    ) {}

    public function handle(bool $allow): void
    {
        if ($allow === Robots::allowsIndexing()) {
            return;
        }

        DB::transaction(function () use ($allow): void {
            $this->settings->indexing_host = $allow ? Robots::host() : null;
            $this->settings->save();

            activity()
                ->event('seo.indexing_changed')
                ->withProperties(['allowed' => $allow, 'host' => Robots::host()])
                ->log($allow ? 'السماح لمحركات البحث بفهرسة الموقع' : 'منع محركات البحث من فهرسة الموقع');
        });

        $this->caches->flush();
    }
}
