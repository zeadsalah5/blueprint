<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Finishing\Projects\Actions\CheckIn;
use Finishing\Projects\Data\SubmissionData;

final class RecordCheckIn extends ProjectHandler
{
    public function __construct(private readonly CheckIn $record) {}

    public function handle(SubmissionData $submission): void
    {
        $user = $this->user($submission);
        $this->record->handle($this->project($submission, $user), $user, $this->at($submission));
    }

    protected function fields(): array
    {
        return [];
    }
}
