<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Support\ThankYouLink;
use Illuminate\Http\RedirectResponse;

/**
 * Receives the short public forms and hands them to the lead pipeline.
 *
 * A plain POST, not Livewire, and deliberately so: the SEO rules require the
 * site's core content to work without JavaScript, and a quote request is the
 * most core thing on it. This form submits, validates and redirects with the
 * script disabled. The seven-step wizard needs client state and so needs the
 * script; these forms are what guarantees a visitor without one can still
 * reach the company.
 *
 * Which form sent the request decides `source` only — never the visitor, who
 * could otherwise relabel their own attribution.
 */
class LeadController extends Controller
{
    public function store(StoreLeadRequest $request, SubmitLead $submit): RedirectResponse
    {
        $source = $request->input('form') === 'contact'
            ? LeadSource::Contact
            : LeadSource::QuickForm;

        $lead = $submit->handle(
            submission: $request->toSubmission($source),
            attribution: LeadAttribution::fromRequest($request),
            consentIp: $request->ip(),
        );

        // The reference exists because the transaction committed, so the
        // redirect can promise it. `generate_lead` is not fired here: it hangs
        // off the LeadReceived event, which is what keeps it honest.
        return redirect()->to(ThankYouLink::for($lead));
    }
}
