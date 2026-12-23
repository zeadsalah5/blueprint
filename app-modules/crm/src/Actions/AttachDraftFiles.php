<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Data\LeadFileDraft;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Support\DraftFiles;
use Throwable;

/**
 * Moves a visitor's checked files onto the lead they belong to.
 *
 * Runs after the lead has committed and never throws. A full disk must not
 * cost the company the enquiry: the failure is reported, and written on the
 * lead's timeline so an agent knows to ask for the file again.
 */
final class AttachDraftFiles implements Action
{
    /**
     * @param  array<int, LeadFileDraft>  $drafts
     */
    public function handle(Lead $lead, array $drafts): void
    {
        foreach ($drafts as $draft) {
            try {
                $lead->addMedia(DraftFiles::disk()->path(DraftFiles::path($draft)))
                    ->usingName($draft->name)
                    ->withCustomProperties(['scan' => $draft->scan->value])
                    ->toMediaCollection(Lead::ATTACHMENTS);
            } catch (Throwable $e) {
                report($e);

                activity()
                    ->performedOn($lead)
                    ->withProperties(['name' => $draft->name])
                    ->log('attachment failed');
            }
        }
    }
}
