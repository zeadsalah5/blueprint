{{--
    The sticky in-page navigation. It only ever lists sections that render, so
    a link cannot scroll to an empty anchor; the page builds that list, not
    this component.
--}}
@props([
    'label',
    'items' => [],
])

@if (count($items) > 1)
    <nav class="subnav" aria-label="{{ $label }}" data-subnav>
        <div class="wrap subnav-in">
            @foreach ($items as $item)
                <a class="sn" href="#{{ $item['id'] }}" data-subnav-link>
                    {{ $item['label'] }}
                    @if (($item['count'] ?? null) !== null)
                        <span class="cnt">{{ $item['count'] }}</span>
                    @endif
                </a>
            @endforeach
            {{ $trailing ?? '' }}
        </div>
    </nav>
@endif
