<?php

declare(strict_types=1);

namespace Finishing\Sales\Listeners;

use Finishing\Identity\Models\User;
use Finishing\Notifications\Contracts\StaffAlerts;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Filament\Resources\ContractResource;
use Finishing\Sales\Jobs\ArchiveSignedContract;
use Finishing\Sales\Mail\ContractSignedForAgent;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\QuotationAgent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Everything that follows a signature but must not be able to undo it. */
final class FileSignedContract
{
    public function __construct(
        private readonly QuotationAgent $agents,
        private readonly StaffAlerts $alerts,
    ) {}

    public function handle(ContractSigned $event): void
    {
        DB::afterCommit(function () use ($event): void {
            ArchiveSignedContract::dispatch($event->contractId);

            $contract = Contract::query()->findOrFail($event->contractId);
            $agent = $this->agents->of($contract->quotation);

            if ($agent instanceof User) {
                Mail::to($agent->email)->locale('ar')->queue(new ContractSignedForAgent($contract));
                $this->alerts->tell([$agent], 'العميل وقّع العقد: '.$contract->customer_name, $contract->reference,
                    ContractResource::getUrl('view', ['record' => $contract], panel: 'admin'));
            }
        });
    }
}
