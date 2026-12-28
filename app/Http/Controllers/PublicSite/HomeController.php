<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetHomeCatalog;
use Finishing\Core\Actions\GetHomeImages;
use Finishing\Core\Data\StatData;
use Finishing\Portfolio\Actions\GetFeaturedWork;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;

/**
 * The homepage. It calls Actions and hands the results to the view; there is
 * no logic here, which is the rule from CLAUDE.md and also the reason this
 * page is testable without a browser.
 */
class HomeController extends Controller
{
    public function __invoke(GetHomeCatalog $catalog, SiteChrome $chrome, BuildSeoData $seo, GetFeaturedWork $work, GetHomeImages $images): View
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
                title: $homepage->seoTitle($locale) ?? $homepage->heroTitle($locale) ?? (string) __('brand'),
                description: $homepage->seoDescription($locale) ?? $homepage->heroText($locale),
                alternates: Alternates::forRoute('home'),
                graphs: array_filter([PageSchema::faqPage($faqs)]),
                withBusiness: true,
                areasServed: $chrome->areaNames(),
            )),
            'catalog' => $catalog->handle($locale),
            'stats' => $stats,
            'heroEyebrow' => $homepage->heroEyebrow($locale),
            'heroTitle' => $homepage->heroTitle($locale),
            'heroText' => $homepage->heroText($locale),
            'images' => $images->handle($locale),
            'line' => static fn (string $key): ?string => $homepage->sectionText($key, $locale),
            'heroCaption' => $homepage->heroCaption($locale),
            'scopeItems' => $homepage->scopeItems($locale),
            'aboutTitle' => $homepage->aboutTitle($locale),
            'aboutText' => $homepage->aboutText($locale),
            'aboutQuote' => $homepage->aboutQuote($locale),
            'aboutSteps' => $homepage->aboutSteps($locale),
            'strengths' => $homepage->strengths($locale),
            'processSteps' => $homepage->processSteps($locale),
            'faqs' => $faqs,
            'faqText' => $homepage->faqText($locale),
            // The two bands the board has and phase 03 could not draw. Both
            // render nothing while they are empty, which is the rule, not a
            // gap: placeholder cards under "مشاريعنا" would be invented proof.
            'projects' => $work->projects($locale),
            'testimonials' => $work->testimonials($locale),
        ]);
    }
}
