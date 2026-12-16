{{--
    The services dropdown: every published service with its one-line summary.

    Rendered in the markup, not fetched on hover — it is navigation, so it has
    to exist for a crawler and for a visitor with no JavaScript. The script
    only toggles `hidden`.
--}}
@props([
    'services' => [],
])

<div class="dd mega" role="menu" hidden data-dropdown-panel>
    @foreach ($services as $service)
        <a class="mi" href="{{ lroute('services.show', $service->slug) }}" role="menuitem">
            <span class="chipi"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
            <span>
                <b>{{ $service->name }}</b>
                @if ($service->summary)<span>{{ $service->summary }}</span>@endif
            </span>
        </a>
    @endforeach

    <div class="dd-foot">
        <span class="t-muted">{{ __('needHelp') }}</span>
        <a class="lnk" href="{{ lroute('services.index') }}">
            {{ __('allServices') }} <x-ui.icon name="arrowR" size="sm" />
        </a>
    </div>
</div>
