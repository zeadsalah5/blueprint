{{--
    One article.

    Section order and copy follow docs/design/pages-desktop-ar/Article.html.
    The table of contents and the reading column are both complete HTML
    before any script runs — the SEO rules forbid core content that depends
    on JS — and the script only adds the scroll highlight and the progress
    bar, both of which switch off under prefers-reduced-motion.
--}}
<x-layouts.public :seo="$seo" active="blog">

    @if ($article->hasToc())
        <div class="prog" data-reading-progress aria-hidden="true"></div>
    @endif

    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="$crumbs" />

        <header class="art-head" style="max-width: 780px">
            <a class="ac-cat" href="{{ $article->categoryUrl }}">{{ $article->categoryName }}</a>
            <h1 class="t-h1">{{ $article->title }}</h1>
            @if ($article->excerpt)<p class="t-lead">{{ $article->excerpt }}</p>@endif

            <p class="ac-meta">
                @if ($article->authorName)
                    <span><x-ui.icon name="user" size="sm" />{{ $article->authorName }}</span>
                @endif
                @if ($article->publishedOn)
                    <span><x-ui.icon name="cal" size="sm" />{{ __('article.pub') }} {{ $article->publishedOn }}</span>
                @endif
                @if ($article->updatedOn)
                    <span><x-ui.icon name="refresh" size="sm" />{{ __('article.upd') }} {{ $article->updatedOn }}</span>
                @endif
                @if ($article->readingMinutes > 0)
                    <span><x-ui.icon name="clock" size="sm" />{{ __('article.min', ['n' => $article->readingMinutes]) }}</span>
                @endif
            </p>
        </header>
    </section>

    <section class="wrap" style="padding-top: 36px">
        <x-ui.figure
            :image="$article->cover"
            :variant="$article->placeholder"
            :ratio="2"
            :eager="true"
            style="border-radius: var(--radius-2xl)"
        />
    </section>

    @if ($article->hasToc())
        {{-- Below 760px the rail becomes a bar under the header. --}}
        <div class="mtoc mtoc-bar">
            <div class="wrap">
                <button type="button" class="mtoc-btn" data-mtoc-toggle aria-expanded="false" aria-controls="mtoc-list">
                    {{ __('article.tocT') }}
                    <x-ui.icon name="chevD" size="sm" />
                </button>
            </div>
            <div id="mtoc-list" hidden>
                <x-blog.toc :headings="$article->headings" id="mtoc" />
            </div>
        </div>
    @endif

    <section class="wrap">
        <div @class(['art-grid', 'no-toc' => ! $article->hasToc()])>
            <div class="art-main">
                <x-blog.body :article="$article" />

                @if ($article->faqs !== [])
                    <h2 id="faq" style="margin-top: 56px">{{ __('article.faqT') }}</h2>
                    @foreach ($article->faqs as $faq)
                        <details class="faq">
                            <summary>{{ $faq->question }}<span class="ic"><x-ui.icon name="plus" size="sm" /></span></summary>
                            <div class="ans"><p class="t-body">{{ $faq->answer }}</p></div>
                        </details>
                    @endforeach
                @endif

                <div class="col" style="gap: 14px; margin-top: 48px">
                    <span class="eyebrow">{{ __('article.share') }}</span>
                    <div class="share">
                        <a href="https://wa.me/?text={{ urlencode($article->title.' '.$article->url) }}"
                           target="_blank" rel="noopener noreferrer">
                            <x-ui.icon name="msg" size="sm" />{{ __('ctaWa') }}
                        </a>
                        <button type="button" data-copy-link="{{ $article->url }}"
                                data-copied="{{ __('article.copied') }}">
                            <x-ui.icon name="copy" size="sm" />{{ __('article.copy') }}
                        </button>
                    </div>
                </div>

                @if ($article->hasAuthor())
                    <div style="margin-top: 40px">
                        <x-blog.author :article="$article" />
                    </div>
                @endif
            </div>

            <aside class="art-side">
                <div class="side-sticky">
                    @if ($article->hasToc())
                        <x-blog.toc :headings="$article->headings" class="toc-d" />
                    @endif

                    <div class="side-c">
                        <span class="eyebrow">{{ __('article.ctxT') }}</span>
                        <p class="t-small t-muted">{{ __('article.ctxD') }}</p>
                        <a class="btn btn-primary btn-sm" href="{{ lroute('services.index') }}">{{ __('article.ctxB') }}</a>
                    </div>

                    @if ($article->services !== [])
                        <div class="side-c">
                            <span class="eyebrow">{{ __('article.svcT') }}</span>
                            @foreach ($article->services as $service)
                                <a class="lnk" href="{{ $service['url'] }}">
                                    {{ $service['title'] }} <x-ui.icon name="arrowL" size="sm" class="ic-flip" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    @if ($article->related !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('blog.hE')" :title="__('article.relT')" />
                <div class="g g3" style="gap: 48px 24px; margin-top: 36px">
                    @foreach ($article->related as $related)
                        <x-blog.card :article="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ui.cta-banner
        :eyebrow="__('blog.hE')"
        :title="__('article.ctaTitle')"
        :text="__('article.ctaText')"
    />

</x-layouts.public>
