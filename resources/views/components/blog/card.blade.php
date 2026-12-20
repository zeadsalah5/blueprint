{{--
    An article card: the blog grid, the related band, a service page's
    reading list. `wide` is the horizontal variant the category page opens
    with.
--}}
@props(['article', 'variant' => 'grid'])

<a href="{{ $article->url }}" @class(['ac', 'ac-h' => $variant === 'wide'])>
    <x-ui.figure
        :image="$article->image"
        :variant="$article->placeholder"
        :ratio="1.6"
        style="{{ $variant === 'wide' ? '' : 'height: 240px' }}"
    />

    <div class="col" style="gap: 10px">
        <span class="ac-cat">{{ $article->categoryName }}</span>
        <h3 class="{{ $variant === 'wide' ? 't-h3' : 't-h4' }}">{{ $article->title }}</h3>
        @if ($article->excerpt)
            <p class="t-body t-small t-muted">{{ $article->excerpt }}</p>
        @endif
        <p class="ac-meta">
            @if ($article->publishedOn)
                <span><x-ui.icon name="cal" size="sm" />{{ $article->publishedOn }}</span>
            @endif
            @if ($article->readingMinutes > 0)
                <span><x-ui.icon name="clock" size="sm" />{{ __('article.min', ['n' => $article->readingMinutes]) }}</span>
            @endif
            @if ($article->authorName)
                <span><x-ui.icon name="user" size="sm" />{{ $article->authorName }}</span>
            @endif
        </p>
    </div>
</a>
