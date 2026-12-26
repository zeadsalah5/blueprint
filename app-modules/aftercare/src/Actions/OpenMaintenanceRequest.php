<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Data\MaintenanceInput;
use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Aftercare\Support\CoverageDecision;
use Finishing\Aftercare\Support\MaintenanceFiles;
use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** A customer reports a problem. The certificate decides on the spot whether it is covered. */
final class OpenMaintenanceRequest implements Action
{
    public function __construct(
        private readonly ProjectDirectory $projects,
        private readonly MaintenanceFiles $files,
    ) {}

    public function handle(MaintenanceInput $input, Customer $customer): MaintenanceRequest
    {
        $project = $this->projects->find($input->projectId);

        if ($project === null || $project->customerId !== $customer->id) {
            throw new AftercareRefused(AftercareProblem::NotYours);
        }

        $sent = MaintenanceRequest::query()->where('customer_id', $customer->id)->where('entry_key', $input->entryKey)->first();

        if ($sent !== null) {
            return $sent;
        }

        if ($project->handedOverOn === null) {
            throw new AftercareRefused(AftercareProblem::NotHandedOver);
        }

        $warranty = Warranty::query()->where('standing_for', $project->id)->where('status', WarrantyStatus::Issued)->with('items')->first();
        $item = $input->item === null ? null : $warranty?->items->firstWhere('ulid', $input->item);

        // The certificate was replaced while the form was open.
        if ($input->item !== null && $item === null) {
            throw new AftercareRefused(AftercareProblem::ItemGone);
        }

        $decision = CoverageDecision::make($warranty, $item, now('Africa/Cairo'));
        $ulid = (string) Str::ulid();
        $photos = $this->files->store($ulid, $input->pictures);

        try {
            return DB::transaction(static function () use ($input, $customer, $project, $item, $decision, $ulid, $photos): MaintenanceRequest {
                $request = MaintenanceRequest::query()->create([
                    'ulid' => $ulid,
                    'reference' => Str::random(20),
                    'entry_key' => $input->entryKey,
                    'project_id' => $project->id,
                    'customer_id' => $customer->id,
                    'warranty_item_id' => $item?->id,
                    'project_reference' => $project->reference,
                    'category' => $item->name ?? (string) __('aftercare.other', locale: 'ar'),
                    'description' => trim($input->description),
                    'urgency' => $input->urgency,
                    'status' => $decision->coverage === Coverage::Covered ? MaintenanceStatus::Ready : MaintenanceStatus::NeedsPrice,
                    'coverage' => $decision->coverage,
                    'coverage_basis' => $decision->basis,
                ]);
                $request->update(['reference' => sprintf('MR-%s-%05d', now('Africa/Cairo')->format('y'), $request->id)]);

                foreach ($photos as $position => $photo) {
                    MaintenancePhoto::query()->create(['ulid' => $photo, 'maintenance_request_id' => $request->id, 'position' => $position]);
                }

                AftercareLog::record(AftercareNews::RequestOpened, $request, ['coverage' => $decision->coverage->value, 'basis' => $decision->basis->value], $customer);

                return $request;
            });
        } catch (Throwable $failure) {
            $this->files->delete($ulid, $photos);

            throw $failure;
        }
    }
}
