<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonInterface;
use Finishing\Core\Actions\Action;
use Finishing\Projects\Models\ProjectPhase;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Moves a phase on, and dates its start and its end. */
final class UpdatePhase implements Action
{
    /** @param CarbonInterface|null $at When it was seen on site. */
    public function handle(ProjectPhase $phase, int $progress, ?CarbonInterface $at = null): void
    {
        if ($progress < 0 || $progress > 100) {
            throw new InvalidArgumentException('Progress is a percentage.');
        }

        DB::transaction(static function () use ($phase, $progress, $at): void {
            $locked = ProjectPhase::query()->whereKey($phase->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->progress === $progress) {
                return;
            }

            $from = $locked->progress;
            $day = ($at ?? now())->timezone('Africa/Cairo')->toDateString();
            $locked->update([
                'progress' => $progress,
                'started_on' => $progress === 0 ? null : ($locked->started_on ?? $day),
                'finished_on' => $progress === 100 ? $day : null,
            ]);

            ProjectLog::record($locked->project, 'phase.updated', 'تحديث نسبة مرحلة', ['phase' => $locked->name, 'from' => $from, 'to' => $progress]);
        });

        $phase->refresh();
    }
}
