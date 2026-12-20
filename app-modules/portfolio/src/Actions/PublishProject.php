<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Events\ContentPublished;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Makes a case study visible.
 *
 * This is also what can make a service x area landing page publishable: the
 * local-project check counts published projects, so publishing work in an
 * area is what satisfies it. The event refreshes the internal links and the
 * sitemaps, which is where that connection is actually made.
 */
final class PublishProject implements Action
{
    public function handle(ShowcaseProject $project): ShowcaseProject
    {
        $event = DB::transaction(static function () use ($project): ContentPublished {
            $project->status = PublishStatus::Published;
            $project->published_at ??= now();
            $project->save();

            $event = ContentPublished::from($project, 'project');

            activity()
                ->performedOn($project)
                ->event($event->name())
                ->withProperties($event->payload())
                ->log('نشر مشروع');

            return $event;
        });

        Event::dispatch($event);

        return $project;
    }
}
