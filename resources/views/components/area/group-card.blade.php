{{--
    A region on the homepage: its name, its line, how many areas, and each area
    as a pill linking to its page.
--}}
@props([
    'region',
])

<div class="area-c">
    <div class="between" style="align-items: flex-start; gap: 16px">
        <div>
            <h3 class="t-h3">{{ $region->name }}</h3>
            @if ($region->intro)<p class="t-small t-muted">{{ $region->intro }}</p>@endif
        </div>
        <span class="tag">{{ trans_choice('areas.areaCount', $region->count(), ['count' => $region->count()]) }}</span>
    </div>

    <ul class="row row-wrap" style="gap: 8px">
        @foreach ($region->areas as $area)
            <li>
                <a href="{{ lroute('areas.show', $area->slug) }}" class="pill">
                    <x-ui.icon name="pin" size="sm" />{{ $area->name }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
