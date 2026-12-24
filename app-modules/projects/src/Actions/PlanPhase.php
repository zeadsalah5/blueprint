<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\PhasePlan;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ProjectPhase;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Adds a phase, or changes its name, its planned dates and its tasks. */
final class PlanPhase implements Action
{
    public function handle(Project $project, PhasePlan $plan, ?ProjectPhase $phase = null): ProjectPhase
    {
        return DB::transaction(static function () use ($project, $plan, $phase): ProjectPhase {
            $phase ??= $project->phases()->make(['sort' => (int) $project->phases()->max('sort') + 1]);
            $phase->fill(['name' => $plan->name, 'planned_start' => $plan->start, 'planned_end' => $plan->end])->save();

            $phase->tasks()->delete();

            foreach ($plan->tasks as $sort => $task) {
                $phase->tasks()->create(['title' => $task['title'], 'is_done' => $task['is_done'], 'sort' => $sort]);
            }

            ProjectLog::record($project, 'phase.planned', 'تعديل خطة مرحلة', ['phase' => $plan->name]);

            return $phase;
        });
    }
}
