<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Finishing\Aftercare\Actions\RenderWarrantyPdf;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Support\ProjectAccess;
use Illuminate\Http\Response;

/** The certificate, for the customer whose home it covers. */
class WarrantyController extends Controller
{
    public function __invoke(string $project, string $warranty, RenderWarrantyPdf $render, ProjectDirectory $projects): Response
    {
        $customer = ProjectAccess::customer();
        abort_if($customer === null || ! AftercareAccess::isOpen(), 404);

        $found = Warranty::query()->where('ulid', $warranty)->where('customer_id', $customer->id)->where('status', WarrantyStatus::Issued)->firstOrFail();
        abort_unless($projects->find($found->project_id)?->ulid === $project, 404);

        return response($render->handle($found), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.RenderWarrantyPdf::fileName($found).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
