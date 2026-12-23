<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Illuminate\Contracts\View\View;

/**
 * The quote wizard's page.
 *
 * Indexable, unlike the thank-you page: "اطلب عرض سعر" is a real search
 * intent and this is the page that answers it. It carries no form data in the
 * URL, so there is nothing to make it a filtered duplicate.
 *
 * The page is a shell; the wizard itself is a Livewire component, which is the
 * one place on the public site that needs JavaScript. The short forms in the
 * CTA band and on the contact page are plain POSTs and are what keeps the
 * company reachable without a script.
 */
class QuoteController extends Controller
{
    public function __invoke(BuildSeoData $seo): View
    {
        return view('pages.quote', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('quote.hT'),
                description: (string) __('quote.hD'),
                alternates: Alternates::forRoute('quote'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('quote.hE'), 'url' => null],
                ],
                canonical: lroute('quote'),
            )),
        ]);
    }
}
