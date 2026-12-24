<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Carbon\CarbonImmutable;
use Finishing\Projects\Actions\RequestMaterial;
use Finishing\Projects\Data\SubmissionData;

final class RecordMaterial extends ProjectHandler
{
    public function __construct(private readonly RequestMaterial $record) {}

    public function handle(SubmissionData $submission): void
    {
        $user = $this->user($submission);
        $needed = $this->text($submission, 'needed_by');

        $this->record->handle(
            $this->project($submission, $user), $user, $submission->id, (string) $this->text($submission, 'name'),
            (string) $this->text($submission, 'quantity'), $needed === null ? null : CarbonImmutable::parse($needed), $this->at($submission),
        );
    }

    protected function fields(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'string', 'max:80'],
            'needed_by' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
