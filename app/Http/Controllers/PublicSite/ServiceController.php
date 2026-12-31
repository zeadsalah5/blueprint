<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetServicePage;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Actions\GetHomeImages;
use Finishing\Portfolio\Actions\GetFeaturedWork;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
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
    public function index(SiteChrome $chrome, BuildSeoData $seo, GetHomeImages $images): View
    {
        $locale = app()->getLocale();
        $homepage = $chrome->homepage();
        $index = $chrome->services();

        return view('pages.services', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('services.hT'),
                description: (string) __('services.hD'),
                alternates: Alternates::forRoute('services.index'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('services.hE'), 'url' => null],
                ],
                graphs: array_filter([
                    PageSchema::itemList(
                        array_map(
                            static fn ($service): array => [
                                'name' => $service->name,
                                'url' => lroute('services.show', $service->slug),
                            ],
                            $index->all(),
                        ),
                        (string) __('services.hE'),
                    ),
                ]),
            )),
            'index' => $index,
            'images' => $images->handle($locale),
            'processSteps' => $homepage->processSteps($locale),
            'faqs' => $homepage->faqs($locale),
        ]);
    }

    public function show(string $slug, GetServicePage $action, SiteChrome $chrome, BuildSeoData $seo, GetFeaturedWork $work, GetHomeImages $images): View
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

        $crumbs = [
            ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
            ['name' => (string) __('services.hE'), 'url' => lroute('services.index')],
            ['name' => $page->service->name, 'url' => null],
        ];

        $areaNames = [];
        foreach ($page->regions as $region) {
            foreach ($region->areas as $area) {
                $areaNames[] = $area->name;
            }
        }

        return view('pages.service', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $service,
                // Where the page opens. BuildSeoData publishes hreflang only
                // for the languages it is really written in.
                alternates: Alternates::forTranslatable(
                    'services.show',
                    $service->slug,
                    $service->getTranslations('name'),
                ),
                crumbs: $crumbs,
                graphs: array_values(array_filter([
                    PageSchema::service(
                        name: $page->service->name,
                        description: $page->service->summary,
                        url: lroute('services.show', $service->slug),
                        providerName: $chrome->companyName(),
                        areaNames: $areaNames,
                        image: $page->service->image->url,
                        startingPrice: $service->starting_price,
                        priceUnit: $service->price_unit?->publicAbbreviation($locale),
                    ),
                    PageSchema::faqPage($page->faqs),
                ])),
            )),
            'crumbs' => [
                ['label' => __('services.hE'), 'url' => lroute('services.index')],
                ['label' => $page->service->name, 'current' => true],
            ],
            'page' => $page,
            'stagesImage' => $page->stagesImage->missing() ? $images->handle($locale)->stages : $page->stagesImage,
            'propertyTypes' => $chrome->homepage()->propertyTypes($locale),
            // Work this service has actually done, wherever it was done.
            // Empty until a case study is published, and the band is simply
            // absent until then.
            'projects' => $work->ofService($service->id, $locale),
        ]);
    }
}
