{{--
    The table of contents, built on the server from the body's h2 and h3
    blocks. The list is complete HTML before any script runs; the script
    only adds the "you are here" highlight as the reader scrolls.
--}}
@props(['headings', 'id' => 'toc'])

<nav aria-labelledby="{{ $id }}-title" {{ $attributes }}>
    <p id="{{ $id }}-title" class="eyebrow" style="margin-bottom: 14px">{{ __('article.inArt') }}</p>
    <div class="toc" data-toc>
        @foreach ($headings as $heading)
            <a href="#{{ $heading['id'] }}" @class(['sub' => $heading['level'] === 3])>{{ $heading['text'] }}</a>
        @endforeach
    </div>
</nav>
