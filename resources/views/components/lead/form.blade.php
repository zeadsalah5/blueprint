{{--
    The short quote form.

    It submits. The pipeline behind it is `SubmitLead`, which is the one way a
    lead is ever created — the wizard, the contact page and later the
    calculator all go through the same Action, so consent, attribution,
    assignment and the reference cannot drift apart between them.

    A plain POST, not Livewire, on purpose: the SEO rules require core content
    to work without JavaScript, and a quote request is the most core thing on
    this site. With the script disabled this form still validates and still
    redirects to the reference.

    `generate_lead` is deliberately absent from the markup: it fires off the
    `LeadReceived` event after the row commits (CLAUDE.md), not off a click.
--}}
@props([
    'heading' => null,
    'text' => null,
    'columns' => 1,
    'formKey' => 'quick',
    'submit' => null,
])

@php
    $chrome = app(\App\Support\SiteChrome::class);
    $services = $chrome->serviceOptions();
    $areas = $chrome->areaOptions();

    $honeypot = \App\Http\Requests\StoreLeadRequest::HONEYPOT;

    // Errors are scoped per form key, so a failed contact submission does not
    // light up the short form in the footer of the same page.
    $bag = 'lead_'.$formKey;
    $errors = $errors->getBag($bag === 'lead_quick' ? 'default' : $bag);
    $old = static fn (string $field) => old($field);
@endphp

<form
    class="{{ $columns === 2 ? 'g g2' : 'col' }}"
    style="gap: {{ $columns === 2 ? '20px' : '18px' }}"
    method="post"
    action="{{ lroute('leads.store') }}"
    novalidate
>
    @csrf
    <input type="hidden" name="form" value="{{ $formKey }}">

    @if ($heading)
        <h3 class="t-h3" @if ($columns === 2) style="grid-column: 1 / -1" @endif>{{ $heading }}</h3>
    @endif

    @if ($text)
        <p class="t-body" @if ($columns === 2) style="grid-column: 1 / -1" @endif>{{ $text }}</p>
    @endif

    @if ($errors->any())
        {{-- role=alert so a visitor using a screen reader is told the
             submission failed, rather than being left on a page that looks
             unchanged. The WhatsApp fallback the error copy calls for appears
             only once a number exists: offering a link to nowhere would be
             worse than offering nothing. --}}
        <div @if ($columns === 2) style="grid-column: 1 / -1" @endif role="alert">
            <x-ui.note>
                <strong>{{ __('qfErrT') }}</strong>
                {{ __('qfErrD') }}
                @if ($whatsapp = $chrome->whatsappHref())
                    <a href="{{ $whatsapp }}" rel="noopener" target="_blank">{{ __('qfErrWhats') }}</a>
                @endif
            </x-ui.note>
        </div>
    @endif

    <x-form.field name="{{ $formKey }}-name" :label="__('qfName')" :error="$errors->first('name')">
        <input class="inp" id="{{ $formKey }}-name" name="name" autocomplete="name" value="{{ $old('name') }}" required>
    </x-form.field>

    <x-form.field name="{{ $formKey }}-phone" :label="__('qfPhone')" :error="$errors->first('phone')">
        <x-form.phone-input name="phone" :id="$formKey.'-phone'" :value="$old('phone')" required />
    </x-form.field>

    @if ($formKey === 'contact')
        <x-form.field name="contact-email" :label="__('qfEmail')" :error="$errors->first('email')" optional>
            <input class="inp" id="contact-email" name="email" type="email" dir="ltr" autocomplete="email" maxlength="190" value="{{ $old('email') }}">
        </x-form.field>

        <x-form.field name="contact-subject" :label="__('contact.subject')" :error="$errors->first('subject')">
            <x-form.select name="subject" id="contact-subject" :options="collect(\App\Http\Requests\StoreLeadRequest::SUBJECTS)->mapWithKeys(fn (string $key): array => [$key => __('contact.subjects.'.$key)])->all()" :selected="$old('subject')" required />
        </x-form.field>

        <x-form.field name="contact-message" :label="__('contact.message')" :error="$errors->first('message')">
            <textarea class="inp" id="contact-message" name="message" rows="5" minlength="10" maxlength="1000" required>{{ $old('message') }}</textarea>
        </x-form.field>
    @endif

    @if ($services !== [] && $formKey !== 'contact')
        <x-form.field name="{{ $formKey }}-service" :label="__('qfSvc')" :error="$errors->first('service')" optional>
            <x-form.select name="service" :id="$formKey.'-service'" :options="$services" :selected="$old('service')" />
        </x-form.field>
    @endif

    @if ($areas !== [] && $formKey !== 'contact')
        <x-form.field name="{{ $formKey }}-area" :label="__('qfArea')" :error="$errors->first('area')" optional>
            <x-form.select name="area" :id="$formKey.'-area'" :options="$areas" :selected="$old('area')" />
        </x-form.field>
    @endif

    {{-- The field no person can see and every naive bot fills in. Not
         `type=hidden`: a bot reads the type too. Taken out of the tab order
         and hidden from screen readers so it never reaches a real visitor. --}}
    <div class="hp" aria-hidden="true">
        <label for="{{ $formKey }}-{{ $honeypot }}">{{ __('qfHpL') }}</label>
        <input id="{{ $formKey }}-{{ $honeypot }}" name="{{ $honeypot }}" type="text" tabindex="-1" autocomplete="off">
    </div>

    <div @if ($columns === 2) style="grid-column: 1 / -1" @endif class="col" style="gap: 14px">
        <label class="chk">
            <input type="checkbox" name="consent" value="1" @checked($old('consent')) required>
            <span class="t-caption">{{ __('qfConsent') }}</span>
        </label>
        <x-lead.privacy-link />
        @if ($consentError = $errors->first('consent'))
            <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $consentError }}</span>
        @endif

        <button type="submit" class="btn btn-primary" style="width: 100%" data-event="cta_quote">
            {{ $submit ?? __('ctaVisit') }} <x-ui.icon name="arrowR" size="sm" />
        </button>

        <p class="t-caption t-muted">{{ __('qfPriv') }}</p>
    </div>
</form>
