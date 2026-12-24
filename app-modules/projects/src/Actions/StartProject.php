<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\StartProjectData;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PhaseTemplate;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Gives a signed project its team, its dates and its phases. */
final class StartProject implements Action
{
    public function handle(Project $project, StartProjectData $start): Project
    {
        return DB::transaction(static function () use ($project, $start): Project {
            $locked = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProjectStatus::Planned) {
                throw new ProjectRefused(ProjectProblem::AlreadyStarted);
            }

            $template = self::template($start);

            $locked->update([
                'status' => ProjectStatus::Active,
                'manager_id' => $start->managerId,
                'supervisor_id' => $start->supervisorId,
                'property_type' => $start->propertyType,
                'planned_start' => $start->plannedStart,
                'planned_end' => $start->plannedEnd,
                'started_on' => now('Africa/Cairo')->toDateString(),
            ]);

            // Copied, so changing the template later changes no project under way.
            foreach ($template->phases as $sort => $row) {
                $phase = $locked->phases()->create(['name' => $row['name'], 'sort' => $sort]);

                foreach ($row['tasks'] ?? [] as $order => $title) {
                    $phase->tasks()->create(['title' => $title, 'sort' => $order]);
                }
            }

            ProjectLog::record($locked, 'project.started', 'بدء مشروع', ['template' => $template->name]);

            return $locked;
        });
    }

    private static function template(StartProjectData $start): PhaseTemplate
    {
        $template = $start->templateId !== null
            ? PhaseTemplate::query()->find($start->templateId)
            : (PhaseTemplate::query()->where('property_type', $start->propertyType)->whereNotNull('property_type')->oldest('id')->first()
                ?? PhaseTemplate::query()->whereNull('property_type')->oldest('id')->first());

        if ($template === null || $template->phases === []) {
            throw new ProjectRefused(ProjectProblem::NoTemplate);
        }

        return $template;
    }
}
