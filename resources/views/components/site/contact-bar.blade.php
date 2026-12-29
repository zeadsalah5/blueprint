{{--
    The sticky Call / WhatsApp / Quote bar below 760px.

    It is `position: sticky` inside the normal flow rather than fixed, so it
    cannot cover the end of the page — a fixed bar hides the footer's last row
    on a short screen.

    The bar renders only if there is at least one real way to make contact.
--}}
@php
    $chrome = app(\App\Support\SiteChrome::class);
@endphp

@if ($chrome->phoneHref() || $chrome->whatsappHref())
    <nav class="fab" aria-label="{{ __('fContact') }}">
        @if ($chrome->phoneHref())
            <a href="{{ $chrome->phoneHref() }}" data-event="click_phone">
                <x-ui.icon name="phone" size="sm" />{{ __('ctaCall') }}
            </a>
        @endif

        @if ($chrome->whatsappHref())
            <a href="{{ $chrome->whatsappHref() }}" data-event="click_whatsapp" rel="noopener" target="_blank" aria-label="{{ __('ctaWa') }}">
                <x-ui.icon name="msg" size="sm" />{{ __('contact.whatsK') }}
            </a>
        @endif

        <a class="is-primary" href="{{ lroute('quote') }}" data-event="cta_quote">{{ __('ctaQuote') }}</a>
    </nav>
@endif
