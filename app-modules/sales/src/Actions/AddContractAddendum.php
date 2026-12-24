<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Data\ExtraWork;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Events\ContractExtended;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\ContractAddendum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Puts approved extra work beside a signed contract, with a payment of its own.
 *
 * The signature covers the text, the items and the payments as they were, so
 * none of them may change. The contract is worth its own total plus these.
 */
final class AddContractAddendum implements Action
{
    public function handle(Contract $contract, ExtraWork $work): ContractAddendum
    {
        return DB::transaction(static function () use ($contract, $work): ContractAddendum {
            $locked = Contract::query()->whereKey($contract->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContractStatus::Signed) {
                throw new ContractRefused(ContractProblem::NotOpen);
            }

            $existing = $locked->addenda()->where('reference', $work->reference)->first();

            if ($existing instanceof ContractAddendum) {
                return $existing;
            }

            $addendum = $locked->addenda()->create([
                'reference' => $work->reference,
                'title' => $work->title,
                'description' => $work->description,
                'amount' => $work->amount,
                'approved_at' => $work->approvedAt,
                'approved_by' => $work->customerId,
                'ip' => $work->ip,
            ]);

            $locked->payments()->create([
                'addendum_id' => $addendum->id,
                'name' => $work->title,
                'percent' => 10_000,
                'amount' => $work->amount,
                'sort' => 1_000 + $addendum->id,
            ]);

            $event = new ContractExtended($locked->id, $locked->reference, $work->reference, $work->amount);
            activity()->performedOn($locked)->event($event->name())->withProperties($event->payload())->log('إضافة ملحق للعقد');
            Event::dispatch($event);

            return $addendum;
        });
    }
}
