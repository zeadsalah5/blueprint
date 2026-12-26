<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Field;

use Finishing\Aftercare\Actions\CompleteVisit;
use Finishing\Aftercare\Data\VisitReport;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\FieldHandler;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Exceptions\SubmissionRefused;
use Finishing\Projects\Field\PhoneClock;

final class RecordVisit implements FieldHandler
{
    public function __construct(private readonly CompleteVisit $complete) {}

    public function rules(): array
    {
        return [
            'visit' => ['required', 'string', 'size:26'],
            'at' => ['nullable', 'date'],
            'note' => ['required', 'string', 'max:2000'],
            'solved' => ['required', 'in:yes,no'],
        ];
    }

    public function handle(SubmissionData $submission): void
    {
        $visit = MaintenanceVisit::query()->where('ulid', (string) $submission->data['visit'])->where('supervisor_id', $submission->userId)->first()
            ?? throw new SubmissionRefused((string) __('aftercare.problem.not_your_visit'));

        try {
            $this->complete->handle($visit, User::query()->findOrFail($submission->userId), new VisitReport(
                note: (string) $submission->data['note'],
                isSolved: $submission->data['solved'] === 'yes',
                completedAt: PhoneClock::read($submission->data['at'] ?? null),
                clientId: $submission->id,
            ));
        } catch (AftercareRefused $refused) {
            throw new SubmissionRefused($refused->getMessage());
        }
    }
}
