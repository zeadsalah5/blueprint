<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonInterface;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\MaterialStatus;
use Finishing\Projects\Models\MaterialRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Records what the site is waiting for. */
final class RequestMaterial implements Action
{
    public function handle(Project $project, User $user, string $clientId, string $name, string $quantity, ?CarbonInterface $neededBy, CarbonInterface $at): MaterialRequest
    {
        return DB::transaction(static function () use ($project, $user, $clientId, $name, $quantity, $neededBy, $at): MaterialRequest {
            $request = MaterialRequest::query()->create([
                'client_id' => $clientId, 'project_id' => $project->id, 'user_id' => $user->id,
                'name' => $name, 'quantity' => $quantity, 'needed_by' => $neededBy,
                'status' => MaterialStatus::Requested, 'requested_at' => $at,
            ]);

            ProjectLog::record($project, 'material.requested', 'طلب خامة', ['material' => $name], $user, isPublic: false);

            return $request;
        });
    }
}
