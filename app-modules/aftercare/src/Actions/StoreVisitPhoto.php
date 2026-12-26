<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Aftercare\Support\MaintenanceFiles;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Keeps one photo of a finished visit, sent from the supervisor's phone after the report. */
final class StoreVisitPhoto implements Action
{
    public function __construct(private readonly MaintenanceFiles $files) {}

    public function handle(MaintenanceVisit $visit, User $by, string $clientId, int $position, string $path): void
    {
        $request = $visit->request;
        $photos = $this->files->store($request->ulid, [$path]);

        try {
            DB::transaction(static function () use ($visit, $request, $by, $clientId, $position, $photos): void {
                foreach ($photos as $photo) {
                    MaintenancePhoto::query()->create([
                        'ulid' => $photo, 'maintenance_request_id' => $request->id, 'maintenance_visit_id' => $visit->id,
                        'client_id' => $clientId, 'position' => $position,
                    ]);
                }

                AftercareLog::record(AftercareNews::PhotoAdded, $request, ['visit' => $visit->ulid], $by);
            });
        } catch (Throwable $failure) {
            $this->files->delete($request->ulid, $photos);

            throw $failure;
        }
    }
}
