<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Catalog\Actions\GetServicePage;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Models\Service;
use Finishing\Portfolio\Actions\GetFeaturedWork;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One service x area page.
 *
 * Unpublished combos 404 rather than rendering thin — the whole point of the
 * publish gate would be lost if the page were reachable anyway, and a
 * crawler that finds it once will keep coming back.
 *
 * The page borrows the service's own scope, stages and levels, and adds only
 * what is local: the intro, the fact box, the local step and the local FAQs.
 * That split is what keeps it from being either a duplicate of the service
 * page or a page with nothing on it.
 */
class LandingPageController extends Controller
{
    public function __invoke(
        string $service,
        string $area,
        GetServicePage $servicePage,
        SiteChrome $chrome,
        BuildSeoData $seo,
        GetFeaturedWork $work,
    ): View {
        $locale = app()->getLocale();

        $serviceModel = Service::query()->published()->where('slug', $service)->first();
        $areaModel = Area::query()->active()->where('slug', $area)->first();

        if ($serviceModel === null || $areaModel === null) {
            throw new NotFoundHttpException;
        }

        $landing = LandingPage::query()
            ->published()
            ->where('service_id', $serviceModel->id)
            ->where('area_id', $areaModel->id)
            ->first();

        if ($landing === null) {
            throw new NotFoundHttpException;
        }

        $landing->setRelation('service', $serviceModel);
        $landing->setRelation('area', $areaModel);

        $page = $servicePage->handle($serviceModel, $locale);
        $localFaqs = $landing->faqList($locale);
        $faqs = $localFaqs !== [] ? $localFaqs : $page->faqs;

        $crumbs = [
            ['label' => __('services.hE'), 'url' => lroute('services.index')],
            ['label' => $page->service->name, 'url' => lroute('services.show', $serviceModel->slug)],
            ['label' => $areaModel->getTranslation('name', $locale), 'current' => true],
        ];

        return view('pages.landing', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $landing,
                alternates: Alternates::forTranslatable(
                    'landing.show',
                    ['service' => $serviceModel->slug, 'area' => $areaModel->slug],
                    $landing->getTranslations('intro'),
                ),
                // Published on the Arabic intro, but this locale may have no
                // prose of its own — and a landing page with no local content
                // is exactly the doorway page the rules forbid indexing.
                indexable: $landing->isSeoIndexable() && $landing->introText($locale) !== '',
                crumbs: array_merge(
                    [['name' => (string) __('crumbHome'), 'url' => lroute('home')]],
                    array_map(
                        static fn (array $crumb): array => [
                            'name' => (string) $crumb['label'],
                            'url' => $crumb['url'] ?? null,
                        ],
                        $crumbs,
                    ),
                ),
                graphs: array_values(array_filter([
                    PageSchema::service(
                        name: $landing->seoFallbackTitle($locale),
                        description: $landing->seoFallbackDescription($locale),
                        url: lroute('landing.show', ['service' => $serviceModel->slug, 'area' => $areaModel->slug]),
                        providerName: $this->brand($chrome),
                        areaNames: [$areaModel->getTranslation('name', $locale)],
                    ),
                    PageSchema::faqPage($faqs),
                ])),
            )),
            'crumbs' => $crumbs,
            'landing' => $landing,
            'service' => $page->service,
            'areaName' => $areaModel->getTranslation('name', $locale),
            'page' => $page,
            'intro' => $landing->introParagraphs($locale),
            'facts' => $landing->localFacts($locale),
            'steps' => $landing->localSteps($locale),
            // The local proof this page may not publish without. The
            // publish gate counts the same projects, so a published landing
            // page always has at least one to show here.
            'projects' => $work->inArea($landing->area_id, $locale, $landing->service_id),
            'faqs' => $faqs,
            'nearby' => $this->nearby($areaModel, $serviceModel, $locale),
            'propertyTypes' => $chrome->homepage()->propertyTypes($locale),
        ]);
    }

    /**
     * The same service in neighbouring areas, flagged by whether it has a
     * page of its own there yet — the board's «صفحة متاحة» marker.
     *
     * @return list<array{name: string, slug: string, url: string, published: bool}>
     */
    private function nearby(Area $area, Service $service, string $locale): array
    {
        $parent = $area->parent;

        if ($parent === null) {
            return [];
        }

        $publishedSlugs = LandingPage::query()
            ->published()
            ->where('service_id', $service->id)
            ->with('area')
            ->get()
            ->mapWithKeys(static fn (LandingPage $page): array => [$page->area?->slug => true])
            ->all();

        $out = [];

        foreach ($parent->descendants() as $sibling) {
            if (! $sibling->is_active || $sibling->is($area)) {
                continue;
            }

            $published = isset($publishedSlugs[$sibling->slug]);

            $out[] = [
                'name' => (string) $sibling->getTranslation('name', $locale),
                'slug' => $sibling->slug,
                'url' => $published
                    ? lroute('landing.show', ['service' => $service->slug, 'area' => $sibling->slug])
                    : lroute('areas.show', $sibling->slug),
                'published' => $published,
            ];

            if (count($out) === 6) {
                break;
            }
        }

        return $out;
    }

    private function brand(SiteChrome $chrome): string
    {
        $name = trim((string) ($chrome->company()->name[app()->getLocale()] ?? ''));

        return $name !== '' ? $name : (string) __('brand');
    }
}
