<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Support\Facades\DB;

/**
 * Turns a draft into the certificate. Pressed twice, it issues once.
 *
 * Every item runs from the day of the handover, whenever the paper itself was
 * issued: a late office must not shorten or stretch what the customer has.
 */
final class IssueWarranty implements Action
{
    public function __construct(
        private readonly ProjectDirectory $projects,
        private readonly CompanySettings $company,
    ) {}

    public function handle(Warranty $warranty, ?int $userId): void
    {
        DB::transaction(function () use ($warranty, $userId): void {
            $locked = Warranty::query()->whereKey($warranty->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === WarrantyStatus::Issued) {
                return;
            }

            if ($locked->status !== WarrantyStatus::Draft) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            if ($locked->items->isEmpty()) {
                throw new AftercareRefused(AftercareProblem::NoItems);
            }

            $project = $this->projects->find($locked->project_id);
            $start = $project?->handedOverOn;

            if ($project === null || $start === null) {
                throw new AftercareRefused(AftercareProblem::NotHandedOver);
            }

            // Before the status: once it is issued, the items are closed.
            foreach ($locked->items as $item) {
                $item->setRelation('warranty', $locked)->update(['ends_on' => $start->addMonthsNoOverflow($item->months)->toDateString()]);
            }

            $locked->update([
                'reference' => sprintf('WR-%s-%05d', now('Africa/Cairo')->format('y'), $locked->id),
                'status' => WarrantyStatus::Issued,
                'starts_on' => $start->toDateString(),
                'company' => array_filter([
                    'name' => trim((string) ($this->company->legal_name['ar'] ?? '')) ?: trim((string) ($this->company->name['ar'] ?? '')),
                    'phone' => (string) $this->company->primaryPhone(),
                ]),
                'holder' => array_filter([
                    'name' => $project->customerName,
                    'place' => (string) $project->place,
                    'contract' => $project->contractReference,
                ]),
                'issued_at' => now(),
                'issued_by' => $userId,
            ]);

            AftercareLog::record(AftercareNews::WarrantyIssued, $locked);
        });

        $warranty->refresh()->unsetRelation('items');
    }
}
