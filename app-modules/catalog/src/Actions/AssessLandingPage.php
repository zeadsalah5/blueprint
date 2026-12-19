<?php

declare(strict_types=1);

namespace Finishing\Catalog\Actions;

use Finishing\Catalog\Models\LandingPage;
use Finishing\Catalog\Publishing\HasEnoughWords;
use Finishing\Catalog\Publishing\HasLocalProject;
use Finishing\Catalog\Publishing\IsDistinctEnough;
use Finishing\Catalog\Support\Shingles;
use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PublishCheck;
use Finishing\Core\Data\LandingContext;
use Finishing\Core\Data\PublishCheckResult;

/**
 * Runs every publish check against a landing page and reports what it found.
 *
 * Separate from `PublishLandingPage` because the admin has to show the
 * checklist while the editor is still writing — before anyone presses
 * publish, and without the side effects of publishing. The publish Action
 * calls this and refuses on any failure, so the two can never disagree about
 * what the rules are.
 */
final class AssessLandingPage implements Action
{
    /**
     * @param  list<PublishCheck>  $checks
     */
    public function __construct(
        private readonly array $checks,
    ) {}

    /**
     * The default list, in the order the admin shows them: cheapest and most
     * obvious first.
     */
    public static function make(): self
    {
        return new self([
            app(HasEnoughWords::class),
            app(IsDistinctEnough::class),
            app(HasLocalProject::class),
        ]);
    }

    /**
     * @return list<PublishCheckResult>
     */
    public function handle(LandingPage $page): array
    {
        $intro = $page->introText();
        $similarity = $this->highestSimilarity($page, $intro);

        $context = new LandingContext(
            serviceId: $page->service_id,
            areaId: $page->area_id,
            landingPageId: $page->exists ? (int) $page->getKey() : null,
            intro: $intro,
            wordCount: $page->wordCount(),
            similarityPercent: $similarity,
        );

        $results = [];

        foreach ($this->checks as $check) {
            $results[] = $check->run($context);
        }

        if ($page->exists) {
            // Stored so the admin table can show it without re-comparing
            // every page against every other on each render.
            $page->forceFill([
                'similarity_percent' => $similarity,
                'checked_at' => now(),
            ])->saveQuietly();
        }

        return $results;
    }

    /**
     * @param  list<PublishCheckResult>  $results
     */
    public static function allPassed(array $results): bool
    {
        foreach ($results as $result) {
            if (! $result->passed) {
                return false;
            }
        }

        return true;
    }

    /**
     * The closest any other published landing page comes to this one.
     *
     * Drafts are excluded: a draft is someone's work in progress and must not
     * block the page they are drafting it from.
     */
    private function highestSimilarity(LandingPage $page, string $intro): int
    {
        if (trim($intro) === '') {
            return 0;
        }

        $highest = 0;

        $others = LandingPage::query()
            ->published()
            ->when($page->exists, static fn ($query) => $query->whereKeyNot($page->getKey()))
            ->get();

        foreach ($others as $other) {
            $percent = Shingles::similarity($intro, $other->introText());

            if ($percent > $highest) {
                $highest = $percent;
            }
        }

        return $highest;
    }
}
