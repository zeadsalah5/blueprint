<?php

declare(strict_types=1);

namespace Finishing\Pricing\Providers;

use Finishing\Core\Support\Locales;
use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Pricing\Actions\GetPriceIndex;
use Finishing\Pricing\Actions\GetPriceList;
use Finishing\Pricing\Console\BuildPriceIndexCommand;
use Finishing\Pricing\Contracts\GuidePrices;
use Finishing\Pricing\Livewire\CostAuditor;
use Finishing\Pricing\Livewire\CostCalculator;
use Finishing\Pricing\Models\EstimateTemplate;
use Finishing\Pricing\Models\PriceRule;
use Finishing\Pricing\Models\QuoteAudit;
use Finishing\Pricing\Policies\PricingPolicy;
use Finishing\Pricing\Policies\QuoteAuditPolicy;
use Finishing\Pricing\Support\AuditorVisibility;
use Finishing\Pricing\Support\CalculatorOptions;
use Finishing\Pricing\Support\PriceBookGuide;
use Finishing\Pricing\Support\PriceIndexVisibility;
use Finishing\Pricing\Support\PricingVisibility;
use Finishing\Pricing\Support\SavedEstimates;
use Finishing\Seo\Support\StaticPages;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(GuidePrices::class, PriceBookGuide::class);
    }

    public function boot(): void
    {
        Gate::policy(PriceRule::class, PricingPolicy::class);
        Gate::policy(EstimateTemplate::class, PricingPolicy::class);

        Gate::policy(QuoteAudit::class, QuoteAuditPolicy::class);

        Livewire::component('cost-calculator', CostCalculator::class);
        Livewire::component('cost-auditor', CostAuditor::class);

        // Hidden until the owner publishes it from the panel.
        Feature::define(PricingVisibility::FEATURE, static fn (): bool => false);
        Feature::define(AuditorVisibility::FEATURE, static fn (): bool => false);
        Feature::define(PriceIndexVisibility::FEATURE, static fn (): bool => false);

        if ($this->app->runningInConsole()) {
            $this->commands([BuildPriceIndexCommand::class]);
        }

        // Here and not in register(): `crm` binds its empty answer there, and
        // this one has to win whichever module loads first.
        $this->app->bind(LeadEstimates::class, SavedEstimates::class);

        $this->callAfterResolving(StaticPages::class, static function (StaticPages $pages): void {
            $public = static fn (): bool => app(PricingVisibility::class)->isPublic();

            $pages->register('prices', static fn (): bool => $public() && app(GetPriceList::class)->handle(Locales::DEFAULT)->sections !== []);
            $pages->register('calculator', static fn (): bool => $public() && app(CalculatorOptions::class)->propertyTypes() !== []);
            $pages->register('auditor', static fn (): bool => app(AuditorVisibility::class)->isPublic());
            $pages->register('price-index', static fn (): bool => app(PriceIndexVisibility::class)->isPublic() && app(GetPriceIndex::class)->handle(Locales::DEFAULT) !== null);
        });
    }
}
