{{--
    The Egyptian mobile field.

    Always `dir="ltr"`, even on an Arabic page: a phone number read
    right-to-left is a different number. `inputmode="tel"` brings up the phone
    keypad, and the pattern is the real Egyptian mobile shape so the browser
    can tell the visitor before the server has to.
--}}
@props([
    'name' => 'phone',
    'value' => null,
])

<input
    {{ $attributes->class('inp') }}
    id="{{ $name }}"
    name="{{ $name }}"
    type="tel"
    inputmode="tel"
    dir="ltr"
    autocomplete="tel"
    pattern="01[0125][0-9]{8}"
    maxlength="11"
    placeholder="{{ __('phPhone') }}"
    value="{{ $value }}"
    aria-describedby="{{ $name }}-error"
>
