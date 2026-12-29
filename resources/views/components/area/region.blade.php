{{--
    One governorate band on the areas index: a featured first card and the rest
    of its coverage beside it.

    The region renders only when it has at least one active area — an area the
    company has not switched on has no page and must not be advertised (ADR 29).
--}}
@props([
    'region',
    'position' => 1,
    'tone' => 'canvas',
])

@if ($region->areas !== [])
    <section class="sec-m anchor{{ $tone === 'white' ? ' bg-white' : ($tone === 'sand' ? ' bg-sand' : '') }}"
             id="region-{{ $region->slug }}">
        <div class="wrap">
            <div class="reg-h">
                <div class="col" style="gap: 10px">
                    <span class="t-caption t-bold clay-text">
                        {{ str_pad((string) $position, 2, '0', STR_PAD_LEFT) }} — {{ __('areas.regE') }}
                    </span>
                    <h2 class="t-h1">{{ $region->name }}</h2>
                </div>
                @if ($region->intro)
                    <p class="t-lead" style="max-width: 460px">{{ $region->intro }}</p>
                @endif
            </div>

            <div class="g g12 reg-g" style="gap: 20px">
                @php($first = $region->first())

                @if ($first)
                    <x-area.card :area="$first" :featured="true" style="grid-column: span 6; grid-row: span 2" />
                @endif

                @foreach ($region->rest() as $area)
                    <x-area.card :area="$area" style="grid-column: span 3" />
                @endforeach
            </div>
        </div>
    </section>
@endif
