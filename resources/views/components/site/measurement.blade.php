{{--
    Google Tag Manager, and the conversion waiting to be announced.

    Renders nothing at all while no container id is configured: no snippet, no
    dataLayer seed, no third-party request. A tag pointing nowhere is worse
    than no tag because it reads as configured — the same rule the sticky
    contact bar follows about a phone number nobody entered.

    The conversion push comes before the container loads, which is the point of
    a dataLayer: GTM reads what is already in the array when it starts, so the
    event cannot be missed by a slow script.

    `generate_lead` is flashed by a listener on the LeadReceived domain event,
    so it is on the page only when a lead actually committed — never on a
    click, and never twice, because a flash lasts one request.
--}}
@php
    $settings = app(\Finishing\Analytics\Settings\AnalyticsSettings::class);
    $container = trim((string) $settings->gtm_container_id);
    $conversion = \Finishing\Analytics\Support\Conversion::pending();
@endphp

@if ($container !== '')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        window.dataLayer = window.dataLayer || [];
        @if ($conversion)
            window.dataLayer.push(@json($conversion));
        @endif
    </script>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function (w, d, s, l, i) {
            w[l] = w[l] || []; w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
            var f = d.getElementsByTagName(s)[0], j = d.createElement(s), dl = l != 'dataLayer' ? '&l=' + l : '';
            j.async = true; j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
            f.parentNode.insertBefore(j, f);
        })(window, document, 'script', 'dataLayer', @js($container));
    </script>
@endif
