<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Support\Locales;
use Finishing\Pricing\Support\PricingVisibility;
use Finishing\Seo\Listeners\ClearSeoCaches;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/** Shows /prices and the calculator to the public, or hides them again. */
final class PublishPricing implements Action
{
    public function __construct(
        private readonly GetPriceList $prices,
        private readonly PricingVisibility $visibility,
        private readonly ClearSeoCaches $seo,
    ) {}

    public function handle(bool $public): void
    {
        if ($public === $this->visibility->isPublic()) {
            return;
        }

        if ($public && $this->prices->handle(Locales::DEFAULT)->sections === []) {
            throw new InvalidArgumentException('There are no prices to publish.');
        }

        $public
            ? Feature::for(null)->activate(PricingVisibility::FEATURE)
            : Feature::for(null)->deactivate(PricingVisibility::FEATURE);

        // The sitemap lists both pages only while they are public.
        $this->seo->flush();

        activity()
            ->event('pricing.visibility_changed')
            ->withProperties(['public' => $public])
            ->log($public ? 'نشر صفحة الأسعار والحاسبة' : 'إخفاء صفحة الأسعار والحاسبة');
    }
}
