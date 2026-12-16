{{--
    "We also work nearby": the rest of the same governorate.

    Siblings, not a radius. The areas carry coordinates, but a distance query
    needs a vendor-specific spatial function, which the portability rule
    forbids (ADR 25) — and the design shows a sibling list anyway.
--}}
@props([
    'areas' => [],
])

@if ($areas !== [])
    <div class="g g3" style="gap: 12px">
        @foreach ($areas as $area)
            <a href="{{ lroute('areas.show', $area->slug) }}" class="locr">
                <span class="row" style="gap: 12px">
                    <span style="color: var(--color-brand)"><x-ui.icon name="pin" /></span>
                    <span>
                        <b style="display: block">{{ $area->name }}</b>
                        <span class="t-caption t-muted">{{ $area->regionName }} · {{ $area->levelLabel }}</span>
                    </span>
                </span>
                <x-ui.icon name="chevR" size="sm" />
            </a>
        @endforeach
    </div>
@endif
