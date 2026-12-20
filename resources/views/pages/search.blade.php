{{--
    Site search.

    Always noindex (the controller sets it): an internal results page is one
    of the four cases the SEO rules name. Server-rendered and complete — the
    suggestions dropdown is an enhancement over a form that already works.
--}}
@php use Finishing\Core\Search\SearchType; @endphp

<x-layouts.public :seo="$seo">

    <section class="bg-sand">
        <div class="wrap" style="padding-block: 48px 40px">
            <x-ui.breadcrumb :items="[['label' => __('search.hT'), 'current' => true]]" />

            <h1 class="t-h2" style="margin-block: 24px 20px">{{ __('search.hT') }}</h1>

            <form method="get" action="{{ lroute('search') }}" role="search" style="max-width: 720px">
                <label class="sr" for="q">{{ __('search.hT') }}</label>
                <div style="position: relative">
                    <input
                        class="qtxt" id="q" name="q" type="search"
                        value="{{ $query }}"
                        placeholder="{{ __('search.ph') }}"
                        autocomplete="off"
                    >
                    <button class="btn btn-primary btn-sm" type="submit"
                            style="position: absolute; top: 8px; inset-inline-end: 8px">
                        {{ __('search.go') }}
                    </button>
                </div>
            </form>

            @if ($query !== '')
                <p class="t-small t-muted" style="margin-top: 18px" aria-live="polite">
                    {{ __('search.resFor') }} <span class="t-bold">“{{ $query }}”</span> —
                    {{ $results->total }} {{ __('search.count') }}
                </p>
            @endif
        </div>
    </section>

    <section class="wrap" style="padding-block: 40px 96px">
        @if ($query === '')
            <div class="col" style="gap: 14px; max-width: 640px">
                <span class="eyebrow">{{ __('search.popular') }}</span>
                <div class="sug">
                    @foreach (['تشطيب شقق', 'تكلفة التشطيب', 'الجبس بورد', 'التجمع الخامس', 'تصميم داخلي'] as $term)
                        <a class="pill" href="{{ lroute('search') }}?q={{ urlencode($term) }}">{{ $term }}</a>
                    @endforeach
                </div>
            </div>

        @elseif ($results->total === 0)
            <div class="empty">
                <span class="chipi chipi-plain"><x-ui.icon name="search" /></span>
                <h2 class="t-h3">{{ __('search.noT') }}</h2>
                <p class="t-body t-muted">{{ __('search.noD') }}</p>
                <p class="t-small t-muted">{{ __('search.noC') }}</p>
                <x-site.contact-buttons />
            </div>

        @else
            {{-- Tabs are links, so a tab is a shareable URL and works with no
                 JavaScript. The counts are of the whole result set, not the
                 page, which is why they stay right as you move between them. --}}
            <div class="seg" role="tablist" style="margin-bottom: 32px">
                <a href="{{ lroute('search') }}?q={{ urlencode($query) }}"
                   @class(['is-on' => $tab === null])>
                    {{ __('search.all') }}
                    <span class="t-caption t-muted">{{ $results->total }}</span>
                </a>
                @foreach (SearchType::cases() as $type)
                    @continue ($results->countOf($type) === 0)
                    <a href="{{ lroute('search') }}?q={{ urlencode($query) }}&type={{ $type->value }}"
                       @class(['is-on' => $tab === $type])>
                        {{ __($type->labelKey()) }}
                        <span class="t-caption t-muted">{{ $results->countOf($type) }}</span>
                    </a>
                @endforeach
            </div>

            @foreach (SearchType::cases() as $type)
                @php $hits = $results->ofType($type); @endphp
                @continue ($hits === [])

                <div style="margin-bottom: 48px">
                    @if ($tab === null)
                        <div class="between" style="margin-bottom: 8px">
                            <h2 class="t-h4">{{ __($type->labelKey()) }}</h2>
                            @if ($results->countOf($type) > count($hits))
                                <a class="lnk t-small"
                                   href="{{ lroute('search') }}?q={{ urlencode($query) }}&type={{ $type->value }}">
                                    {{ __('search.seeAll') }}
                                </a>
                            @endif
                        </div>
                    @endif

                    @foreach ($hits as $hit)
                        <a class="srow" href="{{ $hit->url }}">
                            <span class="chipi chipi-sm chipi-plain">{{ __($hit->type->labelKey()) }}</span>
                            <span class="col" style="gap: 6px">
                                <h3 class="t-h4">{{ $hit->title }}</h3>
                                @if ($hit->excerpt !== '')
                                    <span class="t-small t-muted">{{ Str::limit($hit->excerpt, 160) }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        @endif
    </section>

</x-layouts.public>
