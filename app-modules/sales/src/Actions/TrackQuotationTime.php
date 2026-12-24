<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Models\QuotationView;

/** The page reports its running total, so a report that arrives late or twice changes nothing. */
final class TrackQuotationTime implements Action
{
    private const int MAX_SECONDS = 7200;

    public function handle(QuotationView $view, int $seconds): void
    {
        $seconds = min(max($seconds, 0), self::MAX_SECONDS);

        QuotationView::query()->whereKey($view->getKey())->where('seconds', '<', $seconds)->update(['seconds' => $seconds]);
    }
}
