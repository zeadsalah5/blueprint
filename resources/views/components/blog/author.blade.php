{{--
    The byline box. E-E-A-T is the reason it exists: a named engineer with
    stated experience is what separates this from scraped filler
    (blueprint section 5).
--}}
@props(['article'])

<div class="author">
    <span class="avatar">
        @if ($article->authorPortrait->url)
            <img src="{{ $article->authorPortrait->url }}" alt="{{ $article->authorName }}" width="64" height="64" loading="lazy" decoding="async">
        @else
            <x-ui.icon name="user" />
        @endif
    </span>

    <div class="col" style="gap: 8px">
        <span class="eyebrow">{{ __('article.authorT') }}</span>
        <p class="t-h4">@if ($article->authorUrl)<a href="{{ $article->authorUrl }}">{{ $article->authorName }}</a>@else{{ $article->authorName }}@endif</p>
        @if ($article->authorRole)<p class="t-small t-muted">{{ $article->authorRole }}</p>@endif
        @if ($article->authorBio)<p class="t-body t-small">{{ $article->authorBio }}</p>@endif

        @if ($article->authorCredentials !== [])
            <ul class="row row-wrap" style="gap: 8px">
                @foreach ($article->authorCredentials as $credential)
                    <li class="tag tag-line tag-xs">{{ $credential }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
