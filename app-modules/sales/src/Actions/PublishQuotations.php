<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Enums\PublishProblem;
use Finishing\Sales\Exceptions\CannotPublish;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\MailReadiness;
use Finishing\Sales\Support\QuotationVisibility;
use Laravel\Pennant\Feature;

/** Lets customers open and sign quotations, or closes the door again. */
final class PublishQuotations implements Action
{
    public function __construct(
        private readonly SalesSettings $settings,
        private readonly MailReadiness $mail,
        private readonly QuotationVisibility $visibility,
    ) {}

    public function handle(bool $public): void
    {
        // Checked even when nothing changes: emptying the contract while the
        // feature is on would leave customers with nothing to sign.
        if ($public && ! $this->settings->hasContract()) {
            throw new CannotPublish(PublishProblem::NoContract);
        }

        if ($public === $this->visibility->isPublic()) {
            return;
        }

        if ($public && ! $this->mail->isReady()) {
            throw new CannotPublish(PublishProblem::NoMail);
        }

        $public
            ? Feature::for(null)->activate(QuotationVisibility::FEATURE)
            : Feature::for(null)->deactivate(QuotationVisibility::FEATURE);

        activity()->event('quotations.visibility_changed')
            ->withProperties(['public' => $public])
            ->log($public ? 'فتح عروض الأسعار الرقمية' : 'قفل عروض الأسعار الرقمية');
    }
}
