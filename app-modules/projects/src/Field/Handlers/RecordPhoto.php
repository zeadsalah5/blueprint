<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Finishing\Projects\Actions\StoreReportPhoto;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Exceptions\SubmissionRefused;

final class RecordPhoto extends ProjectHandler
{
    public function __construct(private readonly StoreReportPhoto $record) {}

    public function handle(SubmissionData $submission): void
    {
        $user = $this->user($submission);
        $file = $submission->file ?? throw SubmissionRefused::unreadable();

        $this->record->handle(
            $this->project($submission, $user), $user, $submission->id, strtolower((string) $submission->data['parent']),
            (int) ($submission->data['position'] ?? 0), $file->getPathname(),
        );
    }

    protected function fields(): array
    {
        return [
            'parent' => ['required', 'uuid'],
            'position' => ['nullable', 'integer', 'between:0,100'],
            'file' => ['required', 'file'],
        ];
    }
}
