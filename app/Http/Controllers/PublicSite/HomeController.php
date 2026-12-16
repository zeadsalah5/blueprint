<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetHomeCatalog;
use Finishing\Core\Data\StatData;
use Finishing\Core\Support\Locales;
use Illuminate\Contracts\View\View;

/**
 * The homepage. It calls one Action and hands the result to the view; there is
 * no logic here, which is the rule from CLAUDE.md and also the reason this
 * page is testable without a browser.
 */
class HomeController extends Controller
{
    public function __invoke(GetHomeCatalog $catalog, SiteChrome $chrome): View
    {
        $locale = app()->getLocale();
        $homepage = $chrome->homepage();
        $company = $chrome->company();

        $stats = [];

        foreach ($company->publishedStats() as $key => $value) {
            $stats[] = new StatData($key, $value);
        }

        $name = trim((string) ($company->name[$locale] ?? '')) ?: __('brand');

        return view('pages.home', [
            'title' => $homepage->heroTitle($locale) === null
                ? $name
                : $name.' — '.$homepage->heroTitle($locale),
            'description' => $homepage->heroText($locale),
            'alternates' => $this->alternates(),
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
            'faqs' => $homepage->faqs($locale),
        ]);
    }

    /**
     * The homepage exists in both languages by definition, so it always
     * publishes the pair.
     *
     * @return array<string, string>
     */
    private function alternates(): array
    {
        $out = [];

        foreach (Locales::SUPPORTED as $locale) {
            $out[$locale] = lroute('home', [], $locale);
        }

        return $out;
    }
}
