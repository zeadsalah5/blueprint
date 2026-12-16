{{--
    A labelled form control with its error message.

    The label is always a real <label for>, never a placeholder: a placeholder
    disappears as soon as the field has content, which is exactly when a
    visitor filling a form on a phone needs it.
--}}
@props([
    'name',
    'label',
    'optional' => false,
    'error' => null,
    'hint' => null,
])

<div class="fld">
    <label class="lbl" for="{{ $name }}">
        {{ $label }}
        @if ($optional)<span class="opt">{{ __('serviceDetail.opt') }}</span>@endif
    </label>

    {{ $slot }}

    @if ($hint)<span class="hint">{{ $hint }}</span>@endif

    @if ($error)
        <span class="emsg" id="{{ $name }}-error">
            <x-ui.icon name="alert" size="sm" />{{ $error }}
        </span>
    @endif
</div>
