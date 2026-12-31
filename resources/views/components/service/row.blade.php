{{--
    A service as a dense row: thumbnail, name, line, arrow. Used where a
    category has more services than a grid reads well with.
--}}
@props([
    'service',
    'icon' => false,
])

<a href="{{ lroute('services.show', $service->slug) }}" @class(['svr', 'svr-icon' => $icon])>
    @if ($icon)
        <span class="chipi"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
    @else
        <x-ui.figure :variant="$service->placeholder" :image="$service->image" :ratio="1.4" width="132" phone="84px" />
    @endif

    <div>
        <div class="row row-wrap" style="gap: 10px">
            <h3 class="t-h4" style="font-size: 17px">{{ $service->name }}</h3>
            @if ($service->hasLocalPage)
                <span class="tag tag-green tag-xs">{{ __('areaDetail.localPage') }}</span>
            @endif
            @if ($service->onRequest)
                <span class="tag tag-xs">{{ __('areaDetail.onReq') }}</span>
            @endif
        </div>
        @if ($service->summary)<p class="t-body t-small" style="margin-top: 2px">{{ $service->summary }}</p>@endif
    </div>

    <span @class(['arr', 'arr-sm' => $icon])><x-ui.icon name="arrowR" size="sm" /></span>
</a>
