<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\CustomerPayments;
use Laravel\Pennant\Feature;

/** Shows requests and receipts to customers, or hides them again. */
final class SwitchPayments implements Action
{
    public function __construct(private readonly PaymentSettings $settings) {}

    public function handle(bool $open): void
    {
        if ($open === CustomerPayments::isSwitchedOn()) {
            return;
        }

        // Asked for money with nowhere to send it.
        if ($open && ! $this->settings->canBePaid()) {
            throw new ProjectRefused(ProjectProblem::NoWayToPay);
        }

        $open ? Feature::for(null)->activate(CustomerPayments::FEATURE) : Feature::for(null)->deactivate(CustomerPayments::FEATURE);

        activity()->event('payments.switched')->withProperties(['open' => $open])->log($open ? 'فتح الدفعات للعملاء' : 'قفل الدفعات عن العملاء');
    }
}
