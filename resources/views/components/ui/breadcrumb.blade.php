{{--
    The breadcrumb. "Home" is always the first crumb and the last item is the
    current page, marked `aria-current` and not a link — the shape the
    BreadcrumbList JSON-LD in phase 04 reads from the same array.
--}}
@props([
    'items' => [],
])

<nav aria-label="{{ __('crumbLabel') }}">
    <ol class="crumb">
        <li><a href="{{ lroute('home') }}">{{ __('crumbHome') }}</a></li>

        @foreach ($items as $item)
            <li class="row" style="gap: 8px">
                <x-ui.icon name="chevR" size="sm" />
                @if (($item['url'] ?? null) && ! ($item['current'] ?? false))
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @else
                    <span aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
