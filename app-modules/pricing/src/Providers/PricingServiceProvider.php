<?php

declare(strict_types=1);

namespace Finishing\Pricing\Providers;

use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Policies\PricingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PricingServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(PriceRule::class, PricingPolicy::class);
        Gate::policy(EstimateTemplate::class, PricingPolicy::class);
    }
}
