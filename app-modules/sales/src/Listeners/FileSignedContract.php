<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Identity\Models\User;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Jobs\ArchiveSignedContract;
use Finishing\Sales\Mail\ContractSignedForAgent;
use Finishing\Sales\Models\Contract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Everything that follows a signature but must not be able to undo it. */
final class FileSignedContract
{
    public function __construct(private readonly LeadDeals $leads) {}

    public function handle(ContractSigned $event): void
    {
        DB::afterCommit(function () use ($event): void {
            ArchiveSignedContract::dispatch($event->contractId);

            $contract = Contract::query()->findOrFail($event->contractId);
            $agent = User::query()->find($this->leads->find($contract->quotation->lead_id)->assignedTo ?? $contract->quotation->created_by);

            if ($agent instanceof User) {
                Mail::to($agent->email)->locale('ar')->queue(new ContractSignedForAgent($contract));
            }
        });
    }
}
