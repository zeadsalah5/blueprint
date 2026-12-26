{{--
    The price list, at /prices.

    The answer comes first, in one sentence, because that is what the search
    asked. The table is a real table for the same reason: it can be read,
    copied and quoted.
--}}
<x-layouts.public :seo="$seo" active="prices">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => __('prices.hE'), 'current' => true]]" />
    </section>

    <section class="wrap" style="padding-block: 40px 0">
        <div class="col" style="gap: 16px; max-width: 760px">
            <span class="eyebrow">{{ __('prices.hE') }}</span>
            <h1 class="t-h1">{{ __('prices.hT') }}</h1>
            <p class="t-lead">{{ $answer ?? __('prices.hD') }}</p>
            @if ($list->updatedOn)
                <p class="t-small t-muted" style="margin: 0; display: flex; gap: 6px; align-items: center">
                    <x-ui.icon name="clock" size="sm" />
                    <time datetime="{{ $list->updatedOn->toDateString() }}">{{ __('prices.updated', ['date' => $list->updatedOn->translatedFormat('j F Y')]) }}</time>
                </p>
            @endif
        </div>
        @if ($isPreview)
            <div style="margin-top: 20px"><x-ui.note>{{ __('calc.preview') }}</x-ui.note></div>
        @endif
    </section>

    <section class="wrap sec col" style="gap: 48px">
        @forelse ($list->sections as $section)
            <div class="col" style="gap: 16px">
                <h2 class="t-h3">{{ $section['name'] }}</h2>
                <div class="tblw" tabindex="0" role="region" aria-label="{{ $section['name'] }}">
                    <table class="atbl ptbl">
                        <caption>{{ __('prices.caption') }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('prices.service') }}</th>
                                <th scope="col">{{ __('prices.unit') }}</th>
                                @foreach ($list->levels as $level)
                                    <th scope="col">{{ $level }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($section['rows'] as $row)
                                <tr>
                                    <th scope="row">{{ $row['name'] }}</th>
                                    <td>{{ $row['unit'] }}</td>
                                    @foreach ($row['cells'] as $cell)
                                        <td>
                                            @if ($cell === null)
                                                <span class="t-muted">{{ __('prices.none') }}</span>
                                            @else
                                                <bdi dir="ltr">{{ $cell['min']->format(false) }}@unless ($cell['min']->equals($cell['max'])) – {{ $cell['max']->format(false) }}@endunless</bdi>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <x-ui.note>{{ __('prices.empty') }}</x-ui.note>
        @endforelse

        @if ($list->sections !== [])
            <p class="t-small t-muted" style="margin: 0">{{ __('calc.rangeNote') }}</p>
        @endif
        @if ($hasIndex)
            <p style="margin: 0"><a class="link" href="{{ lroute('price-index') }}">{{ __('prices.indexLink') }}</a></p>
        @endif
    </section>

    @if ($hasCalculator)
        <section class="sec-m bg-sand">
            <div class="wrap col" style="gap: 16px; align-items: flex-start">
                <h2 class="t-h2">{{ __('prices.calcT') }}</h2>
                <p class="t-lead" style="margin: 0">{{ __('prices.calcD') }}</p>
                <a href="{{ lroute('calculator') }}" class="btn btn-primary" data-event="cta_calculator">{{ __('prices.calcCta') }} <x-ui.icon name="arrowR" size="sm" /></a>
            </div>
        </section>
    @endif

    @if ($faqs !== [])
        <section class="sec">
            <div class="wrap g g12 t-stack" style="gap: 48px">
                <h2 class="t-h2" style="grid-column: span 4">{{ __('prices.faqT') }}</h2>
                <x-ui.faq :items="$faqs" style="grid-column: 6 / span 7" />
            </div>
        </section>
    @endif
</x-layouts.public>
