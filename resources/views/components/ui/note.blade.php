{{--
    The dashed "this is sample content" note the boards put beside anything an
    editor has not replaced yet. It says so plainly rather than letting
    placeholder text read as fact.
--}}
<p {{ $attributes->class('note') }}>
    <x-ui.icon name="info" size="sm" />
    {{ $slot }}
</p>
