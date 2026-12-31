{{--
    An area as a card: cover image, level label, name, arrow.
--}}
@props([
    'area',
    'featured' => false,
])

<a href="{{ lroute('areas.show', $area->slug) }}" {{ $attributes->class('locc') }}>
    <x-ui.figure
        class="ph-flat"
        :variant="$area->placeholder"
        :image="$area->image"
        :ratio="$featured ? 1.2 : 2.4"
        :width="$featured ? 608 : 293"
        :phone="$featured ? '100vw' : '50vw'"
        :label="$featured ? null : false"
        :style="$featured ? 'flex: 1; min-height: 420px' : 'height: 150px'"
    />

    <div class="lb">
        <div>
            <span class="t-caption t-bold t-muted">{{ $area->levelLabel }}</span>
            <h3 class="{{ $featured ? 't-h3' : 't-h4' }}">{{ $area->name }}</h3>
        </div>
        <span @class(['arr', 'arr-sm' => ! $featured])><x-ui.icon name="arrowR" size="sm" /></span>
    </div>
</a>
