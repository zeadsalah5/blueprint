<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Data\Site\ServiceCardData;
use Finishing\Catalog\Data\Site\ServiceGroupData;
use Finishing\Catalog\Data\Site\ServicesIndexData;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Core\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * The published catalogue, grouped by category — what the services index and
 * the header's mega menu both render from.
 *
 * A category with no published service is dropped rather than printed as an
 * empty heading, and a draft service is invisible here exactly as it is in the
 * sitemap: `scopePublished()` is the only way in.
 */
final class GetServicesIndex implements Action
{
    public function handle(string $locale): ServicesIndexData
    {
        /** @var Collection<int, ServiceCategory> $categories */
        $categories = ServiceCategory::query()
            ->published()
            // `media` with them: every card asks for its image, and one query per
            // card was most of the work behind every page on the site.
            ->with(['services' => static fn ($query) => $query->published()->with('media')->orderBy('sort')])
            ->orderBy('sort')
            ->get();

        $groups = [];
        $featured = [];

        foreach ($categories as $category) {
            $cards = [];

            foreach ($category->services as $service) {
                // The card needs its category and the relation is already
                // loaded the other way round, so bind it rather than letting
                // the DTO re-query once per service.
                $service->setRelation('category', $category);

                $card = ServiceCardData::forService($service, $locale);
                $cards[] = $card;

                if ($card->isFeatured) {
                    $featured[] = $card;
                }
            }

            if ($cards === []) {
                continue;
            }

            $groups[] = ServiceGroupData::forCategory($category, $cards, $locale);
        }

        return new ServicesIndexData(
            groups: $groups,
            featured: $featured,
        );
    }
}
