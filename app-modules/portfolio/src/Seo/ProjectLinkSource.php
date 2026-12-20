<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Seo;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Contracts\LinkSource;
use Finishing\Seo\Data\LinkPair;

/**
 * A published case study is linked from the service it demonstrates and the
 * area it was built in, and links back to both.
 *
 * Both directions, because they answer different questions: the service page
 * shows "we have done this", and the project page says "this is the service
 * it was". A one-way graph would leave the project an orphan.
 */
final class ProjectLinkSource implements LinkSource
{
    public const string SERVICE_TO_PROJECT = 'service-project';

    public const string AREA_TO_PROJECT = 'area-project';

    public const string PROJECT_TO_SERVICE = 'project-service';

    public const string PROJECT_TO_AREA = 'project-area';

    public function pairs(): iterable
    {
        $projects = ShowcaseProject::query()
            ->published()
            ->with('services:id')
            ->cursor();

        foreach ($projects as $project) {
            $id = (int) $project->getKey();

            yield new LinkPair(Service::class, $project->service_id, ShowcaseProject::class, $id, self::SERVICE_TO_PROJECT);
            yield new LinkPair(Area::class, $project->area_id, ShowcaseProject::class, $id, self::AREA_TO_PROJECT);
            yield new LinkPair(ShowcaseProject::class, $id, Service::class, $project->service_id, self::PROJECT_TO_SERVICE);
            yield new LinkPair(ShowcaseProject::class, $id, Area::class, $project->area_id, self::PROJECT_TO_AREA);

            // Every other service carried out on the job links to it too — a
            // villa finished end to end is proof for its electrical work.
            foreach ($project->services as $service) {
                if ($service->id === $project->service_id) {
                    continue;
                }

                yield new LinkPair(Service::class, (int) $service->id, ShowcaseProject::class, $id, self::SERVICE_TO_PROJECT);
            }
        }
    }
}
