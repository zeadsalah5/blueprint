<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Finishing\Seo\Models\InternalLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Records the contextual links between a service, the areas it is offered in
 * and the landing pages between them.
 *
 * The links themselves already exist on the pages — phase 03 renders the
 * area pills on a service page and the service rows on an area page. What
 * this writes down is the graph behind them, for two reasons: the SEO tab
 * counts a page's internal links and would otherwise have to render the page
 * to find out, and phase 05 will add projects and posts to the same graph
 * without re-deriving what is already there.
 *
 * Only the generated links are replaced. A link an editor wrote by hand
 * survives a regeneration, which is what `is_generated` is for.
 */
final class GenerateInternalLinks implements Action
{
    public const string SERVICE_TO_AREA = 'service-area';

    public const string AREA_TO_SERVICE = 'area-service';

    public const string SERVICE_TO_LANDING = 'service-landing';

    public const string AREA_TO_LANDING = 'area-landing';

    /**
     * @return int how many links the graph now holds
     */
    public function handle(): int
    {
        return DB::transaction(function (): int {
            InternalLink::query()->where('is_generated', true)->delete();

            $rows = [];
            $now = now();

            // A service links to every area it is switched on in, and back.
            $pairs = DB::table('area_service')
                ->join('services', 'services.id', '=', 'area_service.service_id')
                ->join('areas', 'areas.id', '=', 'area_service.area_id')
                ->where('area_service.is_active', true)
                ->where('services.status', 'published')
                ->where('areas.is_active', true)
                ->whereNull('services.deleted_at')
                ->whereNull('areas.deleted_at')
                ->select('services.id as service_id', 'areas.id as area_id')
                ->get();

            foreach ($pairs as $pair) {
                $rows[] = $this->row(Service::class, (int) $pair->service_id, Area::class, (int) $pair->area_id, self::SERVICE_TO_AREA, $now);
                $rows[] = $this->row(Area::class, (int) $pair->area_id, Service::class, (int) $pair->service_id, self::AREA_TO_SERVICE, $now);
            }

            // A published landing page is linked from both of its parents.
            foreach (LandingPage::query()->published()->get(['id', 'service_id', 'area_id']) as $page) {
                $rows[] = $this->row(Service::class, $page->service_id, LandingPage::class, (int) $page->getKey(), self::SERVICE_TO_LANDING, $now);
                $rows[] = $this->row(Area::class, $page->area_id, LandingPage::class, (int) $page->getKey(), self::AREA_TO_LANDING, $now);
            }

            if ($rows === []) {
                return 0;
            }

            // Chunked: the unique index makes upsert safe, and a catalogue
            // with a few thousand pairs should not be a few thousand
            // statements.
            foreach (array_chunk($rows, 500) as $chunk) {
                InternalLink::query()->upsert(
                    $chunk,
                    ['source_type', 'source_id', 'target_type', 'target_id', 'context'],
                    ['sort', 'updated_at'],
                );
            }

            return count($rows);
        });
    }

    /**
     * @param  class-string<Model>  $sourceType
     * @param  class-string<Model>  $targetType
     * @return array<string, mixed>
     */
    private function row(string $sourceType, int $sourceId, string $targetType, int $targetId, string $context, \DateTimeInterface $now): array
    {
        return [
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            // Null: the anchor is the target's own name, which stays correct
            // when the target is renamed. A copied string would not.
            'anchor' => null,
            'context' => $context,
            'is_generated' => true,
            'sort' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
