<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Identity\Models\User;
use Finishing\Pricing\Models\PriceRule;
use Illuminate\Support\Facades\Auth;
use Laravel\Pennant\Feature;

/** Whether /cost-auditor exists for whoever is asking. The same rule as PricingVisibility, on its own switch. */
final class AuditorVisibility
{
    public const string FEATURE = 'public-cost-auditor';

    public function isPublic(): bool
    {
        return (bool) Feature::for(null)->active(self::FEATURE);
    }

    public function isVisible(): bool
    {
        if ($this->isPublic()) {
            return true;
        }

        $user = Auth::guard('web')->user();

        return $user instanceof User && $user->can('viewAny', PriceRule::class);
    }
}
