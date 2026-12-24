<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Finishing\Sales\Actions\RecordQuotationView;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * A customer's own quotation, behind a signed link.
 *
 * The page carries a name and prices, so it is noindex, in no sitemap, and
 * loads no measurement script: the signed address would otherwise be reported
 * to whoever is behind it.
 */
class QuotationController extends Controller
{
    public function __invoke(Request $request, Quotation $quotation, QuotationVisibility $visibility, RecordQuotationView $record): View
    {
        $version = $quotation->sentVersion();
        abort_if($version === null || ! $visibility->isPublic(), 404);

        // Staff checking their own work are not the customer opening it.
        $view = $request->user('web') === null ? $record->handle($version, $request->userAgent()) : null;

        $contract = $quotation->contract();

        if ($contract !== null) {
            return view('pages.contract', ['contract' => $contract, 'view' => $view]);
        }

        return view('pages.quotation', ['quotation' => $quotation, 'version' => $version, 'view' => $view]);
    }
}
