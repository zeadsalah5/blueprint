<?php

declare(strict_types=1);

namespace Finishing\Projects\Field\Handlers;

use Carbon\CarbonImmutable;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\FieldHandler;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Exceptions\SubmissionRefused;
use Finishing\Projects\Models\Project;

/** What every submission has: a project that is the sender's own, and a time. */
abstract class ProjectHandler implements FieldHandler
{
    /** A phone may have been without a connection for a while, but not for ever. */
    private const int OLDEST_DAYS = 14;

    public function rules(): array
    {
        return ['project' => ['required', 'string', 'size:26'], 'at' => ['nullable', 'date']] + $this->fields();
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function fields(): array;

    protected function user(SubmissionData $submission): User
    {
        return User::query()->findOrFail($submission->userId);
    }

    protected function project(SubmissionData $submission, User $user): Project
    {
        $query = Project::query()->where('ulid', (string) $submission->data['project']);

        return $query->onSiteFor($user)->first() ?? throw SubmissionRefused::notYourProject();
    }

    /** When it happened by the phone's clock, unless that clock is plainly wrong. */
    protected function at(SubmissionData $submission): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        $at = is_string($submission->data['at'] ?? null) ? CarbonImmutable::parse($submission->data['at'])->utc() : $now;

        return $at->greaterThan($now) || $at->lessThan($now->subDays(self::OLDEST_DAYS)) ? $now : $at;
    }

    protected function text(SubmissionData $submission, string $key): ?string
    {
        $value = $submission->data[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
