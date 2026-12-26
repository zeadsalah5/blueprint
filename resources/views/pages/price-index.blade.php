{{-- The price index: one sentence first, then the table it comes from, the year behind it, and how it is worked out. --}}
@php use Finishing\Pricing\Support\TrendChart; @endphp
<x-layouts.public :seo="$seo" active="prices">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => __('index.hE'), 'current' => true]]" />
    </section>

    <section class="wrap" style="padding-block: 40px 0">
        <div class="col" style="gap: 16px; max-width: 760px">
            <span class="eyebrow">{{ __('index.hE') }}</span>
            <h1 class="t-h1">{{ __('index.hT') }}</h1>
            <p class="t-lead">{{ $answer }}</p>
            <p class="t-small t-muted" style="margin: 0; display: flex; gap: 6px; align-items: center">
                <x-ui.icon name="clock" size="sm" />
                <time datetime="{{ $index->month->format('Y-m') }}">{{ __('index.month', ['month' => $index->month->translatedFormat('F Y')]) }}</time>
            </p>
        </div>
        @if ($isPreview)
            <div style="margin-top: 20px"><x-ui.note>{{ __('index.preview') }}</x-ui.note></div>
        @endif
    </section>

    <section class="wrap sec col" style="gap: 48px">
        <div class="col" style="gap: 16px">
            <h2 class="t-h3">{{ __('index.tableT') }}</h2>
            <div class="tblw" tabindex="0" role="region" aria-label="{{ __('index.tableT') }}">
                <table class="atbl ptbl">
                    <caption>{{ __('index.caption') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('index.area') }}</th>
                            @foreach ($index->levels as $level)<th scope="col">{{ $level }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($index->rows as $row)
                            <tr>
                                <th scope="row">{{ $row['name'] ?? __('index.everywhere') }}</th>
                                @foreach ($row['cells'] as $cell)
                                    <td>
                                        @if ($cell === null)
                                            <span class="t-muted">{{ __('index.few') }}</span>
                                        @else
                                            <bdi dir="ltr">{{ $cell['price']->format(false) }}</bdi>
                                            <span class="t-small t-muted" style="display: block">{{ $cell['from'] === null ? trans_choice('index.offers', $cell['offers'], ['count' => $cell['offers']]) : __('index.from', ['area' => $cell['from']]) }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($chart)
            <figure class="col pidx" style="gap: 12px; margin: 0">
                <figcaption class="col" style="gap: 8px">
                    <h2 class="t-h3">{{ __('index.trendT') }}</h2>
                    <ul class="pidx-key">
                        @foreach ($chart['lines'] as $line)<li><span class="pidx-swatch pidx-{{ $line['slot'] }}" aria-hidden="true"></span>{{ $line['name'] }}</li>@endforeach
                    </ul>
                </figcaption>
                <svg viewBox="0 0 {{ TrendChart::WIDTH }} {{ TrendChart::HEIGHT }}" role="img" aria-label="{{ __('index.trendAlt') }}">
                    @foreach ($chart['ticks'] as $tick)
                        <line class="pidx-grid" x1="50" x2="348" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" />
                        <text x="44" y="{{ $tick['y'] + 3.5 }}" text-anchor="end" direction="ltr">{{ $tick['label'] }}</text>
                    @endforeach
                    @foreach ($chart['months'] as $i => $at)
                        <text x="{{ $at['x'] }}" y="208" text-anchor="{{ $i === 0 ? 'start' : 'end' }}" direction="ltr">{{ $at['month']->translatedFormat('F Y') }}</text>
                    @endforeach
                    @foreach ($chart['lines'] as $line)
                        <g class="pidx-{{ $line['slot'] }}">
                            <path d="{{ $line['path'] }}" />
                            @foreach ($line['dots'] as $dot)
                                <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="4"><title>{{ $line['name'] }}، {{ $dot['month']->translatedFormat('F Y') }}: {{ $dot['price']->format() }}</title></circle>
                            @endforeach
                        </g>
                    @endforeach
                </svg>
                <details>
                    <summary>{{ __('index.trendTable') }}</summary>
                    <div class="tblw" tabindex="0" role="region" aria-label="{{ __('index.trendT') }}">
                        <table class="atbl">
                            <thead><tr><th scope="col">{{ __('index.monthCol') }}</th><th scope="col">{{ __('index.level') }}</th><th scope="col">{{ __('index.price') }}</th></tr></thead>
                            <tbody>
                                @foreach ($chart['lines'] as $line)
                                    @foreach ($line['dots'] as $dot)
                                        <tr><td>{{ $dot['month']->translatedFormat('F Y') }}</td><td>{{ $line['name'] }}</td><td>{{ $dot['price']->format() }}</td></tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </figure>
        @endif

        <div class="col" style="gap: 12px; max-width: 760px">
            <h2 class="t-h3">{{ __('index.methodT') }}</h2>
            <ul class="col" style="gap: 8px; padding-inline-start: 20px; list-style: disc">
                @foreach (['source', 'window', 'outliers', 'minimum', 'tax'] as $rule)<li>{{ __('index.method.'.$rule) }}</li>@endforeach
            </ul>
            <p class="t-small t-muted" style="margin: 0">{{ __('index.notQuote') }}</p>
        </div>

        @unless ($isPreview)
            <details style="max-width: 760px">
                <summary>{{ __('index.embedT') }}</summary>
                <p class="t-small t-muted">{{ __('index.embedD') }}</p>
                <pre class="pidx-code" dir="ltr" tabindex="0"><code>&lt;iframe src="{{ lroute('price-index.embed') }}" title="{{ __('index.hT') }}" width="100%" height="340" style="border:0" loading="lazy"&gt;&lt;/iframe&gt;</code></pre>
            </details>
        @endunless
    </section>

    <section class="sec-m bg-sand">
        <div class="wrap col" style="gap: 16px; align-items: flex-start">
            <h2 class="t-h2">{{ __('index.ctaT') }}</h2>
            <p class="t-lead" style="margin: 0">{{ __('index.ctaD') }}</p>
            <a href="{{ lroute('quote') }}" class="btn btn-primary" data-event="cta_quote">{{ __('index.cta') }} <x-ui.icon name="arrowR" size="sm" /></a>
        </div>
    </section>
</x-layouts.public>
