{{--
    Contact, from docs/design/pages-desktop-ar/Contact.html.

    Every card depends on something the owner entered. Nothing entered means no
    card, never a placeholder. The map is left out: there is no address yet, and
    a map is a third-party request on a page that works without one.
--}}
@php
    $cards = array_filter([
        $chrome->phoneHref() ? ['phone', 'phone', $company->primaryPhone(), $chrome->phoneHref(), 'click_phone'] : null,
        $chrome->whatsappHref() ? ['msg', 'whats', $company->whatsapp, $chrome->whatsappHref(), 'click_whatsapp'] : null,
        $chrome->emailHref() ? ['mail', 'email', $company->emails[0], $chrome->emailHref(), 'click_email'] : null,
    ]);
@endphp
<x-layouts.public :seo="$seo" active="contact">
    <section class="wrap sec" style="padding-top: 28px">
        <x-ui.breadcrumb :items="[['label' => __('contact.hE'), 'current' => true]]" />

        <div class="g g12 t-stack" style="gap: 48px; align-items: start; margin-top: 40px">
            <div class="col" style="grid-column: span 5; gap: 18px">
                <span class="eyebrow">{{ __('contact.hE') }}</span>
                <h1 class="t-h1">{{ __('contact.hT') }}</h1>
                @if ($text)<p class="t-lead">{{ $text }}</p>@endif

                @foreach ($cards as [$icon, $key, $value, $href, $event])
                    <a class="cc" href="{{ $href }}" data-event="{{ $event }}" @if ($key === 'whats') target="_blank" rel="noopener" @endif>
                        <x-ui.icon :name="$icon" />
                        <span class="col" style="gap: 4px">
                            <span class="t-caption t-muted">{{ __('contact.'.$key.'K') }}</span>
                            <b><bdi dir="ltr">{{ $value }}</bdi></b>
                            <span class="t-small t-muted">{{ __('contact.'.$key.'D') }}</span>
                        </span>
                    </a>
                @endforeach

                @if ($company->showsAddress())
                    <div class="cc">
                        <x-ui.icon name="pin" />
                        <span class="col" style="gap: 4px">
                            <span class="t-caption t-muted">{{ __('contact.addrK') }}</span>
                            <span>{{ collect([$company->address_line, $company->address_district, $company->address_city])->filter()->implode('، ') }}</span>
                        </span>
                    </div>
                @endif

                @if ($hours !== [])
                    <div class="cc">
                        <x-ui.icon name="clock" />
                        <span class="col" style="gap: 4px">
                            <span class="t-caption t-muted">{{ __('contact.hoursK') }}</span>
                            @foreach ($hours as $day => $range)
                                <span class="t-small">{{ __("days.{$day}") }} <bdi dir="ltr">{{ $range['opens'] }}–{{ $range['closes'] }}</bdi></span>
                            @endforeach
                        </span>
                    </div>
                @endif
            </div>

            <div class="card" id="form" style="grid-column: 7 / span 6; padding: 36px">
                <x-lead.form form-key="contact" :heading="__('contact.fT')" :submit="__('contact.send')" />
                <p class="t-small" style="margin: 24px 0 0"><span class="t-muted">{{ __('contact.quoteQ') }}</span> <a class="lnk" href="{{ lroute('quote') }}">{{ __('ctaQuote') }}</a></p>
            </div>
        </div>
    </section>
</x-layouts.public>
