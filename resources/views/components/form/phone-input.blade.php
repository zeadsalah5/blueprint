{{--
    The Egyptian mobile field.

    Always `dir="ltr"`, even on an Arabic page: a phone number read
    right-to-left is a different number. `inputmode="tel"` brings up the phone
    keypad, and the pattern is the real Egyptian mobile shape so the browser
    can tell the visitor before the server has to.
--}}
{{--
    `id` is separate from `name` because a page can carry two of these — the
    short form in the CTA band and another in a footer — and they need
    distinct ids for their labels while posting the same field name. Tying the
    two together once meant the phone arrived as `quick-phone` and validation
    on `phone` never saw it.
--}}
@props([
    'name' => 'phone',
    'id' => null,
    'value' => null,
])

@php $fieldId = $id ?? $name; @endphp

<input
    {{ $attributes->class('inp') }}
    id="{{ $fieldId }}"
    name="{{ $name }}"
    type="tel"
    inputmode="tel"
    dir="ltr"
    autocomplete="tel"
    pattern="01[0125][0-9]{8}"
    maxlength="11"
    placeholder="{{ __('phPhone') }}"
    value="{{ $value }}"
    aria-describedby="{{ $fieldId }}-error"
>
