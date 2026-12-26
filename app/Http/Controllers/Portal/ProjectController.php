<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Finishing\Projects\Actions\RenderPaymentRequestPdf;
use Finishing\Projects\Actions\RenderReceiptPdf;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Support\ProjectAccess;
use Finishing\Sales\Contracts\SignedContracts;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** What a signed-in customer opens. Everything starts from their own projects, so another's is a 404. */
class ProjectController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $projects = $this->mine()->with(['phases', 'area'])->latest('id')->get();
        $only = $projects->count() === 1 ? $projects->first() : null;

        return $only !== null
            ? redirect()->route('filament.portal.project', $only->ulid)
            : view('portal.projects', ['projects' => $projects]);
    }

    public function show(string $project): View
    {
        return view('portal.project', ['project' => $this->mine()->where('ulid', $project)->firstOrFail()]);
    }

    public function document(string $project, string $kind, SignedContracts $contracts): Response
    {
        $found = $this->mine()->where('ulid', $project)->firstOrFail();
        $pdf = $kind === 'contract' ? $contracts->contractPdf($found->contract_id) : $contracts->quotationPdf($found->contract_id);
        abort_if($pdf === null, 404);

        return self::pdf($pdf, $kind.'-'.strtolower($found->contract_reference).'.pdf');
    }

    /** A payment request that still stands, or a receipt. */
    public function paper(string $project, string $kind, string $paper, RenderPaymentRequestPdf $requests, RenderReceiptPdf $receipts): Response
    {
        abort_unless(CustomerPayments::areOpen(), 404);
        $found = $this->mine()->where('ulid', $project)->firstOrFail();

        if ($kind === 'request') {
            $request = $found->paymentRequests()->standing()->where('ulid', $paper)->firstOrFail();

            return self::pdf($requests->handle($request), RenderPaymentRequestPdf::fileName($request));
        }

        $payment = $found->payments()->where('ulid', $paper)->firstOrFail();

        return self::pdf($receipts->handle($payment), RenderReceiptPdf::fileName($payment));
    }

    private static function pdf(string $bytes, string $name): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return Builder<Project>
     */
    private function mine(): Builder
    {
        return Project::query()->where('customer_id', ProjectAccess::customer()->id ?? abort(404));
    }
}
