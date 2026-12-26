<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Support;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Events\AftercareChanged;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\Warranty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

/** One line in the activity log and one event for every change, always together. */
final class AftercareLog
{
    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(AftercareNews $news, Warranty|MaintenanceRequest $subject, array $details = [], ?Model $by = null): void
    {
        $details = ['reference' => $subject->reference] + $details;
        $log = activity()->performedOn($subject)->event($news->value)->withProperties($details);

        if ($by !== null) {
            $log->causedBy($by);
        }

        $log->log($news->label());

        Event::dispatch(new AftercareChanged($news, $subject->project_id, $subject->id, $details));
    }
}
