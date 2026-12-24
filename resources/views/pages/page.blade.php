{{-- About, privacy and terms. The article's reading column without its rails. --}}
<x-layouts.public :seo="$seo">
    <section class="wrap" style="padding-block: 28px 0">
        <x-ui.breadcrumb :items="[['label' => $page->title, 'current' => true]]" />
        <header class="col" style="gap: 16px; max-width: 780px; padding-top: 40px">
            <h1 class="t-h1">{{ $page->title }}</h1>
            @if ($page->excerpt)<p class="t-lead">{{ $page->excerpt }}</p>@endif
            @if ($page->updatedOn)<p class="t-small t-muted" style="margin: 0">{{ __('prices.updated', ['date' => $page->updatedOn]) }}</p>@endif
        </header>
    </section>

    <section class="wrap sec">
        <div style="max-width: 780px"><x-blog.body :article="$page" /></div>
    </section>

    @unless ($isLegal)
        <x-ui.cta-banner :eyebrow="$page->title" :title="__('article.ctaTitle')" :text="__('article.ctaText')" />
    @endunless
</x-layouts.public>
