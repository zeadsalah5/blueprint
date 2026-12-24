<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ProjectMessage;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Adds a message to the project's conversation. */
final class PostMessage implements Action
{
    public function handle(Project $project, Customer|User $author, string $body): ProjectMessage
    {
        $body = trim($body);

        if ($body === '') {
            throw new ProjectRefused(ProjectProblem::Empty);
        }

        if ($author instanceof Customer && $project->customer_id !== $author->id) {
            throw new ProjectRefused(ProjectProblem::NotYours);
        }

        return DB::transaction(static function () use ($project, $author, $body): ProjectMessage {
            $message = $project->messages()->create([
                'customer_id' => $author instanceof Customer ? $author->id : null,
                'user_id' => $author instanceof User ? $author->id : null,
                'body' => $body,
            ]);

            // Not the text: the log is read by more people than the conversation is.
            ProjectLog::record($project, 'message.added', 'رسالة في مشروع', ['message' => $message->ulid], $author);

            return $message;
        });
    }
}
