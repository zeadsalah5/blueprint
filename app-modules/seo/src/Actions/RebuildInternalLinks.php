<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Seo\Models\InternalLink;
use Finishing\Seo\Support\LinkSources;
use Illuminate\Support\Facades\DB;

/**
 * Rewrites the generated half of the internal-link graph.
 *
 * The links themselves already exist on the pages — the area pills on a
 * service page, the project band on an area page. What this records is the
 * graph behind them, so the SEO checklist can count a page's internal links
 * without rendering it, and so a new content type joins the graph by
 * registering a source rather than by editing this.
 *
 * Only generated links are replaced: a link an editor wrote by hand survives
 * a rebuild, which is what `is_generated` distinguishes.
 */
final class RebuildInternalLinks implements Action
{
    public function __construct(private readonly LinkSources $sources) {}

    /**
     * @return int how many generated links the graph now holds
     */
    public function handle(): int
    {
        return DB::transaction(function (): int {
            InternalLink::query()->where('is_generated', true)->delete();

            $now = now();
            $rows = [];
            $written = 0;

            foreach ($this->sources->all() as $source) {
                foreach ($source->pairs() as $pair) {
                    $rows[] = $pair->toRow($now);

                    // Flushed in chunks rather than built whole: the unique
                    // index makes the upsert safe, and a large catalogue
                    // should not be one enormous statement or one enormous
                    // array.
                    if (count($rows) >= 500) {
                        $written += $this->flush($rows);
                        $rows = [];
                    }
                }
            }

            $written += $this->flush($rows);

            return $written;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function flush(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        InternalLink::query()->upsert(
            $rows,
            ['source_type', 'source_id', 'target_type', 'target_id', 'context'],
            ['sort', 'updated_at'],
        );

        return count($rows);
    }
}
