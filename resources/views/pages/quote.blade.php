{{--
    The quote wizard's page, at /quote.

    A shell around the Livewire component. The heading and the "about three
    minutes" line are outside it so they do not re-render on every step
    change, and so a visitor whose script fails still sees what the page is
    for and can reach the short form instead.
--}}
{{-- No contact bar: on a phone the wizard's own footer is the sticky element
     here (docs/design/README.md), and "get a quote" would link to this page. --}}
<x-layouts.public :seo="$seo" :contact-bar="false">

    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[
            ['label' => __('quote.hE'), 'current' => true],
        ]" />
    </section>

    <section class="wrap" style="padding-block: 40px 0">
        <div class="col" style="gap: 16px; max-width: 680px">
            <span class="eyebrow">{{ __('quote.hE') }}</span>
            <h1 class="t-h1">{{ __('quote.hT') }}</h1>
            <p class="t-lead">{{ __('quote.hD') }}</p>
            <p class="t-small t-muted">
                <x-ui.icon name="clock" size="sm" />{{ __('quote.time') }}
            </p>
        </div>
    </section>

    <section class="wrap sec">
        @livewire('quote-wizard')

        {{-- The wizard needs a script. Anyone without one is told so plainly
             and sent to the form that does not, rather than left staring at an
             empty box. --}}
        <noscript>
            <div style="margin-top: 24px">
                <x-ui.note>{{ __('quote.noJs') }}</x-ui.note>
                <div style="margin-top: 20px; max-width: 520px">
                    <x-lead.form form-key="quick" :heading="__('quote.noJsForm')" />
                </div>
            </div>
        </noscript>
    </section>

</x-layouts.public>
