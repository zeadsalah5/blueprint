<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Field;

use Finishing\Aftercare\Data\FieldVisitData;
use Finishing\Aftercare\Enums\Urgency;
use Finishing\Aftercare\Enums\VisitStatus;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Projects\Contracts\ProjectDirectory;

/** The visits a member of staff still has to make, for their phone to keep. */
final class AssignedVisits
{
    public function __construct(private readonly ProjectDirectory $projects) {}

    /**
     * @return list<FieldVisitData>
     */
    public function forUser(int $userId): array
    {
        $visits = MaintenanceVisit::query()->where('supervisor_id', $userId)->where('status', VisitStatus::Scheduled)
            ->with(['request.customer', 'request.photos'])->orderBy('starts_at')->get();

        return array_values($visits->map(fn (MaintenanceVisit $visit): FieldVisitData => new FieldVisitData(
            id: $visit->ulid,
            name: $visit->request->customer->name,
            phone: $visit->request->customer->phone,
            place: $this->projects->find($visit->request->project_id)?->place,
            category: $visit->request->category,
            description: $visit->request->description,
            instructions: $visit->instructions,
            urgent: $visit->request->urgency === Urgency::Urgent,
            startsAt: $visit->starts_at->toIso8601ZuluString(),
            endsAt: $visit->ends_at->toIso8601ZuluString(),
            photos: array_values($visit->request->photos->map(static fn (MaintenancePhoto $photo): string => $photo->url(400))->all()),
        ))->all());
    }
}
