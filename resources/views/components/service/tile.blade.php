{{--
    A service as a bordered tile with an icon and no image — the shape the
    renovation band and the "where to start" row use.
--}}
@props([
    'service',
])

<a href="{{ lroute('services.show', $service->slug) }}" {{ $attributes->class('sct') }}>
    <span class="chipi"><x-ui.icon :name="$service->icon ?? 'wrench'" /></span>
    <h3 class="t-h4">{{ $service->name }}</h3>
    @if ($service->summary)<p class="t-body t-small" style="flex: 1">{{ $service->summary }}</p>@endif
    <span class="lnk" style="align-self: flex-start; font-size: 14px">
        {{ __('services.explore') }} <x-ui.icon name="arrowR" size="sm" />
    </span>
</a>
