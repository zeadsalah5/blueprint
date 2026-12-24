<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Core\Data\FaqData;
use Finishing\Pricing\Support\AuditorRateBook;
use Finishing\Pricing\Support\AuditorVisibility;
use Finishing\Pricing\Support\PricingVisibility;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

/** The cost auditor's page. 404 until published, except for staff who manage prices. */
class CostAuditorController extends Controller
{
    /** Questions with wording in lang/, `auditor.faq.1.q` to `auditor.faq.5.a`. */
    public const int FAQS = 5;

    public function __invoke(
        AuditorVisibility $visibility,
        PricingVisibility $pricing,
        AuditorRateBook $rates,
        BuildSeoData $seo,
    ): View {
        abort_unless($visibility->isVisible(), 404);

        $faqs = array_map(
            static fn (int $n): FaqData => new FaqData((string) __("auditor.faq.{$n}.q"), (string) __("auditor.faq.{$n}.a")),
            range(1, self::FAQS),
        );

        return view('pages.cost-auditor', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('auditor.hT'),
                description: (string) __('auditor.hD'),
                alternates: Alternates::forRoute('auditor'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('auditor.hE'), 'url' => null],
                ],
                graphs: [
                    PageSchema::webApplication((string) __('auditor.hT'), lroute('auditor'), (string) __('auditor.hD')),
                    PageSchema::faqPage($faqs),
                ],
                indexable: $visibility->isPublic(),
                canonical: lroute('auditor'),
            )),
            'faqs' => $faqs,
            'updated' => Carbon::parse($rates->current()->lastUpdated)->translatedFormat('j F Y'),
            'isPreview' => ! $visibility->isPublic(),
            'hasCalculator' => $pricing->isPublic(),
        ]);
    }
}
