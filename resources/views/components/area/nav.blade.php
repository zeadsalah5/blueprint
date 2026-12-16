{{--
    The sticky region switcher on the areas index. One anchor per region, with
    the number of areas in it — a count that comes from the same list the band
    below renders, so the two can never disagree.
--}}
@props([
    'regions' => [],
])

<x-ui.sub-nav
    :label="__('areas.regE')"
    :items="collect($regions)->map(fn ($region) => [
        'id' => 'region-'.$region->slug,
        'label' => $region->name,
        'count' => $region->count(),
    ])->all()"
/>
