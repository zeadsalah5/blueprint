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

/** Marks extra work as done. Refused without the customer's approval, whoever asks. */
final class ExecuteChangeOrder implements Action
{
    public function handle(ChangeOrder $order, ?int $userId): void
    {
        DB::transaction(static function () use ($order, $userId): void {
            $locked = ChangeOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ChangeOrderStatus::Approved) {
                throw new ProjectRefused(ProjectProblem::NotApproved);
            }

            $locked->update(['status' => ChangeOrderStatus::Executed, 'executed_at' => now(), 'executed_by' => $userId]);
            ProjectLog::record($locked->project, 'change_order.executed', 'تنفيذ أمر تغيير', ['reference' => $locked->reference]);
        });
    }
}
