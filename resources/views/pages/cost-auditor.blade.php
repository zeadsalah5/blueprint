{{--
    The cost auditor, at /cost-auditor.

    A shell around the Livewire component: the heading, what the tool compares
    and the FAQ are all readable before any script runs.
--}}
<x-layouts.public :seo="$seo">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => __('auditor.hE'), 'current' => true]]" />
    </section>

    <section class="wrap" style="padding-block: 40px 0">
        <div class="col" style="gap: 16px; max-width: 760px; align-items: flex-start">
            <span class="eyebrow">{{ __('auditor.hE') }}</span>
            <h1 class="t-h1">{{ __('auditor.hT') }}</h1>
            <p class="t-lead">{{ __('auditor.hD') }}</p>
            <span class="tag tag-green">{{ __('auditor.badge', ['date' => $updated]) }}</span>
        </div>
        @if ($isPreview)
            <div style="margin-top: 20px"><x-ui.note>{{ __('auditor.preview') }}</x-ui.note></div>
        @endif
    </section>

    <section class="wrap sec">
        @livewire('cost-auditor')
        <noscript>
            <div style="margin-top: 24px">
                <x-ui.note>{{ __('auditor.noJs') }}</x-ui.note>
                <div style="margin-top: 20px; max-width: 520px">
                    <x-lead.form form-key="quick" :heading="__('quote.noJsForm')" />
                </div>
            </div>
        </noscript>
        @if ($hasCalculator)
            <p class="t-small t-muted" style="margin: 24px 0 0">{{ __('auditor.vsCalc') }} <a href="{{ lroute('calculator') }}">{{ __('nCalculator') }}</a></p>
        @endif
    </section>

    <section class="wrap sec" style="padding-top: 0">
        <h2 class="t-h2" style="margin: 0 0 28px">{{ __('auditor.faqT') }}</h2>
        <x-ui.faq :items="$faqs" />
    </section>
</x-layouts.public>
