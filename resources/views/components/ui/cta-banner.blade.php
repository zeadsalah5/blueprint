{{--
    The closing call to action: the pitch on the left, a short quote form on
    the right. The form posts nowhere yet — phase 04 builds the lead pipeline —
    so it is rendered only when a destination exists.
--}}
@props([
    'eyebrow' => null,
    'title' => null,
    'text' => null,
])

<section class="cta-f" id="cta">
    <div class="wrap">
        <div class="cta-box">
            <div class="cta-l">
                <div class="cta-mk" aria-hidden="true">
                    <x-site.monogram :size="360" stroke="0.7" />
                </div>

                @if ($eyebrow)<span class="eyebrow">{{ $eyebrow }}</span>@endif
                @if ($title)<h2 class="t-h1" style="max-width: 520px">{{ $title }}</h2>@endif
                @if ($text)<p class="t-lead" style="max-width: 460px">{{ $text }}</p>@endif

                <div class="col" style="gap: 12px; margin-top: auto; padding-top: 24px">
                    <span class="t-caption t-bold" style="color: var(--color-on-dark-clay)">{{ __('home.ctaOr') }}</span>
                    <x-site.contact-buttons variant="ghost" />
                </div>
            </div>

            <div class="cta-r">
                <x-lead.form :heading="__('home.ctaForm')" />
            </div>
        </div>
    </div>
</section>
