<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Identity\Models\User;
use Finishing\Pricing\Models\PriceRule;
use Illuminate\Support\Facades\Auth;
use Laravel\Pennant\Feature;

/** Whether /price-index exists for whoever is asking. The same rule as PricingVisibility, on its own switch. */
final class PriceIndexVisibility
{
    public const string FEATURE = 'price-index';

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
