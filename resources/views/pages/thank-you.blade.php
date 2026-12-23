{{--
    The page after a lead is saved, at /thank-you behind a signed link.

    It shows the reference and nothing else about the person: they already
    know their own name and number, and a URL that may end up in a shared
    browser history should not carry them.

    The three "what happens next" steps are the company's actual process from
    the board, not a promise of timing — no hours or days are stated, because
    nobody has told us what they are.
--}}
<x-layouts.public :seo="$seo">

    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[
            ['label' => __('thanks.hT'), 'current' => true],
        ]" />
    </section>

    <section class="wrap sec">
        <div class="col" style="gap: 24px; max-width: 640px">
            <span class="ic" aria-hidden="true">
                <x-ui.icon name="check" />
            </span>

            <h1 class="t-h1">{{ __('thanks.title') }}</h1>
            <p class="t-lead">{{ __('thanks.text') }}</p>

            <div class="card col" style="gap: 10px">
                <span class="eyebrow">{{ __('thanks.refK') }}</span>
                {{-- dir=ltr: the reference is latin letters and digits, and
                     RTL would reorder it on screen into something the customer
                     cannot read back to us. --}}
                <strong class="t-h3" dir="ltr" style="letter-spacing: .04em">{{ $reference }}</strong>
                <p class="t-small t-muted" style="margin: 0">{{ __('thanks.refNote') }}</p>
            </div>

            <div class="row row-wrap" style="gap: 12px">
                <a class="btn btn-primary" href="{{ lroute('home') }}">{{ __('thanks.home') }}</a>
                <a class="btn btn-quiet" href="{{ lroute('services.index') }}">{{ __('thanks.services') }}</a>
            </div>
        </div>
    </section>

    <section class="wrap sec-m">
        <x-ui.section-heading :eyebrow="__('thanks.nextE')" :title="__('thanks.nextT')" />

        <div class="g g3" style="margin-top: 28px">
            @foreach (['one', 'two', 'three'] as $index => $step)
                <div class="card col" style="gap: 10px">
                    <span class="eyebrow">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <p class="t-h4" style="margin: 0">{{ __('thanks.step.'.$step.'T') }}</p>
                    <p class="t-small t-muted" style="margin: 0">{{ __('thanks.step.'.$step.'D') }}</p>
                </div>
            @endforeach
        </div>
    </section>

</x-layouts.public>
