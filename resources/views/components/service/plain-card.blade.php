{{--
    The services index's own card: image above, name and line below, arrow or
    link depending on the band it sits in. Separate from `x-service.card`
    because that one is the homepage's composition and carries its own frame
    and padding; this is the bare editorial card the index bands use.
--}}
@props([
    'service',
    'ratio' => 1.3,
    'tone' => 'light',
    'arrow' => true,
])

<a href="{{ lroute('services.show', $service->slug) }}" {{ $attributes->class('sc') }}
   @if ($tone === 'dark') style="color: var(--color-canvas)" @endif>
    <x-ui.figure :variant="$service->placeholder" :image="$service->image" :ratio="$ratio" width="400" />

    <div class="between" style="align-items: flex-start; gap: 12px">
        <div>
            <h3 class="t-h4">{{ $service->name }}</h3>
            @if ($service->summary)<p class="t-body t-small" style="margin-top: 4px">{{ $service->summary }}</p>@endif
        </div>

        @if ($arrow)
            <span class="arr"><x-ui.icon name="arrowR" size="sm" /></span>
        @endif
    </div>

    @unless ($arrow)
        <span class="lnk" style="align-self: flex-start; font-size: 14px">
            {{ __('services.explore') }} <x-ui.icon name="arrowR" size="sm" />
        </span>
    @endunless
</a>
