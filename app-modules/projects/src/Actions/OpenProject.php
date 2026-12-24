<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One project per contract, however many times it is asked. */
final class OpenProject implements Action
{
    public function handle(int $contractId, string $contractReference, int $customerId, ?int $areaId, int $value): Project
    {
        return DB::transaction(static function () use ($contractId, $contractReference, $customerId, $areaId, $value): Project {
            $project = Project::query()->withTrashed()->firstOrCreate(['contract_id' => $contractId], [
                'reference' => Str::random(20),
                'contract_reference' => $contractReference,
                'customer_id' => $customerId,
                'area_id' => $areaId,
                'status' => ProjectStatus::Planned,
                'value' => $value,
            ]);

            if ($project->wasRecentlyCreated) {
                $project->update(['reference' => sprintf('P-%s-%05d', now('Africa/Cairo')->format('y'), $project->id)]);

                activity()->performedOn($project)->event('project.opened')
                    ->withProperties(['reference' => $project->reference, 'contract' => $contractReference])
                    ->log('فتح مشروع');
            }

            return $project;
        });
    }
}
