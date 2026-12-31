{{--
    A service card in any of the design's six shapes.

    One component rather than six files: the shapes share their content — icon,
    name, summary, link — and differ only in how the image and the body are
    arranged, so splitting them would have meant six copies of the same three
    fields and six places to forget the tracked link.

    `standard` is the phase-02 column default and draws the compact card.
--}}
@props([
    'service',
    'variant' => 'compact',
    'number' => null,
])

@php
    $href = lroute('services.show', $service->slug);
    $shape = $variant === 'standard' ? 'compact' : $variant;
    $index = $number === null ? null : str_pad((string) $number, 2, '0', STR_PAD_LEFT);
@endphp

@if ($shape === 'text')
    <a href="{{ $href }}" {{ $attributes->class('svc-text') }}>
        <div class="row" style="justify-content: space-between">
            <span class="chipi chipi-white"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
            @if ($index)<span class="t-caption t-bold t-muted">{{ $index }}</span>@endif
        </div>
        <h3 class="t-h4">{{ $service->name }}</h3>
        @if ($service->summary)<p class="t-body t-small" style="flex: 1">{{ $service->summary }}</p>@endif
        <span class="lnk" style="align-self: flex-start">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
    </a>

@elseif ($shape === 'dark')
    <a href="{{ $href }}" {{ $attributes->class('svc-dark zoom') }}>
        <x-ui.figure class="ph-flat" :variant="$service->placeholder" :image="$service->image" :ratio="1" width="304" />
        <div class="svc-b" style="padding: 32px; justify-content: flex-end">
            <span class="chipi chipi-dark"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
            <h3 class="t-h3">{{ $service->name }}</h3>
            @if ($service->summary)<p class="t-body t-small">{{ $service->summary }}</p>@endif
            <span class="lnk" style="align-self: flex-start">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
        </div>
    </a>

@elseif ($shape === 'wide')
    <a href="{{ $href }}" {{ $attributes->class('card zoom svc-wide') }}>
        <x-ui.figure class="ph-flat" :variant="$service->placeholder" :image="$service->image" :ratio="2.2" width="320" />
        <div class="svc-b" style="padding: 32px; flex-direction: row; align-items: center; gap: 32px; flex-wrap: wrap">
            <span class="chipi"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
            <div style="flex: 1; min-width: 240px">
                <h3 class="t-h3">{{ $service->name }}</h3>
                @if ($service->summary)<p class="t-body t-small" style="margin-top: 6px">{{ $service->summary }}</p>@endif
            </div>
            <span class="btn btn-secondary btn-sm">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
        </div>
    </a>

@elseif ($shape === 'feature')
    <a href="{{ $href }}" {{ $attributes->class('card zoom svc-hero') }}>
        <x-ui.figure
            class="ph-flat"
            :variant="$service->placeholder"
            :image="$service->image"
            :ratio="1.8"
            width="712"
            :badge="$service->isFeatured ? __('home.featured') : null"
        />
        <div class="svc-b">
            <div class="row" style="gap: 14px">
                <span class="chipi"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
                <h3 class="t-h3">{{ $service->name }}</h3>
            </div>
            @if ($service->summary)<p class="t-body">{{ $service->summary }}</p>@endif
            <span class="lnk" style="align-self: flex-start">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
        </div>
    </a>

@elseif ($shape === 'tall')
    <a href="{{ $href }}" {{ $attributes->class('card zoom svc-tall') }}>
        <x-ui.figure class="ph-flat" :variant="$service->placeholder" :image="$service->image" :ratio="1.1" width="502" />
        <div class="svc-b">
            <div class="row" style="gap: 14px">
                <span class="chipi"><x-ui.icon :name="$service->icon ?? 'layers'" /></span>
                <h3 class="t-h3">{{ $service->name }}</h3>
            </div>
            @if ($service->summary)<p class="t-body">{{ $service->summary }}</p>@endif
            <span class="lnk" style="align-self: flex-start">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
        </div>
    </a>

@else
    <a href="{{ $href }}" {{ $attributes->class('card zoom svc-compact') }}>
        <x-ui.figure class="ph-flat" :variant="$service->placeholder" :image="$service->image" :ratio="1.9" width="396" phone="112px" />
        <div class="svc-b">
            @if ($index)<span class="t-caption t-bold t-muted">{{ $index }}</span>@endif
            <h3 class="t-h4">{{ $service->name }}</h3>
            @if ($service->summary)<p class="t-body t-small">{{ $service->summary }}</p>@endif
            <span class="lnk" style="align-self: flex-start">{{ __('discover') }} <x-ui.icon name="arrowR" size="sm" /></span>
        </div>
    </a>
@endif
