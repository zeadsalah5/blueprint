<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Data\CustomerAnswer;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Events\ChangeOrderAnswered;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\ChangeOrder;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/** The customer refuses extra work. */
final class RejectChangeOrder implements Action
{
    public function handle(ChangeOrder $order, CustomerAnswer $answer, ?string $reason): void
    {
        DB::transaction(static function () use ($order, $answer, $reason): void {
            $locked = ChangeOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->project->customer_id !== $answer->customer->id) {
                throw new ProjectRefused(ProjectProblem::NotYours);
            }

            if ($locked->status !== ChangeOrderStatus::Proposed) {
                throw new ProjectRefused(ProjectProblem::AlreadyAnswered);
            }

            $locked->update([
                'status' => ChangeOrderStatus::Rejected,
                'answered_by' => $answer->customer->id,
                'answered_at' => now(),
                'answer_ip' => $answer->ip,
                'answer_user_agent' => $answer->userAgent === null ? null : Str::limit($answer->userAgent, 490),
                'rejection_reason' => $reason,
            ]);

            ProjectLog::record($locked->project, 'change_order.rejected', 'رفض أمر تغيير', ['reference' => $locked->reference], $answer->customer);
            Event::dispatch(new ChangeOrderAnswered($locked->id, $locked->reference));
        });
    }
}
