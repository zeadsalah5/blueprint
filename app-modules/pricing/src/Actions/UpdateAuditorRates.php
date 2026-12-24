<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Events\AuditorRatesChanged;
use Finishing\Pricing\Settings\AuditorSettings;
use Finishing\Pricing\Support\AuditorRateBook;
use Finishing\Pricing\Support\AuditorRates;
use Finishing\Pricing\Support\PriceBook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** Changes the cost auditor's rates. The date on the page moves only when a rate did. */
final class UpdateAuditorRates implements Action
{
    public function __construct(
        private readonly AuditorSettings $settings,
        private readonly AuditorRateBook $book,
    ) {}

    /**
     * @param  array<string, int>  $values  piasters and basis points, by key
     */
    public function handle(array $values): AuditorRates
    {
        $old = $this->book->current();
        $new = AuditorRates::fromStored($values, PriceBook::today());
        $changed = array_keys(array_diff_assoc($new->values, $old->values));

        if ($changed === []) {
            return $old;
        }

        $event = new AuditorRatesChanged(
            old: array_intersect_key($old->values, array_flip($changed)),
            new: array_intersect_key($new->values, array_flip($changed)),
        );

        DB::transaction(function () use ($new, $event): void {
            $this->settings->rates = $new->values;
            $this->settings->last_updated = $new->lastUpdated;
            $this->settings->save();

            activity()->event($event->name())->withProperties($event->payload())->log('تغيير أسعار كاشف المقايسات');
        });

        Event::dispatch($event);

        return $new;
    }
}
