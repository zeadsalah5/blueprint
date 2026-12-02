<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\ServiceData;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

/**
 * Updates a service in place, leaving its publication state alone.
 *
 * Editing a published service keeps it published: an editor fixing a typo must
 * not take the page off the site. Changing the slug of a published service is
 * what phase 04 hangs its 301 on, so this Action deliberately does not block
 * it; it only records the change.
 */
final class UpdateService implements Action
{
    public function handle(Service $service, ServiceData $data): Service
    {
        return DB::transaction(static function () use ($service, $data): Service {
            $service->fill($data->toAttributes());
            $service->save();

            return $service;
        });
    }
}
