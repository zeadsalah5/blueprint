{{--
    A native select with the design's chevron. Native on purpose: on a phone it
    opens the platform picker, which beats any custom listbox for both
    accessibility and INP.
--}}
@props([
    'name',
    'options' => [],
    'placeholder' => null,
    'selected' => null,
    'id' => null,
])

@php
    // A list means the label is also the value, which is right for a filter
    // the visitor reads back. A `key => label` map means the key is the value,
    // which is what a form posting a slug needs. Supporting both keeps the
    // display-only callers from having to build a redundant map.
    $isMap = $options !== [] && ! array_is_list($options);
    $fieldId = $id ?? $name;
@endphp

<div class="sel-w">
    <select class="inp" id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes }}>
        <option value="">{{ $placeholder ?? __('qfPick') }}</option>
        @foreach ($options as $key => $label)
            @php $value = $isMap ? $key : $label; @endphp
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-ui.icon name="chevD" size="sm" />
</div>
