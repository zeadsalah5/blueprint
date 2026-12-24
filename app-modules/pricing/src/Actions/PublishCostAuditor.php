<?php

declare(strict_types=1);

namespace Finishing\Pricing\Actions;

use App\Support\SiteChrome;
use Finishing\Core\Actions\Action;
use Finishing\Pricing\Support\AuditorVisibility;
use Finishing\Seo\Listeners\ClearSeoCaches;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/** Shows /cost-auditor to the public, or hides it again. */
final class PublishCostAuditor implements Action
{
    public function __construct(
        private readonly SiteChrome $chrome,
        private readonly AuditorVisibility $visibility,
        private readonly ClearSeoCaches $seo,
    ) {}

    public function handle(bool $public): void
    {
        if ($public === $this->visibility->isPublic()) {
            return;
        }

        // Every way on from the result is a WhatsApp button.
        if ($public && $this->chrome->whatsappHref() === null) {
            throw new InvalidArgumentException('The company has no WhatsApp number.');
        }

        $public
            ? Feature::for(null)->activate(AuditorVisibility::FEATURE)
            : Feature::for(null)->deactivate(AuditorVisibility::FEATURE);

        $this->seo->flush();

        activity()
            ->event('pricing.auditor_visibility_changed')
            ->withProperties(['public' => $public])
            ->log($public ? 'نشر كاشف المقايسات' : 'إخفاء كاشف المقايسات');
    }
}
