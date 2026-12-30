<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetAreaPage;
use Finishing\Catalog\Actions\GetAreasIndex;
use Finishing\Catalog\Models\Area;
use Finishing\Portfolio\Actions\GetFeaturedWork;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The areas index and one area page.
 *
 * `is_active` is the gate on both (ADR 29). An inactive area 404s: the company
 * has not committed to working there, and a page that existed anyway would be
 * a promise it has not made.
 */
class AreaController extends Controller
{
    public function index(GetAreasIndex $action, SiteChrome $chrome, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();
        $index = $action->handle($locale);

        $items = [];
        foreach ($index->regions as $region) {
            foreach ($region->areas as $area) {
                $items[] = ['name' => $area->name, 'url' => lroute('areas.show', $area->slug)];
            }
        }

        return view('pages.areas', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('areas.hT'),
                description: (string) __('areas.hD'),
                alternates: Alternates::forRoute('areas.index'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('areas.hE'), 'url' => null],
                ],
                graphs: array_filter([
                    PageSchema::itemList($items, (string) __('areas.hE')),
                ]),
            )),
            'index' => $index,
            'scopeItems' => $chrome->homepage()->scopeItems($locale),
            'faqs' => $chrome->homepage()->faqs($locale),
        ]);
    }

    public function show(string $slug, GetAreaPage $action, SiteChrome $chrome, BuildSeoData $seo, GetFeaturedWork $work): View
    {
        $locale = app()->getLocale();

        $area = Area::query()
            ->active()
            ->with('parent')
            ->where('slug', $slug)
            ->first();

        if ($area === null) {
            throw new NotFoundHttpException;
        }

        $page = $action->handle($area, $locale);
        $homepage = $chrome->homepage();

        $crumbs = [['label' => __('areas.hE'), 'url' => lroute('areas.index')]];

        foreach ($page->ancestors as $ancestor) {
            $crumbs[] = ['label' => $ancestor['name'], 'url' => lroute('areas.show', $ancestor['slug'])];
        }

        $crumbs[] = ['label' => $page->area->name, 'current' => true];

        $schemaCrumbs = [['name' => (string) __('crumbHome'), 'url' => lroute('home')]];
        foreach ($crumbs as $crumb) {
            $schemaCrumbs[] = [
                'name' => (string) $crumb['label'],
                'url' => $crumb['url'] ?? null,
            ];
        }

        return view('pages.area', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $area,
                title: (string) __('areaDetail.title', ['area' => $page->area->name]),
                alternates: Alternates::forTranslatable(
                    'areas.show',
                    $area->slug,
                    $area->getTranslations('name'),
                ),
                crumbs: $schemaCrumbs,
                graphs: array_values(array_filter([
                    PageSchema::areaPage(
                        name: $page->area->name,
                        url: lroute('areas.show', $area->slug),
                        companyName: $chrome->companyName(),
                        locale: $locale,
                        description: $page->lead === null ? null : implode(' ', [$page->lead, ...$page->introParagraphs]),
                        latitude: $area->latitude,
                        longitude: $area->longitude,
                    ),
                    PageSchema::faqPage($page->faqs),
                ])),
            )),
            'crumbs' => $crumbs,
            'page' => $page,
            'propertyTypes' => $homepage->propertyTypes($locale),
            'processSteps' => $homepage->processSteps($locale),
            // Work documented in this area, including its districts: a
            // city page is not empty because the job was filed one level down.
            'projects' => $work->inArea($area->id, $locale),
        ]);
    }
}
