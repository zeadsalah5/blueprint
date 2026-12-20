{{--
    The blog home.

    Section order and copy follow docs/design/pages-desktop-ar/Blog.html. The
    board's newsletter band is absent: there is no mailing list, and the board
    itself says that section appears only if the company enables one.
--}}
<x-layouts.public :seo="$seo" active="blog">

    <section class="wrap" style="padding-block: 28px 56px">
        <x-ui.breadcrumb :items="[['label' => __('blog.hE'), 'current' => true]]" />

        <div class="g g12 t-stack" style="gap: 48px; margin-top: 36px; align-items: end">
            <div style="grid-column: span 7; display: flex; flex-direction: column; gap: 20px">
                <span class="eyebrow">{{ __('blog.hE') }}</span>
                <h1 class="t-h1">{{ __('blog.hT') }}</h1>
                <p class="t-lead">{{ __('blog.hD') }}</p>
            </div>

            {{-- A plain GET form: searching the blog is a navigation, and it
                 works with no JavaScript at all. --}}
            <form method="get" action="{{ lroute('blog.index') }}" style="grid-column: 9 / span 4">
                <label class="sr" for="blog-q">{{ __('blog.srchL') }}</label>
                <div style="position: relative">
                    <input
                        class="inp" id="blog-q" name="q" type="search"
                        value="{{ $search }}"
                        placeholder="{{ __('blog.srchP') }}"
                        style="width: 100%"
                    >
                </div>
            </form>
        </div>
    </section>

    @if ($index->featured)
        <section class="wrap" style="padding-bottom: 80px">
            <x-blog.card :article="$index->featured" variant="wide" />
        </section>
    @endif

    @if ($index->categories !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('blog.catsE')" :title="__('blog.catsT')" />
                <div class="g g4" style="gap: 20px; margin-top: 36px">
                    @foreach ($index->categories as $category)
                        <x-blog.category-card :category="$category" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="sec-m" id="latest">
        <div class="wrap">
            <x-ui.section-heading
                :eyebrow="$search === '' ? __('blog.latestE') : __('blog.results')"
                :title="$search === '' ? __('blog.latestT') : __('blog.srchL')"
            />

            @if ($index->isEmpty())
                <div class="empty" style="margin-top: 36px">
                    <span class="chipi chipi-plain"><x-ui.icon name="search" /></span>
                    <h3 class="t-h3">{{ __('blog.emptyT') }}</h3>
                    <p class="t-body t-muted">{{ __('blog.emptyD') }}</p>
                    <a class="btn btn-secondary" href="{{ lroute('blog.index') }}">{{ __('blog.reset') }}</a>
                </div>
            @else
                <div class="g g3" style="gap: 48px 24px; margin-top: 36px">
                    @foreach ($index->posts as $article)
                        <x-blog.card :article="$article" />
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$index->posts" style="margin-top: 56px" />
            @endif
        </div>
    </section>

    @if ($index->popular !== [])
        <section class="sec-m bg-sand">
            <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
                <div style="grid-column: span 4">
                    <x-ui.section-heading :eyebrow="__('blog.popE')" :title="__('blog.popT')" />
                </div>

                <div style="grid-column: 6 / span 7">
                    @foreach ($index->popular as $article)
                        <a class="pop" href="{{ $article->url }}">
                            <span class="n">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="col" style="gap: 6px">
                                <span class="ac-cat">{{ $article->categoryName }}</span>
                                <h3 class="t-h4">{{ $article->title }}</h3>
                                <span class="ac-meta">
                                    @if ($article->publishedOn)<span>{{ $article->publishedOn }}</span>@endif
                                    @if ($article->readingMinutes > 0)
                                        <span>{{ __('article.min', ['n' => $article->readingMinutes]) }}</span>
                                    @endif
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ui.cta-banner
        :eyebrow="__('blog.hE')"
        :title="__('blog.ctaTitle')"
        :text="__('blog.ctaText')"
    />

</x-layouts.public>
