<?php

declare(strict_types=1);

namespace Finishing\Seo\Schema;

use Finishing\Core\Data\FaqData;
use Spatie\SchemaOrg\Schema;

/**
 * The per-page-type JSON-LD from docs/blueprint.md section 5.
 *
 * Each builder returns an array or nothing at all: a FAQ block with no
 * questions emits no FAQPage, a breadcrumb with one crumb emits no
 * BreadcrumbList. Emitting an empty container is a structured-data error
 * rather than a neutral act, and Google reports it as one.
 */
final class PageSchema
{
    /**
     * @param  list<array{name: string, url: string|null}>  $crumbs  in order, the current page last
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs): array
    {
        if (count($crumbs) < 2) {
            return [];
        }

        $items = [];
        $position = 0;

        foreach ($crumbs as $crumb) {
            $position++;

            $item = Schema::listItem()
                ->position($position)
                ->name($crumb['name']);

            // The last crumb is the page itself and carries no URL, which is
            // what tells a crawler where the trail ends.
            $url = $crumb['url'] ?? null;

            if (is_string($url) && $url !== '') {
                $item->setProperty('item', $url);
            }

            $items[] = $item;
        }

        return Schema::breadcrumbList()->itemListElement($items)->toArray();
    }

    /**
     * @param  list<FaqData>  $faqs
     * @return array<string, mixed>
     */
    public static function faqPage(array $faqs): array
    {
        if ($faqs === []) {
            return [];
        }

        $questions = [];

        foreach ($faqs as $faq) {
            $questions[] = Schema::question()
                ->name($faq->question)
                ->acceptedAnswer(Schema::answer()->text($faq->answer));
        }

        return Schema::fAQPage()->mainEntity($questions)->toArray();
    }

    /**
     * A service the company offers, optionally narrowed to one place.
     *
     * No `offers` and no price: the company quotes after a site visit, and a
     * price in structured data that the quote then contradicts is the kind of
     * claim the brand rules forbid.
     *
     * @param  list<string>  $areaNames
     * @return array<string, mixed>
     */
    public static function service(
        string $name,
        ?string $description,
        string $url,
        ?string $providerName,
        array $areaNames = [],
        ?string $image = null,
    ): array {
        $service = Schema::service()
            ->name($name)
            ->url($url)
            ->serviceType($name);

        if ($description !== null) {
            $service->description($description);
        }

        if ($providerName !== null) {
            $service->provider(Schema::homeAndConstructionBusiness()->name($providerName));
        }

        if ($image !== null) {
            $service->image($image);
        }

        if ($areaNames !== []) {
            $service->areaServed(array_map(
                static fn (string $area) => Schema::place()->name($area),
                $areaNames,
            ));
        }

        return $service->toArray();
    }

    /**
     * A place the company works in.
     *
     * Deliberately a `Place` with a name and nothing more unless the area
     * carries real coordinates. A geo block guessed from the area's name
     * would put a pin on a map that the company never agreed to.
     *
     * @return array<string, mixed>
     */
    public static function place(
        string $name,
        string $url,
        ?string $description = null,
        ?string $latitude = null,
        ?string $longitude = null,
    ): array {
        $place = Schema::place()->name($name)->url($url);

        if ($description !== null) {
            $place->description($description);
        }

        if ($latitude !== null && $longitude !== null) {
            $place->geo(Schema::geoCoordinates()->latitude($latitude)->longitude($longitude));
        }

        return $place->toArray();
    }

    /**
     * The services index and the areas index: a list of links, in order.
     *
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function itemList(array $items, ?string $name = null): array
    {
        if ($items === []) {
            return [];
        }

        $elements = [];
        $position = 0;

        foreach ($items as $item) {
            $position++;
            $elements[] = Schema::listItem()
                ->position($position)
                ->name($item['name'])
                ->url($item['url']);
        }

        $list = Schema::itemList()->itemListElement($elements)->numberOfItems($position);

        if ($name !== null) {
            $list->name($name);
        }

        return $list->toArray();
    }
}
