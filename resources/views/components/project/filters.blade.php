{{--
    The projects filter bar.

    A real <form method="get">, so it filters with JavaScript off: that is
    what keeps the listing's core content independent of JS, as the SEO rules
    require. The Livewire component wrapping it on the page only replaces the
    round trip with an in-place update and a pushed query string — the markup,
    the names and the resulting URL are identical either way.

    Each select submits on change for a visitor with JS; the "show results"
    button is what submits it without.
--}}
@props(['index', 'filters'])

@php
    $groups = [
        ['key' => 'type',    'label' => __('projects.fType'), 'value' => $filters->type],
        ['key' => 'loc',     'label' => __('projects.fLoc'),  'value' => $filters->area],
        ['key' => 'level',   'label' => __('projects.fLvl'),  'value' => $filters->level],
        ['key' => 'service', 'label' => __('projects.fSvc'),  'value' => $filters->service],
    ];
@endphp

<form method="get" action="{{ lroute('projects.index') }}" data-project-filters {{ $attributes }}>
    <div class="wrap" style="padding-block: 14px">
        <div class="between" style="gap: 16px; flex-wrap: wrap">

            {{-- Desktop: the selects themselves. --}}
            <div class="fbar fbar-d">
                @foreach ($groups as $group)
                    @continue ($index->optionsFor($group['key']) === [])
                    <span class="fsel">
                        <label class="sr" for="f-{{ $group['key'] }}">{{ $group['label'] }}</label>
                        <select
                            id="f-{{ $group['key'] }}"
                            name="{{ $group['key'] }}"
                            @class(['is-on' => $group['value'] !== null])
                        >
                            <option value="">{{ $group['label'] }}</option>
                            @foreach ($index->optionsFor($group['key']) as $value => $label)
                                <option value="{{ $value }}" @selected($group['value'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="ic"><x-ui.icon name="chevD" size="sm" /></span>
                    </span>
                @endforeach

                <noscript>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('projects.apply') }}</button>
                </noscript>
            </div>

            {{-- Mobile: one button that opens the sheet. --}}
            <div class="fbar fbar-m">
                <button type="button" class="btn btn-quiet btn-sm" data-filters-open>
                    <x-ui.icon name="filter" size="sm" />
                    {{ __('projects.filters') }}
                    @if ($filters->isFiltered())
                        <span class="chipi chipi-sm">{{ count($filters->applied()) }}</span>
                    @endif
                </button>
            </div>

            <p class="t-small t-muted" aria-live="polite">
                <span class="t-bold">{{ $index->total }}</span> {{ __('projects.results') }}
            </p>
        </div>

        {{-- Applied filters, each removable on its own. Links, not buttons:
             removing one is a navigation, and it works with JS off. --}}
        @if ($filters->isFiltered())
            <div class="row row-wrap" style="gap: 8px; padding-bottom: 14px">
                @foreach ($filters->applied() as $key => $value)
                    <a class="achip" href="{{ lroute('projects.index') }}{{ $filters->without($key) === [] ? '' : '?'.http_build_query($filters->without($key)) }}">
                        {{ $index->labelFor($key, $value) }}
                        <span class="chipi chipi-round chipi-sm" aria-hidden="true">
                            <x-ui.icon name="x" size="sm" />
                        </span>
                        <span class="sr">{{ __('projects.remove') }}</span>
                    </a>
                @endforeach

                <a class="t-small lnk" href="{{ lroute('projects.index') }}">{{ __('projects.clear') }}</a>
            </div>
        @endif
    </div>
</form>
