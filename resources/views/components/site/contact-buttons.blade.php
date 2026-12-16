{{--
    WhatsApp and call, side by side. Each button exists only when the owner has
    entered that number: a dead `tel:` is worse than no button.

    Both fire their dataLayer event on click. `generate_lead` is deliberately
    not one of them — that fires only after a lead is saved (CLAUDE.md).
--}}
@props([
    'variant' => 'quiet',
    'size' => null,
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $class = 'btn btn-'.$variant.($size === 'sm' ? ' btn-sm' : '');
@endphp

@if ($chrome->whatsappHref() || $chrome->phoneHref())
    <div class="row row-wrap m-col" style="gap: 10px">
        @if ($chrome->whatsappHref())
            <a href="{{ $chrome->whatsappHref() }}" class="{{ $class }}" data-event="click_whatsapp" rel="noopener" target="_blank">
                <x-ui.icon name="msg" size="sm" />{{ __('ctaWa') }}
            </a>
        @endif

        @if ($chrome->phoneHref())
            <a href="{{ $chrome->phoneHref() }}" class="{{ $class }}" data-event="click_phone">
                <x-ui.icon name="phone" size="sm" />{{ __('ctaCall') }}
            </a>
        @endif
    </div>
@endif
