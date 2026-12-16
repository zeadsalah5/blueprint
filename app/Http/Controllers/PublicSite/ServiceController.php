<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetServicePage;
use Finishing\Catalog\Models\Service;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The services index and one service page.
 *
 * A draft or archived service is a 404, not a redirect: it has never been
 * public, so there is nothing to redirect to and nothing a crawler should keep
 * in its index.
 */
class ServiceController extends Controller
{
    public function index(SiteChrome $chrome): View
    {
        $locale = app()->getLocale();
        $homepage = $chrome->homepage();

        return view('pages.services', [
            'title' => __('services.hT').' — '.$this->brand($chrome),
            'description' => __('services.hD'),
            'alternates' => Alternates::forRoute('services.index'),
            'index' => $chrome->services(),
            'processSteps' => $homepage->processSteps($locale),
            'faqs' => $homepage->faqs($locale),
        ]);
    }

    public function show(string $slug, GetServicePage $action, SiteChrome $chrome): View
    {
        $locale = app()->getLocale();

        $service = Service::query()
            ->published()
            ->with(['category', 'features'])
            ->where('slug', $slug)
            ->first();

        if ($service === null) {
            throw new NotFoundHttpException;
        }

        $page = $action->handle($service, $locale);

        return view('pages.service', [
            'title' => $page->service->name.' — '.$this->brand($chrome),
            'description' => $page->service->summary,
            // The pair is published only when the record really has both
            // translations: a page that exists in one language must not claim
            // an alternate that would render the Arabic text under an English
            // hreflang.
            'alternates' => Alternates::forTranslatable(
                'services.show',
                $service->slug,
                $service->getTranslations('name'),
            ),
            'crumbs' => [
                ['label' => __('services.hE'), 'url' => lroute('services.index')],
                ['label' => $page->service->name, 'current' => true],
            ],
            'page' => $page,
            'propertyTypes' => $chrome->homepage()->propertyTypes($locale),
        ]);
    }

    private function brand(SiteChrome $chrome): string
    {
        $name = trim((string) ($chrome->company()->name[app()->getLocale()] ?? ''));

        return $name !== '' ? $name : (string) __('brand');
    }
}
