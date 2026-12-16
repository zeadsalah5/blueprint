<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetAreaPage;
use Finishing\Catalog\Actions\GetAreasIndex;
use Finishing\Catalog\Models\Area;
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
    public function index(GetAreasIndex $action, SiteChrome $chrome): View
    {
        $locale = app()->getLocale();

        return view('pages.areas', [
            'title' => __('areas.hT').' — '.$this->brand($chrome),
            'description' => __('areas.hD'),
            'alternates' => Alternates::forRoute('areas.index'),
            'index' => $action->handle($locale),
            'scopeItems' => $chrome->homepage()->scopeItems($locale),
            'faqs' => $chrome->homepage()->faqs($locale),
        ]);
    }

    public function show(string $slug, GetAreaPage $action, SiteChrome $chrome): View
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

        return view('pages.area', [
            'title' => __('areaDetail.svT', ['area' => $page->area->name]).' — '.$this->brand($chrome),
            'description' => $page->introParagraphs[0] ?? null,
            'alternates' => Alternates::forTranslatable(
                'areas.show',
                $area->slug,
                $area->getTranslations('name'),
            ),
            'crumbs' => $crumbs,
            'page' => $page,
            'propertyTypes' => $homepage->propertyTypes($locale),
            'processSteps' => $homepage->processSteps($locale),
            'faqs' => $page->faqs !== [] ? $page->faqs : $homepage->faqs($locale),
        ]);
    }

    private function brand(SiteChrome $chrome): string
    {
        $name = trim((string) ($chrome->company()->name[app()->getLocale()] ?? ''));

        return $name !== '' ? $name : (string) __('brand');
    }
}
