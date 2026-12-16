{{--
    A native select with the design's chevron. Native on purpose: on a phone it
    opens the platform picker, which beats any custom listbox for both
    accessibility and INP.
--}}
@props([
    'name',
    'options' => [],
    'placeholder' => null,
])

<div class="sel-w">
    <select class="inp" id="{{ $name }}" name="{{ $name }}" {{ $attributes }}>
        <option value="">{{ $placeholder ?? __('qfPick') }}</option>
        @foreach ($options as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </select>
    <x-ui.icon name="chevD" size="sm" />
</div>
