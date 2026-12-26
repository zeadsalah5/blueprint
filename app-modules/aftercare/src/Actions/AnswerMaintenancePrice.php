<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\CustomerAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The customer agrees to the price of a repair, or does not. */
final class AnswerMaintenancePrice implements Action
{
    /** @param int $price The one on the customer's screen. If the office has changed it since, it is not agreed to. */
    public function handle(MaintenanceRequest $request, CustomerAnswer $answer, int $price, bool $agrees, ?string $reason = null): void
    {
        DB::transaction(static function () use ($request, $answer, $price, $agrees, $reason): void {
            $locked = MaintenanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->customer_id !== $answer->customer->id) {
                throw new AftercareRefused(AftercareProblem::NotYours);
            }

            $after = $agrees ? MaintenanceStatus::Ready : MaintenanceStatus::Declined;

            // The same answer again, from a second tap.
            if ($locked->status === $after && $locked->answered_at !== null && $locked->price === $price) {
                return;
            }

            if ($locked->status !== MaintenanceStatus::AwaitingCustomer) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            if ($locked->price !== $price) {
                throw new AftercareRefused(AftercareProblem::PriceChanged);
            }

            $locked->update([
                'status' => $after,
                'answered_at' => now(),
                'answer_ip' => $answer->ip,
                'answer_user_agent' => $answer->userAgent === null ? null : Str::limit($answer->userAgent, 490),
                'decline_reason' => $agrees || blank($reason) ? null : Str::limit(trim((string) $reason), 490),
            ]);

            AftercareLog::record($agrees ? AftercareNews::PriceApproved : AftercareNews::PriceDeclined, $locked, ['price' => $price, 'ip' => $answer->ip], $answer->customer);
        });

        $request->refresh();
    }
}
