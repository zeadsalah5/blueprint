<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetHomeCatalog;
use Finishing\Core\Data\StatData;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;

/**
 * The homepage. It calls one Action and hands the result to the view; there is
 * no logic here, which is the rule from CLAUDE.md and also the reason this
 * page is testable without a browser.
 */
class HomeController extends Controller
{
    public function __invoke(GetHomeCatalog $catalog, SiteChrome $chrome, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();
        $homepage = $chrome->homepage();
        $company = $chrome->company();

        $stats = [];

        foreach ($company->publishedStats() as $key => $value) {
            $stats[] = new StatData($key, $value);
        }

        $faqs = $homepage->faqs($locale);

        return view('pages.home', [
            // The homepage is the one page that carries the full Organization
            // and WebSite graphs; every other page would only repeat them.
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: $homepage->heroTitle($locale) ?? (string) __('brand'),
                description: $homepage->heroText($locale),
                alternates: Alternates::forRoute('home'),
                graphs: array_filter([PageSchema::faqPage($faqs)]),
                withBusiness: true,
            )),
            'catalog' => $catalog->handle($locale),
            'stats' => $stats,
            'heroEyebrow' => $homepage->heroEyebrow($locale),
            'heroTitle' => $homepage->heroTitle($locale),
            'heroText' => $homepage->heroText($locale),
            'heroCaption' => $homepage->heroCaption($locale),
            'scopeItems' => $homepage->scopeItems($locale),
            'aboutTitle' => $homepage->aboutTitle($locale),
            'aboutText' => $homepage->aboutText($locale),
            'aboutQuote' => $homepage->aboutQuote($locale),
            'aboutSteps' => $homepage->aboutSteps($locale),
            'strengths' => $homepage->strengths($locale),
            'processSteps' => $homepage->processSteps($locale),
            'faqs' => $faqs,
        ]);
    }
}
