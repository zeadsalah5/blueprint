<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Enums\NotificationFeature;
use Laravel\Pennant\Feature;

final class SwitchCustomerMessages implements Action
{
    public function handle(bool $on): void
    {
        $feature = NotificationFeature::CustomerMessages;

        if ($on === $feature->isOn()) {
            return;
        }

        $on ? Feature::for(null)->activate($feature->value) : Feature::for(null)->deactivate($feature->value);

        activity()->event('notifications.switched')->withProperties(['on' => $on])->log(($on ? 'فتح' : 'قفل').' رسايل العملاء الجديدة وإشعارات البوابة');
    }
}
