<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use Finishing\Pricing\Actions\GetPriceIndex;
use Finishing\Pricing\Data\PriceIndexData;
use Finishing\Pricing\Support\PriceIndexVisibility;
use Finishing\Pricing\Support\TrendChart;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/** What a square metre really cost, from offers customers accepted. With no figure there is no page. */
class PriceIndexController extends Controller
{
    public function __construct(
        private readonly PriceIndexVisibility $visibility,
        private readonly GetPriceIndex $index,
    ) {}

    public function show(BuildSeoData $seo): View
    {
        $index = $this->visibility->isVisible() ? $this->index->handle(app()->getLocale()) : null;
        abort_if($index === null, 404);
        $answer = self::answer($index);

        return view('pages.price-index', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('index.hT'),
                description: $answer,
                alternates: Alternates::forRoute('price-index'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('index.hE'), 'url' => null],
                ],
                graphs: [PageSchema::dataset(
                    name: (string) __('index.hT'), url: lroute('price-index'), description: (string) __('index.datasetD'),
                    locale: app()->getLocale(), updatedOn: $index->month->endOfMonth(), measures: self::measures($index),
                )],
                indexable: $this->visibility->isPublic(),
                canonical: lroute('price-index'),
            )),
            'index' => $index,
            'answer' => $answer,
            'chart' => TrendChart::of($index),
            'isPreview' => ! $this->visibility->isPublic(),
        ]);
    }

    /** For other sites. No cookie, no script, and nothing for a search engine. */
    public function embed(): Response
    {
        $index = $this->visibility->isPublic() ? $this->index->handle(app()->getLocale()) : null;
        abort_if($index === null, 404);

        return response()->view('pages.price-index-embed', ['index' => $index])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'public, max-age=3600');
    }

    /** The first figure there is, in a sentence. */
    private static function answer(PriceIndexData $index): string
    {
        foreach ($index->rows as $row) {
            foreach ($row['cells'] as $level => $cell) {
                if ($cell !== null) {
                    return (string) __($row['name'] === null ? 'index.answer' : 'index.answerIn', [
                        'price' => $cell['price']->format(withCurrency: false), 'level' => $index->levels[$level],
                        'area' => (string) $row['name'], 'count' => $cell['offers'], 'month' => $index->month->translatedFormat('F Y'),
                    ]);
                }
            }
        }

        return (string) __('index.datasetD');
    }

    /** @return list<array{name: string, unit: string, min: int|float, max: int|float}> */
    private static function measures(PriceIndexData $index): array
    {
        $out = [];

        foreach ($index->rows as $row) {
            foreach ($row['cells'] as $level => $cell) {
                if ($cell !== null && $cell['from'] === null) {
                    // Pounds, for the JSON-LD only: schema.org wants a number.
                    $price = $cell['price']->piasters / 100;
                    $out[] = ['name' => ($row['name'] ?? __('index.everywhere')).' — '.$index->levels[$level], 'unit' => 'EGP / m²', 'min' => $price, 'max' => $price];
                }
            }
        }

        return $out;
    }
}
