{{--
    The cost calculator, at /cost-calculator.

    A shell around the Livewire component, like the quote page: the heading and
    what the tool does are readable before any script runs.
--}}
<x-layouts.public :seo="$seo">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => __('calc.hE'), 'current' => true]]" />
    </section>

    <section class="wrap" style="padding-block: 40px 0">
        <div class="col" style="gap: 16px; max-width: 680px">
            <span class="eyebrow">{{ __('calc.hE') }}</span>
            <h1 class="t-h1">{{ __('calc.hT') }}</h1>
            <p class="t-lead">{{ __('calc.hD') }}</p>
        </div>
        @if ($isPreview)
            <div style="margin-top: 20px"><x-ui.note>{{ __('calc.preview') }}</x-ui.note></div>
        @endif
    </section>

    <section class="wrap sec" id="estimate">
        @if ($ready)
            @livewire('cost-calculator')
            <noscript><div style="margin-top: 24px"><x-ui.note>{{ __('calc.noJs') }}</x-ui.note></div></noscript>
        @else
            <div class="card col" style="gap: 20px; padding: 36px; align-items: flex-start">
                <p class="t-body" style="margin: 0">{{ __('calc.notReady') }}</p>
                <a href="{{ lroute('quote') }}" class="btn btn-primary">{{ __('calc.askQuote') }}</a>
            </div>
        @endif
        @if (app(\Finishing\Pricing\Support\AuditorVisibility::class)->isPublic())
            <p class="t-small t-muted" style="margin: 24px 0 0">{{ __('auditor.fromCalc') }} <a href="{{ lroute('auditor') }}">{{ __('nAuditor') }}</a></p>
        @endif
    </section>
</x-layouts.public>
