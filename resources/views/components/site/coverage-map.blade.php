{{--
    The areas index's illustrative map: the abstract sketch with one label per
    region sitting on top of it.

    The boards draw `.amap` and its `.zone` labels but ship no CSS for either —
    the rules are missing from every stylesheet in docs/design — so both are
    built here from the homepage's `.map` and the `.pill` treatment, and the
    difference is listed in docs/phases/03.
--}}
@props([
    'regions' => [],
])

@php
    // Three slots across the sketch, matching the three painted zones.
    $slots = [['12%', '48%'], ['46%', '42%'], ['74%', '36%']];
@endphp

<div class="amap">
    <x-site.coverage-sketch variant="areas" />

    @foreach (array_slice($regions, 0, 3) as $index => $region)
        <a
            href="#region-{{ $region->slug }}"
            class="zone"
            style="inset-inline-start: {{ $slots[$index][0] }}; top: {{ $slots[$index][1] }}"
        >
            <b>{{ $region->name }}</b>
            <span>{{ trans_choice('areas.areaCount', $region->count(), ['count' => $region->count()]) }}</span>
        </a>
    @endforeach

    <span class="ph-tag"><x-ui.icon name="map" size="sm" />{{ __('areas.mapNote') }}</span>
</div>
