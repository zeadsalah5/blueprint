{{--
    One blog category, at /blog/category/{slug}.

    A category with nothing published in it 404s rather than rendering an
    empty heading — the model's own `isSeoIndexable()` decides, so the page
    and the sitemap always agree.
--}}
<x-layouts.public :seo="$seo" active="blog">

    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[
            ['label' => __('blog.hE'), 'url' => lroute('blog.index')],
            ['label' => $categoryName, 'current' => true],
        ]" />
    </section>

    <section class="wrap" style="padding-block: 48px 0">
        <div class="col" style="gap: 20px; max-width: 760px">
            <span class="eyebrow">{{ __('blog.catsE') }}</span>
            <h1 class="t-h1">{{ $categoryName }}</h1>
            @if ($description = $category->getTranslation('description', app()->getLocale(), false))
                <p class="t-lead">{{ $description }}</p>
            @endif
            <p class="t-small t-muted">{{ $index->posts->total() }} {{ __('blog.artsWord') }}</p>
        </div>
    </section>

    <section class="sec-m">
        <div class="wrap">
            @if ($index->categories !== [])
                <div class="row row-wrap" style="gap: 8px; margin-bottom: 40px">
                    <a class="pill" href="{{ lroute('blog.index') }}">{{ __('blog.all') }}</a>
                    @foreach ($index->categories as $one)
                        <a @class(['pill', 'is-on' => $one['url'] === lroute('blog.category', $category->slug)])
                           href="{{ $one['url'] }}">{{ $one['name'] }}</a>
                    @endforeach
                </div>
            @endif

            <div class="g g3" style="gap: 48px 24px">
                @foreach ($index->posts as $article)
                    <x-blog.card :article="$article" />
                @endforeach
            </div>

            <x-ui.pagination :paginator="$index->posts" style="margin-top: 56px" />
        </div>
    </section>

    @if ($index->popular !== [])
        <section class="sec-m bg-white">
            <div class="wrap">
                <x-ui.section-heading :eyebrow="__('blog.popE')" :title="__('blog.popT')" />
                <div class="g g4" style="gap: 24px; margin-top: 36px">
                    @foreach ($index->popular as $article)
                        <x-blog.card :article="$article" />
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
