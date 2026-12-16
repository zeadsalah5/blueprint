{{--
    The verified-figures strip.

    Rendered only when the owner has verified at least one figure. There is no
    "0 projects" state and no placeholder number: a stat with no value is
    hidden, never faked, so an empty list means the whole band is absent.
--}}
@props([
    'stats' => [],
])

@if ($stats !== [])
    <section class="sec-s bg-white" aria-labelledby="stats-heading">
        <div class="wrap g g12 t-stack" style="gap: 40px; align-items: center">
            <div style="grid-column: span 3; display: flex; flex-direction: column; gap: 12px">
                <span class="eyebrow" id="stats-heading">{{ __('home.metricsEyebrow') }}</span>
                <x-ui.note>{{ __('home.metricsNote') }}</x-ui.note>
            </div>

            <dl class="g g4 m-2" style="grid-column: 4 / span 9; gap: 0; margin: 0">
                @foreach ($stats as $stat)
                    <x-ui.stat :stat="$stat" />
                @endforeach
            </dl>
        </div>
    </section>
@endif
