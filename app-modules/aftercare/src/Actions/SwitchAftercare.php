<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Core\Actions\Action;
use Laravel\Pennant\Feature;

final class SwitchAftercare implements Action
{
    public function __construct(private readonly AftercareSettings $settings) {}

    public function handle(AftercareFeature $feature, bool $on): void
    {
        if ($on === $feature->isOn()) {
            return;
        }

        if ($on && $feature === AftercareFeature::ReviewRequests && blank($this->settings->review_url)) {
            throw new AftercareRefused(AftercareProblem::NoReviewLink);
        }

        $on ? Feature::for(null)->activate($feature->value) : Feature::for(null)->deactivate($feature->value);

        activity()->event('aftercare.switched')->withProperties(['feature' => $feature->value, 'on' => $on])
            ->log(($on ? 'فتح ' : 'قفل ').($feature === AftercareFeature::Aftercare ? 'الضمان والصيانة للعملاء' : 'طلبات التقييم'));
    }
}
