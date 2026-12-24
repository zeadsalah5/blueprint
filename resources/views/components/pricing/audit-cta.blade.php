{{--
    A WhatsApp button for one audit. app.js reads the data attributes: it marks
    the click on the audit and tells the ad platforms, without delaying the link.
--}}
@props(['audit', 'href', 'type', 'variant' => 'primary'])

<a {{ $attributes->class(['btn', 'btn-'.$variant, 'aud-cta']) }} href="{{ $href }}" target="_blank" rel="noopener"
    data-audit-cta="{{ $type }}" data-audit-code="{{ $audit->audit_code }}" data-lead-tier="{{ $audit->lead_tier->value }}"
    data-value="{{ $audit->trackingValue() }}" data-track="{{ route('api.quote-audits.track-whatsapp', $audit, false) }}">
    <x-ui.icon name="msg" size="sm" /><span>{{ $slot }}</span>
</a>
