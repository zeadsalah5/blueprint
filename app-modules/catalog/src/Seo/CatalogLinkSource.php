<?php

declare(strict_types=1);

namespace Finishing\Catalog\Seo;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Seo\Contracts\LinkSource;
use Finishing\Seo\Data\LinkPair;
use Illuminate\Support\Facades\DB;

/**
 * The catalogue's half of the link graph: a service to every area it is
 * offered in and back, and both parents to a published landing page.
 *
 * Was `GenerateInternalLinks` until phase 05, which needed the graph to span
 * projects and articles too — modules this one may not import. The rules
 * below are unchanged; only the orchestration moved to `seo` (ADR 52).
 */
final class CatalogLinkSource implements LinkSource
{
    public const string SERVICE_TO_AREA = 'service-area';

    public const string AREA_TO_SERVICE = 'area-service';

    public const string SERVICE_TO_LANDING = 'service-landing';

    public const string AREA_TO_LANDING = 'area-landing';

    public function pairs(): iterable
    {
        $pairs = DB::table('area_service')
            ->join('services', 'services.id', '=', 'area_service.service_id')
            ->join('areas', 'areas.id', '=', 'area_service.area_id')
            ->where('area_service.is_active', true)
            ->where('services.status', 'published')
            ->where('areas.is_active', true)
            ->whereNull('services.deleted_at')
            ->whereNull('areas.deleted_at')
            ->select('services.id as service_id', 'areas.id as area_id')
            ->cursor();

        foreach ($pairs as $pair) {
            yield new LinkPair(Service::class, (int) $pair->service_id, Area::class, (int) $pair->area_id, self::SERVICE_TO_AREA);
            yield new LinkPair(Area::class, (int) $pair->area_id, Service::class, (int) $pair->service_id, self::AREA_TO_SERVICE);
        }

        foreach (LandingPage::query()->published()->cursor() as $page) {
            yield new LinkPair(Service::class, $page->service_id, LandingPage::class, (int) $page->getKey(), self::SERVICE_TO_LANDING);
            yield new LinkPair(Area::class, $page->area_id, LandingPage::class, (int) $page->getKey(), self::AREA_TO_LANDING);
        }
    }
}
