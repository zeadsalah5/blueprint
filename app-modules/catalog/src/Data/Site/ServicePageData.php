<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Data\ImageData;
use Spatie\LaravelData\Data;

/**
 * One service page, assembled from the service's Builder blocks and its
 * relations.
 *
 * Every list here can legitimately be empty, and every section that reads one
 * is wrapped in a check: an editor who has written only the overview gets a
 * page with an overview, not a page of headings over nothing.
 */
class ServicePageData extends Data
{
    /**
     * @param  list<string>  $overviewParagraphs
     * @param  list<ChecklistLineData>  $checklist  "what you receive"
     * @param  list<IconItemData>  $features  the "what's included" grid
     * @param  list<StageData>  $stages
     * @param  list<string>  $materialTiers  the comparison table's column heads
     * @param  list<MaterialRowData>  $materialRows
     * @param  list<LevelCardData>  $levels
     * @param  list<FaqData>  $faqs
     * @param  list<RegionData>  $regions  where this service is offered
     * @param  list<ServiceCardData>  $related
     * @param  list<FactData>  $facts
     */
    public function __construct(
        public ServiceCardData $service,
        public ?string $overviewHeading,
        public array $overviewParagraphs,
        public array $checklist,
        public array $features,
        public array $stages,
        public array $materialTiers,
        public array $materialRows,
        public array $levels,
        public array $faqs,
        public array $regions,
        public array $related,
        public array $facts,
        public ImageData $detail,
        public ImageData $stagesImage,
        /** The editor's choice on the checklist block; the auditor's own switch still decides. */
        public bool $showsAuditor = false,
    ) {}

    /** Whether anything about the service itself is written beyond its name and summary. */
    public function hasContent(): bool
    {
        return $this->overviewParagraphs !== []
            || $this->checklist !== []
            || $this->features !== []
            || $this->stages !== []
            || $this->materialRows !== []
            || $this->levels !== []
            || $this->faqs !== [];
    }

    /**
     * The sub-navigation: only the sections that will actually render, so a
     * link can never scroll to nothing.
     *
     * @return list<array{id: string, key: string}>
     */
    public function sections(): array
    {
        $candidates = [
            ['id' => 'overview', 'key' => 'serviceDetail.ovE', 'has' => $this->overviewParagraphs !== [] || $this->checklist !== []],
            ['id' => 'included', 'key' => 'serviceDetail.incE', 'has' => $this->features !== []],
            ['id' => 'stages', 'key' => 'serviceDetail.stE', 'has' => $this->stages !== []],
            ['id' => 'materials', 'key' => 'serviceDetail.maE', 'has' => $this->materialRows !== []],
            ['id' => 'levels', 'key' => 'serviceDetail.lvE', 'has' => $this->levels !== []],
            ['id' => 'areas', 'key' => 'serviceDetail.arE', 'has' => $this->regions !== []],
            ['id' => 'faq', 'key' => 'faqTitleS', 'has' => $this->faqs !== []],
            ['id' => 'related', 'key' => 'serviceDetail.rsE', 'has' => $this->related !== []],
        ];

        $out = [];

        foreach ($candidates as $candidate) {
            if ($candidate['has'] === true) {
                $out[] = ['id' => $candidate['id'], 'key' => $candidate['key']];
            }
        }

        return $out;
    }
}
