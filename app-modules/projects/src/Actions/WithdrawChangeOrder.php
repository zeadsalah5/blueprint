<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\ChangeOrder;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;

/** Takes back an offer the customer has not answered. */
final class WithdrawChangeOrder implements Action
{
    public function handle(ChangeOrder $order): void
    {
        DB::transaction(static function () use ($order): void {
            $locked = ChangeOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ChangeOrderStatus::Proposed) {
                throw new ProjectRefused(ProjectProblem::AlreadyAnswered);
            }

            $locked->update(['status' => ChangeOrderStatus::Withdrawn]);
            ProjectLog::record($locked->project, 'change_order.withdrawn', 'سحب أمر تغيير', ['reference' => $locked->reference]);
        });
    }
}
