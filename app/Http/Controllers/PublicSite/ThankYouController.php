<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Crm\Models\Lead;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The page a visitor lands on once their enquiry is saved.
 *
 * Reached only through a signed URL carrying the lead's ULID, which the
 * `signed` middleware verifies — so the reference cannot be found by guessing
 * a URL, and the page cannot be used to walk the pipeline by changing a
 * number. The signature expires, which bounds how long a link that ends up in
 * a shared browser history keeps showing anything.
 *
 * It is `noindex`: a thank-you page is one of the four cases the SEO rules
 * name, and it would rank for nothing while diluting the pages that should.
 *
 * Nothing but the reference is shown. The visitor already knows their own
 * name and number; printing them back would only put personal data on a URL
 * that might be shared.
 */
class ThankYouController extends Controller
{
    public function __invoke(Request $request, BuildSeoData $seo): View
    {
        $ulid = (string) $request->query('lead', '');

        $lead = $ulid === '' ? null : Lead::query()->where('ulid', $ulid)->first();

        // A signature can outlive the row it names: a lead deleted in the
        // panel while the customer still has the tab open.
        if ($lead === null) {
            throw new NotFoundHttpException;
        }

        return view('pages.thank-you', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('thanks.hT'),
                alternates: Alternates::forRoute('thank-you'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('thanks.hT'), 'url' => null],
                ],
                indexable: false,
                canonical: lroute('thank-you'),
            )),
            'reference' => $lead->reference,
        ]);
    }
}
