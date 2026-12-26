<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Core\ValueObjects\Money;
use Finishing\Pricing\Actions\GetPriceIndex;
use Finishing\Pricing\Actions\GetPriceList;
use Finishing\Pricing\Settings\PricingSettings;
use Finishing\Pricing\Support\CalculatorOptions;
use Finishing\Pricing\Support\PriceIndexVisibility;
use Finishing\Pricing\Support\PricingVisibility;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;

/**
 * The price list and the cost calculator.
 *
 * Both 404 until pricing is published. Staff see them early to review them,
 * and those previews say noindex.
 */
class PricingController extends Controller
{
    public function __construct(
        private readonly PricingVisibility $visibility,
        private readonly BuildSeoData $seo,
    ) {}

    public function prices(GetPriceList $action, PricingSettings $settings, CalculatorOptions $calculator, PriceIndexVisibility $indexVisibility, GetPriceIndex $index): View
    {
        abort_unless($this->visibility->isVisible(), 404);

        $locale = app()->getLocale();
        $list = $action->handle($locale);
        $faqs = $settings->faqs($locale);
        $answer = $list->headline === null ? null : (string) __('prices.answer', [
            'service' => $list->headline['service'],
            'min' => $list->headline['min']->format(withCurrency: false),
            'max' => $list->headline['max']->format(withCurrency: false),
        ]);

        return view('pages.prices', [
            'seo' => $this->seo->handle(SeoPageContext::forIndex(
                title: (string) __('prices.hT'),
                description: $answer ?? (string) __('prices.hD'),
                alternates: Alternates::forRoute('prices'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('prices.hE'), 'url' => null],
                ],
                graphs: array_values(array_filter([
                    $list->sections === [] ? [] : PageSchema::dataset(
                        name: (string) __('prices.hT'),
                        url: lroute('prices'),
                        description: (string) __('prices.datasetD'),
                        locale: $locale,
                        updatedOn: $list->updatedOn,
                        measures: $this->measures($list->sections, $list->levels),
                    ),
                    PageSchema::faqPage($faqs),
                ])),
                indexable: $this->visibility->isPublic() && $list->sections !== [],
                canonical: lroute('prices'),
            )),
            'list' => $list,
            'answer' => $answer,
            'faqs' => $faqs,
            'hasIndex' => $indexVisibility->isPublic() && $index->handle($locale) !== null,
            'hasCalculator' => $calculator->propertyTypes() !== [],
            'isPreview' => ! $this->visibility->isPublic(),
        ]);
    }

    public function calculator(CalculatorOptions $options): View
    {
        abort_unless($this->visibility->isVisible(), 404);

        $ready = $options->propertyTypes() !== [];

        return view('pages.calculator', [
            'seo' => $this->seo->handle(SeoPageContext::forIndex(
                title: (string) __('calc.hT'),
                description: (string) __('calc.hD'),
                alternates: Alternates::forRoute('calculator'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('calc.hE'), 'url' => null],
                ],
                graphs: [PageSchema::webApplication((string) __('calc.hT'), lroute('calculator'), (string) __('calc.hD'))],
                indexable: $this->visibility->isPublic() && $ready,
                canonical: lroute('calculator'),
            )),
            'ready' => $ready,
            'isPreview' => ! $this->visibility->isPublic(),
        ]);
    }

    /**
     * @param  list<array{name: string, rows: list<array{name: string, unit: string, cells: list<array{min: Money, max: Money}|null>}>}>  $sections
     * @param  list<string>  $levels
     * @return list<array{name: string, unit: string, min: int|float, max: int|float}>
     */
    private function measures(array $sections, array $levels): array
    {
        $out = [];

        foreach ($sections as $section) {
            foreach ($section['rows'] as $row) {
                foreach ($row['cells'] as $i => $cell) {
                    if ($cell !== null) {
                        $out[] = [
                            'name' => $row['name'].' — '.($levels[$i] ?? ''),
                            'unit' => 'EGP / '.$row['unit'],
                            // Pounds, for the JSON-LD only: schema.org wants a number.
                            'min' => $cell['min']->piasters / 100,
                            'max' => $cell['max']->piasters / 100,
                        ];
                    }
                }
            }
        }

        return $out;
    }
}
