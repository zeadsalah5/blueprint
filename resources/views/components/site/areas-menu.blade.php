{{--
    The areas dropdown, grouped by governorate — the same grouping the areas
    index uses, so a visitor sees one mental model of the coverage.
--}}
@props([
    'regions' => [],
])

<div class="dd dd-areas" role="menu" hidden data-dropdown-panel>
    @foreach ($regions as $region)
        <div>
            <div class="t-caption t-bold t-muted" style="margin-bottom: 10px">{{ $region->name }}</div>
            @foreach (array_slice($region->areas, 0, 6) as $area)
                <a href="{{ lroute('areas.show', $area->slug) }}" role="menuitem"
                   style="display: block; padding: 6px 0; font-size: 15px; text-decoration: none">{{ $area->name }}</a>
            @endforeach
        </div>
    @endforeach

    <div style="grid-column: 1 / -1; padding-top: 14px; border-top: 1px solid var(--color-border)">
        <a class="lnk" href="{{ lroute('areas.index') }}">
            {{ __('allAreas') }} <x-ui.icon name="arrowR" size="sm" />
        </a>
    </div>
</div>
