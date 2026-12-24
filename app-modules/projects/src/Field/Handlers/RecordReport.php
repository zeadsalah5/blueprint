<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Finishing\Projects\Actions\SubmitDailyReport;
use Finishing\Projects\Data\SubmissionData;

final class RecordReport extends ProjectHandler
{
    public function __construct(private readonly SubmitDailyReport $record) {}

    public function handle(SubmissionData $submission): void
    {
        $user = $this->user($submission);
        /** @var list<array{id: string, progress: int}> $phases */
        $phases = $submission->data['phases'] ?? [];

        $this->record->handle(
            $this->project($submission, $user), $user, $submission->id, $this->text($submission, 'note'),
            array_column($phases, 'progress', 'id'), $this->at($submission),
        );
    }

    protected function fields(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'phases' => ['array', 'max:60'],
            'phases.*.id' => ['required', 'string', 'size:26'],
            'phases.*.progress' => ['required', 'integer', 'between:0,100'],
        ];
    }
}
