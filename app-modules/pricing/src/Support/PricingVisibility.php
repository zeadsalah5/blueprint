<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Identity\Models\User;
use Finishing\Pricing\Models\PriceRule;
use Illuminate\Support\Facades\Auth;
use Laravel\Pennant\Feature;

/**
 * Whether /prices and the calculator exist for whoever is asking.
 *
 * Off until the owner approves them (CLAUDE.md: new features sit behind a
 * Pennant flag). Staff who manage prices see them anyway, so there is
 * something to approve.
 */
final class PricingVisibility
{
    public const string FEATURE = 'public-pricing';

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
