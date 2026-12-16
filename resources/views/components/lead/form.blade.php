{{--
    The short quote form.

    It does not submit yet. The lead pipeline — validation, storage, the
    `generate_lead` event after the row is committed, the thank-you page behind
    a signed token — is phase 04, and a form that posted to nothing would lose
    a real customer's details. So the fields are rendered, the markup and
    validation attributes are final, and the button carries its tracked CTA
    event while pointing at the full form.

    `generate_lead` is deliberately absent: it fires only after a lead is
    saved (CLAUDE.md), which cannot happen here.
--}}
@props([
    'heading' => null,
    'text' => null,
    'columns' => 1,
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $services = collect($chrome->services()->all())->map(fn ($service) => $service->name)->all();
    $areas = $chrome->areaNames();
@endphp

<form class="{{ $columns === 2 ? 'g g2' : 'col' }}" style="gap: {{ $columns === 2 ? '20px' : '18px' }}" novalidate>
    @if ($heading)
        <h3 class="t-h3" @if ($columns === 2) style="grid-column: 1 / -1" @endif>{{ $heading }}</h3>
    @endif

    @if ($text)
        <p class="t-body" @if ($columns === 2) style="grid-column: 1 / -1" @endif>{{ $text }}</p>
    @endif

    <x-form.field name="lead-name" :label="__('qfName')">
        <input class="inp" id="lead-name" name="name" autocomplete="name">
    </x-form.field>

    <x-form.field name="lead-phone" :label="__('qfPhone')">
        <x-form.phone-input name="lead-phone" />
    </x-form.field>

    @if ($services !== [])
        <x-form.field name="lead-service" :label="__('qfSvc')">
            <x-form.select name="lead-service" :options="$services" />
        </x-form.field>
    @endif

    @if ($areas !== [])
        <x-form.field name="lead-area" :label="__('qfArea')">
            <x-form.select name="lead-area" :options="$areas" />
        </x-form.field>
    @endif

    <div @if ($columns === 2) style="grid-column: 1 / -1" @endif class="col" style="gap: 14px">
        <a href="{{ lroute('home') }}#cta" class="btn btn-primary" style="width: 100%" data-event="cta_quote">
            {{ __('ctaVisit') }} <x-ui.icon name="arrowR" size="sm" />
        </a>
        <p class="t-caption t-muted">{{ __('qfPriv') }}</p>
    </div>
</form>
