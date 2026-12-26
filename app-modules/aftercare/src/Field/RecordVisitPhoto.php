<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Field;

use Finishing\Aftercare\Actions\StoreVisitPhoto;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceVisit;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\FieldHandler;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Exceptions\SubmissionRefused;

final class RecordVisitPhoto implements FieldHandler
{
    public function __construct(private readonly StoreVisitPhoto $store) {}

    public function rules(): array
    {
        return [
            // The phone's id for the visit's report.
            'parent' => ['required', 'uuid'],
            'position' => ['nullable', 'integer', 'between:0,100'],
            'file' => ['required', 'file'],
        ];
    }

    public function handle(SubmissionData $submission): void
    {
        $visit = MaintenanceVisit::query()->where('client_id', strtolower((string) $submission->data['parent']))
            ->where('supervisor_id', $submission->userId)->first() ?? throw SubmissionRefused::orphan();
        $file = $submission->file ?? throw SubmissionRefused::unreadable();

        try {
            $this->store->handle($visit, User::query()->findOrFail($submission->userId), $submission->id, (int) ($submission->data['position'] ?? 0), $file->getPathname());
        } catch (AftercareRefused) {
            throw SubmissionRefused::unreadable();
        }
    }
}
