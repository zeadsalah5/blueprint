<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\AreaServiceData;
use Finishing\Catalog\Models\AreaService;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates one service x area pairing.
 *
 * Idempotent on purpose: the admin screen and the seeder both call it, and
 * the pivot has a unique index on (area_id, service_id), so an upsert is the
 * only shape that cannot fail on a second click.
 *
 * No ContentPublished here. A pairing becoming active does not by itself
 * publish a page: the service x area landing page is created in phase 04 and
 * only after it passes the uniqueness checks, and that is what fires the
 * event. `landing_page_id` is the hook it writes back through.
 */
final class ToggleAreaService implements Action
{
    public function handle(AreaServiceData $data): AreaService
    {
        return DB::transaction(static function () use ($data): AreaService {
            $pairing = AreaService::query()
                ->where('area_id', $data->areaId)
                ->where('service_id', $data->serviceId)
                ->first();

            if (! $pairing instanceof AreaService) {
                $pairing = new AreaService;
                $pairing->area_id = $data->areaId;
                $pairing->service_id = $data->serviceId;
            }

            $pairing->is_active = $data->isActive;
            $pairing->landing_page_id = $data->landingPageId;
            $pairing->save();

            activity()
                ->performedOn($pairing)
                ->event('catalog.area_service_toggled')
                ->withProperties([
                    'area_id' => $data->areaId,
                    'service_id' => $data->serviceId,
                    'is_active' => $data->isActive,
                ])
                ->log($data->isActive ? 'تشغيل خدمة في منطقة' : 'إيقاف خدمة في منطقة');

            return $pairing;
        });
    }
}
