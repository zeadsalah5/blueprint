<?php

declare(strict_types=1);

namespace Finishing\Sales\Providers;

use Finishing\Crm\Contracts\LeadQuotations;
use Finishing\Pricing\Contracts\AcceptedOffers;
use Finishing\Sales\Contracts\SignedContracts;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Events\QuotationOpened;
use Finishing\Sales\Events\QuotationSent;
use Finishing\Sales\Listeners\FileSignedContract;
use Finishing\Sales\Listeners\MailAnswerToAgent;
use Finishing\Sales\Listeners\MailQuotation;
use Finishing\Sales\Listeners\TellAgentQuotationOpened;
use Finishing\Sales\Livewire\ContractPage;
use Finishing\Sales\Livewire\QuotationPage;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Policies\ContractPolicy;
use Finishing\Sales\Policies\QuotationPolicy;
use Finishing\Sales\Support\AcceptedQuotations;
use Finishing\Sales\Support\ContractBook;
use Finishing\Sales\Support\PanelQuotations;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

class SalesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SignedContracts::class, ContractBook::class);
        $this->app->bind(AcceptedOffers::class, AcceptedQuotations::class);
    }

    public function boot(): void
    {
        // Hidden until the owner approves it from the panel.
        Feature::define(QuotationVisibility::FEATURE, static fn (): bool => false);

        Gate::policy(Quotation::class, QuotationPolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);

        // Here and not in register(): `crm` binds its empty answer there.
        $this->app->bind(LeadQuotations::class, PanelQuotations::class);

        Livewire::component('quotation-page', QuotationPage::class);
        Livewire::component('contract-page', ContractPage::class);

        Event::listen(QuotationSent::class, MailQuotation::class);
        Event::listen(QuotationOpened::class, TellAgentQuotationOpened::class);
        Event::listen(QuotationAnswered::class, MailAnswerToAgent::class);
        Event::listen(ContractSigned::class, FileSignedContract::class);
    }
}
