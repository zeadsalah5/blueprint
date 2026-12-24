<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Finishing\Projects\Actions\ReportIssue;
use Finishing\Projects\Data\SubmissionData;

final class RecordIssue extends ProjectHandler
{
    public function __construct(private readonly ReportIssue $record) {}

    public function handle(SubmissionData $submission): void
    {
        $user = $this->user($submission);
        $this->record->handle(
            $this->project($submission, $user), $user, $submission->id, (string) $this->text($submission, 'title'),
            $this->text($submission, 'details'), $this->at($submission),
        );
    }

    protected function fields(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'details' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
