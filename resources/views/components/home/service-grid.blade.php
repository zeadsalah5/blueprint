{{--
    The homepage's nine-slot service composition.

    The shapes are fixed by the design — hero, tall, three compact, two
    text-only, one dark, one wide — and the services fill them in order, so the
    page reads the same whether the catalogue has three services or nine. A
    missing slot simply does not render; the grid does not reflow into
    something the design never approved.
--}}
@props([
    'services' => [],
])

@php
    // slot => [variant, column span]
    $slots = [
        ['feature', 'span 7'],
        ['tall', 'span 5'],
        ['compact', 'span 4'],
        ['compact', 'span 4'],
        ['compact', 'span 4'],
        ['text', 'span 3'],
        ['text', 'span 3'],
        ['dark', 'span 6'],
        ['wide', 'span 12'],
    ];
@endphp

@if ($services !== [])
    <div class="g g12 svc-grid">
        @foreach ($services as $index => $service)
            @if (isset($slots[$index]))
                <x-service.card
                    :service="$service"
                    :variant="$slots[$index][0]"
                    :number="$index + 1"
                    :style="'grid-column: '.$slots[$index][1]"
                />
            @endif
        @endforeach
    </div>
@endif
