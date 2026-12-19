<?php

declare(strict_types=1);

namespace Finishing\Seo\Support;

/**
 * The pre-publish checklist the admin shows beside the SERP preview.
 *
 * Every item is something an editor can see and fix in the form they are
 * already in. Deliberately not a single number out of a hundred: a score
 * invites gaming, while a list of five plain statements gets the five things
 * done. The count of passing items is there only so the tab's badge can say
 * "4/5".
 *
 * Nothing here blocks saving. These are the habits of a page that ranks;
 * the rules that actually refuse are the landing-page publish gate.
 */
final class SeoScore
{
    public const int TITLE_MIN = 30;

    public const int TITLE_MAX = 60;

    public const int DESCRIPTION_MIN = 70;

    public const int DESCRIPTION_MAX = 160;

    /**
     * @param  list<array{key: string, label: string, passed: bool, detail: string}>  $items
     */
    private function __construct(
        public readonly array $items,
    ) {}

    /**
     * @param  array{title: string|null, description: string|null, hasCluster: bool, imagesWithoutAlt: int, internalLinks: int}  $facts
     */
    public static function for(array $facts): self
    {
        $title = trim((string) $facts['title']);
        $description = trim((string) $facts['description']);
        $titleLength = mb_strlen($title);
        $descriptionLength = mb_strlen($description);

        $items = [
            [
                'key' => 'title',
                'label' => (string) __('seo.score.title'),
                'passed' => $titleLength >= self::TITLE_MIN && $titleLength <= self::TITLE_MAX,
                'detail' => (string) __('seo.score.titleDetail', [
                    'count' => $titleLength,
                    'min' => self::TITLE_MIN,
                    'max' => self::TITLE_MAX,
                ]),
            ],
            [
                'key' => 'description',
                'label' => (string) __('seo.score.description'),
                'passed' => $descriptionLength >= self::DESCRIPTION_MIN && $descriptionLength <= self::DESCRIPTION_MAX,
                'detail' => (string) __('seo.score.descriptionDetail', [
                    'count' => $descriptionLength,
                    'min' => self::DESCRIPTION_MIN,
                    'max' => self::DESCRIPTION_MAX,
                ]),
            ],
            [
                // Not measured from the form: the public templates render
                // exactly one <h1> by construction and a Pest test holds them
                // to it, which is a stronger guarantee than a form check.
                'key' => 'h1',
                'label' => (string) __('seo.score.h1'),
                'passed' => true,
                'detail' => (string) __('seo.score.h1Detail'),
            ],
            [
                'key' => 'alt',
                'label' => (string) __('seo.score.alt'),
                'passed' => $facts['imagesWithoutAlt'] === 0,
                'detail' => $facts['imagesWithoutAlt'] === 0
                    ? (string) __('seo.score.altDetailAll')
                    : (string) __('seo.score.altDetailMissing', ['count' => $facts['imagesWithoutAlt']]),
            ],
            [
                'key' => 'links',
                'label' => (string) __('seo.score.links'),
                'passed' => $facts['internalLinks'] > 0,
                'detail' => (string) __('seo.score.linksDetail', ['count' => $facts['internalLinks']]),
            ],
            [
                'key' => 'cluster',
                'label' => (string) __('seo.score.cluster'),
                'passed' => $facts['hasCluster'],
                'detail' => $facts['hasCluster']
                    ? (string) __('seo.score.clusterDetailSet')
                    : (string) __('seo.score.clusterDetailNone'),
            ],
        ];

        return new self($items);
    }

    public function passed(): int
    {
        return count(array_filter($this->items, static fn (array $item): bool => $item['passed']));
    }

    public function total(): int
    {
        return count($this->items);
    }
}
