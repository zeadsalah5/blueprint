<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Finishing\Sales\Actions\TrackQuotationTime;
use Finishing\Sales\Models\QuotationView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrackQuotationTimeController extends Controller
{
    public function __invoke(Request $request, QuotationView $view, TrackQuotationTime $track): Response
    {
        $track->handle($view, $request->integer('seconds'));

        return response()->noContent();
    }
}
