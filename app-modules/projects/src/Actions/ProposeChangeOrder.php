<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Events\ChangeOrderProposed;
use Finishing\Projects\Models\ChangeOrder;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Offers the customer work that is not in the contract. */
final class ProposeChangeOrder implements Action
{
    /** @param int $amount In piasters, tax included: exactly what is added to the contract. */
    public function handle(Project $project, string $title, string $description, int $amount, int $extraDays, ?int $userId): ChangeOrder
    {
        if ($amount < 1 || $extraDays < 0) {
            throw new InvalidArgumentException('A change order adds money, and never takes days away.');
        }

        return DB::transaction(static function () use ($project, $title, $description, $amount, $extraDays, $userId): ChangeOrder {
            $order = ChangeOrder::query()->create([
                'reference' => Str::random(20),
                'project_id' => $project->id,
                'title' => $title,
                'description' => $description,
                'amount' => $amount,
                'extra_days' => $extraDays,
                'status' => ChangeOrderStatus::Proposed,
                'proposed_by' => $userId,
            ]);
            $order->update(['reference' => sprintf('CO-%s-%05d', now('Africa/Cairo')->format('y'), $order->id)]);

            ProjectLog::record($project, 'change_order.proposed', 'اقتراح أمر تغيير', ['reference' => $order->reference, 'amount' => $amount]);
            Event::dispatch(new ChangeOrderProposed($order->id, $order->reference));

            return $order;
        });
    }
}
