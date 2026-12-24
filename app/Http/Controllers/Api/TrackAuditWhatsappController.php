<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Finishing\Pricing\Actions\TrackAuditWhatsappClick;
use Finishing\Pricing\Models\QuoteAudit;
use Illuminate\Http\Response;

class TrackAuditWhatsappController extends Controller
{
    public function __invoke(QuoteAudit $audit, TrackAuditWhatsappClick $action): Response
    {
        $action->handle($audit);

        return response()->noContent();
    }
}
