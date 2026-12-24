<?php

declare(strict_types=1);

namespace Finishing\Projects\Contracts;

use Finishing\Projects\Data\SubmissionData;

/** Records one kind of thing sent from the site. */
interface FieldHandler
{
    /**
     * Validation rules for the submission's data, and for `file` if it takes one.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /** Runs once for each submission, inside a transaction. */
    public function handle(SubmissionData $submission): void;
}
