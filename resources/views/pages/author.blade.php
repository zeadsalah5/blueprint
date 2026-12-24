{{-- Who signs the articles, and what they have written. --}}
<x-layouts.public :seo="$seo" active="blog">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => __('blog.hE'), 'url' => lroute('blog.index')], ['label' => $name, 'current' => true]]" />

        <div class="author" style="margin-top: 40px">
            <span class="avatar">
                @if ($portrait->url)
                    <img src="{{ $portrait->url }}" alt="{{ $name }}" width="64" height="64" decoding="async">
                @else
                    <x-ui.icon name="user" />
                @endif
            </span>
            <div class="col" style="gap: 12px; max-width: 680px">
                <span class="eyebrow">{{ __('article.authorT') }}</span>
                <h1 class="t-h1">{{ $name }}</h1>
                @if ($author->role)<p class="t-body t-muted" style="margin: 0">{{ $author->role }}</p>@endif
                @if ($author->bio)<p class="t-lead">{{ $author->bio }}</p>@endif
                @if ($author->credentialList() !== [])
                    <ul class="row row-wrap" style="gap: 8px">
                        @foreach ($author->credentialList() as $credential)
                            <li class="tag tag-line tag-xs">{{ $credential }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>

    @if ($articles !== [])
        <section class="wrap sec">
            <h2 class="t-h2">{{ __('author.articles') }}</h2>
            <div class="g g3" style="gap: 48px 24px; margin-top: 36px">
                @foreach ($articles as $article)
                    <x-blog.card :article="$article" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
