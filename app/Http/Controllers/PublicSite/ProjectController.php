<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Portfolio\Actions\GetProjectPage;
use Finishing\Portfolio\Actions\GetProjectsIndex;
use Finishing\Portfolio\Data\ProjectFilters;
use Finishing\Portfolio\Models\ShowcaseProject;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The projects index and one case study.
 *
 * The index's filters live in the query string, which makes a filtered view
 * shareable — and makes it `noindex` with a canonical back to the unfiltered
 * page, because four filters over five types is a combinatorial pile of
 * near-identical pages and Google is right to call that thin.
 */
class ProjectController extends Controller
{
    public function index(
        Request $request,
        GetProjectsIndex $action,
        SiteChrome $chrome,
        BuildSeoData $seo,
    ): View {
        $locale = app()->getLocale();
        $filters = ProjectFilters::fromRequest($request);
        $index = $action->handle($filters, $locale);

        $canonical = lroute('projects.index');

        return view('pages.projects', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('projects.hT'),
                description: (string) __('projects.hD'),
                alternates: Alternates::forRoute('projects.index'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('projects.hE'), 'url' => null],
                ],
                graphs: array_filter([
                    PageSchema::collectionPage(
                        (string) __('projects.hT'),
                        $canonical,
                        (string) __('projects.hD'),
                    ),
                ]),
                // A filtered listing is one of the four `noindex` cases the
                // SEO rules name, and its canonical points at the whole set.
                indexable: ! $filters->isFiltered(),
                canonical: $canonical,
            )),
            'index' => $index,
            'filters' => $filters,
            'scopeItems' => $chrome->homepage()->scopeItems($locale),
        ]);
    }

    public function show(string $slug, GetProjectPage $action, SiteChrome $chrome, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();

        $project = ShowcaseProject::query()
            ->published()
            ->with(['area.parent', 'service', 'finishingLevel', 'services', 'images', 'testimonials'])
            ->where('slug', $slug)
            ->first();

        if ($project === null) {
            throw new NotFoundHttpException;
        }

        $page = $action->handle($project, $locale);
        $url = lroute('projects.show', $project->slug);

        $crumbs = [
            ['label' => __('projects.hE'), 'url' => lroute('projects.index')],
            ['label' => $page->categoryName, 'url' => lroute('services.show', $project->service->slug)],
            ['label' => $page->title, 'current' => true],
        ];

        $schemaCrumbs = [['name' => (string) __('crumbHome'), 'url' => lroute('home')]];
        foreach ($crumbs as $crumb) {
            $schemaCrumbs[] = ['name' => (string) $crumb['label'], 'url' => $crumb['url'] ?? null];
        }

        $gallery = $page->schemaImages();

        return view('pages.project', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $project,
                alternates: Alternates::forTranslatable(
                    'projects.show',
                    $project->slug,
                    $project->getTranslations('title'),
                ),
                crumbs: $schemaCrumbs,
                graphs: array_values(array_filter([
                    PageSchema::creativeWork(
                        name: $page->title,
                        url: $url,
                        description: $page->summary,
                        areaName: $page->areaName,
                        images: $gallery,
                        published: $project->published_at,
                    ),
                    PageSchema::imageGallery($page->title, $url, $gallery),
                    ...array_map(
                        static fn (array $quote): array => PageSchema::review(
                            body: $quote['body'],
                            authorName: $quote['name'],
                            itemName: $page->title,
                            rating: $quote['rating'],
                        ),
                        $page->testimonials,
                    ),
                ])),
            )),
            'crumbs' => $crumbs,
            'page' => $page,
            'processSteps' => $chrome->homepage()->processSteps($locale),
        ]);
    }
}
