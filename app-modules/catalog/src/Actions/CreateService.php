<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\ServiceData;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Support\Facades\DB;

/**
 * Creates a service as a draft.
 *
 * Creation never publishes: a new service is invisible until someone runs
 * PublishService on it, which is what keeps a half-written page out of the
 * sitemap. The slug is taken as given — the database has a unique index on it
 * (ADR 26), so a clash surfaces as a constraint violation rather than being
 * silently suffixed behind the editor's back.
 */
final class CreateService implements Action
{
    public function handle(ServiceData $data): Service
    {
        return DB::transaction(static function () use ($data): Service {
            $service = new Service;
            $service->fill($data->toAttributes());
            $service->status = PublishStatus::Draft;
            $service->published_at = null;
            $service->save();

            // LogsActivity on the model records the created event with the
            // attributes listed in getActivitylogOptions(); nothing extra is
            // needed here.

            return $service;
        });
    }
}
