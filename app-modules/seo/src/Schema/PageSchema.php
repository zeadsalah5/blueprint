<?php

declare(strict_types=1);

namespace Finishing\Seo\Schema;

use DateTimeInterface;
use Finishing\Core\Data\FaqData;
use Finishing\Core\Support\Locales;
use Finishing\Core\ValueObjects\Money;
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
     * An offer only when the company entered a starting price, and as a
     * minimum per unit, which is what the page itself says. A fixed `price`
     * would be a claim the quote then contradicts.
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
        ?Money $startingPrice = null,
        ?string $priceUnit = null,
    ): array {
        $service = Schema::service()
            ->name($name)
            ->url($url)
            ->serviceType($name);

        if ($description !== null) {
            $service->description($description);
        }

        if ($providerName !== null) {
            $service->provider(BusinessSchema::reference($providerName));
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

        if ($startingPrice !== null && ! $startingPrice->isZero()) {
            $price = Schema::unitPriceSpecification()->priceCurrency('EGP')
                // The library types this one as a float, which money never is.
                ->setProperty('minPrice', $startingPrice->toDecimalString());

            if ($priceUnit !== null) {
                $price->unitText($priceUnit);
            }

            $service->offers(Schema::offer()->url($url)->priceSpecification($price));
        }

        return $service->toArray();
    }

    /**
     * The page of a place the company works in: a page about the company whose
     * subject is the place. A `Place` on its own says nothing about who works there.
     *
     * The place is deliberately a name and nothing more unless the area
     * carries real coordinates. A geo block guessed from the area's name
     * would put a pin on a map that the company never agreed to.
     *
     * @return array<string, mixed>
     */
    public static function areaPage(
        string $name,
        string $url,
        string $companyName,
        string $locale,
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

        return Schema::webPage()
            ->name($name)
            ->url($url)
            ->inLanguage(Locales::tag($locale))
            ->about(BusinessSchema::reference($companyName))
            ->mainEntity($place)
            ->toArray();
    }

    /**
     * A case study: `CreativeWork` with its gallery, per blueprint section 5.
     *
     * No `aggregateRating` and no invented `datePublished`. A rating here
     * would be the company rating its own work, which is exactly the fake
     * review the brand rules forbid; a client's own words go through
     * `review()` below, and only with their recorded consent.
     *
     * @param  list<array{url: string, caption: string|null}>  $images
     * @return array<string, mixed>
     */
    public static function creativeWork(
        string $name,
        string $url,
        ?string $description = null,
        ?string $areaName = null,
        array $images = [],
        ?DateTimeInterface $published = null,
    ): array {
        $work = Schema::creativeWork()->name($name)->url($url);

        if ($description !== null && $description !== '') {
            $work->description($description);
        }

        if ($areaName !== null && $areaName !== '') {
            $work->contentLocation(Schema::place()->name($areaName));
        }

        if ($published instanceof DateTimeInterface) {
            $work->datePublished($published);
        }

        if ($images !== []) {
            $work->image(array_map(
                static function (array $image) {
                    $object = Schema::imageObject()->contentUrl($image['url'])->url($image['url']);

                    if (($image['caption'] ?? null) !== null && $image['caption'] !== '') {
                        $object->caption($image['caption']);
                    }

                    return $object;
                },
                $images,
            ));
        }

        return $work->toArray();
    }

    /**
     * The gallery as its own graph, so the stage photos are addressable
     * rather than only an array inside the case study.
     *
     * @param  list<array{url: string, caption: string|null}>  $images
     * @return array<string, mixed>
     */
    public static function imageGallery(string $name, string $url, array $images): array
    {
        if ($images === []) {
            return [];
        }

        $objects = [];

        foreach ($images as $image) {
            $object = Schema::imageObject()->contentUrl($image['url'])->url($image['url']);

            if (($image['caption'] ?? null) !== null && $image['caption'] !== '') {
                $object->caption($image['caption']);
            }

            $objects[] = $object;
        }

        return Schema::imageGallery()
            ->name($name)
            ->url($url)
            ->image($objects)
            ->toArray();
    }

    /**
     * An article. `Person` is nested rather than emitted separately, because
     * the author only means anything as this article's author — and an
     * article with no named author emits none at all rather than the
     * company's name wearing a person's label.
     *
     * @return array<string, mixed>
     */
    public static function blogPosting(
        string $headline,
        string $url,
        ?string $description = null,
        ?DateTimeInterface $published = null,
        ?DateTimeInterface $modified = null,
        ?string $authorName = null,
        ?string $authorUrl = null,
        ?string $publisherName = null,
        ?string $image = null,
    ): array {
        $post = Schema::blogPosting()
            ->headline($headline)
            ->url($url)
            ->mainEntityOfPage($url);

        if ($description !== null && $description !== '') {
            $post->description($description);
        }

        if ($published instanceof DateTimeInterface) {
            $post->datePublished($published);
        }

        if ($modified instanceof DateTimeInterface) {
            $post->dateModified($modified);
        }

        if ($authorName !== null && $authorName !== '') {
            $person = Schema::person()->name($authorName);

            if ($authorUrl !== null && $authorUrl !== '') {
                $person->url($authorUrl);
            }

            $post->author($person);
        }

        if ($publisherName !== null && $publisherName !== '') {
            $post->publisher(BusinessSchema::reference($publisherName));
        }

        if ($image !== null && $image !== '') {
            $post->image($image);
        }

        return $post->toArray();
    }

    /**
     * A client's own words about one project.
     *
     * Only ever called with a testimonial the model says is publishable:
     * approved, consented and attached to real work. The rating is omitted
     * when the client did not give one, rather than defaulted to five.
     *
     * @return array<string, mixed>
     */
    public static function review(
        string $body,
        string $authorName,
        string $itemName,
        ?int $rating = null,
    ): array {
        $review = Schema::review()
            ->reviewBody($body)
            ->author(Schema::person()->name($authorName))
            ->itemReviewed(Schema::creativeWork()->name($itemName));

        if ($rating !== null) {
            $review->reviewRating(
                Schema::rating()->ratingValue($rating)->bestRating(5)->worstRating(1),
            );
        }

        return $review->toArray();
    }

    /**
     * A listing page that is a collection of records rather than one record:
     * the blog, a category, the projects index.
     *
     * @return array<string, mixed>
     */
    public static function collectionPage(string $name, string $url, ?string $description = null): array
    {
        $page = Schema::collectionPage()->name($name)->url($url);

        if ($description !== null && $description !== '') {
            $page->description($description);
        }

        return $page->toArray();
    }

    /**
     * The price list as data a search or answer engine can cite.
     *
     * A Dataset and not an `Offer`: these are ranges for planning, and the
     * company quotes only after a visit.
     *
     * @param  list<array{name: string, unit: string, min: int|float, max: int|float}>  $measures
     * @return array<string, mixed>
     */
    public static function dataset(
        string $name,
        string $url,
        string $description,
        string $locale,
        ?DateTimeInterface $updatedOn,
        array $measures,
    ): array {
        $dataset = Schema::dataset()
            ->name($name)
            ->url($url)
            ->description($description)
            ->inLanguage($locale)
            ->isAccessibleForFree(true)
            ->creator(BusinessSchema::reference())
            ->variableMeasured(array_map(
                static fn (array $measure) => Schema::propertyValue()
                    ->name($measure['name'])
                    ->unitText($measure['unit'])
                    ->minValue($measure['min'])
                    ->maxValue($measure['max']),
                $measures,
            ));

        if ($updatedOn !== null) {
            $dataset->dateModified($updatedOn);
        }

        return $dataset->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public static function contactPage(string $name, string $url, ?string $description, string $companyName): array
    {
        $page = Schema::contactPage()->name($name)->url($url)
            ->about(BusinessSchema::reference($companyName));

        if ($description !== null) {
            $page->description($description);
        }

        return $page->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public static function aboutPage(string $name, string $url, string $companyName, string $locale): array
    {
        return Schema::aboutPage()
            ->name($name)
            ->url($url)
            ->inLanguage(Locales::tag($locale))
            ->about(BusinessSchema::reference($companyName))
            ->toArray();
    }

    /**
     * A named person and what they do, for the author page.
     *
     * @return array<string, mixed>
     */
    public static function profilePage(string $name, string $url, ?string $role, ?string $bio, ?string $image): array
    {
        $person = Schema::person()->name($name)->url($url);

        if ($role !== null) {
            $person->jobTitle($role);
        }

        if ($bio !== null) {
            $person->description($bio);
        }

        if ($image !== null) {
            $person->image($image);
        }

        return Schema::profilePage()->url($url)->mainEntity($person)->toArray();
    }

    /**
     * A tool that runs in the page, such as the cost calculator.
     *
     * @return array<string, mixed>
     */
    public static function webApplication(string $name, string $url, string $description): array
    {
        return Schema::webApplication()
            ->name($name)
            ->url($url)
            ->description($description)
            ->applicationCategory('UtilitiesApplication')
            ->operatingSystem('Any')
            ->isAccessibleForFree(true)
            ->toArray();
    }

    /**
     * The blog itself, on `/blog`.
     *
     * @return array<string, mixed>
     */
    public static function blog(string $name, string $url, ?string $description = null): array
    {
        $blog = Schema::blog()->name($name)->url($url);

        if ($description !== null && $description !== '') {
            $blog->description($description);
        }

        return $blog->toArray();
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
