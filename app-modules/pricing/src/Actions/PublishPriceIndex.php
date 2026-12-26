<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Pricing\Support\PriceIndexVisibility;
use Finishing\Seo\Listeners\ClearSeoCaches;
use Laravel\Pennant\Feature;

/** Lets the index appear once it has figures, or hides it. It may be opened before then: with no figure there is no page. */
final class PublishPriceIndex implements Action
{
    public function __construct(
        private readonly PriceIndexVisibility $visibility,
        private readonly ClearSeoCaches $seo,
    ) {}

    public function handle(bool $public): void
    {
        if ($public === $this->visibility->isPublic()) {
            return;
        }

        $public
            ? Feature::for(null)->activate(PriceIndexVisibility::FEATURE)
            : Feature::for(null)->deactivate(PriceIndexVisibility::FEATURE);

        $this->seo->flush();

        activity()->event('pricing.index_visibility_changed')->withProperties(['public' => $public])
            ->log($public ? 'نشر مؤشر الأسعار' : 'إخفاء مؤشر الأسعار');
    }
}
