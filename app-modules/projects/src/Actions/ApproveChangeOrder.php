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
use Finishing\Sales\Contracts\SignedContracts;
use Finishing\Sales\Data\ExtraWork;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/** The customer agrees to extra work, and it joins the contract.
 *
 * The approval, the money and the days are one transaction. Agreeing twice is
 * agreeing once.
 */
final class ApproveChangeOrder implements Action
{
    public function __construct(private readonly SignedContracts $contracts) {}

    public function handle(ChangeOrder $order, CustomerAnswer $answer): void
    {
        DB::transaction(function () use ($order, $answer): void {
            $locked = ChangeOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $project = $locked->project;

            if ($project->customer_id !== $answer->customer->id) {
                throw new ProjectRefused(ProjectProblem::NotYours);
            }

            if ($locked->status === ChangeOrderStatus::Approved || $locked->status === ChangeOrderStatus::Executed) {
                return;
            }

            if ($locked->status !== ChangeOrderStatus::Proposed) {
                throw new ProjectRefused(ProjectProblem::AlreadyAnswered);
            }

            $at = now();
            $locked->update([
                'status' => ChangeOrderStatus::Approved,
                'answered_by' => $answer->customer->id,
                'answered_at' => $at,
                'answer_ip' => $answer->ip,
                'answer_user_agent' => $answer->userAgent === null ? null : Str::limit($answer->userAgent, 490),
            ]);

            $this->contracts->add($project->contract_id, new ExtraWork(
                reference: $locked->reference,
                title: $locked->title,
                description: $locked->description,
                amount: $locked->amount,
                customerId: $answer->customer->id,
                approvedAt: $at,
                ip: $answer->ip,
            ));

            if ($locked->extra_days > 0 && $project->planned_end !== null) {
                $project->update(['planned_end' => $project->planned_end->addDays($locked->extra_days)]);
            }

            ProjectLog::record($project, 'change_order.approved', 'موافقة على أمر تغيير', ['reference' => $locked->reference, 'amount' => $locked->amount, 'ip' => $answer->ip], $answer->customer);
            Event::dispatch(new ChangeOrderAnswered($locked->id, $locked->reference));
        });
    }
}
