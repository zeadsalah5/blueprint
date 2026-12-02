<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Models\Area;
use Finishing\Core\Actions\Action;
use Finishing\Core\Events\ContentPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Switches an area on, which is what "publishing" means for a place.
 *
 * An area has no draft/published/archived triple: it is either coverage the
 * company offers or it is not, so the flag is `is_active` and every seeded
 * node starts false (ADR 29).
 *
 * Activating a district also activates the city and governorate above it. A
 * district whose parents were off would otherwise be reachable with no
 * breadcrumb and no parent landing page, which is exactly the orphan page the
 * SEO rules forbid.
 */
final class PublishArea implements Action
{
    public function handle(Area $area): Area
    {
        $event = DB::transaction(static function () use ($area): ContentPublished {
            foreach ($area->ancestors() as $ancestor) {
                if (! $ancestor->is_active) {
                    $ancestor->is_active = true;
                    $ancestor->save();
                }
            }

            $area->is_active = true;
            $area->save();

            $event = ContentPublished::from($area, 'area');

            activity()
                ->performedOn($area)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('تنشيط منطقة');

            return $event;
        });

        Event::dispatch($event);

        return $area;
    }
}
