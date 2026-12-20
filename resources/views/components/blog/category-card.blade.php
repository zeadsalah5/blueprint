{{--
    One topic tile on the blog home. The count is of published articles, so
    a tile never promises reading it cannot deliver.
--}}
@props(['category', 'current' => false])

<a href="{{ $category['url'] }}" @class(['bcat', 'is-on' => $current])>
    <span class="chipi chipi-plain">
        <x-ui.icon :name="$category['icon'] ?? 'file'" />
    </span>
    <h3 class="t-h4">{{ $category['name'] }}</h3>
    @if ($category['description'])
        <p class="t-small t-muted">{{ $category['description'] }}</p>
    @endif
    <span class="t-caption t-bold t-muted">{{ $category['count'] }} {{ __('blog.artsWord') }}</span>
</a>
