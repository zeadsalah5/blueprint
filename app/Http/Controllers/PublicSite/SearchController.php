<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Core\Contracts\SearchEngine;
use Finishing\Core\Search\SearchResults;
use Finishing\Core\Search\SearchType;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Site search.
 *
 * Always `noindex`: an internal search results page is one of the four cases
 * the SEO rules name, and letting a crawler index `?q=` would put an
 * unbounded number of near-empty pages into the index.
 *
 * Server-rendered, like everything else here. The suggestions dropdown is
 * progressive enhancement over a form that submits and works without it.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, SearchEngine $engine, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();
        $query = trim((string) $request->query('q', ''));
        $tab = SearchType::tryFrom((string) $request->query('type', ''));

        $results = $query === ''
            ? SearchResults::empty()
            : $engine->search($query, $locale, $tab, $tab instanceof SearchType ? 30 : 6);

        return view('pages.search', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('search.hT'),
                alternates: Alternates::forRoute('search'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('search.hT'), 'url' => null],
                ],
                indexable: false,
                canonical: lroute('search'),
            )),
            'query' => $query,
            'tab' => $tab,
            'results' => $results,
        ]);
    }
}
