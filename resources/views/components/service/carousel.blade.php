{{--
    The related-services carousel.

    CSS scroll-snap, no carousel library: the brief forbids one, and the native
    behaviour is keyboard-accessible, works without JavaScript and costs
    nothing on the main thread. The two buttons only scroll the track by one
    page and are hidden from the accessibility tree's reading order — the track
    itself is a focusable scroll region.
--}}
@props([
    'services' => [],
])

@if ($services !== [])
    <div class="car" tabindex="0" role="group" aria-label="{{ __('related') }}" data-carousel>
        <div class="car-t">
            @foreach ($services as $service)
                <a href="{{ lroute('services.show', $service->slug) }}" class="sc">
                    <x-ui.figure :variant="$service->placeholder" :image="$service->image" :ratio="1.6" :label="false" />
                    <div class="row" style="gap: 12px; align-items: flex-start">
                        <span class="chipi chipi-sm"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
                        <div>
                            <h3 class="t-h4" style="font-size: 18px">{{ $service->name }}</h3>
                            @if ($service->summary)<p class="t-body t-small" style="margin-top: 4px">{{ $service->summary }}</p>@endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
@endif
