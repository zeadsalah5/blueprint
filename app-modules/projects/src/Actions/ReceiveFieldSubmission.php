<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Exceptions\SubmissionRefused;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Models\FieldSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Records what a phone sent, once.
 *
 * On a weak connection the server often hears the phone and the phone never
 * hears the answer, so it sends the same thing again. The receipt is written in
 * the same transaction as the record: either both are there or neither is.
 */
final class ReceiveFieldSubmission implements Action
{
    public function __construct(private readonly FieldHandlers $handlers) {}

    /** False when it had already been recorded. */
    public function handle(SubmissionData $submission): bool
    {
        $handler = $this->handlers->for($submission->kind) ?? throw SubmissionRefused::unsupported();

        return DB::transaction(function () use ($submission, $handler): bool {
            // The unique index decides. A second copy arriving at the same
            // moment waits here for the first one to commit.
            $isNew = FieldSubmission::query()->insertOrIgnore([
                'ulid' => (string) Str::ulid(),
                'client_id' => $submission->id,
                'user_id' => $submission->userId,
                'kind' => $submission->kind->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;

            if (! $isNew) {
                $receipt = FieldSubmission::query()->where('client_id', $submission->id)->lockForUpdate()->first();

                if ($receipt === null || $receipt->user_id !== $submission->userId || $receipt->kind !== $submission->kind) {
                    throw SubmissionRefused::notYours();
                }

                return false;
            }

            Validator::make([...$submission->data, 'file' => $submission->file], $handler->rules())->validate();
            $handler->handle($submission);

            return true;
        });
    }
}
