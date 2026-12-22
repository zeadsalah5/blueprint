{{--
    The closing call to action: the pitch on the left, a short quote form on
    the right.

    The form posts nowhere yet: phase 06 builds the lead pipeline. It is
    rendered unconditionally all the same, because the markup and the
    validation attributes are final and phase 06 only has to wire them up
    (see x-lead.form). Note what that means while this page is public — a
    visitor can type a real phone number into it and lose it. That trade-off
    is recorded in docs/project-audit.md §5.1 and is phase 06's to close; it
    is not gated here, whatever an earlier version of this comment claimed.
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
